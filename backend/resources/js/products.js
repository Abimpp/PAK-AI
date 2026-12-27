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

export function initProductsPage() {
    const root = document.querySelector('[data-products-root]');
    if (!root) {
        return;
    }

    const productsScript = document.getElementById('prod-payloads-data');
    const ingredientsScript = document.getElementById('prod-ingredients-data');

    let productMap = {};
    let ingredients = [];
    let ingredientMap = {};

    try {
        productMap = JSON.parse(productsScript?.textContent || '{}');
        ingredients = JSON.parse(ingredientsScript?.textContent || '[]');
        ingredients.forEach((ing) => {
            ingredientMap[ing.id] = ing;
        });
    } catch {
        return;
    }

    const createDialog = document.getElementById('prod-create-dialog');
    const editDialog = document.getElementById('prod-edit-dialog');
    const categoriesDialog = document.getElementById('prod-categories-dialog');

    const drawer = document.getElementById('prod-recipe-drawer');
    const backdrop = document.getElementById('prod-drawer-backdrop');
    const tableRows = Array.from(root.querySelectorAll('[data-prod-row]'));

    const drawerTitleEl = drawer?.querySelector('[data-recipe-title]');
    const drawerPriceEl = drawer?.querySelector('[data-recipe-price]');
    const drawerThumbEl = drawer?.querySelector('[data-recipe-thumb]');
    const drawerHppEl = drawer?.querySelector('[data-recipe-hpp]');
    const drawerProfitEl = drawer?.querySelector('[data-recipe-profit]');
    const drawerExtraCostEl = drawer?.querySelector('[data-recipe-extra-cost]');
    const drawerRowsEl = drawer?.querySelector('[data-recipe-rows]');
    const drawerAddBtn = drawer?.querySelector('[data-recipe-add-row]');
    const drawerFormEl = drawer?.querySelector('[data-recipe-form]');
    const drawerAiTipEl = drawer?.querySelector('[data-recipe-ai-tip]');
    const drawerAiTipTextEl = drawer?.querySelector('[data-recipe-ai-tip-text]');

    let activeProduct = null;
    let lastTrigger = null;
    let rowCounter = 0;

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

    const highlightRow = (productId) => {
        tableRows.forEach((row) => {
            const isSelected = Boolean(productId && row.getAttribute('data-prod-row') === productId);
            row.classList.toggle('bg-brand-soft/65', isSelected);
        });
    };

    const recalculateRecipeTotals = () => {
        if (!activeProduct || !drawerRowsEl) return;

        const rows = Array.from(drawerRowsEl.querySelectorAll('[data-recipe-row]'));
        let ingredientTotal = 0;
        const spikedNames = new Set();

        rows.forEach((row) => {
            const sel = row.querySelector('[data-row-ing]');
            const qtyInput = row.querySelector('[data-row-qty]');
            const unitEl = row.querySelector('[data-row-unit]');
            const costEl = row.querySelector('[data-row-cost]');
            const spikeEl = row.querySelector('[data-row-spike]');

            const ing = ingredientMap[sel?.value];
            const qty = Math.max(0, Number(qtyInput?.value) || 0);

            if (unitEl) {
                unitEl.textContent = ing ? ing.unit : 'unit';
            }

            const lineCost = ing ? qty * Number(ing.effective_unit_price || 0) : 0;
            ingredientTotal += lineCost;

            if (costEl) {
                costEl.textContent = formatRupiah(lineCost);
            }

            if (spikeEl) {
                if (ing && ing.spike_ratio && ing.spike_ratio > 0) {
                    const pct = Math.round(ing.spike_ratio * 100);
                    spikeEl.textContent = `Harga Naik +${pct}% ↑`;
                    spikeEl.classList.remove('hidden');
                    spikedNames.add(ing.name);
                } else {
                    spikeEl.classList.add('hidden');
                }
            }
        });

        const fixedBatchExtras =
            Number(activeProduct.packaging_cost || 0) +
            Number(activeProduct.labor_cost || 0) +
            Number(activeProduct.overhead_cost || 0);
        const portions = Math.max(1, Number(activeProduct.batch_portions || 1));
        const hpp = (ingredientTotal + fixedBatchExtras) / portions;
        const sellingPrice = Number(activeProduct.selling_price || 0);
        const profit = sellingPrice - hpp;
        const marginPct = sellingPrice > 0 ? Math.round((profit / sellingPrice) * 100) : 0;

        if (drawerHppEl) {
            drawerHppEl.textContent = formatRupiah(hpp);
        }
        if (drawerProfitEl) {
            drawerProfitEl.textContent = `${formatRupiah(profit)} (${marginPct}%)`;
            drawerProfitEl.className =
                profit >= 0
                    ? 'mt-1 text-base font-extrabold text-brand-ink tabular-nums'
                    : 'mt-1 text-base font-extrabold text-danger-ink tabular-nums';
        }
        if (drawerExtraCostEl) {
            drawerExtraCostEl.textContent =
                fixedBatchExtras > 0
                    ? `Termasuk kemasan/biaya lain ${formatRupiah(fixedBatchExtras)} (${portions} porsi/batch)`
                    : `Basis perhitungan ${portions} porsi/batch`;
        }

        if (drawerAiTipEl && drawerAiTipTextEl) {
            if (spikedNames.size > 0) {
                drawerAiTipTextEl.textContent = `Harga ${Array.from(spikedNames).join(' & ')} naik signifikan. Cek rekomendasi bahan alternatif di Asisten AI →`;
                drawerAiTipEl.classList.remove('hidden');
            } else {
                drawerAiTipTextEl.textContent = 'Ingin efisiensi HPP atau simulasi pengganti bahan baku? Cek analisis di Asisten AI →';
                drawerAiTipEl.classList.remove('hidden');
            }
        }
    };

    const appendRecipeRow = (ingredientId = '', quantity = '') => {
        if (!drawerRowsEl || ingredients.length === 0) return;

        const idx = rowCounter++;
        const selectedId = ingredientId || ingredients[0]?.id || '';
        const optionsHtml = ingredients
            .map(
                (ing) =>
                    `<option value="${escapeHtml(ing.id)}" ${ing.id === selectedId ? 'selected' : ''}>${escapeHtml(ing.name)} (${escapeHtml(ing.unit)})</option>`
            )
            .join('');

        const item = document.createElement('div');
        item.setAttribute('data-recipe-row', String(idx));
        item.className = 'rounded-xl border border-border-subtle bg-surface p-3 space-y-2.5';

        item.innerHTML = `
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0 flex-1">
                    <label for="rec-ing-${idx}" class="sr-only">Pilih bahan baku</label>
                    <select id="rec-ing-${idx}" name="recipes[${idx}][ingredient_id]" data-row-ing class="h-9 w-full rounded-lg border border-border-input bg-canvas px-2.5 text-xs font-bold text-ink focus:border-brand focus:bg-surface">
                        ${optionsHtml}
                    </select>
                </div>
                <button type="button" data-row-remove aria-label="Hapus bahan dari resep" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-danger hover:bg-danger-soft">×</button>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <label for="rec-qty-${idx}" class="sr-only">Takaran bahan</label>
                    <input id="rec-qty-${idx}" type="number" step="0.1" min="0.1" name="recipes[${idx}][quantity]" value="${escapeHtml(quantity)}" data-row-qty required placeholder="100" class="h-8 w-24 rounded-lg border border-border-input bg-surface px-2.5 text-xs font-bold text-ink tabular-nums">
                    <span data-row-unit class="text-xs font-semibold text-ink-muted">gram</span>
                    <span data-row-spike class="hidden rounded-full bg-danger-soft px-2 py-0.5 text-[10px] font-bold text-danger-ink"></span>
                </div>
                <p data-row-cost class="text-xs font-extrabold text-ink tabular-nums">Rp 0</p>
            </div>
        `;

        item.querySelector('[data-row-ing]')?.addEventListener('change', recalculateRecipeTotals);
        item.querySelector('[data-row-qty]')?.addEventListener('input', recalculateRecipeTotals);
        item.querySelector('[data-row-remove]')?.addEventListener('click', () => {
            item.remove();
            recalculateRecipeTotals();
        });

        drawerRowsEl.appendChild(item);
        recalculateRecipeTotals();
    };

    const openRecipeDrawer = (productId, triggerEl = null) => {
        const product = productMap[productId];
        if (!product || !drawer || !backdrop) return;

        activeProduct = product;
        lastTrigger = triggerEl;
        highlightRow(productId);

        if (drawerTitleEl) drawerTitleEl.textContent = product.name;
        if (drawerPriceEl) drawerPriceEl.textContent = `Harga Jual: ${formatRupiah(product.selling_price)}`;
        if (drawerFormEl) drawerFormEl.setAttribute('action', product.recipes_url);

        if (drawerThumbEl) {
            if (product.image_url) {
                drawerThumbEl.innerHTML = `<img src="${escapeHtml(product.image_url)}" alt="${escapeHtml(product.name)}" class="h-full w-full object-cover">`;
            } else {
                drawerThumbEl.innerHTML = `<span class="text-xs font-extrabold text-culinary">${escapeHtml(product.name.slice(0, 2).toUpperCase())}</span>`;
            }
        }

        if (drawerRowsEl) {
            drawerRowsEl.innerHTML = '';
            rowCounter = 0;
            if (Array.isArray(product.recipes) && product.recipes.length > 0) {
                product.recipes.forEach((rec) => appendRecipeRow(rec.ingredient_id, rec.quantity));
            } else if (ingredients.length > 0) {
                appendRecipeRow(ingredients[0].id, '');
            }
        }

        recalculateRecipeTotals();

        backdrop.classList.remove('hidden');
        drawer.classList.remove('translate-x-full');
        drawer.classList.add('translate-x-0');
        drawer.setAttribute('aria-hidden', 'false');
        document.body.classList.add('overflow-hidden');

        drawer.querySelector('[data-recipe-close]')?.focus();
    };

    const closeRecipeDrawer = () => {
        if (!drawer || !backdrop) return;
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

    // Bind triggers
    root.querySelectorAll('[data-prod-open-recipe]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const id = btn.getAttribute('data-prod-open-recipe');
            if (id) openRecipeDrawer(id, btn);
        });
    });

    drawer?.querySelectorAll('[data-recipe-close]').forEach((btn) => {
        btn.addEventListener('click', closeRecipeDrawer);
    });
    backdrop?.addEventListener('click', closeRecipeDrawer);
    drawerAddBtn?.addEventListener('click', () => appendRecipeRow('', ''));

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && drawer?.getAttribute('aria-hidden') === 'false') {
            closeRecipeDrawer();
        }
    });

    document.querySelectorAll('[data-prod-open-create]').forEach((btn) => {
        btn.addEventListener('click', () => showModal(createDialog));
    });

    document.querySelectorAll('[data-prod-open-categories]').forEach((btn) => {
        btn.addEventListener('click', () => showModal(categoriesDialog));
    });

    root.querySelectorAll('[data-prod-open-edit]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const id = btn.getAttribute('data-prod-open-edit');
            const prod = id ? productMap[id] : null;
            if (!prod || !editDialog) return;

            editDialog.querySelector('[data-pe-form]')?.setAttribute('action', prod.update_url);
            editDialog.querySelector('[data-pe-delete-form]')?.setAttribute('action', prod.destroy_url);

            const setVal = (sel, val) => {
                const el = editDialog.querySelector(sel);
                if (el) el.value = val ?? '';
            };

            setVal('[data-pe-name]', prod.name);
            setVal('[data-pe-category]', prod.category_id);
            setVal('[data-pe-price]', Math.round(prod.selling_price));
            setVal('[data-pe-packaging]', Math.round(prod.packaging_cost));
            setVal('[data-pe-portions]', prod.batch_portions);
            setVal('[data-pe-labor]', Math.round(prod.labor_cost));
            setVal('[data-pe-overhead]', Math.round(prod.overhead_cost));
            setVal('[data-pe-fixed]', Math.round(prod.fixed_cost_monthly));
            setVal('[data-pe-margin]', prod.target_margin_percent);
            setVal('[data-pe-desc]', prod.description || '');

            showModal(editDialog);
        });
    });

    document.querySelectorAll('[data-dialog-close]').forEach((btn) => {
        btn.addEventListener('click', () => closeModal(btn.closest('dialog')));
    });

    const initialRecipeId = root.getAttribute('data-open-recipe');
    if (initialRecipeId && productMap[initialRecipeId]) {
        openRecipeDrawer(initialRecipeId);
    }

    if (createDialog?.getAttribute('data-open-on-load') === 'true') {
        showModal(createDialog);
    }
}
