@php
    use App\Enums\SaleStatus;
    use App\Support\Format;
@endphp

<x-layouts.app title="Riwayat Transaksi Penjualan" page-title="Riwayat Transaksi & Arus Kas" :show-search="false">
    <x-slot:headerAction>
        <a
            href="{{ route('cashflow.index') }}"
            class="inline-flex h-10 items-center gap-1.5 rounded-xl bg-brand px-3.5 text-sm font-semibold text-white transition-all duration-150 hover:bg-brand-hover active:scale-[0.98] sm:px-4"
        >
            <x-icon name="plus" class="h-4 w-4" />
            <span>Catat Kas Baru</span>
        </a>
    </x-slot:headerAction>

    <div data-tx-root data-initial-sale="{{ $initialSaleId }}">
        <h1 id="main-content" tabindex="-1" class="sr-only">
            Riwayat Transaksi Penjualan — {{ $restaurant->name }}
        </h1>

        {{-- Connected 2-Tab Navigation Bar --}}
        <nav aria-label="Tab Riwayat dan Arus Kas" class="mb-5 border-b border-border-subtle">
            <ul class="flex flex-wrap gap-6">
                <li>
                    <a
                        href="{{ route('transactions.index') }}"
                        aria-current="page"
                        class="inline-flex min-h-11 items-center border-b-2 border-brand pb-3 text-sm font-bold text-brand-ink"
                    >
                        Riwayat Transaksi Penjualan
                    </a>
                </li>
                <li>
                    <a
                        href="{{ route('cashflow.index') }}"
                        class="inline-flex min-h-11 items-center border-b-2 border-transparent pb-3 text-sm font-semibold text-ink-muted transition-colors hover:border-slate-300 hover:text-ink"
                    >
                        Buku Arus Kas (Masuk &amp; Keluar)
                    </a>
                </li>
            </ul>
        </nav>

        {{-- Filter Toolbar --}}
        <x-card padding="p-3.5 sm:p-4" class="mb-5">
            <form method="GET" action="{{ route('transactions.index') }}" class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex flex-1 flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
                    {{-- Search Invoice or Menu --}}
                    <div class="relative flex-1 sm:min-w-[240px] sm:max-w-sm">
                        <label for="tx-search" class="sr-only">Cari nomor invoice atau nama menu</label>
                        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-ink-muted">
                            <x-icon name="search" class="h-4 w-4" />
                        </span>
                        <input
                            id="tx-search"
                            type="search"
                            name="q"
                            value="{{ $filters['q'] }}"
                            placeholder="Cari nomor invoice atau nama menu..."
                            class="h-10 w-full rounded-xl border border-border-input/80 bg-canvas pr-3 pl-9 text-sm text-ink placeholder:text-ink-muted/85 focus:border-brand focus:bg-surface"
                        >
                    </div>

                    {{-- Date Range Popover --}}
                    <div class="relative">
                        <button
                            type="button"
                            data-popover-trigger="tx-date-popover"
                            aria-expanded="false"
                            aria-controls="tx-date-popover"
                            class="inline-flex h-10 items-center gap-2 rounded-xl border border-border-input/80 bg-surface px-3.5 text-xs font-semibold text-ink tabular-nums transition-colors hover:bg-slate-50"
                        >
                            <x-icon name="calendar" class="h-4 w-4 text-ink-muted" />
                            <span>{{ $dateRangeLabel }}</span>
                        </button>

                        <div
                            id="tx-date-popover"
                            role="region"
                            aria-label="Filter rentang tanggal transaksi"
                            class="serbai-popover-shadow absolute top-full left-0 z-30 mt-2 hidden w-72 rounded-2xl border border-border-subtle bg-surface p-4"
                        >
                            <p class="mb-3 text-xs font-bold text-ink">Rentang Tanggal</p>
                            <div class="space-y-3">
                                <div>
                                    <label for="tx-start-date" class="mb-1 block text-xs font-semibold text-ink-muted">
                                        Dari Tanggal
                                    </label>
                                    <input
                                        id="tx-start-date"
                                        type="date"
                                        name="start_date"
                                        value="{{ $filters['start_date'] }}"
                                        class="h-10 w-full rounded-lg border border-border-input bg-surface px-3 text-sm text-ink tabular-nums"
                                    >
                                </div>
                                <div>
                                    <label for="tx-end-date" class="mb-1 block text-xs font-semibold text-ink-muted">
                                        Sampai Tanggal
                                    </label>
                                    <input
                                        id="tx-end-date"
                                        type="date"
                                        name="end_date"
                                        value="{{ $filters['end_date'] }}"
                                        class="h-10 w-full rounded-lg border border-border-input bg-surface px-3 text-sm text-ink tabular-nums"
                                    >
                                </div>
                                <button
                                    type="submit"
                                    class="inline-flex min-h-10 w-full items-center justify-center rounded-lg bg-brand px-4 text-xs font-semibold text-white hover:bg-brand-hover"
                                >
                                    Terapkan Tanggal
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- Status Filter --}}
                    <div>
                        <label for="tx-status" class="sr-only">Filter status transaksi</label>
                        <select
                            id="tx-status"
                            name="status"
                            class="h-10 rounded-xl border border-border-input/80 bg-surface px-3.5 text-xs font-semibold text-ink focus:border-brand"
                        >
                            <option value="all" @selected($filters['status'] === 'all')>Status: Semua</option>
                            <option value="pending" @selected($filters['status'] === 'pending')>Status: Menunggu Bayar</option>
                            <option value="paid" @selected($filters['status'] === 'paid')>Status: Selesai</option>
                            <option value="void" @selected($filters['status'] === 'void')>Status: Dibatalkan</option>
                        </select>
                    </div>

                    <button
                        type="submit"
                        class="inline-flex h-10 items-center justify-center rounded-xl bg-brand px-4 text-xs font-semibold text-white transition-colors hover:bg-brand-hover active:scale-[0.98]"
                    >
                        Filter
                    </button>

                    @if ($filters['q'] !== '' || $filters['status'] !== 'all')
                        <a
                            href="{{ route('transactions.index') }}"
                            class="inline-flex h-10 items-center justify-center rounded-xl px-2.5 text-xs font-semibold text-ink-muted hover:text-ink"
                        >
                            Reset
                        </a>
                    @endif
                </div>

                {{-- Export CSV --}}
                <div class="flex items-center gap-2">
                    <a
                        href="{{ route('transactions.export', $filters) }}"
                        class="inline-flex h-10 items-center gap-2 rounded-xl border border-border-input/80 bg-surface px-3.5 text-xs font-bold text-ink transition-colors hover:bg-slate-50"
                    >
                        <x-icon name="download" class="h-4 w-4 text-ink-muted" />
                        <span>Ekspor Laporan</span>
                    </a>
                </div>
            </form>
        </x-card>

        {{-- Sales History Table --}}
        <x-card padding="p-0" class="overflow-hidden">
            @if ($sales->isEmpty())
                <div class="p-6">
                    <x-empty-state
                        icon="receipt"
                        title="Tidak ada transaksi ditemukan"
                        description="Belum ada nota penjualan pada rentang tanggal atau filter ini. Catat transaksi baru di Kasir (POS)."
                        action-label="Buka Kasir (POS)"
                        :action-href="route('pos.index')"
                    />
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[820px] border-collapse text-left text-sm">
                        <caption class="sr-only">Daftar riwayat transaksi penjualan {{ $restaurant->name }}</caption>
                        <thead class="border-b border-border-subtle bg-slate-50/80 text-xs font-semibold text-ink-muted">
                            <tr>
                                <th scope="col" class="px-5 py-3.5">No. Invoice</th>
                                <th scope="col" class="px-4 py-3.5">Tanggal &amp; Jam</th>
                                <th scope="col" class="px-4 py-3.5">Produk Dibeli</th>
                                <th scope="col" class="px-4 py-3.5 text-right">Subtotal</th>
                                <th scope="col" class="px-4 py-3.5 text-right">Diskon</th>
                                <th scope="col" class="px-4 py-3.5 text-right">Grand Total</th>
                                <th scope="col" class="px-4 py-3.5">Status</th>
                                <th scope="col" class="px-5 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($sales as $sale)
                                @php
                                    $isPaid = $sale->status === SaleStatus::Paid;
                                    $isPending = $sale->status === SaleStatus::Pending;
                                    $badgeVariant = $isPaid ? 'success' : ($isPending ? 'warning' : 'danger');
                                    $badgeIcon = $isPaid ? 'check-circle' : ($isPending ? 'clock' : 'ban');
                                    $parts = $sale->details->map(fn ($d): string => ($d->product?->name ?? 'Menu')." ({$d->quantity})")->values();
                                    $productSummary = $parts->count() > 2
                                        ? $parts->take(2)->implode(', ').', +'.($parts->count() - 2).' lainnya'
                                        : $parts->implode(', ');
                                @endphp
                                <tr
                                    data-tx-row="{{ $sale->id }}"
                                    class="transition-colors duration-150 hover:bg-slate-50/80"
                                >
                                    <td class="px-5 py-4 align-middle">
                                        <button
                                            type="button"
                                            data-tx-open="{{ $sale->id }}"
                                            class="text-left font-bold text-brand-ink tabular-nums hover:underline"
                                        >
                                            {{ $sale->invoice_number }}
                                        </button>
                                        <p class="mt-0.5 text-[11px] font-medium text-ink-muted">
                                            {{ $sale->paymentProviderLabel() }}
                                        </p>
                                    </td>
                                    <td class="px-4 py-4 align-middle text-xs font-medium text-ink-muted tabular-nums whitespace-nowrap">
                                        {{ Format::dateTimeShort($sale->transaction_date) }}
                                    </td>
                                    <td class="max-w-xs px-4 py-4 align-middle text-xs font-medium leading-relaxed text-ink">
                                        {{ $productSummary ?: '—' }}
                                    </td>
                                    <td class="px-4 py-4 text-right align-middle text-xs font-semibold text-ink tabular-nums whitespace-nowrap">
                                        {{ Format::rupiah($sale->total) }}
                                    </td>
                                    <td class="px-4 py-4 text-right align-middle text-xs font-semibold tabular-nums whitespace-nowrap {{ (float) $sale->discount > 0 ? 'text-success-ink' : 'text-ink-muted' }}">
                                        {{ (float) $sale->discount > 0 ? '- '.Format::rupiah($sale->discount) : 'Rp 0' }}
                                    </td>
                                    <td class="px-4 py-4 text-right align-middle text-sm font-bold tabular-nums whitespace-nowrap {{ $sale->status === SaleStatus::Void ? 'text-ink-muted line-through' : 'text-ink' }}">
                                        {{ Format::rupiah($sale->grand_total) }}
                                    </td>
                                    <td class="px-4 py-4 align-middle whitespace-nowrap">
                                        <x-status-badge :variant="$badgeVariant">
                                            <x-icon :name="$badgeIcon" class="h-3 w-3" />
                                            <span>{{ $sale->status->label() }}</span>
                                        </x-status-badge>
                                    </td>
                                    <td class="px-5 py-4 text-right align-middle whitespace-nowrap">
                                        <button
                                            type="button"
                                            data-tx-open="{{ $sale->id }}"
                                            aria-label="Lihat detail {{ $sale->invoice_number }}"
                                            class="inline-flex min-h-9 items-center rounded-lg border border-border-subtle bg-surface px-3 text-xs font-bold text-brand-ink transition-colors hover:border-brand hover:bg-brand-soft"
                                        >
                                            Detail
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($sales->hasPages())
                    <div class="border-t border-border-subtle px-5 py-3.5">
                        {{ $sales->links() }}
                    </div>
                @endif
            @endif
        </x-card>

        {{-- Serialized Payloads for Detail Drawer --}}
        <script id="tx-sales-payloads" type="application/json">@json($salesPayloads)</script>

        {{-- Hidden Printable Container (visible only during @media print) --}}
        <div id="pos-receipt-printable" class="hidden" aria-hidden="true"></div>
    </div>

    {{-- Drawer Backdrop --}}
    <div
        id="tx-drawer-backdrop"
        class="fixed inset-0 z-40 hidden bg-slate-900/35 backdrop-blur-[1px]"
        aria-hidden="true"
    ></div>

    {{-- Right Slide-Over Detail Drawer (420px wide) --}}
    <aside
        id="tx-detail-drawer"
        role="dialog"
        aria-modal="true"
        aria-labelledby="tx-drawer-title"
        aria-hidden="true"
        class="fixed inset-y-0 right-0 z-50 flex w-full max-w-[430px] translate-x-full flex-col border-l border-border-subtle bg-surface shadow-2xl transition-transform duration-200 ease-out"
    >
        {{-- Drawer Header --}}
        <div class="flex shrink-0 items-start justify-between gap-3 border-b border-border-subtle px-6 py-4">
            <div>
                <p id="tx-drawer-title" class="text-xs font-semibold text-ink-muted">Detail Transaksi</p>
                <div class="mt-1 flex flex-wrap items-center gap-2">
                    <h2 data-tx-invoice class="text-base font-extrabold tracking-tight text-ink tabular-nums">—</h2>
                    <span data-tx-status-badge class="serbai-pill inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold">—</span>
                </div>
            </div>

            <button
                type="button"
                data-tx-drawer-close
                aria-label="Tutup panel detail transaksi"
                class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-ink-muted transition-colors hover:bg-slate-100 hover:text-ink"
            >
                <x-icon name="x" class="h-5 w-5" />
            </button>
        </div>

        {{-- Drawer Body --}}
        <div class="serbai-scroll flex-1 space-y-5 overflow-y-auto px-6 py-5">
            {{-- Metadata Grid --}}
            <dl class="space-y-2 rounded-2xl border border-border-subtle bg-canvas p-4 text-xs">
                <div class="flex items-center justify-between gap-3">
                    <dt class="font-medium text-ink-muted">Waktu</dt>
                    <dd data-tx-time class="text-right font-bold text-ink tabular-nums">—</dd>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <dt class="font-medium text-ink-muted">Metode Pembayaran</dt>
                    <dd data-tx-method class="text-right font-bold text-ink">—</dd>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <dt class="font-medium text-ink-muted">Provider</dt>
                    <dd data-tx-provider class="text-right font-semibold text-ink">—</dd>
                </div>
                <div data-tx-payment-extra class="hidden space-y-2 border-t border-border-subtle pt-2">
                    <div class="flex items-center justify-between gap-3">
                        <dt class="font-medium text-ink-muted">Referensi QRIS</dt>
                        <dd data-tx-ref class="text-right font-mono text-[11px] font-semibold text-ink tabular-nums">—</dd>
                    </div>
                    <div data-tx-mdr-row class="hidden flex items-center justify-between gap-3">
                        <dt class="font-medium text-ink-muted">Est. MDR (Info)</dt>
                        <dd data-tx-mdr class="text-right font-semibold text-ink-muted tabular-nums">Rp 0</dd>
                    </div>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <dt class="font-medium text-ink-muted">Sinkron Buku Kas</dt>
                    <dd data-tx-sync class="text-right font-semibold text-brand-ink">—</dd>
                </div>
            </dl>

            <div data-tx-payment-alert class="hidden rounded-xl border border-amber-300 bg-warning-soft px-4 py-3 text-xs font-semibold leading-relaxed text-warning-ink"></div>

            {{-- Pending QRIS Actions --}}
            <div data-tx-pending-actions class="hidden rounded-2xl border border-amber-300 bg-warning-soft/70 p-4 space-y-2.5">
                <p class="text-xs font-bold text-warning-ink">Tagihan QRIS Belum Dibayar</p>
                <p class="text-[11px] leading-relaxed text-warning-ink/90">
                    Stok bahan dan Buku Arus Kas belum dicatat sampai pembayaran lunas atau dialihkan ke Tunai.
                </p>
                <button
                    type="button"
                    data-tx-resume-qris
                    class="inline-flex min-h-10 w-full items-center justify-center gap-2 rounded-xl bg-brand px-4 text-xs font-bold text-white transition-colors hover:bg-brand-hover"
                >
                    <x-icon name="qr-code" class="h-4 w-4" />
                    <span>Tampilkan QRIS &amp; Lanjutkan</span>
                </button>
            </div>

            {{-- Itemized Product List --}}
            <div>
                <h3 class="mb-2.5 text-sm font-bold text-ink">Rincian Produk Dibeli</h3>
                <ul
                    data-tx-items
                    class="divide-y divide-slate-100 rounded-2xl border border-border-subtle bg-surface px-4 py-2"
                ></ul>
            </div>

            {{-- Payment Breakdown --}}
            <dl class="space-y-2 rounded-2xl border border-border-subtle bg-canvas p-4 text-xs">
                <div class="flex items-center justify-between text-ink-muted">
                    <dt>Subtotal</dt>
                    <dd data-tx-subtotal class="font-semibold text-ink tabular-nums">Rp 0</dd>
                </div>
                <div class="flex items-center justify-between text-ink-muted">
                    <dt>Diskon</dt>
                    <dd data-tx-discount class="font-semibold text-success-ink tabular-nums">Rp 0</dd>
                </div>
                <div class="my-1.5 border-t border-border-subtle"></div>
                <div class="flex items-baseline justify-between">
                    <dt class="text-sm font-extrabold text-ink">Grand Total</dt>
                    <dd data-tx-grand-total class="text-base font-extrabold text-ink tabular-nums">Rp 0</dd>
                </div>
                <div class="flex items-center justify-between text-ink-muted">
                    <dt>Jumlah Bayar</dt>
                    <dd data-tx-paid class="font-semibold text-ink tabular-nums">Rp 0</dd>
                </div>
                <div class="flex items-center justify-between text-ink-muted">
                    <dt>Kembalian</dt>
                    <dd data-tx-change class="font-bold text-brand-ink tabular-nums">Rp 0</dd>
                </div>
            </dl>

            {{-- Optional Note --}}
            <div data-tx-note-box class="hidden rounded-xl border border-border-subtle bg-slate-50 px-4 py-3 text-xs">
                <p class="font-bold text-ink">Catatan Pesanan</p>
                <p data-tx-note-text class="mt-0.5 text-ink-muted"></p>
            </div>

            {{-- Void Transaction Action (Paid Invoices Only) --}}
            <div data-tx-void-section class="hidden rounded-2xl border border-red-200/80 bg-danger-soft/50 p-4">
                <button
                    type="button"
                    data-tx-void-toggle
                    class="inline-flex min-h-9 w-full items-center justify-center gap-1.5 rounded-xl border border-red-300 bg-surface px-3.5 text-xs font-bold text-danger transition-colors hover:bg-danger-soft"
                >
                    <x-icon name="ban" class="h-4 w-4" />
                    <span>Batalkan (Void) Transaksi Ini</span>
                </button>

                <form method="POST" action="#" data-tx-void-form class="hidden space-y-3">
                    @csrf
                    <input type="hidden" name="q" value="{{ $filters['q'] }}">
                    <input type="hidden" name="status" value="{{ $filters['status'] }}">
                    <input type="hidden" name="start_date" value="{{ $filters['start_date'] }}">
                    <input type="hidden" name="end_date" value="{{ $filters['end_date'] }}">

                    <p data-tx-void-warning class="text-xs font-semibold leading-relaxed text-danger-ink">
                        Membatalkan transaksi ini akan menandai Buku Kas terkait sebagai <strong>Void</strong> dan memulihkan stok bahan baku secara otomatis.
                    </p>

                    <div>
                        <label for="tx-void-reason" class="mb-1 block text-xs font-semibold text-ink">
                            Alasan Pembatalan (Opsional)
                        </label>
                        <input
                            id="tx-void-reason"
                            type="text"
                            name="reason"
                            maxlength="200"
                            placeholder="Contoh: Pesanan salah input"
                            class="h-10 w-full rounded-lg border border-border-input bg-surface px-3 text-xs text-ink"
                        >
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <button
                            type="button"
                            data-tx-void-cancel
                            class="inline-flex min-h-9 items-center justify-center rounded-lg border border-border-subtle bg-surface px-3 text-xs font-semibold text-ink hover:bg-slate-50"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="inline-flex min-h-9 items-center justify-center rounded-lg bg-danger px-3 text-xs font-bold text-white hover:bg-red-800"
                        >
                            Ya, Void Nota
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Drawer Footer --}}
        <div data-tx-drawer-footer class="grid shrink-0 grid-cols-2 gap-3 border-t border-border-subtle bg-surface px-6 py-4">
            <button
                type="button"
                data-tx-reprint
                class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-xl border border-border-input/80 bg-surface px-3 text-xs font-bold text-ink transition-colors hover:bg-slate-50"
            >
                <x-icon name="printer" class="h-4 w-4" />
                <span>Cetak Ulang Struk</span>
            </button>

            <a
                href="{{ route('cashflow.index') }}"
                data-tx-cashflow-link
                class="inline-flex min-h-11 items-center justify-center rounded-xl bg-brand px-3 text-xs font-bold text-white transition-colors hover:bg-brand-hover active:scale-[0.98]"
            >
                Lihat di Buku Kas
            </a>
        </div>
    </aside>

    @include('partials.qris-payment-dialog')
</x-layouts.app>
