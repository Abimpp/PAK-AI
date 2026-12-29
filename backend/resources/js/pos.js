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

export function initPosWorkspace() {
    const root = document.querySelector('[data-pos-root]');
    if (!root) {
        return;
    }

    const checkoutUrl = root.getAttribute('data-checkout-url');
    const saleUrlTemplate = root.getAttribute('data-sale-url-template') || '';
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const searchInput = root.querySelector('[data-pos-search]');
    const filterButtons = Array.from(root.querySelectorAll('[data-pos-filter]'));
    const catalogCards = Array.from(root.querySelectorAll('[data-pos-card]'));
    const emptyCatalogEl = root.querySelector('[data-pos-catalog-empty]');

    const cartListEl = root.querySelector('[data-pos-cart-list]');
    const cartEmptyEl = root.querySelector('[data-pos-cart-empty]');
    const clearCartBtn = root.querySelector('[data-pos-clear]');
    const liveStatusEl = root.querySelector('[data-pos-live]');
    const errorBoxEl = root.querySelector('[data-pos-error]');
    const errorTextEl = root.querySelector('[data-pos-error-text]');

    const promoBannerEl = root.querySelector('[data-pos-promo-banner]');
    const promoSummaryEl = root.querySelector('[data-pos-promo-summary]');
    const discountToggleBtn = root.querySelector('[data-pos-discount-toggle]');
    const discountEditorEl = root.querySelector('[data-pos-discount-editor]');
    const manualDiscountInput = root.querySelector('[data-pos-manual-discount]');
    const noteInput = root.querySelector('[data-pos-note]');

    const subtotalCountEl = root.querySelector('[data-pos-subtotal-count]');
    const subtotalAmountEl = root.querySelector('[data-pos-subtotal-amount]');
    const discountAmountEl = root.querySelector('[data-pos-discount-amount]');
    const grandTotalEl = root.querySelector('[data-pos-grand-total]');

    const paymentRadios = Array.from(root.querySelectorAll('input[name="pos_payment_method"]'));
    const cashSectionEl = root.querySelector('[data-pos-cash-section]');
    const nonCashInfoEl = root.querySelector('[data-pos-noncash-info]');
    const nonCashTotalEl = root.querySelector('[data-pos-noncash-total]');
    const paidInput = root.querySelector('[data-pos-paid-input]');
    const quickCashButtons = Array.from(root.querySelectorAll('[data-pos-quick-cash]'));
    const changeRowEl = root.querySelector('[data-pos-change-row]');
    const changeLabelEl = root.querySelector('[data-pos-change-label]');
    const changeAmountEl = root.querySelector('[data-pos-change-amount]');

    const submitBtn = root.querySelector('[data-pos-submit]');
    const submitTextEl = root.querySelector('[data-pos-submit-text]');

    const receiptDialog = document.getElementById('pos-receipt-dialog');
    const receiptWarningsEl = receiptDialog?.querySelector('[data-receipt-warnings]');
    const receiptWarningsListEl = receiptDialog?.querySelector('[data-receipt-warnings-list]');
    const receiptPrintableEl = document.getElementById('pos-receipt-printable');
    const receiptPrintBtn = receiptDialog?.querySelector('[data-receipt-print]');
    const receiptCopyBtn = receiptDialog?.querySelector('[data-receipt-copy]');
    const receiptCopyStatusEl = receiptDialog?.querySelector('[data-receipt-copy-status]');
    const receiptCloseButtons = receiptDialog
        ? Array.from(receiptDialog.querySelectorAll('[data-receipt-close]'))
        : [];

    const state = {
        activeFilter: 'all',
        searchTerm: '',
        cart: new Map(), // key: "product:<id>" | "promo:<id>"
        manualDiscount: 0,
        note: '',
        paymentMethod: 'cash',
        paidAmount: 0,
        paidTouched: false,
        submitting: false,
        lastReceiptText: '',
    };

    const announce = (message) => {
        if (liveStatusEl) {
            liveStatusEl.textContent = message;
        }
    };

    const showError = (message) => {
        if (!errorBoxEl || !errorTextEl) {
            return;
        }
        errorTextEl.textContent = message;
        errorBoxEl.classList.remove('hidden');
    };

    const clearError = () => {
        if (errorBoxEl) {
            errorBoxEl.classList.add('hidden');
        }
    };

    const computeTotals = () => {
        let totalUnits = 0;
        let normalSubtotal = 0;
        let promoDiscount = 0;
        let promoCount = 0;

        state.cart.forEach((entry) => {
            totalUnits += entry.quantity;
            normalSubtotal += entry.normalPrice * entry.quantity;
            if (entry.kind === 'promo') {
                promoCount += entry.quantity;
                promoDiscount += Math.max(0, entry.normalPrice - entry.unitPrice) * entry.quantity;
            }
        });

        const manualDiscount = Math.max(0, Number(state.manualDiscount) || 0);
        const totalDiscount = Math.min(normalSubtotal, promoDiscount + manualDiscount);
        const grandTotal = Math.max(0, normalSubtotal - totalDiscount);

        return {
            totalUnits,
            normalSubtotal,
            promoDiscount,
            promoCount,
            manualDiscount,
            totalDiscount,
            grandTotal,
        };
    };

    const applyCatalogFilter = () => {
        let visibleCount = 0;
        const term = state.searchTerm.trim().toLowerCase();

        catalogCards.forEach((card) => {
            const kind = card.getAttribute('data-kind');
            const categoryId = card.getAttribute('data-category-id') || '';
            const haystack = (card.getAttribute('data-search') || '').toLowerCase();

            let matchesCategory = true;
            if (state.activeFilter === 'promo') {
                matchesCategory = kind === 'promo';
            } else if (state.activeFilter !== 'all') {
                matchesCategory = kind === 'product' && categoryId === state.activeFilter;
            }

            const matchesSearch = term === '' || haystack.includes(term);
            const show = matchesCategory && matchesSearch;
            card.classList.toggle('hidden', !show);
            if (show) {
                visibleCount++;
            }
        });

        if (emptyCatalogEl) {
            emptyCatalogEl.classList.toggle('hidden', visibleCount > 0);
        }
    };

    const syncCatalogBadges = () => {
        catalogCards.forEach((card) => {
            const key = card.getAttribute('data-key');
            const entry = key ? state.cart.get(key) : null;
            const qty = entry ? entry.quantity : 0;
            const badge = card.querySelector('[data-card-qty-badge]');

            const isSelected = qty > 0;
            card.classList.toggle('ring-2', isSelected);
            card.classList.toggle('ring-brand', isSelected);
            card.classList.toggle('border-brand', isSelected);
            card.setAttribute('aria-pressed', isSelected ? 'true' : 'false');

            if (badge) {
                badge.textContent = String(qty);
                badge.classList.toggle('hidden', !isSelected);
                badge.classList.toggle('inline-flex', isSelected);
            }
        });
    };

    const renderCart = () => {
        const totals = computeTotals();
        const isEmpty = state.cart.size === 0;

        if (!state.paidTouched) {
            state.paidAmount = totals.grandTotal;
            if (paidInput) {
                paidInput.value = totals.grandTotal > 0 ? String(Math.round(totals.grandTotal)) : '';
            }
        }

        if (cartEmptyEl) {
            cartEmptyEl.classList.toggle('hidden', !isEmpty);
        }
        if (cartListEl) {
            cartListEl.classList.toggle('hidden', isEmpty);
            cartListEl.innerHTML = '';

            state.cart.forEach((entry, key) => {
                const lineTotal = entry.unitPrice * entry.quantity;
                const li = document.createElement('li');
                li.className = 'flex items-center justify-between gap-3 rounded-xl border border-border-subtle bg-surface px-3.5 py-3';

                const promoChip =
                    entry.kind === 'promo'
                        ? '<span class="ml-1.5 inline-flex items-center rounded-full bg-culinary-soft px-2 py-0.5 text-[10px] font-bold text-culinary">Bundling</span>'
                        : '';

                li.innerHTML = `
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-bold text-ink">${escapeHtml(entry.name)}${promoChip}</p>
                        <p class="mt-0.5 text-xs font-medium text-ink-muted tabular-nums">${formatRupiah(entry.unitPrice)}</p>
                    </div>
                    <div class="flex shrink-0 items-center gap-2.5">
                        <div class="inline-flex items-center rounded-lg border border-border-subtle bg-canvas p-0.5">
                            <button
                                type="button"
                                data-cart-dec="${escapeHtml(key)}"
                                aria-label="Kurangi jumlah ${escapeHtml(entry.name)}"
                                class="inline-flex h-7 w-7 items-center justify-center rounded-md text-ink-muted transition-colors hover:bg-surface hover:text-ink"
                            >−</button>
                            <span class="min-w-7 text-center text-xs font-bold text-ink tabular-nums">${entry.quantity}</span>
                            <button
                                type="button"
                                data-cart-inc="${escapeHtml(key)}"
                                aria-label="Tambah jumlah ${escapeHtml(entry.name)}"
                                class="inline-flex h-7 w-7 items-center justify-center rounded-md text-ink-muted transition-colors hover:bg-surface hover:text-ink"
                            >+</button>
                        </div>
                        <p class="w-20 text-right text-sm font-bold text-ink tabular-nums">${formatRupiah(lineTotal)}</p>
                    </div>
                `;
                cartListEl.appendChild(li);
            });
        }

        if (clearCartBtn) {
            clearCartBtn.disabled = isEmpty;
            clearCartBtn.classList.toggle('opacity-40', isEmpty);
            clearCartBtn.classList.toggle('pointer-events-none', isEmpty);
        }

        if (promoSummaryEl && promoBannerEl) {
            if (totals.totalDiscount > 0) {
                const parts = [];
                if (totals.promoDiscount > 0) {
                    parts.push(`Promo Bundling (-${formatRupiah(totals.promoDiscount)})`);
                }
                if (totals.manualDiscount > 0) {
                    parts.push(`Diskon Manual (-${formatRupiah(totals.manualDiscount)})`);
                }
                promoSummaryEl.textContent = `Promo/Diskon Terpasang: ${parts.join(' + ')}`;
            } else {
                promoSummaryEl.textContent = 'Tambah diskon manual atau catatan pesanan';
            }
        }

        if (subtotalCountEl) {
            subtotalCountEl.textContent = `Subtotal (${totals.totalUnits} item)`;
        }
        if (subtotalAmountEl) {
            subtotalAmountEl.textContent = formatRupiah(totals.normalSubtotal);
        }
        if (discountAmountEl) {
            discountAmountEl.textContent = totals.totalDiscount > 0
                ? `- ${formatRupiah(totals.totalDiscount)}`
                : 'Rp 0';
        }
        if (grandTotalEl) {
            grandTotalEl.textContent = formatRupiah(totals.grandTotal);
        }
        if (nonCashTotalEl) {
            nonCashTotalEl.textContent = formatRupiah(totals.grandTotal);
        }

        const isCash = state.paymentMethod === 'cash';
        cashSectionEl?.classList.toggle('hidden', !isCash);
        nonCashInfoEl?.classList.toggle('hidden', isCash);

        const diff = (Number(state.paidAmount) || 0) - totals.grandTotal;
        if (changeRowEl && changeLabelEl && changeAmountEl) {
            const isShort = !isEmpty && isCash && diff < 0;
            changeRowEl.classList.toggle('bg-brand-soft', !isShort);
            changeRowEl.classList.toggle('text-brand-ink', !isShort);
            changeRowEl.classList.toggle('bg-danger-soft', isShort);
            changeRowEl.classList.toggle('text-danger-ink', isShort);

            if (isShort) {
                changeLabelEl.textContent = 'Pembayaran Kurang';
                changeAmountEl.textContent = formatRupiah(Math.abs(diff));
            } else {
                changeLabelEl.textContent = 'Kembalian';
                changeAmountEl.textContent = formatRupiah(Math.max(0, diff));
            }
        }

        quickCashButtons.forEach((btn) => {
            const mode = btn.getAttribute('data-pos-quick-cash');
            const amount = mode === 'exact' ? totals.grandTotal : Number(mode);
            const active = !isEmpty && isCash && Number(state.paidAmount) === amount && amount > 0;
            btn.classList.toggle('border-brand', active);
            btn.classList.toggle('bg-brand-soft', active);
            btn.classList.toggle('text-brand-ink', active);
            btn.classList.toggle('border-border-subtle', !active);
            btn.classList.toggle('bg-surface', !active);
            btn.classList.toggle('text-ink', !active);
        });

        const canSubmit =
            !state.submitting &&
            !isEmpty &&
            (!isCash || (Number(state.paidAmount) || 0) >= totals.grandTotal);

        if (submitBtn) {
            submitBtn.disabled = !canSubmit;
            submitBtn.classList.toggle('opacity-50', !canSubmit);
            submitBtn.classList.toggle('cursor-not-allowed', !canSubmit);
        }

        if (submitTextEl && !state.submitting) {
            submitTextEl.textContent = isCash
                ? 'Proses Pembayaran & Simpan Transaksi'
                : 'Buat QRIS & Proses Pembayaran';
        }

        syncCatalogBadges();
    };

    const addItemFromCard = (card) => {
        clearError();
        const key = card.getAttribute('data-key');
        const kind = card.getAttribute('data-kind');
        const id = card.getAttribute('data-id');
        const name = card.getAttribute('data-name') || 'Menu';
        const unitPrice = Number(card.getAttribute('data-price')) || 0;
        const normalPrice = Number(card.getAttribute('data-normal-price')) || unitPrice;

        if (!key || !id) {
            return;
        }

        const existing = state.cart.get(key);
        if (existing) {
            existing.quantity += 1;
        } else {
            state.cart.set(key, {
                kind,
                id,
                name,
                unitPrice,
                normalPrice,
                quantity: 1,
            });
        }

        announce(`${name} ditambahkan ke keranjang.`);
        renderCart();
    };

    const updateQuantity = (key, delta) => {
        clearError();
        const entry = state.cart.get(key);
        if (!entry) {
            return;
        }

        entry.quantity += delta;
        if (entry.quantity <= 0) {
            state.cart.delete(key);
            announce(`${entry.name} dihapus dari keranjang.`);
        } else {
            announce(`Jumlah ${entry.name} menjadi ${entry.quantity}.`);
        }

        renderCart();
    };

    const resetCart = () => {
        state.cart.clear();
        state.manualDiscount = 0;
        state.note = '';
        state.paidAmount = 0;
        state.paidTouched = false;
        if (manualDiscountInput) manualDiscountInput.value = '';
        if (noteInput) noteInput.value = '';
        if (paidInput) paidInput.value = '';
        clearError();
        renderCart();
    };

    const openReceiptDialog = (data) => {
        if (!receiptDialog || !receiptPrintableEl) {
            return;
        }

        const sale = data.sale;
        const restaurant = data.restaurant;
        const warnings = Array.isArray(data.stock_warnings) ? data.stock_warnings : [];

        if (receiptWarningsEl && receiptWarningsListEl) {
            if (warnings.length > 0) {
                receiptWarningsEl.classList.remove('hidden');
                receiptWarningsListEl.innerHTML = warnings
                    .map(
                        (w) =>
                            `<li><strong>${escapeHtml(w.name)}</strong> tersisa ${escapeHtml(w.stock_label)} (batas min. ${escapeHtml(w.minimum_label)}).</li>`
                    )
                    .join('');
            } else {
                receiptWarningsEl.classList.add('hidden');
                receiptWarningsListEl.innerHTML = '';
            }
        }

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

        receiptPrintableEl.innerHTML = `
            <div class="text-center">
                <p class="text-sm font-extrabold text-ink">${escapeHtml(restaurant.name)}</p>
                ${restaurant.address ? `<p class="mt-0.5 text-[11px] text-ink-muted">${escapeHtml(restaurant.address)}</p>` : ''}
                ${restaurant.phone ? `<p class="text-[11px] text-ink-muted">${escapeHtml(restaurant.phone)}</p>` : ''}
            </div>

            <div class="my-3 border-t border-dashed border-slate-300 pt-2.5 text-[11px] text-ink-muted space-y-1">
                <div class="flex justify-between"><span>No. Nota</span><span class="font-bold text-ink tabular-nums">${escapeHtml(sale.invoice_number)}</span></div>
                <div class="flex justify-between"><span>Waktu</span><span class="tabular-nums">${escapeHtml(sale.transaction_date)}</span></div>
                <div class="flex justify-between"><span>Metode</span><span class="font-semibold text-ink">${escapeHtml(sale.payment_method_label)}</span></div>
            </div>

            <div class="space-y-2 border-t border-dashed border-slate-300 py-3">
                ${itemsHtml}
            </div>

            <div class="space-y-1.5 border-t border-dashed border-slate-300 pt-2.5 text-xs">
                <div class="flex justify-between text-ink-muted"><span>Subtotal</span><span class="tabular-nums">${formatRupiah(sale.total)}</span></div>
                ${sale.discount > 0 ? `<div class="flex justify-between text-success-ink"><span>Diskon</span><span class="tabular-nums">- ${formatRupiah(sale.discount)}</span></div>` : ''}
                <div class="flex justify-between pt-1 text-sm font-extrabold text-ink"><span>Grand Total</span><span class="tabular-nums">${formatRupiah(sale.grand_total)}</span></div>
                <div class="flex justify-between text-ink-muted"><span>Bayar (${escapeHtml(sale.payment_method_label)})</span><span class="tabular-nums">${formatRupiah(sale.paid_amount)}</span></div>
                <div class="flex justify-between font-bold text-brand-ink"><span>Kembalian</span><span class="tabular-nums">${formatRupiah(sale.change_amount)}</span></div>
            </div>

            ${sale.note ? `<p class="mt-2.5 border-t border-dashed border-slate-300 pt-2 text-[11px] text-ink-muted">Catatan: ${escapeHtml(sale.note)}</p>` : ''}

            <p class="mt-4 border-t border-dashed border-slate-300 pt-2.5 text-center text-[11px] text-ink-muted">
                Terima kasih telah berkunjung!
            </p>
        `;

        const textLines = [
            `*${restaurant.name}*`,
            `Nota: ${sale.invoice_number}`,
            `Waktu: ${sale.transaction_date}`,
            `Metode: ${sale.payment_method_label}`,
            '------------------------',
            ...(sale.items || []).map(
                (i) => `${i.quantity}x ${i.name} — ${formatRupiah(i.subtotal)}`
            ),
            '------------------------',
            `Subtotal: ${formatRupiah(sale.total)}`,
            ...(sale.discount > 0 ? [`Diskon: - ${formatRupiah(sale.discount)}`] : []),
            `*Grand Total: ${formatRupiah(sale.grand_total)}*`,
            `Bayar: ${formatRupiah(sale.paid_amount)}`,
            `Kembalian: ${formatRupiah(sale.change_amount)}`,
            'Terima kasih telah berkunjung!',
        ];
        state.lastReceiptText = textLines.join('\n');

        if (receiptCopyStatusEl) {
            receiptCopyStatusEl.textContent = '';
        }

        if (typeof receiptDialog.showModal === 'function') {
            receiptDialog.showModal();
        } else {
            receiptDialog.setAttribute('open', '');
        }
    };

    const qrisModal = createQrisPaymentModal({
        onSettled: (settledJson) => {
            announce(`Transaksi ${settledJson.sale.invoice_number} lunas dan tersimpan.`);
            openReceiptDialog(settledJson);
        },
        onCancelled: (cancelledJson) => {
            showError(cancelledJson.message || 'Tagihan QRIS dibatalkan. Stok dan Buku Arus Kas tidak berubah.');
        },
    });

    // Event bindings
    catalogCards.forEach((card) => {
        card.addEventListener('click', () => addItemFromCard(card));
    });

    filterButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            state.activeFilter = btn.getAttribute('data-pos-filter') || 'all';
            filterButtons.forEach((b) => {
                const isSelected = b === btn;
                const isPromoBtn = b.getAttribute('data-pos-filter') === 'promo';
                b.setAttribute('aria-pressed', isSelected ? 'true' : 'false');

                if (isSelected) {
                    b.className = isPromoBtn
                        ? 'inline-flex min-h-9 shrink-0 items-center gap-1.5 rounded-full border border-amber-500 bg-amber-400 px-4 text-xs font-bold text-slate-950 transition-colors'
                        : 'inline-flex min-h-9 shrink-0 items-center gap-1.5 rounded-full border border-brand bg-brand px-4 text-xs font-semibold text-white transition-colors';
                } else {
                    b.className = isPromoBtn
                        ? 'inline-flex min-h-9 shrink-0 items-center gap-1.5 rounded-full border border-amber-400/90 bg-culinary-soft px-4 text-xs font-semibold text-culinary transition-colors hover:bg-amber-100'
                        : 'inline-flex min-h-9 shrink-0 items-center gap-1.5 rounded-full border border-border-subtle bg-surface px-4 text-xs font-semibold text-ink-muted transition-colors hover:border-slate-300 hover:text-ink';
                }
            });
            applyCatalogFilter();
        });
    });

    searchInput?.addEventListener('input', () => {
        state.searchTerm = searchInput.value;
        applyCatalogFilter();
    });

    cartListEl?.addEventListener('click', (event) => {
        const decBtn = event.target.closest('[data-cart-dec]');
        if (decBtn) {
            updateQuantity(decBtn.getAttribute('data-cart-dec'), -1);
            return;
        }
        const incBtn = event.target.closest('[data-cart-inc]');
        if (incBtn) {
            updateQuantity(incBtn.getAttribute('data-cart-inc'), 1);
        }
    });

    clearCartBtn?.addEventListener('click', () => {
        resetCart();
        announce('Keranjang pesanan dikosongkan.');
    });

    discountToggleBtn?.addEventListener('click', () => {
        const isHidden = discountEditorEl?.classList.toggle('hidden');
        discountToggleBtn.setAttribute('aria-expanded', isHidden ? 'false' : 'true');
        if (!isHidden) {
            manualDiscountInput?.focus();
        }
    });

    manualDiscountInput?.addEventListener('input', () => {
        state.manualDiscount = Math.max(0, Number(manualDiscountInput.value) || 0);
        renderCart();
    });

    noteInput?.addEventListener('input', () => {
        state.note = noteInput.value;
    });

    paymentRadios.forEach((radio) => {
        radio.addEventListener('change', () => {
            if (!radio.checked) {
                return;
            }
            state.paymentMethod = radio.value;
            if (state.paymentMethod !== 'cash') {
                state.paidTouched = false;
            }
            renderCart();
        });
    });

    paidInput?.addEventListener('input', () => {
        state.paidTouched = true;
        state.paidAmount = Math.max(0, Number(paidInput.value) || 0);
        renderCart();
    });

    quickCashButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const totals = computeTotals();
            const mode = btn.getAttribute('data-pos-quick-cash');
            const targetAmount = mode === 'exact' ? totals.grandTotal : Number(mode) || 0;
            state.paidTouched = mode !== 'exact';
            state.paidAmount = targetAmount;
            if (paidInput) {
                paidInput.value = targetAmount > 0 ? String(Math.round(targetAmount)) : '';
            }
            renderCart();
        });
    });

    submitBtn?.addEventListener('click', async () => {
        if (state.submitting || state.cart.size === 0 || !checkoutUrl) {
            return;
        }

        clearError();
        const totals = computeTotals();

        if (state.paymentMethod === 'cash' && (Number(state.paidAmount) || 0) < totals.grandTotal) {
            showError('Jumlah bayar tunai masih kurang dari Grand Total.');
            paidInput?.focus();
            return;
        }

        const items = [];
        const promotions = [];
        state.cart.forEach((entry) => {
            if (entry.kind === 'promo') {
                promotions.push({ promotion_id: entry.id, quantity: entry.quantity });
            } else {
                items.push({ product_id: entry.id, quantity: entry.quantity });
            }
        });

        state.submitting = true;
        if (submitTextEl) {
            submitTextEl.textContent = state.paymentMethod === 'qris'
                ? 'Membuat Tagihan QRIS...'
                : 'Menyimpan Transaksi...';
        }
        renderCart();

        try {
            const response = await fetch(checkoutUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    items,
                    promotions,
                    payment_method: state.paymentMethod,
                    discount: state.manualDiscount,
                    paid_amount: state.paymentMethod === 'cash' ? state.paidAmount : totals.grandTotal,
                    note: state.note.trim() || null,
                }),
            });

            const json = await response.json();

            if (!response.ok) {
                const firstError =
                    json?.errors && Object.values(json.errors)[0]?.[0]
                        ? Object.values(json.errors)[0][0]
                        : json?.message || 'Gagal memproses pembayaran. Periksa kembali pesanan Anda.';
                showError(firstError);
                return;
            }

            resetCart();

            if (json.sale?.is_pending && qrisModal && saleUrlTemplate) {
                const base = saleUrlTemplate.replace('__SALE__', encodeURIComponent(json.sale.id));
                announce(`Tagihan QRIS ${json.sale.invoice_number} menunggu pembayaran.`);
                qrisModal.open({
                    sale: json.sale,
                    payment: json.payment,
                    restaurant: json.restaurant,
                    actions: {
                        status_url: `${base}/payment-status`,
                        confirm_url: `${base}/confirm`,
                        simulate_url: `${base}/simulate-paid`,
                        switch_cash_url: `${base}/switch-cash`,
                        cancel_url: `${base}/cancel`,
                        regenerate_url: `${base}/regenerate-qris`,
                    },
                });
                return;
            }

            announce(`Transaksi ${json.sale.invoice_number} berhasil disimpan.`);
            openReceiptDialog(json);
        } catch {
            showError('Koneksi terputus saat menyimpan transaksi. Silakan coba lagi.');
        } finally {
            state.submitting = false;
            renderCart();
        }
    });

    receiptPrintBtn?.addEventListener('click', () => {
        window.print();
    });

    receiptCopyBtn?.addEventListener('click', async () => {
        if (!state.lastReceiptText) {
            return;
        }
        try {
            await navigator.clipboard.writeText(state.lastReceiptText);
            if (receiptCopyStatusEl) {
                receiptCopyStatusEl.textContent = 'Ringkasan struk berhasil disalin!';
            }
        } catch {
            if (receiptCopyStatusEl) {
                receiptCopyStatusEl.textContent = 'Gagal menyalin otomatis. Gunakan tombol Cetak Struk.';
            }
        }
    });

    receiptCloseButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            if (typeof receiptDialog?.close === 'function') {
                receiptDialog.close();
            } else {
                receiptDialog?.removeAttribute('open');
            }
            searchInput?.focus();
        });
    });

    renderCart();
}
