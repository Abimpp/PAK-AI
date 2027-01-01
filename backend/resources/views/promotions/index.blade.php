@php
    use App\Support\Format;
@endphp

<x-layouts.app title="Promo & Bundling Produk" page-title="Promo & Bundling Produk" :show-search="false">
    <x-slot:headerAction>
        <button
            type="button"
            data-promo-open-create
            class="inline-flex h-10 items-center gap-1.5 rounded-xl bg-brand px-3.5 text-sm font-semibold text-white transition-all duration-150 hover:bg-brand-hover active:scale-[0.98] sm:px-4"
        >
            <x-icon name="plus" class="h-4 w-4" />
            <span>Buat Promo Baru</span>
        </button>
    </x-slot:headerAction>

    <div data-promotions-root data-create-url="{{ route('promotions.store') }}">
        <h1 id="main-content" tabindex="-1" class="sr-only">
            Promo &amp; Bundling Produk — {{ $restaurant->name }}
        </h1>

        @if ($errors->any())
            <div role="alert" class="mb-5 rounded-xl border border-red-200 bg-danger-soft px-4 py-3 text-xs font-semibold text-danger-ink">
                <ul class="list-disc space-y-1 pl-4">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Top Summary & AI Shortcut Strip --}}
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <x-status-badge variant="success" class="px-3 py-1.5 tabular-nums">
                    <span class="h-2 w-2 rounded-full bg-success" aria-hidden="true"></span>
                    <span>Promo Aktif: {{ $counts['active'] }}</span>
                </x-status-badge>
                <x-status-badge variant="warning" class="px-3 py-1.5 tabular-nums">
                    <span>Terjadwal: {{ $counts['scheduled'] }}</span>
                </x-status-badge>
                <x-status-badge variant="neutral" class="px-3 py-1.5 tabular-nums">
                    <span>Berakhir: {{ $counts['ended'] }}</span>
                </x-status-badge>
            </div>

            <a
                href="{{ route('ai.bundling') }}"
                class="inline-flex min-h-9 items-center gap-1.5 rounded-full border border-indigo-200 bg-ai-soft px-3.5 py-1.5 text-xs font-bold text-ai-ink transition-colors hover:bg-indigo-100"
            >
                <x-icon name="sparkles" class="h-3.5 w-3.5 text-ai" />
                <span class="tabular-nums">{{ $pendingAiCount }} / {{ $maxSlots }} Usulan Promo AI Menunggu Persetujuan</span>
                <x-icon name="arrow-right" class="h-3.5 w-3.5" />
            </a>
        </div>

        {{-- Filter Bar: Status Tabs & Source Pills --}}
        <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <nav aria-label="Filter status promo" class="flex flex-wrap items-center gap-1 border-b border-border-subtle sm:border-b-0">
                @foreach ([
                    'all' => 'Semua',
                    'active' => 'Aktif',
                    'scheduled' => 'Terjadwal',
                    'ended' => 'Berakhir',
                ] as $sKey => $sLabel)
                    <a
                        href="{{ route('promotions.index', array_filter(['status' => $sKey === 'all' ? null : $sKey, 'source' => $sourceFilter === 'all' ? null : $sourceFilter])) }}"
                        aria-current="{{ $statusFilter === $sKey ? 'page' : 'false' }}"
                        class="inline-flex min-h-9 items-center rounded-lg px-3.5 text-xs font-bold transition-colors {{ $statusFilter === $sKey
                            ? 'bg-brand-soft text-brand-ink'
                            : 'text-ink-muted hover:text-ink' }}"
                    >
                        {{ $sLabel }}
                    </a>
                @endforeach
            </nav>

            <div class="inline-flex flex-wrap items-center gap-1 rounded-xl border border-border-subtle bg-surface p-1" role="group" aria-label="Filter sumber promo">
                @foreach ([
                    'all' => ['label' => 'Semua Sumber', 'icon' => null],
                    'ai' => ['label' => 'Disetujui dari AI', 'icon' => 'sparkles'],
                    'manual' => ['label' => 'Dibuat Manual', 'icon' => null],
                ] as $srcKey => $srcMeta)
                    <a
                        href="{{ route('promotions.index', array_filter(['status' => $statusFilter === 'all' ? null : $statusFilter, 'source' => $srcKey === 'all' ? null : $srcKey])) }}"
                        aria-current="{{ $sourceFilter === $srcKey ? 'true' : 'false' }}"
                        class="inline-flex min-h-8 items-center gap-1 rounded-lg px-3 text-xs font-semibold transition-colors {{ $sourceFilter === $srcKey
                            ? ($srcKey === 'ai' ? 'bg-ai-soft text-ai-ink font-bold' : 'bg-brand text-white')
                            : 'text-ink-muted hover:text-ink' }}"
                    >
                        @if ($srcMeta['icon'])
                            <x-icon :name="$srcMeta['icon']" class="h-3.5 w-3.5" />
                        @endif
                        <span>{{ $srcMeta['label'] }}</span>
                    </a>
                @endforeach
            </div>
        </div>

        {{-- 2-Column Promo Cards Grid --}}
        @if (count($promotions) === 0)
            <x-card padding="p-8">
                <x-empty-state
                    icon="tag"
                    title="Belum ada promo pada filter ini"
                    description="Buat paket bundling manual untuk menaikkan rata-rata nilai transaksi, atau setujui usulan promo dari Asisten AI."
                />
            </x-card>
        @else
            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                @foreach ($promotions as $promo)
                    @php
                        $stateVariant = match ($promo['state_key']) {
                            'active' => 'success',
                            'scheduled' => 'warning',
                            default => 'neutral',
                        };
                    @endphp
                    <article class="serbai-card flex flex-col justify-between gap-4 rounded-2xl border border-border-subtle bg-surface p-5 transition-colors hover:border-slate-300">
                        <div class="space-y-3.5">
                            {{-- Top Badges & Toggle Switch --}}
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <x-status-badge :variant="$stateVariant">
                                        {{ $promo['state_label'] }}
                                    </x-status-badge>

                                    @if ($promo['is_ai'])
                                        <x-status-badge variant="ai">
                                            <x-icon name="sparkles" class="h-3 w-3" />
                                            <span>Disetujui dari AI</span>
                                        </x-status-badge>
                                    @else
                                        <x-status-badge variant="neutral">
                                            Dibuat Manual
                                        </x-status-badge>
                                    @endif
                                </div>

                                <form method="POST" action="{{ $promo['toggle_url'] }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="{{ $statusFilter }}">
                                    <input type="hidden" name="source" value="{{ $sourceFilter }}">
                                    <button
                                        type="submit"
                                        role="switch"
                                        aria-checked="{{ $promo['is_enabled'] ? 'true' : 'false' }}"
                                        aria-label="{{ $promo['is_enabled'] ? 'Akhiri' : 'Aktifkan' }} promo {{ $promo['name'] }}"
                                        class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition-colors {{ $promo['is_enabled'] ? 'bg-brand' : 'bg-slate-300' }}"
                                    >
                                        <span class="inline-block h-4 w-4 transform rounded-full bg-white shadow-xs transition-transform {{ $promo['is_enabled'] ? 'translate-x-6' : 'translate-x-1' }}"></span>
                                    </button>
                                </form>
                            </div>

                            {{-- Title & Description --}}
                            <div>
                                <h2 class="text-base font-extrabold leading-snug text-ink">
                                    {{ $promo['name'] }}
                                </h2>
                                @if ($promo['description'])
                                    <p class="mt-1 text-xs leading-relaxed text-ink-muted">
                                        {{ $promo['description'] }}
                                    </p>
                                @endif
                            </div>

                            {{-- Included Products Box --}}
                            <div class="rounded-xl border border-border-subtle bg-canvas p-3.5">
                                <ul class="space-y-1 text-xs font-medium text-ink">
                                    @foreach ($promo['items'] as $item)
                                        <li class="flex items-center justify-between gap-2">
                                            <span>{{ $item['quantity'] }}× {{ $item['name'] }}</span>
                                            @if ($item['item_role'] === 'target')
                                                <span class="rounded-full bg-brand-soft px-2 py-0.5 text-[10px] font-bold text-brand-ink">Target</span>
                                            @elseif ($item['item_role'] === 'decoy')
                                                <span class="rounded-full bg-warning-soft px-2 py-0.5 text-[10px] font-bold text-warning-ink">Decoy</span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>

                                <div class="mt-3 flex flex-wrap items-baseline justify-between gap-2 border-t border-border-subtle pt-2.5 tabular-nums">
                                    <div class="flex items-center gap-2">
                                        @if ($promo['normal_price'] > $promo['promo_price'])
                                            <span class="text-xs font-medium text-ink-muted line-through">
                                                Normal {{ Format::rupiah($promo['normal_price']) }}
                                            </span>
                                            <span class="rounded-full bg-warning-soft px-2 py-0.5 text-[11px] font-bold text-warning-ink">
                                                Hemat {{ Format::rupiah($promo['savings']) }}
                                            </span>
                                        @else
                                            <span class="text-xs font-medium text-ink-muted">Harga Promo</span>
                                        @endif
                                    </div>

                                    <p class="text-base font-extrabold text-brand-ink">
                                        {{ Format::rupiah($promo['promo_price']) }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        {{-- Card Footer --}}
                        <div class="flex items-center justify-between gap-3 pt-1">
                            <p class="text-xs font-medium text-ink-muted tabular-nums">
                                Berlaku: {{ $promo['date_range'] }}
                            </p>

                            <button
                                type="button"
                                data-promo-open-edit="{{ $promo['id'] }}"
                                class="inline-flex min-h-8 items-center rounded-lg border border-border-subtle bg-surface px-3 text-xs font-bold text-ink transition-colors hover:border-slate-300 hover:bg-slate-50"
                            >
                                Edit
                            </button>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif

        <script id="promo-payloads-data" type="application/json">@json($promoPayloads)</script>
        <script id="promo-products-data" type="application/json">@json($products)</script>
    </div>

    {{-- Drawer Backdrop --}}
    <div
        id="promo-drawer-backdrop"
        class="fixed inset-0 z-40 hidden bg-slate-900/35 backdrop-blur-[1px]"
        aria-hidden="true"
    ></div>

    {{-- Right Slide-Over Drawer: Buat / Edit Promo Bundling --}}
    <aside
        id="promo-form-drawer"
        role="dialog"
        aria-modal="true"
        aria-labelledby="promo-drawer-title"
        aria-hidden="true"
        data-open-on-load="{{ $errors->any() ? 'true' : 'false' }}"
        class="fixed inset-y-0 right-0 z-50 flex w-full max-w-[440px] translate-x-full flex-col border-l border-border-subtle bg-surface shadow-2xl transition-transform duration-200 ease-out"
    >
        <div class="flex shrink-0 items-center justify-between gap-3 border-b border-border-subtle px-6 py-4">
            <div class="flex items-center gap-2">
                <x-icon name="tag" class="h-5 w-5 text-brand" />
                <h2 id="promo-drawer-title" data-promo-drawer-title class="text-base font-extrabold text-ink">
                    Buat Promo Bundling Baru
                </h2>
            </div>

            <button
                type="button"
                data-promo-close
                aria-label="Tutup panel form promo"
                class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-ink-muted hover:bg-slate-100 hover:text-ink"
            >
                <x-icon name="x" class="h-5 w-5" />
            </button>
        </div>

        <div class="serbai-scroll flex-1 overflow-y-auto px-6 py-5">
            <form method="POST" action="{{ route('promotions.store') }}" data-promo-form class="space-y-4">
                @csrf
                <input type="hidden" name="_method" value="POST" data-promo-method>

                <div>
                    <label for="pf-name" class="mb-1 block text-xs font-bold text-ink">Nama Promo</label>
                    <input id="pf-name" type="text" name="name" data-pf-name required placeholder="Contoh: Paket Hemat Sore — Geprek & Es Jeruk" class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-sm text-ink">
                </div>

                <div>
                    <label for="pf-type" class="mb-1 block text-xs font-bold text-ink">Tipe Promo</label>
                    <select id="pf-type" name="type" data-pf-type required class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-sm text-ink">
                        @foreach ($types as $type)
                            <option value="{{ $type->value }}">{{ $type->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="pf-desc" class="mb-1 block text-xs font-bold text-ink">Deskripsi Singkat</label>
                    <textarea id="pf-desc" name="description" rows="2" maxlength="500" data-pf-desc placeholder="Contoh: Paket bundling sore untuk menaikkan penjualan Es Jeruk Segar." class="w-full rounded-xl border border-border-input bg-surface px-3 py-2 text-sm text-ink"></textarea>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="pf-start" class="mb-1 block text-xs font-bold text-ink">Tanggal Mulai</label>
                        <input id="pf-start" type="date" name="start_date" data-pf-start class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-xs font-semibold text-ink tabular-nums">
                    </div>
                    <div>
                        <label for="pf-end" class="mb-1 block text-xs font-bold text-ink">Tanggal Berakhir</label>
                        <input id="pf-end" type="date" name="end_date" data-pf-end class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-xs font-semibold text-ink tabular-nums">
                    </div>
                </div>

                {{-- Product Bundling Rows --}}
                <div>
                    <div class="mb-2 flex items-center justify-between gap-2">
                        <span class="text-xs font-bold text-ink">Produk Bundling</span>
                        <button
                            type="button"
                            data-pf-add-row
                            class="text-xs font-bold text-brand hover:text-brand-hover"
                        >
                            + Tambah Produk Bundling
                        </button>
                    </div>

                    @if (count($products) === 0)
                        <p class="rounded-xl border border-dashed border-slate-300 bg-canvas p-3 text-xs text-ink-muted">
                            Tambahkan minimal 1 produk aktif di halaman Produk terlebih dahulu.
                        </p>
                    @else
                        <div data-pf-rows class="space-y-2"></div>
                    @endif
                </div>

                {{-- Promo Price + Quick Discount Helpers --}}
                <div>
                    <label for="pf-price" class="mb-1 block text-xs font-bold text-ink">Harga Bundling / Promo (Rp)</label>
                    <input id="pf-price" type="number" step="500" min="100" name="promo_price" data-pf-price required placeholder="22000" class="h-11 w-full rounded-xl border border-border-input bg-surface px-3.5 text-base font-extrabold text-ink tabular-nums">
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        <button type="button" data-pf-quick="pct10" class="rounded-lg border border-border-subtle bg-canvas px-2.5 py-1 text-[11px] font-bold text-ink hover:bg-slate-100">Diskon 10%</button>
                        <button type="button" data-pf-quick="pct15" class="rounded-lg border border-border-subtle bg-canvas px-2.5 py-1 text-[11px] font-bold text-ink hover:bg-slate-100">Diskon 15%</button>
                        <button type="button" data-pf-quick="flat3000" class="rounded-lg border border-border-subtle bg-canvas px-2.5 py-1 text-[11px] font-bold text-ink hover:bg-slate-100">Potong Rp 3.000</button>
                    </div>
                </div>

                {{-- Live Price Preview Box --}}
                <div class="rounded-2xl border border-teal-200 bg-brand-soft/65 p-4">
                    <p class="text-[11px] font-bold text-brand-ink">Pratinjau Harga Bundling</p>
                    <p class="mt-1 text-xs font-medium text-ink-muted tabular-nums">
                        Harga Normal: <span data-pf-normal-preview class="font-bold text-ink">Rp 0</span>
                    </p>
                    <p class="mt-0.5 text-base font-extrabold text-brand-ink tabular-nums">
                        Harga Bundling: <span data-pf-promo-preview>Rp 0</span>
                    </p>
                    <p data-pf-savings-preview class="mt-1 text-xs font-medium text-ink-muted"></p>
                </div>

                <div class="grid grid-cols-2 gap-3 pt-2">
                    <button
                        type="button"
                        data-promo-close
                        class="inline-flex min-h-11 items-center justify-center rounded-xl border border-border-subtle bg-surface px-4 text-xs font-bold text-ink hover:bg-slate-50"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        class="inline-flex min-h-11 items-center justify-center rounded-xl bg-brand px-4 text-xs font-bold text-white transition-colors hover:bg-brand-hover active:scale-[0.98]"
                    >
                        <span data-promo-submit-label>Simpan &amp; Aktifkan Promo</span>
                    </button>
                </div>
            </form>

            <form method="POST" action="#" data-promo-delete-form class="mt-4 hidden border-t border-border-subtle pt-3">
                @csrf
                @method('DELETE')
                <button type="submit" class="inline-flex min-h-9 w-full items-center justify-center gap-1.5 rounded-xl text-xs font-bold text-danger hover:bg-danger-soft">
                    <x-icon name="trash" class="h-3.5 w-3.5" />
                    <span>Hapus Promo Ini</span>
                </button>
            </form>
        </div>
    </aside>
</x-layouts.app>
