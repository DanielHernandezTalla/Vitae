@extends('layouts.guest')

@section('title', 'Iniciar sesión')

@section('content')
    <x-auth.shell title="Bienvenido">
        <form method="POST" action="{{ route('login') }}">
            @csrf

            <x-auth.input name="email" type="email" label="Correo electrónico" icon="mail" placeholder="tu@correo.com"
                required autocomplete="email" autofocus />

            <x-auth.input name="password" type="password" label="Contraseña" icon="lock" placeholder="Escribe tu contraseña"
                required autocomplete="current-password">
                @if (Route::has('password.request'))
                    <x-slot:aside>
                        <a href="{{ route('password.request') }}"
                            class="text-xs font-semibold text-muted no-underline transition hover:text-ink">
                            ¿Olvidaste tu contraseña?
                        </a>
                    </x-slot:aside>
                @endif
            </x-auth.input>

            {{-- Recordarme: en el celular no pide la contraseña cada vez --}}
            <label class="-mt-2 flex min-h-[44px] cursor-pointer items-center gap-3 text-[15px] text-ink">
                <input type="checkbox" name="remember" value="1" @checked(old('remember', true))
                    class="h-5 w-5 rounded border-soft text-[#1E2A44] focus:ring-gold">
                Recordarme en este equipo
            </label>

            <div class="mt-4">
                <x-auth.button>Iniciar sesión</x-auth.button>
            </div>
        </form>
    </x-auth.shell>
@endsection
