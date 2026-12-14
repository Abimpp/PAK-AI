@extends('layouts.app')

@section('title', 'Rekomendasi AI — SajiRasa Bistro')

@section('content')
    <!-- Top Header -->
    <header class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-[#1F1B18] sm:text-[26px]">
                Rekomendasi AI
            </h1>
            <p class="mt-0.5 text-sm text-[#78716C]">
                <span id="rec-pending-count">{{ $counts['Semua'] }}</span> saran menunggu, potensi hemat Rp 4,8 juta/bulan
            </p>
        </div>

        <button
            type="button"
            id="refresh-analysis-btn"
            onclick="refreshAnalysis()"
            class="inline-flex items-center justify-center rounded-full border border-[#DDD5CB] bg-white px-4 py-2 text-xs font-semibold text-[#1F1B18] shadow-2xs transition hover:bg-[#FAF8F5]"
        >
            Perbarui Analisis
        </button>
    </header>

    <!-- Category Filter Pills -->
    <div class="mb-5 flex flex-wrap gap-2" id="rec-filter-tabs">
        @foreach (['Semua', 'Harga', 'Promo', 'Bahan'] as $idx => $cat)
            <button
                type="button"
                data-rec-tab="{{ $cat }}"
                onclick="filterRecommendations('{{ $cat }}')"
                class="rec-tab rounded-full px-4 py-1.5 text-xs font-semibold transition {{ $idx === 0 ? 'bg-[#7A2E0E] text-white' : 'border border-[#DDD5CB] bg-white text-[#44403C] hover:bg-[#FAF8F5]' }}"
            >
                {{ $cat }} (<span data-tab-count="{{ $cat }}">{{ $counts[$cat] }}</span>)
            </button>
        @endforeach
    </div>

    <!-- Recommendation Cards List -->
    <div id="rec-list" class="space-y-3.5">
        @foreach ($recommendations as $index => $rec)
            @php
                $badgeClasses = match ($rec['badge_theme']) {
                    'emerald' => 'bg-[#DCFCE7] text-[#15803D]',
                    'amber' => 'bg-[#FEF3C7] text-[#A16207]',
                    'rose' => 'bg-[#FCE7E2] text-[#B43C25]',
                    default => 'bg-[#F3F4F6] text-[#374151]',
                };
            @endphp
            <article
                data-rec-card="{{ $rec['id'] }}"
                data-rec-category="{{ $rec['category'] }}"
                data-rec-index="{{ $index }}"
                class="rec-card flex flex-col justify-between gap-4 rounded-2xl border border-[#EAE4DC] bg-white p-5 shadow-2xs transition hover:shadow-sm sm:flex-row sm:items-center {{ $index >= 5 ? 'hidden' : '' }}"
            >
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span class="inline-block rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $badgeClasses }}">
                            {{ $rec['category'] }}
                        </span>
                        <h2 class="text-[15px] font-bold text-[#1F1B18]">{{ $rec['title'] }}</h2>
                    </div>

                    <p class="mt-2 text-sm font-semibold text-[#1F1B18]">{{ $rec['highlight'] }}</p>
                    <p class="mt-1 text-xs leading-relaxed text-[#78716C]">{{ $rec['description'] }}</p>
                </div>

                <div class="flex shrink-0 items-center gap-2">
                    <button
                        type="button"
                        data-dismiss-btn="{{ $rec['id'] }}"
                        onclick="dismissRecommendation('{{ $rec['id'] }}', '{{ addslashes($rec['title']) }}')"
                        class="rounded-full border border-[#DDD5CB] bg-white px-4 py-1.5 text-xs font-semibold text-[#44403C] transition hover:bg-[#FAF8F5]"
                    >
                        Abaikan
                    </button>
                    <button
                        type="button"
                        data-apply-btn="{{ $rec['id'] }}"
                        onclick="applyRecommendation('{{ $rec['id'] }}', '{{ addslashes($rec['title']) }}')"
                        class="rounded-full bg-[#7A2E0E] px-4 py-1.5 text-xs font-semibold text-white transition hover:bg-[#64240A]"
                    >
                        Terapkan
                    </button>
                </div>
            </article>
        @endforeach
    </div>

    <!-- Empty State -->
    <div id="rec-empty" class="hidden rounded-2xl border border-dashed border-[#DDD5CB] bg-white p-8 text-center text-sm text-[#78716C]">
        Tidak ada rekomendasi tersisa pada kategori ini.
    </div>

    <!-- Lihat Semua Button -->
    <div id="rec-show-all-wrap" class="mt-5 flex justify-center">
        <button
            type="button"
            id="rec-show-all-btn"
            onclick="toggleShowAll()"
            class="rounded-full border border-[#DDD5CB] bg-white px-5 py-2 text-xs font-semibold text-[#1F1B18] shadow-2xs transition hover:bg-[#FAF8F5]"
        >
            Lihat semua ({{ $counts['Semua'] }})
        </button>
    </div>

@endsection

@push('scripts')
<script>
    let activeRecTab = 'Semua';
    let showAll = false;

    function updateVisibilityAndCounts() {
        const cards = Array.from(document.querySelectorAll('.rec-card'));
        const pendingByCat = { Semua: 0, Harga: 0, Promo: 0, Bahan: 0 };

        cards.forEach(card => {
            if (card.dataset.status === 'dismissed') return;
            const cat = card.dataset.recCategory;
            if (card.dataset.status !== 'applied') {
                pendingByCat.Semua++;
                if (pendingByCat[cat] !== undefined) pendingByCat[cat]++;
            }
        });

        // Update tab counts & pending header/sidebar badge
        Object.keys(pendingByCat).forEach(cat => {
            const el = document.querySelector(`[data-tab-count="${cat}"]`);
            if (el) el.textContent = pendingByCat[cat];
        });
        document.getElementById('rec-pending-count').textContent = pendingByCat.Semua;
        const sidebarBadge = document.getElementById('sidebar-rec-badge');
        if (sidebarBadge) sidebarBadge.textContent = pendingByCat.Semua;

        // Filter visible cards
        const matching = cards.filter(card => {
            if (card.dataset.status === 'dismissed') return false;
            return activeRecTab === 'Semua' || card.dataset.recCategory === activeRecTab;
        });

        cards.forEach(c => c.classList.add('hidden'));

        const limit = (activeRecTab === 'Semua' && !showAll) ? 5 : matching.length;
        matching.slice(0, limit).forEach(c => c.classList.remove('hidden'));

        document.getElementById('rec-empty').classList.toggle('hidden', matching.length > 0);

        const showAllWrap = document.getElementById('rec-show-all-wrap');
        const showAllBtn = document.getElementById('rec-show-all-btn');
        if (activeRecTab === 'Semua' && matching.length > 5) {
            showAllWrap.classList.remove('hidden');
            showAllBtn.textContent = showAll ? 'Tampilkan lebih sedikit' : `Lihat semua (${matching.length})`;
        } else {
            showAllWrap.classList.add('hidden');
        }
    }

    function filterRecommendations(category) {
        activeRecTab = category;

        document.querySelectorAll('.rec-tab').forEach(tab => {
            const isSelected = tab.dataset.recTab === category;
            tab.classList.toggle('bg-[#7A2E0E]', isSelected);
            tab.classList.toggle('text-white', isSelected);
            tab.classList.toggle('border', !isSelected);
            tab.classList.toggle('border-[#DDD5CB]', !isSelected);
            tab.classList.toggle('bg-white', !isSelected);
            tab.classList.toggle('text-[#44403C]', !isSelected);
        });

        updateVisibilityAndCounts();
    }

    function toggleShowAll() {
        showAll = !showAll;
        updateVisibilityAndCounts();
    }

    function applyRecommendation(id, title) {
        const card = document.querySelector(`[data-rec-card="${id}"]`);
        const applyBtn = document.querySelector(`[data-apply-btn="${id}"]`);
        const dismissBtn = document.querySelector(`[data-dismiss-btn="${id}"]`);
        if (!card || card.dataset.status === 'applied') return;

        card.dataset.status = 'applied';
        card.classList.add('border-[#BBF7D0]', 'bg-[#F0FDF4]/60');

        if (applyBtn) {
            applyBtn.textContent = 'Diterapkan';
            applyBtn.classList.remove('bg-[#7A2E0E]', 'hover:bg-[#64240A]');
            applyBtn.classList.add('bg-[#15803D]', 'cursor-default');
        }
        if (dismissBtn) {
            dismissBtn.classList.add('hidden');
        }

        updateVisibilityAndCounts();
        showToast(`"${title}" berhasil diterapkan (dummy).`);
    }

    function dismissRecommendation(id, title) {
        const card = document.querySelector(`[data-rec-card="${id}"]`);
        if (!card) return;
        card.dataset.status = 'dismissed';
        updateVisibilityAndCounts();
        showToast(`"${title}" diabaikan.`);
    }

    function refreshAnalysis() {
        const btn = document.getElementById('refresh-analysis-btn');
        btn.textContent = 'Menganalisis...';
        btn.disabled = true;
        setTimeout(() => {
            btn.textContent = 'Perbarui Analisis';
            btn.disabled = false;
            showToast('Analisis AI diperbarui berdasarkan data stok & penjualan terbaru (dummy).');
        }, 600);
    }
</script>
@endpush
