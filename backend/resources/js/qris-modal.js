import { renderSVG } from 'uqr';

const rupiahFormatter = new Intl.NumberFormat('id-ID', {
    maximumFractionDigits: 0,
});

function formatRupiah(value) {
    return `Rp ${rupiahFormatter.format(Math.round(Math.abs(Number(value) || 0)))}`;
}

export function renderQrSvgInto(container, payload, pixelSize = 8) {
    if (!container) {
        return false;
    }

    container.replaceChildren();
    if (!payload) {
        return false;
    }

    try {
        const svgMarkup = renderSVG(payload, {
            ecc: 'M',
            border: 3,
            pixelSize,
            whiteColor: '#FFFFFF',
            blackColor: '#0F172A',
        });
        const parsed = new DOMParser().parseFromString(svgMarkup, 'image/svg+xml');
        const svgEl = parsed.documentElement;
        if (svgEl && svgEl.nodeName.toLowerCase() === 'svg') {
            svgEl.setAttribute('role', 'img');
            svgEl.setAttribute('aria-label', 'Kode QRIS');
            container.appendChild(document.importNode(svgEl, true));
            return true;
        }
    } catch {
        return false;
    }

    return false;
}

export function createQrisPaymentModal({ onSettled, onCancelled, onUpdated } = {}) {
    const dialog = document.getElementById('qris-payment-dialog');
    if (!dialog) {
        return null;
    }

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const invoiceEl = dialog.querySelector('[data-qris-invoice]');
    const badgeEl = dialog.querySelector('[data-qris-badge]');
    const amountEl = dialog.querySelector('[data-qris-amount]');
    const providerEl = dialog.querySelector('[data-qris-provider]');
    const mdrEl = dialog.querySelector('[data-qris-mdr]');
    const countdownEl = dialog.querySelector('[data-qris-countdown]');
    const svgHostEl = dialog.querySelector('[data-qris-svg-host]');
    const imgEl = dialog.querySelector('[data-qris-img]');
    const manualCardEl = dialog.querySelector('[data-qris-manual-card]');
    const merchantInfoEl = dialog.querySelector('[data-qris-merchant-info]');
    const merchantNameEl = dialog.querySelector('[data-qris-merchant-name]');
    const merchantMetaEl = dialog.querySelector('[data-qris-merchant-meta]');
    const sandboxBannerEl = dialog.querySelector('[data-qris-sandbox-banner]');
    const sandboxNoteEl = dialog.querySelector('[data-qris-sandbox-note]');
    const simulatorLinkEl = dialog.querySelector('[data-qris-simulator-link]');
    const statusTextEl = dialog.querySelector('[data-qris-status-text]');
    const errorBoxEl = dialog.querySelector('[data-qris-error]');
    const errorTextEl = dialog.querySelector('[data-qris-error-text]');

    const switchPanelEl = dialog.querySelector('[data-qris-switch-panel]');
    const switchInputEl = dialog.querySelector('[data-qris-switch-input]');
    const switchQuickBtns = Array.from(dialog.querySelectorAll('[data-qris-switch-quick]'));
    const switchChangeEl = dialog.querySelector('[data-qris-switch-change]');
    const switchCancelBtn = dialog.querySelector('[data-qris-switch-cancel]');
    const switchSubmitBtn = dialog.querySelector('[data-qris-switch-submit]');

    const confirmBtn = dialog.querySelector('[data-qris-confirm-btn]');
    const simulateBtn = dialog.querySelector('[data-qris-simulate-btn]');
    const regenerateBtn = dialog.querySelector('[data-qris-regenerate-btn]');
    const checkBtn = dialog.querySelector('[data-qris-check-btn]');
    const switchToggleBtn = dialog.querySelector('[data-qris-switch-toggle]');
    const cancelBtn = dialog.querySelector('[data-qris-cancel-btn]');
    const closeButtons = Array.from(dialog.querySelectorAll('[data-qris-close]'));

    let current = null;
    let pollTimer = null;
    let countdownTimer = null;
    let abortController = null;
    let inFlight = false;
    let busy = false;

    const showError = (msg) => {
        if (!errorBoxEl || !errorTextEl) return;
        errorTextEl.textContent = msg;
        errorBoxEl.classList.remove('hidden');
    };

    const clearError = () => {
        errorBoxEl?.classList.add('hidden');
    };

    const stopTimers = () => {
        if (pollTimer) {
            window.clearInterval(pollTimer);
            pollTimer = null;
        }
        if (countdownTimer) {
            window.clearInterval(countdownTimer);
            countdownTimer = null;
        }
        if (abortController) {
            abortController.abort();
            abortController = null;
        }
        inFlight = false;
    };

    const toggleElement = (el, visible, displayClass = 'inline-flex') => {
        if (!el) return;
        el.classList.toggle('hidden', !visible);
        if (displayClass) {
            el.classList.toggle(displayClass, visible);
        }
    };

    const setBusy = (isBusy, statusMessage = '') => {
        busy = isBusy;
        [confirmBtn, simulateBtn, regenerateBtn, checkBtn, switchSubmitBtn, cancelBtn].forEach((btn) => {
            if (!btn) return;
            btn.disabled = isBusy;
            btn.classList.toggle('opacity-60', isBusy);
        });
        if (statusTextEl && statusMessage) {
            statusTextEl.textContent = statusMessage;
        }
    };

    const updateSwitchChange = () => {
        if (!current || !switchInputEl || !switchChangeEl) return;
        const paid = Number(switchInputEl.value) || 0;
        const diff = paid - Number(current.sale.grand_total || 0);
        switchChangeEl.textContent = diff >= 0 ? formatRupiah(diff) : `Kurang ${formatRupiah(Math.abs(diff))}`;
    };

    const updateCountdown = () => {
        if (!current || !countdownEl) return;
        const expiresAt = current.payment?.expires_at;
        if (!expiresAt) {
            countdownEl.classList.add('hidden');
            return;
        }

        const remainingSec = Math.max(0, Math.floor((Date.parse(expiresAt) - Date.now()) / 1000));
        countdownEl.classList.remove('hidden');

        if (remainingSec <= 0) {
            countdownEl.textContent = 'Waktu pembayaran habis — silakan buat ulang QRIS.';
            current.payment.is_expired = true;
            if (badgeEl) {
                badgeEl.textContent = 'Kedaluwarsa';
                badgeEl.className = 'inline-flex items-center rounded-full bg-danger-soft px-2 py-0.5 text-[10px] font-bold text-danger-ink';
            }
            toggleElement(regenerateBtn, Boolean(current.payment.can_regenerate));
            stopPollingOnly();
            return;
        }

        const mins = String(Math.floor(remainingSec / 60)).padStart(2, '0');
        const secs = String(remainingSec % 60).padStart(2, '0');
        countdownEl.textContent = `Berlaku ${mins}:${secs}`;
    };

    const stopPollingOnly = () => {
        if (pollTimer) {
            window.clearInterval(pollTimer);
            pollTimer = null;
        }
        if (abortController) {
            abortController.abort();
            abortController = null;
        }
        inFlight = false;
    };

    const render = () => {
        if (!current) return;
        const { sale, payment } = current;
        const isExpired = Boolean(payment.is_expired);

        if (invoiceEl) invoiceEl.textContent = sale.invoice_number;
        if (amountEl) amountEl.textContent = formatRupiah(sale.grand_total);
        if (providerEl) providerEl.textContent = payment.provider_label || sale.payment_provider_label || 'QRIS';

        if (badgeEl) {
            badgeEl.textContent = isExpired ? 'Kedaluwarsa' : (payment.status_label || 'Menunggu Pembayaran');
            badgeEl.className = isExpired
                ? 'inline-flex items-center rounded-full bg-danger-soft px-2 py-0.5 text-[10px] font-bold text-danger-ink'
                : 'inline-flex items-center rounded-full bg-warning-soft px-2 py-0.5 text-[10px] font-bold text-warning-ink';
        }

        if (mdrEl) {
            const mdr = Number(payment.estimated_mdr_fee || sale.estimated_mdr_fee || 0);
            if (mdr > 0) {
                mdrEl.textContent = `Est. MDR 0,7%: ${formatRupiah(mdr)} (info)`;
                mdrEl.classList.remove('hidden');
            } else {
                mdrEl.classList.add('hidden');
            }
        }

        // QR visual precedence: SVG from EMVCo/Midtrans qr_string -> image URL -> manual standee card
        toggleElement(svgHostEl, false, 'flex');
        toggleElement(imgEl, false, 'block');
        toggleElement(manualCardEl, false, 'block');

        if (payment.qr_string && renderQrSvgInto(svgHostEl, payment.qr_string, 8)) {
            toggleElement(svgHostEl, true, 'flex');
        } else if (payment.qr_image_v2_url || payment.qr_image_url) {
            if (imgEl) {
                imgEl.src = payment.qr_image_v2_url || payment.qr_image_url;
                toggleElement(imgEl, true, 'block');
            }
        } else {
            toggleElement(manualCardEl, true, 'block');
        }

        if (merchantInfoEl && merchantNameEl && merchantMetaEl) {
            const metaParts = [payment.merchant_city, payment.nmid ? `NMID: ${payment.nmid}` : null].filter(Boolean);
            if (payment.merchant_name || metaParts.length > 0) {
                merchantNameEl.textContent = payment.merchant_name || current.restaurant?.name || '';
                merchantMetaEl.textContent = metaParts.join(' • ');
                merchantInfoEl.classList.remove('hidden');
            } else {
                merchantInfoEl.classList.add('hidden');
            }
        }

        const showSandbox = Boolean(payment.can_simulate_paid);
        sandboxBannerEl?.classList.toggle('hidden', !showSandbox);
        if (sandboxNoteEl) {
            sandboxNoteEl.textContent = payment.is_simulated
                ? 'Simulator Sandbox Lokal aktif (API Key Midtrans belum diisi). Klik tombol simulasi untuk demo cepat.'
                : 'Klik tombol simulasi untuk demo cepat, atau pindai/bayar di simulator resmi Midtrans.';
        }
        if (simulatorLinkEl) {
            if (payment.sandbox_simulator_url && !payment.is_simulated) {
                simulatorLinkEl.setAttribute('href', payment.sandbox_simulator_url);
                simulatorLinkEl.classList.remove('hidden');
            } else {
                simulatorLinkEl.classList.add('hidden');
            }
        }

        toggleElement(confirmBtn, Boolean(payment.can_confirm_manual));
        toggleElement(simulateBtn, Boolean(payment.can_simulate_paid) && !isExpired);
        toggleElement(checkBtn, payment.provider === 'midtrans' && !payment.is_simulated && !isExpired);
        toggleElement(regenerateBtn, Boolean(payment.can_regenerate) && isExpired);
        toggleElement(switchToggleBtn, Boolean(payment.can_switch_cash));
        toggleElement(cancelBtn, Boolean(payment.can_cancel));

        if (statusTextEl) {
            if (payment.can_confirm_manual) {
                statusTextEl.textContent = 'Stok & Buku Arus Kas baru dicatat setelah Anda klik Konfirmasi Lunas.';
            } else if (payment.is_simulated) {
                statusTextEl.textContent = 'Menunggu simulasi pembayaran Sandbox...';
            } else {
                statusTextEl.textContent = 'Memeriksa status pembayaran Midtrans otomatis...';
            }
        }

        switchPanelEl?.classList.add('hidden');
        if (switchInputEl) {
            switchInputEl.value = String(Math.round(Number(sale.grand_total || 0)));
            updateSwitchChange();
        }

        updateCountdown();
    };

    const startTimers = () => {
        stopTimers();
        if (!current) return;

        if (current.payment?.expires_at) {
            countdownTimer = window.setInterval(updateCountdown, 1000);
        }

        const shouldPoll =
            current.sale?.status === 'pending' &&
            current.payment?.provider === 'midtrans' &&
            !current.payment?.is_simulated &&
            Boolean(current.actions?.status_url);

        if (shouldPoll) {
            const interval = Math.max(2000, Number(current.payment?.poll_interval_ms) || 3000);
            pollTimer = window.setInterval(() => {
                if (!document.hidden && dialog.open && !busy) {
                    checkStatus({ silent: true });
                }
            }, interval);
        }
    };

    const sendAction = async (url, method = 'POST', body = null) => {
        const headers = {
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrfToken,
        };
        const options = { method, headers };
        if (body !== null) {
            headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(body);
        }
        const response = await fetch(url, options);
        const json = await response.json();
        if (!response.ok) {
            const firstErr = json?.errors && Object.values(json.errors)[0]?.[0]
                ? Object.values(json.errors)[0][0]
                : json?.message || 'Permintaan gagal diproses.';
            throw new Error(firstErr);
        }
        return json;
    };

    const handleSettled = (json) => {
        stopTimers();
        if (typeof dialog.close === 'function') {
            dialog.close();
        } else {
            dialog.removeAttribute('open');
        }
        if (typeof onSettled === 'function') {
            onSettled(json);
        }
    };

    const checkStatus = async ({ silent = false } = {}) => {
        if (!current?.actions?.status_url || inFlight) return;
        inFlight = true;
        abortController = new AbortController();

        if (!silent) {
            clearError();
            setBusy(true, 'Memeriksa status ke Midtrans...');
        }

        try {
            const response = await fetch(current.actions.status_url, {
                method: 'GET',
                headers: { Accept: 'application/json' },
                signal: abortController.signal,
            });
            if (!response.ok) return;
            const json = await response.json();

            if (json.sale?.status === 'paid') {
                handleSettled(json);
                return;
            }
            if (json.sale?.status === 'void') {
                stopTimers();
                dialog.close();
                onCancelled?.(json);
                return;
            }

            current.sale = json.sale;
            current.payment = json.payment;
            render();
            if (!silent && statusTextEl) {
                statusTextEl.textContent = 'Belum ada pembayaran masuk. Silakan coba lagi beberapa saat.';
            }
        } catch (err) {
            if (!silent && err?.name !== 'AbortError') {
                showError('Gagal memeriksa status pembayaran. Coba lagi sebentar.');
            }
        } finally {
            inFlight = false;
            abortController = null;
            if (!silent) {
                setBusy(false);
            }
        }
    };

    const open = (payload) => {
        current = payload;
        clearError();
        setBusy(false);
        render();

        if (typeof dialog.showModal === 'function') {
            if (!dialog.open) dialog.showModal();
        } else {
            dialog.setAttribute('open', '');
        }

        startTimers();
    };

    confirmBtn?.addEventListener('click', async () => {
        if (!current?.actions?.confirm_url || busy) return;
        clearError();
        setBusy(true, 'Mengonfirmasi pembayaran lunas...');
        try {
            const json = await sendAction(current.actions.confirm_url, 'POST');
            handleSettled(json);
        } catch (err) {
            showError(err.message);
        } finally {
            setBusy(false);
        }
    });

    simulateBtn?.addEventListener('click', async () => {
        if (!current?.actions?.simulate_url || busy) return;
        clearError();
        setBusy(true, 'Mensimulasikan pembayaran Sandbox...');
        try {
            const json = await sendAction(current.actions.simulate_url, 'POST');
            handleSettled(json);
        } catch (err) {
            showError(err.message);
        } finally {
            setBusy(false);
        }
    });

    checkBtn?.addEventListener('click', () => checkStatus({ silent: false }));

    regenerateBtn?.addEventListener('click', async () => {
        if (!current?.actions?.regenerate_url || busy) return;
        clearError();
        setBusy(true, 'Membuat kode QRIS baru...');
        try {
            const json = await sendAction(current.actions.regenerate_url, 'POST');
            current.sale = json.sale;
            current.payment = json.payment;
            render();
            startTimers();
            onUpdated?.(json);
        } catch (err) {
            showError(err.message);
        } finally {
            setBusy(false);
        }
    });

    switchToggleBtn?.addEventListener('click', () => {
        clearError();
        const willShow = switchPanelEl?.classList.contains('hidden');
        switchPanelEl?.classList.toggle('hidden', !willShow);
        if (willShow) switchInputEl?.focus();
    });

    switchCancelBtn?.addEventListener('click', () => {
        switchPanelEl?.classList.add('hidden');
    });

    switchInputEl?.addEventListener('input', updateSwitchChange);

    switchQuickBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!current || !switchInputEl) return;
            const mode = btn.getAttribute('data-qris-switch-quick');
            const val = mode === 'exact' ? Number(current.sale.grand_total || 0) : Number(mode) || 0;
            switchInputEl.value = String(Math.round(val));
            updateSwitchChange();
        });
    });

    switchSubmitBtn?.addEventListener('click', async () => {
        if (!current?.actions?.switch_cash_url || busy) return;
        clearError();
        const paidAmount = Number(switchInputEl?.value) || 0;
        if (paidAmount < Number(current.sale.grand_total || 0)) {
            showError('Jumlah bayar tunai kurang dari Grand Total.');
            return;
        }
        setBusy(true, 'Mengalihkan transaksi ke Tunai...');
        try {
            const json = await sendAction(current.actions.switch_cash_url, 'POST', { paid_amount: paidAmount });
            handleSettled(json);
        } catch (err) {
            showError(err.message);
        } finally {
            setBusy(false);
        }
    });

    cancelBtn?.addEventListener('click', async () => {
        if (!current?.actions?.cancel_url || busy) return;
        clearError();
        setBusy(true, 'Membatalkan tagihan QRIS...');
        try {
            const json = await sendAction(current.actions.cancel_url, 'POST', { reason: 'Dibatalkan oleh kasir' });
            stopTimers();
            dialog.close();
            onCancelled?.(json);
        } catch (err) {
            showError(err.message);
        } finally {
            setBusy(false);
        }
    });

    closeButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            stopTimers();
            if (typeof dialog.close === 'function') {
                dialog.close();
            } else {
                dialog.removeAttribute('open');
            }
        });
    });

    dialog.addEventListener('close', stopTimers);
    dialog.addEventListener('cancel', stopTimers);

    document.addEventListener('visibilitychange', () => {
        if (document.hidden && abortController) {
            abortController.abort();
        }
    });

    return { open, close: stopTimers };
}
