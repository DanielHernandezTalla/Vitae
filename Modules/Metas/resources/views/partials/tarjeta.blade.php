{{-- Tarjeta de una meta (como en el prototipo). $m = Metas::json. --}}
<a href="{{ $m['url'] }}" class="v-tarjeta block no-underline">
    <span class="flex items-center gap-3">
        <span class="v-teja bg-azul/15 text-base">{{ $m['icono'] }}</span>
        <span class="min-w-0 flex-1">
            <span class="block truncate text-ink">{{ $m['nombre'] }}</span>
            <span class="v-secundario block {{ $m['atrasada'] ? '!text-loss' : '' }}">{{ $m['fecha'] ?? 'Sin fecha' }}</span>
        </span>
        <span class="cifra text-[22px] font-semibold text-ink">{{ $m['pct'] }}%</span>
    </span>
    <span class="v-avance mb-2 mt-3.5 block"><span class="{{ $m['logrado'] ? '!bg-gain' : '!bg-azul' }}" style="width: {{ $m['pct'] }}%"></span></span>
    <span class="v-secundario block">{{ $m['sub'] }}</span>
</a>
