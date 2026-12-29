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
        {{-- Left (7 cols): Restaurant Profile & QRIS Payment Settings --}}
        <div class="space-y-6 lg:col-span-7">
        <x-card>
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

        {{-- QRIS Payment Settings Card --}}
        <x-card>
            <div
                data-payment-settings-root
                data-test-url="{{ route('settings.payment.test') }}"
                data-validate-qris-url="{{ route('settings.payment.validate-qris') }}"
            >
                <div class="mb-5 flex flex-wrap items-center justify-between gap-3 border-b border-border-subtle pb-4">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-soft text-brand">
                            <x-icon name="qr-code" class="h-5 w-5" />
                        </span>
                        <div>
                            <h2 class="text-base font-extrabold text-ink">Pengaturan Pembayaran QRIS</h2>
                            <p class="text-xs text-ink-muted">Atur mode QRIS untuk layar Kasir (POS): QRIS Warung lokal atau otomatis via Midtrans.</p>
                        </div>
                    </div>
                    <x-status-badge :variant="$paymentSettings['qris_mode'] === 'gateway' ? 'warning' : 'success'">
                        {{ $paymentSettings['badge_label'] }}
                    </x-status-badge>
                </div>

                <form method="POST" action="{{ route('settings.payment.update') }}" enctype="multipart/form-data" class="space-y-5">
                    @csrf
                    @method('PUT')

                    <fieldset>
                        <legend class="mb-2 text-xs font-bold text-ink">Mode QRIS Aktif</legend>
                        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                            @foreach ($qrisModes as $mode)
                                <label class="cursor-pointer">
                                    <input
                                        type="radio"
                                        name="qris_mode"
                                        value="{{ $mode->value }}"
                                        @checked(old('qris_mode', $paymentSettings['qris_mode']) === $mode->value)
                                        class="peer sr-only"
                                    >
                                    <span class="flex h-full flex-col rounded-xl border border-border-subtle bg-canvas px-4 py-3 transition-colors peer-checked:border-brand peer-checked:bg-brand-soft peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand">
                                        <span class="text-sm font-bold text-ink">{{ $mode->label() }}</span>
                                        <span class="mt-0.5 text-[11px] text-ink-muted">
                                            {{ $mode->value === 'local'
                                                ? 'Tanpa biaya MDR • konfirmasi manual di kasir.'
                                                : 'Deteksi lunas otomatis (Webhook + Polling + Sandbox).' }}
                                        </span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    {{-- Panel QRIS Warung (Lokal) --}}
                    <div data-panel-local class="space-y-4 rounded-2xl border border-border-subtle bg-canvas p-4">
                        <div>
                            <label for="set-qris-payload" class="mb-1 block text-xs font-bold text-ink">
                                Kode / Payload QRIS Statis Warung (Opsional)
                            </label>
                            <p class="mb-2 text-[11px] text-ink-muted">
                                Tempel teks hasil scan QRIS statis toko Anda (berawalan <code>000201...</code>) agar Kasir otomatis membuat QRIS dinamis bernominal pas (0% potongan).
                            </p>
                            <textarea
                                id="set-qris-payload"
                                name="qris_static_payload"
                                rows="3"
                                maxlength="1024"
                                data-qris-payload-input
                                placeholder="00020101021126..."
                                class="w-full rounded-xl border border-border-input bg-surface px-3 py-2 font-mono text-xs text-ink focus:border-brand"
                            >{{ old('qris_static_payload', $restaurant->qris_static_payload) }}</textarea>

                            <div class="mt-2 flex flex-wrap items-center gap-2">
                                <button
                                    type="button"
                                    data-validate-qris-btn
                                    class="inline-flex min-h-9 items-center gap-1.5 rounded-lg border border-border-input/80 bg-surface px-3 text-xs font-bold text-ink hover:bg-slate-50"
                                >
                                    <x-icon name="check-circle" class="h-3.5 w-3.5 text-brand" />
                                    <span>Validasi &amp; Pratinjau EMVCo</span>
                                </button>
                            </div>
                            <p data-validate-qris-result aria-live="polite" class="mt-2 text-xs font-semibold"></p>

                            <div data-qris-preview-wrap class="mt-3 hidden items-center gap-3 rounded-xl border border-border-subtle bg-surface p-3">
                                <div data-qris-preview-svg class="h-24 w-24 shrink-0 rounded-lg border border-border-subtle bg-white p-1.5 [&>svg]:h-full [&>svg]:w-full"></div>
                                <div class="min-w-0 text-xs">
                                    <p data-qris-preview-merchant class="font-bold text-ink"></p>
                                    <p data-qris-preview-meta class="mt-0.5 text-[11px] text-ink-muted tabular-nums"></p>
                                </div>
                            </div>
                        </div>

                        <div class="border-t border-border-subtle pt-4">
                            <label for="set-qris-image" class="mb-1 block text-xs font-bold text-ink">
                                Atau Unggah Gambar QRIS Statis (JPG/PNG/WebP, maks. 2 MB)
                            </label>
                            <input
                                id="set-qris-image"
                                type="file"
                                name="qris_image"
                                accept=".jpg,.jpeg,.png,.webp"
                                class="block w-full text-xs text-ink-muted file:mr-3 file:rounded-lg file:border-0 file:bg-brand-soft file:px-3 file:py-2 file:text-xs file:font-bold file:text-brand-ink hover:file:bg-teal-100"
                            >
                            @if ($paymentSettings['qris_image_url'])
                                <div class="mt-3 flex items-center gap-3 rounded-xl border border-border-subtle bg-surface p-3">
                                    <img
                                        src="{{ $paymentSettings['qris_image_url'] }}"
                                        alt="Gambar QRIS statis warung"
                                        class="h-20 w-20 rounded-lg border border-border-subtle object-contain bg-white"
                                    >
                                    <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-danger-ink">
                                        <input type="checkbox" name="remove_qris_image" value="1" class="rounded border-border-input">
                                        <span>Hapus gambar QRIS saat ini</span>
                                    </label>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Panel QRIS Otomatis (Midtrans) --}}
                    <div data-panel-gateway class="hidden space-y-4 rounded-2xl border border-border-subtle bg-canvas p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="text-xs font-bold text-ink">Koneksi Midtrans Core API v2</p>
                                <p class="text-[11px] text-ink-muted">
                                    Status kredensial:
                                    @if ($paymentSettings['credential_source'] === 'custom')
                                        <strong class="text-brand-ink">Kunci Kustom Restoran</strong>
                                    @elseif ($paymentSettings['credential_source'] === 'system_sandbox')
                                        <strong class="text-warning-ink">Sandbox Bawaan Sistem</strong>
                                    @elseif ($paymentSettings['credential_source'] === 'local_simulator')
                                        <strong class="text-warning-ink">Simulator Sandbox Lokal</strong>
                                    @else
                                        <strong class="text-danger-ink">Belum Dikonfigurasi</strong>
                                    @endif
                                </p>
                            </div>
                        </div>

                        <div>
                            <label for="set-gateway-env" class="mb-1.5 block text-xs font-bold text-ink">Environment Midtrans</label>
                            <select
                                id="set-gateway-env"
                                name="payment_gateway_environment"
                                class="h-10 w-full rounded-xl border border-border-input bg-surface px-3.5 text-sm font-semibold text-ink focus:border-brand"
                            >
                                @foreach ($gatewayEnvironments as $env)
                                    <option value="{{ $env->value }}" @selected(old('payment_gateway_environment', $paymentSettings['environment']) === $env->value)>
                                        {{ $env->label() }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="set-midtrans-server-key" class="mb-1 block text-xs font-bold text-ink">Server Key (Opsional di Sandbox)</label>
                                <input
                                    id="set-midtrans-server-key"
                                    type="password"
                                    name="midtrans_server_key"
                                    autocomplete="off"
                                    placeholder="{{ $paymentSettings['server_key_masked'] ?: 'SB-Mid-server-...' }}"
                                    class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-xs text-ink focus:border-brand"
                                >
                                <p class="mt-1 text-[11px] text-ink-muted">
                                    {{ $paymentSettings['server_key_masked'] ? 'Kosongkan untuk mempertahankan kunci tersimpan.' : 'Tersimpan terenkripsi per restoran.' }}
                                </p>
                            </div>

                            <div>
                                <label for="set-midtrans-client-key" class="mb-1 block text-xs font-bold text-ink">Client Key (Opsional)</label>
                                <input
                                    id="set-midtrans-client-key"
                                    type="password"
                                    name="midtrans_client_key"
                                    autocomplete="off"
                                    placeholder="SB-Mid-client-..."
                                    class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-xs text-ink focus:border-brand"
                                >
                            </div>
                        </div>

                        @if ($paymentSettings['has_custom_credentials'])
                            <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-danger-ink">
                                <input type="checkbox" name="clear_gateway_credentials" value="1" class="rounded border-border-input">
                                <span>Hapus kunci Midtrans tersimpan untuk environment ini</span>
                            </label>
                        @endif

                        <div>
                            <label for="set-webhook-url" class="mb-1 block text-xs font-bold text-ink">Webhook Notification URL</label>
                            <div class="flex gap-2">
                                <input
                                    id="set-webhook-url"
                                    type="text"
                                    readonly
                                    data-webhook-url-input
                                    value="{{ $paymentSettings['webhook_url'] }}"
                                    class="h-10 flex-1 rounded-xl border border-border-subtle bg-surface px-3 font-mono text-[11px] text-ink-muted"
                                >
                                <button
                                    type="button"
                                    data-copy-webhook-btn
                                    class="inline-flex h-10 shrink-0 items-center gap-1.5 rounded-xl border border-border-input/80 bg-surface px-3 text-xs font-bold text-ink hover:bg-slate-50"
                                >
                                    <x-icon name="copy" class="h-3.5 w-3.5" />
                                    <span>Salin</span>
                                </button>
                            </div>
                            <p data-copy-webhook-status aria-live="polite" class="mt-1 text-[11px] font-semibold text-brand-ink"></p>
                        </div>

                        <div>
                            <button
                                type="button"
                                data-test-gateway-btn
                                class="inline-flex min-h-9 items-center gap-1.5 rounded-lg border border-border-input/80 bg-surface px-3.5 text-xs font-bold text-ink hover:bg-slate-50"
                            >
                                <x-icon name="refresh" class="h-3.5 w-3.5" />
                                <span>Uji Koneksi Midtrans</span>
                            </button>
                            <p data-test-gateway-result aria-live="polite" class="mt-2 text-xs font-semibold"></p>
                        </div>
                    </div>

                    <div class="flex justify-end pt-1">
                        <button
                            type="submit"
                            class="inline-flex min-h-11 items-center justify-center rounded-xl bg-brand px-5 text-sm font-bold text-white transition-colors hover:bg-brand-hover active:scale-[0.98]"
                        >
                            Simpan Pengaturan QRIS
                        </button>
                    </div>
                </form>
            </div>
        </x-card>
        </div>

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
