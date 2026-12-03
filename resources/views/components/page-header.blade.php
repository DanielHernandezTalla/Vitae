{{-- resources/views/components/page-header-v2.blade.php --}}
{{--
    Variantes:
    - 'claro' (por defecto): dentro de un dsh-card, barrita índigo + breadcrumb de la URL.
    - 'oscuro': franja a todo el ancho con el fondo MTISS (grafito y cuadrícula, como el inicio y el login), ícono de la
      pantalla y breadcrumb Módulo › Categoría › Pantalla. Va fuera del dsh-card.
    Opcionales: icon (bi-*, por defecto el de la pantalla en type_permissions);
    regresar (URL del botón Regresar; por defecto el inicio del módulo).
--}}
@php
    use App\Helpers\PermissionHelper;

    $permissions = isset($permissions) ? $permissions : PermissionHelper::getUserPermissions();
    $permissions = $permissions instanceof \Illuminate\Support\Collection ? $permissions : collect($permissions ?? []);

    // Aceptar un array de botones o convertirlo a array si es uno solo
    $buttons = isset($buttons) ? (is_array($buttons) ? $buttons : [$buttons]) : [];
    if (isset($button)) {
        $buttons[] = $button;
    }

    // Mapeo de colores para botones (Tailwind, estilo moderno del header)
    $buttonStyles = [
        // Vitae: el botón principal es dorado con texto ink (nunca blanco sobre dorado)
        'primary' => 'bg-gold font-bold text-[#1E2A44] shadow-sm hover:brightness-105 hover:shadow-md',
        'secondary' => 'border border-gray-300 bg-white text-gray-700 hover:bg-gray-50',
        'success' => 'bg-green-600 text-white shadow-sm hover:bg-green-700',
        'danger' => 'bg-red-600 text-white shadow-sm hover:bg-red-700',
        'warning' => 'bg-amber-500 text-white shadow-sm hover:bg-amber-600',
        'info' => 'bg-blue-500 text-white shadow-sm hover:bg-blue-600',
    ];

    // Función helper para verificar permisos
    $hasPermission = function ($permission = null) use ($permissions) {
        if (empty($permission)) {
            return true;
        }
        return $permissions->contains($permission);
    };

    // Botón "Regresar" al home del módulo actual (solo si hay módulo con ruta válida
    // y NO estamos ya en la pantalla home del módulo)
    $moduloActual = $modulo ?? null;
    $esHomeModulo = $moduloActual && !empty($moduloActual->route_name) && request()->routeIs($moduloActual->route_name);
    $homeModuloHref = $moduloActual && !empty($moduloActual->route_name) && \Illuminate\Support\Facades\Route::has($moduloActual->route_name) && !$esHomeModulo
        ? route($moduloActual->route_name)
        : null;
    // Botón Regresar: por defecto al inicio del módulo; regresar="URL" lo cambia (p. ej. del detalle a su catálogo)
    $regresarHref = $regresar ?? $homeModuloHref;

    // Pantalla actual (según la ruta): subtítulo por defecto, ícono y breadcrumb
    $rutaActual = request()->route()?->getName();
    $pantallaActual = null;
    $categoriaActual = null;
    if ($moduloActual && $rutaActual) {
        foreach ($moduloActual->categorias as $cat) {
            $encontrada = $cat->typePermissions->firstWhere('route_name', $rutaActual);
            if ($encontrada) {
                $pantallaActual = $encontrada;
                $categoriaActual = $cat;
                break;
            }
        }
    }
    $descripcionPantalla = $pantallaActual && array_key_exists('description', $pantallaActual->getAttributes())
        ? $pantallaActual->description
        : null;
    $subtitle = $subtitle ?? $descripcionPantalla;

    $oscuro = ($variante ?? 'claro') === 'oscuro';
    $icono = $icon ?? ($pantallaActual->icon ?? 'bi-file-earmark-text');

    $claseRegresar = $oscuro
        ? 'border-white/20 bg-white/10 px-3.5 font-semibold text-white backdrop-blur hover:border-white/40 hover:bg-white/20'
        : 'border-gray-300 bg-white px-3 font-medium text-gray-700 hover:bg-gray-50';
@endphp

@if ($oscuro)
    <section class="relative shrink-0">
        <x-fondo-mtiss />
        <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
            @if ($moduloActual)
                {{-- Toque del módulo: su color entra desde la derecha y en la franja inferior --}}
                <div class="absolute inset-0" style="background: linear-gradient(100deg, transparent 55%, {{ $moduloActual->color_hex }}33)"></div>
                <span class="absolute inset-x-0 bottom-0 h-1" style="background: linear-gradient(90deg, #E5A93B, {{ $moduloActual->color_hex }})"></span>
            @else
                <span class="absolute inset-x-0 bottom-0 h-1 bg-gold"></span>
            @endif
        </div>
        <div class="relative mx-auto max-w-7xl px-4 pb-5 pt-3.5 sm:px-6">
            {{-- Breadcrumb: Módulo › Categoría › Pantalla --}}
            @if ($moduloActual)
                <nav class="mb-2 flex flex-wrap items-center gap-1.5 text-xs font-medium text-grafito-400" aria-label="Ruta">
                    <x-modulo-sello :de="$moduloActual" :icono="true" class="h-5 w-5" tamano-icono="text-[10px]" />
                    @if ($homeModuloHref)
                        <a href="{{ $homeModuloHref }}" class="text-grafito-300 no-underline transition-colors hover:text-white">{{ $moduloActual->name }}</a>
                    @else
                        <span class="text-grafito-300">{{ $moduloActual->name }}</span>
                    @endif
                    {{-- Sin repetir nombres: en los módulos de una sola pantalla (Tareas › Tareas › Tareas) queda "Tareas" --}}
                    @php
                        $nombrePantalla = $pantallaActual->name ?? $title;
                        $mostrarCategoria = $categoriaActual && !in_array($categoriaActual->name, [$moduloActual->name, $nombrePantalla], true);
                    @endphp
                    @if ($mostrarCategoria)
                        <i class="bi bi-chevron-right text-[9px] text-slate-500"></i>
                        <span>{{ $categoriaActual->name }}</span>
                    @endif
                    @if ($nombrePantalla !== $moduloActual->name)
                        <i class="bi bi-chevron-right text-[9px] text-slate-500"></i>
                        <span class="font-semibold text-[#F0BC55]">{{ $nombrePantalla }}</span>
                    @endif
                </nav>
            @endif
@else
    <div class="mb-0 rounded-xl bg-transparent p-0">
        <!-- Breadcrumb sutil: home + ruta actual (sin pills ni bordes) -->
        @if (!$esHomeModulo)
            <div
                id="links-header-v2"
                class="mb-1.5 flex items-center gap-1.5 text-xs font-medium tracking-wide text-gray-400"
            ></div>
        @endif
@endif

    <div @class(['flex flex-wrap justify-between gap-4', 'items-center' => $oscuro, 'items-end' => !$oscuro])>
        <div @class(['flex min-w-0 items-center gap-3.5'])>
            @if ($oscuro)
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-[13px] bg-gold/[0.18] text-[#F0BC55]">
                    <i class="bi {{ $icono }} text-xl"></i>
                </span>
            @else
                @if ($moduloActual)
                    <span class="h-11 w-1.5 shrink-0 rounded-full" style="background: {{ $moduloActual->color_hex }}"></span>
                @else
                    <span class="h-11 w-1.5 shrink-0 rounded-full bg-gradient-to-b from-mtiss-500 to-mtiss-600"></span>
                @endif
            @endif
            <div class="min-w-0">
                <!-- Título -->
                <h1 @class(['m-0 font-titulo font-semibold', 'text-[32px] leading-none text-white lg:text-[40px]' => $oscuro, 'text-3xl text-gray-900' => !$oscuro])>
                    {{ $title }}
                </h1>

                {{-- Subtítulo opcional --}}
                @if (isset($subtitle) && $subtitle)
                    <p @class(['m-0 text-sm', 'mt-0.5 text-slate-300' => $oscuro, 'mt-1 text-gray-500' => !$oscuro])>{{ $subtitle }}</p>
                @endif
            </div>
        </div>

        @if (!empty($buttons) || $regresarHref)
            <div class="flex flex-shrink-0 flex-wrap items-center gap-2.5">
                @foreach ($buttons as $btn)
                    @php
                        $color = $btn['color'] ?? 'primary';
                        $style = $buttonStyles[$color] ?? $buttonStyles['primary'];
                        $icon = $btn['icon'] ?? 'plus-lg';
                        $permission = $btn['permission'] ?? null;

                        // Un solo href: ruta con nombre, URL directa o no-navegable
                        $btnHref = 'javascript:void(0)';
                        if (isset($btn['url']) && $btn['url']) {
                            $btnHref = route($btn['url']);
                        } elseif (isset($btn['href']) && $btn['href']) {
                            $btnHref = $btn['href'];
                        }

                        // Verificar si el botón debe mostrarse
                        $showButton = $hasPermission($permission);
                    @endphp

                    @if ($showButton)
                        <a
                            href="{{ $btnHref }}"
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-medium transition-all {{ $style }}"
                            @if (isset($btn['id'])) id="{{ $btn['id'] }}" @endif
                            @if (isset($btn['title'])) title="{{ $btn['title'] }}" @endif
                            @if (isset($btn['onclick']) && $btn['onclick']) onclick="{{ $btn['onclick'] }}" @endif
                            @if (isset($btn['modal']) && $btn['modal']) data-modal-toggle="{{ $btn['modal'] }}" @endif
                            @if (isset($btn['target']) && $btn['target']) target="{{ $btn['target'] }}" @endif
                        >
                            <i class="bi bi-{{ $icon }} text-base"></i>
                            {{ $btn['name'] }}
                        </a>
                    @endif
                @endforeach
                @if ($regresarHref)
                    <a
                        href="{{ $regresarHref }}"
                        class="inline-flex items-center gap-1.5 rounded-lg border py-2 text-sm no-underline transition-all {{ $claseRegresar }}"
                        title="Regresar"
                    >
                        <i class="bi bi-arrow-left text-base"></i>
                        Regresar
                    </a>
                @endif
            </div>
        @endif
    </div>

@if ($oscuro)
        </div>
    </section>
@else
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', e => {
            let links = document.getElementById('links-header-v2');
            if (links) {
                let urls = window.location.pathname.split('/');
                urls.shift();

                let url = '';
                urls.forEach((element, index) => {
                    if (!element) return;

                    url += '/' + element;

                    if (index > 0) {
                        links.innerHTML += `<span class="text-gray-300 mx-0.5">›</span>`;
                    }

                    // Capitalizar texto del breadcrumb
                    let text = element.replace(/-/g, ' ').replace(/_/g, ' ');

                    links.innerHTML +=
                        `<a href="${url}" class="text-gray-400 hover:text-indigo-600 transition-colors">${text}</a>`;
                });
            }
        })
    </script>
@endif
