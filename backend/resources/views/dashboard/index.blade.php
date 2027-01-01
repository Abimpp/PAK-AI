@php
    use App\Support\Format;

    $bestMax = max(1, (int) collect($bestSellers)->max('quantity_sold'));
    $worstMax = max(1, (int) collect($worstSellers)->max('quantity_sold'));
    $hasBestSales = collect($bestSellers)->sum('quantity_sold') > 0;
@endphp

<x-layouts.app title="Dashboard Ringkasan" page-title="Dashboard Ringkasan">
    {{-- Screen-reader live announcement for topbar search --}}
    <p class="sr-only" aria-live="polite" data-search-status></p>

    {{-- Welcome & Segmented Time Filter Row --}}
    <div class="mb-6 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <h1 id="main-content" tabindex="-1" class="text-2xl font-extrabold tracking-tight text-ink">
                Selamat Datang, {{ $user->name }}
            </h1>
            <p class="mt-1 text-sm text-ink-muted">
                Ringkasan operasional &amp; profit {{ $restaurant->name }} — {{ $periodLabel }}
            </p>
        </div>

        {{-- Segmented Period Control --}}
        <div class="relative flex flex-wrap items-center gap-1 self-start rounded-xl border border-border-subtle bg-surface p-1 md:self-auto">
            <a
                href="{{ route('dashboard', ['period' => 'today']) }}"
                aria-current="{{ $periodKey === 'today' ? 'true' : 'false' }}"
                class="inline-flex min-h-9 items-center rounded-lg px-3.5 text-xs font-semibold transition-colors duration-150 {{ $periodKey === 'today'
                    ? 'bg-brand text-white'
                    : 'text-ink-muted hover:bg-slate-100 hover:text-ink' }}"
            >
                Hari Ini
            </a>
            <a
                href="{{ route('dashboard', ['period' => '7d']) }}"
                aria-current="{{ $periodKey === '7d' ? 'true' : 'false' }}"
                class="inline-flex min-h-9 items-center rounded-lg px-3.5 text-xs font-semibold transition-colors duration-150 {{ $periodKey === '7d'
                    ? 'bg-brand text-white'
                    : 'text-ink-muted hover:bg-slate-100 hover:text-ink' }}"
            >
                7 Hari
            </a>
            <a
                href="{{ route('dashboard', ['period' => 'month']) }}"
                aria-current="{{ $periodKey === 'month' ? 'true' : 'false' }}"
                class="inline-flex min-h-9 items-center rounded-lg px-3.5 text-xs font-semibold transition-colors duration-150 {{ $periodKey === 'month'
                    ? 'bg-brand text-white'
                    : 'text-ink-muted hover:bg-slate-100 hover:text-ink' }}"
            >
                Bulan Ini
            </a>

            <button
                type="button"
                data-popover-trigger="date-range-popover"
                aria-expanded="false"
                aria-controls="date-range-popover"
                class="inline-flex min-h-9 items-center gap-1.5 rounded-lg px-3.5 text-xs font-semibold transition-colors duration-150 {{ $periodKey === 'custom'
                    ? 'bg-brand text-white'
                    : 'text-ink-muted hover:bg-slate-100 hover:text-ink' }}"
            >
                <x-icon name="calendar" class="h-3.5 w-3.5" />
                <span>Pilih Tanggal</span>
            </button>

            {{-- Accessible Date Range Popover --}}
            <div
                id="date-range-popover"
                role="region"
                aria-label="Pilih rentang tanggal laporan"
                class="serbai-popover-shadow absolute top-full right-0 z-30 mt-2 hidden w-72 rounded-2xl border border-border-subtle bg-surface p-4"
            >
                <form method="GET" action="{{ route('dashboard') }}" class="space-y-3">
                    <input type="hidden" name="period" value="custom">
                    <p class="text-xs font-bold text-ink">Rentang Tanggal Kustom</p>

                    <div>
                        <label for="filter-start-date" class="mb-1 block text-xs font-semibold text-ink-muted">
                            Dari Tanggal
                        </label>
                        <input
                            id="filter-start-date"
                            type="date"
                            name="start_date"
                            value="{{ $startDate }}"
                            required
                            class="h-10 w-full rounded-lg border border-border-input bg-surface px-3 text-sm text-ink tabular-nums"
                        >
                    </div>

                    <div>
                        <label for="filter-end-date" class="mb-1 block text-xs font-semibold text-ink-muted">
                            Sampai Tanggal
                        </label>
                        <input
                            id="filter-end-date"
                            type="date"
                            name="end_date"
                            value="{{ $endDate }}"
                            required
                            class="h-10 w-full rounded-lg border border-border-input bg-surface px-3 text-sm text-ink tabular-nums"
                        >
                    </div>

                    <button
                        type="submit"
                        class="inline-flex min-h-10 w-full items-center justify-center rounded-lg bg-brand px-4 text-xs font-semibold text-white transition-colors hover:bg-brand-hover active:scale-[0.98]"
                    >
                        Terapkan Periode
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- Row 1: 4 Equal KPI Summary Cards --}}
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4 xl:gap-5">
        <x-kpi-card
            label="Total Penjualan"
            :value="Format::rupiah($kpis['total_sales'])"
            icon="banknote"
            icon-tone="brand"
            :badge-text="$salesTrend['text']"
            :badge-variant="$salesTrend['variant']"
            :badge-icon="$salesTrend['icon']"
        />

        <x-kpi-card
            label="Total Kas Keluar"
            :value="Format::rupiah($kpis['total_cash_out'])"
            icon="shopping-cart"
            icon-tone="danger"
            :badge-text="$cashOutTrend['text']"
            :badge-variant="$cashOutTrend['variant']"
            :badge-icon="$cashOutTrend['icon']"
        />

        <x-kpi-card
            label="Estimasi Laba Kotor (HPP)"
            :value="Format::rupiah($kpis['estimated_gross_profit'])"
            icon="trending-up"
            icon-tone="brand"
            :badge-text="'Margin '.Format::percent($kpis['gross_sales_margin'], 1)"
            badge-variant="brand"
            :subtext="'Saldo Kas: '.Format::rupiah($kpis['ending_cash_balance'])"
        />

        <x-kpi-card
            label="Total Transaksi"
            :value="number_format($kpis['total_transactions'], 0, ',', '.').' Invoice'"
            icon="receipt"
            icon-tone="warning"
            :subtext="'Rata-rata '.Format::rupiah($kpis['average_order_value']).' / nota'"
        />
    </div>

    {{-- Row 2: 8/4 Split — 30-Day Cashflow Chart & Flagship AI Highlight Card --}}
    <div class="mb-6 grid grid-cols-1 gap-6 xl:grid-cols-12">
        {{-- Left (8 cols): Cash In vs Cash Out Chart --}}
        <x-card class="xl:col-span-8">
            <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h2 class="text-base font-bold tracking-tight text-ink">
                        Arus Kas Masuk vs Kas Keluar (30 Hari)
                    </h2>
                    <p class="mt-0.5 text-xs text-ink-muted">
                        Perbandingan harian pendapatan kasir dan belanja operasional
                    </p>
                </div>

                <div class="flex items-center gap-4 text-xs font-semibold text-ink-muted">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-2.5 w-2.5 rounded-full bg-brand" aria-hidden="true"></span>
                        <span>Kas Masuk</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-2.5 w-2.5 rounded-full bg-danger" aria-hidden="true"></span>
                        <span>Kas Keluar</span>
                    </span>
                </div>
            </div>

            <figure>
                <div class="relative h-[265px] w-full">
                    <canvas
                        data-cashflow-chart
                        data-series='@json($chart)'
                        role="img"
                        aria-label="Grafik arus kas masuk dan kas keluar 30 hari terakhir"
                    ></canvas>
                </div>

                <figcaption class="sr-only">
                    Ringkasan arus kas 30 hari terakhir: total kas masuk {{ Format::rupiah($chartSummary['total_in']) }},
                    total kas keluar {{ Format::rupiah($chartSummary['total_out']) }}.
                    @if ($chartSummary['peak_value'] > 0 && $chartSummary['peak_date'] !== '')
                        Puncak kas masuk terjadi pada {{ $chartSummary['peak_date'] }} sebesar {{ Format::rupiah($chartSummary['peak_value']) }}.
                    @endif
                </figcaption>
            </figure>
        </x-card>

        {{-- Right (4 cols): Flagship AI Highlight Card --}}
        <section
            aria-labelledby="ai-highlight-heading"
            class="serbai-ai-card flex flex-col overflow-hidden rounded-2xl border border-ai-accent/75 bg-surface xl:col-span-4"
        >
            <div class="flex items-start gap-2.5 border-b border-indigo-200/75 bg-ai-soft/85 px-5 py-4">
                <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-white/90 text-ai">
                    <x-icon name="sparkles" class="h-4 w-4" />
                </span>
                <h2 id="ai-highlight-heading" class="text-[0.95rem] font-bold leading-snug text-ai-ink">
                    Rekomendasi AI Menunggu Persetujuan
                </h2>
            </div>

            <div class="flex flex-1 flex-col justify-between gap-4 p-5">
                <div class="space-y-3.5">
                    <div class="flex items-center justify-between gap-2">
                        <x-status-badge variant="ai" class="tabular-nums">
                            {{ $aiHighlight['pending_count'] }} / {{ $aiHighlight['max_slots'] }} Slot Pending
                        </x-status-badge>
                        <span class="text-xs font-medium text-ink-muted">Diperbarui hari ini</span>
                    </div>

                    @if (count($aiHighlight['previews']) > 0)
                        <ul class="space-y-2.5">
                            @foreach ($aiHighlight['previews'] as $preview)
                                <li
                                    data-search-item="{{ $preview['title'] }} {{ $preview['highlight'] }}"
                                    class="rounded-xl bg-slate-50/95 px-3.5 py-3"
                                >
                                    <p class="line-clamp-2 text-xs font-bold leading-snug text-ink">
                                        {{ $preview['title'] }}
                                    </p>
                                    <p class="mt-1 text-xs font-semibold text-brand-ink tabular-nums">
                                        {{ $preview['highlight'] }}
                                    </p>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <div class="rounded-xl bg-slate-50 px-4 py-6 text-center">
                            <p class="text-xs font-semibold text-ink">Belum ada antrean rekomendasi</p>
                            <p class="mt-1 text-xs text-ink-muted">
                                Minta Asisten AI menyusun usulan promo bundling baru (maks. 5 slot).
                            </p>
                        </div>
                    @endif
                </div>

                <a
                    href="{{ route('ai.bundling') }}"
                    class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-ai px-4 py-2.5 text-sm font-semibold text-white transition-all duration-150 hover:bg-ai-hover active:scale-[0.98]"
                >
                    <span>Tinjau di Asisten AI</span>
                    <x-icon name="arrow-right" class="h-4 w-4" />
                </a>
            </div>
        </section>
    </div>

    {{-- Row 3: 3 Equal Cards — Menu Performance, Ingredient Alerts, Recent Sales --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Card 1: Menu Performance (Best Seller / Worst Seller Tabs) --}}
        <x-card class="flex flex-col justify-between" data-tabs>
            <div>
                <h2 class="text-base font-bold tracking-tight text-ink">
                    Performa Menu {{ $shortPeriodTitle }}
                </h2>

                <div
                    role="tablist"
                    aria-label="Filter urutan performa menu"
                    class="mt-3 inline-flex rounded-full border border-border-subtle bg-canvas p-1"
                >
                    <button
                        type="button"
                        role="tab"
                        id="tab-best-seller"
                        aria-selected="true"
                        aria-controls="panel-best-seller"
                        tabindex="0"
                        class="min-h-8 rounded-full bg-brand px-3.5 text-xs font-semibold text-white shadow-xs transition-colors duration-150"
                    >
                        Best Seller
                    </button>
                    <button
                        type="button"
                        role="tab"
                        id="tab-worst-seller"
                        aria-selected="false"
                        aria-controls="panel-worst-seller"
                        tabindex="-1"
                        class="min-h-8 rounded-full px-3.5 text-xs font-semibold text-ink-muted transition-colors duration-150 hover:text-ink"
                    >
                        Worst Seller
                    </button>
                </div>

                {{-- Best Seller Panel --}}
                <div
                    id="panel-best-seller"
                    role="tabpanel"
                    aria-labelledby="tab-best-seller"
                    class="mt-5"
                >
                    @if ($hasBestSales && count($bestSellers) > 0)
                        <ul class="space-y-4">
                            @foreach ($bestSellers as $item)
                                @php
                                    $pct = min(100, max(6, (int) round(($item['quantity_sold'] / $bestMax) * 100)));
                                @endphp
                                <li data-search-item="{{ $item['name'] }}">
                                    <div class="mb-1.5 flex items-baseline justify-between gap-2 text-sm">
                                        <span class="truncate font-medium text-ink">{{ $item['name'] }}</span>
                                        <span class="shrink-0 font-bold text-ink tabular-nums">
                                            {{ number_format($item['quantity_sold'], 0, ',', '.') }}
                                        </span>
                                    </div>
                                    <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
                                        <div class="h-full rounded-full bg-brand transition-all duration-300" style="width: {{ $pct }}%"></div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <x-empty-state
                            icon="receipt"
                            title="Belum ada penjualan menu"
                            description="Catat transaksi pertama melalui Kasir (POS) untuk melihat ranking menu terlaris."
                            action-label="Buka Kasir"
                            :action-href="route('pos.index')"
                        />
                    @endif
                </div>

                {{-- Worst Seller Panel --}}
                <div
                    id="panel-worst-seller"
                    role="tabpanel"
                    aria-labelledby="tab-worst-seller"
                    class="mt-5 hidden"
                >
                    @if (count($worstSellers) > 0)
                        <ul class="space-y-4">
                            @foreach ($worstSellers as $item)
                                @php
                                    $pct = $item['quantity_sold'] > 0
                                        ? min(100, max(8, (int) round(($item['quantity_sold'] / $worstMax) * 100)))
                                        : 4;
                                @endphp
                                <li data-search-item="{{ $item['name'] }}">
                                    <div class="mb-1.5 flex items-baseline justify-between gap-2 text-sm">
                                        <span class="truncate font-medium text-ink">{{ $item['name'] }}</span>
                                        <span class="shrink-0 font-bold text-ink tabular-nums">
                                            {{ number_format($item['quantity_sold'], 0, ',', '.') }}
                                        </span>
                                    </div>
                                    <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
                                        <div class="h-full rounded-full bg-culinary-accent transition-all duration-300" style="width: {{ $pct }}%"></div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="py-6 text-center text-xs text-ink-muted">Belum ada menu aktif yang terdaftar.</p>
                    @endif
                </div>
            </div>
        </x-card>

        {{-- Card 2: Ingredient Alerts --}}
        <x-card class="flex flex-col justify-between gap-5">
            <div>
                <div class="mb-4 flex items-center justify-between gap-2">
                    <h2 class="text-base font-bold tracking-tight text-ink">Peringatan Bahan Baku</h2>
                    <span class="text-culinary" aria-hidden="true">
                        <x-icon name="alert-triangle" class="h-5 w-5" />
                    </span>
                </div>

                @if (count($ingredientAlerts) > 0)
                    <ul class="space-y-2.5">
                        @foreach ($ingredientAlerts as $alert)
                            <li
                                data-search-item="{{ $alert['name'] }} {{ $alert['badge'] }}"
                                class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-slate-50/90 px-3.5 py-3"
                            >
                                <span class="text-sm font-semibold text-ink">{{ $alert['name'] }}</span>
                                <x-status-badge :variant="$alert['variant']" class="tabular-nums">
                                    <x-icon :name="$alert['icon']" class="h-3 w-3" />
                                    <span>{{ $alert['badge'] }}</span>
                                </x-status-badge>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <x-empty-state
                        icon="check-circle"
                        title="Stok & Harga Bahan Aman"
                        description="Tidak ada bahan di bawah batas minimum atau mengalami lonjakan harga melebihi 15%."
                    />
                @endif
            </div>

            <div class="pt-1">
                <a
                    href="{{ route('ingredients.index') }}"
                    class="inline-flex items-center gap-1.5 text-sm font-semibold text-brand transition-colors hover:text-brand-hover"
                >
                    <span>Kelola Stok &amp; Resep</span>
                    <x-icon name="arrow-right" class="h-4 w-4" />
                </a>
            </div>
        </x-card>

        {{-- Card 3: Recent POS Transactions --}}
        <x-card class="flex flex-col justify-between gap-5">
            <div>
                <div class="mb-4 flex items-center justify-between gap-2">
                    <h2 class="text-base font-bold tracking-tight text-ink">Transaksi Kasir Terbaru</h2>
                    <span class="text-brand" aria-hidden="true">
                        <x-icon name="receipt" class="h-5 w-5" />
                    </span>
                </div>

                @if (count($recentSales) > 0)
                    <ul class="divide-y divide-slate-100">
                        @foreach ($recentSales as $sale)
                            <li
                                data-search-item="{{ $sale['invoice_number'] }} {{ $sale['time'] }}"
                                class="flex items-center justify-between gap-3 py-3 first:pt-1 last:pb-1"
                            >
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <a
                                            href="{{ route('transactions.index', ['sale' => $sale['id']]) }}"
                                            class="truncate text-sm font-bold text-ink tabular-nums hover:text-brand-ink hover:underline"
                                        >
                                            {{ $sale['invoice_number'] }}
                                        </a>
                                        @if ($sale['status'] === 'void')
                                            <x-status-badge variant="danger">Void</x-status-badge>
                                        @elseif ($sale['status'] === 'pending')
                                            <x-status-badge variant="warning">Menunggu</x-status-badge>
                                        @endif
                                    </div>
                                    <p class="mt-0.5 text-xs font-medium text-ink-muted tabular-nums">
                                        {{ $sale['time'] }} WIB • {{ $sale['items_count'] }} item
                                    </p>
                                </div>

                                <p class="shrink-0 text-sm font-bold tabular-nums {{ $sale['status'] === 'void' ? 'text-ink-muted line-through' : 'text-ink' }}">
                                    {{ Format::rupiah($sale['grand_total']) }}
                                </p>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <x-empty-state
                        icon="pos"
                        title="Belum ada transaksi kasir"
                        description="Setiap transaksi yang selesai di Kasir akan otomatis tercatat di sini dan di Buku Arus Kas."
                        action-label="Mulai Transaksi"
                        :action-href="route('pos.index')"
                    />
                @endif
            </div>

            <div class="pt-1">
                <a
                    href="{{ route('transactions.index') }}"
                    class="inline-flex items-center gap-1.5 text-sm font-semibold text-brand transition-colors hover:text-brand-hover"
                >
                    <span>Lihat Semua Riwayat</span>
                    <x-icon name="arrow-right" class="h-4 w-4" />
                </a>
            </div>
        </x-card>
    </div>
</x-layouts.app>
