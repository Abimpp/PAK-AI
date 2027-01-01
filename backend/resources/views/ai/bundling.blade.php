@php
    use App\Enums\RecommendationStatus;
    use App\Support\Format;

    $statusTabs = [
        'pending' => 'Menunggu ('.$pendingCount.')',
        'approved' => 'Disetujui ('.$approvedCount.')',
        'rejected' => 'Ditolak ('.$rejectedCount.')',
    ];
    $generateBtnClass = $remainingSlots > 0
        ? 'bg-ai hover:bg-ai-hover active:scale-[0.98]'
        : 'cursor-not-allowed bg-slate-400';
    $emptyDescription = $statusFilter === 'pending'
        ? 'Klik Generate 1 Rekomendasi Baru agar Asisten AI menganalisis histori transaksi kasir dan menyusun paket bundling bermargin aman.'
        : 'Belum ada riwayat rekomendasi pada tab ini.';
@endphp

<x-layouts.app title="Asisten AI — Rekomendasi Bundling" page-title="Asisten Cerdas SERBAI" :show-search="false">
    <x-slot:headerAction>
        <span class="inline-flex h-10 items-center gap-2 rounded-full border border-border-subtle bg-canvas px-3.5 text-xs font-semibold text-ink-muted">
            <span class="h-2 w-2 rounded-full bg-brand" aria-hidden="true"></span>
            <span>Analisis Penjualan Aktif</span>
        </span>
    </x-slot:headerAction>

    <div data-ai-bundling-root>
        <h1 id="main-content" tabindex="-1" class="sr-only">
            Asisten AI — Rekomendasi Bundling Otomatis {{ $restaurant->name }}
        </h1>

        <x-ai-tabs active="bundling" :pending-count="$pendingCount" :max-slots="$maxSlots" />

        @if ($errors->any())
            <div role="alert" class="mb-5 rounded-xl border border-red-200 bg-danger-soft px-4 py-3 text-xs font-semibold text-danger-ink">
                <ul class="list-disc space-y-1 pl-4">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Quota & Action Control Banner --}}
        <section
            aria-label="Kontrol kuota rekomendasi bundling AI"
            class="serbai-ai-card mb-6 rounded-2xl border border-indigo-300/80 bg-surface p-5 sm:p-6"
        >
            <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div class="max-w-xl space-y-3">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h2 class="text-base font-extrabold tracking-tight text-ink">
                            Usulan Promo Bundling Otomatis dari AI
                        </h2>
                        <x-status-badge variant="ai" class="tabular-nums">
                            Slot Rekomendasi Promo AI: {{ $pendingCount }} / {{ $maxSlots }} Menunggu Persetujuan
                        </x-status-badge>
                    </div>

                    {{-- 5-Segment Visual Capacity Meter --}}
                    <div
                        role="progressbar"
                        aria-label="Kuota antrean persetujuan promo AI"
                        aria-valuemin="0"
                        aria-valuemax="{{ $maxSlots }}"
                        aria-valuenow="{{ $pendingCount }}"
                        class="grid max-w-md grid-cols-5 gap-2"
                    >
                        @for ($i = 1; $i <= $maxSlots; $i++)
                            <span
                                class="h-2 rounded-full transition-colors {{ $i <= $pendingCount ? 'bg-ai' : 'bg-slate-200' }}"
                                aria-hidden="true"
                            ></span>
                        @endfor
                    </div>

                    <p class="text-xs leading-relaxed text-ink-muted">
                        AI dapat membuat maksimal {{ $maxSlots }} rekomendasi promo sekaligus. Setiap usulan wajib Anda setujui terlebih dahulu sebelum aktif di kasir.
                    </p>
                </div>

                <div class="flex flex-col items-stretch gap-3 sm:items-end">
                    {{-- Status Filter Pills --}}
                    <div class="inline-flex rounded-xl border border-border-subtle bg-canvas p-1" role="group" aria-label="Filter status usulan bundling">
                        @foreach ($statusTabs as $key => $label)
                            <a
                                href="{{ route('ai.bundling', ['status' => $key]) }}"
                                aria-current="{{ $statusFilter === $key ? 'true' : 'false' }}"
                                class="inline-flex min-h-8 items-center rounded-lg px-3 text-xs font-semibold tabular-nums transition-colors {{ $statusFilter === $key
                                    ? 'bg-ai-soft font-bold text-ai-ink'
                                    : 'text-ink-muted hover:text-ink' }}"
                            >
                                {{ $label }}
                            </a>
                        @endforeach
                    </div>

                    {{-- Generate Button (Enforces Max 5 Pending) --}}
                    <form method="POST" action="{{ route('ai.bundling.generate') }}" data-ai-generate-form>
                        @csrf
                        <button
                            type="submit"
                            data-ai-generate-btn
                            @disabled($remainingSlots === 0)
                            class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl px-4 text-xs font-bold text-white transition-all duration-150 sm:w-auto {{ $generateBtnClass }}"
                        >
                            <x-icon name="sparkles" class="h-4 w-4" />
                            <span data-ai-generate-label>
                                @if ($remainingSlots > 0)
                                    Generate 1 Rekomendasi Baru
                                @else
                                    Kuota Penuh ({{ $pendingCount }}/{{ $maxSlots }}) — Tinjau Dulu
                                @endif
                            </span>
                        </button>
                    </form>
                </div>
            </div>
        </section>

        {{-- Recommendations 2-Column Grid --}}
        @if ($recommendations->isEmpty())
            <x-card padding="p-8">
                <x-empty-state
                    icon="sparkles"
                    title="Belum ada rekomendasi pada status ini"
                    :description="$emptyDescription"
                />
            </x-card>
        @else
            <div class="grid grid-cols-1 gap-5 xl:grid-cols-2">
                @foreach ($recommendations as $rec)
                    @php
                        $data = (array) ($rec->recommendation_data ?? []);
                        $items = (array) ($data['items'] ?? []);
                        $normalPrice = (float) ($data['normal_price'] ?? 0);
                        $promoPrice = (float) ($data['promo_price'] ?? 0);
                        $discount = max(0, $normalPrice - $promoPrice);
                        $estMargin = (float) ($data['estimated_margin'] ?? 0);
                        $strategyTag = (string) ($data['strategy_tag'] ?? 'Bundling Cerdas');
                        $isPending = $rec->status === RecommendationStatus::Pending;
                        $statusVariant = match ($rec->status) {
                            RecommendationStatus::Approved => 'success',
                            RecommendationStatus::Rejected => 'danger',
                            default => 'warning',
                        };
                    @endphp
                    <article class="serbai-card flex flex-col justify-between gap-4 rounded-2xl border border-border-subtle bg-surface p-6">
                        <div class="space-y-4">
                            {{-- Card Header Row --}}
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-status-badge :variant="$statusVariant">
                                        {{ $rec->status->label() }}
                                    </x-status-badge>
                                    <x-status-badge variant="ai">
                                        {{ $strategyTag }}
                                    </x-status-badge>
                                </div>
                                <time class="text-xs font-medium text-ink-muted tabular-nums">
                                    {{ Format::dateTimeShort($rec->created_at) }}
                                </time>
                            </div>

                            {{-- Title --}}
                            <h3 class="text-base font-extrabold leading-snug text-ink">
                                {{ $rec->title }}
                            </h3>

                            {{-- AI Explanation Box --}}
                            <div class="flex items-start gap-2.5 rounded-xl bg-ai-soft/85 px-4 py-3.5 text-xs leading-relaxed text-ai-ink">
                                <x-icon name="sparkles" class="mt-0.5 h-4 w-4 shrink-0 text-ai" />
                                <p>{{ $rec->explanation }}</p>
                            </div>

                            {{-- Bundle Breakdown Box --}}
                            <div class="rounded-xl border border-border-subtle bg-canvas px-4 py-3.5">
                                <p class="flex items-center gap-2 text-xs font-bold text-ink">
                                    <x-icon name="utensils" class="h-3.5 w-3.5 shrink-0 text-brand" />
                                    <span>
                                        {{ collect($items)->map(fn (array $i): string => ($i['quantity'] ?? 1).'× '.($i['name'] ?? 'Menu'))->implode(' + ') ?: 'Paket Bundling' }}
                                    </span>
                                </p>

                                <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-border-subtle pt-2.5 tabular-nums">
                                    <div class="flex flex-wrap items-baseline gap-2">
                                        @if ($normalPrice > $promoPrice)
                                            <span class="text-xs font-medium text-ink-muted line-through">
                                                {{ Format::rupiah($normalPrice) }}
                                            </span>
                                        @endif
                                        <span class="text-base font-extrabold text-brand-ink">
                                            {{ Format::rupiah($promoPrice) }}
                                        </span>
                                        @if ($discount > 0)
                                            <x-status-badge variant="warning">
                                                Diskon {{ Format::rupiah($discount) }}
                                            </x-status-badge>
                                        @endif
                                    </div>

                                    @if ($estMargin > 0)
                                        <x-status-badge variant="brand">
                                            Est. Margin {{ Format::percent($estMargin, 0) }}
                                        </x-status-badge>
                                    @endif
                                </div>
                            </div>

                            {{-- Panel Visual Jejak Eksekusi Agen AI --}}
                            @if ($rec->executionLogs->isNotEmpty())
                                <details class="group rounded-xl border border-border-subtle bg-slate-50/70 px-3.5 py-2.5">
                                    <summary class="flex cursor-pointer list-none items-center justify-between gap-2 text-xs font-bold text-ink-muted hover:text-ink">
                                        <span class="flex items-center gap-1.5">
                                            <x-icon name="clock" class="h-3.5 w-3.5 text-ai" />
                                            <span>Jejak Eksekusi Agen AI ({{ $rec->executionLogs->count() }} langkah)</span>
                                        </span>
                                        <span class="text-[11px] font-semibold text-ai-ink">Lihat Detail</span>
                                    </summary>

                                    <ol class="mt-3 space-y-2 border-t border-border-subtle pt-3 text-[11px]">
                                        @foreach ($rec->executionLogs as $log)
                                            <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-surface px-3 py-2 border border-border-subtle">
                                                <div class="flex items-center gap-2 min-w-0">
                                                    <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-ai-soft font-bold text-ai-ink tabular-nums">
                                                        {{ $log->step_order }}
                                                    </span>
                                                    <code class="truncate font-semibold text-ink">{{ $log->tool_name }}</code>
                                                </div>
                                                <div class="flex items-center gap-2">
                                                    <span class="rounded-full px-2 py-0.5 font-semibold {{ $log->status->value === 'success' ? 'bg-success-soft text-success-ink' : 'bg-warning-soft text-warning-ink' }}">
                                                        {{ $log->status->label() }}
                                                    </span>
                                                    <span class="font-medium text-ink-muted tabular-nums">{{ $log->latency_ms }} ms</span>
                                                </div>
                                            </li>
                                        @endforeach
                                    </ol>
                                </details>
                            @endif
                        </div>

                        {{-- Approval Gate Buttons (Pending Only) --}}
                        @if ($isPending)
                            <div class="flex flex-wrap items-center gap-2.5 pt-2">
                                <form method="POST" action="{{ route('ai.recommendations.approve', $rec) }}" class="flex-1">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="inline-flex min-h-10 w-full items-center justify-center gap-1.5 rounded-xl bg-brand px-4 text-xs font-bold text-white transition-colors hover:bg-brand-hover active:scale-[0.98]"
                                    >
                                        <x-icon name="check-circle" class="h-4 w-4" />
                                        <span>Setujui &amp; Aktifkan</span>
                                    </button>
                                </form>

                                <button
                                    type="button"
                                    data-ai-edit-open="{{ $rec->id }}"
                                    class="inline-flex min-h-10 items-center justify-center rounded-xl border border-border-input/80 bg-surface px-4 text-xs font-bold text-ink transition-colors hover:bg-slate-50"
                                >
                                    Edit
                                </button>

                                <form method="POST" action="{{ route('ai.recommendations.reject', $rec) }}">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="inline-flex min-h-10 items-center justify-center gap-1 rounded-xl border border-red-200 bg-danger-soft px-4 text-xs font-bold text-danger-ink transition-colors hover:bg-red-100"
                                    >
                                        <x-icon name="x" class="h-3.5 w-3.5" />
                                        <span>Tolak</span>
                                    </button>
                                </form>
                            </div>
                        @elseif ($rec->status === RecommendationStatus::Approved)
                            <div class="pt-1">
                                <a
                                    href="{{ route('promotions.index') }}"
                                    class="inline-flex items-center gap-1.5 text-xs font-bold text-brand-ink hover:underline"
                                >
                                    <span>Lihat di Promo &amp; Bundling Manager</span>
                                    <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                                </a>
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>
        @endif

        <script id="ai-bundling-edit-payloads" type="application/json">@json($editPayloads)</script>
    </div>

    {{-- Accessible Native <dialog>: Edit & Setujui Promo AI --}}
    <dialog
        id="ai-edit-approve-dialog"
        aria-labelledby="aea-title"
        class="m-auto w-[calc(100%-2rem)] max-w-md rounded-2xl border border-border-subtle bg-surface p-0 text-ink shadow-2xl"
    >
        <div class="flex items-center justify-between border-b border-border-subtle px-6 py-4">
            <h2 id="aea-title" class="text-base font-extrabold text-ink">Sesuaikan &amp; Setujui Promo AI</h2>
            <button type="button" data-dialog-close aria-label="Tutup modal" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-ink-muted hover:bg-slate-100">
                <x-icon name="x" class="h-5 w-5" />
            </button>
        </div>

        <form method="POST" action="#" data-aea-form class="space-y-4 px-6 py-5">
            @csrf

            <div>
                <label for="aea-input-title" class="mb-1 block text-xs font-bold text-ink">Nama Promo Bundling</label>
                <input id="aea-input-title" type="text" name="title" data-aea-title required maxlength="150" class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-sm text-ink">
            </div>

            <div>
                <label for="aea-input-price" class="mb-1 block text-xs font-bold text-ink">Harga Promo (Rp)</label>
                <input id="aea-input-price" type="number" step="500" min="100" name="promo_price" data-aea-price required class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-sm font-extrabold text-ink tabular-nums">
                <p data-aea-normal class="mt-1 text-[11px] font-medium text-ink-muted tabular-nums"></p>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="aea-start" class="mb-1 block text-xs font-bold text-ink">Mulai Berlaku</label>
                    <input id="aea-start" type="date" name="start_date" data-aea-start class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-xs text-ink tabular-nums">
                </div>
                <div>
                    <label for="aea-end" class="mb-1 block text-xs font-bold text-ink">Berakhir (Opsional)</label>
                    <input id="aea-end" type="date" name="end_date" class="h-10 w-full rounded-xl border border-border-input bg-surface px-3 text-xs text-ink tabular-nums">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3 border-t border-border-subtle pt-4">
                <button type="button" data-dialog-close class="inline-flex min-h-10 items-center justify-center rounded-xl border border-border-subtle bg-surface px-4 text-xs font-bold text-ink hover:bg-slate-50">
                    Batal
                </button>
                <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-xl bg-brand px-4 text-xs font-bold text-white hover:bg-brand-hover">
                    Setujui &amp; Aktifkan
                </button>
            </div>
        </form>
    </dialog>
</x-layouts.app>
