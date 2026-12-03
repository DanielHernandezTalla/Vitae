{{-- Título de un bloque de Hoy: etiqueta con ícono y enlace a la pantalla completa. $etiqueta, $icono, $url, $enlace --}}
<div class="flex items-center justify-between gap-3">
    <h2 class="v-etiqueta">
        <x-dynamic-component :component="'lucide-' . $icono" class="h-4 w-4" />
        {{ $etiqueta }}
    </h2>
    @if ($url)
        <a href="{{ $url }}" class="flex h-11 items-center gap-1 text-sm font-semibold text-muted hover:text-ink">
            {{ $enlace }} <x-lucide-chevron-right class="h-4 w-4" />
        </a>
    @endif
</div>
