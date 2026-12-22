{{--
    Cuentas: por grupo con su total, las archivadas al final y la hoja "Nueva cuenta" (?nueva=1 la abre).
    Celular: "Organizar" (?organizar=1) cambia la lista por el orden de la pila de Finanzas, con flechas y el ojo para ocultar.
--}}
<x-vitae-layout titulo="Cuentas" seccion="finanzas" subtitulo="Tus cuentas, tarjetas y créditos con su saldo exacto"
    :botones="[['name' => 'Nueva cuenta', 'icon' => 'plus-lg', 'href' => route('finanzas.cuentas', ['nueva' => 1]), 'onclick' => 'event.preventDefault(); window.abrirHoja(\'nueva-cuenta\')']]">

    @include('finanzas::partials.organizar-cuentas')

    <div x-data x-init="@if (request()->boolean('nueva') || ($errors->any() && old('kind'))) $nextTick(() => window.abrirHoja('nueva-cuenta')) @endif" class="space-y-4 lg:grid lg:grid-cols-2 lg:items-start lg:gap-x-7 lg:gap-y-4 lg:space-y-0">
        @forelse ($grupos as $g)
            <section class="v-tarjeta" aria-label="{{ $g['nombre'] }}">
                <div class="mb-2 flex items-center justify-between gap-2">
                    <span class="v-etiqueta">{{ $g['nombre'] }}</span>
                    <x-money :cents="$g['clave'] === 'debts' ? -$g['total'] : $g['total']" class="text-base font-bold {{ $g['clave'] === 'debts' ? 'text-loss' : 'text-ink' }}" />
                </div>
                <div class="space-y-0.5">
                    @foreach ($g['cuentas'] as $c)
                        @include('finanzas::partials.cuenta-fila', ['c' => $c])
                    @endforeach
                </div>
            </section>
        @empty
            <div class="v-tarjeta">
                <x-estado-vacio ilustracion titulo="Aún no tienes cuentas"
                    texto="Agrega tu efectivo, tu banco, tu tarjeta o tu crédito con lo que tienen hoy." />
                <div class="flex justify-center pb-4">
                    <button type="button" @click="window.abrirHoja('nueva-cuenta')" class="v-btn-secundario">Agregar cuenta</button>
                </div>
            </div>
        @endforelse

        @if (count($archivadas))
            <details class="v-tarjeta group lg:col-span-2">
                <summary class="flex min-h-[44px] cursor-pointer list-none items-center justify-between gap-2 text-sm font-bold text-ink">
                    <span>Archivadas ({{ count($archivadas) }})</span>
                    <x-lucide-chevron-down class="h-5 w-5 text-muted transition-transform group-open:rotate-180" />
                </summary>
                <div class="mt-2 space-y-0.5 opacity-80">
                    @foreach ($archivadas as $c)
                        @include('finanzas::partials.cuenta-fila', ['c' => $c])
                    @endforeach
                </div>
            </details>
        @endif
    </div>

    @include('finanzas::partials.cuenta-form', ['cuenta' => null])
</x-vitae-layout>
