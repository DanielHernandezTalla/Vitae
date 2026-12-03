{{--
    Hoy. Fase 0: encabezado marino con saludo y fecha (hora local del usuario) y un bloque por cada módulo permitido.
    Celular: una columna. Escritorio: izquierda ánimo y rutina; derecha agenda, pendientes y finanzas.
--}}
@php
    // [clave de sección, etiqueta, ícono, texto mientras llega, columna]
    $bloques = [
        ['diario', 'Ánimo', 'sun-moon', 'Aquí marcarás cómo te sientes hoy con un toque.', 'izquierda'],
        ['rutina', 'Rutina del momento', 'sun', 'Aquí aparecerá el bloque de tu rutina que toca según la hora.', 'izquierda'],
        ['semana', 'Lo que sigue', 'calendar-days', 'Aquí verás lo que sigue hoy en Mi semana.', 'derecha'],
        ['tareas', 'Pendientes', 'square-check-big', 'Aquí verás tus pendientes atrasados, los de hoy y los sin fecha.', 'derecha'],
        ['finanzas', 'Finanzas', 'wallet', 'Aquí verás lo gastado hoy, tu patrimonio y lo que está por vencer.', 'derecha'],
    ];
    $visibles = array_filter($bloques, fn ($b) => isset($secciones[$b[0]]));
@endphp

<x-vitae-layout titulo="Hoy" seccion="hoy">
    {{-- Encabezado de Hoy con el patrón Órbitas: sol en la mañana y la tarde, luna en la noche --}}
    <x-slot:encabezado>
        <header class="relative shrink-0 overflow-hidden rounded-b-[28px] text-white lg:rounded-none"
            style="background-color: {{ $momento === 'noche' ? '#172033' : '#1E2A44' }}">
            <img src="{{ asset('images/brand/vitae-orbitas-' . $momento . '.svg') }}" alt=""
                class="pointer-events-none absolute right-0 top-1/2 h-[220px] w-auto max-w-none -translate-y-1/2 lg:h-[260px]">
            <div class="relative mx-auto max-w-[1200px] px-4 pb-8 pt-5 lg:px-8 lg:pb-10 lg:pt-8">
                <p class="m-0 hidden text-[13px] text-[#98A3B8] lg:block">Vitae <span class="px-1">›</span> <strong class="text-[#F0BC55]">Hoy</strong></p>
                <p class="m-0 font-mano text-[27px] leading-none text-[#F0BC55] lg:mt-2 lg:text-[30px]">{{ $saludo }}, {{ $nombre }}</p>
                <h1 class="m-0 mt-1.5 font-titulo text-[36px] leading-none text-white lg:text-[46px]">{{ $fecha }}</h1>
            </div>
        </header>
    </x-slot:encabezado>

    @if (empty($visibles))
        <section class="v-tarjeta">
            <x-estado-vacio texto="Todavía no tienes módulos asignados. Pide al administrador que te dé acceso." />
        </section>
    @else
        <div class="grid gap-4 lg:grid-cols-2 lg:gap-6">
            @foreach (['izquierda', 'derecha'] as $columna)
                <div class="space-y-4 lg:space-y-6">
                    @foreach ($visibles as [$clave, $etiqueta, $icono, $texto, $col])
                        @continue($col !== $columna)
                        <section class="v-tarjeta">
                            <div class="flex items-center justify-between gap-3">
                                <h2 class="v-etiqueta">
                                    <x-dynamic-component :component="'lucide-' . $icono" class="h-4 w-4" />
                                    {{ $etiqueta }}
                                </h2>
                                <a href="{{ $secciones[$clave]['url'] }}" class="flex h-11 items-center gap-1 text-sm font-semibold text-muted hover:text-ink">
                                    Abrir <x-lucide-chevron-right class="h-4 w-4" />
                                </a>
                            </div>
                            <x-estado-vacio :texto="$texto" class="!py-6" />
                        </section>
                    @endforeach
                </div>
            @endforeach
        </div>
    @endif
</x-vitae-layout>
