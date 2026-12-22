{{--
    Barra lateral de Vitae en computadora (lg+), diseño v1.2 (prototipo "Vitae móvil", fila Computadora).
    Clara, como una app de Mac: logo, buscador (Ctrl K), las 4 secciones (Hoy, Plan, Finanzas, Diario) y, debajo de la
    sección abierta, sus pantallas; abajo, Administración (si tiene el Core) y la cuenta.
    - Secciones: App\Support\NavegacionVitae (permisos). Pantallas: las de $modulos (type_permissions de cada módulo,
      ya filtradas por rol), así una pantalla nueva registrada en el script SQL sale sola.
    - Pantalla actual: la de la ruta; en un detalle (/finanzas/cuentas/5), la de URL más larga que lo contiene.
    - Administración (seccion 'admin'): abre sus pantallas ahí mismo, abajo.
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

    // Pantalla actual: ruta exacta, o la de URL más larga que contiene la actual (un detalle)
    $actual = url()->current();
    $todas = collect($grupos)->flatMap(fn ($g) => $g['pantallas'])->concat($admin);
    $urlActiva = $todas->first(fn ($p) => $p['ruta'] && request()->routeIs($p['ruta']))['url']
        ?? $todas->filter(fn ($p) => str_starts_with($actual, $p['url'] . '/'))->sortByDesc(fn ($p) => strlen($p['url']))->first()['url']
        ?? null;

    $inicial = mb_strtoupper(mb_substr($usuario?->name ?? '?', 0, 1));
    $ajustes = \Illuminate\Support\Facades\Route::has('ajustes.index') ? route('ajustes.index') : null;
@endphp

<nav class="hidden w-[248px] shrink-0 flex-col gap-4 overflow-y-auto border-r border-linea bg-[#E9E9EE] px-3 py-[18px] dark:bg-[#161618] lg:flex" aria-label="Secciones de Vitae">
    <a href="{{ route('home.home') }}" class="flex items-center gap-2.5 px-2 py-1 text-ink no-underline">
        <img src="{{ asset('images/brand/vitae-icon.svg') }}" alt="" width="26" height="26" class="h-[26px] w-[26px]">
        <span class="text-[19px] font-semibold tracking-[-0.02em]">Vitae</span>
    </a>

    <button type="button" x-data @click="$dispatch('buscador:abrir')"
        class="flex h-[34px] items-center gap-2 rounded-[9px] bg-soft px-2.5 text-sm text-muted hover:brightness-95">
        <x-lucide-search class="h-4 w-4" />
        <span class="flex-1 text-left">Buscar</span>
        <span class="text-xs">Ctrl K</span>
    </button>

    <ul class="m-0 flex list-none flex-col gap-0.5 p-0">
        @foreach ($grupos as $g)
            @php
                $abierta = (bool) array_intersect([$seccion], $g['claves']);
                $sola = $abierta && $g['pantallas']->isEmpty();
            @endphp
            <li>
                <a href="{{ $g['url'] }}" @if ($sola) aria-current="page" @endif
                    class="v-lado-item {{ $sola ? 'v-lado-actual' : '' }} {{ $abierta ? 'font-medium' : '' }}">
                    <x-dynamic-component :component="'lucide-' . $g['icono']" class="h-[18px] w-[18px] {{ $abierta ? 'text-azul' : 'text-muted' }}" />
                    {{ $g['texto'] }}
                </a>
                @if ($abierta && $g['pantallas']->isNotEmpty())
                    <ul class="m-0 mb-1.5 mt-0.5 flex list-none flex-col gap-px p-0">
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

    <div class="mt-auto flex flex-col gap-1">
        @if ($admin->isNotEmpty())
            <a href="{{ $admin->first()['url'] }}" class="v-lado-item {{ $seccion === 'admin' ? 'font-medium' : 'text-muted' }}">
                <x-lucide-shield class="h-[18px] w-[18px] {{ $seccion === 'admin' ? 'text-azul' : '' }}" />
                Administración
            </a>
            @if ($seccion === 'admin')
                <ul class="m-0 mb-1.5 flex list-none flex-col gap-px p-0">
                    @foreach ($admin as $p)
                        @php $esta = $p['url'] === $urlActiva; @endphp
                        <li>
                            <a href="{{ $p['url'] }}" @if ($esta) aria-current="page" @endif
                                class="v-lado-item h-[30px] pl-[38px] {{ $esta ? 'v-lado-actual' : 'text-muted' }}">{{ $p['texto'] }}</a>
                        </li>
                    @endforeach
                </ul>
            @endif
        @endif
        <div class="flex items-center gap-2.5 border-t border-linea px-2 pt-3">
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
    </div>
</nav>
