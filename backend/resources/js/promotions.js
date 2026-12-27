const rupiahFormatter = new Intl.NumberFormat('id-ID', {
    maximumFractionDigits: 0,
});

function formatRupiah(value) {
    return `Rp ${rupiahFormatter.format(Math.round(Math.max(0, Number(value) || 0)))}`;
}

function escapeHtml(str) {
    return String(str ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

export function initPromotionsPage() {
    const root = document.querySelector('[data-promotions-root]');
    if (!root) {
        return;
    }

    const promosScript = document.getElementById('promo-payloads-data');
    const productsScript = document.getElementById('promo-products-data');

    let promoMap = {};
    let products = [];
    let productMap = {};

    try {
        promoMap = JSON.parse(promosScript?.textContent || '{}');
        products = JSON.parse(productsScript?.textContent || '[]');
        products.forEach((p) => {
            productMap[p.id] = p;
        });
    } catch {
        return;
    }

    const drawer = document.getElementById('promo-form-drawer');
    const backdrop = document.getElementById('promo-drawer-backdrop');
    const form = drawer?.querySelector('[data-promo-form]');
    const methodInput = drawer?.querySelector('[data-promo-method]');
    const titleEl = drawer?.querySelector('[data-promo-drawer-title]');
    const submitLabelEl = drawer?.querySelector('[data-promo-submit-label]');
    const deleteForm = drawer?.querySelector('[data-promo-delete-form]');

    const nameInput = drawer?.querySelector('[data-pf-name]');
    const typeSelect = drawer?.querySelector('[data-pf-type]');
    const descInput = drawer?.querySelector('[data-pf-desc]');
    const startInput = drawer?.querySelector('[data-pf-start]');
    const endInput = drawer?.querySelector('[data-pf-end]');
    const priceInput = drawer?.querySelector('[data-pf-price]');
    const rowsEl = drawer?.querySelector('[data-pf-rows]');
    const addRowBtn = drawer?.querySelector('[data-pf-add-row]');
    const quickBtns = drawer ? Array.from(drawer.querySelectorAll('[data-pf-quick]')) : [];

    const normalPreviewEl = drawer?.querySelector('[data-pf-normal-preview]');
    const promoPreviewEl = drawer?.querySelector('[data-pf-promo-preview]');
    const savingsPreviewEl = drawer?.querySelector('[data-pf-savings-preview]');

    const createUrl = root.getAttribute('data-create-url') || '/promotions';
    let lastTrigger = null;
    let rowCounter = 0;

    const computeNormalTotal = () => {
        if (!rowsEl) return 0;
        let total = 0;
        rowsEl.querySelectorAll('[data-pf-row]').forEach((row) => {
            const pid = row.querySelector('[data-row-prod]')?.value;
            const qty = Math.max(1, Number(row.querySelector('[data-row-qty]')?.value) || 1);
            const product = productMap[pid];
            if (product) {
                total += Number(product.selling_price || 0) * qty;
            }
        });
        return Math.round(total);
    };

    const updatePricePreview = () => {
        const normal = computeNormalTotal();
        const promoPrice = Math.max(0, Number(priceInput?.value) || 0);
        const savings = normal - promoPrice;

        if (normalPreviewEl) normalPreviewEl.textContent = formatRupiah(normal);
        if (promoPreviewEl) promoPreviewEl.textContent = formatRupiah(promoPrice);

        if (savingsPreviewEl) {
            if (normal <= 0) {
                savingsPreviewEl.textContent = 'Pilih produk untuk menghitung harga normal';
                savingsPreviewEl.className = 'mt-1 text-xs font-medium text-ink-muted';
            } else if (savings > 0) {
                const pct = Math.round((savings / normal) * 100);
                savingsPreviewEl.textContent = `Pelanggan hemat ${formatRupiah(savings)} (${pct}%)`;
                savingsPreviewEl.className = 'mt-1 text-xs font-bold text-brand-ink tabular-nums';
            } else if (promoPrice > 0) {
                savingsPreviewEl.textContent = 'Harga promo tidak lebih murah dari harga normal.';
                savingsPreviewEl.className = 'mt-1 text-xs font-semibold text-warning-ink';
            } else {
                savingsPreviewEl.textContent = 'Masukkan harga bundling/promo yang diinginkan.';
                savingsPreviewEl.className = 'mt-1 text-xs font-medium text-ink-muted';
            }
        }
    };

    const appendProductRow = (productId = '', qty = 1, role = 'item') => {
        if (!rowsEl || products.length === 0) return;

        const idx = rowCounter++;
        const chosenId = productId || products[0]?.id || '';
        const optionsHtml = products
            .map(
                (p) =>
                    `<option value="${escapeHtml(p.id)}" ${p.id === chosenId ? 'selected' : ''}>${escapeHtml(p.name)} (${formatRupiah(p.selling_price)})</option>`
            )
            .join('');

        const wrapper = document.createElement('div');
        wrapper.setAttribute('data-pf-row', String(idx));
        wrapper.className = 'flex items-center gap-2 rounded-xl border border-border-subtle bg-canvas p-2.5';

        wrapper.innerHTML = `
            <div class="min-w-0 flex-1">
                <label for="pf-prod-${idx}" class="sr-only">Pilih produk bundling</label>
                <select id="pf-prod-${idx}" name="items[${idx}][product_id]" data-row-prod class="h-9 w-full rounded-lg border border-border-input bg-surface px-2.5 text-xs font-semibold text-ink">
                    ${optionsHtml}
                </select>
            </div>
            <div class="w-16 shrink-0">
                <label for="pf-qty-${idx}" class="sr-only">Jumlah produk</label>
                <input id="pf-qty-${idx}" type="number" min="1" max="99" name="items[${idx}][quantity]" value="${escapeHtml(qty)}" data-row-qty required class="h-9 w-full rounded-lg border border-border-input bg-surface px-2 text-center text-xs font-bold text-ink tabular-nums">
            </div>
            <input type="hidden" name="items[${idx}][item_role]" value="${escapeHtml(role)}">
            <button type="button" data-row-remove aria-label="Hapus produk dari promo" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-danger hover:bg-danger-soft">×</button>
        `;

        wrapper.querySelector('[data-row-prod]')?.addEventListener('change', updatePricePreview);
        wrapper.querySelector('[data-row-qty]')?.addEventListener('input', updatePricePreview);
        wrapper.querySelector('[data-row-remove]')?.addEventListener('click', () => {
            wrapper.remove();
            updatePricePreview();
        });

        rowsEl.appendChild(wrapper);
        updatePricePreview();
    };

    const openDrawer = (triggerEl = null) => {
        if (!drawer || !backdrop) return;
        lastTrigger = triggerEl;
        backdrop.classList.remove('hidden');
        drawer.classList.remove('translate-x-full');
        drawer.classList.add('translate-x-0');
        drawer.setAttribute('aria-hidden', 'false');
        document.body.classList.add('overflow-hidden');
        nameInput?.focus();
    };

    const closeDrawer = () => {
        if (!drawer || !backdrop) return;
        backdrop.classList.add('hidden');
        drawer.classList.add('translate-x-full');
        drawer.classList.remove('translate-x-0');
        drawer.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('overflow-hidden');
        if (lastTrigger) {
            lastTrigger.focus();
            lastTrigger = null;
        }
    };

    const openCreateMode = (triggerEl = null) => {
        if (form) form.setAttribute('action', createUrl);
        if (methodInput) methodInput.value = 'POST';
        if (titleEl) titleEl.textContent = 'Buat Promo Bundling Baru';
        if (submitLabelEl) submitLabelEl.textContent = 'Simpan & Aktifkan Promo';
        deleteForm?.classList.add('hidden');

        if (nameInput) nameInput.value = '';
        if (typeSelect) typeSelect.value = 'bundling';
        if (descInput) descInput.value = '';
        if (startInput) startInput.value = new Date().toISOString().slice(0, 10);
        if (endInput) endInput.value = '';
        if (priceInput) priceInput.value = '';

        if (rowsEl) {
            rowsEl.innerHTML = '';
            rowCounter = 0;
            if (products.length > 0) {
                appendProductRow(products[0].id, 1);
            }
            if (products.length > 1) {
                appendProductRow(products[1].id, 1);
            }
        }

        updatePricePreview();
        openDrawer(triggerEl);
    };

    const openEditMode = (promoId, triggerEl = null) => {
        const promo = promoMap[promoId];
        if (!promo) return;

        if (form) form.setAttribute('action', promo.update_url);
        if (methodInput) methodInput.value = 'PUT';
        if (titleEl) titleEl.textContent = 'Edit Promo & Bundling';
        if (submitLabelEl) submitLabelEl.textContent = 'Simpan Perubahan';

        if (deleteForm) {
            deleteForm.setAttribute('action', promo.destroy_url);
            deleteForm.classList.remove('hidden');
        }

        if (nameInput) nameInput.value = promo.name || '';
        if (typeSelect) typeSelect.value = promo.type || 'bundling';
        if (descInput) descInput.value = promo.description || '';
        if (startInput) startInput.value = promo.start_date || '';
        if (endInput) endInput.value = promo.end_date || '';
        if (priceInput) priceInput.value = String(Math.round(promo.promo_price || 0));

        if (rowsEl) {
            rowsEl.innerHTML = '';
            rowCounter = 0;
            if (Array.isArray(promo.items) && promo.items.length > 0) {
                promo.items.forEach((item) => appendProductRow(item.product_id, item.quantity, item.item_role || 'item'));
            } else if (products.length > 0) {
                appendProductRow(products[0].id, 1);
            }
        }

        updatePricePreview();
        openDrawer(triggerEl);
    };

    document.querySelectorAll('[data-promo-open-create]').forEach((btn) => {
        btn.addEventListener('click', () => openCreateMode(btn));
    });

    root.querySelectorAll('[data-promo-open-edit]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const id = btn.getAttribute('data-promo-open-edit');
            if (id) openEditMode(id, btn);
        });
    });

    drawer?.querySelectorAll('[data-promo-close]').forEach((btn) => {
        btn.addEventListener('click', closeDrawer);
    });
    backdrop?.addEventListener('click', closeDrawer);

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && drawer?.getAttribute('aria-hidden') === 'false') {
            closeDrawer();
        }
    });

    addRowBtn?.addEventListener('click', () => appendProductRow('', 1));
    priceInput?.addEventListener('input', updatePricePreview);

    quickBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            const normal = computeNormalTotal();
            if (normal <= 0 || !priceInput) return;

            const mode = btn.getAttribute('data-pf-quick');
            let target = normal;
            if (mode === 'pct10') {
                target = Math.max(500, Math.floor((normal * 0.9) / 500) * 500);
            } else if (mode === 'pct15') {
                target = Math.max(500, Math.floor((normal * 0.85) / 500) * 500);
            } else if (mode === 'flat3000') {
                target = Math.max(500, normal - 3000);
            }
            priceInput.value = String(target);
            updatePricePreview();
        });
    });

    if (drawer?.getAttribute('data-open-on-load') === 'true') {
        openCreateMode();
    }
}
