@php
    use App\Support\Format;

    $categoryVisual = static function (string $categoryName): array {
        $lower = mb_strtolower($categoryName);
        if (str_contains($lower, 'minum') || str_contains($lower, 'teh') || str_contains($lower, 'kopi') || str_contains($lower, 'jus')) {
            return ['bg' => 'from-teal-50 to-emerald-100/80', 'iconBg' => 'bg-white/90 text-brand', 'icon' => 'cup'];
        }
        if (str_contains($lower, 'lauk') || str_contains($lower, 'camilan') || str_contains($lower, 'tambahan')) {
            return ['bg' => 'from-amber-50 to-orange-100/70', 'iconBg' => 'bg-white/90 text-culinary', 'icon' => 'utensils'];
        }

        return ['bg' => 'from-orange-50 to-amber-100/80', 'iconBg' => 'bg-white/90 text-culinary', 'icon' => 'utensils'];
    };
@endphp

<x-layouts.pos title="Kasir (POS)">
    <div
        data-pos-root
        data-checkout-url="{{ route('pos.checkout') }}"
        data-sale-url-template="{{ url('/pos/sales/__SALE__') }}"
        data-qris-mode="{{ $qrisConfig['qris_mode'] }}"
        class="grid min-h-screen grid-cols-1 lg:h-full lg:min-h-0 lg:grid-cols-12"
    >
        {{-- Live status announcer for cart updates --}}
        <p class="sr-only" aria-live="polite" data-pos-live></p>

        {{-- LEFT PANEL (67% / 8 cols): Menu Catalog --}}
        <div class="flex min-h-0 flex-col bg-canvas lg:col-span-8 lg:h-full">
            {{-- POS Top Bar --}}
            <header class="shrink-0 border-b border-border-subtle bg-surface px-4 py-3.5 sm:px-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex min-w-0 items-center gap-3">
                        <button
                            type="button"
                            data-sidebar-open
                            aria-label="Buka menu navigasi"
                            aria-expanded="false"
                            class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-border-subtle bg-surface text-ink hover:bg-slate-50 md:hidden"
                        >
                            <x-icon name="menu" class="h-5 w-5" />
                        </button>

                        <h1 id="main-content" tabindex="-1" class="truncate text-base font-extrabold tracking-tight text-ink sm:text-lg">
                            Kasir — {{ $restaurant->name }}
                        </h1>
                    </div>

                    <div class="order-3 w-full sm:order-2 sm:max-w-sm sm:flex-1">
                        <label for="pos-catalog-search" class="sr-only">Cari nama menu atau paket promo</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-ink-muted">
                                <x-icon name="search" class="h-4 w-4" />
                            </span>
                            <input
                                id="pos-catalog-search"
                                type="search"
                                data-pos-search
                                placeholder="Cari nama menu atau paket promo..."
                                autocomplete="off"
                                class="h-10 w-full rounded-xl border border-border-input/80 bg-canvas pr-3 pl-9 text-sm text-ink placeholder:text-ink-muted/85 focus:border-brand focus:bg-surface"
                            >
                        </div>
                    </div>

                    <span class="order-2 inline-flex items-center rounded-xl border border-border-subtle bg-canvas px-3 py-2 text-xs font-semibold text-ink-muted tabular-nums sm:order-3">
                        {{ $currentDateTime }}
                    </span>
                </div>

                {{-- Category & Promo Filter Pill Bar --}}
                <div class="serbai-scroll mt-3.5 flex items-center gap-2 overflow-x-auto pb-0.5" role="group" aria-label="Filter kategori menu">
                    <button
                        type="button"
                        data-pos-filter="all"
                        aria-pressed="true"
                        class="inline-flex min-h-9 shrink-0 items-center gap-1.5 rounded-full border border-brand bg-brand px-4 text-xs font-semibold text-white transition-colors"
                    >
                        Semua
                    </button>

                    @foreach ($categories as $category)
                        <button
                            type="button"
                            data-pos-filter="{{ $category->id }}"
                            aria-pressed="false"
                            class="inline-flex min-h-9 shrink-0 items-center gap-1.5 rounded-full border border-border-subtle bg-surface px-4 text-xs font-semibold text-ink-muted transition-colors hover:border-slate-300 hover:text-ink"
                        >
                            {{ $category->name }}
                        </button>
                    @endforeach

                    @if (count($promotions) > 0)
                        <button
                            type="button"
                            data-pos-filter="promo"
                            aria-pressed="false"
                            class="inline-flex min-h-9 shrink-0 items-center gap-1.5 rounded-full border border-amber-400/90 bg-culinary-soft px-4 text-xs font-semibold text-culinary transition-colors hover:bg-amber-100"
                        >
                            <x-icon name="flame" class="h-3.5 w-3.5" />
                            <span>Promo Bundling ({{ count($promotions) }})</span>
                        </button>
                    @endif
                </div>
            </header>

            {{-- Scrollable 3-Column Product & Promo Card Grid --}}
            <div class="serbai-scroll flex-1 overflow-y-auto p-4 sm:p-6">
                @if (count($products) === 0 && count($promotions) === 0)
                    <x-empty-state
                        icon="products"
                        title="Belum ada menu aktif di katalog"
                        description="Tambahkan produk menu terlebih dahulu agar bisa langsung dipesan melalui Kasir (POS)."
                        action-label="Kelola Produk & Menu"
                        :action-href="route('products.index')"
                    />
                @else
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 min-[1360px]:grid-cols-3">
                        {{-- Active Bundling Promo Cards --}}
                        @foreach ($promotions as $promo)
                            <button
                                type="button"
                                data-pos-card
                                data-key="promo:{{ $promo['id'] }}"
                                data-kind="promo"
                                data-id="{{ $promo['id'] }}"
                                data-category-id="promo"
                                data-name="{{ $promo['name'] }}"
                                data-price="{{ $promo['promo_price'] }}"
                                data-normal-price="{{ $promo['normal_price'] }}"
                                data-search="{{ $promo['name'] }} {{ $promo['composition'] }} promo bundling"
                                aria-pressed="false"
                                class="group relative flex flex-col overflow-hidden rounded-2xl border border-amber-300/90 bg-surface text-left transition-all duration-150 hover:border-amber-500 active:scale-[0.98]"
                            >
                                <div class="relative aspect-[16/10] w-full overflow-hidden bg-gradient-to-br from-amber-50 via-orange-50 to-amber-100/90">
                                    @if (! empty($promo['image_url']))
                                        <img
                                            src="{{ $promo['image_url'] }}"
                                            alt="{{ $promo['name'] }}"
                                            loading="lazy"
                                            class="h-full w-full object-cover transition-transform duration-200 group-hover:scale-[1.03]"
                                        >
                                    @else
                                        <div class="flex h-full w-full flex-col items-center justify-center gap-2 px-4 text-center">
                                            <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-white/95 text-culinary shadow-xs">
                                                <x-icon name="tag" class="h-6 w-6" />
                                            </span>
                                            <span class="line-clamp-1 text-[11px] font-semibold text-culinary">
                                                {{ $promo['composition'] }}
                                            </span>
                                        </div>
                                    @endif

                                    <span class="absolute top-2.5 left-2.5 inline-flex items-center gap-1 rounded-full bg-amber-400 px-2.5 py-1 text-[11px] font-bold text-slate-950 shadow-xs">
                                        @if ($promo['source'] === 'ai')
                                            <x-icon name="sparkles" class="h-3 w-3" />
                                        @endif
                                        <span>{{ $promo['source_label'] }}</span>
                                    </span>

                                    <span
                                        data-card-qty-badge
                                        class="absolute top-2.5 right-2.5 hidden h-7 min-w-7 items-center justify-center rounded-full bg-brand px-2 text-xs font-extrabold text-white shadow-sm tabular-nums"
                                        aria-hidden="true"
                                    >0</span>
                                </div>

                                <div class="flex flex-1 flex-col justify-between p-3.5">
                                    <div>
                                        <p class="text-[11px] font-bold text-culinary">Promo Bundling</p>
                                        <p class="mt-0.5 line-clamp-2 text-sm font-bold leading-snug text-ink">
                                            {{ $promo['name'] }}
                                        </p>
                                        <p class="mt-1 line-clamp-1 text-[11px] text-ink-muted">
                                            {{ $promo['composition'] }}
                                        </p>
                                    </div>

                                    <div class="mt-3 flex items-baseline gap-2 tabular-nums">
                                        @if ($promo['normal_price'] > $promo['promo_price'])
                                            <span class="text-xs font-medium text-ink-muted line-through">
                                                {{ Format::rupiah($promo['normal_price']) }}
                                            </span>
                                        @endif
                                        <span class="text-base font-extrabold text-brand">
                                            {{ Format::rupiah($promo['promo_price']) }}
                                        </span>
                                    </div>
                                </div>
                            </button>
                        @endforeach

                        {{-- Regular Product Cards --}}
                        @foreach ($products as $product)
                            @php
                                $visual = $categoryVisual($product['category_name']);
                            @endphp
                            <button
                                type="button"
                                data-pos-card
                                data-key="product:{{ $product['id'] }}"
                                data-kind="product"
                                data-id="{{ $product['id'] }}"
                                data-category-id="{{ $product['category_id'] }}"
                                data-name="{{ $product['name'] }}"
                                data-price="{{ $product['selling_price'] }}"
                                data-normal-price="{{ $product['selling_price'] }}"
                                data-search="{{ $product['name'] }} {{ $product['category_name'] }}"
                                aria-pressed="false"
                                class="group relative flex flex-col overflow-hidden rounded-2xl border border-border-subtle bg-surface text-left transition-all duration-150 hover:border-slate-300 active:scale-[0.98]"
                            >
                                <div class="relative aspect-[16/10] w-full overflow-hidden bg-gradient-to-br {{ $visual['bg'] }}">
                                    @if (! empty($product['image_url']))
                                        <img
                                            src="{{ $product['image_url'] }}"
                                            alt="{{ $product['name'] }}"
                                            loading="lazy"
                                            class="h-full w-full object-cover transition-transform duration-200 group-hover:scale-[1.03]"
                                        >
                                    @else
                                        <div class="flex h-full w-full items-center justify-center">
                                            <span class="flex h-12 w-12 items-center justify-center rounded-2xl shadow-xs {{ $visual['iconBg'] }}">
                                                <x-icon :name="$visual['icon']" class="h-6 w-6" />
                                            </span>
                                        </div>
                                    @endif

                                    <span
                                        data-card-qty-badge
                                        class="absolute top-2.5 right-2.5 hidden h-7 min-w-7 items-center justify-center rounded-full bg-brand px-2 text-xs font-extrabold text-white shadow-sm tabular-nums"
                                        aria-hidden="true"
                                    >0</span>
                                </div>

                                <div class="flex flex-1 flex-col justify-between p-3.5">
                                    <div>
                                        <p class="text-[11px] font-medium text-ink-muted">
                                            {{ $product['category_name'] }}
                                        </p>
                                        <p class="mt-0.5 line-clamp-2 text-sm font-bold leading-snug text-ink">
                                            {{ $product['name'] }}
                                        </p>
                                    </div>

                                    <p class="mt-3 text-base font-extrabold text-brand tabular-nums">
                                        {{ Format::rupiah($product['selling_price']) }}
                                    </p>
                                </div>
                            </button>
                        @endforeach
                    </div>

                    <div data-pos-catalog-empty class="mt-6 hidden">
                        <x-empty-state
                            icon="search"
                            title="Menu tidak ditemukan"
                            description="Coba kata kunci lain atau pilih kategori Semua untuk melihat seluruh daftar menu."
                        />
                    </div>
                @endif
            </div>
        </div>

        {{-- RIGHT PANEL (33% / 4 cols): Full-Height Sticky Order Cart & Checkout --}}
        <aside
            aria-label="Keranjang Pesanan dan Pembayaran"
            class="flex min-h-0 flex-col border-t border-border-subtle bg-surface lg:col-span-4 lg:h-full lg:border-t-0 lg:border-l"
        >
            {{-- Cart Header --}}
            <div class="flex shrink-0 items-start justify-between gap-3 border-b border-border-subtle px-5 py-4">
                <div>
                    <h2 class="text-base font-extrabold tracking-tight text-ink">Keranjang Pesanan</h2>
                    <span class="mt-1 inline-flex rounded-lg bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-ink-muted tabular-nums">
                        {{ $invoicePreview }}
                    </span>
                </div>

                <button
                    type="button"
                    data-pos-clear
                    disabled
                    class="inline-flex min-h-9 items-center gap-1 rounded-lg px-2.5 text-xs font-bold text-danger opacity-40 transition-colors hover:bg-danger-soft"
                >
                    <x-icon name="trash" class="h-3.5 w-3.5" />
                    <span>Kosongkan</span>
                </button>
            </div>

            {{-- Scrollable Cart Items + Promo/Discount Bar --}}
            <div class="serbai-scroll flex-1 space-y-3 overflow-y-auto px-5 py-4">
                <div
                    data-pos-cart-empty
                    class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-slate-300 bg-canvas px-5 py-10 text-center"
                >
                    <span class="mb-2.5 flex h-11 w-11 items-center justify-center rounded-xl bg-brand-soft text-brand">
                        <x-icon name="shopping-cart" class="h-5 w-5" />
                    </span>
                    <p class="text-sm font-bold text-ink">Keranjang masih kosong</p>
                    <p class="mt-1 text-xs text-ink-muted">
                        Ketuk menu atau paket promo di sebelah kiri untuk mencatat pesanan multi-item.
                    </p>
                </div>

                <ul data-pos-cart-list class="hidden space-y-2.5"></ul>

                {{-- Promo / Manual Discount Dashed Amber Bar --}}
                <div
                    data-pos-promo-banner
                    class="rounded-xl border border-dashed border-amber-400 bg-culinary-soft/90 px-3.5 py-2.5"
                >
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex min-w-0 items-center gap-2 text-xs font-semibold text-warning-ink">
                            <x-icon name="tag" class="h-3.5 w-3.5 shrink-0" />
                            <span data-pos-promo-summary class="truncate">Tambah diskon manual atau catatan pesanan</span>
                        </div>

                        <button
                            type="button"
                            data-pos-discount-toggle
                            aria-expanded="false"
                            aria-controls="pos-discount-editor"
                            class="shrink-0 rounded-md px-2 py-1 text-xs font-bold text-brand hover:bg-white/70"
                        >
                            Ubah
                        </button>
                    </div>

                    <div id="pos-discount-editor" data-pos-discount-editor class="mt-3 hidden space-y-2.5 border-t border-amber-200/80 pt-3">
                        <div>
                            <label for="pos-manual-discount" class="mb-1 block text-xs font-semibold text-warning-ink">
                                Diskon Tambahan (Rp)
                            </label>
                            <input
                                id="pos-manual-discount"
                                type="number"
                                min="0"
                                step="500"
                                inputmode="numeric"
                                data-pos-manual-discount
                                placeholder="0"
                                class="h-9 w-full rounded-lg border border-border-input bg-surface px-3 text-sm font-semibold text-ink tabular-nums"
                            >
                        </div>

                        <div>
                            <label for="pos-order-note" class="mb-1 block text-xs font-semibold text-warning-ink">
                                Catatan Pesanan (Opsional)
                            </label>
                            <input
                                id="pos-order-note"
                                type="text"
                                maxlength="255"
                                data-pos-note
                                placeholder="Contoh: Level pedas 3, bungkus terpisah"
                                class="h-9 w-full rounded-lg border border-border-input bg-surface px-3 text-xs text-ink"
                            >
                        </div>
                    </div>
                </div>
            </div>

            {{-- Bottom Checkout Summary & Payment Controls --}}
            <div class="shrink-0 space-y-3.5 border-t border-border-subtle bg-surface px-5 py-4">
                {{-- Summary Box --}}
                <div class="space-y-1.5 rounded-xl bg-canvas p-3.5 text-xs">
                    <div class="flex items-center justify-between text-ink-muted">
                        <span data-pos-subtotal-count>Subtotal (0 item)</span>
                        <span data-pos-subtotal-amount class="font-bold text-ink tabular-nums">Rp 0</span>
                    </div>
                    <div class="flex items-center justify-between text-ink-muted">
                        <span>Diskon</span>
                        <span data-pos-discount-amount class="font-bold text-success-ink tabular-nums">Rp 0</span>
                    </div>
                    <div class="my-1.5 border-t border-border-subtle"></div>
                    <div class="flex items-baseline justify-between">
                        <span class="text-sm font-extrabold text-ink">Grand Total</span>
                        <span data-pos-grand-total class="text-xl font-extrabold tracking-tight text-ink tabular-nums">Rp 0</span>
                    </div>
                </div>

                {{-- Payment Method Selector --}}
                <fieldset>
                    <legend class="mb-1.5 text-xs font-semibold text-ink-muted">Metode Pembayaran</legend>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach ($paymentMethods as $method)
                            <label class="cursor-pointer">
                                <input
                                    type="radio"
                                    name="pos_payment_method"
                                    value="{{ $method->value }}"
                                    @checked($method->value === 'cash')
                                    class="peer sr-only"
                                >
                                <span class="flex min-h-11 flex-col items-center justify-center rounded-xl border border-border-subtle bg-surface px-2 py-1.5 text-xs font-semibold text-ink-muted transition-colors peer-checked:border-brand peer-checked:bg-brand-soft peer-checked:font-bold peer-checked:text-brand-ink peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand">
                                    <span>{{ $method->label() }}</span>
                                    @if ($method->value === 'qris')
                                        <span class="mt-0.5 text-[10px] font-semibold text-ink-muted">
                                            {{ str_replace('QRIS • ', '', $qrisConfig['badge_label']) }}
                                        </span>
                                    @endif
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                {{-- Cash Payment Input & Quick Cash Buttons --}}
                <div data-pos-cash-section class="space-y-2.5">
                    <div>
                        <label for="pos-paid-amount" class="mb-1 block text-xs font-semibold text-ink-muted">
                            Jumlah Bayar (Rp)
                        </label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-sm font-bold text-ink-muted">
                                Rp
                            </span>
                            <input
                                id="pos-paid-amount"
                                type="number"
                                min="0"
                                step="500"
                                inputmode="numeric"
                                data-pos-paid-input
                                placeholder="0"
                                class="h-11 w-full rounded-xl border border-border-input bg-canvas pr-3.5 pl-10 text-base font-extrabold text-ink tabular-nums focus:border-brand focus:bg-surface"
                            >
                        </div>
                    </div>

                    <div class="grid grid-cols-4 gap-1.5">
                        <button
                            type="button"
                            data-pos-quick-cash="exact"
                            class="min-h-9 rounded-lg border border-border-subtle bg-surface px-2 text-[11px] font-bold text-ink transition-colors hover:border-slate-300"
                        >
                            Uang Pas
                        </button>
                        <button
                            type="button"
                            data-pos-quick-cash="20000"
                            class="min-h-9 rounded-lg border border-border-subtle bg-surface px-2 text-[11px] font-bold text-ink tabular-nums transition-colors hover:border-slate-300"
                        >
                            Rp 20.000
                        </button>
                        <button
                            type="button"
                            data-pos-quick-cash="50000"
                            class="min-h-9 rounded-lg border border-border-subtle bg-surface px-2 text-[11px] font-bold text-ink tabular-nums transition-colors hover:border-slate-300"
                        >
                            Rp 50.000
                        </button>
                        <button
                            type="button"
                            data-pos-quick-cash="100000"
                            class="min-h-9 rounded-lg border border-border-subtle bg-surface px-2 text-[11px] font-bold text-ink tabular-nums transition-colors hover:border-slate-300"
                        >
                            Rp 100.000
                        </button>
                    </div>

                    <div
                        data-pos-change-row
                        class="flex items-center justify-between rounded-xl bg-brand-soft px-3.5 py-2.5 text-sm font-bold text-brand-ink"
                    >
                        <span data-pos-change-label>Kembalian</span>
                        <span data-pos-change-amount class="tabular-nums">Rp 0</span>
                    </div>
                </div>

                {{-- QRIS Payment Info --}}
                <div
                    data-pos-noncash-info
                    class="hidden space-y-1 rounded-xl border border-border-subtle bg-brand-soft px-3.5 py-2.5 text-xs font-semibold text-brand-ink"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span>{{ $qrisConfig['badge_label'] }}</span>
                        <a href="{{ route('settings.index') }}" class="text-[11px] font-bold underline">Atur QRIS</a>
                    </div>
                    <p class="text-[11px] font-medium text-brand-ink/90">
                        Nominal tagihan pas sebesar
                        <span data-pos-noncash-total class="font-extrabold tabular-nums">Rp 0</span>.
                        @if ($qrisConfig['qris_mode'] === 'gateway')
                            Estimasi MDR 0,7% hanya info metadata.
                        @else
                            Stok &amp; Buku Kas tercatat setelah konfirmasi lunas.
                        @endif
                    </p>
                </div>

                {{-- Validation / Network Error Alert --}}
                <div
                    data-pos-error
                    role="alert"
                    class="hidden flex items-start gap-2 rounded-xl border border-red-200 bg-danger-soft px-3.5 py-2.5 text-xs font-semibold text-danger-ink"
                >
                    <x-icon name="alert-triangle" class="mt-0.5 h-4 w-4 shrink-0" />
                    <span data-pos-error-text></span>
                </div>

                {{-- Primary Checkout CTA --}}
                <button
                    type="button"
                    data-pos-submit
                    disabled
                    class="inline-flex min-h-[50px] w-full items-center justify-center gap-2 rounded-xl bg-brand px-4 text-sm font-bold text-white opacity-50 transition-all duration-150 hover:bg-brand-hover active:scale-[0.98]"
                >
                    <x-icon name="check-circle" class="h-5 w-5" />
                    <span data-pos-submit-text>Proses Pembayaran &amp; Simpan Transaksi</span>
                </button>
            </div>
        </aside>
    </div>

    {{-- Accessible Native <dialog> Receipt Modal (58mm/80mm Print + Copy + Non-Blocking Stock Warnings) --}}
    <dialog
        id="pos-receipt-dialog"
        aria-labelledby="receipt-dialog-title"
        class="m-auto w-[calc(100%-2rem)] max-w-md rounded-2xl border border-border-subtle bg-surface p-0 text-ink shadow-2xl"
    >
        <div class="flex items-center justify-between border-b border-border-subtle px-5 py-4">
            <div class="flex items-center gap-2.5">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-success-soft text-success-ink">
                    <x-icon name="check-circle" class="h-5 w-5" />
                </span>
                <div>
                    <h2 id="receipt-dialog-title" class="text-sm font-extrabold text-ink">
                        Transaksi Berhasil Disimpan
                    </h2>
                    <p class="text-xs text-ink-muted">Otomatis tercatat di Buku Arus Kas</p>
                </div>
            </div>

            <button
                type="button"
                data-receipt-close
                aria-label="Tutup modal struk"
                class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-ink-muted hover:bg-slate-100 hover:text-ink"
            >
                <x-icon name="x" class="h-5 w-5" />
            </button>
        </div>

        <div class="serbai-scroll max-h-[70vh] space-y-4 overflow-y-auto p-5">
            {{-- Non-blocking Low Stock Warnings --}}
            <div
                data-receipt-warnings
                class="hidden rounded-xl border border-amber-300 bg-warning-soft px-3.5 py-3 text-xs text-warning-ink"
            >
                <p class="flex items-center gap-1.5 font-bold">
                    <x-icon name="alert-triangle" class="h-4 w-4 shrink-0" />
                    <span>Peringatan Stok Bahan Menipis (Non-Blocking)</span>
                </p>
                <ul data-receipt-warnings-list class="mt-1.5 list-disc space-y-1 pl-5"></ul>
            </div>

            {{-- Printable Thermal Receipt --}}
            <div
                id="pos-receipt-printable"
                class="rounded-xl border border-dashed border-slate-300 bg-canvas p-4"
            ></div>

            <p data-receipt-copy-status aria-live="polite" class="min-h-4 text-center text-xs font-semibold text-brand-ink"></p>
        </div>

        <div class="grid grid-cols-2 gap-2.5 border-t border-border-subtle bg-surface px-5 py-4">
            <button
                type="button"
                data-receipt-print
                class="inline-flex min-h-10 items-center justify-center gap-1.5 rounded-xl border border-border-input/80 bg-surface px-3 text-xs font-bold text-ink transition-colors hover:bg-slate-50"
            >
                <x-icon name="printer" class="h-4 w-4" />
                <span>Cetak Struk</span>
            </button>

            <button
                type="button"
                data-receipt-copy
                class="inline-flex min-h-10 items-center justify-center gap-1.5 rounded-xl border border-border-input/80 bg-surface px-3 text-xs font-bold text-ink transition-colors hover:bg-slate-50"
            >
                <x-icon name="copy" class="h-4 w-4" />
                <span>Salin Ringkasan</span>
            </button>

            <button
                type="button"
                data-receipt-close
                class="col-span-2 inline-flex min-h-11 items-center justify-center rounded-xl bg-brand px-4 text-sm font-bold text-white transition-colors hover:bg-brand-hover active:scale-[0.98]"
            >
                Mulai Transaksi Baru
            </button>
        </div>
    </dialog>

    @include('partials.qris-payment-dialog')
</x-layouts.pos>
