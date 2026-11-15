@php
    $fotoUrl = $user->fotoUrl();
    $iniciales = collect(preg_split('/\s+/', trim($user->name)))->filter()->take(2)
        ->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');

    // $modulos lo comparte CoreServiceProvider: módulos activos a los que el usuario tiene acceso
    $misModulos = $modulos->filter(fn ($m) => $m->route_name && Route::has($m->route_name))->values();

    // Pestaña inicial: Seguridad si falló el cambio de contraseña; si no, la que deje el controlador o el #hash de la URL
    $tabInicial = $errors->password->any() ? 'seguridad' : session('perfil_tab');

    $tabs = [
        'datos' => ['Datos', 'person-vcard'],
        'modulos' => ['Mis módulos', 'grid'],
        'roles' => ['Roles', 'shield-check'],
        'permisos' => ['Permisos', 'key'],
        'seguridad' => ['Seguridad', 'lock'],
    ];

    $claseInput = 'block w-full rounded-lg border border-gray-300 bg-white py-2.5 pl-10 pr-10 text-sm text-gray-800 focus:border-indigo-500 focus:ring-indigo-500';
@endphp

<x-app-module-layout title="Mi perfil">
    <script>
        // Estado de la pantalla Mi perfil (pestañas, foto con vista previa y arrastrar/soltar, buscador de permisos)
        function perfilPagina(tabInicial, permisos) {
            const tabs = @js(array_keys($tabs));
            const desdeHash = location.hash.slice(1);

            return {
                tab: tabInicial || (tabs.includes(desdeHash) ? desdeHash : 'datos'),

                cambiarTab(t) {
                    this.tab = t;
                    history.replaceState(null, '', '#' + t);
                },

                // ---- Foto ----
                vista: null,
                procesando: false,
                arrastrando: false,

                soltar(e) {
                    this.arrastrando = false;
                    const f = e.dataTransfer.files[0];
                    if (!f || !f.type.startsWith('image/')) return;
                    const input = this.$refs.foto;
                    const dt = new DataTransfer();
                    dt.items.add(f);
                    input.files = dt.files;
                    this.elegir(input);
                },

                // Reduce la foto en el navegador (recorte cuadrado de 640 px, JPG) antes de enviarla:
                // las fotos de celular pesan más que el límite de subida de PHP (upload_max_filesize)
                async elegir(input) {
                    const f = input.files[0];
                    this.vista = null;
                    if (!f) return;
                    this.procesando = true;
                    try {
                        const img = await createImageBitmap(f);
                        const lado = Math.min(img.width, img.height);
                        const canvas = document.createElement('canvas');
                        canvas.width = canvas.height = Math.min(640, lado);
                        const ctx = canvas.getContext('2d');
                        ctx.fillStyle = '#fff';
                        ctx.fillRect(0, 0, canvas.width, canvas.height);
                        ctx.drawImage(img, (img.width - lado) / 2, (img.height - lado) / 2, lado, lado, 0, 0, canvas.width, canvas.height);
                        const blob = await new Promise((ok) => canvas.toBlob(ok, 'image/jpeg', 0.9));
                        const dt = new DataTransfer();
                        dt.items.add(new File([blob], 'foto.jpg', { type: 'image/jpeg' }));
                        input.files = dt.files;
                        this.vista = URL.createObjectURL(blob);
                    } catch (e) {
                        // El navegador no pudo leerla (p. ej. HEIC): se envía la original y el servidor la valida
                        this.vista = URL.createObjectURL(f);
                    }
                    this.procesando = false;
                },

                cancelarFoto() {
                    this.vista = null;
                    this.$refs.foto.value = '';
                },

                // ---- Permisos ----
                permisos,
                q: '',
                abiertos: {},

                get filtrados() {
                    const q = this.q.trim().toLowerCase();
                    if (!q) return this.permisos;

                    return this.permisos
                        .map((m) => ({
                            ...m,
                            pantallas: m.pantallas
                                .map((p) => ({
                                    ...p,
                                    // Si coincide el módulo o la pantalla se muestran todos sus permisos
                                    permisos: (m.nombre + ' ' + p.nombre).toLowerCase().includes(q)
                                        ? p.permisos
                                        : p.permisos.filter((x) => (x.evento + ' ' + x.name).toLowerCase().includes(q)),
                                }))
                                .filter((p) => p.permisos.length),
                        }))
                        .filter((m) => m.pantallas.length);
                },

                totalDe(m) {
                    return m.pantallas.reduce((n, p) => n + p.permisos.length, 0);
                },

                abierto(m) {
                    return this.q.trim() !== '' || !!this.abiertos[m.nombre];
                },

                alternar(m) {
                    this.abiertos[m.nombre] = !this.abiertos[m.nombre];
                },

                todos(abrir) {
                    this.permisos.forEach((m) => (this.abiertos[m.nombre] = abrir));
                },
            };
        }
    </script>

    <div
        class="relative min-h-full bg-[#e7ecf2]"
        style="background-image: linear-gradient(to right, rgba(15,23,42,.06) 1px, transparent 1px), linear-gradient(to bottom, rgba(15,23,42,.06) 1px, transparent 1px); background-size: 40px 40px;"
        x-data="perfilPagina(@js($tabInicial), @js($permisosPorModulo))"
    >
        <div class="mx-auto flex max-w-5xl flex-col gap-4 px-4 py-5 sm:px-6">
            {{-- ===== Encabezado: portada + foto + datos + cifras ===== --}}
            <section class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-gray-200">
                {{-- Portada --}}
                <div class="relative h-32 overflow-hidden bg-gradient-to-r from-slate-800 via-indigo-900 to-indigo-600 sm:h-44">
                    <div
                        class="absolute inset-0 opacity-30"
                        style="background-image: radial-gradient(rgba(255,255,255,.35) 1px, transparent 1px); background-size: 18px 18px;"
                    ></div>
                    <div class="absolute -bottom-24 -right-16 h-72 w-72 rounded-full bg-blue-400/30 blur-3xl"></div>
                    <div class="absolute -left-10 -top-20 h-56 w-56 rounded-full bg-indigo-400/20 blur-3xl"></div>
                    <img
                        src="{{ asset('images/brand/gsk-mark-white.svg') }}"
                        alt=""
                        class="absolute -bottom-6 right-6 h-36 w-36 opacity-10 max-sm:hidden"
                    >
                    <a
                        href="{{ route('home.home') }}"
                        class="absolute right-4 top-4 inline-flex items-center gap-1.5 rounded-lg border border-white/20 bg-white/10 px-3 py-1.5 text-sm text-white no-underline backdrop-blur transition-colors hover:bg-white/20"
                    >
                        <i class="bi bi-arrow-left"></i>
                        Regresar
                    </a>
                </div>

                <div class="px-5 pb-5 sm:px-8">
                    {{-- Foto (montada sobre la portada) + acciones a la derecha --}}
                    <div class="flex items-end justify-between gap-3">
                        {{-- Foto: clic o arrastrar y soltar --}}
                        <div
                            class="relative -mt-14 shrink-0 sm:-mt-16"
                            @dragover.prevent="arrastrando = true"
                            @dragleave.prevent="arrastrando = false"
                            @drop.prevent="soltar($event)"
                        >
                            <label
                                for="foto"
                                class="group relative block h-28 w-28 cursor-pointer overflow-hidden rounded-full bg-white shadow-lg ring-4 transition-all sm:h-32 sm:w-32"
                                :class="arrastrando ? 'scale-105 ring-indigo-400' : 'ring-white'"
                                title="Cambiar foto (también puedes arrastrar una imagen aquí)"
                            >
                                <img x-show="vista" x-cloak :src="vista" alt="Vista previa" class="h-full w-full object-cover">
                                <span x-show="!vista" class="block h-full w-full">
                                    @if ($fotoUrl)
                                        <img src="{{ $fotoUrl }}" alt="{{ $user->name }}" class="h-full w-full object-cover">
                                    @else
                                        <span class="flex h-full w-full items-center justify-center bg-gradient-to-br from-indigo-500 to-blue-500 text-4xl font-bold text-white">
                                            {{ $iniciales ?: 'U' }}
                                        </span>
                                    @endif
                                </span>
                                {{-- Capa al pasar el mouse / al arrastrar / mientras se procesa --}}
                                <span
                                    class="absolute inset-0 flex flex-col items-center justify-center gap-1 bg-slate-900/55 text-xs font-medium text-white opacity-0 transition-opacity group-hover:opacity-100"
                                    :class="(arrastrando || procesando) && '!opacity-100'"
                                >
                                    <i class="bi text-xl" :class="procesando ? 'bi-hourglass-split' : (arrastrando ? 'bi-download' : 'bi-camera')"></i>
                                    <span x-text="procesando ? 'Preparando…' : (arrastrando ? 'Suelta aquí' : 'Cambiar')"></span>
                                </span>
                            </label>
                            <span class="pointer-events-none absolute bottom-1 right-1 flex h-8 w-8 items-center justify-center rounded-full bg-indigo-600 text-sm text-white shadow ring-2 ring-white">
                                <i class="bi bi-camera"></i>
                            </span>
                        </div>

                        {{-- Acciones de la foto --}}
                        <div class="flex shrink-0 gap-2">
                            <template x-if="vista">
                                <div class="flex gap-2">
                                    <button
                                        type="submit"
                                        form="form-foto"
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition-colors hover:bg-indigo-700"
                                    >
                                        <i class="bi bi-check-lg"></i>
                                        Guardar foto
                                    </button>
                                    <button
                                        type="button"
                                        @click="cancelarFoto()"
                                        class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm text-gray-600 transition-colors hover:bg-gray-50"
                                    >
                                        Cancelar
                                    </button>
                                </div>
                            </template>
                            <div x-show="!vista" class="flex gap-2">
                                <label
                                    for="foto"
                                    class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700 transition-colors hover:bg-gray-50"
                                >
                                    <i class="bi bi-image"></i>
                                    Cambiar foto
                                </label>
                                @if ($fotoUrl)
                                    <form
                                        action="{{ route('perfil.eliminarFoto') }}"
                                        method="POST"
                                        class="m-0"
                                        onsubmit="return confirm('¿Quitar tu foto de perfil?')"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-rose-500 transition-colors hover:bg-rose-50"
                                            title="Quitar foto"
                                        >
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Nombre, puesto, correo, nómina y roles (los primeros 6; el resto en la pestaña Roles) --}}
                    <div class="mt-3 min-w-0">
                        <h1 class="m-0 truncate text-2xl font-bold text-gray-900">{{ $user->name }}</h1>
                        @if ($puesto)
                            <p class="m-0 mt-0.5 flex items-center gap-1.5 text-sm font-medium text-indigo-600"><i class="bi bi-briefcase"></i><span class="truncate">{{ $puesto }}</span></p>
                        @endif
                        <p class="m-0 mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-gray-500">
                            <span class="inline-flex min-w-0 items-center gap-1.5"><i class="bi bi-envelope"></i><span class="truncate">{{ $user->email }}</span></span>
                            @if (filled($user->no_nomina))
                                <span class="inline-flex items-center gap-1.5"><i class="bi bi-hash"></i>Nómina {{ $user->no_nomina }}</span>
                            @endif
                            @if (filled($user->extension))
                                <span class="inline-flex items-center gap-1.5"><i class="bi bi-telephone"></i>Ext. {{ $user->extension }}</span>
                            @endif
                        </p>
                        @if ($user->roles->isNotEmpty())
                            <div class="mt-3 flex flex-wrap gap-1.5">
                                @foreach ($user->roles->take(6) as $rol)
                                    <span class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-medium text-indigo-700 ring-1 ring-indigo-100">{{ $rol->name }}</span>
                                @endforeach
                                @if ($user->roles->count() > 6)
                                    <button
                                        type="button"
                                        @click="cambiarTab('roles')"
                                        class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600 hover:bg-gray-200"
                                    >+{{ $user->roles->count() - 6 }} más</button>
                                @endif
                            </div>
                        @endif
                    </div>

                    {{-- Formulario de la foto (los botones lo envían con form="form-foto") --}}
                    <form id="form-foto" action="{{ route('perfil.foto') }}" method="POST" enctype="multipart/form-data" class="m-0">
                        @csrf
                        <input
                            type="file"
                            id="foto"
                            name="foto"
                            x-ref="foto"
                            accept="image/jpeg,image/png,image/webp"
                            class="hidden"
                            @change="elegir($event.target)"
                        >
                    </form>
                    @error('foto')
                        <p class="m-0 mt-3 text-center text-sm text-red-600 sm:text-left">{{ $message }}</p>
                    @enderror

                    {{-- Cifras --}}
                    <div class="mt-5 grid grid-cols-3 gap-3">
                        @foreach ([
                            ['Roles', $user->roles->count(), 'shield-check', 'roles', 'bg-indigo-50 text-indigo-600'],
                            ['Módulos', $misModulos->count(), 'grid', 'modulos', 'bg-blue-50 text-blue-600'],
                            ['Permisos', $totalPermisos, 'key', 'permisos', 'bg-emerald-50 text-emerald-600'],
                        ] as [$etiqueta, $valor, $icono, $destino, $color])
                            <button
                                type="button"
                                @click="cambiarTab('{{ $destino }}')"
                                class="flex items-center gap-3 rounded-xl border border-gray-200 bg-gray-50/60 p-3 text-left transition-all hover:-translate-y-0.5 hover:border-indigo-200 hover:bg-white hover:shadow-sm"
                            >
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg {{ $color }} max-sm:hidden">
                                    <i class="bi bi-{{ $icono }} text-lg"></i>
                                </span>
                                <span class="min-w-0">
                                    <span class="block text-xl font-bold leading-tight text-gray-900">{{ number_format($valor) }}</span>
                                    <span class="block truncate text-xs text-gray-500">{{ $etiqueta }}</span>
                                </span>
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- Pestañas --}}
                <nav class="flex gap-1 overflow-x-auto border-t border-gray-100 px-3 sm:px-6" style="scrollbar-width: none;">
                    @foreach ($tabs as $clave => [$etiqueta, $icono])
                        <button
                            type="button"
                            @click="cambiarTab('{{ $clave }}')"
                            class="flex shrink-0 items-center gap-2 border-b-2 px-3 py-3 text-sm font-medium transition-colors"
                            :class="tab === '{{ $clave }}' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'"
                        >
                            <i class="bi bi-{{ $icono }}"></i>
                            {{ $etiqueta }}
                        </button>
                    @endforeach
                </nav>
            </section>

            {{-- ===== Datos ===== --}}
            <section x-show="tab === 'datos'" x-cloak class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-200 sm:p-6">
                <h2 class="m-0 text-base font-semibold text-gray-900">Datos generales</h2>
                <p class="m-0 mb-5 text-sm text-gray-500">Tu extensión la puedes cambiar tú; si otro dato es incorrecto, pide al administrador que lo corrija.</p>
                <dl class="m-0 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    @foreach ([
                        ['Nombre', $user->name, 'person'],
                        ['Número de nómina', $user->no_nomina, 'hash'],
                        ['Puesto', $puesto, 'briefcase'],
                        ['Correo', $user->email, 'envelope'],
                        ['Correo de jefes', $user->email_heads, 'envelope-paper'],
                        ['Usuario desde', $user->created_at ? \Illuminate\Support\Carbon::parse($user->created_at)->format('d/m/Y') : null, 'calendar3'],
                    ] as [$etiqueta, $valor, $icono])
                        <div class="flex min-w-0 items-center gap-3 rounded-xl border border-gray-100 bg-gray-50/60 p-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white text-gray-500 shadow-sm ring-1 ring-gray-200">
                                <i class="bi bi-{{ $icono }}"></i>
                            </span>
                            <div class="min-w-0">
                                <dt class="text-xs text-gray-500">{{ $etiqueta }}</dt>
                                <dd class="m-0 truncate text-sm font-medium text-gray-900">{{ filled($valor) ? $valor : '—' }}</dd>
                            </div>
                        </div>
                    @endforeach
                </dl>

                {{-- Extensión telefónica: la corrige el propio usuario --}}
                <form method="POST" action="{{ route('perfil.extension') }}" class="m-0 mt-4 flex flex-col gap-2 rounded-xl border border-gray-100 bg-gray-50/60 p-3 sm:flex-row sm:items-end">
                    @csrf
                    @method('PUT')
                    <div class="min-w-0 flex-1">
                        <label for="extension" class="mb-1 block text-xs font-medium text-gray-600">Extensión telefónica</label>
                        <div class="flex">
                            <span class="inline-flex items-center rounded-l-md border border-gray-300 bg-white px-3 text-gray-500">
                                <i class="bi bi-telephone"></i>
                            </span>
                            <input type="text" id="extension" name="extension" inputmode="numeric" maxlength="10" placeholder="Ej. 1234"
                                value="{{ old('extension', $user->extension) }}"
                                class="w-full rounded-r-md border border-l-0 border-gray-300 bg-white px-3 py-2 text-sm text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                        </div>
                        @error('extension')
                            <span class="mt-1 block text-xs text-red-600">{{ $message }}</span>
                        @enderror
                    </div>
                    <button type="submit" class="dsh-btn dsh-btn-primary justify-center">
                        <i class="bi bi-check-lg"></i> Guardar extensión
                    </button>
                </form>
            </section>

            {{-- ===== Mis módulos ===== --}}
            <section x-show="tab === 'modulos'" x-cloak class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-200 sm:p-6">
                <h2 class="m-0 text-base font-semibold text-gray-900">Mis módulos</h2>
                <p class="m-0 mb-5 text-sm text-gray-500">Entra directo a cualquiera de los módulos a los que tienes acceso.</p>
                @if ($misModulos->isEmpty())
                    <p class="m-0 text-sm text-gray-500">No tienes módulos asignados.</p>
                @else
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($misModulos as $m)
                            @php $pantallas = $m->categorias->sum(fn ($c) => $c->typePermissions->count()); @endphp
                            <a
                                href="{{ route($m->route_name) }}"
                                class="group flex items-center gap-3 rounded-xl border border-gray-200 p-4 no-underline transition-all hover:-translate-y-0.5 hover:border-indigo-200 hover:shadow-md"
                            >
                                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-blue-500 text-lg text-white shadow-sm">
                                    <i class="bi {{ $m->icono ?: 'bi-grid' }}"></i>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-semibold text-gray-900 group-hover:text-indigo-600">{{ $m->name }}</span>
                                    <span class="block text-xs text-gray-500">{{ $pantallas }} {{ $pantallas === 1 ? 'pantalla' : 'pantallas' }}</span>
                                </span>
                                <i class="bi bi-arrow-right text-gray-300 transition-transform group-hover:translate-x-1 group-hover:text-indigo-500"></i>
                            </a>
                        @endforeach
                    </div>
                @endif
            </section>

            {{-- ===== Roles ===== --}}
            <section x-show="tab === 'roles'" x-cloak class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-200 sm:p-6">
                <h2 class="m-0 text-base font-semibold text-gray-900">Roles</h2>
                <p class="m-0 mb-5 text-sm text-gray-500">Tus permisos son la suma de los permisos de estos roles.</p>
                @if ($user->roles->isEmpty())
                    <p class="m-0 text-sm text-gray-500">No tienes roles asignados.</p>
                @else
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        @foreach ($user->roles as $rol)
                            <div class="flex items-center gap-3 rounded-xl border border-gray-200 p-4">
                                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-lg text-indigo-600">
                                    <i class="bi bi-person-badge"></i>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-semibold text-gray-900">{{ $rol->name }}</span>
                                    <span class="block text-xs text-gray-500">{{ $rol->permissions_count }} {{ $rol->permissions_count === 1 ? 'permiso' : 'permisos' }}</span>
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            {{-- ===== Permisos (con buscador) ===== --}}
            <section x-show="tab === 'permisos'" x-cloak class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-200 sm:p-6">
                <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h2 class="m-0 text-base font-semibold text-gray-900">Permisos</h2>
                        <p class="m-0 text-sm text-gray-500">Agrupados por módulo y pantalla.</p>
                    </div>
                    <div class="flex gap-2 text-xs" x-show="!q.trim()">
                        <button type="button" @click="todos(true)" class="text-indigo-600 hover:underline">Expandir todo</button>
                        <span class="text-gray-300">|</span>
                        <button type="button" @click="todos(false)" class="text-indigo-600 hover:underline">Contraer todo</button>
                    </div>
                </div>

                <div class="relative mb-4">
                    <i class="bi bi-search pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    <input
                        type="search"
                        x-model.debounce.150ms="q"
                        placeholder="Buscar permiso, pantalla o módulo…"
                        class="block w-full rounded-lg border border-gray-300 bg-gray-50 py-2.5 pl-10 pr-3 text-sm text-gray-800 focus:border-indigo-500 focus:bg-white focus:ring-indigo-500"
                    >
                </div>

                <p class="m-0 mb-3 text-xs text-gray-500" x-show="q.trim()" x-cloak>
                    <span x-text="filtrados.reduce((n, m) => n + totalDe(m), 0)"></span> resultados
                </p>

                <div class="overflow-hidden rounded-xl border border-gray-200" x-show="filtrados.length">
                    <template x-for="m in filtrados" :key="m.nombre">
                        <div class="border-b border-gray-100 last:border-b-0">
                            <button
                                type="button"
                                @click="alternar(m)"
                                class="flex w-full items-center gap-3 px-4 py-3 text-left text-sm transition-colors hover:bg-gray-50"
                            >
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600">
                                    <i class="bi" :class="m.icono"></i>
                                </span>
                                <span class="flex-1 font-medium text-gray-900" x-text="m.nombre"></span>
                                <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600" x-text="totalDe(m)"></span>
                                <i class="bi bi-chevron-down text-xs text-gray-400 transition-transform" :class="abierto(m) && 'rotate-180'"></i>
                            </button>
                            <div x-show="abierto(m)" class="space-y-3 bg-gray-50/70 px-4 py-3">
                                <template x-for="p in m.pantallas" :key="p.nombre">
                                    <div>
                                        <p class="m-0 mb-1.5 text-xs font-semibold text-gray-600" x-text="p.nombre"></p>
                                        <div class="flex flex-wrap gap-1.5">
                                            <template x-for="x in p.permisos" :key="x.name">
                                                <span
                                                    class="rounded-md bg-white px-2 py-0.5 text-xs text-gray-700 ring-1 ring-gray-200"
                                                    :title="x.name"
                                                    x-text="x.evento"
                                                ></span>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>

                <div x-show="!filtrados.length" x-cloak class="rounded-xl border border-dashed border-gray-300 p-8 text-center">
                    <i class="bi bi-search text-2xl text-gray-300"></i>
                    <p class="m-0 mt-2 text-sm text-gray-500" x-text="q.trim() ? 'Ningún permiso coincide con la búsqueda.' : 'No tienes permisos asignados.'"></p>
                </div>
            </section>

            {{-- ===== Seguridad: cambiar mi contraseña ===== --}}
            <section x-show="tab === 'seguridad'" x-cloak class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-200 sm:p-6">
                <h2 class="m-0 text-base font-semibold text-gray-900">Cambiar mi contraseña</h2>
                <p class="m-0 mb-5 text-sm text-gray-500">Escribe tu contraseña actual y la nueva dos veces.</p>

                <div class="grid grid-cols-1 gap-6 lg:grid-cols-5">
                    <form
                        action="{{ route('perfil.password') }}"
                        method="POST"
                        class="m-0 space-y-4 lg:col-span-3"
                        x-data="{ ver: false }"
                    >
                        @csrf
                        @method('PUT')
                        @foreach ([
                            ['password_actual', 'Contraseña actual', 'current-password'],
                            ['password', 'Contraseña nueva', 'new-password'],
                            ['password_confirmation', 'Confirmar contraseña nueva', 'new-password'],
                        ] as [$campo, $etiqueta, $autocomplete])
                            <div>
                                <label for="{{ $campo }}" class="mb-1.5 block text-sm font-medium text-gray-700">{{ $etiqueta }}</label>
                                <div class="relative">
                                    <i class="bi bi-lock pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                                    <input
                                        :type="ver ? 'text' : 'password'"
                                        id="{{ $campo }}"
                                        name="{{ $campo }}"
                                        autocomplete="{{ $autocomplete }}"
                                        required
                                        maxlength="50"
                                        class="{{ $claseInput }} @if ($errors->password->has($campo)) border-red-400 @endif"
                                    >
                                    <button
                                        type="button"
                                        @click="ver = !ver"
                                        class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600"
                                        :title="ver ? 'Ocultar' : 'Mostrar'"
                                    >
                                        <i class="bi" :class="ver ? 'bi-eye-slash' : 'bi-eye'"></i>
                                    </button>
                                </div>
                                @foreach ($errors->password->get($campo) as $error)
                                    <p class="m-0 mt-1 text-xs text-red-600">{{ $error }}</p>
                                @endforeach
                            </div>
                        @endforeach

                        <button
                            type="submit"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white shadow-sm transition-colors hover:bg-indigo-700"
                        >
                            <i class="bi bi-shield-lock"></i>
                            Actualizar contraseña
                        </button>
                    </form>

                    <div class="rounded-xl border border-indigo-100 bg-indigo-50/60 p-4 lg:col-span-2">
                        <p class="m-0 mb-2 flex items-center gap-2 text-sm font-semibold text-indigo-900">
                            <i class="bi bi-info-circle"></i>
                            La contraseña nueva debe tener
                        </p>
                        <ul class="m-0 space-y-1.5 pl-0 text-sm text-indigo-900/80" style="list-style: none;">
                            @foreach (['Al menos 8 caracteres', 'Mayúsculas y minúsculas', 'Al menos un número', 'Al menos un símbolo (!, #, $, …)', 'Ser distinta de la actual'] as $regla)
                                <li class="flex items-center gap-2"><i class="bi bi-check2 text-indigo-500"></i>{{ $regla }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </section>
        </div>
    </div>
</x-app-module-layout>
