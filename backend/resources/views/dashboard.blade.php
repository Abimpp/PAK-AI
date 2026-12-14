@extends('layouts.app')

@section('title', 'Dashboard — SajiRasa Bistro')

@section('content')
    <!-- Top Header -->
    <header class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-[#1F1B18] sm:text-[26px]">
                Selamat pagi, ada <span id="priority-count">{{ count($priorities) }}</span> saran prioritas
            </h1>
            <p class="mt-0.5 text-sm text-[#78716C]">Ringkasan operasional hari ini</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('recipes.index') }}" class="inline-flex items-center justify-center rounded-xl border border-[#DDD5CB] bg-white px-4 py-2.5 text-sm font-semibold text-[#1F1B18] shadow-2xs transition hover:bg-[#FAF8F5]">
                Buka Buku Resep
            </a>
            <a href="{{ route('recommendations.index') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#7A2E0E] px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-[#64240A]">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
                </svg>
                <span>Semua Saran AI</span>
            </a>
        </div>
    </header>

    <!-- Prioritas AI Hari Ini -->
    <section class="mb-6 rounded-2xl border border-[#EED5CA] bg-[#FAECE6] p-5 sm:p-6">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <svg class="h-5 w-5 text-[#7A2E0E]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
                </svg>
                <h2 class="text-base font-bold text-[#1F1B18]">Prioritas AI Hari Ini</h2>
            </div>
            <span id="priority-badge-count" class="inline-flex items-center rounded-full bg-[#7A2E0E] px-3 py-1 text-xs font-semibold text-white">
                {{ count($priorities) }} aksi siap diterapkan
            </span>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            @foreach ($priorities as $item)
                @php
                    $badgeClasses = match ($item['badge_theme']) {
                        'rose' => 'bg-[#FCE7E2] text-[#B43C25]',
                        'amber' => 'bg-[#FEF3C7] text-[#A16207]',
                        'emerald' => 'bg-[#DCFCE7] text-[#15803D]',
                        default => 'bg-[#F3F4F6] text-[#374151]',
                    };
                @endphp
                <article class="flex flex-col justify-between rounded-xl border border-[#EAE4DC] bg-white p-5 shadow-2xs transition hover:shadow-sm">
                    <div>
                        <span class="inline-block rounded-full px-2.5 py-0.5 text-[10px] font-bold tracking-wider uppercase {{ $badgeClasses }}">
                            {{ $item['badge'] }}
                        </span>
                        <h3 class="mt-3 text-[15px] font-bold text-[#1F1B18]">{{ $item['title'] }}</h3>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight text-[#7A2E0E]">{{ $item['highlight'] }}</p>
                        <p class="mt-2 text-xs leading-relaxed text-[#78716C]">{{ $item['description'] }}</p>
                    </div>

                    <div class="mt-5 flex items-center gap-2">
                        <button
                            type="button"
                            data-action-btn="{{ $item['id'] }}"
                            data-done-label="{{ $item['action_done_label'] }}"
                            onclick="applyPriority(this, '{{ addslashes($item['title']) }}')"
                            class="inline-flex items-center justify-center rounded-full bg-[#7A2E0E] px-4 py-1.5 text-xs font-semibold text-white transition hover:bg-[#64240A]"
                        >
                            {{ $item['action_label'] }}
                        </button>
                        <button
                            type="button"
                            onclick="openReasonModal('{{ addslashes($item['title']) }}', '{{ addslashes($item['reason']) }}')"
                            class="inline-flex items-center justify-center rounded-full border border-[#DDD5CB] bg-white px-4 py-1.5 text-xs font-semibold text-[#1F1B18] transition hover:bg-[#FAF8F5]"
                        >
                            Lihat alasan
                        </button>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    <!-- KPI Strip -->
    <section class="mb-6 rounded-2xl border border-[#EAE4DC] bg-white shadow-2xs">
        <div class="grid grid-cols-1 divide-y divide-[#EAE4DC] sm:grid-cols-2 sm:divide-y-0 lg:grid-cols-4 lg:divide-x">
            @foreach ($kpis as $kpi)
                <div class="p-5 sm:px-6 sm:py-5">
                    <div class="text-xs font-medium text-[#78716C]">{{ $kpi['label'] }}</div>
                    <div class="mt-1.5 text-2xl font-bold tracking-tight text-[#1F1B18]">{{ $kpi['value'] }}</div>
                    <div class="mt-1 text-xs text-[#78716C]">{{ $kpi['subtext'] }}</div>
                </div>
            @endforeach
        </div>
    </section>

    <!-- Bottom Grid: Menu Terlaris & Stok Perlu Perhatian -->
    <section class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <!-- Menu Terlaris Hari Ini -->
        <div class="rounded-2xl border border-[#EAE4DC] bg-white p-6 shadow-2xs lg:col-span-2">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-lg font-bold text-[#1F1B18]">Menu terlaris hari ini</h2>
                <a href="{{ route('recipes.index') }}" class="text-xs font-semibold text-[#7A2E0E] transition hover:underline">
                    Lihat semua resep →
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[480px] border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-[#EAE4DC] bg-[#FAF8F5] text-xs font-medium text-[#78716C]">
                            <th class="rounded-l-lg px-3.5 py-2.5 font-medium">Menu</th>
                            <th class="px-3.5 py-2.5 text-right font-medium">Terjual</th>
                            <th class="px-3.5 py-2.5 text-right font-medium">Harga</th>
                            <th class="rounded-r-lg px-3.5 py-2.5 text-left font-medium">Margin</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F0EBE4]">
                        @foreach ($topMenus as $menu)
                            @php
                                $statusPill = $menu['status_theme'] === 'emerald'
                                    ? 'bg-[#DCFCE7] text-[#15803D]'
                                    : 'bg-[#FEF3C7] text-[#A16207]';
                            @endphp
                            <tr class="transition hover:bg-[#FAF8F5]/70">
                                <td class="px-3.5 py-3.5 font-medium text-[#1F1B18]">{{ $menu['name'] }}</td>
                                <td class="px-3.5 py-3.5 text-right tabular-nums text-[#44403C]">{{ $menu['sold'] }}</td>
                                <td class="px-3.5 py-3.5 text-right tabular-nums text-[#44403C]">{{ $menu['price'] }}</td>
                                <td class="px-3.5 py-3.5">
                                    <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $statusPill }}">
                                        {{ $menu['margin'] }} • {{ $menu['status'] }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Stok Perlu Perhatian -->
        <div class="flex flex-col justify-between rounded-2xl border border-[#EAE4DC] bg-white p-6 shadow-2xs">
            <div>
                <h2 class="mb-4 text-lg font-bold text-[#1F1B18]">Stok perlu perhatian</h2>
                <div class="divide-y divide-[#F0EBE4]">
                    @foreach ($stockAlerts as $stock)
                        <div class="py-3.5 first:pt-0 last:pb-0">
                            <div class="text-sm font-semibold text-[#1F1B18]">{{ $stock['name'] }}</div>
                            <div class="mt-0.5 text-xs font-medium text-[#B4533C]">{{ $stock['detail'] }}</div>
                        </div>
                    @endforeach
                </div>
            </div>

            <button type="button" onclick="openShoppingModal()" class="mt-6 w-full rounded-full border border-[#DDD5CB] bg-white px-4 py-2.5 text-xs font-semibold text-[#1F1B18] transition hover:bg-[#FAF8F5]">
                Buat daftar belanja
            </button>
        </div>
    </section>

    <!-- Modal: Lihat Alasan -->
    <div id="reason-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/40 p-4">
        <div class="w-full max-w-md rounded-2xl border border-[#EAE4DC] bg-white p-6 shadow-xl">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#7A2E0E]">Analisis Asisten AI</span>
                    <h3 id="reason-modal-title" class="mt-1 text-lg font-bold text-[#1F1B18]"></h3>
                </div>
                <button type="button" onclick="closeModal('reason-modal')" class="rounded-lg p-1 text-[#78716C] hover:bg-[#FAF8F5]">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <p id="reason-modal-body" class="mt-3 text-sm leading-relaxed text-[#44403C]"></p>
            <div class="mt-5 flex justify-end">
                <button type="button" onclick="closeModal('reason-modal')" class="rounded-xl bg-[#7A2E0E] px-4 py-2 text-xs font-semibold text-white hover:bg-[#64240A]">
                    Mengerti
                </button>
            </div>
        </div>
    </div>

    <!-- Modal: Daftar Belanja Dummy -->
    <div id="shopping-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/40 p-4">
        <div class="w-full max-w-md rounded-2xl border border-[#EAE4DC] bg-white p-6 shadow-xl">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#7A2E0E]">Draf Otomatis</span>
                    <h3 class="mt-1 text-lg font-bold text-[#1F1B18]">Daftar Belanja Bahan</h3>
                </div>
                <button type="button" onclick="closeModal('shopping-modal')" class="rounded-lg p-1 text-[#78716C] hover:bg-[#FAF8F5]">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <div class="mt-4 space-y-3">
                @foreach ($stockAlerts as $stock)
                    <div class="flex items-center justify-between rounded-xl border border-[#EAE4DC] bg-[#FAF8F5] px-4 py-3">
                        <div>
                            <div class="text-sm font-semibold text-[#1F1B18]">{{ $stock['name'] }}</div>
                            <div class="text-xs text-[#78716C]">Pemasok: {{ $stock['supplier'] }}</div>
                        </div>
                        <span class="rounded-full bg-[#FAECE6] px-3 py-1 text-xs font-bold text-[#7A2E0E]">{{ $stock['suggested_qty'] }}</span>
                    </div>
                @endforeach
            </div>
            <div class="mt-5 flex justify-end gap-2">
                <button type="button" onclick="closeModal('shopping-modal')" class="rounded-xl border border-[#DDD5CB] px-4 py-2 text-xs font-semibold text-[#1F1B18]">
                    Tutup
                </button>
                <button type="button" onclick="closeModal('shopping-modal'); showToast('Draf daftar belanja disalin ke clipboard (dummy).')" class="rounded-xl bg-[#7A2E0E] px-4 py-2 text-xs font-semibold text-white hover:bg-[#64240A]">
                    Salin Daftar
                </button>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
<script>
    function applyPriority(btn, title) {
        if (btn.dataset.applied === 'true') return;
        btn.dataset.applied = 'true';
        btn.textContent = btn.dataset.doneLabel || 'Diterapkan';
        btn.classList.remove('bg-[#7A2E0E]', 'hover:bg-[#64240A]');
        btn.classList.add('bg-[#15803D]', 'cursor-default');

        const remaining = document.querySelectorAll('[data-action-btn]:not([data-applied="true"])').length;
        const badge = document.getElementById('priority-badge-count');
        const countEl = document.getElementById('priority-count');
        if (badge) {
            badge.textContent = remaining > 0 ? `${remaining} aksi siap diterapkan` : 'Semua aksi diterapkan';
        }
        if (countEl) {
            countEl.textContent = remaining;
        }
        showToast(`"${title}" berhasil ${btn.dataset.doneLabel.toLowerCase()} (dummy).`);
    }

    function openReasonModal(title, reason) {
        document.getElementById('reason-modal-title').textContent = title;
        document.getElementById('reason-modal-body').textContent = reason;
        const modal = document.getElementById('reason-modal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function openShoppingModal() {
        const modal = document.getElementById('shopping-modal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeModal(id) {
        const modal = document.getElementById(id);
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
</script>
@endpush
