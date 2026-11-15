@extends('layouts.guest')

@section('title', 'Iniciar sesión')

@section('content')
    <x-auth.shell title="Bienvenido">
        <form method="POST" action="{{ route('login') }}">
            @csrf

            <x-auth.input name="email" type="email" label="Correo electrónico" icon="mail" placeholder="correo@kowi.com.mx"
                required autocomplete="email" autofocus />

            <x-auth.input name="password" type="password" label="Contraseña" icon="lock" placeholder="Escribe tu contraseña"
                required autocomplete="current-password">
                @if (Route::has('password.request'))
                    <x-slot:aside>
                        <a href="{{ route('password.request') }}"
                            class="text-xs font-medium text-indigo-600 no-underline transition hover:text-indigo-700">
                            ¿Olvidaste tu contraseña?
                        </a>
                    </x-slot:aside>
                @endif
            </x-auth.input>

            <div class="mt-6">
                <x-auth.button>Iniciar sesión</x-auth.button>
            </div>
        </form>
    </x-auth.shell>
@endsection
