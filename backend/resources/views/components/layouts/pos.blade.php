@props([
    'title' => 'Kasir (POS)',
])

@php
    $ownerName = $shellUser?->name ?? 'Beni';
    $ownerInitial = mb_strtoupper(mb_substr(trim($ownerName), 0, 1));
    $restaurantName = $shellRestaurant?->name ?? 'Restoran UMKM';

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
<body class="min-h-screen bg-canvas text-ink antialiased lg:h-screen lg:overflow-hidden">
    <a href="#main-content" class="skip-link">Lewati ke katalog kasir</a>

    {{-- Mobile Backdrop --}}
    <div
        data-sidebar-backdrop
        class="fixed inset-0 z-40 hidden bg-slate-900/40 backdrop-blur-[1px] lg:hidden"
        aria-hidden="true"
    ></div>

    <div class="flex min-h-screen lg:h-screen">
        {{-- Collapsed Icon-Only Sidebar (72px desktop, full drawer on mobile) --}}
        <aside
            data-mobile-sidebar
            data-open="false"
            aria-label="Navigasi Kasir"
            class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col border-r border-border-subtle bg-surface transition-transform duration-200 ease-out lg:w-[72px] lg:translate-x-0"
        >
            {{-- Brand Logo --}}
            <div class="flex h-[68px] shrink-0 items-center justify-between px-4 lg:justify-center lg:px-0">
                <a
                    href="{{ route('dashboard') }}"
                    aria-label="Kembali ke Dashboard PAK-AI"
                    class="flex items-center gap-2.5 rounded-xl py-1"
                >
                    <span class="relative flex h-10 w-10 items-center justify-center rounded-xl bg-brand text-white">
                        <x-icon name="store" class="h-5 w-5" />
                        <span
                            class="absolute -top-1 -right-1 flex h-4 w-4 items-center justify-center rounded-full bg-ai text-white ring-2 ring-surface"
                            aria-hidden="true"
                        >
                            <x-icon name="sparkles" class="h-2.5 w-2.5" />
                        </span>
                    </span>
                    <span class="text-lg font-extrabold tracking-tight text-ink lg:hidden">PAK-AI</span>
                </a>

                <button
                    type="button"
                    data-sidebar-close
                    aria-label="Tutup menu navigasi"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-ink-muted hover:bg-slate-100 hover:text-ink lg:hidden"
                >
                    <x-icon name="x" class="h-5 w-5" />
                </button>
            </div>

            {{-- Navigation Icons --}}
            <nav aria-label="Utama" class="pakai-scroll flex-1 overflow-y-auto px-3 py-2 lg:overflow-visible lg:px-2.5">
                <ul class="space-y-1.5">
                    @foreach ($navItems as $item)
                        <li class="relative">
                            <a
                                href="{{ $item['href'] }}"
                                aria-label="{{ $item['label'] }}{{ ! empty($item['badge']) ? ' (' . $item['badge'] . ' pending)' : '' }}"
                                @if ($item['active']) aria-current="page" @endif
                                class="group relative flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition-colors duration-150 lg:justify-center lg:px-0 {{ $item['active']
                                    ? 'bg-brand-soft font-semibold text-brand ring-1 ring-inset ring-teal-700/20'
                                    : 'font-medium text-ink-muted hover:bg-slate-100 hover:text-ink' }}"
                            >
                                <x-icon
                                    :name="$item['icon']"
                                    class="h-5 w-5 shrink-0 {{ $item['active'] ? 'text-brand' : 'text-slate-500 group-hover:text-ink' }}"
                                />
                                <span class="truncate lg:hidden">{{ $item['label'] }}</span>

                                @if (! empty($item['badge']))
                                    <span
                                        class="ml-auto inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-ai px-1.5 text-[11px] font-bold text-white tabular-nums lg:absolute lg:top-1 lg:right-1 lg:ml-0 lg:h-4 lg:min-w-4 lg:px-1 lg:text-[10px]"
                                        aria-hidden="true"
                                    >
                                        {{ $item['badge'] }}
                                    </span>
                                @endif

                                {{-- Desktop Hover/Focus Tooltip --}}
                                <span
                                    role="tooltip"
                                    class="pointer-events-none absolute left-full z-50 ml-3 hidden whitespace-nowrap rounded-lg bg-slate-900 px-2.5 py-1.5 text-xs font-semibold text-white opacity-0 shadow-md transition-opacity duration-150 group-hover:opacity-100 group-focus-visible:opacity-100 lg:block"
                                >
                                    {{ $item['label'] }}
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            {{-- Footer Controls: Logout & Owner Avatar --}}
            <div class="shrink-0 space-y-2.5 border-t border-border-subtle px-3 py-3 lg:flex lg:flex-col lg:items-center lg:px-2">
                <form method="POST" action="{{ route('logout') }}" class="w-full lg:w-auto">
                    @csrf
                    <button
                        type="submit"
                        aria-label="Keluar dari akun"
                        class="group relative flex min-h-10 w-full items-center gap-3 rounded-xl px-3 text-sm font-semibold text-danger transition-colors hover:bg-danger-soft lg:h-10 lg:w-10 lg:justify-center lg:px-0"
                    >
                        <x-icon name="logout" class="h-[18px] w-[18px] shrink-0" />
                        <span class="lg:hidden">Keluar</span>
                        <span
                            role="tooltip"
                            class="pointer-events-none absolute left-full z-50 ml-3 hidden whitespace-nowrap rounded-lg bg-slate-900 px-2.5 py-1.5 text-xs font-semibold text-white opacity-0 shadow-md transition-opacity duration-150 group-hover:opacity-100 group-focus-visible:opacity-100 lg:block"
                        >
                            Keluar
                        </span>
                    </button>
                </form>

                <a
                    href="{{ route('settings.index') }}"
                    aria-label="Pengaturan {{ $restaurantName }} — {{ $ownerName }}"
                    class="group relative flex items-center gap-2.5 rounded-xl p-1 transition-opacity hover:opacity-90 lg:justify-center"
                >
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand text-sm font-bold text-white">
                        {{ $ownerInitial }}
                    </span>
                    <span class="min-w-0 lg:hidden">
                        <span class="block truncate text-sm font-bold text-ink">{{ $ownerName }}</span>
                        <span class="block truncate text-xs text-ink-muted">Pemilik (Owner)</span>
                    </span>
                    <span
                        role="tooltip"
                        class="pointer-events-none absolute left-full z-50 ml-3 hidden whitespace-nowrap rounded-lg bg-slate-900 px-2.5 py-1.5 text-xs font-semibold text-white opacity-0 shadow-md transition-opacity duration-150 group-hover:opacity-100 group-focus-visible:opacity-100 lg:block"
                    >
                        {{ $ownerName }} · Pengaturan
                    </span>
                </a>
            </div>
        </aside>

        {{-- Full-Width POS Workspace --}}
        <main class="flex min-w-0 flex-1 flex-col lg:h-screen lg:pl-[72px]">
            {{ $slot }}
        </main>
    </div>
</body>
</html>
