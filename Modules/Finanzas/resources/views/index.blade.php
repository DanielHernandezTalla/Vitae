{{--
    Patrimonio: una sola vista para celular y computadora en partials/inicio-bloques (neto con su evolución, cuentas,
    todo tu dinero por grupo, pendientes, el mes, presupuesto, vencimientos y últimos movimientos).
--}}
@php
    use Carbon\CarbonImmutable;

    $colores = ['available' => '#2FA37C', 'passive' => '#2E9BD6', 'stocks' => '#8B6FD6', 'debts' => '#C2483F'];
    $fecha = fn ($f, $formato = 'D MMM') => CarbonImmutable::parse($f)->locale('es_MX')->isoFormat($formato);
    $cuando = fn (int $dias) => $dias === 0 ? 'hoy' : ($dias === 1 ? 'mañana' : 'en ' . $dias . ' días');
@endphp

<x-vitae-layout titulo="Patrimonio" seccion="finanzas" subtitulo="Cuánto vale todo lo que tienes"
    :botones="[['name' => 'Anotar gasto', 'icon' => 'plus-lg', 'href' => route('finanzas.movimientos'), 'onclick' => 'event.preventDefault(); window.dispatchEvent(new CustomEvent(\'finanzas:capturar\', { detail: { tipo: \'expense\' } }))']]">

    @if (! $hayCuentas)
        <x-estado-vacio ilustracion titulo="Empieza con tus cuentas"
            texto="Agrega tu efectivo, tu banco y tus tarjetas con su saldo de hoy. Desde ahí, cada gasto cambia el saldo exacto."
            boton="Agregar cuenta" :href="route('finanzas.cuentas', ['nueva' => 1])" />
    @else
        @include('finanzas::partials.inicio-bloques')
    @endif
</x-vitae-layout>
