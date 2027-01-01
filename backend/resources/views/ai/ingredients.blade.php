@php
    use App\Support\Format;
@endphp

<x-layouts.app title="Asisten AI — Alternatif Bahan Baku" page-title="Asisten Cerdas SERBAI" :show-search="false">
    <x-slot:headerAction>
        <span class="inline-flex h-10 items-center gap-2 rounded-full border border-border-subtle bg-canvas px-3.5 text-xs font-semibold text-ink-muted">
            <span class="h-2 w-2 rounded-full bg-brand" aria-hidden="true"></span>
            <span>Pemantauan Harga Bahan Aktif</span>
        </span>
    </x-slot:headerAction>

    <div data-ai-ingredients-root>
        <h1 id="main-content" tabindex="-1" class="sr-only">
            Asisten AI — Rekomendasi Alternatif Bahan Baku &amp; Simulasi Skor 0–100
        </h1>

        <x-ai-tabs active="ingredients" :pending-count="$pendingCount" :max-slots="$maxSlots" />

        @if ($errors->any())
            <div role="alert" class="mb-5 rounded-xl border border-red-200 bg-danger-soft px-4 py-3 text-xs font-semibold text-danger-ink">
                <ul class="list-disc space-y-1 pl-4">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Summary, Filter & Simulation Weight Banner --}}
        <section class="serbai-ai-card mb-6 rounded-2xl border border-indigo-300/80 bg-surface p-5 sm:p-6">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="max-w-xl">
                    <h2 class="text-base font-extrabold tracking-tight text-ink">
                        Rekomendasi Alternatif Bahan Baku
                    </h2>
                    <p class="mt-1 text-xs leading-relaxed text-ink-muted">
                        AI mendeteksi {{ count($cards) }} bahan baku prioritas dengan potensi efisiensi HPP untuk menu {{ $restaurant->name }} menggunakan <strong>Simulasi Skor 0–100</strong>.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <form method="GET" action="{{ route('ai.ingredients') }}" class="flex items-center gap-2">
                        <input type="hidden" name="w_cost" value="{{ $wCost }}">
                        <label for="ai-ing-product-filter" class="sr-only">Filter berdasarkan menu</label>
                        <select
                            id="ai-ing-product-filter"
                            name="product"
                            class="h-10 rounded-xl border border-border-input/80 bg-surface px-3 text-xs font-semibold text-ink focus:border-brand"
                        >
                            <option value="all" @selected($productFilter === 'all')>Semua Produk</option>
                            @foreach ($products as $prod)
                                <option value="{{ $prod->id }}" @selected($productFilter === $prod->id)>
                                    {{ $prod->name }}
                                </option>
                            @endforeach
                        </select>
                        <button
                            type="submit"
                            class="inline-flex h-10 items-center rounded-xl border border-border-subtle bg-canvas px-3 text-xs font-bold text-ink hover:bg-slate-100"
                        >
                            Terapkan
                        </button>
                    </form>

                    <form method="POST" action="{{ route('ai.ingredients.analyze') }}" data-ai-ing-analyze-form>
                        @csrf
                        <input type="hidden" name="w_cost" value="{{ $wCost }}">
                        <button
                            type="submit"
                            data-ai-ing-analyze-btn
                            class="inline-flex min-h-10 items-center gap-1.5 rounded-xl bg-gradient-to-r from-ai to-brand px-4 text-xs font-bold text-white transition-opacity hover:opacity-95 active:scale-[0.98]"
                        >
                            <x-icon name="sparkles" class="h-4 w-4" />
                            <span data-ai-ing-analyze-label>Analisis Ulang Resep</span>
                        </button>
                    </form>
                </div>
            </div>

            {{-- Simulation Weight Presets (Hemat Biaya vs Kualitas Rasa) --}}
            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-border-subtle pt-4">
                <p class="text-xs font-semibold text-ink-muted tabular-nums">
                    Bobot Simulasi Skor 0–100:
                    <strong class="text-brand-ink">Hemat Biaya {{ $wCost }}%</strong> •
                    <strong class="text-ai-ink">Kualitas Rasa {{ $wQuality }}%</strong>
                </p>

                <div class="flex flex-wrap gap-1.5" role="group" aria-label="Preset bobot simulasi skor">
                    @foreach ([
                        70 => 'Fokus Hemat (70/30)',
                        50 => 'Seimbang (50/50)',
                        30 => 'Fokus Kualitas (30/70)',
                    ] as $presetCost => $presetLabel)
                        <a
                            href="{{ route('ai.ingredients', ['product' => $productFilter, 'w_cost' => $presetCost]) }}"
                            aria-current="{{ $wCost === $presetCost ? 'true' : 'false' }}"
                            class="inline-flex min-h-8 items-center rounded-full px-3 text-[11px] font-bold transition-colors {{ $wCost === $presetCost
                                ? 'bg-ai text-white'
                                : 'border border-border-subtle bg-canvas text-ink-muted hover:text-ink' }}"
                        >
                            {{ $presetLabel }}
                        </a>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Stacked Before / After Comparison Cards --}}
        @if (count($cards) === 0)
            <x-card padding="p-8">
                <x-empty-state
                    icon="sparkles"
                    title="Belum ada rekomendasi alternatif bahan"
                    description="Klik tombol Analisis Ulang Resep agar Asisten AI memindai bahan naik harga/stok kritis dan menjalankan Simulasi Skor 0–100."
                />
            </x-card>
        @else
            <div class="space-y-5">
                @foreach ($cards as $card)
                    @php
                        $rec = $card['rec'];
                        $sim = $card['sim'];
                        $lead = $card['lead_product'];
                        $score = (float) ($sim['simulation_score'] ?? 80);
                        $savingsPortion = (float) ($sim['estimated_savings_per_portion'] ?? 0);
                        $savingsMonthly = (float) ($sim['estimated_monthly_savings'] ?? 0);
                        $priceSavingsPct = (float) ($sim['price_savings_percent'] ?? 0);
                        $chatPrompt = "Bahas lebih lanjut alternatif {$card['ingredient_name']} menjadi {$card['alt_name']} untuk menu saya.";
                    @endphp
                    <article class="serbai-card space-y-4 rounded-2xl border border-border-subtle bg-surface p-5 sm:p-6">
                        {{-- Card Top Badges --}}
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <x-status-badge variant="neutral">
                                    Menu Terdampak: {{ $card['affected_summary'] }}
                                </x-status-badge>
                                <x-status-badge variant="danger">
                                    <x-icon name="trending-up" class="h-3 w-3" />
                                    <span>{{ $card['alert_badge'] }}</span>
                                </x-status-badge>
                                <x-status-badge variant="ai" class="tabular-nums">
                                    Skor Simulasi {{ number_format($score, 1, ',', '.') }} / 100
                                </x-status-badge>
                            </div>

                            @if ($savingsPortion > 0)
                                <x-status-badge variant="brand" class="tabular-nums">
                                    Potensi Hemat {{ Format::rupiah($savingsPortion) }} / porsi
                                </x-status-badge>
                            @endif
                        </div>

                        {{-- Side-by-Side Before vs After Visual Comparison --}}
                        <div class="grid grid-cols-1 items-center gap-3 md:grid-cols-11">
                            {{-- Before Box --}}
                            <div class="flex h-full flex-col justify-between rounded-xl border border-red-200/80 bg-danger-soft/50 p-4 md:col-span-5">
                                <div class="flex items-center justify-between gap-2 text-[11px] font-bold">
                                    <span class="text-danger-ink">Bahan Saat Ini</span>
                                    <span class="text-ink-muted">Formula Lama</span>
                                </div>

                                <p class="my-3 text-sm font-extrabold leading-snug text-ink">
                                    {{ $card['ingredient_name'] }} ({{ $card['current_price_label'] }})
                                </p>

                                <div class="flex items-baseline justify-between border-t border-red-200/70 pt-2.5 text-xs">
                                    <span class="font-medium text-ink-muted">
                                        HPP {{ $lead['name'] ?? 'Menu' }} Saat Ini
                                    </span>
                                    <span class="text-sm font-extrabold text-danger-ink tabular-nums">
                                        {{ $lead ? Format::rupiah($lead['hpp_before']) : '—' }}
                                    </span>
                                </div>
                            </div>

                            {{-- Center AI Sparkle Arrow --}}
                            <div class="flex items-center justify-center md:col-span-1">
                                <span class="flex h-10 w-10 items-center justify-center rounded-full bg-ai-soft text-ai ring-1 ring-indigo-200" aria-hidden="true">
                                    <x-icon name="arrow-right" class="h-4 w-4 rotate-90 md:rotate-0" />
                                </span>
                            </div>

                            {{-- After Box --}}
                            <div class="flex h-full flex-col justify-between rounded-xl border border-teal-200/90 bg-brand-soft/65 p-4 md:col-span-5">
                                <div class="flex items-center justify-between gap-2 text-[11px] font-bold">
                                    <span class="text-brand-ink">Alternatif Disarankan AI</span>
                                    @if ($priceSavingsPct > 0)
                                        <span class="rounded-full bg-success-soft px-2 py-0.5 text-success-ink tabular-nums">
                                            Hemat {{ number_format($priceSavingsPct, 1, ',', '.') }}%
                                        </span>
                                    @endif
                                </div>

                                <p class="my-3 text-sm font-extrabold leading-snug text-ink">
                                    {{ $card['alt_name'] }} ({{ $card['alt_price_label'] }})
                                </p>

                                <div class="flex items-baseline justify-between border-t border-teal-200/70 pt-2.5 text-xs">
                                    <span class="font-medium text-ink-muted">
                                        Est. HPP {{ $lead['name'] ?? 'Menu' }} Baru
                                    </span>
                                    <span class="text-sm font-extrabold text-brand-ink tabular-nums">
                                        {{ $lead ? Format::rupiah($lead['hpp_after']) : '—' }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        {{-- AI Impact Notes Box --}}
                        <div class="flex items-start gap-2.5 rounded-xl bg-ai-soft/85 px-4 py-3 text-xs leading-relaxed text-ai-ink">
                            <x-icon name="sparkles" class="mt-0.5 h-4 w-4 shrink-0 text-ai" />
                            <p>
                                <strong>Dampak Rasa &amp; Kualitas ({{ number_format((float) ($sim['quality_score'] ?? 8), 1, ',', '.') }}/10):</strong>
                                {{ $sim['quality_impact_note'] ?? $rec->explanation }}
                                @if ($savingsMonthly > 0)
                                    Estimasi penghematan sekitar <strong class="tabular-nums">{{ Format::rupiah($savingsMonthly) }}/bulan</strong>.
                                @endif
                            </p>
                        </div>

                        {{-- Execution Trace --}}
                        @if ($rec->executionLogs->isNotEmpty())
                            <details class="rounded-xl border border-border-subtle bg-slate-50/70 px-3.5 py-2.5">
                                <summary class="flex cursor-pointer list-none items-center justify-between gap-2 text-xs font-bold text-ink-muted hover:text-ink">
                                    <span class="flex items-center gap-1.5">
                                        <x-icon name="clock" class="h-3.5 w-3.5 text-ai" />
                                        <span>Jejak Eksekusi Agen AI ({{ $rec->executionLogs->count() }} langkah)</span>
                                    </span>
                                    <span class="text-[11px] font-semibold text-ai-ink">Lihat Detail</span>
                                </summary>
                                <ol class="mt-2.5 space-y-1.5 border-t border-border-subtle pt-2.5 text-[11px]">
                                    @foreach ($rec->executionLogs as $log)
                                        <li class="flex items-center justify-between gap-2 rounded-lg border border-border-subtle bg-surface px-3 py-1.5">
                                            <span class="flex items-center gap-2">
                                                <span class="flex h-5 w-5 items-center justify-center rounded-full bg-ai-soft font-bold text-ai-ink">{{ $log->step_order }}</span>
                                                <code class="font-semibold text-ink">{{ $log->tool_name }}</code>
                                            </span>
                                            <span class="font-medium text-ink-muted tabular-nums">{{ $log->status->label() }} • {{ $log->latency_ms }} ms</span>
                                        </li>
                                    @endforeach
                                </ol>
                            </details>
                        @endif

                        {{-- Action Footer --}}
                        <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                            <div class="flex flex-wrap items-center gap-2.5">
                                <button
                                    type="button"
                                    data-ai-ing-apply-open="{{ $rec->id }}"
                                    class="inline-flex min-h-10 items-center gap-1.5 rounded-xl bg-brand px-4 text-xs font-bold text-white transition-colors hover:bg-brand-hover active:scale-[0.98]"
                                >
                                    <x-icon name="check-circle" class="h-4 w-4" />
                                    <span>Terapkan ke Resep</span>
                                </button>

                                <a
                                    href="{{ route('ai.chat', ['prompt' => $chatPrompt]) }}"
                                    class="inline-flex min-h-10 items-center gap-1.5 rounded-xl border border-indigo-200 bg-surface px-4 text-xs font-bold text-ai-ink transition-colors hover:bg-ai-soft"
                                >
                                    <x-icon name="chat" class="h-4 w-4 text-ai" />
                                    <span>Tanya AI di Chatbot</span>
                                </a>
                            </div>

                            <form method="POST" action="{{ $card['reject_url'] }}">
                                @csrf
                                <button
                                    type="submit"
                                    class="inline-flex min-h-9 items-center rounded-lg px-3 text-xs font-semibold text-ink-muted transition-colors hover:bg-slate-100 hover:text-ink"
                                >
                                    Abaikan
                                </button>
                            </form>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif

        <script id="ai-ing-apply-payloads" type="application/json">@json($applyPayloads)</script>
    </div>

    {{-- Accessible Native <dialog>: Konfirmasi Terapkan ke Resep --}}
    <dialog
        id="ai-ing-apply-dialog"
        aria-labelledby="aia-title"
        class="m-auto w-[calc(100%-2rem)] max-w-lg rounded-2xl border border-border-subtle bg-surface p-0 text-ink shadow-2xl"
    >
        <div class="flex items-center justify-between border-b border-border-subtle px-6 py-4">
            <h2 id="aia-title" class="text-base font-extrabold text-ink">Konfirmasi Terapkan ke Resep</h2>
            <button type="button" data-dialog-close aria-label="Tutup modal" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-ink-muted hover:bg-slate-100">
                <x-icon name="x" class="h-5 w-5" />
            </button>
        </div>

        <form method="POST" action="#" data-aia-form class="space-y-4 px-6 py-5">
            @csrf

            <p data-aia-summary class="text-xs leading-relaxed text-ink-muted"></p>

            <div>
                <p class="mb-2 text-xs font-bold text-ink">Pilih Menu yang Ingin Diperbarui Resepnya:</p>
                <div data-aia-products class="space-y-2"></div>
            </div>

            <div class="grid grid-cols-2 gap-3 border-t border-border-subtle pt-4">
                <button type="button" data-dialog-close class="inline-flex min-h-10 items-center justify-center rounded-xl border border-border-subtle bg-surface px-4 text-xs font-bold text-ink hover:bg-slate-50">
                    Batal
                </button>
                <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-xl bg-brand px-4 text-xs font-bold text-white hover:bg-brand-hover">
                    Ya, Terapkan ke Resep
                </button>
            </div>
        </form>
    </dialog>
</x-layouts.app>
