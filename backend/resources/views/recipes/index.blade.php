@extends('layouts.app')

@section('title', 'Buku Resep & HPP — SajiRasa Bistro')

@section('content')
    <!-- Top Header -->
    <header class="mb-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-[#1F1B18] sm:text-[26px]">
                    Buku Resep &amp; Kalkulasi HPP
                </h1>
                <p class="mt-1 text-sm text-[#78716C]">
                    Rincian komposisi bahan, harga pokok produksi, harga jual, margin bersih, dan rekomendasi AI per hidangan.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <button
                    type="button"
                    onclick="showToast('Ringkasan HPP berhasil diekspor (dummy PDF/CSV).')"
                    class="inline-flex items-center justify-center rounded-full border border-[#DDD5CB] bg-white px-4 py-2 text-xs font-semibold text-[#1F1B18] shadow-2xs transition hover:bg-[#FAF8F5]"
                >
                    Ekspor Ringkasan HPP
                </button>
                <button
                    type="button"
                    onclick="openAddRecipeModal()"
                    class="inline-flex items-center justify-center gap-1.5 rounded-full bg-[#7A2E0E] px-4 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-[#64240A]"
                >
                    <span>+</span>
                    <span>Tambah Resep</span>
                </button>
            </div>
        </div>
    </header>

    <!-- Master-Detail Layout -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:items-start">
        <!-- Left Column: Search, Filters & Recipe List -->
        <section class="space-y-4 lg:col-span-4">
            <!-- Search Input -->
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-[#78716C]">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z" />
                    </svg>
                </span>
                <input
                    id="recipe-search"
                    type="text"
                    placeholder="Cari resep..."
                    oninput="filterRecipes()"
                    class="w-full rounded-full border border-[#EAE4DC] bg-white py-2.5 pl-10 pr-4 text-sm text-[#1F1B18] placeholder-[#A8A29E] shadow-2xs focus:border-[#7A2E0E] focus:outline-none"
                >
            </div>

            <!-- Category Filter Pills -->
            <div class="flex flex-wrap gap-2" id="category-filters">
                @foreach ($categories as $idx => $cat)
                    <button
                        type="button"
                        data-category="{{ $cat['key'] }}"
                        onclick="selectCategory('{{ $cat['key'] }}')"
                        class="category-pill rounded-full px-3.5 py-1.5 text-xs font-semibold transition {{ $idx === 0 ? 'bg-[#7A2E0E] text-white' : 'border border-[#DDD5CB] bg-white text-[#44403C] hover:bg-[#FAF8F5]' }}"
                    >
                        {{ $cat['label'] }}
                    </button>
                @endforeach
            </div>

            <!-- Recipe List Cards -->
            <div id="recipe-list" class="space-y-3">
                @foreach ($recipes as $index => $recipe)
                    @php
                        $marginNominal = $recipe['price'] - $recipe['hpp'];
                        $marginPct = $recipe['price'] > 0 ? ($marginNominal / $recipe['price']) * 100 : 0;
                    @endphp
                    <button
                        type="button"
                        data-recipe-card="{{ $recipe['id'] }}"
                        data-category="{{ $recipe['category'] }}"
                        data-name="{{ strtolower($recipe['name']) }}"
                        onclick="selectRecipe('{{ $recipe['id'] }}')"
                        class="recipe-card group flex w-full items-start gap-3.5 rounded-2xl border p-3.5 text-left transition {{ $index === 0 ? 'border-[#7A2E0E] bg-white ring-1 ring-[#7A2E0E]/15 shadow-xs' : 'border-[#EAE4DC] bg-white hover:border-[#D6CEC3]' }}"
                    >
                        <!-- Dish Thumbnail -->
                        <div
                            class="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-xl text-white shadow-2xs"
                            style="background: linear-gradient(135deg, {{ $recipe['theme_bg'] }}, {{ $recipe['theme_accent'] }});"
                        >
                            <svg class="h-7 w-7 opacity-90" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                            </svg>
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex items-start justify-between gap-2">
                                <h3 class="text-sm font-bold leading-snug text-[#1F1B18]">{{ $recipe['name'] }}</h3>
                                <span data-card-pct="{{ $recipe['id'] }}" class="shrink-0 text-xs font-semibold text-[#78716C]">
                                    {{ number_format($marginPct, 1, ',', '.') }}%
                                </span>
                            </div>
                            <p data-card-sub="{{ $recipe['id'] }}" class="mt-1 text-xs text-[#78716C]">
                                HPP Rp {{ number_format($recipe['hpp'], 0, ',', '.') }} • Jual Rp {{ number_format($recipe['price'], 0, ',', '.') }}
                            </p>
                            <p data-card-margin="{{ $recipe['id'] }}" class="mt-1 text-xs font-semibold text-[#1F1B18]">
                                Margin Rp {{ number_format($marginNominal, 0, ',', '.') }}
                            </p>
                        </div>
                    </button>
                @endforeach
            </div>

            <div id="recipe-empty" class="hidden rounded-2xl border border-dashed border-[#DDD5CB] bg-white p-6 text-center text-xs text-[#78716C]">
                Tidak ada resep yang cocok dengan pencarian Anda.
            </div>
        </section>

        <!-- Right Column: Active Recipe Detail -->
        <section class="space-y-5 lg:col-span-8">
            <!-- Hero & HPP Summary Card -->
            <div class="rounded-2xl border border-[#EAE4DC] bg-white p-5 shadow-2xs sm:p-6">
                <div class="flex flex-col gap-5 sm:flex-row">
                    <!-- Dish Visual -->
                    <div
                        id="detail-visual"
                        class="flex h-36 w-full shrink-0 flex-col items-center justify-center rounded-2xl text-white shadow-inner sm:h-36 sm:w-44"
                        style="background: linear-gradient(135deg, #5C2C16, #D97706);"
                    >
                        <svg class="h-12 w-12 opacity-90" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span id="detail-visual-label" class="mt-1.5 text-[11px] font-medium tracking-wide uppercase opacity-85">Makanan Utama</span>
                    </div>

                    <!-- Dish Info -->
                    <div class="min-w-0 flex-1">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span id="detail-category-badge" class="rounded-full bg-[#F5F1EC] px-2.5 py-0.5 text-[11px] font-semibold text-[#57534E]">
                                    Makanan Utama
                                </span>
                                <span id="detail-health-badge" class="rounded-full bg-[#DCFCE7] px-2.5 py-0.5 text-[11px] font-semibold text-[#15803D]">
                                    Margin Sehat 52,2%
                                </span>
                            </div>

                            <button
                                type="button"
                                onclick="showToast('Mode edit resep masih berupa dummy preview.')"
                                title="Edit resep"
                                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-[#EAE4DC] bg-white text-[#57534E] transition hover:bg-[#FAF8F5]"
                            >
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                </svg>
                            </button>
                        </div>

                        <h2 id="detail-title" class="mt-2.5 text-xl font-bold text-[#1F1B18]">
                            Rendang Daging Sapi Nusantara
                        </h2>
                        <p id="detail-description" class="mt-1.5 text-sm leading-relaxed text-[#78716C]">
                            Potongan has dalam dimasak perlahan dengan santan segar dan 11 rempah pilihan. Menu terlaris untuk makan siang dan malam.
                        </p>

                        <div class="mt-3.5 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-[#78716C]">
                            <span class="inline-flex items-center gap-1.5">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span id="detail-cook-time">45 menit</span>
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17" />
                                </svg>
                                <span id="detail-portion">1 Porsi (240 gr)</span>
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                                </svg>
                                <span id="detail-weekly-sales">42 porsi / minggu</span>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- 3-Column HPP / Harga Jual / Margin Kotor -->
                <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div class="rounded-xl bg-[#F7F4F0] p-4">
                        <div class="text-xs font-medium text-[#78716C]">Harga Bahan (HPP)</div>
                        <div id="detail-hpp" class="mt-1.5 text-xl font-bold tracking-tight text-[#1F1B18]">Rp 32.500</div>
                    </div>

                    <div class="rounded-xl bg-[#F7F4F0] p-4">
                        <div class="text-xs font-medium text-[#78716C]">Harga Jual</div>
                        <div id="detail-price" class="mt-1.5 text-xl font-bold tracking-tight text-[#1F1B18]">Rp 68.000</div>
                        <div class="mt-2 flex items-center gap-1.5">
                            <button
                                type="button"
                                onclick="adjustPrice(-2000)"
                                class="rounded-full border border-[#DDD5CB] bg-white px-2.5 py-0.5 text-[11px] font-semibold text-[#1F1B18] transition hover:bg-[#FAF8F5]"
                            >
                                -2rb
                            </button>
                            <button
                                type="button"
                                onclick="adjustPrice(2000)"
                                class="rounded-full border border-[#DDD5CB] bg-white px-2.5 py-0.5 text-[11px] font-semibold text-[#1F1B18] transition hover:bg-[#FAF8F5]"
                            >
                                +2rb
                            </button>
                        </div>
                    </div>

                    <div id="detail-margin-box" class="rounded-xl bg-[#E3F5EA] p-4">
                        <div id="detail-margin-label" class="text-xs font-medium text-[#15803D]">Margin Kotor</div>
                        <div id="detail-margin-nominal" class="mt-1.5 text-xl font-bold tracking-tight text-[#15803D]">Rp 35.500</div>
                        <div id="detail-margin-pct" class="mt-1 text-xs font-semibold text-[#15803D]">(52,2%)</div>
                    </div>
                </div>
            </div>

            <!-- AI Recommendations Card -->
            <div id="detail-ai-card" class="divide-y divide-[#F0EBE4] rounded-2xl border border-[#EAE4DC] bg-white px-5 py-2 shadow-2xs sm:px-6">
                <!-- Populated by JS -->
            </div>

            <!-- Tabbed Ingredients & Cooking Steps Card -->
            <div class="rounded-2xl border border-[#EAE4DC] bg-white p-5 shadow-2xs sm:p-6">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <div class="inline-flex items-center gap-1.5 rounded-full bg-[#F5F1EC] p-1">
                        <button
                            type="button"
                            id="tab-btn-ingredients"
                            onclick="switchDetailTab('ingredients')"
                            class="rounded-full bg-[#7A2E0E] px-4 py-1.5 text-xs font-semibold text-white transition"
                        >
                            Bahan &amp; Harga
                        </button>
                        <button
                            type="button"
                            id="tab-btn-steps"
                            onclick="switchDetailTab('steps')"
                            class="rounded-full px-4 py-1.5 text-xs font-semibold text-[#57534E] transition hover:text-[#1F1B18]"
                        >
                            Cara Masak
                        </button>
                    </div>
                    <span id="detail-ingredient-count" class="text-xs font-medium text-[#78716C]">5 bahan</span>
                </div>

                <!-- Tab 1: Bahan & Harga -->
                <div id="tab-panel-ingredients" class="overflow-x-auto">
                    <table class="w-full min-w-[420px] border-collapse text-left text-sm">
                        <thead>
                            <tr class="border-b border-[#EAE4DC] text-xs font-medium text-[#78716C]">
                                <th class="pb-3 pr-4 font-medium">Bahan Baku</th>
                                <th class="pb-3 px-4 font-medium">Takaran</th>
                                <th class="pb-3 pl-4 text-right font-medium">Biaya / Porsi</th>
                            </tr>
                        </thead>
                        <tbody id="detail-ingredients-body" class="divide-y divide-[#F0EBE4]">
                            <!-- Populated by JS -->
                        </tbody>
                    </table>
                </div>

                <!-- Tab 2: Cara Masak -->
                <div id="tab-panel-steps" class="hidden space-y-3">
                    <ol id="detail-steps-list" class="space-y-2.5 text-sm text-[#44403C]">
                        <!-- Populated by JS -->
                    </ol>
                </div>
            </div>
        </section>
    </div>

    <!-- Modal: Tambah Resep Dummy -->
    <div id="add-recipe-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/40 p-4">
        <div class="w-full max-w-md rounded-2xl border border-[#EAE4DC] bg-white p-6 shadow-xl">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#7A2E0E]">Resep Baru</span>
                    <h3 class="mt-1 text-lg font-bold text-[#1F1B18]">Tambah Resep &amp; HPP</h3>
                </div>
                <button type="button" onclick="closeAddRecipeModal()" class="rounded-lg p-1 text-[#78716C] hover:bg-[#FAF8F5]">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <div class="mt-4 space-y-3 text-sm">
                <div>
                    <label class="block text-xs font-semibold text-[#57534E]">Nama Hidangan</label>
                    <input type="text" placeholder="Contoh: Nasi Goreng Kampung" class="mt-1 w-full rounded-xl border border-[#DDD5CB] px-3.5 py-2 text-sm focus:border-[#7A2E0E] focus:outline-none">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-[#57534E]">Kategori</label>
                        <select class="mt-1 w-full rounded-xl border border-[#DDD5CB] bg-white px-3 py-2 text-sm focus:border-[#7A2E0E] focus:outline-none">
                            <option>Makanan</option>
                            <option>Minuman</option>
                            <option>Dessert</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#57534E]">Target Harga Jual</label>
                        <input type="text" placeholder="Rp 45.000" class="mt-1 w-full rounded-xl border border-[#DDD5CB] px-3.5 py-2 text-sm focus:border-[#7A2E0E] focus:outline-none">
                    </div>
                </div>
            </div>
            <div class="mt-5 flex justify-end gap-2">
                <button type="button" onclick="closeAddRecipeModal()" class="rounded-xl border border-[#DDD5CB] px-4 py-2 text-xs font-semibold text-[#1F1B18]">
                    Batal
                </button>
                <button type="button" onclick="closeAddRecipeModal(); showToast('Resep baru berhasil disimpan (simulasi dummy).')" class="rounded-xl bg-[#7A2E0E] px-4 py-2 text-xs font-semibold text-white hover:bg-[#64240A]">
                    Simpan Resep
                </button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const recipesData = @json($recipes);
    let activeRecipeId = recipesData[0]?.id ?? null;
    let activeCategory = 'Semua';

    function formatRupiah(amount) {
        return 'Rp ' + Math.round(amount).toLocaleString('id-ID');
    }

    function formatPct(pct) {
        return pct.toFixed(1).replace('.', ',') + '%';
    }

    function getActiveRecipe() {
        return recipesData.find(r => r.id === activeRecipeId) || recipesData[0];
    }

    function selectRecipe(id) {
        activeRecipeId = id;

        document.querySelectorAll('[data-recipe-card]').forEach(card => {
            const isSelected = card.dataset.recipeCard === id;
            card.classList.toggle('border-[#7A2E0E]', isSelected);
            card.classList.toggle('ring-1', isSelected);
            card.classList.toggle('ring-[#7A2E0E]/15', isSelected);
            card.classList.toggle('shadow-xs', isSelected);
            card.classList.toggle('border-[#EAE4DC]', !isSelected);
        });

        renderRecipeDetail();
    }

    function selectCategory(category) {
        activeCategory = category;

        document.querySelectorAll('.category-pill').forEach(pill => {
            const isSelected = pill.dataset.category === category;
            pill.classList.toggle('bg-[#7A2E0E]', isSelected);
            pill.classList.toggle('text-white', isSelected);
            pill.classList.toggle('border', !isSelected);
            pill.classList.toggle('border-[#DDD5CB]', !isSelected);
            pill.classList.toggle('bg-white', !isSelected);
            pill.classList.toggle('text-[#44403C]', !isSelected);
        });

        filterRecipes();
    }

    function filterRecipes() {
        const query = (document.getElementById('recipe-search')?.value || '').trim().toLowerCase();
        let visibleCount = 0;

        document.querySelectorAll('[data-recipe-card]').forEach(card => {
            const matchesCat = activeCategory === 'Semua' || card.dataset.category === activeCategory;
            const matchesQuery = !query || card.dataset.name.includes(query);
            const show = matchesCat && matchesQuery;
            card.classList.toggle('hidden', !show);
            if (show) visibleCount++;
        });

        document.getElementById('recipe-empty')?.classList.toggle('hidden', visibleCount > 0);
    }

    function adjustPrice(delta) {
        const recipe = getActiveRecipe();
        if (!recipe) return;

        const nextPrice = Math.max(recipe.hpp + 2000, recipe.price + delta);
        recipe.price = nextPrice;

        // Update left card summary
        const marginNominal = recipe.price - recipe.hpp;
        const marginPct = (marginNominal / recipe.price) * 100;
        const pctEl = document.querySelector(`[data-card-pct="${recipe.id}"]`);
        const subEl = document.querySelector(`[data-card-sub="${recipe.id}"]`);
        const marginEl = document.querySelector(`[data-card-margin="${recipe.id}"]`);
        if (pctEl) pctEl.textContent = formatPct(marginPct);
        if (subEl) subEl.textContent = `HPP ${formatRupiah(recipe.hpp)} • Jual ${formatRupiah(recipe.price)}`;
        if (marginEl) marginEl.textContent = `Margin ${formatRupiah(marginNominal)}`;

        renderRecipeDetail();
    }

    function renderRecipeDetail() {
        const r = getActiveRecipe();
        if (!r) return;

        const marginNominal = r.price - r.hpp;
        const marginPct = r.price > 0 ? (marginNominal / r.price) * 100 : 0;
        const isHealthy = marginPct >= 50;

        const visual = document.getElementById('detail-visual');
        visual.style.background = `linear-gradient(135deg, ${r.theme_bg}, ${r.theme_accent})`;
        document.getElementById('detail-visual-label').textContent = r.category_badge;

        document.getElementById('detail-category-badge').textContent = r.category_badge;

        const healthBadge = document.getElementById('detail-health-badge');
        healthBadge.textContent = `${isHealthy ? 'Margin Sehat' : 'Di Bawah Target'} ${formatPct(marginPct)}`;
        healthBadge.className = isHealthy
            ? 'rounded-full bg-[#DCFCE7] px-2.5 py-0.5 text-[11px] font-semibold text-[#15803D]'
            : 'rounded-full bg-[#FEF3C7] px-2.5 py-0.5 text-[11px] font-semibold text-[#A16207]';

        document.getElementById('detail-title').textContent = r.name;
        document.getElementById('detail-description').textContent = r.description;
        document.getElementById('detail-cook-time').textContent = r.cook_time;
        document.getElementById('detail-portion').textContent = r.portion;
        document.getElementById('detail-weekly-sales').textContent = r.weekly_sales;

        document.getElementById('detail-hpp').textContent = formatRupiah(r.hpp);
        document.getElementById('detail-price').textContent = formatRupiah(r.price);

        const marginBox = document.getElementById('detail-margin-box');
        const marginLabel = document.getElementById('detail-margin-label');
        const marginNominalEl = document.getElementById('detail-margin-nominal');
        const marginPctEl = document.getElementById('detail-margin-pct');

        marginNominalEl.textContent = formatRupiah(marginNominal);
        marginPctEl.textContent = `(${formatPct(marginPct)})`;

        if (isHealthy) {
            marginBox.className = 'rounded-xl bg-[#E3F5EA] p-4';
            marginLabel.className = 'text-xs font-medium text-[#15803D]';
            marginNominalEl.className = 'mt-1.5 text-xl font-bold tracking-tight text-[#15803D]';
            marginPctEl.className = 'mt-1 text-xs font-semibold text-[#15803D]';
        } else {
            marginBox.className = 'rounded-xl bg-[#FEF3C7] p-4';
            marginLabel.className = 'text-xs font-medium text-[#A16207]';
            marginNominalEl.className = 'mt-1.5 text-xl font-bold tracking-tight text-[#A16207]';
            marginPctEl.className = 'mt-1 text-xs font-semibold text-[#A16207]';
        }

        // AI Suggestions
        const aiCard = document.getElementById('detail-ai-card');
        aiCard.innerHTML = r.ai_suggestions.map(s => {
            const icon = s.type === 'promo'
                ? `<svg class="h-4 w-4 shrink-0 text-[#7A2E0E]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" /></svg>`
                : `<svg class="h-4 w-4 shrink-0 text-[#B45309]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" /></svg>`;

            const btnClass = s.button_style === 'solid'
                ? 'rounded-full bg-[#7A2E0E] px-4 py-1.5 text-xs font-semibold text-white transition hover:bg-[#64240A]'
                : 'rounded-full border border-[#DDD5CB] bg-white px-4 py-1.5 text-xs font-semibold text-[#1F1B18] transition hover:bg-[#FAF8F5]';

            return `
                <div class="flex flex-col gap-3 py-3.5 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-start gap-2.5">
                        <span class="mt-0.5">${icon}</span>
                        <div>
                            <div class="text-sm font-bold text-[#1F1B18]">${s.title}</div>
                            <div class="text-xs text-[#78716C]">${s.description}</div>
                        </div>
                    </div>
                    <button type="button" onclick="showToast('${s.title}: aksi diterapkan (dummy).')" class="shrink-0 ${btnClass}">
                        ${s.button_label}
                    </button>
                </div>
            `;
        }).join('');

        // Ingredients
        document.getElementById('detail-ingredient-count').textContent = `${r.ingredients.length} bahan`;
        document.getElementById('detail-ingredients-body').innerHTML = r.ingredients.map(ing => `
            <tr class="transition hover:bg-[#FAF8F5]/70">
                <td class="py-3.5 pr-4 font-medium text-[#1F1B18]">${ing.name}</td>
                <td class="px-4 py-3.5 text-xs text-[#78716C]">${ing.amount}</td>
                <td class="py-3.5 pl-4 text-right font-semibold tabular-nums text-[#1F1B18]">${formatRupiah(ing.cost)}</td>
            </tr>
        `).join('');

        // Steps
        document.getElementById('detail-steps-list').innerHTML = r.steps.map((step, i) => `
            <li class="flex items-start gap-3 rounded-xl bg-[#FAF8F5] p-3.5">
                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#7A2E0E] text-xs font-bold text-white">${i + 1}</span>
                <span class="leading-relaxed">${step}</span>
            </li>
        `).join('');
    }

    function switchDetailTab(tab) {
        const isIng = tab === 'ingredients';
        document.getElementById('tab-panel-ingredients').classList.toggle('hidden', !isIng);
        document.getElementById('tab-panel-steps').classList.toggle('hidden', isIng);

        const btnIng = document.getElementById('tab-btn-ingredients');
        const btnSteps = document.getElementById('tab-btn-steps');

        btnIng.className = isIng
            ? 'rounded-full bg-[#7A2E0E] px-4 py-1.5 text-xs font-semibold text-white transition'
            : 'rounded-full px-4 py-1.5 text-xs font-semibold text-[#57534E] transition hover:text-[#1F1B18]';

        btnSteps.className = !isIng
            ? 'rounded-full bg-[#7A2E0E] px-4 py-1.5 text-xs font-semibold text-white transition'
            : 'rounded-full px-4 py-1.5 text-xs font-semibold text-[#57534E] transition hover:text-[#1F1B18]';
    }

    function openAddRecipeModal() {
        const modal = document.getElementById('add-recipe-modal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeAddRecipeModal() {
        const modal = document.getElementById('add-recipe-modal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    document.addEventListener('DOMContentLoaded', renderRecipeDetail);
</script>
@endpush
