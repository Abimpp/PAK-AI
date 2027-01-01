@props([
    'label',
    'value',
    'icon' => 'banknote',
    'iconTone' => 'brand',
    'badgeText' => null,
    'badgeVariant' => 'brand',
    'badgeIcon' => null,
    'subtext' => null,
])

@php
    $iconClasses = match ($iconTone) {
        'danger' => 'bg-danger-soft text-danger',
        'warning' => 'bg-culinary-soft text-culinary',
        'ai' => 'bg-ai-soft text-ai',
        default => 'bg-brand-soft text-brand',
    };
@endphp

<article {{ $attributes->merge(['class' => 'serbai-card flex flex-col justify-between gap-3 rounded-2xl border border-border-subtle bg-surface p-5 transition-colors duration-150 hover:border-slate-300']) }}>
    <div class="flex items-start justify-between gap-3">
        <p class="text-sm font-medium text-ink-muted">{{ $label }}</p>
        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $iconClasses }}">
            <x-icon :name="$icon" class="h-[18px] w-[18px]" />
        </span>
    </div>

    <p class="text-2xl font-extrabold tracking-tight text-ink tabular-nums sm:text-[1.625rem]">
        {{ $value }}
    </p>

    <div class="flex flex-wrap items-center gap-2">
        @if ($badgeText)
            <x-status-badge :variant="$badgeVariant">
                @if ($badgeIcon)
                    <x-icon :name="$badgeIcon" class="h-3.5 w-3.5" />
                @endif
                <span>{{ $badgeText }}</span>
            </x-status-badge>
        @endif

        @if ($subtext)
            <p class="text-xs font-medium text-ink-muted tabular-nums">{{ $subtext }}</p>
        @endif
    </div>
</article>
