<dialog
    id="qris-payment-dialog"
    aria-labelledby="qris-dialog-title"
    class="m-auto w-[calc(100%-2rem)] max-w-md rounded-2xl border border-border-subtle bg-surface p-0 text-ink shadow-2xl"
>
    <div class="flex items-start justify-between gap-3 border-b border-border-subtle px-5 py-4">
        <div class="flex items-center gap-2.5">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-brand-soft text-brand">
                <x-icon name="qr-code" class="h-5 w-5" />
            </span>
            <div>
                <h2 id="qris-dialog-title" class="text-sm font-extrabold text-ink">
                    Pembayaran QRIS
                </h2>
                <div class="mt-0.5 flex flex-wrap items-center gap-2">
                    <span data-qris-invoice class="text-xs font-semibold text-ink-muted tabular-nums">—</span>
                    <span data-qris-badge class="inline-flex items-center rounded-full bg-warning-soft px-2 py-0.5 text-[10px] font-bold text-warning-ink">
                        Menunggu Pembayaran
                    </span>
                </div>
            </div>
        </div>

        <button
            type="button"
            data-qris-close
            aria-label="Tutup jendela pembayaran QRIS"
            class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-ink-muted transition-colors hover:bg-slate-100 hover:text-ink"
        >
            <x-icon name="x" class="h-5 w-5" />
        </button>
    </div>

    <div class="serbai-scroll max-h-[72vh] space-y-4 overflow-y-auto p-5">
        <div class="rounded-2xl border border-border-subtle bg-canvas px-4 py-3 text-center">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Total Tagihan</p>
            <p data-qris-amount class="mt-0.5 text-2xl font-extrabold tracking-tight text-ink tabular-nums">Rp 0</p>
            <div class="mt-2 flex flex-wrap items-center justify-center gap-2 text-[11px] font-semibold text-ink-muted">
                <span data-qris-provider class="inline-flex items-center rounded-full bg-surface px-2.5 py-0.5 border border-border-subtle text-ink">QRIS</span>
                <span data-qris-mdr class="hidden tabular-nums text-ink-muted"></span>
            </div>
            <p data-qris-countdown class="mt-2 hidden text-xs font-bold text-warning-ink tabular-nums"></p>
        </div>

        <div class="mx-auto flex h-60 w-60 items-center justify-center rounded-2xl border border-border-subtle bg-white p-3">
            <div data-qris-svg-host class="hidden h-full w-full items-center justify-center [&>svg]:h-full [&>svg]:w-full"></div>
            <img
                data-qris-img
                alt="Kode QRIS Pembayaran"
                class="hidden h-full w-full object-contain"
            >
            <div data-qris-manual-card class="hidden px-3 text-center">
                <span class="mx-auto mb-2 flex h-11 w-11 items-center justify-center rounded-xl bg-culinary-soft text-culinary">
                    <x-icon name="store" class="h-6 w-6" />
                </span>
                <p class="text-xs font-bold text-ink">Scan QRIS Fisik Warung</p>
                <p class="mt-1 text-[11px] leading-relaxed text-ink-muted">
                    Minta pembeli memindai stiker QRIS di meja, lalu klik konfirmasi setelah dana masuk.
                </p>
            </div>
        </div>

        <div data-qris-merchant-info class="hidden text-center text-[11px] text-ink-muted">
            <p data-qris-merchant-name class="font-bold text-ink"></p>
            <p data-qris-merchant-meta class="tabular-nums"></p>
        </div>

        <div data-qris-sandbox-banner class="hidden rounded-xl border border-amber-300 bg-warning-soft px-3.5 py-2.5 text-xs text-warning-ink">
            <p class="font-bold">Mode Uji Coba (Midtrans Sandbox)</p>
            <p data-qris-sandbox-note class="mt-0.5 text-[11px] leading-relaxed">
                Gunakan tombol simulasi di bawah untuk demo cepat, atau bayar via simulator resmi Midtrans.
            </p>
            <a
                data-qris-simulator-link
                href="https://simulator.sandbox.midtrans.com/qris/index"
                target="_blank"
                rel="noopener noreferrer"
                class="mt-1.5 inline-flex items-center gap-1 text-[11px] font-bold text-brand-ink underline"
            >
                Buka Midtrans Sandbox Simulator
            </a>
        </div>

        <p data-qris-status-text aria-live="polite" class="min-h-4 text-center text-xs font-medium text-ink-muted"></p>

        <div
            data-qris-error
            role="alert"
            class="hidden flex items-start gap-2 rounded-xl border border-red-200 bg-danger-soft px-3.5 py-2.5 text-xs font-semibold text-danger-ink"
        >
            <x-icon name="alert-triangle" class="mt-0.5 h-4 w-4 shrink-0" />
            <span data-qris-error-text></span>
        </div>

        <div data-qris-switch-panel class="hidden space-y-2.5 rounded-2xl border border-border-subtle bg-canvas p-4">
            <p class="text-xs font-bold text-ink">Alihkan Pembayaran ke Tunai</p>
            <div>
                <label for="qris-switch-paid-amount" class="mb-1 block text-[11px] font-semibold text-ink-muted">
                    Jumlah Uang Diterima (Rp)
                </label>
                <input
                    id="qris-switch-paid-amount"
                    type="number"
                    min="0"
                    step="500"
                    inputmode="numeric"
                    data-qris-switch-input
                    class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-sm font-bold text-ink tabular-nums focus:border-brand"
                >
            </div>
            <div class="grid grid-cols-3 gap-1.5">
                <button type="button" data-qris-switch-quick="exact" class="min-h-8 rounded-lg border border-border-subtle bg-surface px-2 text-[11px] font-bold text-ink hover:border-slate-300">
                    Uang Pas
                </button>
                <button type="button" data-qris-switch-quick="50000" class="min-h-8 rounded-lg border border-border-subtle bg-surface px-2 text-[11px] font-bold text-ink tabular-nums hover:border-slate-300">
                    Rp 50.000
                </button>
                <button type="button" data-qris-switch-quick="100000" class="min-h-8 rounded-lg border border-border-subtle bg-surface px-2 text-[11px] font-bold text-ink tabular-nums hover:border-slate-300">
                    Rp 100.000
                </button>
            </div>
            <div class="flex items-center justify-between rounded-lg bg-brand-soft px-3 py-2 text-xs font-bold text-brand-ink">
                <span>Kembalian</span>
                <span data-qris-switch-change class="tabular-nums">Rp 0</span>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <button
                    type="button"
                    data-qris-switch-cancel
                    class="inline-flex min-h-9 items-center justify-center rounded-lg border border-border-subtle bg-surface px-3 text-xs font-semibold text-ink hover:bg-slate-50"
                >
                    Batal
                </button>
                <button
                    type="button"
                    data-qris-switch-submit
                    class="inline-flex min-h-9 items-center justify-center rounded-lg bg-brand px-3 text-xs font-bold text-white hover:bg-brand-hover"
                >
                    Simpan Tunai
                </button>
            </div>
        </div>
    </div>

    <div class="space-y-2 border-t border-border-subtle bg-surface px-5 py-4">
        <button
            type="button"
            data-qris-confirm-btn
            class="hidden min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-brand px-4 text-sm font-bold text-white transition-colors hover:bg-brand-hover active:scale-[0.98]"
        >
            <x-icon name="check-circle" class="h-4 w-4" />
            <span>Konfirmasi Pembayaran Masuk (Lunas)</span>
        </button>

        <button
            type="button"
            data-qris-simulate-btn
            class="hidden min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-amber-500 px-4 text-sm font-bold text-slate-950 transition-colors hover:bg-amber-400 active:scale-[0.98]"
        >
            <x-icon name="check-circle" class="h-4 w-4" />
            <span>Simulasikan Bayar Lunas (Sandbox)</span>
        </button>

        <button
            type="button"
            data-qris-regenerate-btn
            class="hidden min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-brand px-4 text-sm font-bold text-white transition-colors hover:bg-brand-hover active:scale-[0.98]"
        >
            <x-icon name="refresh" class="h-4 w-4" />
            <span>Buat Ulang QRIS</span>
        </button>

        <button
            type="button"
            data-qris-check-btn
            class="hidden min-h-10 w-full items-center justify-center gap-2 rounded-xl border border-border-input/80 bg-surface px-4 text-xs font-bold text-ink transition-colors hover:bg-slate-50"
        >
            <x-icon name="refresh" class="h-4 w-4" />
            <span>Cek Status Sekarang</span>
        </button>

        <div class="grid grid-cols-2 gap-2">
            <button
                type="button"
                data-qris-switch-toggle
                class="inline-flex min-h-9 items-center justify-center rounded-xl border border-border-subtle bg-surface px-3 text-xs font-semibold text-ink transition-colors hover:bg-slate-50"
            >
                Ganti ke Tunai
            </button>
            <button
                type="button"
                data-qris-cancel-btn
                class="inline-flex min-h-9 items-center justify-center rounded-xl border border-red-200 bg-surface px-3 text-xs font-semibold text-danger transition-colors hover:bg-danger-soft"
            >
                Batalkan Pesanan
            </button>
        </div>

        <button
            type="button"
            data-qris-close
            class="inline-flex min-h-9 w-full items-center justify-center rounded-xl px-3 text-xs font-semibold text-ink-muted hover:bg-slate-50 hover:text-ink"
        >
            Tutup (Tetap Menunggu Bayar)
        </button>
    </div>
</dialog>
