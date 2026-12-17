{{--
    Barra de pestañas del celular (Diseño móvil): flotante y translúcida, hasta 4 secciones permitidas. El botón "+"
    (x-quick-add) va a su derecha; si el usuario no puede capturar nada, la barra ocupa todo el ancho.
--}}
@props(['seccion' => 'hoy'])

@php
    $pestanas = \App\Support\NavegacionVitae::pestanas(auth()->user());
    $conMas = auth()->user()?->canAny(['tareas', 'finanzas', 'diario']);
@endphp

<nav class="v-vidrio fixed left-4 z-30 rounded-[31px] p-1 lg:hidden {{ $conMas ? 'right-[90px]' : 'right-4' }}"
    style="bottom: calc(14px + env(safe-area-inset-bottom))" aria-label="Secciones">
    <ul class="m-0 grid list-none p-0" style="grid-template-columns: repeat({{ max(count($pestanas), 1) }}, minmax(0, 1fr))">
        @foreach ($pestanas as $p)
            @php $activa = in_array($seccion, $p['activa'], true); @endphp
            <li>
                <a href="{{ $p['url'] }}" @if ($activa) aria-current="page" @endif
                    class="flex h-[54px] flex-col items-center justify-center gap-0.5 rounded-[27px] text-[11px] font-medium leading-tight no-underline {{ $activa ? 'bg-[#E1E4EA] text-azul dark:bg-[#4A4A50]' : 'text-ink' }}">
                    <x-dynamic-component :component="'lucide-' . $p['icono']" class="h-[22px] w-[22px]" />
                    {{ $p['texto'] }}
                </a>
            </li>
        @endforeach
    </ul>
</nav>
