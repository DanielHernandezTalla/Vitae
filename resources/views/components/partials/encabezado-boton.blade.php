{{-- Acción de la pantalla como botón circular (x-encabezado-movil). $b: name, icon, href, onclick, title, modal (id que abre) y badge (número opcional) --}}
<a href="{{ $b['href'] ?? '#' }}" class="v-redondo relative text-azul" @if (! empty($b['onclick'])) onclick="{{ $b['onclick'] }}" @endif
    @if (! empty($b['modal'])) data-modal-toggle="{{ $b['modal'] }}" @endif>
    <i class="bi bi-{{ $b['icon'] ?? 'plus-lg' }} text-lg leading-none" aria-hidden="true"></i><span class="sr-only">{{ $b['name'] }}</span>
    @if (! empty($b['badge']))
        <span class="cifra absolute -right-0.5 -top-0.5 grid h-5 min-w-5 place-items-center rounded-full bg-loss px-1 text-[11px] font-semibold text-white" aria-hidden="true">{{ $b['badge'] }}</span>
    @endif
</a>
