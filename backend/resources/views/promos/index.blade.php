@extends('layouts.app')

@section('title', 'Promo & Bundling — SajiRasa Bistro')

@section('content')
    <!-- Top Header -->
    <header class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-[#1F1B18] sm:text-[26px]">
            Promo &amp; Bundling
        </h1>
        <p class="mt-0.5 text-sm text-[#78716C]">
            <span id="promo-active-count">2</span> promo aktif di kasir POS, <span id="promo-draft-count">2</span> draf dari rekomendasi AI
        </p>
    </header>

    <!-- Filter Tabs -->
    <div class="mb-5 flex flex-wrap gap-2" id="promo-filter-tabs">
        <button type="button" data-promo-tab="all" onclick="filterPromos('all')" class="promo-tab rounded-full bg-[#7A2E0E] px-4 py-1.5 text-xs font-semibold text-white transition">
            Semua (<span id="tab-count-all">4</span>)
        </button>
        <button type="button" data-promo-tab="active" onclick="filterPromos('active')" class="promo-tab rounded-full border border-[#DDD5CB] bg-white px-4 py-1.5 text-xs font-semibold text-[#44403C] transition hover:bg-[#FAF8F5]">
            Aktif di POS (<span id="tab-count-active">2</span>)
        </button>
        <button type="button" data-promo-tab="draft" onclick="filterPromos('draft')" class="promo-tab rounded-full border border-[#DDD5CB] bg-white px-4 py-1.5 text-xs font-semibold text-[#44403C] transition hover:bg-[#FAF8F5]">
            Draf AI (<span id="tab-count-draft">2</span>)
        </button>
    </div>

    <!-- 2-Column Content Grid -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:items-start">
        <!-- Left Column: Promo Cards -->
        <section class="space-y-3.5 lg:col-span-8">
            <div id="promo-list" class="space-y-3.5">
                <!-- Populated by JS -->
            </div>

            <div id="promo-empty" class="hidden rounded-2xl border border-dashed border-[#DDD5CB] bg-white p-8 text-center text-sm text-[#78716C]">
                Belum ada promo pada kategori ini.
            </div>
        </section>

        <!-- Right Column: Simulasi Bundling -->
        <aside class="rounded-2xl border border-[#EAE4DC] bg-white p-5 shadow-2xs lg:col-span-4">
            <div class="flex items-center gap-2">
                <span class="flex h-6 w-6 items-center justify-center rounded-md bg-[#7A2E0E] text-white">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                    </svg>
                </span>
                <h2 class="text-base font-bold text-[#1F1B18]">Simulasi Bundling</h2>
            </div>

            <p class="mt-2 text-xs leading-relaxed text-[#78716C]">
                Uji kombinasi dua menu dan pastikan margin kotor tetap di atas target 50% sebelum tayang di kasir.
            </p>

            <div class="mt-4 space-y-3.5">
                <div>
                    <label for="sim-main-menu" class="block text-xs font-semibold text-[#1F1B18]">Menu Utama / Pertama</label>
                    <select id="sim-main-menu" onchange="updateSimulation()" class="mt-1.5 w-full rounded-xl border border-[#DDD5CB] bg-white px-3 py-2 text-xs font-medium text-[#1F1B18] focus:border-[#7A2E0E] focus:outline-none">
                        @foreach ($mainMenus as $m)
                            <option value="{{ $m['id'] }}">{{ $m['name'] }}</option>
                        @endforeach
                    </select>
                    <div id="sim-main-meta" class="mt-1 text-[11px] text-[#78716C]">HPP Rp 32.500 • Normal Rp 68.000</div>
                </div>

                <div>
                    <label for="sim-side-menu" class="block text-xs font-semibold text-[#1F1B18]">Menu Pendamping / Minuman</label>
                    <select id="sim-side-menu" onchange="updateSimulation()" class="mt-1.5 w-full rounded-xl border border-[#DDD5CB] bg-white px-3 py-2 text-xs font-medium text-[#1F1B18] focus:border-[#7A2E0E] focus:outline-none">
                        @foreach ($sideMenus as $s)
                            <option value="{{ $s['id'] }}">{{ $s['name'] }}</option>
                        @endforeach
                    </select>
                    <div id="sim-side-meta" class="mt-1 text-[11px] text-[#78716C]">HPP Rp 8.070 • Normal Rp 25.000</div>
                </div>

                <div>
                    <label for="sim-bundle-price" class="block text-xs font-semibold text-[#1F1B18]">Harga Paket Bundling (Rp)</label>
                    <input
                        id="sim-bundle-price"
                        type="number"
                        min="1000"
                        step="1000"
                        value="84000"
                        oninput="updateSimulation()"
                        class="mt-1.5 w-full rounded-xl border border-[#EAE4DC] bg-[#F5F1EC] px-3.5 py-2 text-sm font-bold text-[#1F1B18] focus:border-[#7A2E0E] focus:bg-white focus:outline-none"
                    >
                </div>
            </div>

            <!-- Simulation Result Box -->
            <div id="sim-result-box" class="mt-4 rounded-xl bg-[#E3F5EA] p-4">
                <div class="space-y-1.5 text-xs">
                    <div class="flex items-center justify-between text-[#15803D]">
                        <span>Harga Normal</span>
                        <span id="sim-normal-price" class="font-medium tabular-nums">Rp 93.000</span>
                    </div>
                    <div class="flex items-center justify-between text-[#15803D]">
                        <span>Diskon Paket</span>
                        <span id="sim-discount" class="font-medium tabular-nums">Rp 9.000 (9,7%)</span>
                    </div>
                    <div class="flex items-center justify-between text-[#15803D]">
                        <span>HPP Gabungan</span>
                        <span id="sim-hpp-total" class="font-medium tabular-nums">Rp 40.570</span>
                    </div>
                </div>

                <div class="mt-3 flex items-center justify-between border-t border-[#BBF7D0] pt-2.5">
                    <span id="sim-margin-label" class="text-xs font-bold text-[#15803D]">Margin<br>Kotor</span>
                    <span id="sim-margin-result" class="text-base font-bold tracking-tight text-[#15803D]">Rp 43.430 (51,7%)</span>
                </div>
            </div>

            <div class="mt-4 grid grid-cols-2 gap-2.5">
                <button
                    type="button"
                    onclick="saveSimulatedPromo('draft')"
                    class="rounded-full border border-[#DDD5CB] bg-white px-4 py-2 text-xs font-semibold text-[#1F1B18] transition hover:bg-[#FAF8F5]"
                >
                    Simpan draf
                </button>
                <button
                    type="button"
                    onclick="saveSimulatedPromo('active')"
                    class="rounded-full bg-[#7A2E0E] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#64240A]"
                >
                    Aktifkan
                </button>
            </div>
        </aside>
    </div>

@endsection

@push('scripts')
<script>
    let promosData = @json($promos);
    const mainMenusData = @json($mainMenus);
    const sideMenusData = @json($sideMenus);
    let activePromoTab = 'all';

    function formatRupiah(amount) {
        return 'Rp ' + Math.round(amount).toLocaleString('id-ID');
    }

    function formatPct(pct) {
        return pct.toFixed(1).replace('.', ',') + '%';
    }

    function filterPromos(tab) {
        activePromoTab = tab;

        document.querySelectorAll('.promo-tab').forEach(btn => {
            const isSelected = btn.dataset.promoTab === tab;
            btn.classList.toggle('bg-[#7A2E0E]', isSelected);
            btn.classList.toggle('text-white', isSelected);
            btn.classList.toggle('border', !isSelected);
            btn.classList.toggle('border-[#DDD5CB]', !isSelected);
            btn.classList.toggle('bg-white', !isSelected);
            btn.classList.toggle('text-[#44403C]', !isSelected);
        });

        renderPromos();
    }

    function togglePromoStatus(id) {
        const promo = promosData.find(p => p.id === id);
        if (!promo) return;

        const nextStatus = promo.status === 'active' ? 'draft' : 'active';
        promo.status = nextStatus;
        renderPromos();

        showToast(
            nextStatus === 'active'
                ? `"${promo.title}" diaktifkan di kasir POS (dummy).`
                : `"${promo.title}" dinonaktifkan dan dipindah ke draf.`
        );
    }

    function renderPromos() {
        const activeCount = promosData.filter(p => p.status === 'active').length;
        const draftCount = promosData.filter(p => p.status === 'draft').length;

        document.getElementById('promo-active-count').textContent = activeCount;
        document.getElementById('promo-draft-count').textContent = draftCount;
        document.getElementById('tab-count-all').textContent = promosData.length;
        document.getElementById('tab-count-active').textContent = activeCount;
        document.getElementById('tab-count-draft').textContent = draftCount;

        const filtered = promosData.filter(p => activePromoTab === 'all' || p.status === activePromoTab);
        const listEl = document.getElementById('promo-list');
        const emptyEl = document.getElementById('promo-empty');

        emptyEl.classList.toggle('hidden', filtered.length > 0);

        listEl.innerHTML = filtered.map(p => {
            const isActive = p.status === 'active';
            const badgeClass = isActive
                ? 'bg-[#DCFCE7] text-[#15803D]'
                : 'bg-[#FEF3C7] text-[#A16207]';
            const badgeLabel = isActive ? 'Aktif di POS' : 'Draf AI';
            const btnClass = isActive
                ? 'rounded-full border border-[#DDD5CB] bg-white px-4 py-1.5 text-xs font-semibold text-[#1F1B18] transition hover:bg-[#FAF8F5]'
                : 'rounded-full bg-[#7A2E0E] px-4 py-1.5 text-xs font-semibold text-white transition hover:bg-[#64240A]';
            const btnLabel = isActive ? 'Nonaktifkan' : 'Aktifkan di POS';
            const marginHealthy = p.margin_pct >= 50;
            const marginTextClass = marginHealthy ? 'text-[#15803D]' : 'text-[#A16207]';
            const marginStatus = marginHealthy ? 'sehat' : 'di bawah target';

            return `
                <article class="flex flex-col justify-between gap-4 rounded-2xl border border-[#EAE4DC] bg-white p-4 shadow-2xs transition hover:shadow-sm sm:flex-row sm:items-center sm:p-5">
                    <div class="flex items-start gap-4">
                        <div
                            class="flex h-16 w-16 shrink-0 items-center justify-center rounded-xl text-white shadow-2xs"
                            style="background: linear-gradient(135deg, ${p.theme_bg}, ${p.theme_accent});"
                        >
                            <svg class="h-7 w-7 opacity-90" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                            </svg>
                        </div>

                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold ${badgeClass}">${badgeLabel}</span>
                                <span class="text-xs text-[#78716C]">${p.schedule}</span>
                            </div>

                            <h3 class="mt-1.5 text-[15px] font-bold text-[#1F1B18]">${p.title}</h3>

                            <div class="mt-1 flex items-center gap-1.5 text-sm">
                                <span class="text-[#A8A29E] line-through">${formatRupiah(p.normal_price)}</span>
                                <span class="text-[#78716C]">→</span>
                                <span class="font-bold text-[#1F1B18]">${formatRupiah(p.bundle_price)}</span>
                            </div>

                            <div class="mt-1 text-xs font-semibold ${marginTextClass}">
                                Margin ${formatRupiah(p.margin_nominal)} (${formatPct(p.margin_pct)} • ${marginStatus})
                            </div>

                            <p class="mt-1.5 text-xs leading-relaxed text-[#78716C]">${p.description}</p>
                        </div>
                    </div>

                    <div class="shrink-0 self-start sm:self-center">
                        <button type="button" onclick="togglePromoStatus('${p.id}')" class="${btnClass}">
                            ${btnLabel}
                        </button>
                    </div>
                </article>
            `;
        }).join('');
    }

    function getSimulationValues() {
        const mainId = document.getElementById('sim-main-menu').value;
        const sideId = document.getElementById('sim-side-menu').value;
        const bundlePrice = Math.max(0, Number(document.getElementById('sim-bundle-price').value) || 0);

        const main = mainMenusData.find(m => m.id === mainId) || mainMenusData[0];
        const side = sideMenusData.find(s => s.id === sideId) || sideMenusData[0];

        const normalTotal = main.price + side.price;
        const hppTotal = main.hpp + side.hpp;
        const discountNominal = Math.max(0, normalTotal - bundlePrice);
        const discountPct = normalTotal > 0 ? (discountNominal / normalTotal) * 100 : 0;
        const marginNominal = bundlePrice - hppTotal;
        const marginPct = bundlePrice > 0 ? (marginNominal / bundlePrice) * 100 : 0;

        return { main, side, bundlePrice, normalTotal, hppTotal, discountNominal, discountPct, marginNominal, marginPct };
    }

    function updateSimulation() {
        const sim = getSimulationValues();

        document.getElementById('sim-main-meta').textContent = `HPP ${formatRupiah(sim.main.hpp)} • Normal ${formatRupiah(sim.main.price)}`;
        document.getElementById('sim-side-meta').textContent = `HPP ${formatRupiah(sim.side.hpp)} • Normal ${formatRupiah(sim.side.price)}`;

        document.getElementById('sim-normal-price').textContent = formatRupiah(sim.normalTotal);
        document.getElementById('sim-discount').textContent = `${formatRupiah(sim.discountNominal)} (${formatPct(sim.discountPct)})`;
        document.getElementById('sim-hpp-total').textContent = formatRupiah(sim.hppTotal);
        document.getElementById('sim-margin-result').textContent = `${formatRupiah(sim.marginNominal)} (${formatPct(sim.marginPct)})`;

        const isHealthy = sim.marginPct >= 50;
        const box = document.getElementById('sim-result-box');
        box.className = isHealthy ? 'mt-4 rounded-xl bg-[#E3F5EA] p-4' : 'mt-4 rounded-xl bg-[#FEF3C7] p-4';

        const colorClass = isHealthy ? 'text-[#15803D]' : 'text-[#A16207]';
        box.querySelectorAll('span').forEach(el => {
            el.classList.remove('text-[#15803D]', 'text-[#A16207]');
            el.classList.add(colorClass);
        });
    }

    function saveSimulatedPromo(targetStatus) {
        const sim = getSimulationValues();
        const newPromo = {
            id: 'promo-' + Date.now(),
            title: `${sim.main.name} + ${sim.side.name}`,
            status: targetStatus,
            schedule: 'Simulasi Bundling Custom',
            normal_price: sim.normalTotal,
            bundle_price: sim.bundlePrice,
            margin_nominal: sim.marginNominal,
            margin_pct: sim.marginPct,
            description: `Hemat ${formatRupiah(sim.discountNominal)} (${formatPct(sim.discountPct)}) • Dibuat dari Simulasi Bundling.`,
            theme_bg: '#7A2E0E',
            theme_accent: '#D97706',
        };

        promosData.unshift(newPromo);
        renderPromos();

        showToast(
            targetStatus === 'active'
                ? `Paket "${newPromo.title}" diaktifkan di POS (dummy).`
                : `Paket "${newPromo.title}" disimpan sebagai draf.`
        );
    }

    document.addEventListener('DOMContentLoaded', () => {
        renderPromos();
        updateSimulation();
    });
</script>
@endpush
