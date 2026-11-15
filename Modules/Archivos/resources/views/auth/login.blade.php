@extends('archivos::layouts.archivos')

@section('title', 'Iniciar sesión · MTISS Archivos')

@php
    // Vista previa decorativa (no son datos reales)
    $filas = [
        ['icono' => 'bi-file-earmark-pdf-fill', 'color' => 'text-red-300', 'nombre' => 'Contrato de servicio 2026.pdf', 'detalle' => 'Legal · hace 2 h'],
        ['icono' => 'bi-file-earmark-excel-fill', 'color' => 'text-emerald-300', 'nombre' => 'Inventario noviembre.xlsx', 'detalle' => 'Compartido contigo · ayer'],
        ['icono' => 'bi-folder-fill', 'color' => 'text-amber-200', 'nombre' => 'Responsivas firmadas', 'detalle' => 'Inventario TI · 48 archivos'],
        ['icono' => 'bi-file-earmark-image-fill', 'color' => 'text-sky-300', 'nombre' => 'Evidencia embarque 1520.jpg', 'detalle' => 'Chat · Embarques'],
    ];
@endphp

@section('content')
    <style>
        .login-vidrio { background: rgb(255 255 255 / .08); backdrop-filter: blur(14px); -webkit-backdrop-filter: blur(14px); border: 1px solid rgb(255 255 255 / .14); }
        @keyframes login-subir { from { opacity: 0; transform: translateY(14px) } to { opacity: 1; transform: none } }
        .login-fila { opacity: 0; animation: login-subir .55s cubic-bezier(.2, .8, .2, 1) forwards; }
        @media (prefers-reduced-motion: reduce) { .login-fila { animation: none; opacity: 1; } }
    </style>

    <x-auth.shell title="Bienvenido a MTISS Archivos" pwa="archivos">
        {{-- Explorador de ejemplo (escritorio); los textos de arriba salen de resources/brand/apps.json --}}
        <x-slot:vitrina>
            <div class="login-vidrio mt-9 rounded-3xl p-4 shadow-2xl shadow-black/30">
                <div class="mb-2 flex items-center gap-2 border-b border-white/10 pb-3 text-sm">
                    <i class="bi bi-hdd-stack text-white/70"></i>
                    <span class="font-semibold">Mis archivos</span>
                    <i class="bi bi-chevron-right text-[10px] text-white/40"></i>
                    <span class="text-white/70">Documentos</span>
                    <span class="ml-auto text-[11px] text-white/50"><i class="bi bi-lock-fill mr-1"></i>Interno</span>
                </div>
                <ul class="space-y-1">
                    @foreach ($filas as $i => $f)
                        <li class="login-fila flex items-center gap-3 rounded-xl px-2 py-2 hover:bg-white/5" style="animation-delay: {{ 250 + $i * 200 }}ms">
                            <i class="bi {{ $f['icono'] }} {{ $f['color'] }} text-xl"></i>
                            <div class="min-w-0 flex-1 leading-tight">
                                <p class="truncate text-sm font-medium">{{ $f['nombre'] }}</p>
                                <p class="text-[11px] text-white/55">{{ $f['detalle'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </x-slot:vitrina>

        <form method="POST" action="{{ route('archivos.login.store') }}" x-data="{ enviando: false }" @submit="enviando = true">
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
                <span x-show="!enviando">Entrar a Archivos</span>
                <span x-show="enviando" x-cloak class="flex items-center gap-2"><i class="bi bi-arrow-repeat animate-spin"></i>Entrando…</span>
            </x-auth.button>
        </form>

        <p class="mt-5 text-center text-xs leading-relaxed text-gray-500">
            Usa la misma cuenta de ERP MTISS. Si ya tienes sesión abierta allá, entras directo.
        </p>
    </x-auth.shell>
@endsection
