@extends('notas::layouts.notas')

@section('title', 'Iniciar sesión · MTISS Notas')

@php
    // Vista previa decorativa (no son datos reales)
    $colores = config('notas.colores');
    $ejemplos = [
        ['color' => 'amarillo', 'giro' => '-3deg', 'titulo' => 'Pendientes del lunes', 'texto' => "Revisar inventario\nLlamar a proveedor\nJunta de calidad 10:00"],
        ['color' => 'verde', 'giro' => '2deg', 'titulo' => 'Ideas', 'texto' => 'Nueva ruta para Hermosillo norte'],
        ['color' => 'rosa', 'giro' => '1.5deg', 'titulo' => 'Recordatorio', 'texto' => 'Entregar reporte de mermas el viernes'],
        ['color' => 'azul', 'giro' => '-2deg', 'titulo' => 'Minuta', 'texto' => "Acuerdos con embarques\n· Horario de carga 6:00"],
    ];
@endphp

@section('content')
    <style>
        @keyframes login-caer { from { opacity: 0; transform: translateY(-16px) rotate(var(--giro)) } to { opacity: 1; transform: rotate(var(--giro)) } }
        .login-nota { opacity: 0; transform: rotate(var(--giro)); animation: login-caer .55s cubic-bezier(.2, .8, .2, 1) forwards; }
        @media (prefers-reduced-motion: reduce) { .login-nota { animation: none; opacity: 1; } }
    </style>

    <x-auth.shell title="Bienvenido a MTISS Notas" pwa="notas">
        {{-- Notas de ejemplo (escritorio); los textos de arriba salen de resources/brand/apps.json --}}
        <x-slot:vitrina>
            <div class="mt-9 grid grid-cols-2 gap-4">
                @foreach ($ejemplos as $i => $n)
                    <div class="login-nota rounded-xl p-4 text-gray-800 shadow-xl shadow-black/30"
                        style="--giro: {{ $n['giro'] }}; background: {{ $colores[$n['color']][0] }}; animation-delay: {{ 250 + $i * 180 }}ms">
                        <p class="text-sm font-semibold">{{ $n['titulo'] }}</p>
                        <p class="mt-1 whitespace-pre-line text-xs leading-relaxed text-gray-700">{{ $n['texto'] }}</p>
                    </div>
                @endforeach
            </div>
        </x-slot:vitrina>

        <form method="POST" action="{{ route('notas.login.store') }}" x-data="{ enviando: false }" @submit="enviando = true">
            @csrf

            <x-auth.input name="email" type="email" label="Correo electrónico" icon="mail" placeholder="correo@kowi.com.mx"
                required autocomplete="email" autofocus />

            <x-auth.input name="password" type="password" label="Contraseña" icon="lock" placeholder="Escribe tu contraseña"
                required autocomplete="current-password" />

            <label class="-mt-2 mb-6 flex cursor-pointer select-none items-center gap-2.5 text-sm text-gray-600">
                <input type="checkbox" name="remember" value="1" @checked(old('remember'))
                    class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-600/20">
                Mantener mi sesión iniciada
            </label>

            <x-auth.button x-bind:disabled="enviando" class="disabled:cursor-wait disabled:opacity-80">
                <span x-show="!enviando">Entrar a Notas</span>
                <span x-show="enviando" x-cloak class="flex items-center gap-2"><i class="bi bi-arrow-repeat animate-spin"></i>Entrando…</span>
            </x-auth.button>
        </form>

        <p class="mt-5 text-center text-xs leading-relaxed text-gray-500">
            Usa la misma cuenta de ERP MTISS. Si ya tienes sesión abierta allá, entras directo.
        </p>
    </x-auth.shell>
@endsection
