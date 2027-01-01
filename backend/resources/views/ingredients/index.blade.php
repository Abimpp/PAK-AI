@php
    $lowStockCount = $alerts['summary']['low_stock_count'] ?? 0;
    $spikeCount = $alerts['summary']['price_spike_count'] ?? 0;
    $lowNames = collect($alerts['low_stock'] ?? [])->pluck('name')->take(3)->implode(', ');
    $spikeNames = collect($alerts['price_spikes'] ?? [])->pluck('name')->take(3)->implode(', ');
    $hasAnyAlert = $lowStockCount > 0 || $spikeCount > 0;
@endphp

<x-layouts.app title="Stok Bahan Baku & Riwayat Harga" page-title="Produk, Resep & Bahan Baku" :show-search="false">
    <x-slot:headerAction>
        <button
            type="button"
            data-ing-open-create
            class="inline-flex h-10 items-center gap-1.5 rounded-xl bg-brand px-3.5 text-sm font-semibold text-white transition-all duration-150 hover:bg-brand-hover active:scale-[0.98] sm:px-4"
        >
            <x-icon name="plus" class="h-4 w-4" />
            <span>Tambah Bahan Baku</span>
        </button>
    </x-slot:headerAction>

    <div data-ingredients-root data-selected-id="{{ $selectedId }}">
        <h1 id="main-content" tabindex="-1" class="sr-only">
            Stok Bahan Baku &amp; Riwayat Harga — {{ $restaurant->name }}
        </h1>

        {{-- Connected 2-Tab Navigation Bar --}}
        <nav aria-label="Tab Produk dan Bahan Baku" class="mb-5 border-b border-border-subtle">
            <ul class="flex flex-wrap gap-6">
                <li>
                    <a
                        href="{{ route('products.index') }}"
                        class="inline-flex min-h-11 items-center border-b-2 border-transparent pb-3 text-sm font-semibold text-ink-muted transition-colors hover:border-slate-300 hover:text-ink"
                    >
                        Produk &amp; Resep Menu
                    </a>
                </li>
                <li>
                    <a
                        href="{{ route('ingredients.index') }}"
                        aria-current="page"
                        class="inline-flex min-h-11 items-center border-b-2 border-brand pb-3 text-sm font-bold text-brand-ink"
                    >
                        Stok Bahan Baku &amp; Riwayat Harga
                    </a>
                </li>
            </ul>
        </nav>

        @if ($errors->any())
            <div role="alert" class="mb-5 rounded-xl border border-red-200 bg-danger-soft px-4 py-3 text-xs font-semibold text-danger-ink">
                <ul class="list-disc space-y-1 pl-4">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Top Alert Banner --}}
        @if ($hasAnyAlert)
            <div
                role="status"
                class="mb-5 flex flex-col gap-3 rounded-2xl border border-red-200/90 bg-danger-soft/75 px-5 py-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="flex items-start gap-2.5 text-xs font-semibold leading-relaxed text-danger-ink sm:text-sm">
                    <x-icon name="alert-triangle" class="mt-0.5 h-4 w-4 shrink-0 text-danger" />
                    <p>
                        @if ($lowStockCount > 0)
                            <strong>{{ $lowStockCount }} bahan baku</strong> berada di bawah stok minimum ({{ $lowNames }})
                        @endif
                        @if ($lowStockCount > 0 && $spikeCount > 0)
                            dan
                        @endif
                        @if ($spikeCount > 0)
                            <strong>{{ $spikeCount }} bahan</strong> mengalami lonjakan harga &gt;15% ({{ $spikeNames }})
                        @endif
                        .
                    </p>
                </div>

                @if ($filter === 'alerts')
                    <a
                        href="{{ route('ingredients.index', array_filter(['q' => $q])) }}"
                        class="inline-flex min-h-9 shrink-0 items-center justify-center rounded-xl border border-border-subtle bg-surface px-3.5 text-xs font-bold text-ink transition-colors hover:bg-slate-50"
                    >
                        Tampilkan Semua Bahan
                    </a>
                @else
                    <a
                        href="{{ route('ingredients.index', array_filter(['filter' => 'alerts', 'q' => $q])) }}"
                        class="inline-flex min-h-9 shrink-0 items-center justify-center rounded-xl border border-red-200 bg-surface px-3.5 text-xs font-bold text-danger-ink transition-colors hover:bg-red-50"
                    >
                        Filter Stok Kritis
                    </a>
                @endif
            </div>
        @endif

        {{-- Compact Search Bar --}}
        <form method="GET" action="{{ route('ingredients.index') }}" class="mb-5 flex flex-wrap items-center gap-2.5">
            @if ($filter === 'alerts')
                <input type="hidden" name="filter" value="alerts">
            @endif
            <div class="relative min-w-[220px] flex-1 sm:max-w-sm">
                <label for="ing-search" class="sr-only">Cari nama atau merek bahan baku</label>
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-ink-muted">
                    <x-icon name="search" class="h-4 w-4" />
                </span>
                <input
                    id="ing-search"
                    type="search"
                    name="q"
                    value="{{ $q }}"
                    placeholder="Cari nama atau merek bahan baku..."
                    class="h-10 w-full rounded-xl border border-border-input/80 bg-surface pr-3 pl-9 text-xs text-ink placeholder:text-ink-muted/85 focus:border-brand"
                >
            </div>
            <button
                type="submit"
                class="inline-flex h-10 items-center rounded-xl bg-brand px-4 text-xs font-semibold text-white hover:bg-brand-hover"
            >
                Cari
            </button>
            @if ($q !== '' || $filter === 'alerts')
                <a
                    href="{{ route('ingredients.index') }}"
                    class="inline-flex h-10 items-center px-2 text-xs font-semibold text-ink-muted hover:text-ink"
                >
                    Reset
                </a>
            @endif
        </form>

        @if (count($rows) === 0)
            <x-card padding="p-8">
                <x-empty-state
                    icon="products"
                    title="Belum ada bahan baku ditemukan"
                    description="Tambahkan bahan baku pertama Anda untuk menghitung HPP resep secara otomatis dan memantau tren harga."
                />
            </x-card>
        @else
            {{-- Split 65% Left Table / 35% Right Price History Panel --}}
            <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-12">
                {{-- Left (8 cols): Ingredients Table --}}
                <x-card padding="p-0" class="overflow-hidden xl:col-span-8">
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[680px] border-collapse text-left text-sm">
                            <caption class="sr-only">Daftar stok bahan baku dan tren harga {{ $restaurant->name }}</caption>
                            <thead class="border-b border-border-subtle bg-slate-50/80 text-xs font-semibold text-ink-muted">
                                <tr>
                                    <th scope="col" class="px-5 py-3.5">Nama Bahan</th>
                                    <th scope="col" class="px-4 py-3.5">Stok Saat Ini</th>
                                    <th scope="col" class="px-4 py-3.5">Stok Min.</th>
                                    <th scope="col" class="px-4 py-3.5 text-right">Harga Terkini</th>
                                    <th scope="col" class="px-4 py-3.5">Tren Harga</th>
                                    <th scope="col" class="px-5 py-3.5 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($rows as $row)
                                    @php
                                        $barColor = $row['is_critical']
                                            ? 'bg-danger'
                                            : ($row['is_low_stock'] ? 'bg-culinary-accent' : 'bg-brand');
                                        $trendVariant = $row['is_price_spike']
                                            ? 'danger'
                                            : ($row['change_ratio'] > 0.005 ? 'warning' : ($row['change_ratio'] < -0.005 ? 'success' : 'neutral'));
                                    @endphp
                                    <tr
                                        data-ing-row="{{ $row['id'] }}"
                                        class="transition-colors duration-150 hover:bg-slate-50/80 {{ $row['id'] === $selectedId ? 'bg-brand-soft/65' : '' }}"
                                    >
                                        <td class="px-5 py-4 align-middle">
                                            <button
                                                type="button"
                                                data-ing-select="{{ $row['id'] }}"
                                                class="text-left text-sm font-bold text-ink hover:text-brand-ink"
                                            >
                                                {{ $row['name'] }}
                                            </button>
                                            @if ($row['brand'])
                                                <p class="mt-0.5 text-[11px] font-medium text-ink-muted">{{ $row['brand'] }}</p>
                                            @endif
                                        </td>
                                        <td class="px-4 py-4 align-middle">
                                            <p class="text-xs font-bold tabular-nums {{ $row['is_critical'] ? 'text-danger-ink' : 'text-ink' }}">
                                                {{ $row['stock_display'] }}
                                            </p>
                                            <div class="mt-1.5 h-1.5 w-24 overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
                                                <div class="h-full rounded-full {{ $barColor }}" style="width: {{ $row['bar_ratio'] }}%"></div>
                                            </div>
                                        </td>
                                        <td class="px-4 py-4 align-middle text-xs font-medium text-ink-muted tabular-nums whitespace-nowrap">
                                            {{ $row['minimum_stock_display'] }}
                                        </td>
                                        <td class="px-4 py-4 text-right align-middle text-xs font-bold text-ink tabular-nums whitespace-nowrap">
                                            {{ $row['current_price_display'] }}
                                        </td>
                                        <td class="px-4 py-4 align-middle whitespace-nowrap">
                                            <x-status-badge :variant="$trendVariant" class="tabular-nums">
                                                @if ($row['change_ratio'] > 0.005)
                                                    <x-icon name="arrow-up" class="h-3 w-3" />
                                                @elseif ($row['change_ratio'] < -0.005)
                                                    <x-icon name="arrow-down" class="h-3 w-3" />
                                                @endif
                                                <span>{{ $row['change_percent_label'] }}</span>
                                            </x-status-badge>
                                        </td>
                                        <td class="px-5 py-4 text-right align-middle whitespace-nowrap">
                                            <button
                                                type="button"
                                                data-ing-select="{{ $row['id'] }}"
                                                aria-label="Lihat riwayat harga {{ $row['name'] }}"
                                                class="inline-flex min-h-8 items-center rounded-lg px-2.5 text-xs font-bold text-brand-ink transition-colors hover:bg-brand-soft"
                                            >
                                                Detail
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-card>

                {{-- Right (4 cols): Price History & Detail Panel --}}
                <aside aria-label="Detail dan Riwayat Harga Bahan" class="xl:col-span-4">
                    <x-card padding="p-5" class="space-y-5">
                        {{-- Header --}}
                        <div>
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <p class="text-xs font-semibold text-ink-muted">Riwayat Harga</p>
                                <span data-ing-detail-badge class="serbai-pill inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold">—</span>
                            </div>
                            <h2 data-ing-detail-name class="mt-1 text-lg font-extrabold tracking-tight text-ink">—</h2>
                            <p data-ing-detail-meta class="mt-0.5 text-xs font-medium text-ink-muted">—</p>
                        </div>

                        {{-- Quick Action Buttons --}}
                        <div class="grid grid-cols-2 gap-2">
                            <button
                                type="button"
                                data-ing-open-stock-price
                                class="col-span-2 inline-flex min-h-10 items-center justify-center rounded-xl border border-border-input/80 bg-surface px-3 text-xs font-bold text-ink transition-colors hover:bg-slate-50"
                            >
                                Update Stok &amp; Harga
                            </button>
                            <button
                                type="button"
                                data-ing-open-adjust
                                class="inline-flex min-h-9 items-center justify-center rounded-xl border border-border-subtle bg-canvas px-3 text-xs font-semibold text-ink transition-colors hover:bg-slate-100"
                            >
                                Koreksi Stok
                            </button>
                            <button
                                type="button"
                                data-ing-open-edit
                                class="inline-flex min-h-9 items-center justify-center rounded-xl border border-border-subtle bg-canvas px-3 text-xs font-semibold text-ink transition-colors hover:bg-slate-100"
                            >
                                Edit Profil
                            </button>
                        </div>

                        {{-- 3-Month Price Chart --}}
                        <div>
                            <h3 class="mb-2.5 text-xs font-bold text-ink">Grafik Perubahan Harga Terakhir</h3>
                            <figure class="rounded-xl border border-border-subtle bg-canvas p-3">
                                <div class="relative h-[150px] w-full">
                                    <canvas
                                        data-ing-price-chart
                                        role="img"
                                        aria-label="Grafik perubahan harga bahan baku"
                                    ></canvas>
                                </div>
                                <figcaption data-ing-chart-caption class="sr-only"></figcaption>
                            </figure>
                        </div>

                        {{-- Recent Price History List --}}
                        <div>
                            <h3 class="mb-2 text-xs font-bold text-ink">Catatan Harga Terakhir</h3>
                            <ul
                                data-ing-detail-history
                                class="divide-y divide-slate-100 rounded-xl border border-border-subtle bg-surface px-3.5 py-2"
                            ></ul>
                        </div>

                        {{-- AI Impact Callout Card --}}
                        <div class="rounded-2xl border border-indigo-200/80 bg-ai-soft/80 p-4">
                            <div class="flex items-start gap-2">
                                <x-icon name="sparkles" class="mt-0.5 h-4 w-4 shrink-0 text-ai" />
                                <div>
                                    <p data-ing-impact-title class="text-xs font-extrabold text-ai-ink">Dampak ke Menu Anda</p>
                                    <p data-ing-impact-desc class="mt-1 text-xs leading-relaxed text-ink-muted"></p>
                                </div>
                            </div>

                            <a
                                href="{{ route('ai.ingredients') }}"
                                class="mt-3.5 inline-flex min-h-10 w-full items-center justify-center gap-1.5 rounded-xl bg-ai px-4 text-xs font-bold text-white transition-colors hover:bg-ai-hover active:scale-[0.98]"
                            >
                                <span>Lihat Alternatif Bahan</span>
                                <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                            </a>
                        </div>
                    </x-card>
                </aside>
            </div>
        @endif

        <script id="ing-payloads-data" type="application/json">@json($payloads)</script>
    </div>

    {{-- Modal 1: Tambah Bahan Baku Baru --}}
    <dialog
        id="ing-create-dialog"
        aria-labelledby="ing-create-title"
        data-open-on-load="{{ old('_modal') === 'create' && $errors->any() ? 'true' : 'false' }}"
        class="m-auto w-[calc(100%-2rem)] max-w-lg rounded-2xl border border-border-subtle bg-surface p-0 text-ink shadow-2xl"
    >
        <div class="flex items-center justify-between border-b border-border-subtle px-6 py-4">
            <h2 id="ing-create-title" class="text-base font-extrabold text-ink">Tambah Bahan Baku Baru</h2>
            <button type="button" data-dialog-close aria-label="Tutup modal" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-ink-muted hover:bg-slate-100">
                <x-icon name="x" class="h-5 w-5" />
            </button>
        </div>

        <form method="POST" action="{{ route('ingredients.store') }}" class="serbai-scroll max-h-[78vh] space-y-4 overflow-y-auto px-6 py-5">
            @csrf
            <input type="hidden" name="_modal" value="create">

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="ing-new-name" class="mb-1 block text-xs font-bold text-ink">Nama Bahan Baku</label>
                    <input id="ing-new-name" type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: Bawang Putih" class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-sm text-ink">
                </div>
                <div>
                    <label for="ing-new-brand" class="mb-1 block text-xs font-bold text-ink">Merek / Varian (Opsional)</label>
                    <input id="ing-new-brand" type="text" name="brand" value="{{ old('brand') }}" placeholder="Contoh: Kating Kupas" class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-sm text-ink">
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="ing-new-unit" class="mb-1 block text-xs font-bold text-ink">Satuan Dasar Resep</label>
                    <select id="ing-new-unit" name="unit" data-create-base-unit required class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-sm text-ink">
                        <option value="gram" @selected(old('unit', 'gram') === 'gram')>Gram (Berat)</option>
                        <option value="ml" @selected(old('unit') === 'ml')>Mililiter (Cair)</option>
                        <option value="pcs" @selected(old('unit') === 'pcs')>Pcs (Satuan/Buah)</option>
                    </select>
                </div>
                <div>
                    <label for="ing-new-input-unit" class="mb-1 block text-xs font-bold text-ink">Satuan Input Beli</label>
                    <select id="ing-new-input-unit" name="input_unit" data-create-input-unit class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-sm text-ink"></select>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <label for="ing-new-stock" class="mb-1 block text-xs font-bold text-ink">Stok Awal</label>
                    <input id="ing-new-stock" type="number" step="0.1" min="0" name="stock" value="{{ old('stock', 5) }}" required class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-sm font-semibold text-ink tabular-nums">
                </div>
                <div>
                    <label for="ing-new-min" class="mb-1 block text-xs font-bold text-ink">Stok Minimum</label>
                    <input id="ing-new-min" type="number" step="0.1" min="0" name="minimum_stock" value="{{ old('minimum_stock', 2) }}" required class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-sm font-semibold text-ink tabular-nums">
                </div>
                <div>
                    <label for="ing-new-price" class="mb-1 block text-xs font-bold text-ink">Harga / Sat. Beli (Rp)</label>
                    <input id="ing-new-price" type="number" step="100" min="1" name="current_price" value="{{ old('current_price') }}" required placeholder="38000" class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-sm font-semibold text-ink tabular-nums">
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="ing-new-waste" class="mb-1 block text-xs font-bold text-ink">Estimasi Susut / Waste (%)</label>
                    <input id="ing-new-waste" type="number" step="0.5" min="0" max="80" name="waste_rate_percent" value="{{ old('waste_rate_percent', 5) }}" class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-sm text-ink tabular-nums">
                </div>
                <div>
                    <label for="ing-new-quality" class="mb-1 block text-xs font-bold text-ink">Skor Kualitas (1–10)</label>
                    <input id="ing-new-quality" type="number" step="0.5" min="1" max="10" name="quality_score" value="{{ old('quality_score', 8) }}" class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-sm text-ink tabular-nums">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3 border-t border-border-subtle pt-4">
                <button type="button" data-dialog-close class="inline-flex min-h-10 items-center justify-center rounded-xl border border-border-subtle bg-surface px-4 text-xs font-bold text-ink hover:bg-slate-50">
                    Batal
                </button>
                <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-xl bg-brand px-4 text-xs font-bold text-white hover:bg-brand-hover">
                    Simpan Bahan Baku
                </button>
            </div>
        </form>
    </dialog>

    {{-- Modal 2: Update Stok & Harga (Smart Unit Conversion) --}}
    <dialog
        id="ing-stock-price-dialog"
        aria-labelledby="ing-sp-title"
        class="m-auto w-[calc(100%-2rem)] max-w-md rounded-2xl border border-border-subtle bg-surface p-0 text-ink shadow-2xl"
    >
        <div class="flex items-center justify-between border-b border-border-subtle px-6 py-4">
            <div>
                <h2 id="ing-sp-title" class="text-base font-extrabold text-ink">Update Stok &amp; Harga</h2>
                <p data-sp-name class="text-xs font-medium text-ink-muted">—</p>
            </div>
            <button type="button" data-dialog-close aria-label="Tutup modal" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-ink-muted hover:bg-slate-100">
                <x-icon name="x" class="h-5 w-5" />
            </button>
        </div>

        <form method="POST" action="#" data-sp-form class="space-y-4 px-6 py-5">
            @csrf

            <div>
                <label for="sp-unit" class="mb-1 block text-xs font-bold text-ink">Satuan Input (Konversi Otomatis)</label>
                <select id="sp-unit" name="input_unit" data-sp-unit class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-sm text-ink"></select>
            </div>

            <div>
                <label for="sp-delta" class="mb-1 block text-xs font-bold text-ink">Tambah Stok (Opsional)</label>
                <input id="sp-delta" type="number" step="0.1" name="stock_delta" data-sp-delta placeholder="Contoh: 5 (kosongkan jika hanya ubah harga)" class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-sm font-semibold text-ink tabular-nums">
            </div>

            <div>
                <label for="sp-price" class="mb-1 block text-xs font-bold text-ink">Harga Terbaru per Satuan Input (Rp, Opsional)</label>
                <input id="sp-price" type="number" step="100" min="1" name="new_price" data-sp-price placeholder="65000" class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-sm font-semibold text-ink tabular-nums">
                <p class="mt-1 text-[11px] text-ink-muted">Jika harga berubah, riwayat harga akan otomatis tercatat untuk analisis AI.</p>
            </div>

            <div class="grid grid-cols-2 gap-3 border-t border-border-subtle pt-4">
                <button type="button" data-dialog-close class="inline-flex min-h-10 items-center justify-center rounded-xl border border-border-subtle bg-surface px-4 text-xs font-bold text-ink hover:bg-slate-50">
                    Batal
                </button>
                <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-xl bg-brand px-4 text-xs font-bold text-white hover:bg-brand-hover">
                    Simpan Pembaruan
                </button>
            </div>
        </form>
    </dialog>

    {{-- Modal 3: Koreksi Stok Fisik (Stock Opname) --}}
    <dialog
        id="ing-adjust-dialog"
        aria-labelledby="ing-adj-title"
        class="m-auto w-[calc(100%-2rem)] max-w-md rounded-2xl border border-border-subtle bg-surface p-0 text-ink shadow-2xl"
    >
        <div class="flex items-center justify-between border-b border-border-subtle px-6 py-4">
            <div>
                <h2 id="ing-adj-title" class="text-base font-extrabold text-ink">Koreksi Stok Fisik (Stock Opname)</h2>
                <p data-adj-name class="text-xs font-medium text-ink-muted">—</p>
            </div>
            <button type="button" data-dialog-close aria-label="Tutup modal" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-ink-muted hover:bg-slate-100">
                <x-icon name="x" class="h-5 w-5" />
            </button>
        </div>

        <form method="POST" action="#" data-adj-form class="space-y-4 px-6 py-5">
            @csrf

            <p class="rounded-xl bg-canvas px-3.5 py-2.5 text-xs text-ink-muted">
                Stok tercatat di sistem saat ini: <strong data-adj-current class="text-ink tabular-nums">—</strong>
            </p>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="adj-actual" class="mb-1 block text-xs font-bold text-ink">Stok Fisik Aktual</label>
                    <input id="adj-actual" type="number" step="0.1" min="0" name="actual_stock" data-adj-actual required class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-sm font-bold text-ink tabular-nums">
                </div>
                <div>
                    <label for="adj-unit" class="mb-1 block text-xs font-bold text-ink">Satuan</label>
                    <select id="adj-unit" name="input_unit" data-adj-unit class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-sm text-ink"></select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3 border-t border-border-subtle pt-4">
                <button type="button" data-dialog-close class="inline-flex min-h-10 items-center justify-center rounded-xl border border-border-subtle bg-surface px-4 text-xs font-bold text-ink hover:bg-slate-50">
                    Batal
                </button>
                <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-xl bg-brand px-4 text-xs font-bold text-white hover:bg-brand-hover">
                    Terapkan Koreksi
                </button>
            </div>
        </form>
    </dialog>

    {{-- Modal 4: Edit Profil Bahan --}}
    <dialog
        id="ing-edit-dialog"
        aria-labelledby="ing-edit-title"
        class="m-auto w-[calc(100%-2rem)] max-w-md rounded-2xl border border-border-subtle bg-surface p-0 text-ink shadow-2xl"
    >
        <div class="flex items-center justify-between border-b border-border-subtle px-6 py-4">
            <h2 id="ing-edit-title" class="text-base font-extrabold text-ink">Edit Profil Bahan Baku</h2>
            <button type="button" data-dialog-close aria-label="Tutup modal" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-ink-muted hover:bg-slate-100">
                <x-icon name="x" class="h-5 w-5" />
            </button>
        </div>

        <div class="px-6 py-5 space-y-4">
            <form method="POST" action="#" data-edit-form class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="edit-name" class="mb-1 block text-xs font-bold text-ink">Nama Bahan</label>
                    <input id="edit-name" type="text" name="name" data-edit-name required class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-sm text-ink">
                </div>

                <div>
                    <label for="edit-brand" class="mb-1 block text-xs font-bold text-ink">Merek / Varian</label>
                    <input id="edit-brand" type="text" name="brand" data-edit-brand class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-sm text-ink">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="edit-min" class="mb-1 block text-xs font-bold text-ink">Stok Minimum</label>
                        <input id="edit-min" type="number" step="0.1" min="0" name="minimum_stock" data-edit-min required class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-sm font-semibold text-ink tabular-nums">
                    </div>
                    <div>
                        <label for="edit-min-unit" class="mb-1 block text-xs font-bold text-ink">Satuan Min.</label>
                        <select id="edit-min-unit" name="minimum_unit" data-edit-min-unit class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-sm text-ink"></select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="edit-waste" class="mb-1 block text-xs font-bold text-ink">Susut / Waste (%)</label>
                        <input id="edit-waste" type="number" step="0.5" min="0" max="80" name="waste_rate_percent" data-edit-waste class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-sm text-ink tabular-nums">
                    </div>
                    <div>
                        <label for="edit-quality" class="mb-1 block text-xs font-bold text-ink">Skor Kualitas (1–10)</label>
                        <input id="edit-quality" type="number" step="0.5" min="1" max="10" name="quality_score" data-edit-quality class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-sm text-ink tabular-nums">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3 pt-2">
                    <button type="button" data-dialog-close class="inline-flex min-h-10 items-center justify-center rounded-xl border border-border-subtle bg-surface px-4 text-xs font-bold text-ink hover:bg-slate-50">
                        Batal
                    </button>
                    <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-xl bg-brand px-4 text-xs font-bold text-white hover:bg-brand-hover">
                        Simpan Profil
                    </button>
                </div>
            </form>

            <form method="POST" action="#" data-delete-form class="border-t border-border-subtle pt-3">
                @csrf
                @method('DELETE')
                <button type="submit" class="inline-flex min-h-9 w-full items-center justify-center gap-1.5 rounded-xl text-xs font-bold text-danger transition-colors hover:bg-danger-soft">
                    <x-icon name="trash" class="h-3.5 w-3.5" />
                    <span>Hapus Bahan Baku Ini</span>
                </button>
            </form>
        </div>
    </dialog>
</x-layouts.app>
