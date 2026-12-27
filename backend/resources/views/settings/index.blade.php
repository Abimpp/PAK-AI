@php
    use App\Support\Format;
@endphp

<x-layouts.app title="Pengaturan Restoran" page-title="Pengaturan Restoran" :show-search="false">
    <div class="mb-6">
        <h1 id="main-content" tabindex="-1" class="text-2xl font-extrabold tracking-tight text-ink">
            Pengaturan Restoran &amp; Akun
        </h1>
        <p class="mt-1 text-sm text-ink-muted">
            Kelola identitas outlet untuk struk kasir, saldo awal kas operasional, serta profil akun Pemilik (Owner).
        </p>
    </div>

    @if ($errors->any())
        <div role="alert" class="mb-6 rounded-xl border border-red-200 bg-danger-soft px-4 py-3 text-xs font-semibold text-danger-ink">
            <ul class="list-disc space-y-1 pl-4">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
        {{-- Left (7 cols): Restaurant Profile & Opening Cash Balance --}}
        <x-card class="lg:col-span-7">
            <div class="mb-5 flex items-center gap-3 border-b border-border-subtle pb-4">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-culinary-soft text-culinary">
                    <x-icon name="store" class="h-5 w-5" />
                </span>
                <div>
                    <h2 class="text-base font-extrabold text-ink">Profil Usaha &amp; Saldo Awal Kas</h2>
                    <p class="text-xs text-ink-muted">Nama, alamat, dan nomor telepon otomatis tampil di header struk Kasir (POS).</p>
                </div>
            </div>

            <form method="POST" action="{{ route('settings.restaurant.update') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="set-rest-name" class="mb-1.5 block text-xs font-bold text-ink">Nama Restoran / UMKM</label>
                    <input
                        id="set-rest-name"
                        type="text"
                        name="name"
                        value="{{ old('name', $restaurant->name) }}"
                        required
                        maxlength="150"
                        class="h-11 w-full rounded-xl border border-border-input bg-surface px-3.5 text-sm font-semibold text-ink focus:border-brand"
                    >
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="set-rest-phone" class="mb-1.5 block text-xs font-bold text-ink">No. WhatsApp / Telepon</label>
                        <input
                            id="set-rest-phone"
                            type="text"
                            name="phone"
                            value="{{ old('phone', $restaurant->phone) }}"
                            maxlength="30"
                            placeholder="0812-3456-7890"
                            class="h-11 w-full rounded-xl border border-border-input bg-surface px-3.5 text-sm text-ink tabular-nums focus:border-brand"
                        >
                    </div>

                    <div>
                        <label for="set-opening-cash" class="mb-1.5 block text-xs font-bold text-ink">Saldo Awal Kas Operasional (Rp)</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-sm font-bold text-ink-muted">Rp</span>
                            <input
                                id="set-opening-cash"
                                type="number"
                                step="1000"
                                min="0"
                                name="opening_cash_balance"
                                value="{{ old('opening_cash_balance', (int) round((float) $restaurant->opening_cash_balance)) }}"
                                required
                                class="h-11 w-full rounded-xl border border-border-input bg-surface pr-3.5 pl-10 text-sm font-extrabold text-ink tabular-nums focus:border-brand"
                            >
                        </div>
                        <p class="mt-1 text-[11px] text-ink-muted">
                            Menjadi dasar perhitungan Saldo Kas Akhir di Buku Arus Kas &amp; Dashboard.
                        </p>
                    </div>
                </div>

                <div>
                    <label for="set-rest-address" class="mb-1.5 block text-xs font-bold text-ink">Alamat Lengkap Outlet</label>
                    <textarea
                        id="set-rest-address"
                        name="address"
                        rows="3"
                        maxlength="500"
                        placeholder="Jl. Merdeka No. 45, Bandung"
                        class="w-full rounded-xl border border-border-input bg-surface px-3.5 py-2.5 text-sm text-ink focus:border-brand"
                    >{{ old('address', $restaurant->address) }}</textarea>
                </div>

                {{-- Receipt Header Preview --}}
                <div class="rounded-2xl border border-dashed border-slate-300 bg-canvas p-4 text-center">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Pratinjau Header Struk Kasir</p>
                    <p class="mt-2 text-sm font-extrabold text-ink">{{ $restaurant->name }}</p>
                    <p class="mt-0.5 text-xs text-ink-muted">{{ $restaurant->address ?: 'Alamat outlet belum diisi' }}</p>
                    <p class="text-xs text-ink-muted">{{ $restaurant->phone ?: 'Nomor telepon belum diisi' }}</p>
                    <p class="mt-2 text-[11px] font-semibold text-brand-ink tabular-nums">
                        Saldo Awal Kas Aktif: {{ Format::rupiah($restaurant->opening_cash_balance) }}
                    </p>
                </div>

                <div class="flex justify-end pt-2">
                    <button
                        type="submit"
                        class="inline-flex min-h-11 items-center justify-center rounded-xl bg-brand px-5 text-sm font-bold text-white transition-colors hover:bg-brand-hover active:scale-[0.98]"
                    >
                        Simpan Profil Restoran
                    </button>
                </div>
            </form>
        </x-card>

        {{-- Right (5 cols): Owner Profile & Password Security --}}
        <div class="space-y-6 lg:col-span-5">
            <x-card>
                <div class="mb-4 flex items-center justify-between gap-2 border-b border-border-subtle pb-4">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-soft text-brand">
                            <x-icon name="user" class="h-5 w-5" />
                        </span>
                        <div>
                            <h2 class="text-base font-extrabold text-ink">Akun Pemilik</h2>
                            <p class="text-xs text-ink-muted">Akses penuh Kasir, Keuangan &amp; Asisten AI</p>
                        </div>
                    </div>
                    <x-status-badge variant="brand">Pemilik (Owner)</x-status-badge>
                </div>

                <form method="POST" action="{{ route('settings.profile.update') }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="set-owner-name" class="mb-1.5 block text-xs font-bold text-ink">Nama Lengkap Pemilik</label>
                        <input
                            id="set-owner-name"
                            type="text"
                            name="owner_name"
                            value="{{ old('owner_name', $user->name) }}"
                            required
                            maxlength="120"
                            autocomplete="name"
                            class="h-11 w-full rounded-xl border border-border-input bg-surface px-3.5 text-sm font-semibold text-ink focus:border-brand"
                        >
                    </div>

                    <div>
                        <label for="set-owner-email" class="mb-1.5 block text-xs font-bold text-ink">Alamat Email</label>
                        <input
                            id="set-owner-email"
                            type="email"
                            name="email"
                            value="{{ old('email', $user->email) }}"
                            required
                            autocomplete="email"
                            class="h-11 w-full rounded-xl border border-border-input bg-surface px-3.5 text-sm text-ink focus:border-brand"
                        >
                    </div>

                    <button
                        type="submit"
                        class="inline-flex min-h-10 w-full items-center justify-center rounded-xl bg-brand px-4 text-xs font-bold text-white transition-colors hover:bg-brand-hover active:scale-[0.98]"
                    >
                        Simpan Profil Pemilik
                    </button>
                </form>
            </x-card>

            <x-card>
                <div class="mb-4 flex items-center gap-3 border-b border-border-subtle pb-4">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-ink">
                        <x-icon name="lock" class="h-5 w-5" />
                    </span>
                    <div>
                        <h2 class="text-base font-extrabold text-ink">Ubah Kata Sandi</h2>
                        <p class="text-xs text-ink-muted">Gunakan minimal 8 karakter untuk keamanan akun.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('settings.password.update') }}" class="space-y-3.5">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="set-cur-pass" class="mb-1 block text-xs font-bold text-ink">Kata Sandi Saat Ini</label>
                        <input
                            id="set-cur-pass"
                            type="password"
                            name="current_password"
                            required
                            autocomplete="current-password"
                            class="h-10 w-full rounded-xl border border-border-input bg-surface px-3.5 text-sm text-ink focus:border-brand"
                        >
                    </div>

                    <div>
                        <label for="set-new-pass" class="mb-1 block text-xs font-bold text-ink">Kata Sandi Baru</label>
                        <input
                            id="set-new-pass"
                            type="password"
                            name="password"
                            required
                            minlength="8"
                            autocomplete="new-password"
                            class="h-10 w-full rounded-xl border border-border-input bg-surface px-3.5 text-sm text-ink focus:border-brand"
                        >
                    </div>

                    <div>
                        <label for="set-confirm-pass" class="mb-1 block text-xs font-bold text-ink">Konfirmasi Kata Sandi Baru</label>
                        <input
                            id="set-confirm-pass"
                            type="password"
                            name="password_confirmation"
                            required
                            minlength="8"
                            autocomplete="new-password"
                            class="h-10 w-full rounded-xl border border-border-input bg-surface px-3.5 text-sm text-ink focus:border-brand"
                        >
                    </div>

                    <button
                        type="submit"
                        class="inline-flex min-h-10 w-full items-center justify-center rounded-xl border border-border-input/80 bg-surface px-4 text-xs font-bold text-ink transition-colors hover:bg-slate-50"
                    >
                        Perbarui Kata Sandi
                    </button>
                </form>
            </x-card>
        </div>
    </div>
</x-layouts.app>
