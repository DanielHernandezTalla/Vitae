@props(['modulo', 'modulos'])

<div class="flex items-center justify-between border-b border-gray-200 bg-white px-6 py-3">
    <div
        class="flex items-center gap-3"
        x-data="{ open: false }"
    >
        <!-- Dropdown de módulos -->
        <button
            @click="open = !open"
            class="flex items-center gap-2 rounded-lg px-3 py-2 text-gray-700 transition-colors hover:bg-gray-50"
        >
            <i class="bi {{ $modulo->icono }}"></i>
            <span class="font-semibold">{{ $modulo->name }}</span>
            <i class="bi bi-chevron-down text-xs text-gray-400"></i>
        </button>

        <!-- Menú desplegable -->
        <div
            x-show="open"
            @click.away="open = false"
            class="absolute left-0 top-14 z-50 w-64 rounded-xl border border-gray-200 bg-white py-2 shadow-lg"
        >
            @foreach ($modulos as $m)
                <a
                    href="{{ route('modulo.seleccionar', $m->id) }}"
                    class="{{ $m->id === $modulo->id ? 'bg-indigo-50' : '' }} flex items-center gap-3 px-4 py-2.5 transition-colors hover:bg-gray-50"
                >
                    <i class="bi {{ $m->icono }} text-gray-500"></i>
                    <span class="text-sm text-gray-700">{{ $m->name }}</span>
                </a>
            @endforeach
        </div>
    </div>

    <div class="flex items-center gap-3">
        <img
            src="{{ asset('images/cochito.gif') }}"
            alt="Usuario"
            class="h-8 w-8 rounded-lg border border-gray-200"
        >
        <span class="text-sm font-medium text-gray-700">{{ Auth::user()->name }}</span>
    </div>
</div>
