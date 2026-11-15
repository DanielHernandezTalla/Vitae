<style>
    /* Deshabilitar scroll en el body */
    body {
        overflow: hidden;
    }
</style>

@extends('layouts.guest')

@section('content')
<div class="min-h-screen flex items-start justify-center pt-8 md:pt-12 px-4 sm:px-6 lg:px-8 w-full">
    <!-- Fondo con formas geométricas en blanco y gris oscuro -->
<div class="fixed inset-0 -z-10 bg-white">
    <!-- Iconos de gestión de servicios -->
    <div class="absolute inset-0 overflow-hidden pointer-events-none">
        <!-- Fila superior -->
        <div class="absolute top-4 left-4 w-24 h-24 text-blue-400/50 transform -rotate-6">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z" />
            </svg>
        </div>
        <div class="absolute top-8 right-24 w-26 h-26 text-indigo-400/50 transform rotate-12">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
            </svg>
        </div>
        <div class="absolute top-6 right-1/4 w-22 h-22 text-pink-400/50 transform rotate-3">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
            </svg>
        </div>
        <div class="absolute top-10 left-1/4 w-24 h-24 text-purple-400/50 transform -rotate-8">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
        </div>

        <!-- Centro izquierda -->
        <div class="absolute top-1/4 -left-2 w-32 h-32 text-emerald-400/50 transform -rotate-3">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
            </svg>
        </div>
        <div class="absolute top-1/3 left-1/4 w-26 h-26 text-amber-400/50 transform rotate-8">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
        </div>
        <div class="absolute top-1/2 left-8 w-28 h-28 text-cyan-400/50 transform -rotate-12">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
        </div>

        <!-- Centro derecha -->
        <div class="absolute top-1/3 -right-6 w-28 h-28 text-amber-400/50 transform rotate-6">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
            </svg>
        </div>
        <div class="absolute top-1/4 right-1/4 w-24 h-24 text-purple-400/50 transform -rotate-12">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z" />
            </svg>
        </div>
        <div class="absolute top-1/2 right-1/4 w-28 h-28 text-red-400/50 transform rotate-12">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
            </svg>
        </div>

        <!-- Inferior izquierda -->
        <div class="absolute bottom-20 left-6 w-28 h-28 text-rose-400/50 transform -rotate-12">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
            </svg>
        </div>
        <div class="absolute bottom-28 left-1/3 w-24 h-24 text-teal-400/50 transform rotate-6">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
            </svg>
        </div>
        <div class="absolute bottom-12 left-1/4 w-26 h-26 text-lime-400/50 transform -rotate-6">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
        </div>

        <!-- Inferior derecha -->
        <div class="absolute bottom-16 -right-4 w-32 h-32 text-violet-400/50 transform rotate-9">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
            </svg>
        </div>
        <div class="absolute bottom-28 right-1/4 w-26 h-26 text-yellow-400/50 transform -rotate-8">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
            </svg>
        </div>
        <div class="absolute bottom-10 right-1/3 w-24 h-24 text-orange-400/50 transform rotate-4">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4" />
            </svg>
        </div>

        <!-- Centro -->
        <div class="absolute top-1/3 left-1/2 w-30 h-30 text-pink-400/50 transform -rotate-3">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z" />
            </svg>
        </div>
        <div class="absolute top-2/3 left-1/3 w-28 h-28 text-cyan-400/50 transform rotate-6">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
            </svg>
        </div>
    </div>
</div>

<!-- Efectos sutiles -->
<style>
    @keyframes subtleFloat {
        0%, 100% { 
            transform: translateY(0) rotate(var(--rotate, 0deg)) scale(var(--scale, 1));
        }
        50% { 
            transform: translateY(-15px) rotate(calc(var(--rotate, 0deg) + 2deg)) scale(calc(var(--scale, 1) * 1.05));
        }
    }
    
    .floating-icon {
        animation: subtleFloat 20s ease-in-out infinite;
        will-change: transform;
        filter: drop-shadow(0 6px 10px rgba(0, 0, 0, 0.08));
        opacity: 0.75;
        transition: all 0.4s ease;
    }

    .floating-icon:hover {
        opacity: 0.9;
        transform: scale(1.15) !important;
    }
    
    .pointer-events-none {
        pointer-events: none;
    }

    .min-h-screen {
        position: relative;
        z-index: 10;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const icons = document.querySelectorAll('svg');
        const delays = [0, 2, 4, 1, 3, 5, 2, 6, 1, 4, 3, 5, 2, 6, 3];
        const durations = [18, 22, 20, 24, 22, 19, 21, 23, 20, 22, 21, 23, 19, 22, 20];
        const scales = [0.9, 1, 1.1, 0.95, 1.05, 0.98, 1.02, 1.08, 0.92, 1.03, 0.97, 1.04, 0.96, 1.02, 1.06];
        
        icons.forEach((icon, index) => {
            const parent = icon.parentElement;
            const rotate = parent.style.transform?.match(/rotate\(([^)]+)deg\)/)?.[1] || '0';
            parent.style.setProperty('--rotate', rotate + 'deg');
            parent.style.setProperty('--scale', scales[index % scales.length]);
            
            icon.classList.add('floating-icon');
            icon.style.animationDelay = `${delays[index % delays.length]}s`;
            icon.style.animationDuration = `${durations[index % durations.length]}s`;
        });
    });
</script>
    
    <!-- Efecto de brillo sutil al cargar -->
    <style>
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        .min-h-screen {
            animation: fadeIn 0.8s ease-out;
        }
        @media (max-width: 640px) {
            .max-w-sm { max-width: 100% !important; }
            .min-h-screen.flex.items-start { padding-left: 0 !important; padding-right: 0 !important; }
            .max-w-sm .mb-4 { margin-bottom: 0.75rem !important; }
            .max-w-sm .mb-5 { margin-bottom: 1.5rem !important; }
        }
    </style>
    
    <div class="w-full max-w-sm mx-auto">
        <!-- Tarjeta de inicio de sesión -->
        <div class="bg-white rounded-2xl shadow-[0_8px_40px_-12px_rgba(0,0,0,0.15)] overflow-hidden border border-gray-100 w-full">
            <!-- Encabezado -->
            <div class="relative px-6 pt-8 pb-6 text-center overflow-hidden">
                <div class="absolute inset-0 bg-gradient-to-br from-gray-900 via-gray-800 to-indigo-900"></div>
                <div class="absolute top-0 right-0 w-40 h-40 bg-indigo-500/10 rounded-full -translate-y-1/2 translate-x-1/2"></div>
                <div class="absolute bottom-0 left-0 w-32 h-32 bg-indigo-400/5 rounded-full translate-y-1/2 -translate-x-1/2"></div>
                <div class="relative z-10">
                    <div class="inline-flex bg-white/15 p-2.5 rounded-xl backdrop-blur-sm mb-4 ring-1 ring-white/10">
                        <img src="/images/logo-granja.png" alt="Logo" class="h-12 w-auto brightness-0 invert">
                    </div>
                    <h1 class="text-xl font-semibold text-white tracking-tight">Bienvenido</h1>
                    <p class="text-sm text-indigo-200/80 mt-1 font-light">Accede a tu cuenta</p>
                </div>
            </div>

            <!-- Formulario -->
            <form method="POST" action="{{ route('login') }}" class="px-6 pt-6 pb-5">
                @csrf

                <!-- Email -->
                <div class="mb-4">
                    <label for="email" class="block text-xs font-medium text-gray-600 uppercase tracking-wider mb-1.5">Correo Electrónico</label>
                    <div>
                        <input id="email" type="email" name="email" value="{{ old('email') }}"
                             class="w-full pl-10 pr-3 py-2.5 text-sm bg-gray-50 text-gray-900 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 focus:bg-white placeholder:text-gray-400 transition-all duration-200"
                            style="background-image: url('data:image/svg+xml,%3Csvg%20xmlns%3D%22http%3A//www.w3.org/2000/svg%22%20fill%3D%22none%22%20stroke%3D%22%239ca3af%22%20viewBox%3D%220%200%2024%2024%22%3E%3Cpath%20stroke-linecap%3D%22round%22%20stroke-linejoin%3D%22round%22%20stroke-width%3D%222%22%20d%3D%22M3%208l7.89%205.26a2%202%200%20002.22%200L21%208M5%2019h14a2%202%200%20002-2V7a2%202%200%2000-2-2H5a2%202%200%2000-2%202v10a2%202%200%20002%202z%22/%3E%3C/svg%3E'); background-repeat: no-repeat; background-position: 12px center; background-size: 18px 18px;"
                            placeholder="correo@ejemplo.com" required autocomplete="email" autofocus>
                    </div>
                    @error('email')
                        <p class="mt-1.5 text-xs text-red-500 flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                <!-- Contraseña -->
                <div class="mb-4">
                    <div class="flex justify-between items-center mb-1.5">
                        <label for="password" class="block text-xs font-medium text-gray-600 uppercase tracking-wider">Contraseña</label>
                        @if (Route::has('password.request'))
                            <a href="{{ route('password.request') }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-700 transition-colors">
                                ¿Olvidaste tu contraseña?
                            </a>
                        @endif
                    </div>
                    <div>
                        <input id="password" type="password" name="password"
                             class="w-full pl-10 pr-3 py-2.5 text-sm bg-gray-50 text-gray-900 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 focus:bg-white placeholder:text-gray-400 transition-all duration-200"
                            style="background-image: url('data:image/svg+xml,%3Csvg%20xmlns%3D%22http%3A//www.w3.org/2000/svg%22%20fill%3D%22none%22%20stroke%3D%22%239ca3af%22%20viewBox%3D%220%200%2024%2024%22%3E%3Cpath%20stroke-linecap%3D%22round%22%20stroke-linejoin%3D%22round%22%20stroke-width%3D%222%22%20d%3D%22M12%2015v2m-6%204h12a2%202%200%20002-2v-6a2%202%200%2000-2-2H6a2%202%200%2000-2%202v6a2%202%200%20002%202zm10-10V7a4%204%200%2000-8%200v4h8z%22/%3E%3C/svg%3E'); background-repeat: no-repeat; background-position: 12px center; background-size: 18px 18px;"
                            placeholder="••••••••" required autocomplete="current-password">
                    </div>
                    @error('password')
                        <p class="mt-1.5 text-xs text-red-500 flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                <!-- Recordar sesión -->
                <div class="flex items-center mb-5">
                    <input id="remember" name="remember" type="checkbox" {{ old('remember') ? 'checked' : '' }}
                        class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500/30 focus:ring-2 focus:ring-offset-0 cursor-pointer">
                    <label for="remember" class="ml-2.5 block text-sm text-gray-600 select-none cursor-pointer">
                        Recordar sesión
                    </label>
                </div>

                <!-- Botón de inicio de sesión -->
                <button type="submit"
                    class="w-full bg-gradient-to-r from-gray-800 to-indigo-700 text-white py-2.5 px-4 rounded-xl font-semibold text-base shadow-md hover:shadow-lg hover:from-gray-700 hover:to-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 focus:ring-offset-2 transition-all duration-200 active:scale-[0.98]">
                    Iniciar Sesión
                </button>
            </form>

            <!-- Pie de página -->
            <div class="px-8 py-4 text-center">
                <div class="flex items-center justify-center gap-2 mb-2">
                    <span class="h-px w-8 bg-gradient-to-r from-transparent to-indigo-200"></span>
                    <svg class="w-4 h-4 text-indigo-400/70" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                    </svg>
                    <span class="h-px w-8 bg-gradient-to-r from-indigo-200 to-transparent"></span>
                </div>
                <p class="text-[10px] text-gray-400 font-light tracking-[0.03em]">
                    &copy; {{ date('Y') }} Gestor de Servicios KOWI
                </p>
            </div>
    </div>
</div>

@push('scripts')
<script>
    function togglePassword() {
        const passwordInput = document.getElementById('password');
        const toggleIcon = document.getElementById('togglePassword');
        
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            toggleIcon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>';
        } else {
            passwordInput.type = 'password';
            toggleIcon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z M13.878 9.878a1 1 0 00-1.414 1.414l2.122 2.122a1 1 0 001.414-1.414l-2.122-2.122z M9.878 9.878a1 1 0 00-1.414-1.414l-2.122 2.122a1 1 0 001.414 1.414l2.122-2.122z"></path>';
        }
    }
</script>
@endpush
@endsection