{{--
    Metas (fase R5), dentro de Plan. Una tarjeta por meta como en el prototipo: ícono, para cuándo, porcentaje, barra
    y de dónde sale el avance. Abajo las logradas. Recibe $lista (Metas::lista) y $opciones (para la hoja).
--}}
<x-vitae-layout titulo="Metas" seccion="metas" subtitulo="Lo que quieres lograr y cuánto llevas"
    :botones="[['name' => 'Nueva meta', 'icon' => 'plus-lg', 'href' => '#nueva', 'onclick' => 'event.preventDefault(); window.dispatchEvent(new CustomEvent(\'metas:editar\'))']]">
    <div class="mx-auto max-w-3xl">
        @if (! $lista['enCurso'] && ! $lista['logradas'])
            <section class="v-tarjeta">
                <x-estado-vacio titulo="Aún no tienes metas" texto="Leer 6 libros, ir al gym 100 veces, juntar para el viaje… Agrega la primera y ve cuánto llevas." />
                <button type="button" class="v-btn-principal w-full" @click="window.dispatchEvent(new CustomEvent('metas:editar'))">Agregar meta</button>
            </section>
        @endif

        <div class="flex flex-col gap-3">
            @foreach ($lista['enCurso'] as $m)
                @include('metas::partials.tarjeta', ['m' => $m])
            @endforeach
        </div>

        @if ($lista['enCurso'] || $lista['logradas'])
            <ul class="v-lista mt-3" id="nueva">
                <li>
                    <button type="button" class="v-fila text-azul" @click="window.dispatchEvent(new CustomEvent('metas:editar'))">
                        <span class="grid h-8 w-8 place-items-center"><x-lucide-plus class="h-5 w-5" /></span>
                        <span class="flex-1 text-left">Nueva meta</span>
                    </button>
                </li>
            </ul>
        @endif

        @if ($lista['logradas'])
            <div class="v-seccion"><h2>Logradas</h2></div>
            <ul class="v-lista v-lista-teja">
                @foreach ($lista['logradas'] as $m)
                    <li>
                        <a href="{{ $m['url'] }}" class="v-fila">
                            <span class="v-teja bg-gain/20 text-base">{{ $m['icono'] }}</span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate">{{ $m['nombre'] }}</span>
                                <span class="v-secundario block truncate">{{ $m['sub'] }}</span>
                            </span>
                            <x-lucide-check class="h-5 w-5 shrink-0 text-gain" stroke-width="2.4" />
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif

        @include('metas::partials.hoja-meta')
    </div>
</x-vitae-layout>
