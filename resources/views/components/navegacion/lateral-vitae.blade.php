{{--
    Barra lateral de Vitae en computadora (lg+), diseño v1.2 (prototipo "Vitae móvil", fila Computadora).
    Clara, como una app de Mac: logo, buscador (Ctrl K), una sola lista de secciones (Hoy, Plan, Finanzas, Diario y, si
    tiene el Core, Administración) y, abajo, la cuenta.
    - Cada sección con pantallas es una carpeta: el nombre la abre y la flecha enseña sus pantallas sin salir de donde
      estás. La sección actual sale desplegada.
    - Secciones: App\Support\NavegacionVitae (permisos). Pantallas: las de $modulos (type_permissions de cada módulo,
      ya filtradas por rol), así una pantalla nueva registrada en el script SQL sale sola.
    - Pantalla actual: la de la ruta; en un detalle (/finanzas/cuentas/5), la de URL más larga que lo contiene.
    - Administración (seccion 'admin') abre su inicio (/core), con todas sus opciones y su descripción.
    - Favoritos y recientes viven en el buscador (x-navegacion.buscador).
--}}
@props(['seccion' => 'hoy'])

@php

    $usuario = auth()->user();
    $secciones = \App\Support\NavegacionVitae::secciones($usuario);
    $plan = \App\Support\NavegacionVitae::plan($usuario);

    // Pantallas de cada módulo, por su nombre en minúsculas (tareas, rutina, finanzas…)
    $porModulo = collect($modulos ?? [])->mapWithKeys(fn ($m) => [mb_strtolower($m->name) => collect($m->categorias ?? [])->sortBy('orden')
        ->flatMap(fn ($c) => collect($c->typePermissions ?? [])->sortBy('orden'))
        ->filter(fn ($p) => $p->route_name && \Illuminate\Support\Facades\Route::has($p->route_name))
        ->map(fn ($p) => ['texto' => $p->name, 'url' => route($p->route_name), 'ruta' => $p->route_name])
        ->values()]);

    $grupos = [];
    if (isset($secciones['hoy'])) {
        $grupos['hoy'] = ['texto' => 'Hoy', 'icono' => 'sun', 'url' => $secciones['hoy']['url'], 'claves' => ['hoy', 'avisos'], 'pantallas' => collect()];
    }
    if ($plan) {
        $grupos['plan'] = ['texto' => 'Plan', 'icono' => 'list-checks', 'url' => reset($plan)['url'], 'claves' => array_keys($plan),
            'pantallas' => collect(array_keys($plan))->flatMap(fn ($k) => $porModulo[$k] ?? [['texto' => $plan[$k]['texto'], 'url' => $plan[$k]['url'], 'ruta' => null]])];
    }
    foreach (['finanzas' => 'wallet', 'diario' => 'notebook-pen'] as $clave => $icono) {
        if (isset($secciones[$clave])) {
            $pantallas = collect($porModulo[$clave] ?? []);
            $grupos[$clave] = ['texto' => $secciones[$clave]['texto'], 'icono' => $icono, 'url' => $secciones[$clave]['url'], 'claves' => [$clave],
                'pantallas' => $pantallas->count() > 1 ? $pantallas : collect()];
        }
    }

    // Administración: el primer módulo que no es de Vitae (el Core), si el rol lo tiene
    $vitae = ['tareas', 'rutina', 'semana', 'metas', 'diario', 'finanzas'];
    $admin = $porModulo->reject(fn ($p, $k) => in_array($k, $vitae, true) || $p->isEmpty())->first() ?? collect();
    if ($admin->isNotEmpty()) {
        $grupos['admin'] = ['texto' => 'Administración', 'icono' => 'shield', 'url' => route('home.index'), 'claves' => ['admin'], 'pantallas' => $admin];
    }

    // Pantalla actual: ruta exacta, o la de URL más larga que contiene la actual (un detalle)
    $actual = url()->current();
    $todas = collect($grupos)->flatMap(fn ($g) => $g['pantallas']);
    $urlActiva = $todas->first(fn ($p) => $p['ruta'] && request()->routeIs($p['ruta']))['url']
        ?? $todas->filter(fn ($p) => str_starts_with($actual, $p['url'] . '/'))->sortByDesc(fn ($p) => strlen($p['url']))->first()['url']
        ?? null;

    $inicial = mb_strtoupper(mb_substr($usuario?->name ?? '?', 0, 1));
    $ajustes = \Illuminate\Support\Facades\Route::has('ajustes.index') ? route('ajustes.index') : null;
@endphp

<nav class="hidden w-[248px] shrink-0 flex-col gap-4 border-r border-linea bg-[#E9E9EE] px-3 py-[18px] dark:bg-[#161618] lg:flex" aria-label="Secciones de Vitae">
    <a href="{{ route('home.home') }}" class="flex items-center gap-2.5 px-2 py-1 text-ink no-underline">
        <img src="{{ asset('images/brand/vitae-icon.svg') }}" alt="" width="26" height="26" class="h-[26px] w-[26px]">
        <span class="text-[19px] font-semibold tracking-[-0.02em]">Vitae</span>
    </a>

    <button type="button" x-data @click="$dispatch('buscador:abrir')"
        class="flex h-[34px] shrink-0 items-center gap-2 rounded-[9px] bg-soft px-2.5 text-sm text-muted hover:brightness-95">
        <x-lucide-search class="h-4 w-4" />
        <span class="flex-1 text-left">Buscar</span>
        <span class="text-xs">Ctrl K</span>
    </button>

    {{-- Solo la lista se desplaza: el buscador y la cuenta siempre están a la vista --}}
    <ul class="m-0 flex min-h-0 flex-1 list-none flex-col gap-0.5 overflow-y-auto p-0 [scrollbar-width:none]">
        @foreach ($grupos as $clave => $g)
            @php
                $abierta = (bool) array_intersect([$seccion], $g['claves']);
                // La sección misma es la pantalla actual: no tiene pantallas (Hoy) o es su inicio (/core)
                $sola = $abierta && ($g['pantallas']->isEmpty() || (! $urlActiva && $g['url'] === $actual));
            @endphp
            <li class="shrink-0" x-data="{ abierta: @js($abierta) }">
                <div class="relative">
                    <a href="{{ $g['url'] }}" @if ($sola) aria-current="page" @endif
                        class="v-lado-item pr-9 {{ $sola ? 'v-lado-actual' : '' }} {{ $abierta ? 'font-medium' : '' }}">
                        <x-dynamic-component :component="'lucide-' . $g['icono']" class="h-[18px] w-[18px] {{ $abierta ? 'text-azul' : 'text-muted' }}" />
                        {{ $g['texto'] }}
                    </a>
                    @if ($g['pantallas']->isNotEmpty())
                        <button type="button" @click="abierta = ! abierta" :aria-expanded="abierta" aria-expanded="{{ $abierta ? 'true' : 'false' }}"
                            aria-controls="lado-{{ $clave }}" title="Mostrar u ocultar sus pantallas"
                            class="absolute right-1 top-[3px] grid h-7 w-7 place-items-center rounded-[7px] text-muted hover:text-ink">
                            <x-lucide-chevron-right class="h-4 w-4 transition-transform {{ $abierta ? 'rotate-90' : '' }}" ::class="{ 'rotate-90': abierta }" />
                            <span class="sr-only">Pantallas de {{ $g['texto'] }}</span>
                        </button>
                    @endif
                </div>
                @if ($g['pantallas']->isNotEmpty())
                    <ul id="lado-{{ $clave }}" x-show="abierta" @unless ($abierta) x-cloak @endunless class="m-0 mb-1.5 mt-0.5 flex list-none flex-col gap-px p-0">
                        @foreach ($g['pantallas'] as $p)
                            @php $esta = $p['url'] === $urlActiva; @endphp
                            <li>
                                <a href="{{ $p['url'] }}" @if ($esta) aria-current="page" @endif
                                    class="v-lado-item h-[30px] pl-[38px] {{ $esta ? 'v-lado-actual' : 'text-muted' }}">{{ $p['texto'] }}</a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </li>
        @endforeach
    </ul>

    <div class="flex shrink-0 items-center gap-2.5 border-t border-linea px-2 pt-3">
        <a href="{{ $ajustes ?? '#' }}" class="flex min-w-0 flex-1 items-center gap-2.5 text-ink no-underline">
            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-boton text-sm font-semibold text-white" aria-hidden="true">{{ $inicial }}</span>
            <span class="min-w-0">
                <span class="block truncate text-sm font-medium">{{ $usuario?->name }}</span>
                <span class="block text-xs text-muted">Ajustes y cuenta</span>
            </span>
        </a>
        <form method="POST" action="{{ route('logout') }}" class="m-0">
            @csrf
            <button type="submit" class="grid h-8 w-8 place-items-center rounded-full text-muted hover:bg-soft hover:text-ink" title="Cerrar sesión">
                <x-lucide-log-out class="h-[18px] w-[18px]" />
                <span class="sr-only">Cerrar sesión</span>
            </button>
        </form>
    </div>
</nav>
