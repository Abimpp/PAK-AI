import { renderQrSvgInto } from './qris-modal';

export function initSettingsPage() {
    const root = document.querySelector('[data-payment-settings-root]');
    if (!root) {
        return;
    }

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const testUrl = root.getAttribute('data-test-url');
    const validateUrl = root.getAttribute('data-validate-qris-url');

    const modeRadios = Array.from(root.querySelectorAll('input[name="qris_mode"]'));
    const localPanel = root.querySelector('[data-panel-local]');
    const gatewayPanel = root.querySelector('[data-panel-gateway]');

    const payloadInput = root.querySelector('[data-qris-payload-input]');
    const validateBtn = root.querySelector('[data-validate-qris-btn]');
    const validateResult = root.querySelector('[data-validate-qris-result]');
    const previewWrap = root.querySelector('[data-qris-preview-wrap]');
    const previewSvgHost = root.querySelector('[data-qris-preview-svg]');
    const previewMerchant = root.querySelector('[data-qris-preview-merchant]');
    const previewMeta = root.querySelector('[data-qris-preview-meta]');

    const envSelect = root.querySelector('select[name="payment_gateway_environment"]');
    const serverKeyInput = root.querySelector('input[name="midtrans_server_key"]');
    const clientKeyInput = root.querySelector('input[name="midtrans_client_key"]');
    const testBtn = root.querySelector('[data-test-gateway-btn]');
    const testResult = root.querySelector('[data-test-gateway-result]');

    const copyWebhookBtn = root.querySelector('[data-copy-webhook-btn]');
    const webhookInput = root.querySelector('[data-webhook-url-input]');
    const copyWebhookStatus = root.querySelector('[data-copy-webhook-status]');

    const syncModePanels = () => {
        const activeMode = modeRadios.find((r) => r.checked)?.value || 'local';
        localPanel?.classList.toggle('hidden', activeMode !== 'local');
        gatewayPanel?.classList.toggle('hidden', activeMode !== 'gateway');
    };

    modeRadios.forEach((radio) => radio.addEventListener('change', syncModePanels));
    syncModePanels();

    validateBtn?.addEventListener('click', async () => {
        if (!validateUrl || !payloadInput) return;
        const raw = payloadInput.value.trim();

        if (validateResult) {
            validateResult.textContent = 'Memvalidasi payload QRIS...';
            validateResult.className = 'mt-2 text-xs font-semibold text-ink-muted';
        }
        previewWrap?.classList.add('hidden');

        try {
            const response = await fetch(validateUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ payload: raw }),
            });
            const json = await response.json();

            if (!response.ok || !json.ok) {
                if (validateResult) {
                    validateResult.textContent = json.message || 'Payload QRIS tidak valid.';
                    validateResult.className = 'mt-2 text-xs font-semibold text-danger-ink';
                }
                return;
            }

            if (validateResult) {
                validateResult.textContent = json.message;
                validateResult.className = 'mt-2 text-xs font-semibold text-success-ink';
            }

            const info = json.data || {};
            if (previewWrap && previewMerchant && previewMeta) {
                previewMerchant.textContent = info.merchant_name || 'Merchant QRIS';
                const parts = [info.merchant_city, info.nmid ? `NMID: ${info.nmid}` : null].filter(Boolean);
                previewMeta.textContent = parts.join(' • ');
                renderQrSvgInto(previewSvgHost, info.normalized, 6);
                previewWrap.classList.remove('hidden');
            }
        } catch {
            if (validateResult) {
                validateResult.textContent = 'Gagal memvalidasi payload QRIS. Periksa koneksi.';
                validateResult.className = 'mt-2 text-xs font-semibold text-danger-ink';
            }
        }
    });

    testBtn?.addEventListener('click', async () => {
        if (!testUrl) return;
        testBtn.disabled = true;
        if (testResult) {
            testResult.textContent = 'Menguji koneksi ke Midtrans...';
            testResult.className = 'mt-2 text-xs font-semibold text-ink-muted';
        }

        try {
            const response = await fetch(testUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    payment_gateway_environment: envSelect?.value || 'sandbox',
                    midtrans_server_key: serverKeyInput?.value || '',
                    midtrans_client_key: clientKeyInput?.value || '',
                }),
            });
            const json = await response.json();

            if (testResult) {
                testResult.textContent = json.message || (json.ok ? 'Koneksi berhasil.' : 'Koneksi gagal.');
                testResult.className = json.ok
                    ? 'mt-2 text-xs font-semibold text-success-ink'
                    : 'mt-2 text-xs font-semibold text-danger-ink';
            }
        } catch {
            if (testResult) {
                testResult.textContent = 'Gagal menghubungi server pengujian koneksi.';
                testResult.className = 'mt-2 text-xs font-semibold text-danger-ink';
            }
        } finally {
            testBtn.disabled = false;
        }
    });

    copyWebhookBtn?.addEventListener('click', async () => {
        const value = webhookInput?.value || '';
        if (!value) return;
        try {
            await navigator.clipboard.writeText(value);
            if (copyWebhookStatus) copyWebhookStatus.textContent = 'Disalin!';
        } catch {
            if (copyWebhookStatus) copyWebhookStatus.textContent = 'Salin manual dari kotak di atas.';
        }
    });
}
