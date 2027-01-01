@php
    use App\Enums\ChatSender;
    use App\Support\Format;

    $quickPrompts = [
        'Tampilkan best seller dan worst seller bulan ini',
        'Hitung estimasi profit minggu ini',
        'Bahan baku mana yang harganya paling naik?',
        'Simulasi harga GoFood komisi 20% untuk target Rp 20.000',
    ];

    $queueFull = $pendingCount >= $maxSlots;
@endphp

<x-layouts.app
    title="AI Chatbot Bisnis"
    page-title="AI Chatbot Bisnis"
    :show-search="false"
>
    <x-slot:headerAction>
        <div
            class="inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-brand-soft px-3.5 py-1.5 text-xs font-semibold text-brand-hover"
            role="status"
        >
            <span class="h-2 w-2 rounded-full bg-brand" aria-hidden="true"></span>
            <span class="hidden sm:inline">Terhubung ke Data {{ $restaurant->name }} &bull; Real-time</span>
            <span class="sm:hidden">Data Real-time</span>
        </div>
    </x-slot:headerAction>

    <div id="main-content" class="space-y-4">
        <h1 class="sr-only">AI Chatbot Bisnis — {{ $restaurant->name }}</h1>

        @if ($errors->any())
            <div
                role="alert"
                class="flex items-start gap-2.5 rounded-xl border border-red-200 bg-danger-soft px-4 py-3 text-sm font-medium text-danger-ink"
            >
                <x-icon name="alert-triangle" class="mt-0.5 h-4 w-4 shrink-0" />
                <div>
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            </div>
        @endif

        <section
            aria-label="Ruang kerja AI Chatbot Bisnis"
            class="grid min-h-[620px] grid-cols-1 overflow-hidden rounded-2xl border border-border-subtle bg-surface shadow-xs lg:h-[calc(100vh-132px)] lg:grid-cols-12"
        >
            {{-- Left Pane: Riwayat Percakapan --}}
            <aside
                aria-label="Riwayat percakapan"
                class="flex min-h-0 flex-col border-b border-border-subtle bg-surface lg:col-span-3 lg:border-r lg:border-b-0"
            >
                <div class="space-y-3 border-b border-slate-100 p-4">
                    <form method="POST" action="{{ route('ai.chat.sessions.store') }}">
                        @csrf
                        <button
                            type="submit"
                            class="inline-flex w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-ai px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition-colors hover:bg-ai-hover active:scale-[0.99]"
                        >
                            <x-icon name="plus" class="h-4 w-4" />
                            <span>Percakapan Baru</span>
                        </button>
                    </form>

                    <div class="relative">
                        <label for="chat-session-search" class="sr-only">Cari riwayat percakapan</label>
                        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-ink-muted">
                            <x-icon name="search" class="h-4 w-4" />
                        </span>
                        <input
                            id="chat-session-search"
                            type="search"
                            data-chat-session-search
                            placeholder="Cari riwayat chat..."
                            autocomplete="off"
                            class="h-10 w-full rounded-xl border border-border-input/75 bg-canvas pr-3 pl-9 text-sm text-ink placeholder:text-ink-muted/85 transition-colors focus:border-ai focus:bg-surface"
                        >
                    </div>
                </div>

                <div class="flex-1 space-y-4 overflow-y-auto p-3">
                    @foreach ($groupedSessions as $groupLabel => $items)
                        @if (count($items) > 0)
                            <div data-chat-session-group>
                                <p class="px-2.5 pb-1.5 text-[11px] font-bold tracking-wide text-ink-muted uppercase">
                                    {{ $groupLabel }}
                                </p>
                                <ul class="space-y-1">
                                    @foreach ($items as $item)
                                        @php
                                            $s = $item['session'];
                                            $isActive = $s->id === $activeSession->id;
                                        @endphp
                                        <li
                                            data-chat-session-item
                                            data-search-text="{{ mb_strtolower($s->title) }}"
                                            class="group flex items-start gap-1 rounded-xl border transition-colors {{ $isActive ? 'border-indigo-200/80 bg-ai-soft' : 'border-transparent hover:bg-slate-50' }}"
                                        >
                                            <a
                                                href="{{ route('ai.chat', ['session' => $s->id]) }}"
                                                @if ($isActive) aria-current="page" @endif
                                                class="flex min-w-0 flex-1 items-start justify-between gap-2 px-3 py-2.5 text-left"
                                            >
                                                <span
                                                    @if ($isActive) data-active-session-sidebar-title @endif
                                                    class="line-clamp-2 text-xs leading-snug {{ $isActive ? 'font-bold text-ai-ink' : 'font-medium text-ink' }}"
                                                >
                                                    {{ $s->title }}
                                                </span>
                                                <span class="shrink-0 pt-0.5 text-[11px] font-medium tabular-nums {{ $isActive ? 'text-ai-ink/80' : 'text-ink-muted' }}">
                                                    {{ $item['time_label'] }}
                                                </span>
                                            </a>

                                            <form
                                                method="POST"
                                                action="{{ route('ai.chat.sessions.destroy', $s) }}"
                                                class="shrink-0 pt-1.5 pr-1.5"
                                                onsubmit="return confirm('Hapus riwayat percakapan ini?')"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button
                                                    type="submit"
                                                    aria-label="Hapus percakapan {{ $s->title }}"
                                                    class="inline-flex h-7 w-7 cursor-pointer items-center justify-center rounded-lg text-ink-muted/70 transition-colors hover:bg-danger-soft hover:text-danger-ink focus:text-danger-ink"
                                                >
                                                    <x-icon name="trash" class="h-3.5 w-3.5" />
                                                </button>
                                            </form>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    @endforeach

                    <p
                        data-chat-session-empty
                        class="hidden rounded-xl border border-dashed border-border-subtle px-3 py-5 text-center text-xs text-ink-muted"
                    >
                        Tidak ada riwayat percakapan yang cocok.
                    </p>
                </div>
            </aside>

            {{-- Right Pane: Area Percakapan Aktif --}}
            <div class="flex min-h-0 flex-col bg-canvas lg:col-span-9">
                {{-- Header Percakapan --}}
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border-subtle bg-surface px-5 py-3.5">
                    <div class="flex min-w-0 items-center gap-2.5">
                        <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-ai-soft text-ai">
                            <x-icon name="chat" class="h-4 w-4" />
                        </span>
                        <h2
                            id="chat-active-title"
                            class="truncate text-sm font-bold text-ink sm:text-base"
                        >
                            {{ $activeSession->title }}
                        </h2>
                    </div>

                    <p class="shrink-0 text-xs font-medium text-ink-muted tabular-nums">
                        {{ number_format($analyzedSalesCount, 0, ',', '.') }} Transaksi Kasir Dianalisis
                    </p>
                </div>

                {{-- Daftar Pesan --}}
                <div
                    id="chat-thread"
                    data-chat-thread
                    aria-live="polite"
                    aria-relevant="additions"
                    class="flex-1 space-y-5 overflow-y-auto px-4 py-5 sm:px-6"
                >
                    @if ($activeSession->messages->isEmpty())
                        <div class="flex max-w-3xl items-start gap-3">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-indigo-200 bg-ai-soft text-ai">
                                <x-icon name="sparkles" class="h-4 w-4" />
                            </div>
                            <div class="flex-1 space-y-2.5 rounded-2xl rounded-tl-sm border border-indigo-200/80 bg-surface p-4 shadow-xs sm:p-5">
                                <p class="text-sm font-bold text-ink">
                                    Halo, {{ auth()->user()->name }}! Saya Asisten Bisnis AI untuk {{ $restaurant->name }}.
                                </p>
                                <p class="text-sm leading-relaxed text-ink-muted">
                                    Saya terhubung langsung ke data transaksi kasir, buku arus kas, stok bahan baku, dan resep HPP restoran Anda.
                                    Pilih salah satu pertanyaan cepat di bawah atau ketik pertanyaan Anda sendiri—misalnya soal menu terlaris &amp; paling sepi, estimasi profit minggu ini, kenaikan harga bahan, atau simulasi harga tayang GoFood/GrabFood.
                                </p>
                            </div>
                        </div>
                    @endif

                    @foreach ($activeSession->messages as $msg)
                        @if ($msg->sender === ChatSender::User)
                            <div class="flex flex-col items-end">
                                <div class="max-w-2xl rounded-2xl rounded-tr-sm bg-brand px-4 py-3 text-sm leading-relaxed text-white shadow-xs">
                                    {!! nl2br(e($msg->message), false) !!}
                                </div>
                                <span class="mt-1 text-[11px] font-medium text-ink-muted tabular-nums">
                                    {{ Format::dateTimeShort($msg->created_at) }}
                                </span>
                            </div>
                        @else
                            @php
                                $meta = is_array($msg->metadata) ? $msg->metadata : [];
                                $isError = (bool) ($meta['is_error'] ?? false);
                                $widgetType = $meta['widget_type'] ?? null;
                                $bestSellers = is_array($meta['best_sellers'] ?? null) ? $meta['best_sellers'] : [];
                                $worstSellers = is_array($meta['worst_sellers'] ?? null) ? $meta['worst_sellers'] : [];
                                $lowStock = is_array($meta['low_stock'] ?? null) ? $meta['low_stock'] : [];
                                $priceSpikes = is_array($meta['price_spikes'] ?? null) ? $meta['price_spikes'] : [];
                                $priceHistoryLabels = is_array($meta['chart_labels'] ?? null) ? $meta['chart_labels'] : [];
                                $priceHistoryValues = is_array($meta['chart_values'] ?? null) ? $meta['chart_values'] : [];
                                $priceHistoryName = (string) ($meta['ingredient_name'] ?? '');
                                $cashflowLabels = is_array($meta['chart_labels'] ?? null) ? $meta['chart_labels'] : [];
                                $cashflowFullDates = is_array($meta['chart_full_dates'] ?? null) ? $meta['chart_full_dates'] : [];
                                $cashInValues = is_array($meta['cash_in'] ?? null) ? $meta['cash_in'] : [];
                                $cashOutValues = is_array($meta['cash_out'] ?? null) ? $meta['cash_out'] : [];
                                $cashflowMaxValue = max(1, (float) (array_merge($cashInValues, $cashOutValues) !== []
                                    ? max(array_map('floatval', array_merge($cashInValues, $cashOutValues)))
                                    : 0));
                                $cashInTotal = array_sum(array_map('floatval', $cashInValues));
                                $cashOutTotal = array_sum(array_map('floatval', $cashOutValues));
                                $menuComparisonProducts = is_array($meta['products'] ?? null) ? $meta['products'] : [];
                                $groundingSources = array_values(array_filter(
                                    is_array($meta['sources'] ?? null) ? $meta['sources'] : [],
                                    fn ($s): bool => is_array($s) && is_string($s['url'] ?? null) && preg_match('#^https?://#i', $s['url']) === 1
                                ));
                                $toolTraces = is_array($meta['tool_traces'] ?? null) ? $meta['tool_traces'] : [];
                                $showBundleActions = ! $isError && ($widgetType === 'sales_ranking' || ! empty($meta['suggested_bundle']));
                            @endphp
                            <div class="flex max-w-3xl items-start gap-3">
                                @if ($isError)
                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-red-200 bg-danger-soft text-danger-ink">
                                        <x-icon name="alert-triangle" class="h-4 w-4" />
                                    </div>
                                @else
                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-indigo-200 bg-ai-soft text-ai">
                                        <x-icon name="sparkles" class="h-4 w-4" />
                                    </div>
                                @endif

                                <div
                                    @if ($isError) role="alert" @endif
                                    class="min-w-0 flex-1 space-y-4 rounded-2xl rounded-tl-sm border p-4 shadow-xs sm:p-5 {{ $isError ? 'border-red-200 bg-danger-soft/75' : 'border-indigo-200/80 bg-surface' }}"
                                >
                                    @if ($isError)
                                        <div class="space-y-1">
                                            <p class="text-xs font-bold tracking-wide text-danger-ink uppercase">
                                                Gagal Memproses Permintaan AI
                                            </p>
                                            <p class="text-sm leading-relaxed text-danger-ink">
                                                {{ $msg->message }}
                                            </p>
                                        </div>
                                    @else
                                        <div class="space-y-2 text-sm leading-relaxed text-ink">
                                            {!! Format::chatMarkdown($msg->message) !!}
                                        </div>
                                    @endif

                                    {{-- Embedded Widget: Best Seller & Worst Seller --}}
                                    @if ($widgetType === 'sales_ranking' && ($bestSellers !== [] || $worstSellers !== []))
                                        <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                                            <div class="overflow-hidden rounded-xl border border-emerald-200/90 bg-emerald-50/30">
                                                <div class="flex items-center gap-1.5 border-b border-emerald-100 bg-emerald-50/90 px-3.5 py-2 text-xs font-bold text-brand-hover">
                                                    <x-icon name="trending-up" class="h-3.5 w-3.5" />
                                                    <span>Top 3 Best Seller Bulan Ini</span>
                                                </div>
                                                <ul class="divide-y divide-emerald-100/80 px-3.5 py-1.5">
                                                    @forelse ($bestSellers as $idx => $row)
                                                        <li class="flex items-center justify-between gap-2 py-2">
                                                            <div class="min-w-0">
                                                                <p class="truncate text-xs font-bold text-ink">
                                                                    {{ $idx + 1 }}. {{ $row['name'] ?? '-' }}
                                                                </p>
                                                                <p class="text-[11px] font-medium text-ink-muted tabular-nums">
                                                                    {{ number_format((int) ($row['qty'] ?? 0), 0, ',', '.') }} terjual
                                                                </p>
                                                            </div>
                                                            <span class="shrink-0 text-xs font-bold text-brand-hover tabular-nums">
                                                                {{ Format::rupiah($row['revenue'] ?? 0) }}
                                                            </span>
                                                        </li>
                                                    @empty
                                                        <li class="py-2 text-xs text-ink-muted">Belum ada transaksi terjual.</li>
                                                    @endforelse
                                                </ul>
                                            </div>

                                            <div class="overflow-hidden rounded-xl border border-rose-200/90 bg-rose-50/25">
                                                <div class="flex items-center gap-1.5 border-b border-rose-100 bg-rose-50/90 px-3.5 py-2 text-xs font-bold text-danger-ink">
                                                    <x-icon name="alert-triangle" class="h-3.5 w-3.5" />
                                                    <span>Top 3 Worst Seller Bulan Ini</span>
                                                </div>
                                                <ul class="divide-y divide-rose-100/80 px-3.5 py-1.5">
                                                    @forelse ($worstSellers as $idx => $row)
                                                        <li class="flex items-center justify-between gap-2 py-2">
                                                            <div class="min-w-0">
                                                                <p class="truncate text-xs font-bold text-ink">
                                                                    {{ $idx + 1 }}. {{ $row['name'] ?? '-' }}
                                                                </p>
                                                                <p class="text-[11px] font-medium text-ink-muted tabular-nums">
                                                                    {{ number_format((int) ($row['qty'] ?? 0), 0, ',', '.') }} terjual
                                                                </p>
                                                            </div>
                                                            <span class="shrink-0 text-xs font-bold text-danger-ink tabular-nums">
                                                                {{ Format::rupiah($row['revenue'] ?? 0) }}
                                                            </span>
                                                        </li>
                                                    @empty
                                                        <li class="py-2 text-xs text-ink-muted">Belum ada data pembanding.</li>
                                                    @endforelse
                                                </ul>
                                            </div>
                                        </div>
                                    @endif

                                    {{-- Embedded Widget: Peringatan Bahan Baku --}}
                                    @if ($widgetType === 'ingredient_alerts' && ($lowStock !== [] || $priceSpikes !== []))
                                        <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                                            <div class="overflow-hidden rounded-xl border border-amber-200/90 bg-amber-50/30">
                                                <div class="flex items-center gap-1.5 border-b border-amber-100 bg-amber-50 px-3.5 py-2 text-xs font-bold text-warning-ink">
                                                    <x-icon name="alert-triangle" class="h-3.5 w-3.5" />
                                                    <span>Stok Menipis / Kritis</span>
                                                </div>
                                                <ul class="divide-y divide-amber-100/80 px-3.5 py-1.5">
                                                    @forelse ($lowStock as $item)
                                                        <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                                            <span class="truncate font-semibold text-ink">{{ $item['name'] ?? '-' }}</span>
                                                            <span class="shrink-0 font-bold text-warning-ink tabular-nums">
                                                                Sisa {{ Format::quantity($item['stock'] ?? 0, $item['unit'] ?? 'gram') }}
                                                            </span>
                                                        </li>
                                                    @empty
                                                        <li class="py-2 text-xs text-ink-muted">Semua stok bahan aman.</li>
                                                    @endforelse
                                                </ul>
                                            </div>

                                            <div class="overflow-hidden rounded-xl border border-rose-200/90 bg-rose-50/30">
                                                <div class="flex items-center gap-1.5 border-b border-rose-100 bg-rose-50 px-3.5 py-2 text-xs font-bold text-danger-ink">
                                                    <x-icon name="trending-up" class="h-3.5 w-3.5" />
                                                    <span>Lonjakan Harga Bahan</span>
                                                </div>
                                                <ul class="divide-y divide-rose-100/80 px-3.5 py-1.5">
                                                    @forelse ($priceSpikes as $spike)
                                                        <li class="flex items-center justify-between gap-2 py-2 text-xs">
                                                            <span class="truncate font-semibold text-ink">{{ $spike['name'] ?? '-' }}</span>
                                                            <span class="shrink-0 font-bold text-danger-ink tabular-nums">
                                                                +{{ number_format((float) ($spike['change_percent'] ?? 0), 1, ',', '.') }}%
                                                            </span>
                                                        </li>
                                                    @empty
                                                        <li class="py-2 text-xs text-ink-muted">Tidak ada lonjakan harga ekstrem.</li>
                                                    @endforelse
                                                </ul>
                                            </div>
                                        </div>
                                    @endif

                                    @if ($widgetType === 'price_history' && $priceHistoryLabels !== [])
                                        <div class="overflow-hidden rounded-xl border border-amber-200/90 bg-amber-50/30 p-3.5">
                                            <p class="mb-3 text-xs font-bold text-ink">Tren Harga {{ $priceHistoryName }} (3 bulan)</p>
                                            <div class="grid gap-2">
                                                @foreach ($priceHistoryLabels as $index => $label)
                                                    @php
                                                        $value = (float) ($priceHistoryValues[$index] ?? 0);
                                                        $maxValue = max(1, collect($priceHistoryValues)->map(fn ($v) => (float) $v)->max());
                                                        $width = $maxValue > 0 ? max(8, round(($value / $maxValue) * 100)) : 8;
                                                    @endphp
                                                    <div class="grid grid-cols-[92px_1fr_88px] items-center gap-2 text-[11px]">
                                                        <span class="text-ink-muted">{{ $label }}</span>
                                                        <div class="h-2 overflow-hidden rounded-full bg-amber-100">
                                                            <div class="h-full rounded-full bg-amber-500" style="width: {{ $width }}%"></div>
                                                        </div>
                                                        <span class="text-right font-bold text-ink tabular-nums">{{ Format::rupiah($value) }}</span>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif

                                    @if ($widgetType === 'cashflow' && $cashflowLabels !== [])
                                        <section class="space-y-3 rounded-xl border border-emerald-200/90 bg-emerald-50/25 p-3.5" aria-label="Grafik arus kas harian 30 hari terakhir">
                                            <div class="flex flex-wrap items-start justify-between gap-3">
                                                <div>
                                                    <h3 class="text-xs font-bold text-ink">Arus Kas Harian · 30 Hari</h3>
                                                    <p class="mt-1 text-[11px] text-ink-muted">Perbandingan transaksi kas yang tercatat</p>
                                                </div>
                                                <div class="flex flex-wrap gap-x-4 gap-y-1 text-[11px]">
                                                    <span class="inline-flex items-center gap-1.5 font-medium text-ink-muted">
                                                        <span class="h-2 w-2 rounded-sm bg-emerald-600"></span>
                                                        Kas masuk {{ Format::rupiah($cashInTotal) }}
                                                    </span>
                                                    <span class="inline-flex items-center gap-1.5 font-medium text-ink-muted">
                                                        <span class="h-2 w-2 rounded-sm bg-amber-500"></span>
                                                        Kas keluar {{ Format::rupiah($cashOutTotal) }}
                                                    </span>
                                                </div>
                                            </div>

                                            @if ($cashInTotal === 0.0 && $cashOutTotal === 0.0)
                                                <p class="rounded-lg bg-white/70 px-3 py-5 text-center text-xs text-ink-muted">
                                                    Belum ada transaksi kas tercatat dalam 30 hari terakhir.
                                                </p>
                                            @else
                                                <div role="img" aria-label="Grafik perbandingan kas masuk dan kas keluar selama 30 hari terakhir">
                                                    <div class="flex h-28 items-end gap-px border-b border-emerald-200/80 px-1">
                                                        @foreach ($cashflowLabels as $index => $label)
                                                            @php
                                                                $cashIn = max(0, (float) ($cashInValues[$index] ?? 0));
                                                                $cashOut = max(0, (float) ($cashOutValues[$index] ?? 0));
                                                                $cashInHeight = $cashIn > 0 ? max(2, round(($cashIn / $cashflowMaxValue) * 100)) : 0;
                                                                $cashOutHeight = $cashOut > 0 ? max(2, round(($cashOut / $cashflowMaxValue) * 100)) : 0;
                                                                $fullDate = $cashflowFullDates[$index] ?? $label;
                                                            @endphp
                                                            <div class="flex h-full min-w-0 flex-1 items-end justify-center gap-px" title="{{ $fullDate }} · Masuk {{ Format::rupiah($cashIn) }} · Keluar {{ Format::rupiah($cashOut) }}">
                                                                <span class="w-1/2 rounded-t-sm bg-emerald-600" style="height: {{ $cashInHeight }}%"></span>
                                                                <span class="w-1/2 rounded-t-sm bg-amber-500" style="height: {{ $cashOutHeight }}%"></span>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                    <div class="mt-1 flex justify-between px-1 text-[9px] text-ink-muted">
                                                        @foreach ($cashflowLabels as $index => $label)
                                                            <span class="min-w-0 flex-1 text-center">
                                                                @if ($index % 5 === 0 || $index === count($cashflowLabels) - 1)
                                                                    {{ $label }}
                                                                @endif
                                                            </span>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            @endif
                                        </section>
                                    @endif

                                    @if ($widgetType === 'menu_comparison' && $menuComparisonProducts !== [])
                                        @php
                                            $maxMenuComp = max(1, (float) max(array_map(
                                                fn ($p): float => max((float) ($p['selling_price'] ?? 0), (float) ($p['hpp'] ?? 0)),
                                                $menuComparisonProducts
                                            )));
                                        @endphp
                                        <section class="space-y-2.5 rounded-xl border border-emerald-200/90 bg-emerald-50/25 p-3.5" aria-label="Perbandingan harga jual dan modal menu">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <h3 class="text-xs font-bold text-ink">Perbandingan Harga Jual vs Modal (HPP)</h3>
                                                <div class="flex gap-3 text-[11px] text-ink-muted">
                                                    <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-sm bg-brand"></span>Harga Jual</span>
                                                    <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-sm bg-amber-500"></span>Modal HPP</span>
                                                </div>
                                            </div>
                                            <ul class="divide-y divide-emerald-100/80">
                                                @foreach ($menuComparisonProducts as $item)
                                                    @php
                                                        $itemPrice = max(0, (float) ($item['selling_price'] ?? 0));
                                                        $itemHpp = max(0, (float) ($item['hpp'] ?? 0));
                                                        $itemMarginPct = (float) ($item['margin_percent'] ?? 0);
                                                        $priceWidth = max(4, (int) round(($itemPrice / $maxMenuComp) * 100));
                                                        $hppWidth = max(4, (int) round(($itemHpp / $maxMenuComp) * 100));
                                                    @endphp
                                                    <li class="space-y-1 py-2">
                                                        <div class="flex items-center justify-between gap-2 text-xs">
                                                            <span class="truncate font-semibold text-ink">{{ $item['name'] ?? '-' }}</span>
                                                            <span class="shrink-0 text-[11px] text-ink-muted tabular-nums">
                                                                Jual {{ \App\Support\Format::rupiah($itemPrice) }} &middot; HPP {{ \App\Support\Format::rupiah($itemHpp) }} ({{ number_format($itemMarginPct, 1) }}%)
                                                            </span>
                                                        </div>
                                                        <div class="space-y-1">
                                                            <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100">
                                                                <div class="h-full rounded-full bg-brand" style="width: {{ $priceWidth }}%"></div>
                                                            </div>
                                                            <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100">
                                                                <div class="h-full rounded-full bg-amber-500" style="width: {{ $hppWidth }}%"></div>
                                                            </div>
                                                        </div>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </section>
                                    @endif

                                    @if (! $isError && $groundingSources !== [])
                                        <div class="rounded-xl border border-indigo-200/80 bg-indigo-50/40 px-3.5 py-2.5 text-xs">
                                            <p class="font-semibold text-ink">Sumber Riset Internet Terverifikasi ({{ count($groundingSources) }})</p>
                                            <ul class="mt-1.5 list-disc space-y-1 pl-4">
                                                @foreach ($groundingSources as $source)
                                                    <li>
                                                        <a href="{{ $source['url'] }}" target="_blank" rel="noopener noreferrer" class="text-[11px] font-medium text-ai-ink underline decoration-indigo-300 underline-offset-2 hover:text-ai">
                                                            {{ $source['title'] ?? $source['url'] }}
                                                        </a>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @endif

                                    {{-- Collapsible Jejak Tool Calling --}}
                                    @if ($toolTraces !== [])
                                        <details class="rounded-xl border border-slate-200/90 bg-slate-50/75 px-3.5 py-2 text-xs">
                                            <summary class="cursor-pointer font-semibold text-ink-muted transition-colors hover:text-ink">
                                                Jejak Tool AI ({{ count($toolTraces) }} langkah data aktual)
                                            </summary>
                                            <ul class="mt-2 space-y-1 border-t border-slate-200/70 pt-2">
                                                @foreach ($toolTraces as $trace)
                                                    <li class="flex items-center justify-between gap-2 text-[11px]">
                                                        <code class="font-semibold text-ai-ink">{{ $trace['tool_name'] ?? '-' }}</code>
                                                        <span class="text-ink-muted tabular-nums">
                                                            {{ $trace['status'] ?? 'success' }} &bull; {{ (int) ($trace['latency_ms'] ?? 0) }} ms
                                                        </span>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </details>
                                    @endif

                                    {{-- Embedded Action Bar --}}
                                    @if ($showBundleActions)
                                        <div class="flex flex-wrap items-center gap-2.5 pt-1">
                                            <a
                                                href="{{ route('promotions.index') }}"
                                                class="inline-flex items-center gap-1.5 rounded-xl bg-brand px-3.5 py-2 text-xs font-semibold text-white transition-colors hover:bg-brand-hover"
                                            >
                                                <x-icon name="tag" class="h-3.5 w-3.5" />
                                                <span>Buat Promo Bundling dari Data Ini</span>
                                            </a>

                                            <form method="POST" action="{{ route('ai.chat.queue-bundle') }}">
                                                @csrf
                                                <button
                                                    type="submit"
                                                    @disabled($queueFull)
                                                    class="inline-flex items-center gap-1.5 rounded-xl border px-3.5 py-2 text-xs font-semibold transition-colors {{ $queueFull ? 'cursor-not-allowed border-slate-200 bg-slate-100 text-ink-muted' : 'cursor-pointer border-indigo-300 bg-ai-soft/70 text-ai-ink hover:bg-ai-soft' }}"
                                                >
                                                    <x-icon name="sparkles" class="h-3.5 w-3.5" />
                                                    <span data-queue-slot-label>
                                                        @if ($queueFull)
                                                            Antrean Approval Penuh ({{ $pendingCount }}/{{ $maxSlots }})
                                                        @else
                                                            Masukkan ke Antrean Approval AI ({{ $pendingCount }}/{{ $maxSlots }})
                                                        @endif
                                                    </span>
                                                </button>
                                            </form>
                                        </div>
                                    @endif

                                    <p class="text-[11px] font-medium text-ink-muted tabular-nums">
                                        Asisten AI SERBAI &bull; {{ Format::dateTimeShort($msg->created_at) }}
                                    </p>
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>

                {{-- Bottom Composer & Quick Prompt Chips --}}
                <div class="space-y-2.5 border-t border-border-subtle bg-surface px-4 py-3.5 sm:px-6">
                    <div
                        class="flex flex-wrap items-center gap-2"
                        role="group"
                        aria-label="Saran pertanyaan cepat"
                    >
                        @foreach ($quickPrompts as $chip)
                            <button
                                type="button"
                                data-quick-prompt="{{ $chip }}"
                                class="cursor-pointer rounded-full border border-border-subtle bg-canvas px-3 py-1.5 text-xs font-medium text-ink-muted transition-colors hover:border-indigo-300 hover:bg-ai-soft/70 hover:text-ai-ink"
                            >
                                {{ $chip }}
                            </button>
                        @endforeach
                    </div>

                    <div
                        id="chat-error-banner"
                        data-chat-error
                        role="alert"
                        class="hidden rounded-xl border border-red-200 bg-danger-soft px-3.5 py-2 text-xs font-medium text-danger-ink"
                    ></div>

                    <form
                        id="chat-composer-form"
                        method="POST"
                        action="{{ route('ai.chat.messages.store', $activeSession) }}"
                        data-chat-form
                        data-promotions-url="{{ route('promotions.index') }}"
                        data-queue-url="{{ route('ai.chat.queue-bundle') }}"
                        data-pending-count="{{ $pendingCount }}"
                        data-max-slots="{{ $maxSlots }}"
                        class="flex items-center gap-2.5"
                    >
                        @csrf
                        <label for="chat-message-input" class="sr-only">
                            Tulis pertanyaan untuk AI Chatbot Bisnis
                        </label>
                        <input
                            id="chat-message-input"
                            name="message"
                            type="text"
                            value="{{ old('message', $prefillPrompt) }}"
                            placeholder="Tanyakan performa produk, stok, profit, atau ide promo restoran Anda..."
                            autocomplete="off"
                            required
                            maxlength="1500"
                            class="h-11 flex-1 rounded-full border border-border-input bg-canvas px-4 text-sm text-ink placeholder:text-ink-muted/90 transition-colors focus:border-ai focus:bg-surface"
                        >
                        <button
                            type="submit"
                            data-chat-submit
                            aria-label="Kirim pertanyaan"
                            class="inline-flex h-11 w-11 shrink-0 cursor-pointer items-center justify-center rounded-full bg-ai text-white shadow-xs transition-all hover:bg-ai-hover active:scale-95 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <x-icon name="send" class="h-4 w-4" />
                        </button>
                    </form>
                </div>
            </div>
        </section>
    </div>
</x-layouts.app>
