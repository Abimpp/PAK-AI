@props([
    'user' => null,
    'restaurant' => null,
    'pendingAiCount' => 0,
])

@php
    $ownerName = $user?->name ?? 'Beni';
    $ownerInitial = mb_strtoupper(mb_substr(trim($ownerName), 0, 1));
    $restaurantName = $restaurant?->name ?? 'Restoran UMKM';

    $navItems = [
        [
            'label' => 'Dashboard',
            'icon' => 'dashboard',
            'href' => route('dashboard'),
            'active' => request()->routeIs('dashboard'),
        ],
        [
            'label' => 'Kasir (POS)',
            'icon' => 'pos',
            'href' => route('pos.index'),
            'active' => request()->routeIs('pos.*'),
        ],
        [
            'label' => 'Riwayat & Arus Kas',
            'icon' => 'cashflow',
            'href' => route('transactions.index'),
            'active' => request()->routeIs('transactions.*', 'cashflow.*'),
        ],
        [
            'label' => 'Produk & Bahan',
            'icon' => 'products',
            'href' => route('products.index'),
            'active' => request()->routeIs('products.*', 'ingredients.*'),
        ],
        [
            'label' => 'Asisten AI',
            'icon' => 'sparkles',
            'href' => route('ai.bundling'),
            'active' => request()->routeIs('ai.bundling', 'ai.ingredients', 'ai.strategy'),
            'badge' => $pendingAiCount > 0 ? $pendingAiCount : null,
        ],
        [
            'label' => 'AI Chatbot',
            'icon' => 'chat',
            'href' => route('ai.chat'),
            'active' => request()->routeIs('ai.chat'),
        ],
        [
            'label' => 'Promo & Bundling',
            'icon' => 'tag',
            'href' => route('promotions.index'),
            'active' => request()->routeIs('promotions.*'),
        ],
    ];
@endphp

{{-- Mobile Backdrop --}}
<div
    data-sidebar-backdrop
    class="fixed inset-0 z-40 hidden bg-slate-900/40 backdrop-blur-[1px] md:hidden"
    aria-hidden="true"
></div>

{{--
    Unified Adaptive Sidebar (Single Source of Truth across all SERBAI screens):
    - Mobile (<768px): 256px slide-over drawer
    - Tablet / Narrow Window (768px–1279px): 72px collapsed icon rail with tooltips
    - Desktop (>=1280px): 256px full sidebar
--}}
<aside
    data-mobile-sidebar
    data-open="false"
    aria-label="Sidebar aplikasi"
    class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col border-r border-border-subtle bg-surface transition-transform duration-200 ease-out md:w-[72px] md:translate-x-0 xl:w-64"
>
    {{-- Brand Row --}}
    <div class="flex h-[68px] shrink-0 items-center justify-between px-5 md:justify-center md:px-0 xl:justify-between xl:px-5">
        <a
            href="{{ route('dashboard') }}"
            aria-label="Dashboard SERBAI"
            class="flex items-center gap-2.5 rounded-lg py-1"
        >
            <span class="relative flex h-9 w-9 items-center justify-center rounded-xl bg-brand text-white">
                <x-icon name="store" class="h-[18px] w-[18px]" />
                <span
                    class="absolute -top-1 -right-1 flex h-4 w-4 items-center justify-center rounded-full bg-ai text-white ring-2 ring-surface"
                    aria-hidden="true"
                >
                    <x-icon name="sparkles" class="h-2.5 w-2.5" />
                </span>
            </span>
            <span class="text-lg font-extrabold tracking-tight text-ink md:hidden xl:inline">SERBAI</span>
        </a>

        <button
            type="button"
            data-sidebar-close
            aria-label="Tutup menu navigasi"
            class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-ink-muted transition-colors hover:bg-slate-100 hover:text-ink md:hidden"
        >
            <x-icon name="x" class="h-5 w-5" />
        </button>
    </div>

    {{-- Active Restaurant Card --}}
    <div class="px-4 pb-3 md:hidden xl:block">
        <a
            href="{{ route('settings.index') }}"
            class="flex items-center gap-3 rounded-xl border border-border-subtle bg-slate-50/75 p-3 transition-colors duration-150 hover:border-slate-300 hover:bg-slate-50"
        >
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-culinary-soft text-culinary">
                <x-icon name="store" class="h-5 w-5" />
            </span>
            <span class="min-w-0 flex-1">
                <span class="block truncate text-sm font-bold leading-snug text-ink">{{ $restaurantName }}</span>
                <span class="block truncate text-xs font-medium text-ink-muted">Outlet Utama</span>
            </span>
        </a>
    </div>

    {{-- Primary Navigation --}}
    <nav aria-label="Utama" class="serbai-scroll flex-1 overflow-y-auto px-3 py-2 md:overflow-visible md:px-2.5 xl:overflow-y-auto xl:px-3">
        <ul class="space-y-1">
            @foreach ($navItems as $item)
                <li class="relative">
                    <a
                        href="{{ $item['href'] }}"
                        aria-label="{{ $item['label'] }}{{ ! empty($item['badge']) ? ' (' . $item['badge'] . ' pending)' : '' }}"
                        @if ($item['active']) aria-current="page" @endif
                        class="group relative flex min-h-11 items-center justify-between gap-3 rounded-xl px-3.5 py-2.5 text-sm transition-colors duration-150 md:justify-center md:px-0 xl:justify-between xl:px-3.5 {{ $item['active']
                            ? 'bg-brand-soft font-semibold text-brand-ink ring-1 ring-inset ring-teal-700/15'
                            : 'font-medium text-ink-muted hover:bg-slate-100/80 hover:text-ink' }}"
                    >
                        <span class="flex min-w-0 items-center gap-3">
                            <x-icon
                                :name="$item['icon']"
                                class="h-[18px] w-[18px] shrink-0 {{ $item['active'] ? 'text-brand' : 'text-slate-500 group-hover:text-ink' }}"
                            />
                            <span class="truncate md:hidden xl:inline">{{ $item['label'] }}</span>
                        </span>

                        @if (! empty($item['badge']))
                            <span
                                class="inline-flex h-6 min-w-6 items-center justify-center rounded-full bg-ai px-2 text-xs font-bold text-white tabular-nums md:absolute md:top-1 md:right-1 md:h-4 md:min-w-4 md:px-1 md:text-[10px] xl:static xl:h-6 xl:min-w-6 xl:px-2 xl:text-xs"
                                aria-hidden="true"
                            >
                                {{ $item['badge'] }}
                            </span>
                        @endif

                        {{-- Tablet Icon-Rail Tooltip --}}
                        <span
                            role="tooltip"
                            class="pointer-events-none absolute left-full z-50 ml-3 hidden whitespace-nowrap rounded-lg bg-slate-900 px-2.5 py-1.5 text-xs font-semibold text-white opacity-0 shadow-md transition-opacity duration-150 group-hover:opacity-100 group-focus-visible:opacity-100 md:block xl:hidden"
                        >
                            {{ $item['label'] }}
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    {{-- Sidebar Footer: Logout & Owner Card --}}
    <div class="shrink-0 px-4 pt-2 pb-4 md:flex md:flex-col md:items-center md:gap-2.5 md:border-t md:border-border-subtle md:px-2 md:py-3 xl:block xl:border-t-0 xl:px-4 xl:pt-2 xl:pb-4">
        <form method="POST" action="{{ route('logout') }}" class="mb-3 w-full md:mb-0 md:w-auto xl:mb-3 xl:w-full">
            @csrf
            <button
                type="submit"
                aria-label="Keluar dari akun"
                class="group relative flex min-h-10 w-full items-center gap-3 rounded-xl px-3 py-2 text-sm font-semibold text-danger transition-colors duration-150 hover:bg-danger-soft md:h-10 md:w-10 md:justify-center md:px-0 xl:h-auto xl:w-full xl:justify-start xl:px-3"
            >
                <x-icon name="logout" class="h-[18px] w-[18px] shrink-0" />
                <span class="md:hidden xl:inline">Keluar</span>
                <span
                    role="tooltip"
                    class="pointer-events-none absolute left-full z-50 ml-3 hidden whitespace-nowrap rounded-lg bg-slate-900 px-2.5 py-1.5 text-xs font-semibold text-white opacity-0 shadow-md transition-opacity duration-150 group-hover:opacity-100 group-focus-visible:opacity-100 md:block xl:hidden"
                >
                    Keluar
                </span>
            </button>
        </form>

        {{-- Full Owner Row (Mobile Drawer + xl+ Desktop) --}}
        <div class="flex items-center justify-between gap-3 border-t border-border-subtle pt-3.5 md:hidden xl:flex">
            <div class="flex min-w-0 items-center gap-2.5">
                <span
                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand text-sm font-bold text-white"
                    aria-hidden="true"
                >
                    {{ $ownerInitial }}
                </span>
                <div class="min-w-0">
                    <p class="truncate text-sm font-bold leading-tight text-ink">{{ $ownerName }}</p>
                    <p class="truncate text-xs font-medium text-ink-muted">Pemilik (Owner)</p>
                </div>
            </div>

            <a
                href="{{ route('settings.index') }}"
                aria-label="Pengaturan Restoran"
                class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-ink-muted transition-colors hover:bg-slate-100 hover:text-ink"
            >
                <x-icon name="settings" class="h-[18px] w-[18px]" />
            </a>
        </div>

        {{-- Compact Avatar Link (Tablet Icon-Rail Only) --}}
        <a
            href="{{ route('settings.index') }}"
            aria-label="Pengaturan {{ $restaurantName }} — {{ $ownerName }}"
            class="group relative hidden items-center justify-center rounded-xl p-1 transition-opacity hover:opacity-90 md:flex xl:hidden"
        >
            <span class="flex h-10 w-10 items-center justify-center rounded-full bg-brand text-sm font-bold text-white">
                {{ $ownerInitial }}
            </span>
            <span
                role="tooltip"
                class="pointer-events-none absolute left-full z-50 ml-3 whitespace-nowrap rounded-lg bg-slate-900 px-2.5 py-1.5 text-xs font-semibold text-white opacity-0 shadow-md transition-opacity duration-150 group-hover:opacity-100 group-focus-visible:opacity-100"
            >
                {{ $ownerName }} · Pengaturan
            </span>
        </a>
    </div>
</aside>
