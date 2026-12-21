{{--
    Gastos fijos (fase R4): cuánto se va al mes, el calendario del mes con un punto por día que toca (verde pagado,
    azul pendiente, rojo atrasado) y la lista en "Toca ahora", "Más adelante" y "Pagados". Confirmar anota el gasto
    (aviso con Deshacer); tocar una fila la abre para "Ya lo pagué", deshacer o editar. Formularios POST con redirect;
    Alpine los manda con api() para el aviso con Deshacer.
    Recibe $m (GastosFijos::mes), $catalogo (cuentas y categorías de gasto) y $hoy (día del mes).
--}}
@php
    use App\Support\Dinero;

    $punto = ['pagado' => 'bg-gain', 'pendiente' => 'bg-azul', 'atrasado' => 'bg-loss'];
@endphp

<x-vitae-layout titulo="Gastos fijos" seccion="finanzas" subtitulo="Lo que pagas cada mes y qué falta"
    :botones="[['name' => 'Agregar gasto fijo', 'icon' => 'plus-lg', 'href' => '#agregar', 'onclick' => 'event.preventDefault(); window.dispatchEvent(new CustomEvent(\'fijos:editar\'))']]">

    <div class="mx-auto max-w-3xl" x-data="{
            abierto: null,
            enviando: false,
            async mandar(url) {
                if (this.enviando) return;
                this.enviando = true;
                try {
                    const r = await window.api(url, 'POST');
                    window.avisoTrasRecargar(r.mensaje, r.deshacer);
                } catch (e) {
                    window.aviso(e.message);
                    this.enviando = false;
                }
            },
        }">

        <section class="v-tarjeta">
            <span class="v-secundario block !text-[15px]">Al mes se te van</span>
            <x-money :cents="$m['total']" class="block text-[34px] font-semibold leading-tight tracking-tight" />
            <span class="v-secundario {{ $m['items'] && ! $m['faltan'] ? '!text-gain' : '' }}">{{ $m['pie'] ?? 'Agrega lo que pagas cada mes: renta, internet, el gimnasio…' }}</span>

            @if ($m['items'])
                <div class="mt-4 border-t border-linea pt-3">
                    <p class="m-0 mb-2 text-[15px] font-semibold">{{ $m['nombreMes'] }}</p>
                    <div class="grid grid-cols-7 text-center text-xs text-muted" aria-hidden="true">
                        @foreach (['L', 'M', 'M', 'J', 'V', 'S', 'D'] as $letra)
                            <span class="pb-1">{{ $letra }}</span>
                        @endforeach
                    </div>
                    <div class="grid grid-cols-7 gap-y-1 text-center">
                        @foreach ($m['calendario'] as $semana)
                            @foreach ($semana as $d)
                                <span class="flex h-10 flex-col items-center justify-center gap-0.5" @if ($d['texto']) title="{{ $d['texto'] }}" @endif>
                                    @if ($d['delMes'])
                                        <span class="cifra grid h-7 w-7 place-items-center rounded-full text-[15px] {{ $d['hoy'] ? 'bg-boton text-white' : ($d['estado'] ? 'text-ink' : 'text-muted') }}">{{ $d['n'] }}</span>
                                        <span class="h-1.5 w-1.5 rounded-full {{ $d['estado'] ? $punto[$d['estado']] : 'bg-transparent' }}"></span>
                                        @if ($d['texto'])
                                            <span class="sr-only">{{ $d['texto'] }}, {{ ['pagado' => 'pagado', 'pendiente' => 'pendiente', 'atrasado' => 'atrasado'][$d['estado']] }}</span>
                                        @endif
                                    @endif
                                </span>
                            @endforeach
                        @endforeach
                    </div>
                    <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-[13px] text-muted" aria-hidden="true">
                        <span class="flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-azul"></span>Por pagar</span>
                        <span class="flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-loss"></span>Atrasado</span>
                        <span class="flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-gain"></span>Pagado</span>
                    </div>
                </div>
            @endif
        </section>

        @foreach ($m['grupos'] as $g)
            <div class="v-seccion">
                <h2>{{ $g['titulo'] }}</h2>
                @if ($g['total'])
                    <span class="v-secundario cifra">{{ Dinero::formato($g['total']) }}</span>
                @endif
            </div>
            <ul class="v-lista v-lista-teja">
                @foreach ($g['items'] as $f)
                    <li>
                        <div class="v-fila min-h-[62px] !pr-3">
                            <button type="button" class="flex min-w-0 flex-1 items-center gap-3 text-left" @click="abierto = abierto === {{ $f['id'] }} ? null : {{ $f['id'] }}"
                                :aria-expanded="abierto === {{ $f['id'] }}">
                                <span class="v-teja text-base" style="background: {{ $f['color'] ?? '#8E8E93' }}33">
                                    @if ($f['estado'] === 'pagado')
                                        <x-lucide-check class="h-[18px] w-[18px] text-gain" stroke-width="2.4" />
                                    @else
                                        {{ $f['icono'] ?: '•' }}
                                    @endif
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate">{{ $f['nombre'] }}</span>
                                    <span class="v-secundario block truncate {{ $f['atrasado'] ? '!text-loss' : '' }}">
                                        {{ $f['estado'] === 'toca' ? Dinero::formato($f['monto']) . ' · ' : '' }}{{ $f['cuando'] }}
                                    </span>
                                </span>
                                @if ($f['estado'] !== 'toca')
                                    <x-money :cents="$f['monto']" class="text-muted" />
                                @endif
                            </button>
                            @if ($f['estado'] === 'toca')
                                <form method="POST" action="{{ $f['urlPagar'] }}" @submit.prevent="mandar(@js($f['urlPagar']))">
                                    @csrf
                                    <button type="submit" class="v-btn-principal !min-h-[36px] !px-4 !text-[15px]" :disabled="enviando">Confirmar</button>
                                </form>
                            @endif
                        </div>
                        <div x-show="abierto === {{ $f['id'] }}" x-cloak class="flex flex-wrap items-center justify-between gap-2 px-4 pb-3">
                            <span class="v-secundario">Sale de {{ $f['cuenta'] }} · el {{ $f['editar']['day_of_month'] }} de cada mes</span>
                            <span class="flex items-center gap-1">
                                @if ($f['estado'] === 'espera')
                                    <form method="POST" action="{{ $f['urlPagar'] }}" @submit.prevent="mandar(@js($f['urlPagar']))">
                                        @csrf
                                        <button type="submit" class="v-liga px-2" :disabled="enviando">Ya lo pagué</button>
                                    </form>
                                @elseif ($f['estado'] === 'pagado')
                                    <form method="POST" action="{{ $f['urlDeshacer'] }}" @submit.prevent="mandar(@js($f['urlDeshacer']))">
                                        @csrf
                                        <button type="submit" class="v-liga px-2" :disabled="enviando">Deshacer el pago</button>
                                    </form>
                                @endif
                                <button type="button" class="v-liga px-2" @click="window.dispatchEvent(new CustomEvent('fijos:editar', { detail: @js($f['editar']) }))">Editar</button>
                            </span>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endforeach

        <ul class="v-lista mt-3" id="agregar">
            <li>
                <button type="button" class="v-fila text-azul" @click="window.dispatchEvent(new CustomEvent('fijos:editar'))">
                    <span class="grid h-8 w-8 place-items-center"><x-lucide-plus class="h-5 w-5" /></span>
                    <span class="flex-1 text-left">Agregar gasto fijo</span>
                </button>
            </li>
        </ul>
        <p class="v-secundario m-0 mt-2.5 px-4">Nada se paga solo: cuando lo pagues, tócale Confirmar y lo anoto como gasto con la fecha de hoy.</p>

        {{-- Hoja de un gasto fijo (agregar o editar) --}}
        <div x-data="{
                f: null,
                abrir(d) {
                    this.f = Object.assign({ id: null, name: '', amount: '', day_of_month: 1, account_id: @js($catalogo['cuentas'][0]['id'] ?? null), category_id: @js($catalogo['categorias'][0]['id'] ?? null), ya: false, seguro: false }, d || {});
                    window.abrirHoja('fijo');
                },
            }" @fijos:editar.window="abrir($event.detail)">
            <x-bottom-sheet nombre="fijo" titulo="Gasto fijo">
                <template x-if="f">
                    <div class="space-y-4">
                        <form method="POST" :action="f.id ? '{{ url('/finanzas/fijos') }}/' + f.id : '{{ route('finanzas.fijos.store') }}'" class="space-y-4">
                            @csrf
                            <template x-if="f.id"><input type="hidden" name="_method" value="PUT"></template>
                            <h2 class="m-0 text-center text-[17px] font-semibold" x-text="f.id ? 'Editar ' + f.name : 'Agregar gasto fijo'"></h2>
                            @if (! $catalogo['cuentas'] || ! $catalogo['categorias'])
                                <p class="v-secundario m-0 text-center">{{ ! $catalogo['cuentas'] ? 'Primero agrega la cuenta o tarjeta de donde pagas.' : 'Primero agrega una categoría de gasto en Ajustes.' }}</p>
                            @else
                                <div>
                                    <label for="fijo-nombre" class="mb-1.5 block text-sm font-bold text-ink">¿Qué pagas?</label>
                                    <input id="fijo-nombre" name="name" x-model="f.name" maxlength="60" required class="v-campo" placeholder="Ej. Internet">
                                </div>
                                <div class="grid grid-cols-[minmax(0,1fr)_120px] gap-3">
                                    <div>
                                        <label for="fijo-monto" class="mb-1.5 block text-sm font-bold text-ink">¿Cuánto?</label>
                                        <input id="fijo-monto" name="amount" x-model="f.amount" inputmode="decimal" required class="v-campo cifra" placeholder="0.00">
                                    </div>
                                    <div>
                                        <label for="fijo-dia" class="mb-1.5 block text-sm font-bold text-ink">Día</label>
                                        <select id="fijo-dia" name="day_of_month" x-model.number="f.day_of_month" class="v-campo">
                                            @for ($d = 1; $d <= 31; $d++)
                                                <option value="{{ $d }}">{{ $d }}</option>
                                            @endfor
                                        </select>
                                    </div>
                                </div>
                                <p class="m-0 -mt-2 text-[13px] text-muted" x-show="f.day_of_month > 28">Si el mes es más corto, te lo recuerdo su último día.</p>
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label for="fijo-cuenta" class="mb-1.5 block text-sm font-bold text-ink">Sale de</label>
                                        <select id="fijo-cuenta" name="account_id" x-model.number="f.account_id" class="v-campo">
                                            @foreach ($catalogo['cuentas'] as $c)
                                                <option value="{{ $c['id'] }}">{{ $c['nombre'] }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label for="fijo-categoria" class="mb-1.5 block text-sm font-bold text-ink">Categoría</label>
                                        <select id="fijo-categoria" name="category_id" x-model.number="f.category_id" class="v-campo">
                                            @foreach ($catalogo['categorias'] as $c)
                                                <option value="{{ $c['id'] }}">{{ $c['nombre'] }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <label class="flex items-center gap-3 text-[15px]" x-show="!f.id && f.day_of_month <= {{ $hoy }}">
                                    <input type="checkbox" name="ya_pagado" value="1" x-model="f.ya" class="h-5 w-5 rounded border-borde text-boton">
                                    Ya pagué el de este mes
                                </label>
                                <button type="submit" class="v-btn-principal w-full" x-text="f.id ? 'Guardar' : 'Agregar'"></button>
                            @endif
                        </form>
                        <template x-if="f.id">
                            <form method="POST" :action="'{{ url('/finanzas/fijos') }}/' + f.id" class="text-center"
                                @submit="if (!f.seguro) { $event.preventDefault(); f.seguro = true; setTimeout(() => (f.seguro = false), 4000) }">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="v-liga !text-loss" x-text="f.seguro ? 'Toca otra vez para quitarlo' : 'Quitar este gasto fijo'"></button>
                            </form>
                        </template>
                    </div>
                </template>
            </x-bottom-sheet>
        </div>
    </div>
</x-vitae-layout>
