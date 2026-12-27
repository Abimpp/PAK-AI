<x-layouts.app :title="$title" :page-title="$title" :show-search="false">
    <div class="mb-6">
        <h1 id="main-content" tabindex="-1" class="text-2xl font-extrabold tracking-tight text-ink">
            {{ $title }}
        </h1>
        <p class="mt-1 text-sm text-ink-muted">{{ $subtitle }}</p>
    </div>

    <x-card padding="p-8">
        <x-empty-state
            :icon="$icon ?? 'clock'"
            title="Layar {{ $title }} Siap Dibangun Selanjutnya"
            :description="$description"
            action-label="Kembali ke Dashboard"
            :action-href="route('dashboard')"
        />
    </x-card>
</x-layouts.app>
