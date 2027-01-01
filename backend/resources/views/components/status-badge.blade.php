@props([
    'variant' => 'neutral',
])

@php
    $styles = match ($variant) {
        'success' => 'bg-success-soft text-success-ink',
        'danger' => 'bg-danger-soft text-danger-ink',
        'warning' => 'bg-warning-soft text-warning-ink',
        'brand' => 'bg-brand-soft text-brand-ink',
        'ai' => 'bg-ai-soft text-ai-ink',
        default => 'bg-slate-100 text-slate-700',
    };
@endphp

<span {{ $attributes->merge(['class' => "serbai-pill inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-semibold leading-none whitespace-nowrap {$styles}"]) }}>
    {{ $slot }}
</span>
