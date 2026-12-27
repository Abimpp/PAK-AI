@props([
    'padding' => 'p-5 sm:p-6',
])

<section {{ $attributes->merge(['class' => "pakai-card rounded-2xl border border-border-subtle bg-surface {$padding}"]) }}>
    {{ $slot }}
</section>
