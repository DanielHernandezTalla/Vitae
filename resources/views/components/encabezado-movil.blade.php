{{--
    Encabezado del celular (Diseño móvil). En computadora no se ve.
    - Pantalla principal: título grande y, a la derecha, las acciones de la pantalla, el buscador y la cuenta.
    - Detalle (con :regresar): botón Regresar, título al centro y las acciones a la derecha.
    :botones = los mismos de x-encabezado-escritorio (name, icon bi-*, href, onclick, title).
--}}
@props(['titulo', 'antetitulo' => null, 'subtitulo' => null, 'botones' => [], 'regresar' => null])

<header class="pt-seguro lg:hidden">
    @if ($regresar)
        <div class="flex min-h-[44px] items-center gap-2 px-4 pt-3">
            <a href="{{ $regresar }}" class="v-redondo"><x-lucide-chevron-left class="h-[21px] w-[21px]" /><span class="sr-only">Regresar</span></a>
            <h1 class="m-0 min-w-0 flex-1 truncate text-center text-[17px] font-semibold tracking-[-0.02em] text-ink">{{ $titulo }}</h1>
            @forelse ($botones as $b)
                @include('components.partials.encabezado-boton', ['b' => $b])
            @empty
                {{-- Mismo ancho que Regresar: el título queda centrado --}}
                <span class="w-11 shrink-0"></span>
            @endforelse
        </div>
        @if ($subtitulo)
            <p class="m-0 px-6 pt-1.5 text-center text-sm text-muted">{{ $subtitulo }}</p>
        @endif
    @else
        <div class="flex items-end gap-2 px-4 pl-5 pt-4">
            <div class="min-w-0 flex-1">
                @if ($antetitulo)
                    <p class="m-0 text-[15px] leading-snug text-muted">{{ $antetitulo }}</p>
                @endif
                <h1 class="m-0 truncate text-[34px] font-semibold leading-[1.2] tracking-[-0.02em] text-ink">{{ $titulo }}</h1>
            </div>
            @foreach ($botones as $b)
                @include('components.partials.encabezado-boton', ['b' => $b])
            @endforeach
            <button type="button" x-data @click="$dispatch('buscador:abrir')" class="v-redondo">
                <x-lucide-search class="h-[21px] w-[21px]" /><span class="sr-only">Buscar pantalla</span>
            </button>
            <a href="{{ Route::has('ajustes.index') ? route('ajustes.index') : route('perfil.index') }}" class="v-redondo text-[17px] font-medium">
                <span aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()?->name ?? '?', 0, 1)) }}</span>
                <span class="sr-only">Mi cuenta y ajustes</span>
            </a>
        </div>
        @if ($subtitulo)
            <p class="m-0 px-5 text-[15px] text-muted">{{ $subtitulo }}</p>
        @endif
    @endif
</header>
