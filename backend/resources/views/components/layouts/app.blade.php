@props([
    'title' => 'Dashboard Ringkasan',
    'pageTitle' => null,
    'showSearch' => true,
    'searchPlaceholder' => 'Cari menu, invoice, bahan...',
])

@php
    $resolvedPageTitle = $pageTitle ?? $title;
    $ownerName = $shellUser?->name ?? 'Beni';
    $ownerInitial = mb_strtoupper(mb_substr(trim($ownerName), 0, 1));
    $restaurantName = $shellRestaurant?->name ?? 'Restoran UMKM';
    $notificationCount = count($shellNotifications ?? []);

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
            'badge' => $shellPendingAiCount > 0 ? $shellPendingAiCount : null,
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

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · PAK-AI</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-canvas text-ink antialiased">
    <a href="#main-content" class="skip-link">Lewati ke konten utama</a>

    {{-- Mobile Backdrop --}}
    <div
        data-sidebar-backdrop
        class="fixed inset-0 z-40 hidden bg-slate-900/40 backdrop-blur-[1px] lg:hidden"
        aria-hidden="true"
    ></div>

    <div class="flex min-h-screen">
        {{-- Fixed Left Sidebar (256px desktop, drawer on mobile) --}}
        <aside
            data-mobile-sidebar
            data-open="false"
            aria-label="Sidebar aplikasi"
            class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col border-r border-border-subtle bg-surface transition-transform duration-200 ease-out lg:translate-x-0"
        >
            {{-- Brand Row --}}
            <div class="flex h-[68px] shrink-0 items-center justify-between px-5">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 rounded-lg py-1">
                    <span class="relative flex h-9 w-9 items-center justify-center rounded-xl bg-brand text-white">
                        <x-icon name="store" class="h-[18px] w-[18px]" />
                        <span
                            class="absolute -top-1 -right-1 flex h-4 w-4 items-center justify-center rounded-full bg-ai text-white ring-2 ring-surface"
                            aria-hidden="true"
                        >
                            <x-icon name="sparkles" class="h-2.5 w-2.5" />
                        </span>
                    </span>
                    <span class="text-lg font-extrabold tracking-tight text-ink">PAK-AI</span>
                </a>

                <button
                    type="button"
                    data-sidebar-close
                    aria-label="Tutup menu navigasi"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-ink-muted transition-colors hover:bg-slate-100 hover:text-ink lg:hidden"
                >
                    <x-icon name="x" class="h-5 w-5" />
                </button>
            </div>

            {{-- Active Restaurant Card --}}
            <div class="px-4 pb-3">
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
            <nav aria-label="Utama" class="pakai-scroll flex-1 overflow-y-auto px-3 py-2">
                <ul class="space-y-1">
                    @foreach ($navItems as $item)
                        <li>
                            <a
                                href="{{ $item['href'] }}"
                                @if ($item['active']) aria-current="page" @endif
                                class="group flex min-h-11 items-center justify-between gap-3 rounded-xl px-3.5 py-2.5 text-sm transition-colors duration-150 {{ $item['active']
                                    ? 'bg-brand-soft font-semibold text-brand-ink ring-1 ring-inset ring-teal-700/15'
                                    : 'font-medium text-ink-muted hover:bg-slate-100/80 hover:text-ink' }}"
                            >
                                <span class="flex items-center gap-3 min-w-0">
                                    <x-icon
                                        :name="$item['icon']"
                                        class="h-[18px] w-[18px] shrink-0 {{ $item['active'] ? 'text-brand' : 'text-slate-500 group-hover:text-ink' }}"
                                    />
                                    <span class="truncate">{{ $item['label'] }}</span>
                                </span>

                                @if (! empty($item['badge']))
                                    <span
                                        class="inline-flex h-6 min-w-6 items-center justify-center rounded-full bg-ai px-2 text-xs font-bold text-white tabular-nums"
                                        aria-label="{{ $item['badge'] }} rekomendasi menunggu persetujuan"
                                    >
                                        {{ $item['badge'] }}
                                    </span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            {{-- Sidebar Footer: Logout & Owner Card --}}
            <div class="shrink-0 px-4 pt-2 pb-4">
                <form method="POST" action="{{ route('logout') }}" class="mb-3">
                    @csrf
                    <button
                        type="submit"
                        class="flex min-h-10 w-full items-center gap-3 rounded-xl px-3 py-2 text-sm font-semibold text-danger transition-colors duration-150 hover:bg-danger-soft"
                    >
                        <x-icon name="logout" class="h-[18px] w-[18px] shrink-0" />
                        <span>Keluar</span>
                    </button>
                </form>

                <div class="flex items-center justify-between gap-3 border-t border-border-subtle pt-3.5">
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
            </div>
        </aside>

        {{-- Right Main Workspace --}}
        <div class="flex min-w-0 flex-1 flex-col lg:pl-64">
            {{-- Sticky Top Header Bar (68px) --}}
            <header class="sticky top-0 z-30 flex h-[68px] items-center justify-between gap-4 border-b border-border-subtle bg-surface/95 px-4 backdrop-blur-xs sm:px-6 lg:px-8">
                <div class="flex min-w-0 items-center gap-3">
                    <button
                        type="button"
                        data-sidebar-open
                        aria-label="Buka menu navigasi"
                        aria-expanded="false"
                        class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-border-subtle bg-surface text-ink transition-colors hover:bg-slate-50 lg:hidden"
                    >
                        <x-icon name="menu" class="h-5 w-5" />
                    </button>

                    <span class="truncate text-base font-bold tracking-tight text-ink sm:text-lg">
                        {{ $resolvedPageTitle }}
                    </span>
                </div>

                <div class="flex items-center gap-2.5 sm:gap-3">
                    @if ($showSearch)
                        <div class="relative hidden md:block">
                            <label for="topbar-search" class="sr-only">Cari menu, invoice, atau bahan baku</label>
                            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-ink-muted">
                                <x-icon name="search" class="h-4 w-4" />
                            </span>
                            <input
                                id="topbar-search"
                                type="search"
                                data-dashboard-search
                                placeholder="{{ $searchPlaceholder }}"
                                autocomplete="off"
                                class="h-10 w-64 rounded-xl border border-border-input/75 bg-canvas pr-3 pl-9 text-sm text-ink placeholder:text-ink-muted/85 transition-colors focus:border-brand focus:bg-surface lg:w-72"
                            >
                        </div>
                    @endif

                    {{-- Notifications Popover --}}
                    <div class="relative">
                        <button
                            type="button"
                            data-popover-trigger="shell-notif-popover"
                            aria-expanded="false"
                            aria-controls="shell-notif-popover"
                            aria-label="Notifikasi peringatan ({{ $notificationCount }})"
                            class="relative inline-flex h-10 w-10 items-center justify-center rounded-xl border border-border-subtle bg-surface text-ink-muted transition-colors hover:border-slate-300 hover:bg-slate-50 hover:text-ink"
                        >
                            <x-icon name="bell" class="h-[18px] w-[18px]" />
                            @if ($notificationCount > 0)
                                <span
                                    class="absolute top-2 right-2.5 h-2 w-2 rounded-full bg-danger ring-2 ring-surface"
                                    aria-hidden="true"
                                ></span>
                            @endif
                        </button>

                        <div
                            id="shell-notif-popover"
                            role="region"
                            aria-label="Daftar notifikasi"
                            class="pakai-popover-shadow absolute right-0 mt-2 hidden w-80 rounded-2xl border border-border-subtle bg-surface p-4 sm:w-96"
                        >
                            <div class="mb-3 flex items-center justify-between">
                                <p class="text-sm font-bold text-ink">Notifikasi Operasional</p>
                                <x-status-badge variant="{{ $notificationCount > 0 ? 'warning' : 'success' }}">
                                    {{ $notificationCount }} aktif
                                </x-status-badge>
                            </div>

                            @if ($notificationCount > 0)
                                <ul class="divide-y divide-slate-100">
                                    @foreach ($shellNotifications as $notif)
                                        <li class="py-2.5 first:pt-0 last:pb-0">
                                            <a
                                                href="{{ $notif['href'] }}"
                                                class="group block rounded-lg p-1.5 -mx-1.5 transition-colors hover:bg-slate-50"
                                            >
                                                <p class="text-xs font-bold {{ match($notif['tone']) {
                                                    'ai' => 'text-ai-ink',
                                                    'danger' => 'text-danger-ink',
                                                    default => 'text-warning-ink',
                                                } }}">
                                                    {{ $notif['title'] }}
                                                </p>
                                                <p class="mt-0.5 text-xs text-ink-muted">{{ $notif['detail'] }}</p>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <p class="py-4 text-center text-xs text-ink-muted">
                                    Semua stok bahan dan antrean AI dalam kondisi terkendali.
                                </p>
                            @endif
                        </div>
                    </div>

                    {{-- Primary CTA (customizable per page via $headerAction slot) --}}
                    @isset($headerAction)
                        {{ $headerAction }}
                    @else
                        <a
                            href="{{ route('pos.index') }}"
                            class="inline-flex h-10 items-center gap-1.5 rounded-xl bg-brand px-3.5 text-sm font-semibold text-white transition-all duration-150 hover:bg-brand-hover active:scale-[0.98] sm:px-4"
                        >
                            <x-icon name="plus" class="h-4 w-4" />
                            <span>Buka Kasir</span>
                        </a>
                    @endisset
                </div>
            </header>

            {{-- Main Content Landmark --}}
            <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
                <div class="mx-auto w-full max-w-[1360px]">
                    @if (session('status'))
                        <div
                            role="status"
                            class="mb-5 flex items-center gap-2.5 rounded-xl border border-emerald-200 bg-success-soft px-4 py-3 text-sm font-medium text-success-ink"
                        >
                            <x-icon name="check-circle" class="h-4 w-4 shrink-0" />
                            <span>{{ session('status') }}</span>
                        </div>
                    @endif

                    {{ $slot }}
                </div>
            </main>
        </div>
    </div>
</body>
</html>
