{{-- Acción de la pantalla como botón circular (x-encabezado-movil). $b: name, icon, href, onclick, title --}}
<a href="{{ $b['href'] ?? '#' }}" class="v-redondo text-azul" @if (! empty($b['onclick'])) onclick="{{ $b['onclick'] }}" @endif>
    <i class="bi bi-{{ $b['icon'] ?? 'plus-lg' }} text-lg leading-none" aria-hidden="true"></i><span class="sr-only">{{ $b['name'] }}</span>
</a>
