{{--
    Pantalla de administración: encabezado de Vitae (celular y computadora), selector de pantallas en el celular y la
    columna de contenido. Va dentro de x-app-module-layout.
        <x-catalogo.pagina titulo="Catálogo de Roles" :boton="['name' => 'Agregar rol', 'modal' => 'modalCrearRol', 'permission' => '…', 'icon' => 'person-plus']">
            <x-catalogo.filtros ... />
            <x-catalogo.listado ... />
        </x-catalogo.pagina>
    - boton: uno o una lista. name, icon (sin bi-), modal (id que abre), url (nombre de ruta) o href, onclick, permission.
    - regresar: URL de la pantalla de la que cuelga un detalle. subtitulo: si falta, la descripción de la pantalla.
    - antetitulo: renglón chico arriba del título. ancho: clase del ancho máximo.
--}}
@props([
    'titulo',
    'subtitulo' => null,
    'boton' => null,
    'regresar' => null,
    'antetitulo' => 'Administración',
    'ancho' => 'max-w-[1280px]',
])

@php
    $permisos = collect(\App\Helpers\PermissionHelper::getUserPermissions());
    $botones = collect($boton ? (isset($boton['name']) ? [$boton] : $boton) : [])
        ->filter(fn ($b) => empty($b['permission']) || $permisos->contains($b['permission']))
        ->map(fn ($b) => [
            'name' => $b['name'],
            'icon' => $b['icon'] ?? 'plus-lg',
            'href' => ! empty($b['url']) ? route($b['url']) : ($b['href'] ?? 'javascript:void(0)'),
            'onclick' => $b['onclick'] ?? null,
            'modal' => $b['modal'] ?? null,
        ])->values()->all();

    // Pantallas de este módulo ($modulo lo comparte CoreServiceProvider): selector del celular y descripción de la actual
    $pantallas = collect($modulo?->categorias ?? [])->sortBy('orden')
        ->flatMap(fn ($c) => collect($c->typePermissions ?? [])->sortBy('orden'))
        ->filter(fn ($p) => $p->route_name && Route::has($p->route_name));
    $actual = $pantallas->first(fn ($p) => request()->routeIs($p->route_name));
    $subtitulo ??= $actual?->description;
@endphp

<x-encabezado-movil :titulo="$regresar ? $titulo : ($actual?->name ?? $titulo)" :antetitulo="$regresar ? null : $antetitulo" :botones="$botones" :regresar="$regresar" />
<x-encabezado-escritorio :titulo="$titulo" :antetitulo="$antetitulo" :subtitulo="$subtitulo" :botones="$botones" :regresar="$regresar" :ancho="$ancho" />

@if (! $regresar && $actual && $pantallas->count() > 1)
    <nav x-data x-init="$el.scrollLeft = ($el.querySelector('[aria-current]')?.offsetLeft ?? 0) - 60" class="v-selector relative mx-4 mt-3 lg:hidden" aria-label="Pantallas de administración">
        @foreach ($pantallas as $p)
            <a href="{{ route($p->route_name) }}" @if ($p->is($actual)) aria-current="page" @endif>{{ $p->name }}</a>
        @endforeach
    </nav>
@endif

<main class="flex-1 bg-canvas">
    <div class="{{ $ancho }} mx-auto flex w-full flex-col gap-4 px-4 pb-32 pt-4 lg:px-10 lg:pb-12 lg:pt-0">
        {{ $slot }}
    </div>
</main>
