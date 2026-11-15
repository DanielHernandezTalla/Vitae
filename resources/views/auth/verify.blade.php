@extends('layouts.guest')

@section('title', 'Verificar correo')

@section('content')
    <x-auth.shell title="Verifica tu correo"
        subtitle="Antes de continuar, revisa tu bandeja de entrada y abre el enlace de verificación que te enviamos.">
        @if (session('resent'))
            <x-auth.alert type="success">Te enviamos un nuevo enlace de verificación a tu correo.</x-auth.alert>
        @endif

        <form method="POST" action="{{ route('verification.resend') }}">
            @csrf
            <x-auth.button>Reenviar enlace de verificación</x-auth.button>
        </form>

        <form method="POST" action="{{ route('logout') }}" class="mt-3">
            @csrf
            <x-auth.button variant="secondary">Cerrar sesión</x-auth.button>
        </form>
    </x-auth.shell>
@endsection
