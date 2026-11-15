@extends('layouts.guest')

@section('title', 'Restablecer contraseña')

@section('content')
    <x-auth.shell title="Nueva contraseña">
        <form method="POST" action="{{ route('password.update') }}">
            @csrf

            <input type="hidden" name="token" value="{{ $token }}">
            <input type="hidden" name="email" value="{{ $email ?? old('email') }}">

            <x-auth.input name="email" id="email-display" type="email" label="Correo electrónico" icon="mail"
                :value="$email ?? old('email')" disabled />

            <x-auth.input name="password" type="password" label="Nueva contraseña" icon="lock" placeholder="Mínimo 8 caracteres"
                required autocomplete="new-password" autofocus />

            <x-auth.input name="password_confirmation" id="password-confirm" type="password"
                label="Confirmar contraseña" icon="lock" placeholder="Repite la contraseña" required autocomplete="new-password" />

            <div class="mt-6">
                <x-auth.button>Restablecer contraseña</x-auth.button>
            </div>
        </form>
    </x-auth.shell>
@endsection
