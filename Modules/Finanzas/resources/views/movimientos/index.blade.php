{{--
    Movimientos del mes de todas las cuentas, por día, y el resumen por categoría (a la derecha en escritorio, arriba
    en celular). Tocar un movimiento lo abre para editarlo o borrarlo.
--}}
@php $nombreMes = ucfirst($mes->locale('es_MX')->isoFormat('MMMM YYYY')); @endphp

<x-vitae-layout titulo="Movimientos" seccion="finanzas" subtitulo="Gastos, ingresos y transferencias del mes"
    :botones="[['name' => 'Anotar gasto', 'icon' => 'plus-lg', 'href' => route('finanzas.movimientos'), 'onclick' => 'event.preventDefault(); window.dispatchEvent(new CustomEvent(\'finanzas:capturar\', { detail: { tipo: \'expense\' } }))']]">

    <nav class="mb-4 flex items-center gap-2" aria-label="Cambiar de mes">
        <a href="{{ route('finanzas.movimientos', $anterior) }}" class="flex h-11 w-11 items-center justify-center rounded-xl border border-soft bg-surface text-ink no-underline hover:bg-soft/50">
            <x-lucide-chevron-left class="h-5 w-5" /><span class="sr-only">Mes anterior</span>
        </a>
        <span class="flex-1 text-center font-titulo text-xl text-ink">{{ $nombreMes }}</span>
        @if ($siguiente)
            <a href="{{ route('finanzas.movimientos', $siguiente) }}" class="flex h-11 w-11 items-center justify-center rounded-xl border border-soft bg-surface text-ink no-underline hover:bg-soft/50">
                <x-lucide-chevron-right class="h-5 w-5" /><span class="sr-only">Mes siguiente</span>
            </a>
        @else
            <span class="flex h-11 w-11 items-center justify-center rounded-xl border border-soft text-muted opacity-40" aria-hidden="true"><x-lucide-chevron-right class="h-5 w-5" /></span>
        @endif
    </nav>

    <div class="flex flex-col gap-4 lg:grid lg:grid-cols-[minmax(0,1fr)_360px] lg:items-start lg:gap-6">
        <aside class="lg:sticky lg:top-6 lg:order-2">
            @include('finanzas::partials.resumen', ['resumen' => $resumen, 'mes' => $mes])
        </aside>

        <div class="lg:order-1">
            @if (count($dias))
                @include('finanzas::partials.movimientos', ['dias' => $dias, 'cuentaId' => null])
            @else
                <div class="v-tarjeta">
                    <x-estado-vacio ilustracion titulo="Sin movimientos"
                        texto="Nada anotado en {{ mb_strtolower($nombreMes) }}. Usa “Anotar gasto” o el botón + para empezar." />
                </div>
            @endif
        </div>
    </div>
</x-vitae-layout>
