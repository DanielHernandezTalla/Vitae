@extends('layouts.guest')

@section('title', 'Recuperar contraseña')

@section('content')
    <x-auth.shell title="Recuperar contraseña"
        subtitle="Escribe el correo de tu cuenta y te enviaremos un enlace para restablecer tu contraseña.">
        <form method="POST" action="{{ route('password.email') }}">
            @csrf

            <x-auth.input name="email" type="email" label="Correo electrónico" icon="mail" placeholder="correo@kowi.com.mx"
                required autocomplete="email" autofocus />

            <div class="mt-6 space-y-3">
                <x-auth.button>Enviar enlace</x-auth.button>
                <x-auth.button variant="secondary" :href="route('login')">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    Volver al inicio de sesión
                </x-auth.button>
            </div>
        </form>
    </x-auth.shell>
@endsection
