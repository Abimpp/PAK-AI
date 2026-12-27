@props([
    'active' => 'bundling',
    'pendingCount' => 0,
    'maxSlots' => 5,
])

<nav aria-label="Tab Modul Asisten AI" class="mb-6 border-b border-border-subtle">
    <ul class="flex flex-wrap gap-6">
        <li>
            <a
                href="{{ route('ai.bundling') }}"
                @if ($active === 'bundling') aria-current="page" @endif
                class="inline-flex min-h-11 items-center gap-2 border-b-2 pb-3 text-sm transition-colors {{ $active === 'bundling'
                    ? 'border-ai font-bold text-ai-ink'
                    : 'border-transparent font-semibold text-ink-muted hover:border-slate-300 hover:text-ink' }}"
            >
                <x-icon name="sparkles" class="h-4 w-4 {{ $active === 'bundling' ? 'text-ai' : 'text-slate-500' }}" />
                <span>Rekomendasi Bundling Otomatis</span>
                <span class="rounded-full bg-ai-soft px-2 py-0.5 text-[11px] font-bold text-ai-ink tabular-nums">
                    {{ $pendingCount }} / {{ $maxSlots }}
                </span>
            </a>
        </li>

        <li>
            <a
                href="{{ route('ai.ingredients') }}"
                @if ($active === 'ingredients') aria-current="page" @endif
                class="inline-flex min-h-11 items-center gap-2 border-b-2 pb-3 text-sm transition-colors {{ $active === 'ingredients'
                    ? 'border-ai font-bold text-ai-ink'
                    : 'border-transparent font-semibold text-ink-muted hover:border-slate-300 hover:text-ink' }}"
            >
                <x-icon name="products" class="h-4 w-4 {{ $active === 'ingredients' ? 'text-ai' : 'text-slate-500' }}" />
                <span>Alternatif Bahan Baku</span>
            </a>
        </li>

        <li>
            <a
                href="{{ route('ai.strategy') }}"
                @if ($active === 'strategy') aria-current="page" @endif
                class="inline-flex min-h-11 items-center gap-2 border-b-2 pb-3 text-sm transition-colors {{ $active === 'strategy'
                    ? 'border-ai font-bold text-ai-ink'
                    : 'border-transparent font-semibold text-ink-muted hover:border-slate-300 hover:text-ink' }}"
            >
                <x-icon name="trending-up" class="h-4 w-4 {{ $active === 'strategy' ? 'text-ai' : 'text-slate-500' }}" />
                <span>Strategi Penjualan &amp; Target Profit</span>
            </a>
        </li>
    </ul>
</nav>
