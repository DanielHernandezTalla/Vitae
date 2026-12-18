{{--
    Login (Diseño móvil): saludo según la hora del celular (letra normal: la letra a mano solo en el logo), correo y contraseña en un solo bloque, "Recordarme" y
    "Entrar con huella". Si en este celular ya entró alguien, sale "Hola, <nombre>" con su inicial y solo pide la
    contraseña ("Usar otra cuenta" lo olvida). La huella aparece solo donde se activó en Ajustes.
    Lógica: resources/js/login.js (clases con-cuenta / con-huella en [data-login]).
--}}
@extends('layouts.guest')

@section('title', 'Iniciar sesión')

@push('scripts')
    @vite('resources/js/login.js')
@endpush

@section('content')
    <div data-login data-error="{{ $errors->any() ? 1 : 0 }}">
        <x-auth.shell title="Entra a tu día">
            <x-slot:encabezado>
                <p data-saludo class="m-0 text-[15px] font-medium text-muted">Hola</p>
                <h1 class="m-0 mt-1 text-[28px] font-semibold leading-tight tracking-[-0.02em] text-ink [.con-cuenta_&]:hidden">Entra a tu día</h1>
                <div class="mt-2 hidden items-center gap-3 [.con-cuenta_&]:flex">
                    <span data-inicial class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-[#1E2A44] text-[20px] font-semibold text-white dark:bg-white dark:text-[#111318]"></span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-[24px] font-semibold leading-tight tracking-[-0.02em] text-ink">Hola, <span data-nombre></span></span>
                        <button type="button" data-otra-cuenta class="p-0 text-[15px] text-azul">Usar otra cuenta</button>
                    </span>
                </div>
            </x-slot:encabezado>

            {{-- Entrar con huella (solo donde se activó) --}}
            <div class="hidden [.con-huella_&]:block">
                <x-auth.button type="button" variant="secondary" data-huella
                    data-opciones="{{ route('huella.opciones') }}" data-entrar="{{ route('huella.entrar') }}">
                    <x-lucide-fingerprint class="h-5 w-5" /> Entrar con huella
                </x-auth.button>
                <p data-huella-error role="alert" class="m-0 mt-2 text-center text-[13px] text-loss empty:hidden"></p>
                <p class="m-0 my-4 flex items-center gap-3 text-[13px] text-muted before:h-px before:flex-1 before:bg-linea after:h-px after:flex-1 after:bg-linea">o con tu contraseña</p>
            </div>

            <form method="POST" action="{{ route('login') }}" novalidate>
                @csrf

                <div class="overflow-hidden rounded-[16px] border border-soft bg-surface dark:border-transparent">
                    <label class="flex min-h-[52px] items-center gap-3 px-4 [.con-cuenta_&]:hidden">
                        <span class="w-[92px] shrink-0 text-[16px] text-ink">Correo</span>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="username"
                            autocapitalize="none" placeholder="tu@correo.com"
                            class="min-w-0 flex-1 border-0 bg-transparent p-0 text-[16px] text-ink placeholder:text-muted/70 focus:outline-none focus:ring-0"
                            @error('email') aria-invalid="true" aria-describedby="login-error" @enderror>
                    </label>
                    <div class="ml-4 h-px bg-linea [.con-cuenta_&]:hidden"></div>
                    <label class="flex min-h-[52px] items-center gap-3 pl-4 pr-1.5">
                        <span class="w-[92px] shrink-0 text-[16px] text-ink">Contraseña</span>
                        <input id="password" name="password" type="password" required autocomplete="current-password" placeholder="Requerida"
                            class="min-w-0 flex-1 border-0 bg-transparent p-0 text-[16px] text-ink placeholder:text-muted/70 focus:outline-none focus:ring-0"
                            @error('password') aria-invalid="true" aria-describedby="login-error" @enderror>
                        <button type="button" data-toggle-password="password" aria-label="Mostrar contraseña"
                            class="grid h-10 w-10 shrink-0 place-items-center rounded-full text-muted hover:text-ink">
                            <x-lucide-eye data-eye class="h-5 w-5" />
                            <x-lucide-eye-off data-eye-off class="hidden h-5 w-5" />
                        </button>
                    </label>
                </div>

                @if ($errors->any())
                    <p id="login-error" role="alert" class="m-0 mt-2 px-1 text-[13px] text-loss">{{ $errors->first('email') ?: $errors->first() }}</p>
                @endif

                <div class="mt-3 flex min-h-[44px] items-center justify-between gap-3 px-1">
                    {{-- Recordarme: en el celular no pide la contraseña cada vez --}}
                    <label class="flex cursor-pointer items-center gap-2.5 text-[15px] text-ink">
                        <input type="checkbox" name="remember" value="1" @checked(old('remember', true))
                            class="h-5 w-5 rounded-[6px] border-borde text-[#1E2A44] focus:ring-azul/30 dark:bg-transparent dark:text-[#2F6BDB]">
                        Recordarme
                    </label>
                    @if (Route::has('password.request'))
                        <a href="{{ route('password.request') }}" class="text-[15px] text-azul no-underline">¿Olvidaste tu contraseña?</a>
                    @endif
                </div>

                <div class="mt-4">
                    <x-auth.button>Iniciar sesión</x-auth.button>
                </div>
            </form>
        </x-auth.shell>
    </div>
@endsection
