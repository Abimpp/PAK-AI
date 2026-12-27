@props([
    'title' => 'Kasir (POS)',
])

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · PAK-AI</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-canvas text-ink antialiased lg:h-screen lg:overflow-hidden">
    <a href="#main-content" class="skip-link">Lewati ke katalog kasir</a>

    <div class="flex min-h-screen lg:h-screen">
        <x-sidebar
            :user="$shellUser"
            :restaurant="$shellRestaurant"
            :pending-ai-count="$shellPendingAiCount"
        />

        {{-- Main POS Workspace --}}
        <main class="flex min-w-0 flex-1 flex-col md:pl-[72px] lg:h-screen xl:pl-64">
            {{ $slot }}
        </main>
    </div>
</body>
</html>
