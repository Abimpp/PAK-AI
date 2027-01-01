@props([
    'title' => 'Dashboard Ringkasan',
    'pageTitle' => null,
    'showSearch' => true,
    'searchPlaceholder' => 'Cari menu, invoice, bahan...',
])

@php
    $resolvedPageTitle = $pageTitle ?? $title;
    $notificationCount = count($shellNotifications ?? []);
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · SERBAI</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-canvas text-ink antialiased">
    <a href="#main-content" class="skip-link">Lewati ke konten utama</a>

    <div class="flex min-h-screen">
        <x-sidebar
            :user="$shellUser"
            :restaurant="$shellRestaurant"
            :pending-ai-count="$shellPendingAiCount"
        />

        {{-- Right Main Workspace --}}
        <div class="flex min-w-0 flex-1 flex-col md:pl-[72px] xl:pl-64">
            {{-- Sticky Top Header Bar (68px) --}}
            <header class="sticky top-0 z-30 flex h-[68px] items-center justify-between gap-4 border-b border-border-subtle bg-surface/95 px-4 backdrop-blur-xs sm:px-6 lg:px-8">
                <div class="flex min-w-0 items-center gap-3">
                    <button
                        type="button"
                        data-sidebar-open
                        aria-label="Buka menu navigasi"
                        aria-expanded="false"
                        class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-border-subtle bg-surface text-ink transition-colors hover:bg-slate-50 md:hidden"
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
                            class="serbai-popover-shadow absolute right-0 mt-2 hidden w-80 rounded-2xl border border-border-subtle bg-surface p-4 sm:w-96"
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
                                                class="group -mx-1.5 block rounded-lg p-1.5 transition-colors hover:bg-slate-50"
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
