@if ($fecha)
    {{ ucfirst(\Carbon\Carbon::parse($fecha)->locale('es')->isoFormat('dddd D \d\e MMMM \d\e\l Y')) }}
    {{-- @else --}}
    {{-- {{ 'No disponible' }} --}}
@endif
