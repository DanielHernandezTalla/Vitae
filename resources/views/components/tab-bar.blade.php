{{-- Barra de pestañas del celular (< lg): hasta 5 secciones permitidas. Activa: ícono dentro de una píldora dorada al 20 %. --}}
@props(['seccion' => 'hoy'])

@php
    $pestanas = \App\Support\NavegacionVitae::pestanas(auth()->user());
@endphp

<nav class="fixed inset-x-0 bottom-0 z-30 border-t border-soft bg-surface pb-seguro lg:hidden" aria-label="Secciones">
    <ul class="grid" style="grid-template-columns: repeat({{ max(count($pestanas), 1) }}, minmax(0, 1fr))">
        @foreach ($pestanas as $clave => $p)
            @php $activa = in_array($seccion, $p['activa'], true); @endphp
            <li>
                <a href="{{ $p['url'] }}" @if ($activa) aria-current="page" @endif
                    class="flex min-h-[60px] flex-col items-center justify-center gap-0.5 pt-1.5 text-[11px] font-semibold {{ $activa ? 'text-ink' : 'text-muted' }}">
                    <span class="flex h-8 w-14 items-center justify-center rounded-full transition-colors {{ $activa ? 'bg-gold/20' : '' }}">
                        <x-dynamic-component :component="'lucide-' . $p['icono']" class="h-[22px] w-[22px]" />
                    </span>
                    {{ $p['texto'] }}
                </a>
            </li>
        @endforeach
    </ul>
</nav>
