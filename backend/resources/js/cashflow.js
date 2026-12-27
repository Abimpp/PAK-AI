const OUT_CATEGORIES = ['belanja_bahan', 'operasional', 'gaji', 'cicilan', 'prive', 'lainnya'];
const IN_CATEGORIES = ['penjualan', 'modal', 'pinjaman', 'lainnya'];

const UNIT_OPTIONS_BY_BASE = {
    gram: [
        { value: 'kg', label: 'kg' },
        { value: 'gram', label: 'gram' },
        { value: 'ons', label: 'ons' },
    ],
    ml: [
        { value: 'liter', label: 'liter' },
        { value: 'ml', label: 'ml' },
    ],
    pcs: [
        { value: 'pcs', label: 'pcs' },
        { value: 'lusin', label: 'lusin' },
        { value: 'krat', label: 'krat' },
    ],
};

function escapeHtml(str) {
    return String(str ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

export function initCashflowPage() {
    const root = document.querySelector('[data-cashflow-root]');
    if (!root) {
        return;
    }

    const createDialog = document.getElementById('cashflow-create-dialog');
    const openCreateButtons = Array.from(document.querySelectorAll('[data-cashflow-open-modal]'));
    const closeCreateButtons = createDialog
        ? Array.from(createDialog.querySelectorAll('[data-cashflow-close-modal]'))
        : [];

    const typeInput = createDialog?.querySelector('[data-cf-type-input]');
    const typeButtons = createDialog ? Array.from(createDialog.querySelectorAll('[data-cf-type-btn]')) : [];
    const categorySelect = createDialog?.querySelector('[data-cf-category]');
    const amountInput = createDialog?.querySelector('[data-cf-amount]');
    const purchaseSection = createDialog?.querySelector('[data-cf-purchase-section]');
    const purchaseRowsEl = createDialog?.querySelector('[data-cf-purchase-rows]');
    const addPurchaseBtn = createDialog?.querySelector('[data-cf-add-purchase]');
    const ingredientsScript = document.getElementById('cf-ingredients-data');

    const voidDialog = document.getElementById('cashflow-void-dialog');
    const voidForm = voidDialog?.querySelector('[data-cf-void-form]');
    const voidLabelEl = voidDialog?.querySelector('[data-cf-void-label]');
    const voidTriggers = Array.from(root.querySelectorAll('[data-cf-void-open]'));
    const voidCloseButtons = voidDialog
        ? Array.from(voidDialog.querySelectorAll('[data-cf-void-close]'))
        : [];

    let ingredients = [];
    if (ingredientsScript) {
        try {
            ingredients = JSON.parse(ingredientsScript.textContent || '[]');
        } catch {
            ingredients = [];
        }
    }

    let rowIndex = 0;

    const showModal = (dialog) => {
        if (!dialog) return;
        if (typeof dialog.showModal === 'function') {
            dialog.showModal();
        } else {
            dialog.setAttribute('open', '');
        }
    };

    const closeModal = (dialog) => {
        if (!dialog) return;
        if (typeof dialog.close === 'function') {
            dialog.close();
        } else {
            dialog.removeAttribute('open');
        }
    };

    const syncPurchaseVisibility = () => {
        if (!purchaseSection || !typeInput || !categorySelect) {
            return;
        }
        const shouldShow = typeInput.value === 'out' && categorySelect.value === 'belanja_bahan';
        purchaseSection.classList.toggle('hidden', !shouldShow);
    };

    const syncCategoryOptions = (typeValue) => {
        if (!categorySelect) return;
        const allowed = typeValue === 'in' ? IN_CATEGORIES : OUT_CATEGORIES;
        const options = Array.from(categorySelect.options);

        let firstVisible = null;
        options.forEach((opt) => {
            const isAllowed = allowed.includes(opt.value);
            opt.hidden = !isAllowed;
            opt.disabled = !isAllowed;
            if (isAllowed && firstVisible === null) {
                firstVisible = opt.value;
            }
        });

        if (!allowed.includes(categorySelect.value) && firstVisible) {
            categorySelect.value = firstVisible;
        }

        syncPurchaseVisibility();
    };

    const setType = (typeValue) => {
        if (!typeInput) return;
        typeInput.value = typeValue;

        typeButtons.forEach((btn) => {
            const btnType = btn.getAttribute('data-cf-type-btn');
            const isActive = btnType === typeValue;
            btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');

            if (isActive && btnType === 'out') {
                btn.className = 'flex min-h-10 flex-1 items-center justify-center rounded-lg bg-danger-soft text-xs font-bold text-danger-ink transition-colors';
            } else if (isActive && btnType === 'in') {
                btn.className = 'flex min-h-10 flex-1 items-center justify-center rounded-lg bg-success-soft text-xs font-bold text-success-ink transition-colors';
            } else {
                btn.className = 'flex min-h-10 flex-1 items-center justify-center rounded-lg text-xs font-semibold text-ink-muted transition-colors hover:text-ink';
            }
        });

        syncCategoryOptions(typeValue);
    };

    const recalculateAmountFromRows = () => {
        if (!purchaseRowsEl || !amountInput) return;
        const rows = Array.from(purchaseRowsEl.querySelectorAll('[data-purchase-row]'));
        if (rows.length === 0) return;

        let total = 0;
        rows.forEach((row) => {
            const qty = Number(row.querySelector('[data-row-qty]')?.value) || 0;
            const price = Number(row.querySelector('[data-row-price]')?.value) || 0;
            if (qty > 0 && price > 0) {
                total += qty * price;
            }
        });

        if (total > 0) {
            amountInput.value = String(Math.round(total));
        }
    };

    const buildUnitOptionsHtml = (baseUnit) => {
        const key = String(baseUnit || '').toLowerCase();
        const opts = UNIT_OPTIONS_BY_BASE[key] || [{ value: baseUnit || 'pcs', label: baseUnit || 'pcs' }];
        return opts
            .map((o) => `<option value="${escapeHtml(o.value)}">${escapeHtml(o.label)}</option>`)
            .join('');
    };

    const addPurchaseRow = () => {
        if (!purchaseRowsEl || ingredients.length === 0) return;

        const idx = rowIndex++;
        const firstIng = ingredients[0];
        const ingOptions = ingredients
            .map(
                (ing) =>
                    `<option value="${escapeHtml(ing.id)}" data-unit="${escapeHtml(ing.unit)}">${escapeHtml(ing.name)}</option>`
            )
            .join('');

        const wrapper = document.createElement('div');
        wrapper.setAttribute('data-purchase-row', String(idx));
        wrapper.className = 'grid grid-cols-12 items-end gap-2 rounded-xl border border-border-subtle bg-canvas p-2.5';

        wrapper.innerHTML = `
            <div class="col-span-12 sm:col-span-5">
                <label for="pi-ing-${idx}" class="mb-1 block text-[11px] font-semibold text-ink-muted">Bahan Baku</label>
                <select id="pi-ing-${idx}" name="purchase_items[${idx}][ingredient_id]" data-row-ing class="h-9 w-full rounded-lg border border-border-input bg-surface px-2 text-xs font-medium text-ink">
                    ${ingOptions}
                </select>
            </div>
            <div class="col-span-4 sm:col-span-2">
                <label for="pi-qty-${idx}" class="mb-1 block text-[11px] font-semibold text-ink-muted">Jumlah</label>
                <input id="pi-qty-${idx}" type="number" step="0.1" min="0.01" name="purchase_items[${idx}][quantity]" data-row-qty placeholder="5" class="h-9 w-full rounded-lg border border-border-input bg-surface px-2 text-xs font-semibold text-ink tabular-nums">
            </div>
            <div class="col-span-4 sm:col-span-2">
                <label for="pi-unit-${idx}" class="mb-1 block text-[11px] font-semibold text-ink-muted">Satuan</label>
                <select id="pi-unit-${idx}" name="purchase_items[${idx}][input_unit]" data-row-unit class="h-9 w-full rounded-lg border border-border-input bg-surface px-2 text-xs font-medium text-ink">
                    ${buildUnitOptionsHtml(firstIng?.unit)}
                </select>
            </div>
            <div class="col-span-4 sm:col-span-2">
                <label for="pi-price-${idx}" class="mb-1 block text-[11px] font-semibold text-ink-muted">Harga/Sat</label>
                <input id="pi-price-${idx}" type="number" step="100" min="1" name="purchase_items[${idx}][unit_price]" data-row-price placeholder="35000" class="h-9 w-full rounded-lg border border-border-input bg-surface px-2 text-xs font-semibold text-ink tabular-nums">
            </div>
            <div class="col-span-12 flex justify-end sm:col-span-1">
                <button type="button" data-row-remove aria-label="Hapus baris bahan" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-danger hover:bg-danger-soft">×</button>
            </div>
        `;

        const ingSelect = wrapper.querySelector('[data-row-ing]');
        const unitSelect = wrapper.querySelector('[data-row-unit]');
        ingSelect?.addEventListener('change', () => {
            const selectedOpt = ingSelect.selectedOptions[0];
            const baseUnit = selectedOpt?.getAttribute('data-unit') || 'pcs';
            if (unitSelect) {
                unitSelect.innerHTML = buildUnitOptionsHtml(baseUnit);
            }
        });

        wrapper.querySelector('[data-row-qty]')?.addEventListener('input', recalculateAmountFromRows);
        wrapper.querySelector('[data-row-price]')?.addEventListener('input', recalculateAmountFromRows);
        wrapper.querySelector('[data-row-remove]')?.addEventListener('click', () => {
            wrapper.remove();
            recalculateAmountFromRows();
        });

        purchaseRowsEl.appendChild(wrapper);
    };

    openCreateButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            showModal(createDialog);
            amountInput?.focus();
        });
    });

    closeCreateButtons.forEach((btn) => {
        btn.addEventListener('click', () => closeModal(createDialog));
    });

    typeButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const val = btn.getAttribute('data-cf-type-btn') || 'out';
            setType(val);
        });
    });

    categorySelect?.addEventListener('change', syncPurchaseVisibility);
    addPurchaseBtn?.addEventListener('click', addPurchaseRow);

    voidTriggers.forEach((btn) => {
        btn.addEventListener('click', () => {
            const url = btn.getAttribute('data-void-url');
            const label = btn.getAttribute('data-void-label') || 'catatan kas ini';
            if (voidForm && url) {
                voidForm.setAttribute('action', url);
            }
            if (voidLabelEl) {
                voidLabelEl.textContent = label;
            }
            showModal(voidDialog);
        });
    });

    voidCloseButtons.forEach((btn) => {
        btn.addEventListener('click', () => closeModal(voidDialog));
    });

    // Initialize default modal state
    if (typeInput) {
        setType(typeInput.value || 'out');
    }

    if (createDialog?.getAttribute('data-open-on-load') === 'true') {
        showModal(createDialog);
    }
}
