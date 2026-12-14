<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard — SajiRasa Bistro')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#FAF8F5] text-[#1F1B18] antialiased">
    <div class="flex min-h-screen">
        <!-- Mobile Sidebar Backdrop -->
        <div id="sidebar-backdrop" class="fixed inset-0 z-30 hidden bg-black/30 lg:hidden" onclick="toggleSidebar(false)"></div>

        <!-- Sidebar -->
        <aside id="app-sidebar" class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col justify-between border-r border-[#EAE4DC] bg-[#F5F1EC] px-4 py-6 transition-transform duration-200 lg:static lg:translate-x-0">
            <div>
                <!-- Brand -->
                <div class="mb-7 flex items-center gap-3 px-2">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#7A2E0E] text-white shadow-xs">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z" />
                        </svg>
                    </div>
                    <div>
                        <div class="text-[15px] font-bold leading-tight text-[#1F1B18]">SajiRasa Bistro</div>
                        <div class="text-xs text-[#78716C]">Restoran &amp; Kafe AI</div>
                    </div>
                </div>

                <!-- Navigation -->
                <nav class="space-y-1.5" aria-label="Navigasi utama">
                    @php
                        $isDashboard = request()->routeIs('dashboard');
                        $isRecipes = request()->routeIs('recipes.*');
                        $isRecommendations = request()->routeIs('recommendations.*');
                        $isStocks = request()->routeIs('stocks.*');
                        $isPromos = request()->routeIs('promos.*');
                        $isReports = request()->routeIs('reports.*');
                    @endphp
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm transition {{ $isDashboard ? 'bg-[#7A2E0E] font-semibold text-white shadow-xs' : 'font-medium text-[#44403C] hover:bg-[#EDE7DF]' }}">
                        <svg class="h-4 w-4 shrink-0 {{ $isDashboard ? 'text-white' : 'text-[#78716C]' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 5a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM14 5a1 1 0 011-1h4a1 1 0 011 1v2a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1v-4zM14 13a1 1 0 011-1h4a1 1 0 011 1v6a1 1 0 01-1 1h-4a1 1 0 01-1-1v-6z" />
                        </svg>
                        <span>Dashboard</span>
                    </a>

                    <a href="{{ route('recipes.index') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm transition {{ $isRecipes ? 'bg-[#7A2E0E] font-semibold text-white shadow-xs' : 'font-medium text-[#44403C] hover:bg-[#EDE7DF]' }}">
                        <svg class="h-4 w-4 shrink-0 {{ $isRecipes ? 'text-white' : 'text-[#78716C]' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                        </svg>
                        <span>Buku Resep &amp; HPP</span>
                    </a>

                    <a href="{{ route('recommendations.index') }}" class="flex items-center justify-between rounded-xl px-3.5 py-2.5 text-sm transition {{ $isRecommendations ? 'bg-[#7A2E0E] font-semibold text-white shadow-xs' : 'font-medium text-[#44403C] hover:bg-[#EDE7DF]' }}">
                        <span class="flex items-center gap-3">
                            <svg class="h-4 w-4 shrink-0 {{ $isRecommendations ? 'text-white' : 'text-[#78716C]' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
                            </svg>
                            <span>Rekomendasi AI</span>
                        </span>
                        <span id="sidebar-rec-badge" class="inline-flex h-5 min-w-5 items-center justify-center rounded-full px-1.5 text-[11px] font-semibold {{ $isRecommendations ? 'bg-white/20 text-white' : 'bg-[#7A2E0E] text-white' }}">{{ $isRecommendations ? '9' : '4' }}</span>
                    </a>

                    <a href="{{ route('stocks.index') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm transition {{ $isStocks ? 'bg-[#7A2E0E] font-semibold text-white shadow-xs' : 'font-medium text-[#44403C] hover:bg-[#EDE7DF]' }}">
                        <svg class="h-4 w-4 shrink-0 {{ $isStocks ? 'text-white' : 'text-[#78716C]' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                        </svg>
                        <span>Stok &amp; Belanja</span>
                    </a>

                    <a href="{{ route('promos.index') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm transition {{ $isPromos ? 'bg-[#7A2E0E] font-semibold text-white shadow-xs' : 'font-medium text-[#44403C] hover:bg-[#EDE7DF]' }}">
                        <svg class="h-4 w-4 shrink-0 {{ $isPromos ? 'text-white' : 'text-[#78716C]' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                        </svg>
                        <span>Promo &amp; Bundling</span>
                    </a>

                    <a href="{{ route('reports.margin') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm transition {{ $isReports ? 'bg-[#7A2E0E] font-semibold text-white shadow-xs' : 'font-medium text-[#44403C] hover:bg-[#EDE7DF]' }}">
                        <svg class="h-4 w-4 shrink-0 {{ $isReports ? 'text-white' : 'text-[#78716C]' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                        </svg>
                        <span>Laporan Margin</span>
                    </a>
                </nav>
            </div>

            <!-- Sidebar Footer Assistant Card -->
            <div class="mt-6 rounded-2xl border border-[#E6DFD6] bg-white/80 p-4">
                <div class="mb-1.5 flex items-center gap-1.5 text-xs font-semibold text-[#1F1B18]">
                    <span class="inline-flex h-4 w-4 items-center justify-center rounded-full bg-[#FEF3C7] text-[#B45309]">
                        <svg class="h-3 w-3" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M11 3a1 1 0 10-2 0v1a1 1 0 102 0V3zM15.657 5.757a1 1 0 00-1.414-1.414l-.707.707a1 1 0 001.414 1.414l.707-.707zM18 10a1 1 0 01-1 1h-1a1 1 0 110-2h1a1 1 0 011 1zM5.05 6.464A1 1 0 106.464 5.05l-.707-.707a1 1 0 00-1.414 1.414l.707.707zM5 10a1 1 0 01-1 1H3a1 1 0 110-2h1a1 1 0 011 1zM8 16v-1h4v1a2 2 0 11-4 0zM12 14c.015-.34.208-.646.477-.859a4 4 0 10-4.954 0c.27.213.462.519.476.859h4.002z"/>
                        </svg>
                    </span>
                    <span>Asisten AI Dapur</span>
                </div>
                <p class="text-xs leading-relaxed text-[#78716C]">
                    2 bahan baku mengalami kenaikan harga minggu ini. Cek saran substitusi pada resep terkait.
                </p>
            </div>
        </aside>

        <!-- Main Content -->
        <div class="flex min-w-0 flex-1 flex-col">
            <!-- Mobile Header Bar -->
            <div class="flex items-center justify-between border-b border-[#EAE4DC] bg-[#F5F1EC] px-4 py-3 lg:hidden">
                <div class="flex items-center gap-2.5">
                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#7A2E0E] text-white">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z" />
                        </svg>
                    </div>
                    <span class="text-sm font-bold text-[#1F1B18]">SajiRasa Bistro</span>
                </div>
                <button type="button" onclick="toggleSidebar(true)" class="rounded-lg border border-[#DDD5CB] bg-white p-2 text-[#44403C]">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
            </div>

            <main class="mx-auto w-full max-w-[1200px] flex-1 px-5 py-7 sm:px-8 lg:px-10">
                @yield('content')
            </main>
        </div>
    </div>

    @php
        $aiContextKey = match (true) {
            request()->routeIs('recipes.*') => 'recipes',
            request()->routeIs('recommendations.*') => 'recommendations',
            request()->routeIs('stocks.*') => 'stocks',
            request()->routeIs('promos.*') => 'promos',
            request()->routeIs('reports.*') => 'reports',
            default => 'dashboard',
        };
    @endphp

    <!-- Floating Action Button: Tanya AI -->
    <button
        type="button"
        id="floating-ai-btn"
        onclick="openAiDrawer()"
        class="fixed bottom-6 right-6 z-30 inline-flex items-center gap-2 rounded-full bg-[#7A2E0E] px-5 py-3 text-sm font-semibold text-white shadow-lg transition hover:bg-[#64240A]"
    >
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
        </svg>
        <span>Tanya AI</span>
    </button>

    <!-- Right-Side AI Assistant Drawer -->
    <div id="ai-drawer-backdrop" class="fixed inset-0 z-40 hidden bg-black/15 transition-opacity" onclick="closeAiDrawer()"></div>
    <aside
        id="ai-drawer"
        aria-label="Asisten AI SajiRasa"
        class="fixed inset-y-0 right-0 z-50 flex w-full max-w-[360px] translate-x-full flex-col border-l border-[#EAE4DC] bg-white shadow-2xl transition-transform duration-200"
    >
        <!-- Drawer Header -->
        <div class="flex items-center justify-between border-b border-[#EAE4DC] px-4 py-3.5">
            <div class="flex items-center gap-2.5">
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#7A2E0E] text-white">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z" />
                    </svg>
                </div>
                <div>
                    <div class="text-sm font-bold leading-tight text-[#1F1B18]">Asisten AI SajiRasa</div>
                    <div id="ai-drawer-context" class="text-[11px] text-[#78716C]">Konteks: Dashboard</div>
                </div>
            </div>
            <button
                type="button"
                onclick="closeAiDrawer()"
                aria-label="Tutup Asisten AI"
                class="rounded-lg p-1.5 text-[#78716C] transition hover:bg-[#FAF8F5] hover:text-[#1F1B18]"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <!-- Drawer Messages -->
        <div id="ai-drawer-messages" class="flex-1 space-y-3 overflow-y-auto p-4">
            <!-- Populated by JS -->
        </div>

        <!-- Drawer Footer: Quick Chips & Input -->
        <div class="border-t border-[#EAE4DC] bg-white p-3.5">
            <div id="ai-drawer-chips" class="mb-2.5 flex flex-wrap gap-1.5">
                <!-- Populated by JS -->
            </div>

            <form onsubmit="submitAiMessage(event)" class="flex items-center gap-2">
                <input
                    id="ai-drawer-input"
                    type="text"
                    placeholder="Tanya soal margin atau operasional..."
                    class="min-w-0 flex-1 rounded-full border border-[#EAE4DC] bg-[#F7F4F0] px-3.5 py-2 text-xs text-[#1F1B18] placeholder-[#A8A29E] focus:border-[#7A2E0E] focus:bg-white focus:outline-none"
                >
                <button
                    type="submit"
                    aria-label="Kirim pesan"
                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#7A2E0E] text-white transition hover:bg-[#64240A]"
                >
                    <svg class="h-3.5 w-3.5 translate-x-px" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M10.894 2.553a1 1 0 00-1.788 0l-7 14a1 1 0 001.169 1.409l5-1.429A1 1 0 009 15.571V11a1 1 0 112 0v4.571a1 1 0 00.725.962l5 1.428a1 1 0 001.17-1.408l-7-14z" />
                    </svg>
                </button>
            </form>
        </div>
    </aside>

    <!-- Toast Notification -->
    <div id="toast" class="pointer-events-none fixed bottom-20 right-6 z-50 hidden translate-y-2 rounded-xl border border-[#EAE4DC] bg-[#1F1B18] px-4 py-2.5 text-sm font-medium text-white shadow-lg transition-all duration-200">
        <span id="toast-message"></span>
    </div>

    <script>
        const aiPageContextKey = @json($aiContextKey);
        const aiContextConfigs = {
            dashboard: {
                label: 'Dashboard',
                greeting: 'Selamat pagi! Ada 3 saran prioritas hari ini. Omzet sementara Rp 8,45 juta (+12% dari kemarin). Mau saya jelaskan saran mana yang paling berdampak?',
                placeholder: 'Tanya soal ringkasan hari ini...',
                chips: [
                    { label: 'Prioritas paling berdampak?', reply: 'Penyesuaian harga Salmon Mentai Rice Bowl (Rp 72.000 → Rp 78.000) memberi dampak tercepat karena langsung menaikkan margin dari 40,0% ke 44,6%.' },
                    { label: 'Kondisi stok hari ini?', reply: 'Fillet Salmon tersisa 2,4 kg (menipis) dan Keju Mascarpone 1,8 kg (kedaluwarsa 4 hari lagi). Disarankan segera buat PO untuk salmon.' },
                ],
            },
            recipes: {
                label: 'Buku Resep & HPP',
                greeting: 'Saya memantau 4 resep aktif. Salmon Mentai Rice Bowl saat ini memiliki margin 44,2% (di bawah target 50%). Ingin simulasi penyesuaian harga atau bahan?',
                placeholder: 'Tanya soal resep atau HPP...',
                chips: [
                    { label: 'Cara turunkan HPP Rendang?', reply: 'Ganti santan dengan pemasok Mitra Tani (18% lebih murah) untuk menghemat Rp 600/porsi, sehingga HPP turun dari Rp 32.500 ke Rp 31.900.' },
                    { label: 'Menu margin tertinggi?', reply: 'Es Kopi Susu Gula Aren memiliki margin tertinggi yaitu 67,7% (Rp 16.930/gelas) dengan HPP Rp 8.070.' },
                ],
            },
            recommendations: {
                label: 'Rekomendasi AI',
                greeting: 'Ada 9 saran AI menunggu dengan potensi penghematan Rp 4,8 juta/bulan. Ingin saya urutkan berdasarkan dampak tercepat?',
                placeholder: 'Tanya soal rekomendasi AI...',
                chips: [
                    { label: 'Saran dampak terbesar?', reply: 'Mix Salmon Fillet & Belly (hemat Rp 4.800/porsi) dan Kemasan Susu 2L (hemat Rp 650/gelas) menyumbang lebih dari 55% total potensi penghematan bulanan.' },
                    { label: 'Kenapa perlu bundling pagi?', reply: 'Bundling Kopi Gula Aren + Matcha membantu menghabiskan stok keju mascarpone H-4 sekaligus menaikkan transaksi jam 08.00–11.00.' },
                ],
            },
            stocks: {
                label: 'Stok & Belanja',
                greeting: '2 bahan baku perlu perhatian: Fillet Salmon menipis (2,4 kg) dan Keju Mascarpone mendekati kedaluwarsa (H-4). Mau buatkan draf PO?',
                placeholder: 'Tanya soal stok atau pemasok...',
                chips: [
                    { label: 'Kenapa harga salmon naik?', reply: 'Harga Fillet Salmon Norwegia naik +14% dalam 30 hari terakhir menjadi Rp 290.000/kg akibat pasokan impor yang ketat.' },
                    { label: 'Rekomendasi pemasok santan?', reply: 'Pemasok Mitra Tani menawarkan Santan Kelapa Kental Rp 23.000/lt (-18% lebih hemat dibanding pemasok sebelumnya).' },
                ],
            },
            promos: {
                label: 'Promo & Bundling',
                greeting: 'Saat ini ada 2 promo aktif di POS dan 2 draf AI siap tayang. Mau saya rekomendasikan bundling untuk jam sepi?',
                placeholder: 'Tanya soal promo atau bundling...',
                chips: [
                    { label: 'Bundling terbaik jam sepi?', reply: 'Paket Sore Santai (Kopi Aren + Matcha Rp 58.000) diproyeksikan menaikkan order jam 14.00–17.00 sebesar +22% dengan margin sehat 54,8%.' },
                    { label: 'Batas aman diskon bundling?', reply: 'Pastikan margin kotor gabungan tetap di atas 50%. Untuk Rendang + Es Kopi Aren, harga minimal aman adalah Rp 81.200.' },
                ],
            },
            reports: {
                label: 'Laporan Margin',
                greeting: 'Margin kotor bulan ini <strong>55,4%</strong> (Rp 119 juta), sudah di atas target 50%. Ingin analisis menu penyumbang laba terbesar?',
                placeholder: 'Tanya soal laporan margin atau omzet...',
                chips: [
                    { label: 'Penyumbang laba terbesar?', reply: 'Es Kopi Susu Gula Aren menyumbang margin kotor terbesar bulan ini (Rp 8.668.160 dari 512 gelas terjual, margin 67,7%).' },
                    { label: 'Kenapa Salmon < 50%?', reply: 'Margin Salmon Mentai Rice Bowl turun ke 44,2% karena kenaikan harga fillet salmon +14%. Naikkan harga ke Rp 78.000 atau gunakan mix fillet & belly.' },
                ],
            },
        };

        let aiMessagesInitialized = false;

        function initAiDrawer() {
            if (aiMessagesInitialized) return;
            aiMessagesInitialized = true;

            const cfg = aiContextConfigs[aiPageContextKey] || aiContextConfigs.dashboard;
            document.getElementById('ai-drawer-context').textContent = `Konteks: ${cfg.label}`;
            document.getElementById('ai-drawer-input').placeholder = cfg.placeholder;

            appendAiMessage(cfg.greeting);

            const chipsEl = document.getElementById('ai-drawer-chips');
            chipsEl.innerHTML = cfg.chips.map((c, idx) => `
                <button
                    type="button"
                    onclick="triggerQuickChip(${idx})"
                    class="rounded-full border border-[#DDD5CB] bg-white px-2.5 py-1 text-[11px] font-medium text-[#44403C] transition hover:border-[#7A2E0E] hover:text-[#7A2E0E]"
                >
                    ${c.label}
                </button>
            `).join('');
        }

        function appendAiMessage(htmlText) {
            const container = document.getElementById('ai-drawer-messages');
            const wrapper = document.createElement('div');
            wrapper.className = 'flex items-start gap-2';
            wrapper.innerHTML = `
                <span class="mt-2 shrink-0 text-[#7A2E0E]">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
                    </svg>
                </span>
                <div class="rounded-2xl border border-[#EAE4DC] bg-white px-3.5 py-2.5 text-xs leading-relaxed text-[#44403C] shadow-2xs">
                    ${htmlText}
                </div>
            `;
            container.appendChild(wrapper);
            container.scrollTop = container.scrollHeight;
        }

        function appendUserMessage(text) {
            const container = document.getElementById('ai-drawer-messages');
            const wrapper = document.createElement('div');
            wrapper.className = 'flex justify-end';
            const bubble = document.createElement('div');
            bubble.className = 'max-w-[85%] rounded-2xl bg-[#7A2E0E] px-3.5 py-2.5 text-xs leading-relaxed text-white';
            bubble.textContent = text;
            wrapper.appendChild(bubble);
            container.appendChild(wrapper);
            container.scrollTop = container.scrollHeight;
        }

        function triggerQuickChip(index) {
            const cfg = aiContextConfigs[aiPageContextKey] || aiContextConfigs.dashboard;
            const chip = cfg.chips[index];
            if (!chip) return;
            appendUserMessage(chip.label);
            setTimeout(() => appendAiMessage(chip.reply), 250);
        }

        function submitAiMessage(e) {
            e.preventDefault();
            const input = document.getElementById('ai-drawer-input');
            const text = input.value.trim();
            if (!text) return;
            input.value = '';
            appendUserMessage(text);

            const cfg = aiContextConfigs[aiPageContextKey] || aiContextConfigs.dashboard;
            setTimeout(() => {
                appendAiMessage(`Simulasi analisis untuk <strong>${cfg.label}</strong>: "${text}" — data operasional saat ini menunjukkan performa margin sehat di atas target 50%.`);
            }, 300);
        }

        function openAiDrawer() {
            initAiDrawer();
            document.getElementById('ai-drawer').classList.remove('translate-x-full');
            document.getElementById('ai-drawer-backdrop').classList.remove('hidden');
            document.getElementById('floating-ai-btn').classList.add('hidden');
        }

        function closeAiDrawer() {
            document.getElementById('ai-drawer').classList.add('translate-x-full');
            document.getElementById('ai-drawer-backdrop').classList.add('hidden');
            document.getElementById('floating-ai-btn').classList.remove('hidden');
        }

        function toggleSidebar(open) {
            const sidebar = document.getElementById('app-sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');
            if (open) {
                sidebar.classList.remove('-translate-x-full');
                backdrop.classList.remove('hidden');
            } else {
                sidebar.classList.add('-translate-x-full');
                backdrop.classList.add('hidden');
            }
        }

        let toastTimer = null;
        function showToast(message) {
            const toast = document.getElementById('toast');
            const msgEl = document.getElementById('toast-message');
            msgEl.textContent = message;
            toast.classList.remove('hidden', 'translate-y-2', 'opacity-0');
            clearTimeout(toastTimer);
            toastTimer = setTimeout(() => {
                toast.classList.add('hidden');
            }, 3000);
        }

        function showDummyNotice(menuName) {
            showToast(`Halaman "${menuName}" masih berupa dummy preview.`);
        }
    </script>
    @stack('scripts')
</body>
</html>
