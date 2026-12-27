export function initAiBundlingPage() {
    const root = document.querySelector('[data-ai-bundling-root]');
    if (!root) {
        return;
    }

    const payloadScript = document.getElementById('ai-bundling-edit-payloads');
    let editMap = {};
    try {
        editMap = JSON.parse(payloadScript?.textContent || '{}');
    } catch {
        editMap = {};
    }

    const dialog = document.getElementById('ai-edit-approve-dialog');
    const form = dialog?.querySelector('[data-aea-form]');
    const titleInput = dialog?.querySelector('[data-aea-title]');
    const priceInput = dialog?.querySelector('[data-aea-price]');
    const normalHint = dialog?.querySelector('[data-aea-normal]');
    const startInput = dialog?.querySelector('[data-aea-start]');

    const rupiahFormatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });

    root.querySelectorAll('[data-ai-edit-open]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const id = btn.getAttribute('data-ai-edit-open');
            const rec = id ? editMap[id] : null;
            if (!rec || !dialog) return;

            form?.setAttribute('action', rec.approve_url);
            if (titleInput) titleInput.value = rec.title || '';
            if (priceInput) priceInput.value = String(Math.round(rec.promo_price || 0));
            if (normalHint) {
                normalHint.textContent = `Harga normal paket: Rp ${rupiahFormatter.format(Math.round(rec.normal_price || 0))}`;
            }
            if (startInput && !startInput.value) {
                startInput.value = new Date().toISOString().slice(0, 10);
            }

            if (typeof dialog.showModal === 'function') {
                dialog.showModal();
            } else {
                dialog.setAttribute('open', '');
            }
            titleInput?.focus();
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

    const generateForm = root.querySelector('[data-ai-generate-form]');
    const generateBtn = root.querySelector('[data-ai-generate-btn]');
    const generateLabel = root.querySelector('[data-ai-generate-label]');
    generateForm?.addEventListener('submit', () => {
        if (generateBtn) {
            generateBtn.disabled = true;
            generateBtn.classList.add('opacity-70', 'cursor-wait');
        }
        if (generateLabel) {
            generateLabel.textContent = 'Agen AI Sedang Menganalisis...';
        }
    });
}
