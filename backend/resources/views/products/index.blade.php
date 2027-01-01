@php
    use App\Support\Format;
@endphp

<x-layouts.app title="Produk & Resep Menu" page-title="Produk, Resep & Bahan Baku" :show-search="false">
    <x-slot:headerAction>
        <button
            type="button"
            data-prod-open-create
            class="inline-flex h-10 items-center gap-1.5 rounded-xl bg-brand px-3.5 text-sm font-semibold text-white transition-all duration-150 hover:bg-brand-hover active:scale-[0.98] sm:px-4"
        >
            <x-icon name="plus" class="h-4 w-4" />
            <span>Tambah Produk</span>
        </button>
    </x-slot:headerAction>

    <div data-products-root data-open-recipe="{{ $openRecipeId }}">
        <h1 id="main-content" tabindex="-1" class="sr-only">
            Produk, Kategori &amp; Resep Menu — {{ $restaurant->name }}
        </h1>

        {{-- Connected 2-Tab Navigation Bar --}}
        <nav aria-label="Tab Produk dan Bahan Baku" class="mb-5 border-b border-border-subtle">
            <ul class="flex flex-wrap gap-6">
                <li>
                    <a
                        href="{{ route('products.index') }}"
                        aria-current="page"
                        class="inline-flex min-h-11 items-center border-b-2 border-brand pb-3 text-sm font-bold text-brand-ink"
                    >
                        Produk &amp; Resep Menu
                    </a>
                </li>
                <li>
                    <a
                        href="{{ route('ingredients.index') }}"
                        class="inline-flex min-h-11 items-center border-b-2 border-transparent pb-3 text-sm font-semibold text-ink-muted transition-colors hover:border-slate-300 hover:text-ink"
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

        {{-- Toolbar: Search, Category Pills, Kelola Kategori --}}
        <x-card padding="p-3.5 sm:p-4" class="mb-5">
            <div class="flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
                <div class="flex flex-1 flex-wrap items-center gap-2.5">
                    <form method="GET" action="{{ route('products.index') }}" class="flex items-center gap-2">
                        @if ($categoryFilter !== 'all')
                            <input type="hidden" name="category" value="{{ $categoryFilter }}">
                        @endif
                        <div class="relative w-56 sm:w-64">
                            <label for="prod-search" class="sr-only">Cari nama menu</label>
                            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-ink-muted">
                                <x-icon name="search" class="h-4 w-4" />
                            </span>
                            <input
                                id="prod-search"
                                type="search"
                                name="q"
                                value="{{ $q }}"
                                placeholder="Cari menu..."
                                class="h-10 w-full rounded-xl border border-border-input/80 bg-canvas pr-3 pl-9 text-xs text-ink placeholder:text-ink-muted/85 focus:border-brand focus:bg-surface"
                            >
                        </div>
                        <button
                            type="submit"
                            class="inline-flex h-10 items-center rounded-xl bg-brand px-3.5 text-xs font-semibold text-white hover:bg-brand-hover"
                        >
                            Cari
                        </button>
                    </form>

                    {{-- Category Filter Pills --}}
                    <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Filter kategori produk">
                        <a
                            href="{{ route('products.index', array_filter(['q' => $q])) }}"
                            aria-current="{{ $categoryFilter === 'all' ? 'true' : 'false' }}"
                            class="inline-flex min-h-9 items-center rounded-full px-3.5 text-xs font-semibold transition-colors {{ $categoryFilter === 'all'
                                ? 'bg-brand text-white'
                                : 'border border-border-subtle bg-surface text-ink-muted hover:text-ink' }}"
                        >
                            Semua
                        </a>
                        @foreach ($categories as $cat)
                            <a
                                href="{{ route('products.index', array_filter(['category' => $cat->id, 'q' => $q])) }}"
                                aria-current="{{ $categoryFilter === $cat->id ? 'true' : 'false' }}"
                                class="inline-flex min-h-9 items-center rounded-full px-3.5 text-xs font-semibold transition-colors {{ $categoryFilter === $cat->id
                                    ? 'bg-brand text-white'
                                    : 'border border-border-subtle bg-surface text-ink-muted hover:text-ink' }}"
                            >
                                {{ $cat->name }}
                            </a>
                        @endforeach
                    </div>
                </div>

                <button
                    type="button"
                    data-prod-open-categories
                    class="inline-flex h-10 shrink-0 items-center justify-center gap-1.5 rounded-xl border border-border-input/80 bg-surface px-3.5 text-xs font-bold text-ink transition-colors hover:bg-slate-50"
                >
                    <x-icon name="tag" class="h-4 w-4 text-ink-muted" />
                    <span>Kelola Kategori</span>
                </button>
            </div>
        </x-card>

        {{-- Products Table --}}
        <x-card padding="p-0" class="overflow-hidden">
            @if ($products->isEmpty())
                <div class="p-6">
                    <x-empty-state
                        icon="products"
                        title="Belum ada produk menu"
                        description="Tambahkan menu pertama Anda untuk mulai mengatur resep, menghitung HPP & margin otomatis, dan menjual di Kasir."
                    />
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[920px] border-collapse text-left text-sm">
                        <caption class="sr-only">Daftar produk menu, HPP, dan margin {{ $restaurant->name }}</caption>
                        <thead class="border-b border-border-subtle bg-slate-50/80 text-xs font-semibold text-ink-muted">
                            <tr>
                                <th scope="col" class="px-5 py-3.5">Produk</th>
                                <th scope="col" class="px-4 py-3.5">Kategori</th>
                                <th scope="col" class="px-4 py-3.5 text-right">Harga Jual</th>
                                <th scope="col" class="px-4 py-3.5 text-right">Estimasi HPP (Resep)</th>
                                <th scope="col" class="px-4 py-3.5">Margin &amp; Markup</th>
                                <th scope="col" class="px-4 py-3.5">Status</th>
                                <th scope="col" class="px-5 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($products as $product)
                                @php
                                    $hpp = $hppMap[$product->id];
                                    $marginPercent = round($hpp['margin'] * 100);
                                    $marginVariant = $hpp['margin'] < 0.25
                                        ? 'danger'
                                        : ($hpp['is_below_target'] ? 'warning' : 'success');
                                @endphp
                                <tr
                                    data-prod-row="{{ $product->id }}"
                                    class="transition-colors duration-150 hover:bg-slate-50/80 {{ ! $product->is_active ? 'opacity-65' : '' }}"
                                >
                                    <td class="px-5 py-4 align-middle">
                                        <div class="flex items-center gap-3">
                                            <div class="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-border-subtle bg-culinary-soft text-culinary">
                                                @if ($product->image_url)
                                                    <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="h-full w-full object-cover">
                                                @else
                                                    <x-icon name="utensils" class="h-5 w-5" />
                                                @endif
                                            </div>
                                            <div class="min-w-0">
                                                <button
                                                    type="button"
                                                    data-prod-open-recipe="{{ $product->id }}"
                                                    class="text-left text-sm font-bold text-ink hover:text-brand-ink"
                                                >
                                                    {{ $product->name }}
                                                </button>
                                                <p class="mt-0.5 text-[11px] font-medium text-ink-muted tabular-nums">
                                                    {{ $product->recipes->count() }} bahan resep
                                                    @if ($hpp['break_even_portions'] !== null && $hpp['break_even_portions'] > 0)
                                                        • BEP {{ number_format($hpp['break_even_portions'], 0, ',', '.') }} porsi/bln
                                                    @endif
                                                </p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 align-middle text-xs font-medium text-ink-muted whitespace-nowrap">
                                        {{ $product->category?->name ?? '—' }}
                                    </td>
                                    <td class="px-4 py-4 text-right align-middle whitespace-nowrap">
                                        <p class="text-sm font-bold text-ink tabular-nums">
                                            {{ Format::rupiah($product->selling_price) }}
                                        </p>
                                        @if ($hpp['is_below_target'] && $hpp['suggested_price'])
                                            <p class="mt-0.5 text-[11px] font-semibold text-warning-ink tabular-nums">
                                                Saran: {{ Format::rupiah($hpp['suggested_price']) }}
                                            </p>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4 text-right align-middle whitespace-nowrap">
                                        <p class="text-xs font-bold text-ink tabular-nums">
                                            {{ Format::rupiah($hpp['hpp']) }}
                                        </p>
                                        <p class="mt-0.5 text-[11px] font-medium text-ink-muted tabular-nums">
                                            Laba {{ Format::rupiah($hpp['profit_per_portion']) }}
                                        </p>
                                    </td>
                                    <td class="px-4 py-4 align-middle whitespace-nowrap">
                                        <x-status-badge :variant="$marginVariant" class="tabular-nums">
                                            {{ $marginPercent }}%
                                        </x-status-badge>
                                        <p class="mt-1 text-[11px] font-medium text-ink-muted tabular-nums">
                                            Markup {{ Format::percent($hpp['markup'], 0) }}
                                        </p>
                                    </td>
                                    <td class="px-4 py-4 align-middle whitespace-nowrap">
                                        <form method="POST" action="{{ route('products.toggle', $product) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="q" value="{{ $q }}">
                                            <input type="hidden" name="category" value="{{ $categoryFilter }}">
                                            <button
                                                type="submit"
                                                role="switch"
                                                aria-checked="{{ $product->is_active ? 'true' : 'false' }}"
                                                aria-label="{{ $product->is_active ? 'Nonaktifkan' : 'Aktifkan' }} {{ $product->name }}"
                                                class="inline-flex items-center gap-2 rounded-full px-1 py-0.5 text-xs font-semibold transition-colors"
                                            >
                                                <span class="relative inline-flex h-6 w-11 items-center rounded-full transition-colors {{ $product->is_active ? 'bg-brand' : 'bg-slate-300' }}">
                                                    <span class="inline-block h-4 w-4 transform rounded-full bg-white shadow-xs transition-transform {{ $product->is_active ? 'translate-x-6' : 'translate-x-1' }}"></span>
                                                </span>
                                                <span class="{{ $product->is_active ? 'text-brand-ink' : 'text-ink-muted' }}">
                                                    {{ $product->is_active ? 'Aktif' : 'Nonaktif' }}
                                                </span>
                                            </button>
                                        </form>
                                    </td>
                                    <td class="px-5 py-4 text-right align-middle whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button
                                                type="button"
                                                data-prod-open-recipe="{{ $product->id }}"
                                                class="inline-flex min-h-9 items-center rounded-lg border border-brand/30 bg-brand-soft px-3 text-xs font-bold text-brand-ink transition-colors hover:bg-teal-100"
                                            >
                                                Atur Resep
                                            </button>
                                            <button
                                                type="button"
                                                data-prod-open-edit="{{ $product->id }}"
                                                aria-label="Edit produk {{ $product->name }}"
                                                class="inline-flex min-h-9 items-center rounded-lg border border-border-subtle bg-surface px-2.5 text-xs font-semibold text-ink-muted transition-colors hover:border-slate-300 hover:text-ink"
                                            >
                                                Edit
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>

        <script id="prod-payloads-data" type="application/json">@json($productPayloads)</script>
        <script id="prod-ingredients-data" type="application/json">@json($ingredients)</script>
    </div>

    {{-- Drawer Backdrop --}}
    <div
        id="prod-drawer-backdrop"
        class="fixed inset-0 z-40 hidden bg-slate-900/35 backdrop-blur-[1px]"
        aria-hidden="true"
    ></div>

    {{-- Right Slide-Over Recipe BOM Drawer (440px wide) --}}
    <aside
        id="prod-recipe-drawer"
        role="dialog"
        aria-modal="true"
        aria-labelledby="recipe-drawer-heading"
        aria-hidden="true"
        class="fixed inset-y-0 right-0 z-50 flex w-full max-w-[440px] translate-x-full flex-col border-l border-border-subtle bg-surface shadow-2xl transition-transform duration-200 ease-out"
    >
        {{-- Drawer Header --}}
        <div class="flex shrink-0 items-start justify-between gap-3 border-b border-border-subtle px-6 py-4">
            <div class="flex min-w-0 items-center gap-3">
                <div
                    data-recipe-thumb
                    class="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-border-subtle bg-culinary-soft"
                ></div>
                <div class="min-w-0">
                    <p id="recipe-drawer-heading" class="text-xs font-semibold text-ink-muted">Kelola Resep</p>
                    <h2 data-recipe-title class="truncate text-base font-extrabold text-ink">—</h2>
                    <p data-recipe-price class="text-xs font-bold text-brand-ink tabular-nums">Harga Jual: Rp 0</p>
                </div>
            </div>

            <button
                type="button"
                data-recipe-close
                aria-label="Tutup panel resep"
                class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-ink-muted hover:bg-slate-100 hover:text-ink"
            >
                <x-icon name="x" class="h-5 w-5" />
            </button>
        </div>

        {{-- Drawer Body Form --}}
        <form method="POST" action="#" data-recipe-form class="flex min-h-0 flex-1 flex-col">
            @csrf
            @method('PUT')

            <div class="serbai-scroll flex-1 space-y-5 overflow-y-auto px-6 py-5">
                {{-- Live Cost Summary Strip --}}
                <div class="rounded-2xl border border-border-subtle bg-canvas p-4">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <p class="text-[11px] font-semibold text-ink-muted">Total HPP / Porsi</p>
                            <p data-recipe-hpp class="mt-1 text-base font-extrabold text-ink tabular-nums">Rp 0</p>
                        </div>
                        <div>
                            <p class="text-[11px] font-semibold text-ink-muted">Estimasi Laba</p>
                            <p data-recipe-profit class="mt-1 text-base font-extrabold text-brand-ink tabular-nums">Rp 0 (0%)</p>
                        </div>
                    </div>
                    <p data-recipe-extra-cost class="mt-2 border-t border-border-subtle pt-2 text-[11px] font-medium text-ink-muted"></p>
                </div>

                {{-- Recipe Composition List --}}
                <div>
                    <h3 class="mb-2.5 text-sm font-bold text-ink">Komposisi Resep</h3>

                    @if (count($ingredients) === 0)
                        <div class="rounded-xl border border-dashed border-slate-300 bg-canvas p-4 text-center text-xs text-ink-muted">
                            Belum ada bahan baku. Tambahkan bahan di tab <strong>Stok Bahan Baku</strong> terlebih dahulu.
                        </div>
                    @else
                        <div data-recipe-rows class="space-y-2.5"></div>

                        <button
                            type="button"
                            data-recipe-add-row
                            class="mt-3 inline-flex min-h-10 w-full items-center justify-center gap-1.5 rounded-xl border border-dashed border-brand/50 bg-brand-soft/40 px-4 text-xs font-bold text-brand-ink transition-colors hover:bg-brand-soft"
                        >
                            <x-icon name="plus" class="h-4 w-4" />
                            <span>Tambah Bahan Baku ke Resep</span>
                        </button>
                    @endif
                </div>

                {{-- Indigo AI Tip Callout --}}
                <a
                    href="{{ route('ai.ingredients') }}"
                    data-recipe-ai-tip
                    class="block rounded-2xl border border-indigo-200/80 bg-ai-soft/80 p-4 transition-colors hover:bg-ai-soft"
                >
                    <div class="flex items-start gap-2.5">
                        <x-icon name="sparkles" class="mt-0.5 h-4 w-4 shrink-0 text-ai" />
                        <p data-recipe-ai-tip-text class="text-xs font-semibold leading-relaxed text-ai-ink"></p>
                    </div>
                </a>
            </div>

            {{-- Sticky Drawer Footer --}}
            <div class="shrink-0 border-t border-border-subtle bg-surface px-6 py-4">
                <button
                    type="submit"
                    class="inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-brand px-4 text-sm font-bold text-white transition-colors hover:bg-brand-hover active:scale-[0.98]"
                >
                    Simpan Perubahan Resep
                </button>
            </div>
        </form>
    </aside>

    {{-- Modal 1: Tambah Produk Baru --}}
    <dialog
        id="prod-create-dialog"
        aria-labelledby="prod-create-title"
        data-open-on-load="{{ old('_modal') === 'create_product' && $errors->any() ? 'true' : 'false' }}"
        class="m-auto w-[calc(100%-2rem)] max-w-xl rounded-2xl border border-border-subtle bg-surface p-0 text-ink shadow-2xl"
    >
        <div class="flex items-center justify-between border-b border-border-subtle px-6 py-4">
            <h2 id="prod-create-title" class="text-base font-extrabold text-ink">Tambah Produk Menu Baru</h2>
            <button type="button" data-dialog-close aria-label="Tutup modal" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-ink-muted hover:bg-slate-100">
                <x-icon name="x" class="h-5 w-5" />
            </button>
        </div>

        <form method="POST" action="{{ route('products.store') }}" enctype="multipart/form-data" class="serbai-scroll max-h-[78vh] space-y-4 overflow-y-auto px-6 py-5">
            @csrf
            <input type="hidden" name="_modal" value="create_product">

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="pc-name" class="mb-1 block text-xs font-bold text-ink">Nama Menu</label>
                    <input id="pc-name" type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: Ayam Geprek Sambal Ijo" class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-sm text-ink">
                </div>
                <div>
                    <label for="pc-category" class="mb-1 block text-xs font-bold text-ink">Kategori</label>
                    <select id="pc-category" name="category_id" required class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-sm text-ink">
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" @selected(old('category_id') === $cat->id)>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <label for="pc-price" class="mb-1 block text-xs font-bold text-ink">Harga Jual (Rp)</label>
                    <input id="pc-price" type="number" step="500" min="100" name="selling_price" value="{{ old('selling_price') }}" required placeholder="20000" class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-sm font-bold text-ink tabular-nums">
                </div>
                <div>
                    <label for="pc-packaging" class="mb-1 block text-xs font-bold text-ink">Biaya Kemasan (Rp)</label>
                    <input id="pc-packaging" type="number" step="100" min="0" name="packaging_cost" value="{{ old('packaging_cost', 1000) }}" class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-sm text-ink tabular-nums">
                </div>
                <div>
                    <label for="pc-margin" class="mb-1 block text-xs font-bold text-ink">Target Margin (%)</label>
                    <input id="pc-margin" type="number" step="1" min="5" max="95" name="target_margin_percent" value="{{ old('target_margin_percent', 35) }}" class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-sm text-ink tabular-nums">
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <label for="pc-portions" class="mb-1 block text-xs font-bold text-ink">Porsi / Batch</label>
                    <input id="pc-portions" type="number" min="1" name="batch_portions" value="{{ old('batch_portions', 1) }}" class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-sm text-ink tabular-nums">
                </div>
                <div>
                    <label for="pc-labor" class="mb-1 block text-xs font-bold text-ink">Biaya TK / Batch (Rp)</label>
                    <input id="pc-labor" type="number" step="100" min="0" name="labor_cost" value="{{ old('labor_cost', 0) }}" class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-sm text-ink tabular-nums">
                </div>
                <div>
                    <label for="pc-fixed" class="mb-1 block text-xs font-bold text-ink">Biaya Tetap/Bln (BEP)</label>
                    <input id="pc-fixed" type="number" step="10000" min="0" name="fixed_cost_monthly" value="{{ old('fixed_cost_monthly', 1500000) }}" class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-sm text-ink tabular-nums">
                </div>
            </div>

            <div>
                <label for="pc-photo" class="mb-1 block text-xs font-bold text-ink">Foto Menu (Opsional, JPG/PNG/WEBP maks. 2 MB)</label>
                <input id="pc-photo" type="file" name="photo" accept=".jpg,.jpeg,.png,.webp" class="block w-full rounded-xl border border-border-input bg-canvas px-3 py-2 text-xs text-ink file:mr-3 file:rounded-lg file:border-0 file:bg-brand-soft file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-brand-ink">
            </div>

            <div>
                <label for="pc-desc" class="mb-1 block text-xs font-bold text-ink">Deskripsi Singkat (Opsional)</label>
                <textarea id="pc-desc" name="description" rows="2" maxlength="500" class="w-full rounded-xl border border-border-input bg-surface px-3 py-2 text-sm text-ink">{{ old('description') }}</textarea>
            </div>

            <div class="grid grid-cols-2 gap-3 border-t border-border-subtle pt-4">
                <button type="button" data-dialog-close class="inline-flex min-h-10 items-center justify-center rounded-xl border border-border-subtle bg-surface px-4 text-xs font-bold text-ink hover:bg-slate-50">
                    Batal
                </button>
                <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-xl bg-brand px-4 text-xs font-bold text-white hover:bg-brand-hover">
                    Simpan &amp; Atur Resep
                </button>
            </div>
        </form>
    </dialog>

    {{-- Modal 2: Edit Produk --}}
    <dialog
        id="prod-edit-dialog"
        aria-labelledby="prod-edit-title"
        class="m-auto w-[calc(100%-2rem)] max-w-xl rounded-2xl border border-border-subtle bg-surface p-0 text-ink shadow-2xl"
    >
        <div class="flex items-center justify-between border-b border-border-subtle px-6 py-4">
            <h2 id="prod-edit-title" class="text-base font-extrabold text-ink">Edit Produk Menu</h2>
            <button type="button" data-dialog-close aria-label="Tutup modal" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-ink-muted hover:bg-slate-100">
                <x-icon name="x" class="h-5 w-5" />
            </button>
        </div>

        <div class="serbai-scroll max-h-[78vh] space-y-4 overflow-y-auto px-6 py-5">
            <form method="POST" action="#" enctype="multipart/form-data" data-pe-form class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="pe-name" class="mb-1 block text-xs font-bold text-ink">Nama Menu</label>
                        <input id="pe-name" type="text" name="name" data-pe-name required class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-sm text-ink">
                    </div>
                    <div>
                        <label for="pe-category" class="mb-1 block text-xs font-bold text-ink">Kategori</label>
                        <select id="pe-category" name="category_id" data-pe-category required class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-sm text-ink">
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label for="pe-price" class="mb-1 block text-xs font-bold text-ink">Harga Jual (Rp)</label>
                        <input id="pe-price" type="number" step="500" min="100" name="selling_price" data-pe-price required class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-sm font-bold text-ink tabular-nums">
                    </div>
                    <div>
                        <label for="pe-packaging" class="mb-1 block text-xs font-bold text-ink">Biaya Kemasan (Rp)</label>
                        <input id="pe-packaging" type="number" step="100" min="0" name="packaging_cost" data-pe-packaging class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-sm text-ink tabular-nums">
                    </div>
                    <div>
                        <label for="pe-margin" class="mb-1 block text-xs font-bold text-ink">Target Margin (%)</label>
                        <input id="pe-margin" type="number" step="1" min="5" max="95" name="target_margin_percent" data-pe-margin class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-sm text-ink tabular-nums">
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
                    <div>
                        <label for="pe-portions" class="mb-1 block text-xs font-bold text-ink">Porsi / Batch</label>
                        <input id="pe-portions" type="number" min="1" name="batch_portions" data-pe-portions class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-sm text-ink tabular-nums">
                    </div>
                    <div>
                        <label for="pe-labor" class="mb-1 block text-xs font-bold text-ink">TK / Batch</label>
                        <input id="pe-labor" type="number" step="100" min="0" name="labor_cost" data-pe-labor class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-sm text-ink tabular-nums">
                    </div>
                    <div>
                        <label for="pe-overhead" class="mb-1 block text-xs font-bold text-ink">Overhead</label>
                        <input id="pe-overhead" type="number" step="100" min="0" name="overhead_cost" data-pe-overhead class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-sm text-ink tabular-nums">
                    </div>
                    <div>
                        <label for="pe-fixed" class="mb-1 block text-xs font-bold text-ink">Tetap/Bln</label>
                        <input id="pe-fixed" type="number" step="10000" min="0" name="fixed_cost_monthly" data-pe-fixed class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-sm text-ink tabular-nums">
                    </div>
                </div>

                <div>
                    <label for="pe-photo" class="mb-1 block text-xs font-bold text-ink">Ganti Foto Menu (Opsional)</label>
                    <input id="pe-photo" type="file" name="photo" accept=".jpg,.jpeg,.png,.webp" class="block w-full rounded-xl border border-border-input bg-canvas px-3 py-2 text-xs text-ink file:mr-3 file:rounded-lg file:border-0 file:bg-brand-soft file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-brand-ink">
                </div>

                <div>
                    <label for="pe-desc" class="mb-1 block text-xs font-bold text-ink">Deskripsi</label>
                    <textarea id="pe-desc" name="description" rows="2" maxlength="500" data-pe-desc class="w-full rounded-xl border border-border-input bg-surface px-3 py-2 text-sm text-ink"></textarea>
                </div>

                <div class="grid grid-cols-2 gap-3 pt-2">
                    <button type="button" data-dialog-close class="inline-flex min-h-10 items-center justify-center rounded-xl border border-border-subtle bg-surface px-4 text-xs font-bold text-ink hover:bg-slate-50">
                        Batal
                    </button>
                    <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-xl bg-brand px-4 text-xs font-bold text-white hover:bg-brand-hover">
                        Simpan Perubahan
                    </button>
                </div>
            </form>

            <form method="POST" action="#" data-pe-delete-form class="border-t border-border-subtle pt-3">
                @csrf
                @method('DELETE')
                <button type="submit" class="inline-flex min-h-9 w-full items-center justify-center gap-1.5 rounded-xl text-xs font-bold text-danger hover:bg-danger-soft">
                    <x-icon name="trash" class="h-3.5 w-3.5" />
                    <span>Hapus Produk Ini</span>
                </button>
            </form>
        </div>
    </dialog>

    {{-- Modal 3: Kelola Kategori --}}
    <dialog
        id="prod-categories-dialog"
        aria-labelledby="prod-cat-title"
        class="m-auto w-[calc(100%-2rem)] max-w-md rounded-2xl border border-border-subtle bg-surface p-0 text-ink shadow-2xl"
    >
        <div class="flex items-center justify-between border-b border-border-subtle px-6 py-4">
            <h2 id="prod-cat-title" class="text-base font-extrabold text-ink">Kelola Kategori Menu</h2>
            <button type="button" data-dialog-close aria-label="Tutup modal kategori" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-ink-muted hover:bg-slate-100">
                <x-icon name="x" class="h-5 w-5" />
            </button>
        </div>

        <div class="serbai-scroll max-h-[75vh] space-y-5 overflow-y-auto px-6 py-5">
            <form method="POST" action="{{ route('categories.store') }}" class="flex gap-2">
                @csrf
                <div class="flex-1">
                    <label for="cat-new-name" class="sr-only">Nama kategori baru</label>
                    <input id="cat-new-name" type="text" name="name" required placeholder="Tambah kategori baru..." class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-sm text-ink">
                </div>
                <button type="submit" class="inline-flex h-10 shrink-0 items-center rounded-xl bg-brand px-4 text-xs font-bold text-white hover:bg-brand-hover">
                    Tambah
                </button>
            </form>

            <ul class="divide-y divide-slate-100 rounded-xl border border-border-subtle bg-canvas px-3.5">
                @forelse ($categories as $cat)
                    <li class="flex items-center justify-between gap-2 py-3">
                        <form method="POST" action="{{ route('categories.update', $cat) }}" class="flex flex-1 items-center gap-2">
                            @csrf
                            @method('PUT')
                            <label for="cat-edit-{{ $cat->id }}" class="sr-only">Nama kategori {{ $cat->name }}</label>
                            <input id="cat-edit-{{ $cat->id }}" type="text" name="name" value="{{ $cat->name }}" required class="h-8 flex-1 rounded-lg border border-border-input/70 bg-surface px-2.5 text-xs font-semibold text-ink">
                            <span class="shrink-0 text-[11px] font-medium text-ink-muted tabular-nums">{{ $cat->products_count }} menu</span>
                            <button type="submit" class="inline-flex h-8 items-center rounded-lg bg-brand-soft px-2.5 text-[11px] font-bold text-brand-ink hover:bg-teal-100">
                                Simpan
                            </button>
                        </form>

                        @if ($cat->products_count === 0)
                            <form method="POST" action="{{ route('categories.destroy', $cat) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" aria-label="Hapus kategori {{ $cat->name }}" class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-danger hover:bg-danger-soft">
                                    <x-icon name="trash" class="h-3.5 w-3.5" />
                                </button>
                            </form>
                        @endif
                    </li>
                @empty
                    <li class="py-4 text-center text-xs text-ink-muted">Belum ada kategori.</li>
                @endforelse
            </ul>
        </div>
    </dialog>
</x-layouts.app>
