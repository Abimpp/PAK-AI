<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar Akun · SERBAI</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-canvas text-ink antialiased">
    <a href="#register-form-heading" class="skip-link">Lewati ke formulir pendaftaran</a>

    <div class="grid min-h-screen grid-cols-1 lg:grid-cols-12">
        {{-- Left Onboarding Value Panel (matches Stitch AI Register comp) --}}
        <section
            aria-label="Fitur utama pendaftaran SERBAI"
            class="flex flex-col justify-between bg-gradient-to-br from-teal-50/90 via-cyan-50/40 to-emerald-50/50 px-6 py-8 sm:px-10 lg:col-span-5 lg:px-12 lg:py-10"
        >
            <div>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <a href="{{ url('/') }}" class="flex items-center gap-2.5">
                        <span class="relative flex h-10 w-10 items-center justify-center rounded-xl bg-brand text-white">
                            <x-icon name="store" class="h-5 w-5" />
                            <span class="absolute -top-1 -right-1 flex h-4 w-4 items-center justify-center rounded-full bg-ai text-white ring-2 ring-teal-50" aria-hidden="true">
                                <x-icon name="sparkles" class="h-2.5 w-2.5" />
                            </span>
                        </span>
                        <span class="text-xl font-extrabold tracking-tight text-ink">SERBAI</span>
                    </a>

                    <span class="rounded-full border border-teal-200/80 bg-surface/90 px-3.5 py-1.5 text-xs font-semibold text-brand-ink">
                        Sistem Informasi Restoran Berbasis AI
                    </span>
                </div>

                <h1 class="mt-9 text-2xl font-extrabold leading-tight tracking-tight text-ink sm:text-3xl">
                    Mulai digitalisasi kasir dan tingkatkan profit restoran Anda bersama AI.
                </h1>
                <p class="mt-3 text-sm leading-relaxed text-ink-muted">
                    Siapkan akun pemilik dan profil restoran Anda dalam kurang dari 2 menit — langsung siap pakai untuk transaksi harian.
                </p>

                <ul class="mt-7 space-y-3.5">
                    <li class="flex items-start gap-3.5 rounded-2xl border border-border-subtle bg-surface p-4">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-soft text-brand">
                            <x-icon name="pos" class="h-5 w-5" />
                        </span>
                        <div>
                            <p class="text-sm font-bold text-ink">Kasir POS &amp; Buku Arus Kas Otomatis</p>
                            <p class="mt-0.5 text-xs leading-relaxed text-ink-muted">
                                Catat pesanan multi-item dan pantau kas masuk-keluar tanpa rekap manual.
                            </p>
                        </div>
                    </li>

                    <li class="flex items-start gap-3.5 rounded-2xl border border-border-subtle bg-surface p-4">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-soft text-brand">
                            <x-icon name="products" class="h-5 w-5" />
                        </span>
                        <div>
                            <p class="text-sm font-bold text-ink">Manajemen Resep, HPP &amp; Stok Bahan</p>
                            <p class="mt-0.5 text-xs leading-relaxed text-ink-muted">
                                Hitung margin tiap menu secara otomatis dan deteksi lonjakan harga bahan baku.
                            </p>
                        </div>
                    </li>

                    <li class="flex items-start gap-3.5 rounded-2xl border border-border-subtle bg-surface p-4">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-ai-soft text-ai">
                            <x-icon name="sparkles" class="h-5 w-5" />
                        </span>
                        <div>
                            <p class="text-sm font-bold text-ink">Asisten AI dengan Kendali Penuh Owner</p>
                            <p class="mt-0.5 text-xs leading-relaxed text-ink-muted">
                                Rekomendasi bundling (maks. 5 slot), alternatif bahan, strategi decoy product, dan AI Chatbot — selalu menunggu persetujuan Anda.
                            </p>
                        </div>
                    </li>
                </ul>
            </div>

            <p class="mt-8 text-xs font-medium text-ink-muted">
                Platform SERBAI • Sistem Informasi Restoran Berbasis AI untuk UMKM kuliner Indonesia.
            </p>
        </section>

        {{-- Right Register Form Card --}}
        <main class="flex items-center justify-center bg-canvas px-5 py-10 sm:px-8 lg:col-span-7">
            <div class="w-full max-w-xl rounded-2xl border border-border-subtle bg-surface p-7 shadow-xs sm:p-8">
                <h2 id="register-form-heading" tabindex="-1" class="text-2xl font-extrabold tracking-tight text-ink">
                    Daftar Akun SERBAI
                </h2>
                <p class="mt-1 text-sm text-ink-muted">
                    Lengkapi data pemilik dan informasi restoran UMKM Anda.
                </p>

                @if ($errors->any())
                    <div role="alert" class="mt-5 rounded-xl border border-red-200 bg-danger-soft px-4 py-3 text-xs font-semibold text-danger-ink">
                        <ul class="list-disc space-y-1 pl-4">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-5">
                    @csrf

                    {{-- Section 1: Owner Info --}}
                    <fieldset class="space-y-3.5">
                        <legend class="flex items-center gap-2 text-xs font-extrabold uppercase tracking-wide text-ink-muted">
                            <span class="flex h-5 w-5 items-center justify-center rounded-full bg-brand-soft text-[11px] text-brand-ink">1</span>
                            <span>Informasi Pemilik (Owner)</span>
                        </legend>

                        <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                            <div>
                                <label for="reg-name" class="mb-1 block text-xs font-bold text-ink">Nama Lengkap Pemilik</label>
                                <div class="relative">
                                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-ink-muted">
                                        <x-icon name="user" class="h-4 w-4" />
                                    </span>
                                    <input
                                        id="reg-name"
                                        type="text"
                                        name="name"
                                        value="{{ old('name') }}"
                                        required
                                        autofocus
                                        autocomplete="name"
                                        placeholder="Contoh: Beni"
                                        class="h-10 w-full rounded-xl border border-border-input bg-surface pr-3 pl-9 text-sm text-ink focus:border-brand"
                                    >
                                </div>
                            </div>

                            <div>
                                <label for="reg-email" class="mb-1 block text-xs font-bold text-ink">Alamat Email</label>
                                <div class="relative">
                                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-ink-muted">
                                        <x-icon name="mail" class="h-4 w-4" />
                                    </span>
                                    <input
                                        id="reg-email"
                                        type="email"
                                        name="email"
                                        value="{{ old('email') }}"
                                        required
                                        autocomplete="email"
                                        placeholder="nama@restoran.id"
                                        class="h-10 w-full rounded-xl border border-border-input bg-surface pr-3 pl-9 text-sm text-ink focus:border-brand"
                                    >
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                            <div>
                                <label for="reg-password" class="mb-1 block text-xs font-bold text-ink">Kata Sandi</label>
                                <div class="relative">
                                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-ink-muted">
                                        <x-icon name="lock" class="h-4 w-4" />
                                    </span>
                                    <input
                                        id="reg-password"
                                        type="password"
                                        name="password"
                                        required
                                        minlength="8"
                                        autocomplete="new-password"
                                        placeholder="Minimal 8 karakter"
                                        class="h-10 w-full rounded-xl border border-border-input bg-surface pr-10 pl-9 text-sm text-ink focus:border-brand"
                                    >
                                    <button
                                        type="button"
                                        data-password-toggle="reg-password"
                                        aria-label="Tampilkan kata sandi"
                                        aria-pressed="false"
                                        class="absolute inset-y-0 right-1 inline-flex w-8 items-center justify-center rounded-lg text-ink-muted hover:text-ink"
                                    >
                                        <span data-eye-show><x-icon name="eye" class="h-4 w-4" /></span>
                                        <span data-eye-hide class="hidden"><x-icon name="eye-off" class="h-4 w-4" /></span>
                                    </button>
                                </div>
                            </div>

                            <div>
                                <label for="reg-password-confirm" class="mb-1 block text-xs font-bold text-ink">Konfirmasi Kata Sandi</label>
                                <div class="relative">
                                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-ink-muted">
                                        <x-icon name="lock" class="h-4 w-4" />
                                    </span>
                                    <input
                                        id="reg-password-confirm"
                                        type="password"
                                        name="password_confirmation"
                                        required
                                        minlength="8"
                                        autocomplete="new-password"
                                        placeholder="Ulangi kata sandi"
                                        class="h-10 w-full rounded-xl border border-border-input bg-surface pr-10 pl-9 text-sm text-ink focus:border-brand"
                                    >
                                    <button
                                        type="button"
                                        data-password-toggle="reg-password-confirm"
                                        aria-label="Tampilkan konfirmasi kata sandi"
                                        aria-pressed="false"
                                        class="absolute inset-y-0 right-1 inline-flex w-8 items-center justify-center rounded-lg text-ink-muted hover:text-ink"
                                    >
                                        <span data-eye-show><x-icon name="eye" class="h-4 w-4" /></span>
                                        <span data-eye-hide class="hidden"><x-icon name="eye-off" class="h-4 w-4" /></span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </fieldset>

                    {{-- Section 2: Restaurant Profile --}}
                    <fieldset class="space-y-3.5 border-t border-border-subtle pt-5">
                        <legend class="flex items-center gap-2 text-xs font-extrabold uppercase tracking-wide text-ink-muted">
                            <span class="flex h-5 w-5 items-center justify-center rounded-full bg-brand-soft text-[11px] text-brand-ink">2</span>
                            <span>Profil Restoran UMKM</span>
                        </legend>

                        <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                            <div>
                                <label for="reg-rest-name" class="mb-1 block text-xs font-bold text-ink">Nama Restoran</label>
                                <div class="relative">
                                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-ink-muted">
                                        <x-icon name="store" class="h-4 w-4" />
                                    </span>
                                    <input
                                        id="reg-rest-name"
                                        type="text"
                                        name="restaurant_name"
                                        value="{{ old('restaurant_name') }}"
                                        placeholder="Contoh: Ayam Geprek Mas Beni"
                                        class="h-10 w-full rounded-xl border border-border-input bg-surface pr-3 pl-9 text-sm text-ink focus:border-brand"
                                    >
                                </div>
                            </div>

                            <div>
                                <label for="reg-phone" class="mb-1 block text-xs font-bold text-ink">No. WhatsApp / Telepon</label>
                                <div class="relative">
                                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-ink-muted">
                                        <x-icon name="phone" class="h-4 w-4" />
                                    </span>
                                    <input
                                        id="reg-phone"
                                        type="tel"
                                        name="phone"
                                        value="{{ old('phone') }}"
                                        autocomplete="tel"
                                        placeholder="0812-3456-7890"
                                        class="h-10 w-full rounded-xl border border-border-input bg-surface pr-3 pl-9 text-sm text-ink tabular-nums focus:border-brand"
                                    >
                                </div>
                            </div>
                        </div>

                        <div>
                            <label for="reg-address" class="mb-1 block text-xs font-bold text-ink">Alamat Restoran (Opsional)</label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-ink-muted">
                                    <x-icon name="map-pin" class="h-4 w-4" />
                                </span>
                                <input
                                    id="reg-address"
                                    type="text"
                                    name="address"
                                    value="{{ old('address') }}"
                                    autocomplete="street-address"
                                    placeholder="Contoh: Jl. Merdeka No. 45, Bandung"
                                    class="h-10 w-full rounded-xl border border-border-input bg-surface pr-3 pl-9 text-sm text-ink focus:border-brand"
                                >
                            </div>
                        </div>
                    </fieldset>

                    {{-- Unified Owner Role Info Banner --}}
                    <div class="flex items-start gap-2.5 rounded-xl border border-teal-200/80 bg-brand-soft/75 px-3.5 py-3 text-xs font-medium text-brand-ink">
                        <x-icon name="shield" class="mt-0.5 h-4 w-4 shrink-0 text-brand" />
                        <p>
                            Akun ini otomatis terdaftar sebagai <strong>Pemilik (Owner)</strong> yang dapat mengelola kasir, menu, stok, dan menyetujui rekomendasi AI.
                        </p>
                    </div>

                    <button
                        type="submit"
                        class="inline-flex min-h-12 w-full items-center justify-center rounded-xl bg-brand px-4 text-sm font-bold text-white transition-all duration-150 hover:bg-brand-hover active:scale-[0.98]"
                    >
                        Buat Akun &amp; Mulai Kelola Restoran
                    </button>
                </form>

                <p class="mt-6 border-t border-border-subtle pt-5 text-center text-xs font-medium text-ink-muted">
                    Sudah punya akun SERBAI?
                    <a href="{{ route('login') }}" class="font-bold text-brand hover:text-brand-hover hover:underline">
                        Masuk di sini
                    </a>
                </p>
            </div>
        </main>
    </div>
</body>
</html>
