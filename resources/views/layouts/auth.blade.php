<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Laravel') }} - @yield('title') </title>

    @include('partials.favicon')

    <!-- Fonts -->

    {{-- Icons --}}
    @vite(['vendor/twbs/bootstrap-icons/font/bootstrap-icons.css'])

    <!-- Styles -->
    @vite(['resources/css/app.css', 'resources/sass/app.scss', 'resources/css/layout.css', 'resources/css/tables.css'])

    <!-- Scripts -->
    @vite(['resources/js/app.js'])
</head>

<body>
    <div id="app" class="bg-slate-100 d-flex justify-content-start" style="height: 100vh">

        <main class="main-auth d-flex flex-column justify-content-center gap-4">
            @yield('content')
        </main>

    </div>

    <script src="/app/index.js"></script>
</body>

</html>
