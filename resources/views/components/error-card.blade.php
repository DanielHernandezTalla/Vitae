{{--
    Tarjeta para páginas de error (403, 404, ...). Mismo lenguaje visual que el login
    (foto de Kowi con capa gris/índigo y tarjeta blanca) y que el inicio (íconos enmarcados, acentos kowi).
--}}
@props([
    'code',
    'title',
    'message' => null,
])

<div class="relative flex min-h-screen flex-col overflow-hidden">
    {{-- Fondo --}}
    <img src="{{ asset('images/kowi.jpg') }}" alt="" aria-hidden="true" fetchpriority="high"
        class="pointer-events-none absolute inset-0 h-full w-full object-cover object-[60%_40%]">
    <div class="pointer-events-none absolute inset-0 bg-gradient-to-br from-gray-900/85 via-gray-900/70 to-indigo-950/80"></div>

    <div class="relative flex flex-1 items-center justify-center px-4 py-10 sm:px-6">
        <div class="w-full max-w-[480px]">
            <div class="relative overflow-hidden rounded-2xl bg-white shadow-[0_25px_60px_-15px_rgba(0,0,0,0.5)]">
                <span class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-indigo-600 via-indigo-500 to-kowi-500"></span>

                <div class="px-7 pb-8 pt-9 sm:px-9 sm:pt-10">
                    {{-- Código + ícono --}}
                    <div class="flex items-center justify-between gap-4">
                        <div class="min-w-0">
                            <p class="m-0 flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.12em] text-kowi-600">
                                <span class="h-px w-6 bg-kowi-400"></span>Error {{ $code }}
                            </p>
                            <h1 class="m-0 mt-2 text-2xl font-semibold tracking-tight text-gray-900">{{ $title }}</h1>
                        </div>
                        <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl border border-kowi-200 bg-gradient-to-br from-kowi-50 to-white text-kowi-600 shadow-sm ring-4 ring-kowi-50/60">
                            {{ $icon }}
                        </span>
                    </div>

                    @if ($message)
                        <p class="m-0 mt-4 text-sm leading-relaxed text-gray-600">{{ $message }}</p>
                    @endif

                    {{-- Dirección solicitada (para reportarla al administrador) --}}
                    <div class="mt-5 flex items-center gap-2.5 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5">
                        <svg class="h-4 w-4 shrink-0 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" /></svg>
                        <span class="min-w-0 flex-1 truncate font-mono text-xs text-gray-600" title="{{ request()->fullUrl() }}">{{ '/' . ltrim(request()->path(), '/') }}</span>
                    </div>

                    <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row">
                        <x-auth.button type="button" variant="secondary"
                            onclick="history.length > 1 ? history.back() : (window.location.href = '{{ url('/') }}')">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" /></svg>
                            Regresar
                        </x-auth.button>

                        @guest
                            <x-auth.button :href="route('login')">Iniciar sesión</x-auth.button>
                        @else
                            <x-auth.button :href="url('/')">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" /></svg>
                                Ir al inicio
                            </x-auth.button>
                        @endguest
                    </div>

                    {{-- <div class="mt-6 flex items-start gap-2.5 rounded-xl border border-kowi-200 bg-kowi-50 px-4 py-3 text-xs leading-relaxed text-kowi-900">
                        <svg class="mt-0.5 h-4 w-4 shrink-0 text-kowi-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        <p class="m-0">Si crees que se trata de un error, comunícate con el administrador del sistema e indica la dirección de arriba.</p>
                    </div> --}}
                </div>

                {{-- Pie: marca + sesión --}}
                <div class="flex items-center justify-between gap-3 border-t border-gray-100 bg-gray-50/70 px-7 py-3.5 sm:px-9">
                    <img src="{{ asset('images/brand/logo-kowi-96.png') }}" alt="Kowi" width="58" height="32" class="h-7 w-auto">
                    <span class="truncate text-xs text-gray-400">
                        @auth
                            {{ Auth::user()->name }}
                        @else
                            &copy; {{ date('Y') }} Grupo Kowi
                        @endauth
                    </span>
                </div>
            </div>
        </div>
    </div>
</div>
