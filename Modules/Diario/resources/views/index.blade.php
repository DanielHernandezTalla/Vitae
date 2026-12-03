{{--
    Diario: una entrada por día con ánimo y texto. Celular: tira de ánimo arriba y el editor a todo lo ancho.
    Escritorio: editor al centro y, a la derecha, el calendario de ánimo de 28 días y las entradas anteriores.
    Autoguardado 1 s después de dejar de escribir (resources/js/vitae/diario.js, diarioApp). Sin JS, el botón Guardar.
--}}
@php
    $titulo = ucfirst($dia->locale('es_MX')->isoFormat('dddd D [de] MMMM'));
@endphp

<x-vitae-layout titulo="Diario" seccion="diario" :subtitulo="$titulo . ($dia->year !== (int) substr($datos['hoy'], 0, 4) ?' de ' . $dia->year : '')">

    <div x-data="diarioApp(@js($datos))" class="lg:grid lg:grid-cols-[minmax(0,1fr)_320px] lg:items-start lg:gap-6">

        {{-- ===== Editor ===== --}}
        <div class="space-y-4">
            {{-- Tira de ánimo (celular) --}}
            <section class="v-tarjeta lg:hidden" aria-label="Ánimo de los últimos 28 días">
                @include('diario::partials.tira')
            </section>

            <form method="POST" action="{{ route('diario.guardar', $dia->toDateString()) }}" class="v-tarjeta space-y-5" @submit.prevent="guardar()">
                @csrf
                @method('PUT')

                <nav class="flex items-center gap-2" aria-label="Cambiar de día">
                    <a href="{{ route('diario.index', $anterior) }}" class="flex h-11 w-11 items-center justify-center rounded-xl border border-soft text-ink no-underline hover:bg-soft/50">
                        <x-lucide-chevron-left class="h-5 w-5" /><span class="sr-only">Día anterior</span>
                    </a>
                    <div class="min-w-0 flex-1 text-center">
                        <span class="block truncate font-titulo text-xl leading-tight text-ink">{{ $esHoy ? 'Hoy' : $titulo }}</span>
                        <span class="block h-4 text-xs font-semibold" :class="estado === 'error' ? 'text-loss' : 'text-muted'" x-text="textoEstado" aria-live="polite"></span>
                    </div>
                    @if ($siguiente)
                        <a href="{{ route('diario.index', $siguiente) }}" class="flex h-11 w-11 items-center justify-center rounded-xl border border-soft text-ink no-underline hover:bg-soft/50">
                            <x-lucide-chevron-right class="h-5 w-5" /><span class="sr-only">Día siguiente</span>
                        </a>
                    @else
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl border border-soft text-muted opacity-40" aria-hidden="true">
                            <x-lucide-chevron-right class="h-5 w-5" />
                        </span>
                    @endif
                </nav>

                <div>
                    <span class="mb-2 block text-sm font-bold text-ink">¿Cómo te sentiste?</span>
                    <x-mood-picker />
                    <input type="hidden" name="mood" :value="mood ?? ''" value="{{ $datos['mood'] }}">
                </div>

                <div>
                    <label for="diario-texto" class="mb-2 block text-sm font-bold text-ink">Lo que pasó hoy</label>
                    <textarea id="diario-texto" name="body" x-model="body" @input="escribir()" @blur="estado === 'pendiente' && guardar()"
                        class="v-campo min-h-[45vh] resize-y !text-[17px] leading-relaxed lg:min-h-[420px]"
                        placeholder="Escribe lo que quieras recordar de este día…">{{ $datos['body'] }}</textarea>
                </div>

                <div class="flex items-center justify-between gap-3">
                    <p class="m-0 flex items-center gap-1.5 text-[13px] text-muted">
                        <x-lucide-lock class="h-3.5 w-3.5" /> Se guarda cifrado; solo tú lo lees.
                    </p>
                    <noscript><button type="submit" class="v-btn-secundario">Guardar</button></noscript>
                    @unless ($esHoy)
                        <a href="{{ route('diario.index') }}" class="text-sm font-bold text-ink">Ir a hoy</a>
                    @endunless
                </div>
            </form>
        </div>

        {{-- ===== Lado: calendario de ánimo y entradas anteriores ===== --}}
        <aside class="mt-4 space-y-4 lg:sticky lg:top-6 lg:mt-0">
            <section class="v-tarjeta hidden lg:block" aria-label="Ánimo de los últimos 28 días">
                @include('diario::partials.tira')
            </section>

            <section class="v-tarjeta">
                <div class="mb-3 flex items-center justify-between gap-2">
                    <span class="v-etiqueta">Entradas</span>
                </div>
                <form method="GET" action="{{ route('diario.index') }}" class="mb-3 flex gap-2">
                    <label for="diario-ir" class="sr-only">Ir a una fecha</label>
                    <input id="diario-ir" type="date" name="ir" max="{{ $datos['hoy'] }}" value="{{ $dia->toDateString() }}" class="v-campo !min-h-[44px]">
                    <button type="submit" class="v-btn-suave !min-h-[44px] shrink-0 !px-3">Ir</button>
                </form>
                @forelse ($lista as $e)
                    <a href="{{ route('diario.index', $e['fecha']) }}"
                        @class(['block rounded-xl px-2 py-2.5 no-underline transition-colors hover:bg-soft/40', 'bg-gold/10' => $e['fecha'] === $dia->toDateString()])>
                        <span class="flex items-center gap-2">
                            <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background: {{ $e['mood'] ? $animos[$e['mood']][1] : 'transparent' }}; {{ $e['mood'] ? '' : 'box-shadow: inset 0 0 0 1.5px rgb(var(--v-muted))' }}"></span>
                            <span class="text-sm font-bold text-ink">{{ $e['titulo'] }}</span>
                        </span>
                        @if ($e['extracto'])
                            <span class="mt-0.5 block pl-[18px] text-[13px] leading-snug text-muted">{{ $e['extracto'] }}</span>
                        @endif
                    </a>
                @empty
                    <p class="m-0 text-[15px] text-muted">Todavía no hay entradas{{ request('antes') ? ' más antiguas' : '' }}.</p>
                @endforelse
                @if (count($lista) === 20)
                    <a href="{{ route('diario.index', [$dia->toDateString(), 'antes' => end($lista)['fecha']]) }}" class="mt-2 block text-center text-sm font-bold text-ink">Ver más antiguas</a>
                @endif
            </section>
        </aside>
    </div>
</x-vitae-layout>
