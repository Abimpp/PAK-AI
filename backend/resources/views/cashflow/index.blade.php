@php
    use App\Enums\CashTransactionStatus;
    use App\Enums\CashTransactionType;
    use App\Support\Format;

    $oldType = old('type', 'out');
    $oldCategory = old('category', $oldType === 'in' ? 'penjualan' : 'belanja_bahan');
@endphp

<x-layouts.app title="Buku Arus Kas" page-title="Riwayat Transaksi & Arus Kas" :show-search="false">
    <x-slot:headerAction>
        <button
            type="button"
            data-cashflow-open-modal
            class="inline-flex h-10 items-center gap-1.5 rounded-xl bg-brand px-3.5 text-sm font-semibold text-white transition-all duration-150 hover:bg-brand-hover active:scale-[0.98] sm:px-4"
        >
            <x-icon name="plus" class="h-4 w-4" />
            <span>Catat Kas Baru</span>
        </button>
    </x-slot:headerAction>

    <div data-cashflow-root>
        <h1 id="main-content" tabindex="-1" class="sr-only">
            Buku Arus Kas (Masuk &amp; Keluar) — {{ $restaurant->name }}
        </h1>

        {{-- Connected 2-Tab Navigation Bar --}}
        <nav aria-label="Tab Riwayat dan Arus Kas" class="mb-5 border-b border-border-subtle">
            <ul class="flex flex-wrap gap-6">
                <li>
                    <a
                        href="{{ route('transactions.index') }}"
                        class="inline-flex min-h-11 items-center border-b-2 border-transparent pb-3 text-sm font-semibold text-ink-muted transition-colors hover:border-slate-300 hover:text-ink"
                    >
                        Riwayat Transaksi Penjualan
                    </a>
                </li>
                <li>
                    <a
                        href="{{ route('cashflow.index') }}"
                        aria-current="page"
                        class="inline-flex min-h-11 items-center border-b-2 border-brand pb-3 text-sm font-bold text-brand-ink"
                    >
                        Buku Arus Kas (Masuk &amp; Keluar)
                    </a>
                </li>
            </ul>
        </nav>

        {{-- Row 1: 3 Cashflow Summary Cards --}}
        <div class="mb-5 grid grid-cols-1 gap-4 md:grid-cols-3">
            {{-- Total Kas Masuk --}}
            <article class="serbai-card flex flex-col justify-between gap-2.5 rounded-2xl border border-border-subtle bg-surface p-5">
                <div class="flex items-start justify-between gap-3">
                    <p class="text-sm font-medium text-ink-muted">Total Kas Masuk</p>
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-success-soft text-success-ink">
                        <x-icon name="arrow-down" class="h-[18px] w-[18px]" />
                    </span>
                </div>
                <p class="text-2xl font-extrabold tracking-tight text-brand-ink tabular-nums sm:text-[1.65rem]">
                    {{ Format::rupiah($summary['total_in']) }}
                </p>
                <p class="text-xs font-medium text-ink-muted tabular-nums">
                    {{ number_format($posInCount, 0, ',', '.') }} dari Kasir + {{ number_format($manualInCount, 0, ',', '.') }} Manual
                </p>
            </article>

            {{-- Total Kas Keluar --}}
            <article class="serbai-card flex flex-col justify-between gap-2.5 rounded-2xl border border-border-subtle bg-surface p-5">
                <div class="flex items-start justify-between gap-3">
                    <p class="text-sm font-medium text-ink-muted">Total Kas Keluar</p>
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-danger-soft text-danger-ink">
                        <x-icon name="arrow-up" class="h-[18px] w-[18px]" />
                    </span>
                </div>
                <p class="text-2xl font-extrabold tracking-tight text-danger tabular-nums sm:text-[1.65rem]">
                    {{ Format::rupiah($summary['total_out']) }}
                </p>
                <p class="text-xs font-medium text-ink-muted tabular-nums">
                    Belanja bahan {{ Format::rupiah($summary['raw_materials']) }} &amp; operasional
                </p>
            </article>

            {{-- Saldo Kas Bersih (Highlighted Emerald Card) --}}
            <article class="serbai-card flex flex-col justify-between gap-2.5 rounded-2xl border border-brand/55 bg-brand-soft/75 p-5">
                <div class="flex items-start justify-between gap-3">
                    <p class="text-sm font-semibold text-brand-ink">Saldo Kas Bersih</p>
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-brand text-white">
                        <x-icon name="banknote" class="h-[18px] w-[18px]" />
                    </span>
                </div>
                <p class="text-2xl font-extrabold tracking-tight text-ink tabular-nums sm:text-[1.65rem]">
                    {{ Format::rupiah($summary['ending_balance']) }}
                </p>
                <p class="text-xs font-medium text-brand-ink tabular-nums">
                    Arus periode {{ Format::rupiah($summary['net_cash_flow'], true) }} • Margin kas kotor {{ Format::percent($summary['gross_cash_margin'], 1) }} / bersih {{ Format::percent($summary['net_cash_margin'], 1) }}
                </p>
            </article>
        </div>

        {{-- Filter Toolbar --}}
        <x-card padding="p-3.5 sm:p-4" class="mb-5">
            <form method="GET" action="{{ route('cashflow.index') }}" class="flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
                <div class="flex flex-1 flex-wrap items-center gap-2.5">
                    {{-- Type Segmented Pills --}}
                    <div class="inline-flex rounded-xl border border-border-subtle bg-canvas p-1" role="group" aria-label="Filter tipe arus kas">
                        @foreach ([
                            'all' => 'Semua',
                            'in' => 'Kas Masuk',
                            'out' => 'Kas Keluar',
                        ] as $typeKey => $typeLabel)
                            <a
                                href="{{ route('cashflow.index', array_merge($filters, ['type' => $typeKey])) }}"
                                aria-current="{{ $filters['type'] === $typeKey ? 'true' : 'false' }}"
                                class="inline-flex min-h-8 items-center rounded-lg px-3 text-xs font-semibold transition-colors {{ $filters['type'] === $typeKey
                                    ? 'bg-brand text-white'
                                    : 'text-ink-muted hover:text-ink' }}"
                            >
                                {{ $typeLabel }}
                            </a>
                        @endforeach
                    </div>

                    <input type="hidden" name="type" value="{{ $filters['type'] }}">

                    {{-- Category Dropdown --}}
                    <div>
                        <label for="cf-filter-category" class="sr-only">Filter kategori kas</label>
                        <select
                            id="cf-filter-category"
                            name="category"
                            class="h-10 rounded-xl border border-border-input/80 bg-surface px-3 text-xs font-semibold text-ink focus:border-brand"
                        >
                            <option value="all" @selected($filters['category'] === 'all')>Semua Kategori</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->value }}" @selected($filters['category'] === $cat->value)>
                                    {{ $cat->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Date Range Popover --}}
                    <div class="relative">
                        <button
                            type="button"
                            data-popover-trigger="cf-date-popover"
                            aria-expanded="false"
                            aria-controls="cf-date-popover"
                            class="inline-flex h-10 items-center gap-2 rounded-xl border border-border-input/80 bg-surface px-3 text-xs font-semibold text-ink tabular-nums hover:bg-slate-50"
                        >
                            <x-icon name="calendar" class="h-4 w-4 text-ink-muted" />
                            <span>{{ $dateRangeLabel }}</span>
                        </button>

                        <div
                            id="cf-date-popover"
                            role="region"
                            aria-label="Filter rentang tanggal buku kas"
                            class="serbai-popover-shadow absolute top-full left-0 z-30 mt-2 hidden w-72 rounded-2xl border border-border-subtle bg-surface p-4"
                        >
                            <p class="mb-3 text-xs font-bold text-ink">Rentang Tanggal</p>
                            <div class="space-y-3">
                                <div>
                                    <label for="cf-start-date" class="mb-1 block text-xs font-semibold text-ink-muted">Dari Tanggal</label>
                                    <input
                                        id="cf-start-date"
                                        type="date"
                                        name="start_date"
                                        value="{{ $filters['start_date'] }}"
                                        class="h-10 w-full rounded-lg border border-border-input bg-surface px-3 text-sm text-ink tabular-nums"
                                    >
                                </div>
                                <div>
                                    <label for="cf-end-date" class="mb-1 block text-xs font-semibold text-ink-muted">Sampai Tanggal</label>
                                    <input
                                        id="cf-end-date"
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

                    {{-- Search Box --}}
                    <div class="relative min-w-[200px] flex-1 sm:max-w-xs">
                        <label for="cf-search" class="sr-only">Cari keterangan kas atau nomor invoice</label>
                        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-ink-muted">
                            <x-icon name="search" class="h-4 w-4" />
                        </span>
                        <input
                            id="cf-search"
                            type="search"
                            name="q"
                            value="{{ $filters['q'] }}"
                            placeholder="Cari keterangan kas..."
                            class="h-10 w-full rounded-xl border border-border-input/80 bg-canvas pr-3 pl-9 text-xs text-ink placeholder:text-ink-muted/85 focus:border-brand focus:bg-surface"
                        >
                    </div>

                    <button
                        type="submit"
                        class="inline-flex h-10 items-center justify-center rounded-xl bg-brand px-4 text-xs font-semibold text-white transition-colors hover:bg-brand-hover active:scale-[0.98]"
                    >
                        Filter
                    </button>

                    @if ($filters['q'] !== '' || $filters['type'] !== 'all' || $filters['category'] !== 'all')
                        <a
                            href="{{ route('cashflow.index') }}"
                            class="inline-flex h-10 items-center px-2 text-xs font-semibold text-ink-muted hover:text-ink"
                        >
                            Reset
                        </a>
                    @endif
                </div>

                <div class="flex items-center gap-2">
                    <a
                        href="{{ route('cashflow.export', $filters) }}"
                        class="inline-flex h-10 items-center gap-2 rounded-xl border border-border-input/80 bg-surface px-3.5 text-xs font-bold text-ink transition-colors hover:bg-slate-50"
                    >
                        <x-icon name="download" class="h-4 w-4 text-ink-muted" />
                        <span>Ekspor CSV</span>
                    </a>
                </div>
            </form>
        </x-card>

        {{-- Cashflow Ledger Table --}}
        <x-card padding="p-0" class="overflow-hidden">
            @if ($transactions->isEmpty())
                <div class="p-6">
                    <x-empty-state
                        icon="cashflow"
                        title="Belum ada catatan arus kas"
                        description="Transaksi Kasir POS otomatis tercatat di sini, atau klik Catat Kas Baru untuk input belanja bahan dan pengeluaran operasional."
                    />
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[860px] border-collapse text-left text-sm">
                        <caption class="sr-only">Buku arus kas masuk dan keluar {{ $restaurant->name }}</caption>
                        <thead class="border-b border-border-subtle bg-slate-50/80 text-xs font-semibold text-ink-muted">
                            <tr>
                                <th scope="col" class="px-5 py-3.5">Tanggal</th>
                                <th scope="col" class="px-4 py-3.5">Tipe</th>
                                <th scope="col" class="px-4 py-3.5">Kategori</th>
                                <th scope="col" class="px-4 py-3.5">Keterangan &amp; Referensi</th>
                                <th scope="col" class="px-4 py-3.5">Sumber</th>
                                <th scope="col" class="px-4 py-3.5 text-right">Nominal</th>
                                <th scope="col" class="px-5 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($transactions as $tx)
                                @php
                                    $isIn = $tx->type === CashTransactionType::In;
                                    $isVoid = $tx->status === CashTransactionStatus::Void;
                                    $isPos = $tx->isFromPos();
                                @endphp
                                <tr class="transition-colors duration-150 hover:bg-slate-50/80 {{ $isVoid ? 'bg-slate-50/50' : '' }}">
                                    <td class="px-5 py-4 align-middle text-xs font-medium text-ink-muted tabular-nums whitespace-nowrap">
                                        {{ Format::dateTimeShort($tx->transaction_date) }}
                                    </td>
                                    <td class="px-4 py-4 align-middle whitespace-nowrap">
                                        <x-status-badge :variant="$isIn ? 'success' : 'danger'">
                                            <x-icon :name="$isIn ? 'arrow-down' : 'arrow-up'" class="h-3 w-3" />
                                            <span>{{ $tx->type->label() }}</span>
                                        </x-status-badge>
                                    </td>
                                    <td class="px-4 py-4 align-middle text-xs font-semibold text-ink whitespace-nowrap">
                                        {{ $tx->category->label() }}
                                    </td>
                                    <td class="max-w-md px-4 py-4 align-middle">
                                        <div class="flex flex-wrap items-center gap-1.5 text-xs font-medium text-ink">
                                            <span>{{ $tx->description ?: '—' }}</span>
                                            @if ($tx->sale)
                                                <a
                                                    href="{{ route('transactions.index', ['sale' => $tx->sale->id]) }}"
                                                    class="inline-flex items-center rounded-md bg-ai-soft px-2 py-0.5 text-[11px] font-bold text-ai-ink tabular-nums transition-colors hover:bg-indigo-100"
                                                >
                                                    {{ $tx->sale->invoice_number }}
                                                </a>
                                            @endif
                                            @if ($isVoid)
                                                <x-status-badge variant="danger">Dibatalkan</x-status-badge>
                                            @endif
                                        </div>

                                        @if ($tx->purchaseDetails->isNotEmpty())
                                            <p class="mt-1 text-[11px] font-medium text-ink-muted">
                                                Stok bahan:
                                                {{ $tx->purchaseDetails->map(fn ($pd): string => ($pd->ingredient?->name ?? 'Bahan').' '.Format::quantity((float) $pd->quantity, (string) ($pd->ingredient?->unit ?? 'pcs')))->implode(', ') }}
                                            </p>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4 align-middle whitespace-nowrap">
                                        <x-status-badge :variant="$isPos ? 'brand' : 'neutral'">
                                            {{ $isPos ? 'Kasir Otomatis' : 'Input Manual' }}
                                        </x-status-badge>
                                    </td>
                                    <td class="px-4 py-4 text-right align-middle text-sm font-bold tabular-nums whitespace-nowrap {{ $isVoid
                                        ? 'text-ink-muted line-through'
                                        : ($isIn ? 'text-success-ink' : 'text-danger-ink') }}">
                                        {{ ($isIn ? '+ ' : '- ').Format::rupiah($tx->amount) }}
                                    </td>
                                    <td class="px-5 py-4 text-right align-middle whitespace-nowrap">
                                        @if ($isPos && $tx->sale)
                                            <a
                                                href="{{ route('transactions.index', ['sale' => $tx->sale->id]) }}"
                                                class="inline-flex min-h-8 items-center rounded-lg px-2.5 text-xs font-bold text-brand-ink hover:bg-brand-soft"
                                            >
                                                Lihat Nota
                                            </a>
                                        @elseif (! $isVoid)
                                            <button
                                                type="button"
                                                data-cf-void-open
                                                data-void-url="{{ route('cashflow.void', $tx) }}"
                                                data-void-label="{{ $tx->category->label() }} ({{ Format::rupiah($tx->amount) }})"
                                                class="inline-flex min-h-8 items-center gap-1 rounded-lg border border-red-200 bg-surface px-2.5 text-xs font-bold text-danger transition-colors hover:bg-danger-soft"
                                            >
                                                <x-icon name="ban" class="h-3.5 w-3.5" />
                                                <span>Void</span>
                                            </button>
                                        @else
                                            <span class="text-xs font-medium text-ink-muted">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($transactions->hasPages())
                    <div class="border-t border-border-subtle px-5 py-3.5">
                        {{ $transactions->links() }}
                    </div>
                @endif
            @endif
        </x-card>

        <script id="cf-ingredients-data" type="application/json">@json($ingredients)</script>
    </div>

    {{-- Accessible Native <dialog>: Catat Transaksi Kas Manual --}}
    <dialog
        id="cashflow-create-dialog"
        aria-labelledby="cf-create-title"
        data-open-on-load="{{ $errors->any() ? 'true' : 'false' }}"
        class="m-auto w-[calc(100%-2rem)] max-w-xl rounded-2xl border border-border-subtle bg-surface p-0 text-ink shadow-2xl"
    >
        <div class="flex items-center justify-between border-b border-border-subtle px-6 py-4">
            <h2 id="cf-create-title" class="text-base font-extrabold text-ink">
                Catat Transaksi Kas Manual
            </h2>
            <button
                type="button"
                data-cashflow-close-modal
                aria-label="Tutup modal catat kas"
                class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-ink-muted hover:bg-slate-100 hover:text-ink"
            >
                <x-icon name="x" class="h-5 w-5" />
            </button>
        </div>

        <form method="POST" action="{{ route('cashflow.store') }}" class="serbai-scroll max-h-[78vh] space-y-4 overflow-y-auto px-6 py-5">
            @csrf

            @if ($errors->any())
                <div role="alert" class="rounded-xl border border-red-200 bg-danger-soft px-4 py-3 text-xs font-semibold text-danger-ink">
                    <ul class="list-disc space-y-1 pl-4">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Segmented Type Toggle: Kas Keluar | Kas Masuk --}}
            <div>
                <input type="hidden" name="type" value="{{ $oldType }}" data-cf-type-input>
                <div class="flex gap-1.5 rounded-xl border border-border-subtle bg-canvas p-1" role="group" aria-label="Pilih tipe transaksi kas">
                    <button
                        type="button"
                        data-cf-type-btn="out"
                        aria-pressed="{{ $oldType === 'out' ? 'true' : 'false' }}"
                        class="flex min-h-10 flex-1 items-center justify-center rounded-lg bg-danger-soft text-xs font-bold text-danger-ink"
                    >
                        Kas Keluar
                    </button>
                    <button
                        type="button"
                        data-cf-type-btn="in"
                        aria-pressed="{{ $oldType === 'in' ? 'true' : 'false' }}"
                        class="flex min-h-10 flex-1 items-center justify-center rounded-lg text-xs font-semibold text-ink-muted"
                    >
                        Kas Masuk
                    </button>
                </div>
            </div>

            {{-- Category --}}
            <div>
                <label for="cf-modal-category" class="mb-1.5 block text-xs font-bold text-ink">
                    Kategori
                </label>
                <select
                    id="cf-modal-category"
                    name="category"
                    data-cf-category
                    required
                    class="h-11 w-full rounded-xl border border-border-input bg-surface px-3.5 text-sm font-medium text-ink focus:border-brand"
                >
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->value }}" @selected($oldCategory === $cat->value)>
                            {{ $cat->label() }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Amount & Transaction Date --}}
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="cf-modal-amount" class="mb-1.5 block text-xs font-bold text-ink">
                        Nominal (Rp)
                    </label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-sm font-bold text-ink-muted">Rp</span>
                        <input
                            id="cf-modal-amount"
                            type="number"
                            name="amount"
                            min="1"
                            step="500"
                            inputmode="numeric"
                            value="{{ old('amount') }}"
                            data-cf-amount
                            required
                            placeholder="350000"
                            class="h-11 w-full rounded-xl border border-border-input bg-surface pr-3.5 pl-10 text-sm font-bold text-ink tabular-nums focus:border-brand"
                        >
                    </div>
                </div>

                <div>
                    <label for="cf-modal-date" class="mb-1.5 block text-xs font-bold text-ink">
                        Tanggal &amp; Jam Transaksi
                    </label>
                    <input
                        id="cf-modal-date"
                        type="datetime-local"
                        name="transaction_date"
                        value="{{ old('transaction_date', $defaultDateTime) }}"
                        required
                        class="h-11 w-full rounded-xl border border-border-input bg-surface px-3.5 text-sm text-ink tabular-nums focus:border-brand"
                    >
                </div>
            </div>

            {{-- Optional Dynamic Purchase Details Repeater (for Belanja Bahan Baku) --}}
            @if ($ingredients->isNotEmpty())
                <div data-cf-purchase-section class="rounded-2xl border border-dashed border-teal-300 bg-brand-soft/45 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <p class="text-xs font-bold text-brand-ink">Rincian Belanja Bahan Baku (Opsional)</p>
                            <p class="text-[11px] text-ink-muted">
                                Tambahkan item bahan untuk otomatis memperbarui stok &amp; riwayat harga.
                            </p>
                        </div>
                        <button
                            type="button"
                            data-cf-add-purchase
                            class="inline-flex min-h-8 items-center gap-1 rounded-lg bg-brand px-3 text-xs font-semibold text-white hover:bg-brand-hover"
                        >
                            <x-icon name="plus" class="h-3.5 w-3.5" />
                            <span>Tambah Bahan</span>
                        </button>
                    </div>

                    <div data-cf-purchase-rows class="mt-3 space-y-2.5"></div>
                </div>
            @endif

            {{-- Description --}}
            <div>
                <label for="cf-modal-description" class="mb-1.5 block text-xs font-bold text-ink">
                    Keterangan
                </label>
                <textarea
                    id="cf-modal-description"
                    name="description"
                    rows="3"
                    maxlength="500"
                    placeholder="Contoh: Beli cabai rawit merah, bawang putih, dan tepung bumbu crispy"
                    class="w-full rounded-xl border border-border-input bg-surface px-3.5 py-2.5 text-sm text-ink placeholder:text-ink-muted/80 focus:border-brand"
                >{{ old('description') }}</textarea>
            </div>

            {{-- Modal Footer --}}
            <div class="grid grid-cols-2 gap-3 border-t border-border-subtle pt-4">
                <button
                    type="button"
                    data-cashflow-close-modal
                    class="inline-flex min-h-11 items-center justify-center rounded-xl border border-border-input/80 bg-surface px-4 text-sm font-bold text-ink transition-colors hover:bg-slate-50"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    class="inline-flex min-h-11 items-center justify-center rounded-xl bg-brand px-4 text-sm font-bold text-white transition-colors hover:bg-brand-hover active:scale-[0.98]"
                >
                    Simpan Catatan Kas
                </button>
            </div>
        </form>
    </dialog>

    {{-- Accessible Native <dialog>: Void Manual Cash Confirmation --}}
    <dialog
        id="cashflow-void-dialog"
        aria-labelledby="cf-void-title"
        class="m-auto w-[calc(100%-2rem)] max-w-md rounded-2xl border border-border-subtle bg-surface p-6 text-ink shadow-2xl"
    >
        <div class="flex items-start gap-3">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-danger-soft text-danger">
                <x-icon name="alert-triangle" class="h-5 w-5" />
            </span>
            <div>
                <h2 id="cf-void-title" class="text-base font-extrabold text-ink">
                    Batalkan (Void) Catatan Kas?
                </h2>
                <p class="mt-1 text-xs leading-relaxed text-ink-muted">
                    Transaksi <strong data-cf-void-label class="text-ink">ini</strong> akan ditandai <strong>Dibatalkan (Void)</strong> dan tidak lagi dihitung dalam saldo maupun margin kas.
                </p>
            </div>
        </div>

        <form method="POST" action="#" data-cf-void-form class="mt-5 grid grid-cols-2 gap-3">
            @csrf
            <input type="hidden" name="q" value="{{ $filters['q'] }}">
            <input type="hidden" name="type" value="{{ $filters['type'] }}">
            <input type="hidden" name="category" value="{{ $filters['category'] }}">
            <input type="hidden" name="start_date" value="{{ $filters['start_date'] }}">
            <input type="hidden" name="end_date" value="{{ $filters['end_date'] }}">

            <button
                type="button"
                data-cf-void-close
                class="inline-flex min-h-10 items-center justify-center rounded-xl border border-border-subtle bg-surface px-4 text-xs font-bold text-ink hover:bg-slate-50"
            >
                Batal
            </button>
            <button
                type="submit"
                class="inline-flex min-h-10 items-center justify-center rounded-xl bg-danger px-4 text-xs font-bold text-white hover:bg-red-800"
            >
                Ya, Void Catatan
            </button>
        </form>
    </dialog>
</x-layouts.app>
