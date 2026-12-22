{{--
    Inicio de un módulo que no tiene pantalla propia (/core y /herramientas): sus pantallas por categoría.
    $moduloInicial = nombre del módulo en minúsculas; $modulos (CoreServiceProvider) ya viene filtrado por los roles.
--}}
@php
    $actual = $modulos->first(fn ($m) => mb_strtolower($m->name) === $moduloInicial);
    $categorias = collect($actual?->categorias ?? [])->sortBy('orden')
        ->map(fn ($c) => ['nombre' => $c->name, 'pantallas' => collect($c->typePermissions ?? [])->sortBy('orden')->filter(fn ($p) => $p->route_name && Route::has($p->route_name))])
        ->filter(fn ($c) => $c['pantallas']->isNotEmpty());
@endphp

<x-app-module-layout title="Administración">
    <x-catalogo.pagina titulo="Administración" antetitulo="" subtitulo="Usuarios, permisos y pantallas de Vitae">
        <div class="max-w-3xl">
            @forelse ($categorias as $c)
                <div class="v-seccion {{ $loop->first ? '!mt-0' : '' }}"><h2>{{ $c['nombre'] }}</h2></div>
                <ul class="v-lista v-lista-teja">
                    @foreach ($c['pantallas'] as $p)
                        <li>
                            <a href="{{ route($p->route_name) }}" class="v-fila">
                                <span class="grid h-8 w-8 shrink-0 place-items-center text-azul"><i class="bi {{ $p->icon ?: 'bi-window' }} text-lg"></i></span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate">{{ $p->name }}</span>
                                    @if ($p->description)
                                        <span class="v-secundario block">{{ $p->description }}</span>
                                    @endif
                                </span>
                                <x-lucide-chevron-right class="h-[18px] w-[18px] shrink-0 text-muted" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            @empty
                <section class="v-tarjeta">
                    <x-estado-vacio titulo="Sin pantallas" texto="No tienes pantallas de administración asignadas." />
                </section>
            @endforelse
        </div>
    </x-catalogo.pagina>
</x-app-module-layout>
