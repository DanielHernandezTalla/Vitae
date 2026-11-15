<style>
    @keyframes slideInUp {
        from {
            transform: translateY(100%);
            opacity: 0;
        }

        to {
            transform: translateY(0);
            opacity: 1;
        }
    }

    @keyframes slideOutDown {
        from {
            transform: translateY(0);
            opacity: 1;
        }

        to {
            transform: translateY(100%);
            opacity: 0;
        }
    }

    @keyframes progressBar {
        from {
            width: 100%;
        }

        to {
            width: 0%;
        }
    }

    @keyframes pulseGlow {

        0%,
        100% {
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.12);
        }

        50% {
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
        }
    }

    .alert-animate-in {
        animation: slideInUp 0.5s cubic-bezier(0.68, -0.55, 0.265, 1.55), pulseGlow 2s ease-in-out infinite;
    }

    .alert-animate-out {
        animation: slideOutDown 0.4s ease-in forwards;
    }

    .alert-progress-bar {
        animation: progressBar 3s linear forwards;
    }
</style>

@if (Session::has('success'))
    <div
        id="alert-success"
        class="alert-toast fixed bottom-4 left-4 right-4 z-50 sm:left-auto sm:w-96"
    >
        <div
            class="alert-animate-in relative overflow-hidden rounded-xl border border-emerald-200/60 bg-gradient-to-r from-emerald-50/95 to-teal-50/95 shadow-xl backdrop-blur-sm">
            <div class="absolute inset-0 bg-gradient-to-r from-emerald-500/5 to-teal-500/5"></div>
            <div class="relative flex items-start gap-4 p-4">
                <div class="flex-shrink-0">
                    <div
                        class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-400 to-teal-500 shadow-lg shadow-emerald-500/30">
                        <svg
                            class="h-5 w-5 text-white"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2.5"
                                d="M5 13l4 4L19 7"
                            ></path>
                        </svg>
                    </div>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Éxito</span>
                        <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-emerald-500"></span>
                    </div>
                    <p class="mt-1 text-sm leading-relaxed text-gray-700">{{ Session::get('success') }}</p>
                </div>
                <button
                    type="button"
                    class="alert-close ml-2 flex-shrink-0 text-gray-400 transition-colors duration-200 hover:text-gray-600"
                >
                    <svg
                        class="h-4 w-4"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M6 18L18 6M6 6l12 12"
                        ></path>
                    </svg>
                </button>
            </div>
            <div
                class="alert-progress-bar absolute bottom-0 left-0 h-0.5 bg-gradient-to-r from-emerald-400 to-teal-500">
            </div>
        </div>
    </div>
@endif

@if (Session::has('warning'))
    <div
        id="alert-warning"
        class="alert-toast fixed bottom-4 left-4 right-4 z-50 sm:left-auto sm:w-96"
    >
        <div
            class="alert-animate-in relative overflow-hidden rounded-xl border border-amber-200/60 bg-gradient-to-r from-amber-50/95 to-orange-50/95 shadow-xl backdrop-blur-sm">
            <div class="absolute inset-0 bg-gradient-to-r from-amber-500/5 to-orange-500/5"></div>
            <div class="relative flex items-start gap-4 p-4">
                <div class="flex-shrink-0">
                    <div
                        class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-amber-400 to-orange-500 shadow-lg shadow-amber-500/30">
                        <svg
                            class="h-5 w-5 text-white"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2.5"
                                d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"
                            ></path>
                        </svg>
                    </div>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-semibold uppercase tracking-wider text-amber-700">Advertencia</span>
                        <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-amber-500"></span>
                    </div>
                    <p class="mt-1 text-sm leading-relaxed text-gray-700">{{ Session::get('warning') }}</p>
                </div>
                <button
                    type="button"
                    class="alert-close ml-2 flex-shrink-0 text-gray-400 transition-colors duration-200 hover:text-gray-600"
                >
                    <svg
                        class="h-4 w-4"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M6 18L18 6M6 6l12 12"
                        ></path>
                    </svg>
                </button>
            </div>
            <div
                class="alert-progress-bar absolute bottom-0 left-0 h-0.5 bg-gradient-to-r from-amber-400 to-orange-500">
            </div>
        </div>
    </div>
@endif

@if (Session::has('error'))
    <div
        id="alert-error"
        class="alert-toast fixed bottom-4 left-4 right-4 z-50 sm:left-auto sm:w-96"
    >
        <div
            class="alert-animate-in relative overflow-hidden rounded-xl border border-rose-200/60 bg-gradient-to-r from-rose-50/95 to-red-50/95 shadow-xl backdrop-blur-sm">
            <div class="absolute inset-0 bg-gradient-to-r from-rose-500/5 to-red-500/5"></div>
            <div class="relative flex items-start gap-4 p-4">
                <div class="flex-shrink-0">
                    <div
                        class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-rose-400 to-red-500 shadow-lg shadow-rose-500/30">
                        <svg
                            class="h-5 w-5 text-white"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2.5"
                                d="M6 18L18 6M6 6l12 12"
                            ></path>
                        </svg>
                    </div>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-semibold uppercase tracking-wider text-rose-700">Error</span>
                        <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-rose-500"></span>
                    </div>
                    <p class="mt-1 text-sm leading-relaxed text-gray-700">{{ Session::get('error') }}</p>
                </div>
                <button
                    type="button"
                    class="alert-close ml-2 flex-shrink-0 text-gray-400 transition-colors duration-200 hover:text-gray-600"
                >
                    <svg
                        class="h-4 w-4"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M6 18L18 6M6 6l12 12"
                        ></path>
                    </svg>
                </button>
            </div>
            <div class="alert-progress-bar absolute bottom-0 left-0 h-0.5 bg-gradient-to-r from-rose-400 to-red-500">
            </div>
        </div>
    </div>
@endif

@if (Session::has('info'))
    <div
        id="alert-info"
        class="alert-toast fixed bottom-4 left-4 right-4 z-50 sm:left-auto sm:w-96"
    >
        <div
            class="alert-animate-in relative overflow-hidden rounded-xl border border-sky-200/60 bg-gradient-to-r from-sky-50/95 to-indigo-50/95 shadow-xl backdrop-blur-sm">
            <div class="absolute inset-0 bg-gradient-to-r from-sky-500/5 to-indigo-500/5"></div>
            <div class="relative flex items-start gap-4 p-4">
                <div class="flex-shrink-0">
                    <div
                        class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-sky-400 to-indigo-500 shadow-lg shadow-sky-500/30">
                        <svg
                            class="h-5 w-5 text-white"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2.5"
                                d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                            ></path>
                        </svg>
                    </div>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-semibold uppercase tracking-wider text-sky-700">Información</span>
                        <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-sky-500"></span>
                    </div>
                    <p class="mt-1 text-sm leading-relaxed text-gray-700">{{ Session::get('info') }}</p>
                </div>
                <button
                    type="button"
                    class="alert-close ml-2 flex-shrink-0 text-gray-400 transition-colors duration-200 hover:text-gray-600"
                >
                    <svg
                        class="h-4 w-4"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M6 18L18 6M6 6l12 12"
                        ></path>
                    </svg>
                </button>
            </div>
            <div class="alert-progress-bar absolute bottom-0 left-0 h-0.5 bg-gradient-to-r from-sky-400 to-indigo-500">
            </div>
        </div>
    </div>
@endif

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const alerts = document.querySelectorAll('.alert-toast');

        alerts.forEach(alert => {
            // Auto-cerrar después de 3 segundos
            const timeout = setTimeout(() => {
                closeAlert(alert);
            }, 3000);

            // Cerrar con el botón X
            const closeBtn = alert.querySelector('.alert-close');
            if (closeBtn) {
                closeBtn.addEventListener('click', () => {
                    clearTimeout(timeout);
                    closeAlert(alert);
                });
            }
        });

        function closeAlert(alert) {
            const alertContent = alert.querySelector('.alert-animate-in');
            if (alertContent) {
                alertContent.classList.remove('alert-animate-in');
                alertContent.classList.add('alert-animate-out');

                setTimeout(() => {
                    alert.remove();
                }, 400);
            } else {
                alert.remove();
            }
        }
    });

    function showAlert(type, message) {
        // Configuración de tipos (colores, íconos y títulos)
        const config = {
            success: {
                title: 'Éxito',
                border: 'border-emerald-200/60',
                bgGradient: 'from-emerald-50/95 to-teal-50/95',
                bgSubtle: 'from-emerald-500/5 to-teal-500/5',
                iconBg: 'from-emerald-400 to-teal-500 shadow-emerald-500/30',
                badgeText: 'text-emerald-700',
                badgeDot: 'bg-emerald-500',
                barGradient: 'from-emerald-400 to-teal-500',
                icon: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path>'
            },
            error: {
                title: 'Error',
                border: 'border-rose-200/60',
                bgGradient: 'from-rose-50/95 to-red-50/95',
                bgSubtle: 'from-rose-500/5 to-red-500/5',
                iconBg: 'from-rose-400 to-red-500 shadow-rose-500/30',
                badgeText: 'text-rose-700',
                badgeDot: 'bg-rose-500',
                barGradient: 'from-rose-400 to-red-500',
                icon: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path>'
            },
            warning: {
                title: 'Advertencia',
                border: 'border-amber-200/60',
                bgGradient: 'from-amber-50/95 to-orange-50/95',
                bgSubtle: 'from-amber-500/5 to-orange-500/5',
                iconBg: 'from-amber-400 to-orange-500 shadow-amber-500/30',
                badgeText: 'text-amber-700',
                badgeDot: 'bg-amber-500',
                barGradient: 'from-amber-400 to-orange-500',
                icon: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>'
            },
            info: {
                title: 'Información',
                border: 'border-sky-200/60',
                bgGradient: 'from-sky-50/95 to-indigo-50/95',
                bgSubtle: 'from-sky-500/5 to-indigo-500/5',
                iconBg: 'from-sky-400 to-indigo-500 shadow-sky-500/30',
                badgeText: 'text-sky-700',
                badgeDot: 'bg-sky-500',
                barGradient: 'from-sky-400 to-indigo-500',
                icon: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>'
            }
        };

        const theme = config[type] || config.info;

        // Construcción del HTML
        const toast = document.createElement('div');
        toast.className = 'alert-toast fixed bottom-4 left-4 right-4 z-50 sm:left-auto sm:w-96';
        toast.innerHTML = `
            <div class="alert-animate-in relative overflow-hidden rounded-xl border ${theme.border} bg-gradient-to-r ${theme.bgGradient} shadow-xl backdrop-blur-sm">
                <div class="absolute inset-0 bg-gradient-to-r ${theme.bgSubtle}"></div>
                <div class="relative flex items-start gap-4 p-4">
                    <div class="flex-shrink-0">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br ${theme.iconBg} shadow-lg">
                            <svg class="h-5 w-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                ${theme.icon}
                            </svg>
                        </div>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-semibold uppercase tracking-wider ${theme.badgeText}">${theme.title}</span>
                            <span class="h-1.5 w-1.5 animate-pulse rounded-full ${theme.badgeDot}"></span>
                        </div>
                        <p class="mt-1 text-sm leading-relaxed text-gray-700">${message}</p>
                    </div>
                    <button type="button" class="alert-close ml-2 flex-shrink-0 text-gray-400 transition-colors duration-200 hover:text-gray-600">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
                <div class="alert-progress-bar absolute bottom-0 left-0 h-0.5 bg-gradient-to-r ${theme.barGradient}"></div>
            </div>
        `;

        document.body.appendChild(toast);
        initAlertBehavior(toast);
    }

    function initAlertBehavior(alert) {
        const timeout = setTimeout(() => {
            closeAlert(alert);
        }, 3000);

        const closeBtn = alert.querySelector('.alert-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', () => {
                clearTimeout(timeout);
                closeAlert(alert);
            });
        }
    }

    function closeAlert(alert) {
        const alertContent = alert.querySelector('.alert-animate-in');
        if (alertContent) {
            alertContent.classList.remove('alert-animate-in');
            alertContent.classList.add('alert-animate-out');

            setTimeout(() => {
                alert.remove();
            }, 400);
        } else {
            alert.remove();
        }
    }

    // Inicializar alertas renderizadas por Blade al cargar la página
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.alert-toast').forEach(initAlertBehavior);
    });
</script>
