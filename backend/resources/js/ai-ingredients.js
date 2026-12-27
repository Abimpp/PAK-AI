function escapeHtml(str) {
    return String(str ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

export function initAiIngredientsPage() {
    const root = document.querySelector('[data-ai-ingredients-root]');
    if (!root) {
        return;
    }

    const payloadScript = document.getElementById('ai-ing-apply-payloads');
    let applyMap = {};
    try {
        applyMap = JSON.parse(payloadScript?.textContent || '{}');
    } catch {
        applyMap = {};
    }

    const dialog = document.getElementById('ai-ing-apply-dialog');
    const form = dialog?.querySelector('[data-aia-form]');
    const summaryEl = dialog?.querySelector('[data-aia-summary]');
    const productsListEl = dialog?.querySelector('[data-aia-products]');

    root.querySelectorAll('[data-ai-ing-apply-open]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const id = btn.getAttribute('data-ai-ing-apply-open');
            const rec = id ? applyMap[id] : null;
            if (!rec || !dialog) return;

            form?.setAttribute('action', rec.apply_url);
            if (summaryEl) {
                summaryEl.innerHTML = `Mengganti <strong>${escapeHtml(rec.ingredient_name)}</strong> dengan <strong>${escapeHtml(rec.alt_name)}</strong> (${escapeHtml(rec.alt_price_label)}). Bahan baru akan dibuat otomatis di inventori jika belum ada.`;
            }

            if (productsListEl) {
                const prods = Array.isArray(rec.products) ? rec.products : [];
                if (prods.length === 0) {
                    productsListEl.innerHTML = '<p class="text-xs text-ink-muted">Tidak ada resep terdampak yang dipilih.</p>';
                } else {
                    productsListEl.innerHTML = prods
                        .map(
                            (p, idx) => `
                            <label for="aia-prod-${idx}" class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-border-subtle bg-canvas px-3.5 py-2.5 text-xs">
                                <span class="flex items-center gap-2.5 font-semibold text-ink">
                                    <input id="aia-prod-${idx}" type="checkbox" name="product_ids[]" value="${escapeHtml(p.id)}" checked class="h-4 w-4 rounded border-border-input text-brand">
                                    <span>${escapeHtml(p.name)}</span>
                                </span>
                                <span class="shrink-0 font-bold text-brand-ink tabular-nums">${escapeHtml(p.hpp_before)} → ${escapeHtml(p.hpp_after)}</span>
                            </label>
                        `
                        )
                        .join('');
                }
            }

            if (typeof dialog.showModal === 'function') {
                dialog.showModal();
            } else {
                dialog.setAttribute('open', '');
            }
        });
    });

    dialog?.querySelectorAll('[data-dialog-close]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (typeof dialog.close === 'function') {
                dialog.close();
            } else {
                dialog.removeAttribute('open');
            }
        });
    });

    const analyzeForm = root.querySelector('[data-ai-ing-analyze-form]');
    const analyzeBtn = root.querySelector('[data-ai-ing-analyze-btn]');
    const analyzeLabel = root.querySelector('[data-ai-ing-analyze-label]');
    analyzeForm?.addEventListener('submit', () => {
        if (analyzeBtn) {
            analyzeBtn.disabled = true;
            analyzeBtn.classList.add('opacity-70', 'cursor-wait');
        }
        if (analyzeLabel) {
            analyzeLabel.textContent = 'Menganalisis Resep & Bahan...';
        }
    });
}
