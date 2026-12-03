@extends('layouts.guest')

@section('title', 'Página no encontrada')

@section('content')
    <x-error-card code="404" title="Esta página se perdió en la noche"
        message="La dirección no existe o cambió. Regresa a tu día y sigue desde ahí.">
        <x-slot:icon>
            <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                    d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
            </svg>
        </x-slot:icon>
    </x-error-card>
@endsection
