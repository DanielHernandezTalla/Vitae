{{--
    Una cifra de dinero con números tabulares. <x-money :cents="$saldo" />
    - signo: los positivos llevan "+" (movimientos).
    - color: verde si entra o gana, rojo si sale o se debe (solo donde el signo significa algo).
--}}
@props(['cents' => 0, 'signo' => false, 'color' => false])

@php
    $cents = (int) $cents;
    $clase = $color ? ($cents > 0 ? 'text-gain' : ($cents < 0 ? 'text-loss' : '')) : '';
@endphp

<span {{ $attributes->merge(['class' => trim('cifra whitespace-nowrap ' . $clase)]) }}>{{ \App\Support\Dinero::formato($cents, $signo) }}</span>
