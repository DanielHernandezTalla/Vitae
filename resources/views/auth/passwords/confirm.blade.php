@extends('layouts.guest')

@section('title', 'Confirmar contraseña')

@section('content')
    <x-auth.shell title="Confirma tu contraseña"
        subtitle="Por seguridad, confirma tu contraseña antes de continuar.">
        <form method="POST" action="{{ route('password.confirm') }}">
            @csrf

            <x-auth.input name="password" type="password" label="Contraseña" icon="lock" placeholder="Escribe tu contraseña"
                required autocomplete="current-password" autofocus>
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
                <x-auth.button>Confirmar</x-auth.button>
            </div>
        </form>
    </x-auth.shell>
@endsection
