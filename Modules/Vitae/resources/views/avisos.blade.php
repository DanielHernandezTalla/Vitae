{{--
    Centro de avisos (la campana de Hoy): los avisos de los últimos 30 días, de hoy hacia atrás. Abrir la pantalla los
    marca como leídos; los que eran nuevos llevan un punto. Recibe $grupos (Hoy, Ayer, Antes) y $nuevos (ids).
--}}
@php
    $iconos = ['tareas' => ['square-check-big', '#2B62C9'], 'pagos' => ['credit-card', '#C2453D'], 'fijos' => ['repeat', '#5D6472'], 'rutina' => ['sun', '#B9731F'], 'prueba' => ['bell', '#5D6472']];
@endphp
<x-vitae-layout titulo="Avisos" seccion="avisos" subtitulo="Lo que Vitae te ha recordado">
    <div class="max-w-3xl lg:-mt-[26px]">
        @forelse ($grupos as $titulo => $avisos)
            <div class="v-seccion"><h2>{{ $titulo }}</h2></div>
            <ul class="v-lista v-lista-teja">
                @foreach ($avisos as $a)
                    @php [$icono, $color] = $iconos[$a->kind] ?? $iconos['prueba']; @endphp
                    <li>
                        <a href="{{ $a->url ?: route('home.home') }}" class="v-fila items-start !py-3">
                            <span class="v-teja mt-0.5" style="background: {{ $color }}"><x-dynamic-component :component="'lucide-' . $icono" class="h-[18px] w-[18px]" /></span>
                            <span class="min-w-0 flex-1">
                                <span class="flex items-center gap-2">
                                    <span class="truncate">{{ $a->title }}</span>
                                    @if (in_array($a->id, $nuevos, true))
                                        <span class="h-2 w-2 shrink-0 rounded-full bg-azul"><span class="sr-only">Nuevo</span></span>
                                    @endif
                                </span>
                                <span class="v-secundario block">{{ $a->body }}</span>
                                @if ($titulo === 'Antes')
                                    <span class="mt-0.5 block text-[13px] text-muted">{{ ucfirst($a->day->locale('es')->isoFormat('dddd D [de] MMMM')) }}</span>
                                @endif
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @empty
            <section class="v-tarjeta lg:mt-[26px]">
                <x-estado-vacio titulo="Sin avisos" texto="Aquí verás lo que Vitae te recuerde: pendientes de hoy, pagos de tarjeta, gastos fijos y tu rutina." />
            </section>
        @endforelse

        <p class="v-secundario m-0 mt-4 px-4">Elige qué te avisa y a qué hora en <a href="{{ route('ajustes.index') }}#avisos" class="v-liga">Ajustes › Avisos</a>.</p>
    </div>
</x-vitae-layout>
