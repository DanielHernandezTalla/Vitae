@extends('layouts.guest')

@section('title', 'Acceso denegado')

@php
    // Prioridad: mensaje en sesión > mensaje de abort(403, '...') > texto genérico
    $mensaje = session('error_message')
        ?: (isset($exception) && $exception->getMessage() && $exception->getMessage() !== 'This action is unauthorized.'
            ? $exception->getMessage()
            : 'No tienes permiso para acceder a esta sección con tu usuario actual.');
@endphp

@section('content')
    <x-error-card code="403" title="Acceso denegado" :message="$mensaje">
        <x-slot:icon>
            <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                    d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
            </svg>
        </x-slot:icon>
    </x-error-card>
@endsection
