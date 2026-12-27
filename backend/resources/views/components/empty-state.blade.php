@props([
    'icon' => 'check-circle',
    'title',
    'description' => null,
    'actionLabel' => null,
    'actionHref' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center rounded-xl border border-dashed border-slate-300 bg-slate-50/70 px-5 py-8 text-center']) }}>
    <span class="mb-3 flex h-11 w-11 items-center justify-center rounded-xl bg-brand-soft text-brand">
        <x-icon :name="$icon" class="h-5 w-5" />
    </span>
    <p class="text-sm font-semibold text-ink">{{ $title }}</p>
    @if ($description)
        <p class="mt-1 max-w-sm text-xs leading-relaxed text-ink-muted">{{ $description }}</p>
    @endif
    @if ($actionLabel && $actionHref)
        <a
            href="{{ $actionHref }}"
            class="mt-4 inline-flex min-h-10 items-center gap-1.5 rounded-lg bg-brand px-4 py-2 text-xs font-semibold text-white transition-colors duration-150 hover:bg-brand-hover active:scale-[0.98]"
        >
            {{ $actionLabel }}
            <x-icon name="arrow-right" class="h-3.5 w-3.5" />
        </a>
    @endif
</div>
