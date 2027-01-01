import { createQrisPaymentModal } from './qris-modal';

const rupiahFormatter = new Intl.NumberFormat('id-ID', {
    maximumFractionDigits: 0,
});

function formatRupiah(value) {
    const num = Math.round(Math.abs(Number(value) || 0));
    const formatted = `Rp ${rupiahFormatter.format(num)}`;
    return Number(value) < 0 ? `- ${formatted}` : formatted;
}

function escapeHtml(str) {
    return String(str ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

export function initTransactionsPage() {
    const root = document.querySelector('[data-tx-root]');
    if (!root) {
        return;
    }

    const payloadsScript = document.getElementById('tx-sales-payloads');
    if (!payloadsScript) {
        return;
    }

    let salesMap = {};
    try {
        salesMap = JSON.parse(payloadsScript.textContent || '{}');
    } catch {
        return;
    }

    const drawer = document.getElementById('tx-detail-drawer');
    const backdrop = document.getElementById('tx-drawer-backdrop');
    const closeButtons = drawer ? Array.from(drawer.querySelectorAll('[data-tx-drawer-close]')) : [];
    const detailTriggers = Array.from(root.querySelectorAll('[data-tx-open]'));
    const tableRows = Array.from(root.querySelectorAll('[data-tx-row]'));

    const invoiceEl = drawer?.querySelector('[data-tx-invoice]');
    const statusBadgeEl = drawer?.querySelector('[data-tx-status-badge]');
    const timeEl = drawer?.querySelector('[data-tx-time]');
    const methodEl = drawer?.querySelector('[data-tx-method]');
    const providerEl = drawer?.querySelector('[data-tx-provider]');
    const paymentExtraEl = drawer?.querySelector('[data-tx-payment-extra]');
    const refEl = drawer?.querySelector('[data-tx-ref]');
    const mdrRowEl = drawer?.querySelector('[data-tx-mdr-row]');
    const mdrEl = drawer?.querySelector('[data-tx-mdr]');
    const paymentAlertEl = drawer?.querySelector('[data-tx-payment-alert]');
    const pendingActionsEl = drawer?.querySelector('[data-tx-pending-actions]');
    const resumeQrisBtn = drawer?.querySelector('[data-tx-resume-qris]');
    const syncEl = drawer?.querySelector('[data-tx-sync]');
    const itemsListEl = drawer?.querySelector('[data-tx-items]');
    const subtotalEl = drawer?.querySelector('[data-tx-subtotal]');
    const discountEl = drawer?.querySelector('[data-tx-discount]');
    const grandTotalEl = drawer?.querySelector('[data-tx-grand-total]');
    const paidEl = drawer?.querySelector('[data-tx-paid]');
    const changeEl = drawer?.querySelector('[data-tx-change]');
    const noteBoxEl = drawer?.querySelector('[data-tx-note-box]');
    const noteTextEl = drawer?.querySelector('[data-tx-note-text]');
    const voidSectionEl = drawer?.querySelector('[data-tx-void-section]');
    const voidToggleBtn = drawer?.querySelector('[data-tx-void-toggle]');
    const voidFormEl = drawer?.querySelector('[data-tx-void-form]');
    const voidWarningEl = drawer?.querySelector('[data-tx-void-warning]');
    const voidCancelBtn = drawer?.querySelector('[data-tx-void-cancel]');
    const drawerFooterEl = drawer?.querySelector('[data-tx-drawer-footer]');
    const reprintBtn = drawer?.querySelector('[data-tx-reprint]');
    const cashflowLinkEl = drawer?.querySelector('[data-tx-cashflow-link]');
    const printableEl = document.getElementById('pos-receipt-printable');

    let currentSale = null;
    let lastTrigger = null;

    const highlightRow = (saleId) => {
        tableRows.forEach((row) => {
            const isSelected = saleId && row.getAttribute('data-tx-row') === saleId;
            row.classList.toggle('bg-brand-soft/65', Boolean(isSelected));
        });
    };

    const populatePrintable = (sale) => {
        if (!printableEl) {
            return;
        }
        const restaurant = sale.restaurant || {};
        const itemsHtml = (sale.items || [])
            .map(
                (item) => `
                <div class="flex items-start justify-between gap-2 text-xs">
                    <div class="min-w-0">
                        <p class="font-semibold text-ink">${escapeHtml(item.name)}</p>
                        <p class="text-[11px] text-ink-muted tabular-nums">${item.quantity} × ${formatRupiah(item.unit_price)}${item.promotion_name ? ` · ${escapeHtml(item.promotion_name)}` : ''}</p>
                    </div>
                    <p class="shrink-0 font-semibold text-ink tabular-nums">${formatRupiah(item.subtotal)}</p>
                </div>
            `
            )
            .join('');

        printableEl.innerHTML = `
            <div class="text-center">
                <p class="text-sm font-extrabold text-ink">${escapeHtml(restaurant.name)}</p>
                ${restaurant.address ? `<p class="mt-0.5 text-[11px] text-ink-muted">${escapeHtml(restaurant.address)}</p>` : ''}
                ${restaurant.phone ? `<p class="text-[11px] text-ink-muted">${escapeHtml(restaurant.phone)}</p>` : ''}
                <p class="mt-1 text-[10px] font-bold uppercase tracking-wider text-ink-muted">Cetak Ulang Struk</p>
            </div>
            <div class="my-3 border-t border-dashed border-slate-300 pt-2.5 text-[11px] text-ink-muted space-y-1">
                <div class="flex justify-between"><span>No. Nota</span><span class="font-bold text-ink tabular-nums">${escapeHtml(sale.invoice_number)}</span></div>
                <div class="flex justify-between"><span>Waktu</span><span class="tabular-nums">${escapeHtml(sale.transaction_date)}</span></div>
                <div class="flex justify-between"><span>Metode</span><span class="font-semibold text-ink">${escapeHtml(sale.payment_method_label)}</span></div>
                <div class="flex justify-between"><span>Status</span><span class="font-semibold text-ink">${escapeHtml(sale.status_label)}</span></div>
            </div>
            <div class="space-y-2 border-t border-dashed border-slate-300 py-3">${itemsHtml}</div>
            <div class="space-y-1.5 border-t border-dashed border-slate-300 pt-2.5 text-xs">
                <div class="flex justify-between text-ink-muted"><span>Subtotal</span><span class="tabular-nums">${formatRupiah(sale.total)}</span></div>
                ${sale.discount > 0 ? `<div class="flex justify-between text-success-ink"><span>Diskon</span><span class="tabular-nums">- ${formatRupiah(sale.discount)}</span></div>` : ''}
                <div class="flex justify-between pt-1 text-sm font-extrabold text-ink"><span>Grand Total</span><span class="tabular-nums">${formatRupiah(sale.grand_total)}</span></div>
                <div class="flex justify-between text-ink-muted"><span>Bayar</span><span class="tabular-nums">${formatRupiah(sale.paid_amount)}</span></div>
                <div class="flex justify-between font-bold text-brand-ink"><span>Kembalian</span><span class="tabular-nums">${formatRupiah(sale.change_amount)}</span></div>
            </div>
            ${sale.note ? `<p class="mt-2.5 border-t border-dashed border-slate-300 pt-2 text-[11px] text-ink-muted">Catatan: ${escapeHtml(sale.note)}</p>` : ''}
            <p class="mt-4 border-t border-dashed border-slate-300 pt-2.5 text-center text-[11px] text-ink-muted">Terima kasih telah berkunjung!</p>
        `;
    };

    const renderDrawer = (sale) => {
        currentSale = sale;
        const isPaid = sale.status === 'paid';
        const isPending = sale.status === 'pending';
        const payment = sale.payment || {};

        if (invoiceEl) invoiceEl.textContent = sale.invoice_number;
        if (statusBadgeEl) {
            statusBadgeEl.textContent = sale.status_label;
            if (isPaid) {
                statusBadgeEl.className = 'serbai-pill inline-flex items-center rounded-full bg-success-soft px-2.5 py-1 text-xs font-semibold text-success-ink';
            } else if (isPending) {
                statusBadgeEl.className = 'serbai-pill inline-flex items-center rounded-full bg-warning-soft px-2.5 py-1 text-xs font-semibold text-warning-ink';
            } else {
                statusBadgeEl.className = 'serbai-pill inline-flex items-center rounded-full bg-danger-soft px-2.5 py-1 text-xs font-semibold text-danger-ink';
            }
        }
        if (timeEl) timeEl.textContent = sale.transaction_date;
        if (methodEl) methodEl.textContent = sale.payment_method_label;
        if (providerEl) providerEl.textContent = sale.payment_provider_label || sale.payment_method_label;

        if (paymentExtraEl) {
            const hasRef = Boolean(payment.reference);
            const mdr = Number(payment.estimated_mdr_fee || sale.estimated_mdr_fee || 0);
            paymentExtraEl.classList.toggle('hidden', !hasRef && mdr <= 0);
            if (refEl) refEl.textContent = payment.reference || '—';
            if (mdrRowEl && mdrEl) {
                mdrRowEl.classList.toggle('hidden', mdr <= 0);
                mdrEl.textContent = formatRupiah(mdr);
            }
        }

        if (paymentAlertEl) {
            const alerts = [];
            if (payment.late_gateway_settlement) {
                alerts.push('Pembayaran Midtrans masuk terlambat setelah transaksi ditutup/dialihkan. Periksa mutasi Midtrans untuk proses pengembalian dana manual.');
            }
            if (payment.internal_void_refund_note) {
                alerts.push(payment.internal_void_refund_note);
            }
            if (alerts.length > 0) {
                paymentAlertEl.textContent = alerts.join(' ');
                paymentAlertEl.classList.remove('hidden');
            } else {
                paymentAlertEl.classList.add('hidden');
            }
        }

        pendingActionsEl?.classList.toggle('hidden', !isPending);

        if (syncEl) {
            syncEl.textContent = sale.cash_sync_label;
            syncEl.className = isPaid
                ? 'text-right font-semibold text-brand-ink'
                : (isPending ? 'text-right font-semibold text-warning-ink' : 'text-right font-semibold text-danger-ink');
        }

        if (itemsListEl) {
            itemsListEl.innerHTML = (sale.items || [])
                .map(
                    (item) => `
                    <li class="flex items-start justify-between gap-3 py-3 first:pt-0 last:pb-0">
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-ink">${escapeHtml(item.name)}</p>
                            <p class="mt-0.5 text-xs font-medium text-ink-muted tabular-nums">
                                ${item.quantity} × ${formatRupiah(item.unit_price)}
                                ${item.promotion_name ? `<span class="ml-1 inline-flex rounded-full bg-culinary-soft px-2 py-0.5 text-[10px] font-bold text-culinary">${escapeHtml(item.promotion_name)}</span>` : ''}
                            </p>
                        </div>
                        <p class="shrink-0 text-sm font-bold text-ink tabular-nums">${formatRupiah(item.subtotal)}</p>
                    </li>
                `
                )
                .join('');
        }

        if (subtotalEl) subtotalEl.textContent = formatRupiah(sale.total);
        if (discountEl) {
            discountEl.textContent = sale.discount > 0 ? `- ${formatRupiah(sale.discount)}` : 'Rp 0';
        }
        if (grandTotalEl) grandTotalEl.textContent = formatRupiah(sale.grand_total);
        if (paidEl) paidEl.textContent = formatRupiah(sale.paid_amount);
        if (changeEl) changeEl.textContent = formatRupiah(sale.change_amount);

        if (noteBoxEl && noteTextEl) {
            if (sale.note) {
                noteTextEl.textContent = sale.note;
                noteBoxEl.classList.remove('hidden');
            } else {
                noteBoxEl.classList.add('hidden');
            }
        }

        if (voidSectionEl && voidFormEl) {
            voidSectionEl.classList.toggle('hidden', !isPaid);
            voidFormEl.classList.add('hidden');
            voidFormEl.setAttribute('action', sale.void_url);
            voidToggleBtn?.classList.remove('hidden');
            const reasonField = voidFormEl.querySelector('input[name="reason"]');
            if (reasonField) reasonField.value = '';
            if (voidWarningEl) {
                voidWarningEl.textContent = sale.payment_method === 'qris'
                    ? 'Void transaksi QRIS hanya membatalkan pembukuan internal (kas Void & stok pulih). Pengembalian dana QRIS ke pembeli dilakukan manual/tunai.'
                    : 'Membatalkan transaksi ini akan menandai Buku Kas terkait sebagai Void dan memulihkan stok bahan baku secara otomatis.';
            }
        }

        if (drawerFooterEl) {
            drawerFooterEl.classList.toggle('hidden', isPending);
        }

        if (cashflowLinkEl && sale.cashflow_url) {
            cashflowLinkEl.setAttribute('href', sale.cashflow_url);
        }

        populatePrintable(sale);
    };

    const openDrawer = (saleId, triggerEl = null) => {
        const sale = salesMap[saleId];
        if (!sale || !drawer || !backdrop) {
            return;
        }

        lastTrigger = triggerEl;
        renderDrawer(sale);
        highlightRow(saleId);

        backdrop.classList.remove('hidden');
        drawer.classList.remove('translate-x-full');
        drawer.classList.add('translate-x-0');
        drawer.setAttribute('aria-hidden', 'false');
        document.body.classList.add('overflow-hidden');

        const closeBtn = drawer.querySelector('[data-tx-drawer-close]');
        closeBtn?.focus();
    };

    const closeDrawer = () => {
        if (!drawer || !backdrop) {
            return;
        }

        backdrop.classList.add('hidden');
        drawer.classList.add('translate-x-full');
        drawer.classList.remove('translate-x-0');
        drawer.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('overflow-hidden');
        highlightRow(null);

        if (lastTrigger) {
            lastTrigger.focus();
            lastTrigger = null;
        }
    };

    detailTriggers.forEach((btn) => {
        btn.addEventListener('click', () => {
            const saleId = btn.getAttribute('data-tx-open');
            if (saleId) {
                openDrawer(saleId, btn);
            }
        });
    });

    closeButtons.forEach((btn) => btn.addEventListener('click', closeDrawer));
    backdrop?.addEventListener('click', closeDrawer);

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && drawer?.getAttribute('aria-hidden') === 'false') {
            closeDrawer();
        }
    });

    voidToggleBtn?.addEventListener('click', () => {
        voidToggleBtn.classList.add('hidden');
        voidFormEl?.classList.remove('hidden');
        voidFormEl?.querySelector('input[name="reason"]')?.focus();
    });

    voidCancelBtn?.addEventListener('click', () => {
        voidFormEl?.classList.add('hidden');
        voidToggleBtn?.classList.remove('hidden');
        voidToggleBtn?.focus();
    });

    const reloadToSale = (saleId) => {
        const url = new URL(window.location.href);
        if (saleId) {
            url.searchParams.set('sale', saleId);
        }
        window.location.href = url.toString();
    };

    const qrisModal = createQrisPaymentModal({
        onSettled: (json) => reloadToSale(json.sale?.id || currentSale?.id),
        onCancelled: (json) => reloadToSale(json.sale?.id || currentSale?.id),
        onUpdated: (json) => {
            if (currentSale && json.sale?.id === currentSale.id) {
                currentSale.payment = json.payment;
                salesMap[currentSale.id] = currentSale;
            }
        },
    });

    resumeQrisBtn?.addEventListener('click', () => {
        if (!currentSale || !qrisModal) return;
        qrisModal.open({
            sale: currentSale,
            payment: currentSale.payment || {},
            restaurant: currentSale.restaurant || {},
            actions: currentSale.qris_actions || {},
        });
    });

    reprintBtn?.addEventListener('click', () => {
        if (currentSale) {
            populatePrintable(currentSale);
            window.print();
        }
    });

    const initialSaleId = root.getAttribute('data-initial-sale');
    if (initialSaleId && salesMap[initialSaleId]) {
        openDrawer(initialSaleId);
    }
}
