@php
    use App\Support\Format;
    use Carbon\Carbon;

    $pt = $strategy['profit_target'];
    $decoy = $strategy['decoy'];
    $hh = $strategy['happy_hour'];
    $prices = $strategy['price_evaluations'];
    $totalPriceGain = collect($prices)->sum('monthly_gain');
    $periodTitle = Format::monthYear(Carbon::parse($pt['end_date'], 'Asia/Jakarta'));
@endphp

<x-layouts.app title="Asisten AI — Strategi Penjualan & Target Profit" page-title="Asisten Cerdas SERBAI" :show-search="false">
    <x-slot:headerAction>
        <span class="inline-flex h-10 items-center gap-2 rounded-full border border-border-subtle bg-canvas px-3.5 text-xs font-semibold text-ink-muted">
            <span class="h-2 w-2 rounded-full bg-brand" aria-hidden="true"></span>
            <span>Proyeksi Profit {{ $periodTitle }}</span>
        </span>
    </x-slot:headerAction>

    <div>
        <h1 id="main-content" tabindex="-1" class="sr-only">
            Asisten AI — Strategi Penjualan, Target Profit, Decoy Product &amp; Evaluasi Harga
        </h1>

        <x-ai-tabs active="strategy" :pending-count="$pendingCount" :max-slots="$maxSlots" />

        @if ($errors->any())
            <div role="alert" class="mb-5 rounded-xl border border-red-200 bg-danger-soft px-4 py-3 text-xs font-semibold text-danger-ink">
                <ul class="list-disc space-y-1 pl-4">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Section 1: Profit Target Tracker Banner --}}
        <section
            aria-labelledby="profit-target-heading"
            class="serbai-ai-card mb-6 rounded-2xl border border-indigo-300/80 bg-surface p-5 sm:p-6"
        >
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-soft text-brand">
                        <x-icon name="trending-up" class="h-5 w-5" />
                    </span>
                    <h2 id="profit-target-heading" class="text-base font-extrabold tracking-tight text-ink">
                        Target Profit Bulanan — {{ $periodTitle }}
                    </h2>
                </div>

                <button
                    type="button"
                    data-dialog-open="strategy-target-dialog"
                    class="inline-flex min-h-9 items-center gap-1.5 rounded-xl border border-border-input/80 bg-surface px-3.5 text-xs font-bold text-ink transition-colors hover:bg-slate-50"
                >
                    <span>Ubah Target</span>
                </button>
            </div>

            {{-- 3 Metric Cards --}}
            <div class="grid grid-cols-1 gap-3.5 md:grid-cols-3">
                <div class="rounded-xl border border-teal-200/80 bg-brand-soft/75 p-4">
                    <p class="text-xs font-semibold text-brand-ink">Profit Tercapai</p>
                    <p class="mt-1 text-xl font-extrabold text-brand-ink tabular-nums">
                        {{ Format::rupiah($pt['achieved']) }}
                    </p>
                </div>

                <div class="rounded-xl border border-border-subtle bg-canvas p-4">
                    <p class="text-xs font-semibold text-ink-muted">Target Profit</p>
                    <p class="mt-1 text-xl font-extrabold text-ink tabular-nums">
                        {{ Format::rupiah($pt['target_amount']) }}
                    </p>
                </div>

                <div class="rounded-xl border border-indigo-200/80 bg-ai-soft/75 p-4">
                    <p class="text-xs font-semibold text-ai-ink">Sisa Kebutuhan</p>
                    <p class="mt-1 flex flex-wrap items-baseline gap-2">
                        <span class="text-xl font-extrabold text-ai-ink tabular-nums">
                            {{ Format::rupiah($pt['remaining']) }}
                        </span>
                        <span class="text-xs font-semibold text-ai-ink/85 tabular-nums">
                            ({{ $pt['days_left'] }} hari tersisa)
                        </span>
                    </p>
                </div>
            </div>

            {{-- Progress Bar --}}
            <div class="mt-4">
                <div class="mb-1.5 flex items-center justify-between text-xs font-bold">
                    <span class="text-ink-muted">Progres Pencapaian Target</span>
                    <span class="text-brand-ink tabular-nums">{{ $pt['progress_percent'] }}%</span>
                </div>
                <div
                    role="progressbar"
                    aria-label="Progres pencapaian target profit bulanan"
                    aria-valuemin="0"
                    aria-valuemax="100"
                    aria-valuenow="{{ $pt['progress_percent'] }}"
                    class="h-2.5 w-full overflow-hidden rounded-full bg-slate-200"
                >
                    <div
                        class="h-full rounded-full bg-gradient-to-r from-brand to-ai transition-all duration-300"
                        style="width: {{ max(3, $pt['progress_percent']) }}%"
                    ></div>
                </div>
            </div>

            {{-- AI Projection Callout --}}
            <div class="mt-4 flex items-start gap-2.5 rounded-xl bg-ai-soft/85 px-4 py-3 text-xs font-medium text-ai-ink">
                <x-icon name="sparkles" class="mt-0.5 h-4 w-4 shrink-0 text-ai" />
                <p>
                    @if ($pt['remaining'] > 0)
                        Untuk mencapai target, Anda perlu tambahan profit sekitar <strong class="tabular-nums">±{{ Format::rupiah($pt['needed_per_day']) }}/hari</strong>. Terapkan strategi <strong>Decoy Product</strong> &amp; <strong>Promo Jam Sepi</strong> di bawah ini.
                    @else
                        Selamat! Target profit periode ini sudah tercapai. Pertahankan momentum dengan mengoptimalkan margin menu terlaris.
                    @endif
                </p>
            </div>
        </section>

        {{-- Section 2: Featured Strategy Card — 3-Tier Decoy Product --}}
        @if ($decoy)
            <x-card class="mb-6">
                <div class="mb-5">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <x-status-badge variant="ai">Psikologi Harga Menu</x-status-badge>
                        <h2 class="text-base font-extrabold tracking-tight text-ink">
                            Strategi Decoy Product (Psikologi Harga Menu)
                        </h2>
                    </div>
                    <p class="mt-1.5 text-xs leading-relaxed text-ink-muted">
                        AI menyusun 3 pilihan paket berjenjang agar pelanggan secara alami memilih <strong>{{ $decoy['tier3']['name'] }}</strong> yang menghasilkan margin Rupiah tertinggi.
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                    {{-- Tier 1: Pilihan Dasar --}}
                    <article class="flex flex-col justify-between rounded-2xl border border-border-subtle bg-surface p-5">
                        <div>
                            <x-status-badge variant="neutral">{{ $decoy['tier1']['badge'] }}</x-status-badge>
                            <h3 class="mt-3 text-base font-extrabold text-ink">{{ $decoy['tier1']['name'] }}</h3>
                            <p class="mt-1 text-2xl font-extrabold text-ink tabular-nums">
                                {{ Format::rupiah($decoy['tier1']['price']) }}
                            </p>
                            <p class="mt-1.5 text-xs text-ink-muted">{{ $decoy['tier1']['composition'] }}</p>
                        </div>

                        <div class="mt-6 flex items-center justify-between border-t border-border-subtle pt-3 text-xs">
                            <span class="font-medium text-ink-muted">Margin / Porsi</span>
                            <span class="text-sm font-extrabold text-ink tabular-nums">
                                {{ Format::rupiah($decoy['tier1']['margin_rp']) }}
                            </span>
                        </div>
                    </article>

                    {{-- Tier 2: Decoy Product --}}
                    <article class="flex flex-col justify-between rounded-2xl border-2 border-amber-400 bg-surface p-5">
                        <div>
                            <x-status-badge variant="warning">{{ $decoy['tier2']['badge'] }}</x-status-badge>
                            <h3 class="mt-3 text-base font-extrabold text-ink">{{ $decoy['tier2']['name'] }}</h3>
                            <p class="mt-1 text-2xl font-extrabold text-ink tabular-nums">
                                {{ Format::rupiah($decoy['tier2']['price']) }}
                            </p>
                            <p class="mt-1.5 text-xs text-ink-muted">{{ $decoy['tier2']['composition'] }}</p>

                            <p class="mt-4 rounded-xl bg-warning-soft px-3 py-2 text-[11px] font-bold text-warning-ink">
                                {{ $decoy['tier2']['note'] }}
                            </p>
                        </div>

                        <div class="mt-5 flex items-center justify-between border-t border-amber-200/80 pt-3 text-xs">
                            <span class="font-medium text-ink-muted">Margin / Porsi</span>
                            <span class="text-sm font-extrabold text-ink tabular-nums">
                                {{ Format::rupiah($decoy['tier2']['margin_rp']) }}
                            </span>
                        </div>
                    </article>

                    {{-- Tier 3: Target Utama AI --}}
                    <article class="flex flex-col justify-between rounded-2xl border-2 border-brand bg-brand-soft/45 p-5">
                        <div>
                            <span class="inline-flex items-center gap-1 rounded-full bg-brand px-3 py-1 text-[11px] font-bold text-white">
                                <x-icon name="sparkles" class="h-3 w-3" />
                                <span>{{ $decoy['tier3']['badge'] }}</span>
                            </span>
                            <h3 class="mt-3 text-base font-extrabold text-ink">{{ $decoy['tier3']['name'] }}</h3>
                            <p class="mt-1 text-2xl font-extrabold text-brand-ink tabular-nums">
                                {{ Format::rupiah($decoy['tier3']['price']) }}
                            </p>
                            <p class="mt-1.5 text-xs text-ink-muted">{{ $decoy['tier3']['composition'] }}</p>

                            <p class="mt-4 rounded-xl bg-surface px-3 py-2 text-[11px] font-bold text-brand-ink ring-1 ring-teal-200 tabular-nums">
                                Hanya tambah {{ Format::rupiah($decoy['tier3']['diff_from_decoy']) }} dari Paket Plus!
                            </p>
                        </div>

                        <div class="mt-5 flex items-center justify-between border-t border-teal-200 pt-3 text-xs">
                            <span class="font-semibold text-brand-ink">Margin / Porsi</span>
                            <span class="text-sm font-extrabold text-brand-ink tabular-nums">
                                {{ Format::rupiah($decoy['tier3']['margin_rp']) }}
                            </span>
                        </div>
                    </article>
                </div>

                {{-- Decoy Bottom Action Row --}}
                <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-border-subtle pt-4">
                    <x-status-badge variant="brand" class="px-3 py-1.5 tabular-nums">
                        <x-icon name="trending-up" class="h-3.5 w-3.5" />
                        <span>+{{ Format::rupiah($decoy['monthly_potential']) }} potensi profit/bulan</span>
                    </x-status-badge>

                    <form method="POST" action="{{ route('ai.strategy.apply-bundle') }}">
                        @csrf
                        <input type="hidden" name="name" value="{{ $decoy['tier3']['name'] }} (Decoy Target)">
                        <input type="hidden" name="description" value="Paket target utama strategi Decoy Product dari Asisten AI ({{ $decoy['tier3']['composition'] }}).">
                        <input type="hidden" name="type" value="decoy">
                        <input type="hidden" name="promo_price" value="{{ $decoy['tier3']['price'] }}">
                        @foreach ($decoy['tier3']['items'] as $idx => $item)
                            <input type="hidden" name="items[{{ $idx }}][product_id]" value="{{ $item['product_id'] }}">
                            <input type="hidden" name="items[{{ $idx }}][quantity]" value="{{ $item['quantity'] }}">
                            <input type="hidden" name="items[{{ $idx }}][item_role]" value="{{ $item['item_role'] }}">
                        @endforeach

                        <button
                            type="submit"
                            class="inline-flex min-h-10 items-center gap-1.5 rounded-xl bg-brand px-4 text-xs font-bold text-white transition-colors hover:bg-brand-hover active:scale-[0.98]"
                        >
                            <x-icon name="check-circle" class="h-4 w-4" />
                            <span>Terapkan sebagai Promo Bundling</span>
                        </button>
                    </form>
                </div>
            </x-card>
        @endif

        {{-- Section 3: 2 Side-by-Side Strategy Cards (Happy Hour & Menu Engineering) --}}
        <div class="mb-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
            {{-- Left: Happy Hour Strategy --}}
            <x-card class="flex flex-col justify-between gap-4">
                <div class="space-y-4">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-culinary-soft text-culinary">
                            <x-icon name="clock" class="h-5 w-5" />
                        </span>
                        <h2 class="text-base font-extrabold text-ink">
                            Strategi Promo Jam Sepi (Happy Hour {{ $hh['window_label'] }})
                        </h2>
                    </div>

                    {{-- Hourly Bar Chart --}}
                    <div class="rounded-2xl border border-border-subtle bg-canvas p-4">
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                            <p class="text-xs font-semibold text-ink-muted">Rata-Rata Transaksi per Jam (WIB)</p>
                            <x-status-badge variant="warning" class="tabular-nums">
                                Turun {{ $hh['drop_percent'] }}% di {{ $hh['window_label'] }}
                            </x-status-badge>
                        </div>

                        <div class="grid h-28 grid-cols-9 items-end gap-2 pt-2" aria-hidden="true">
                            @foreach ($hh['bars'] as $bar)
                                <div class="flex h-full flex-col items-center justify-end gap-1.5">
                                    <div
                                        class="w-full rounded-t-lg transition-all {{ $bar['is_dead'] ? 'bg-culinary-accent' : 'bg-brand' }}"
                                        style="height: {{ $bar['height_pct'] }}%"
                                        title="Jam {{ $bar['hour'] }}:00 — {{ $bar['count'] }} transaksi"
                                    ></div>
                                    <span class="text-[11px] font-bold tabular-nums {{ $bar['is_dead'] ? 'text-warning-ink' : 'text-ink-muted' }}">
                                        {{ $bar['hour'] }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                        <p class="sr-only">
                            Analisis pola jam transaksi menunjukkan penurunan sekitar {{ $hh['drop_percent'] }} persen pada jendela {{ $hh['window_label'] }} WIB.
                        </p>
                    </div>

                    @if ($hh['bundle'])
                        <div class="flex items-start gap-2.5 rounded-xl bg-ai-soft/85 px-4 py-3 text-xs leading-relaxed text-ai-ink">
                            <x-icon name="sparkles" class="mt-0.5 h-4 w-4 shrink-0 text-ai" />
                            <p>
                                Tawarkan paket <strong>{{ $hh['bundle']['composition'] }}</strong> seharga
                                <strong class="tabular-nums">{{ Format::rupiah($hh['bundle']['promo_price']) }}</strong>
                                khusus jam {{ $hh['window_label'] }} untuk mengisi jam sepi dengan margin tetap
                                <strong class="tabular-nums">{{ $hh['bundle']['margin_percent'] }}%</strong>.
                            </p>
                        </div>
                    @endif
                </div>

                @if ($hh['bundle'])
                    <div class="flex items-center justify-between gap-3 border-t border-border-subtle pt-4">
                        <p class="text-xs font-extrabold text-brand-ink tabular-nums">
                            +{{ Format::rupiah($hh['bundle']['monthly_potential']) }} / bulan
                        </p>

                        <form method="POST" action="{{ route('ai.strategy.apply-bundle') }}">
                            @csrf
                            <input type="hidden" name="name" value="{{ $hh['bundle']['name'] }}">
                            <input type="hidden" name="description" value="Promo khusus jam sepi {{ $hh['window_label'] }} WIB dari Asisten AI.">
                            <input type="hidden" name="type" value="bundling">
                            <input type="hidden" name="promo_price" value="{{ $hh['bundle']['promo_price'] }}">
                            @foreach ($hh['bundle']['items'] as $idx => $item)
                                <input type="hidden" name="items[{{ $idx }}][product_id]" value="{{ $item['product_id'] }}">
                                <input type="hidden" name="items[{{ $idx }}][quantity]" value="{{ $item['quantity'] }}">
                                <input type="hidden" name="items[{{ $idx }}][item_role]" value="{{ $item['item_role'] }}">
                            @endforeach

                            <button
                                type="submit"
                                class="inline-flex min-h-10 items-center gap-1.5 rounded-xl bg-brand px-4 text-xs font-bold text-white transition-colors hover:bg-brand-hover active:scale-[0.98]"
                            >
                                <x-icon name="tag" class="h-3.5 w-3.5" />
                                <span>Buat Promo</span>
                            </button>
                        </form>
                    </div>
                @endif
            </x-card>

            {{-- Right: Menu Engineering & Suggested Price Approval (with Stale Check) --}}
            <x-card class="flex flex-col justify-between gap-4">
                <div class="space-y-4">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-ai-soft text-ai">
                            <x-icon name="banknote" class="h-5 w-5" />
                        </span>
                        <div>
                            <h2 class="text-base font-extrabold text-ink">Evaluasi Harga Menu (Menu Engineering)</h2>
                            <p class="text-xs text-ink-muted">Menu terlaris dengan peluang optimasi harga saran (*stale-checked*).</p>
                        </div>
                    </div>

                    @if (count($prices) === 0)
                        <x-empty-state
                            icon="check-circle"
                            title="Seluruh harga menu sudah optimal"
                            description="Margin semua produk aktif berada di atas target restoran."
                        />
                    @else
                        <div class="space-y-3">
                            @foreach ($prices as $row)
                                <div class="rounded-2xl border border-border-subtle bg-canvas p-4">
                                    <div class="flex flex-wrap items-start justify-between gap-2">
                                        <div>
                                            <p class="text-sm font-extrabold text-ink">{{ $row['name'] }}</p>
                                            <p class="mt-0.5 text-xs font-medium text-ink-muted tabular-nums">
                                                {{ $row['monthly_qty'] }} porsi/bln • Margin {{ $row['current_margin_percent'] }}% → {{ $row['projected_margin_percent'] }}%
                                            </p>
                                        </div>
                                        <x-status-badge variant="brand" class="tabular-nums">
                                            +{{ Format::rupiah($row['monthly_gain']) }}/bln
                                        </x-status-badge>
                                    </div>

                                    <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-border-subtle pt-3">
                                        <p class="text-xs font-bold text-brand-ink tabular-nums">
                                            Saran naikkan {{ Format::rupiah($row['current_price']) }} → {{ Format::rupiah($row['suggested_price']) }}
                                        </p>

                                        <form method="POST" action="{{ $row['apply_url'] }}">
                                            @csrf
                                            <input type="hidden" name="new_price" value="{{ $row['suggested_price'] }}">
                                            <input type="hidden" name="cost_snapshot" value="{{ $row['cost_snapshot'] }}">
                                            @if ($row['recommendation_id'])
                                                <input type="hidden" name="recommendation_id" value="{{ $row['recommendation_id'] }}">
                                            @endif
                                            <button
                                                type="submit"
                                                @disabled($row['is_stale'])
                                                class="inline-flex min-h-8 items-center rounded-lg px-3 text-xs font-bold transition-colors {{ $row['is_stale']
                                                    ? 'cursor-not-allowed bg-slate-200 text-slate-500'
                                                    : 'bg-brand text-white hover:bg-brand-hover' }}"
                                            >
                                                {{ $row['is_stale'] ? 'HPP Berubah (Refresh)' : 'Terapkan Harga' }}
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="flex items-center justify-between gap-3 border-t border-border-subtle pt-4">
                    <p class="text-xs font-extrabold text-ai-ink tabular-nums">
                        Total potensi: +{{ Format::rupiah($totalPriceGain) }} / bulan
                    </p>
                    <a
                        href="{{ route('products.index') }}"
                        class="inline-flex min-h-9 items-center gap-1.5 rounded-xl border border-border-subtle bg-surface px-3.5 text-xs font-bold text-ink hover:bg-slate-50"
                    >
                        <span>Lihat Semua HPP</span>
                        <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                    </a>
                </div>
            </x-card>
        </div>

        {{-- Execution Trace Panel --}}
        @if ($recentLogs->isNotEmpty())
            <details class="rounded-2xl border border-border-subtle bg-surface px-5 py-3.5">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-2 text-xs font-bold text-ink-muted hover:text-ink">
                    <span class="flex items-center gap-2">
                        <x-icon name="clock" class="h-4 w-4 text-ai" />
                        <span>Jejak Eksekusi Agen AI Terbaru ({{ $recentLogs->count() }} log)</span>
                    </span>
                    <span class="text-ai-ink">Lihat Detail</span>
                </summary>
                <ol class="mt-3 space-y-2 border-t border-border-subtle pt-3 text-xs">
                    @foreach ($recentLogs as $log)
                        <li class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-border-subtle bg-canvas px-3.5 py-2">
                            <div class="flex items-center gap-2">
                                <code class="font-bold text-ink">{{ $log->tool_name }}</code>
                                <span class="text-[11px] text-ink-muted">({{ $log->workflow_type }})</span>
                            </div>
                            <span class="text-[11px] font-semibold text-ink-muted tabular-nums">
                                {{ $log->status->label() }} • {{ $log->latency_ms }} ms
                            </span>
                        </li>
                    @endforeach
                </ol>
            </details>
        @endif
    </div>

    {{-- Modal: Ubah Target Profit Bulanan --}}
    <dialog
        id="strategy-target-dialog"
        aria-labelledby="st-dialog-title"
        class="m-auto w-[calc(100%-2rem)] max-w-md rounded-2xl border border-border-subtle bg-surface p-0 text-ink shadow-2xl"
    >
        <div class="flex items-center justify-between border-b border-border-subtle px-6 py-4">
            <h2 id="st-dialog-title" class="text-base font-extrabold text-ink">Ubah Target Profit Bulanan</h2>
            <button type="button" data-dialog-close aria-label="Tutup modal" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-ink-muted hover:bg-slate-100">
                <x-icon name="x" class="h-5 w-5" />
            </button>
        </div>

        <form method="POST" action="{{ route('ai.strategy.target') }}" class="space-y-4 px-6 py-5">
            @csrf

            <div>
                <label for="st-amount" class="mb-1 block text-xs font-bold text-ink">Target Profit (Rp)</label>
                <input
                    id="st-amount"
                    type="number"
                    step="500000"
                    min="100000"
                    name="target_amount"
                    value="{{ (int) round($pt['target_amount']) }}"
                    required
                    class="h-11 w-full rounded-xl border border-border-input bg-surface px-3.5 text-base font-extrabold text-ink tabular-nums"
                >
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="st-start" class="mb-1 block text-xs font-bold text-ink">Tanggal Mulai</label>
                    <input id="st-start" type="date" name="start_date" value="{{ $pt['start_date'] }}" required class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-xs text-ink tabular-nums">
                </div>
                <div>
                    <label for="st-end" class="mb-1 block text-xs font-bold text-ink">Tanggal Berakhir</label>
                    <input id="st-end" type="date" name="end_date" value="{{ $pt['end_date'] }}" required class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-xs text-ink tabular-nums">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3 border-t border-border-subtle pt-4">
                <button type="button" data-dialog-close class="inline-flex min-h-10 items-center justify-center rounded-xl border border-border-subtle bg-surface px-4 text-xs font-bold text-ink hover:bg-slate-50">
                    Batal
                </button>
                <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-xl bg-brand px-4 text-xs font-bold text-white hover:bg-brand-hover">
                    Simpan Target
                </button>
            </div>
        </form>
    </dialog>
</x-layouts.app>
