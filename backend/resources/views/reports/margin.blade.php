@extends('layouts.app')

@section('title', 'Laporan Margin — SajiRasa Bistro')

@section('content')
    <!-- Top Header -->
    <header class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-[#1F1B18] sm:text-[26px]">
                Laporan Margin
            </h1>
            <p class="mt-0.5 text-sm text-[#78716C]">
                Rekap omzet, HPP bahan, margin kotor per menu, dan penghematan dari saran AI
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <!-- Period Switcher -->
            <div class="inline-flex items-center rounded-full border border-[#DDD5CB] bg-white p-1 shadow-2xs">
                <button
                    type="button"
                    data-period-btn="7days"
                    onclick="switchPeriod('7days')"
                    class="period-btn rounded-full px-3.5 py-1 text-xs font-semibold text-[#57534E] transition hover:text-[#1F1B18]"
                >
                    7 Hari
                </button>
                <button
                    type="button"
                    data-period-btn="month"
                    onclick="switchPeriod('month')"
                    class="period-btn rounded-full bg-[#7A2E0E] px-3.5 py-1 text-xs font-semibold text-white transition"
                >
                    Bulan Ini
                </button>
            </div>

            <button
                type="button"
                onclick="showToast('Ringkasan Laporan Margin berhasil diekspor (dummy PDF/CSV).')"
                class="inline-flex items-center justify-center rounded-full border border-[#DDD5CB] bg-white px-4 py-2 text-xs font-semibold text-[#1F1B18] shadow-2xs transition hover:bg-[#FAF8F5]"
            >
                Ekspor Ringkasan
            </button>
        </div>
    </header>

    <!-- KPI Summary Strip -->
    <section class="mb-6 rounded-2xl border border-[#EAE4DC] bg-white shadow-2xs">
        <div id="margin-kpis" class="grid grid-cols-1 divide-y divide-[#EAE4DC] sm:grid-cols-2 sm:divide-y-0 lg:grid-cols-4 lg:divide-x">
            <!-- Populated by JS -->
        </div>
    </section>

    <!-- 2-Column Content Grid -->
    <section class="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:items-start">
        <!-- Left Column: Rincian Margin per Menu -->
        <div class="rounded-2xl border border-[#EAE4DC] bg-white p-6 shadow-2xs lg:col-span-8">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-lg font-bold text-[#1F1B18]">Rincian margin per menu</h2>
                <a href="{{ route('recipes.index') }}" class="text-xs font-semibold text-[#7A2E0E] transition hover:underline">
                    Buka Buku Resep →
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[540px] border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-[#EAE4DC] bg-[#FAF8F5] text-xs font-medium text-[#78716C]">
                            <th class="rounded-l-lg px-3.5 py-2.5 font-medium">Menu</th>
                            <th class="px-3.5 py-2.5 text-right font-medium">Terjual</th>
                            <th class="px-3.5 py-2.5 text-right font-medium">Total HPP</th>
                            <th class="px-3.5 py-2.5 text-right font-medium">Margin Kotor</th>
                            <th class="rounded-r-lg px-3.5 py-2.5 text-left font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody id="margin-menu-body" class="divide-y divide-[#F0EBE4]">
                        <!-- Populated by JS -->
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Right Column: Dampak Saran AI -->
        <aside class="rounded-2xl border border-[#EAE4DC] bg-white p-6 shadow-2xs lg:col-span-4">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-base font-bold text-[#1F1B18]">Dampak Saran AI</h2>
                <span id="impact-count-badge" class="rounded-full bg-[#DCFCE7] px-2.5 py-0.5 text-[11px] font-semibold text-[#15803D]">
                    5 dipakai
                </span>
            </div>

            <div id="impact-list" class="divide-y divide-[#F0EBE4]">
                <!-- Populated by JS -->
            </div>

            <div class="mt-4 flex items-center justify-between border-t border-[#EAE4DC] pt-4">
                <span id="impact-total-label" class="text-xs font-medium text-[#78716C]">Total dampak bulan ini</span>
                <span id="impact-total-value" class="text-base font-bold tracking-tight text-[#15803D]">Rp 3.150.000</span>
            </div>
        </aside>
    </section>

@endsection

@push('scripts')
<script>
    const reportPeriods = @json($periods);
    let activePeriod = 'month';

    function switchPeriod(periodKey) {
        activePeriod = periodKey;

        document.querySelectorAll('.period-btn').forEach(btn => {
            const isSelected = btn.dataset.periodBtn === periodKey;
            btn.className = isSelected
                ? 'period-btn rounded-full bg-[#7A2E0E] px-3.5 py-1 text-xs font-semibold text-white transition'
                : 'period-btn rounded-full px-3.5 py-1 text-xs font-semibold text-[#57534E] transition hover:text-[#1F1B18]';
        });

        renderReport();
    }

    function renderReport() {
        const data = reportPeriods[activePeriod] || reportPeriods.month;

        // KPIs
        document.getElementById('margin-kpis').innerHTML = data.kpis.map(k => `
            <div class="p-5 sm:px-6 sm:py-5">
                <div class="text-xs font-medium text-[#78716C]">${k.label}</div>
                <div class="mt-1.5 text-2xl font-bold tracking-tight text-[#1F1B18]">${k.value}</div>
                <div class="mt-1 text-xs font-medium ${k.subtext_class}">${k.subtext}</div>
            </div>
        `).join('');

        // Menu Table
        document.getElementById('margin-menu-body').innerHTML = data.menus.map(m => {
            const pillClass = m.status_theme === 'emerald'
                ? 'bg-[#DCFCE7] text-[#15803D]'
                : 'bg-[#FEF3C7] text-[#A16207]';
            return `
                <tr class="transition hover:bg-[#FAF8F5]/70">
                    <td class="px-3.5 py-3.5 font-medium text-[#1F1B18]">${m.name}</td>
                    <td class="px-3.5 py-3.5 text-right tabular-nums text-[#44403C]">${m.sold}</td>
                    <td class="px-3.5 py-3.5 text-right tabular-nums text-[#44403C]">${m.total_hpp}</td>
                    <td class="px-3.5 py-3.5 text-right font-semibold tabular-nums text-[#1F1B18]">${m.gross_margin}</td>
                    <td class="px-3.5 py-3.5">
                        <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[11px] font-semibold ${pillClass}">
                            ${m.margin_pct} • ${m.status}
                        </span>
                    </td>
                </tr>
            `;
        }).join('');

        // AI Impacts
        document.getElementById('impact-count-badge').textContent = data.impact_count;
        document.getElementById('impact-list').innerHTML = data.ai_impacts.map(item => `
            <div class="flex items-start justify-between gap-3 py-3 first:pt-0 last:pb-0">
                <div class="min-w-0">
                    <div class="truncate text-sm font-semibold text-[#1F1B18]">${item.title}</div>
                    <div class="mt-0.5 text-xs text-[#78716C]">${item.sub}</div>
                </div>
                <span class="shrink-0 text-xs font-bold tabular-nums text-[#15803D]">${item.amount}</span>
            </div>
        `).join('');

        document.getElementById('impact-total-label').textContent = data.impact_label;
        document.getElementById('impact-total-value').textContent = data.impact_total;
    }

    document.addEventListener('DOMContentLoaded', renderReport);
</script>
@endpush
