@extends('layouts.app')

@section('title', 'Stok & Belanja — SajiRasa Bistro')

@section('content')
    <!-- Top Header -->
    <header class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-[#1F1B18] sm:text-[26px]">
                Stok &amp; Belanja
            </h1>
            <p class="mt-0.5 text-sm text-[#78716C]">
                2 bahan perlu dipesan hari ini, 1 mendekati kedaluwarsa (H-4)
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <button
                type="button"
                onclick="showToast('Membandingkan harga 4 pemasok aktif (dummy).')"
                class="inline-flex items-center justify-center rounded-full border border-[#DDD5CB] bg-white px-4 py-2 text-xs font-semibold text-[#1F1B18] shadow-2xs transition hover:bg-[#FAF8F5]"
            >
                Cek Harga Pemasok
            </button>
            <button
                type="button"
                onclick="submitPurchaseOrder()"
                class="inline-flex items-center justify-center gap-2 rounded-full bg-[#7A2E0E] px-4 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-[#64240A]"
            >
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                </svg>
                <span>Kirim PO Belanja</span>
            </button>
        </div>
    </header>

    <!-- Filter Pills & Search Bar -->
    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-wrap gap-2" id="stock-filter-tabs">
            <button type="button" data-stock-tab="all" onclick="filterStocks('all')" class="stock-tab rounded-full bg-[#7A2E0E] px-4 py-1.5 text-xs font-semibold text-white transition">
                Semua ({{ $counts['all'] }})
            </button>
            <button type="button" data-stock-tab="perlu_beli" onclick="filterStocks('perlu_beli')" class="stock-tab rounded-full border border-[#DDD5CB] bg-white px-4 py-1.5 text-xs font-semibold text-[#44403C] transition hover:bg-[#FAF8F5]">
                Perlu Beli ({{ $counts['perlu_beli'] }})
            </button>
            <button type="button" data-stock-tab="kedaluwarsa" onclick="filterStocks('kedaluwarsa')" class="stock-tab rounded-full border border-[#DDD5CB] bg-white px-4 py-1.5 text-xs font-semibold text-[#44403C] transition hover:bg-[#FAF8F5]">
                Kedaluwarsa Dekat ({{ $counts['kedaluwarsa'] }})
            </button>
            <button type="button" data-stock-tab="aman" onclick="filterStocks('aman')" class="stock-tab rounded-full border border-[#DDD5CB] bg-white px-4 py-1.5 text-xs font-semibold text-[#44403C] transition hover:bg-[#FAF8F5]">
                Aman ({{ $counts['aman'] }})
            </button>
        </div>

        <div class="relative w-full sm:w-64">
            <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-[#78716C]">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z" />
                </svg>
            </span>
            <input
                id="stock-search"
                type="text"
                placeholder="Cari bahan atau pemasok..."
                oninput="applyStockFilters()"
                class="w-full rounded-full border border-[#EAE4DC] bg-white py-2 pl-10 pr-4 text-xs text-[#1F1B18] placeholder-[#A8A29E] shadow-2xs focus:border-[#7A2E0E] focus:outline-none"
            >
        </div>
    </div>

    <!-- 2-Column Content Grid -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:items-start">
        <!-- Left Column: Stock Table -->
        <section class="rounded-2xl border border-[#EAE4DC] bg-white shadow-2xs lg:col-span-8">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[580px] border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-[#EAE4DC] bg-[#FAF8F5] text-xs font-medium text-[#78716C]">
                            <th class="rounded-tl-2xl px-5 py-3.5 font-medium">Bahan Baku</th>
                            <th class="px-4 py-3.5 font-medium">Sisa Stok</th>
                            <th class="px-4 py-3.5 font-medium">Harga / Satuan</th>
                            <th class="rounded-tr-2xl px-5 py-3.5 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="stock-table-body" class="divide-y divide-[#F0EBE4]">
                        @foreach ($stocks as $stock)
                            @php
                                $badgeClasses = match ($stock['status_theme']) {
                                    'amber' => 'bg-[#FEF3C7] text-[#A16207]',
                                    'rose' => 'bg-[#FCE7E2] text-[#B43C25]',
                                    'emerald' => 'bg-[#DCFCE7] text-[#15803D]',
                                    default => 'bg-[#F3F4F6] text-[#374151]',
                                };
                                $trendClasses = match ($stock['price_trend']) {
                                    'up' => 'text-[#DC2626]',
                                    'down' => 'text-[#15803D]',
                                    default => 'text-[#78716C]',
                                };
                            @endphp
                            <tr
                                class="stock-row transition hover:bg-[#FAF8F5]/70"
                                data-group="{{ $stock['filter_group'] }}"
                                data-search="{{ strtolower($stock['name'] . ' ' . $stock['supplier']) }}"
                            >
                                <td class="px-5 py-3.5">
                                    <div class="font-bold text-[#1F1B18]">{{ $stock['name'] }}</div>
                                    <div class="mt-0.5 text-xs text-[#78716C]">{{ $stock['supplier'] }}</div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="font-semibold text-[#1F1B18]">{{ $stock['remaining'] }}</div>
                                    <span class="mt-1 inline-block rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $badgeClasses }}">
                                        {{ $stock['status_label'] }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="font-semibold text-[#1F1B18]">
                                        Rp {{ number_format($stock['price'], 0, ',', '.') }}/{{ $stock['unit'] }}
                                    </div>
                                    <div class="mt-0.5 text-xs font-medium {{ $trendClasses }}">
                                        {{ $stock['price_change'] }}
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <button
                                        type="button"
                                        onclick="addToCart('{{ $stock['id'] }}')"
                                        class="rounded-full border border-[#DDD5CB] bg-white px-3.5 py-1.5 text-xs font-semibold text-[#1F1B18] transition hover:border-[#7A2E0E] hover:text-[#7A2E0E]"
                                    >
                                        + Pesan
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div id="stock-empty" class="hidden p-8 text-center text-xs text-[#78716C]">
                Tidak ada bahan baku yang cocok dengan filter Anda.
            </div>
        </section>

        <!-- Right Column: Daftar Belanja & Tren Harga -->
        <aside class="space-y-5 lg:col-span-4">
            <!-- Card 1: Daftar Belanja -->
            <div class="rounded-2xl border border-[#EAE4DC] bg-white p-5 shadow-2xs">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-base font-bold text-[#1F1B18]">Daftar Belanja</h2>
                    <span id="cart-count-badge" class="rounded-full bg-[#FAECE6] px-2.5 py-0.5 text-[11px] font-semibold text-[#7A2E0E]">
                        {{ count($initialCart) }} item
                    </span>
                </div>

                <div id="cart-items-list" class="divide-y divide-[#F0EBE4]">
                    <!-- Populated by JS -->
                </div>

                <div id="cart-empty" class="hidden py-5 text-center text-xs text-[#78716C]">
                    Daftar belanja kosong. Klik <strong>+ Pesan</strong> pada tabel untuk menambahkan bahan.
                </div>

                <div class="mt-4 border-t border-[#EAE4DC] pt-4">
                    <div class="flex items-center justify-between">
                        <span class="text-xs text-[#78716C]">Estimasi Total</span>
                        <span id="cart-total" class="text-lg font-bold tracking-tight text-[#1F1B18]">Rp 1.726.000</span>
                    </div>

                    <button
                        type="button"
                        onclick="submitPurchaseOrder()"
                        class="mt-4 w-full rounded-full bg-[#7A2E0E] px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-[#64240A]"
                    >
                        Kirim PO ke Pemasok
                    </button>
                </div>
            </div>

            <!-- Card 2: Tren Harga (30 Hari) -->
            <div class="rounded-2xl border border-[#EAE4DC] bg-white p-5 shadow-2xs">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-base font-bold text-[#1F1B18]">Tren Harga (30 Hari)</h2>
                    <span class="text-[11px] font-medium text-[#78716C]">Dampak HPP</span>
                </div>

                <div class="rounded-xl bg-[#FAF8F5] p-3.5">
                    <svg viewBox="0 0 260 110" class="h-28 w-full overflow-visible" aria-label="Grafik tren harga 30 hari">
                        <!-- Horizontal grid lines -->
                        <line x1="10" y1="22" x2="250" y2="22" stroke="#E8E2DA" stroke-width="1" />
                        <line x1="10" y1="52" x2="250" y2="52" stroke="#E8E2DA" stroke-width="1" />
                        <line x1="10" y1="82" x2="250" y2="82" stroke="#E8E2DA" stroke-width="1" />

                        <!-- Neutral baseline -->
                        <polyline fill="none" stroke="#B6ADA3" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                            points="15,52 92,50 170,51 245,49" />

                        <!-- Santan Mitra Tani (-18%) -->
                        <polyline fill="none" stroke="#15803D" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                            points="15,38 92,43 170,58 245,68" />

                        <!-- Fillet Salmon (+14%) -->
                        <polyline fill="none" stroke="#B91C1C" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"
                            points="15,64 92,54 170,38 245,25" />

                        <!-- X-Axis Labels -->
                        <text x="15" y="102" fill="#78716C" font-size="9" font-family="inherit">Minggu 1</text>
                        <text x="82" y="102" fill="#78716C" font-size="9" font-family="inherit">Minggu 2</text>
                        <text x="152" y="102" fill="#78716C" font-size="9" font-family="inherit">Minggu 3</text>
                        <text x="215" y="102" fill="#78716C" font-size="9" font-family="inherit">Hari Ini</text>
                    </svg>
                </div>

                <div class="mt-3.5 space-y-2 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-[#57534E]">Fillet Salmon Norwegia</span>
                        <span class="font-bold text-[#DC2626]">+14%</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-[#57534E]">Santan Mitra Tani</span>
                        <span class="font-bold text-[#15803D]">-18%</span>
                    </div>
                </div>
            </div>
        </aside>
    </div>

@endsection

@push('scripts')
<script>
    const stocksData = @json($stocks);
    let cartItems = @json($initialCart);
    let activeStockTab = 'all';

    function formatRupiah(amount) {
        return 'Rp ' + Math.round(amount).toLocaleString('id-ID');
    }

    function filterStocks(tab) {
        activeStockTab = tab;

        document.querySelectorAll('.stock-tab').forEach(btn => {
            const isSelected = btn.dataset.stockTab === tab;
            btn.classList.toggle('bg-[#7A2E0E]', isSelected);
            btn.classList.toggle('text-white', isSelected);
            btn.classList.toggle('border', !isSelected);
            btn.classList.toggle('border-[#DDD5CB]', !isSelected);
            btn.classList.toggle('bg-white', !isSelected);
            btn.classList.toggle('text-[#44403C]', !isSelected);
        });

        applyStockFilters();
    }

    function applyStockFilters() {
        const query = (document.getElementById('stock-search')?.value || '').trim().toLowerCase();
        let visible = 0;

        document.querySelectorAll('.stock-row').forEach(row => {
            const matchesGroup = activeStockTab === 'all' || row.dataset.group === activeStockTab;
            const matchesSearch = !query || row.dataset.search.includes(query);
            const show = matchesGroup && matchesSearch;
            row.classList.toggle('hidden', !show);
            if (show) visible++;
        });

        document.getElementById('stock-empty')?.classList.toggle('hidden', visible > 0);
    }

    function addToCart(stockId) {
        const stock = stocksData.find(s => s.id === stockId);
        if (!stock) return;

        const existing = cartItems.find(item => item.id === stockId);
        if (existing) {
            existing.qty += stock.default_order_qty;
        } else {
            cartItems.push({
                id: stock.id,
                name: stock.name,
                qty: stock.default_order_qty,
                unit: stock.unit,
                price: stock.price,
            });
        }

        renderCart();
        showToast(`${stock.name} (+${stock.default_order_qty} ${stock.unit}) ditambahkan ke Daftar Belanja.`);
    }

    function removeFromCart(stockId) {
        cartItems = cartItems.filter(item => item.id !== stockId);
        renderCart();
    }

    function renderCart() {
        const listEl = document.getElementById('cart-items-list');
        const emptyEl = document.getElementById('cart-empty');
        const countBadge = document.getElementById('cart-count-badge');
        const totalEl = document.getElementById('cart-total');

        countBadge.textContent = `${cartItems.length} item`;

        if (cartItems.length === 0) {
            listEl.innerHTML = '';
            emptyEl.classList.remove('hidden');
            totalEl.textContent = 'Rp 0';
            return;
        }

        emptyEl.classList.add('hidden');
        let total = 0;

        listEl.innerHTML = cartItems.map(item => {
            const subtotal = item.qty * item.price;
            total += subtotal;
            return `
                <div class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                    <div class="min-w-0">
                        <div class="truncate text-sm font-semibold text-[#1F1B18]">${item.name}</div>
                        <div class="mt-0.5 text-xs text-[#78716C]">${item.qty} ${item.unit} • ${formatRupiah(subtotal)}</div>
                    </div>
                    <button
                        type="button"
                        onclick="removeFromCart('${item.id}')"
                        title="Hapus item"
                        class="rounded-lg p-1 text-[#78716C] transition hover:bg-[#FAF8F5] hover:text-[#1F1B18]"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            `;
        }).join('');

        totalEl.textContent = formatRupiah(total);
    }

    function submitPurchaseOrder() {
        if (cartItems.length === 0) {
            showToast('Daftar belanja masih kosong. Tambahkan bahan terlebih dahulu.');
            return;
        }
        showToast(`PO untuk ${cartItems.length} item berhasil dikirim ke pemasok (dummy).`);
    }

    document.addEventListener('DOMContentLoaded', renderCart);
</script>
@endpush
