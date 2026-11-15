<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >
    <meta
        name="csrf-token"
        content="{{ csrf_token() }}"
    >

    <title>{{ $title ?? config('app.name', 'Laravel') }}</title>

    @include('partials.favicon')

    <!-- Icons -->
    @vite(['vendor/twbs/bootstrap-icons/font/bootstrap-icons.css'])

    <!-- Styles -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- Flowbite y Alpine van en resources/js/app.js (sin CDN: algunas redes/VPN los bloquean) --}}

    {{ $styles ?? '' }}
</head>

<body class="{{ $bodyClass ?? 'bg-gray-100' }}">
    <div
        id="app"
        class="flex min-h-screen flex-col"
    >
        {{-- Contenido principal --}}
        <main class="w-full flex-1 overflow-y-auto">
            {{ $slot }}
        </main>
    </div>

    <script src="/app/index.js"></script>
    {{ $scripts ?? '' }}
</body>

</html>
