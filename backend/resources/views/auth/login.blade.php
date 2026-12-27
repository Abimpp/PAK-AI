<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · PAK-AI</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-canvas text-ink antialiased">
    <a href="#login-form-heading" class="skip-link">Lewati ke formulir masuk</a>

    <div class="grid min-h-screen grid-cols-1 lg:grid-cols-12">
        {{-- Left Brand & Value Panel (matches Stitch AI Login comp) --}}
        <section
            aria-label="Keunggulan platform PAK-AI"
            class="flex flex-col justify-between bg-gradient-to-br from-teal-50/90 via-cyan-50/45 to-indigo-50/60 px-6 py-8 sm:px-10 lg:col-span-6 lg:px-14 lg:py-10"
        >
            {{-- Top Brand Row --}}
            <div class="flex flex-wrap items-center justify-between gap-3">
                <a href="{{ url('/') }}" class="flex items-center gap-2.5">
                    <span class="relative flex h-10 w-10 items-center justify-center rounded-xl bg-brand text-white">
                        <x-icon name="store" class="h-5 w-5" />
                        <span class="absolute -top-1 -right-1 flex h-4 w-4 items-center justify-center rounded-full bg-ai text-white ring-2 ring-teal-50" aria-hidden="true">
                            <x-icon name="sparkles" class="h-2.5 w-2.5" />
                        </span>
                    </span>
                    <span class="text-xl font-extrabold tracking-tight text-ink">PAK-AI</span>
                </a>

                <span class="rounded-full border border-teal-200/80 bg-surface/90 px-3.5 py-1.5 text-xs font-semibold text-brand-ink">
                    Kasir POS &amp; Asisten AI Bisnis UMKM
                </span>
            </div>

            {{-- Core Value Copy & Workflow Card --}}
            <div class="my-10 max-w-lg lg:my-0">
                <h1 class="text-3xl font-extrabold leading-tight tracking-tight text-ink sm:text-[2.15rem]">
                    Kelola kasir, arus kas, dan strategi profit usaha Anda di satu tempat.
                </h1>
                <p class="mt-3 text-sm leading-relaxed text-ink-muted">
                    Dirancang untuk pemilik UMKM restoran agar pencatatan kasir lebih cepat, HPP terkendali, dan keputusan promosi berbasis data nyata.
                </p>

                <div class="mt-4 flex flex-wrap gap-2">
                    <span class="rounded-full border border-border-subtle bg-surface px-3 py-1 text-xs font-semibold text-ink-muted">Kuliner &amp; Kafe</span>
                    <span class="rounded-full border border-border-subtle bg-surface px-3 py-1 text-xs font-semibold text-ink-muted">Warung &amp; Resto</span>
                    <span class="rounded-full border border-border-subtle bg-surface px-3 py-1 text-xs font-semibold text-ink-muted">Katering UMKM</span>
                </div>

                {{-- Smart Flow Showcase Card --}}
                <div class="mt-7 rounded-2xl border border-border-subtle bg-surface p-5 shadow-xs">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-gradient-to-br from-brand to-ai text-white">
                                <x-icon name="sparkles" class="h-4 w-4" />
                            </span>
                            <p class="text-sm font-extrabold text-ink">Alur Cerdas: Catat, Analisis, Eksekusi</p>
                        </div>
                        <x-status-badge variant="brand">Kendali Penuh Pemilik</x-status-badge>
                    </div>

                    <ol class="space-y-2.5 text-xs">
                        <li class="flex items-start gap-3 rounded-xl bg-canvas p-3">
                            <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-brand-soft text-brand">
                                <x-icon name="pos" class="h-4 w-4" />
                            </span>
                            <div>
                                <p class="font-bold text-ink">1. Catat Kasir &amp; Arus Kas Real-Time</p>
                                <p class="mt-0.5 text-ink-muted">Transaksi penjualan &amp; kas keluar terekam otomatis tanpa rekap manual.</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-3 rounded-xl bg-canvas p-3">
                            <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-ai-soft text-ai">
                                <x-icon name="trending-up" class="h-4 w-4" />
                            </span>
                            <div>
                                <p class="font-bold text-ink">2. AI Analisis Margin, Stok &amp; Tren</p>
                                <p class="mt-0.5 text-ink-muted">Deteksi menu terlaris, stok menipis, hingga lonjakan harga bahan baku.</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-3 rounded-xl bg-canvas p-3">
                            <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-culinary-soft text-culinary">
                                <x-icon name="tag" class="h-4 w-4" />
                            </span>
                            <div>
                                <p class="font-bold text-ink">3. Rekomendasi Strategi Siap Eksekusi</p>
                                <p class="mt-0.5 text-ink-muted">Usulan promo bundling &amp; alternatif bahan — aktif hanya setelah Anda setujui.</p>
                            </div>
                        </li>
                    </ol>

                    <div class="mt-3.5 flex items-center justify-between gap-3 rounded-xl bg-ai-soft/85 px-3.5 py-2.5">
                        <span class="flex items-center gap-2 text-xs font-bold text-ai-ink">
                            <x-icon name="chat" class="h-4 w-4 text-ai" />
                            <span>Konsultasi data usaha kapan saja via AI Chatbot</span>
                        </span>
                        <span class="shrink-0 rounded-full bg-ai px-2.5 py-0.5 text-[11px] font-bold text-white">24/7 Aktif</span>
                    </div>
                </div>
            </div>

            {{-- Trust Footer --}}
            <p class="flex items-center gap-2 text-xs font-semibold text-ink-muted">
                <x-icon name="shield" class="h-4 w-4 text-brand" />
                <span>1 Akun Terpadu Pemilik Usaha • Data Terenkripsi &amp; Terpisah per Bisnis</span>
            </p>
        </section>

        {{-- Right Auth Card --}}
        <main class="flex items-center justify-center bg-canvas px-5 py-10 sm:px-8 lg:col-span-6">
            <div class="w-full max-w-md overflow-hidden rounded-2xl border border-border-subtle bg-surface shadow-sm">
                <div class="h-1.5 w-full bg-gradient-to-r from-brand via-teal-600 to-ai" aria-hidden="true"></div>

                <div class="p-7 sm:p-8">
                    <h2 id="login-form-heading" tabindex="-1" class="text-2xl font-extrabold tracking-tight text-ink">
                        Selamat Datang Kembali
                    </h2>
                    <p class="mt-1.5 text-sm leading-relaxed text-ink-muted">
                        Masuk ke PAK-AI untuk melanjutkan operasional kasir dan memantau performa usaha Anda.
                    </p>

                    @if ($errors->any())
                        <div role="alert" class="mt-5 rounded-xl border border-red-200 bg-danger-soft px-4 py-3 text-xs font-semibold text-danger-ink">
                            @foreach ($errors->all() as $error)
                                <p>{{ $error }}</p>
                            @endforeach
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
                        @csrf

                        <div>
                            <label for="login-email" class="mb-1.5 block text-xs font-bold text-ink">Alamat Email</label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-ink-muted">
                                    <x-icon name="mail" class="h-4 w-4" />
                                </span>
                                <input
                                    id="login-email"
                                    type="email"
                                    name="email"
                                    value="{{ old('email') }}"
                                    required
                                    autofocus
                                    autocomplete="email"
                                    placeholder="nama@usahaanda.id"
                                    class="h-11 w-full rounded-xl border border-border-input bg-surface pr-3.5 pl-10 text-sm text-ink placeholder:text-ink-muted/75 focus:border-brand"
                                >
                            </div>
                        </div>

                        <div>
                            <label for="login-password" class="mb-1.5 block text-xs font-bold text-ink">Kata Sandi</label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-ink-muted">
                                    <x-icon name="lock" class="h-4 w-4" />
                                </span>
                                <input
                                    id="login-password"
                                    type="password"
                                    name="password"
                                    required
                                    autocomplete="current-password"
                                    placeholder="Masukkan kata sandi"
                                    class="h-11 w-full rounded-xl border border-border-input bg-surface pr-11 pl-10 text-sm text-ink placeholder:text-ink-muted/75 focus:border-brand"
                                >
                                <button
                                    type="button"
                                    data-password-toggle="login-password"
                                    aria-label="Tampilkan kata sandi"
                                    aria-pressed="false"
                                    class="absolute inset-y-0 right-1.5 inline-flex w-9 items-center justify-center rounded-lg text-ink-muted hover:text-ink"
                                >
                                    <span data-eye-show><x-icon name="eye" class="h-4 w-4" /></span>
                                    <span data-eye-hide class="hidden"><x-icon name="eye-off" class="h-4 w-4" /></span>
                                </button>
                            </div>
                        </div>

                        <div class="flex items-center justify-between pt-0.5">
                            <label for="login-remember" class="inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-ink-muted">
                                <input
                                    id="login-remember"
                                    type="checkbox"
                                    name="remember"
                                    value="1"
                                    @checked(old('remember'))
                                    class="h-4 w-4 rounded border-border-input text-brand focus:ring-brand"
                                >
                                <span>Ingat saya di perangkat ini</span>
                            </label>
                        </div>

                        <button
                            type="submit"
                            class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-brand px-4 text-sm font-bold text-white transition-all duration-150 hover:bg-brand-hover active:scale-[0.98]"
                        >
                            <span>Masuk ke Dashboard</span>
                            <x-icon name="arrow-right" class="h-4 w-4" />
                        </button>
                    </form>

                    <p class="mt-6 border-t border-border-subtle pt-5 text-center text-xs font-medium text-ink-muted">
                        Belum memiliki akun usaha?
                        <a href="{{ route('register') }}" class="font-bold text-brand hover:text-brand-hover hover:underline">
                            Daftar Sekarang
                        </a>
                    </p>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
