{{-- Gastos e ingresos del mes por categoría (MoneySummary::mes). $resumen, $mes; $enlace (opcional) a Movimientos --}}
@php $enlace = $enlace ?? null; @endphp
<section class="v-tarjeta space-y-4" aria-label="Resumen del mes">
    <div class="flex items-center justify-between gap-2">
        <span class="v-etiqueta">{{ ucfirst($mes->locale('es_MX')->isoFormat('MMMM YYYY')) }}</span>
        @if ($enlace)
            <a href="{{ $enlace }}" class="text-sm font-bold text-ink">Ver movimientos</a>
        @endif
    </div>

    <dl class="grid grid-cols-3 gap-2 text-center">
        <div class="rounded-xl bg-soft/50 px-2 py-2.5">
            <dt class="text-[12px] font-semibold text-muted">Gastos</dt>
            <dd class="m-0"><x-money :cents="$resumen['gastos']" class="text-base font-bold text-loss" /></dd>
        </div>
        <div class="rounded-xl bg-soft/50 px-2 py-2.5">
            <dt class="text-[12px] font-semibold text-muted">Ingresos</dt>
            <dd class="m-0"><x-money :cents="$resumen['ingresos']" class="text-base font-bold text-gain" /></dd>
        </div>
        <div class="rounded-xl bg-soft/50 px-2 py-2.5">
            <dt class="text-[12px] font-semibold text-muted">Balance</dt>
            <dd class="m-0"><x-money :cents="$resumen['balance']" signo color class="text-base font-bold" /></dd>
        </div>
    </dl>

    @foreach ([['categoriasGasto', 'En qué gastaste', 'Aún no hay gastos este mes.'], ['categoriasIngreso', 'De dónde entró', null]] as [$clave, $titulo, $vacio])
        @if (count($resumen[$clave]))
            <div>
                <h3 class="mb-2 text-sm font-bold text-ink">{{ $titulo }}</h3>
                <ul class="space-y-2.5">
                    @foreach ($resumen[$clave] as $cat)
                        <li>
                            <div class="flex items-center gap-2 text-sm">
                                <span aria-hidden="true">{{ $cat['icon'] }}</span>
                                <span class="min-w-0 flex-1 truncate font-semibold text-ink">{{ $cat['name'] }}</span>
                                <span class="text-[12px] text-muted">{{ $cat['porcentaje'] }}%</span>
                                <x-money :cents="$cat['total']" class="w-24 text-right font-bold text-ink" />
                            </div>
                            <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-soft">
                                <span class="block h-full rounded-full" style="width: {{ max(2, $cat['porcentaje']) }}%; background-color: {{ $cat['color'] }}"></span>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        @elseif ($vacio)
            <p class="text-sm text-muted">{{ $vacio }}</p>
        @endif
    @endforeach
</section>
