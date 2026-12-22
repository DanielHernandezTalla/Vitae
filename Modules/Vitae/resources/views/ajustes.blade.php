{{--
    Ajustes: perfil (zona horaria, apariencia, frase del día), entrar con huella (llaves de acceso por celular), avisos
    (notificaciones push por tipo y hora) y, con el
    permiso de Finanzas, las categorías de gasto e
    ingreso (crear, renombrar, ícono, color y archivar). Formularios normales (POST y redirect).
--}}
@php
    use Modules\Finanzas\Entities\Category;

    $colores = ['#E08A4F', '#2FA37C', '#2E9BD6', '#8A94A6', '#D9B84A', '#E0566B', '#E5A93B', '#8B6FD6', '#7C8CE0', '#C2483F', '#2F8A68', '#1E2A44'];
    $zonaActual = $usuario->timezone ?: 'America/Hermosillo';
@endphp

<x-vitae-layout titulo="Ajustes" seccion="ajustes" subtitulo="Tu zona horaria, la apariencia y tus categorías">
    {{-- Computadora: perfil y categorías a la izquierda; cuenta, huella y avisos a la derecha. Celular: una columna (order-*) --}}
    <div class="flex flex-col gap-4 lg:grid lg:grid-cols-[minmax(0,1fr)_minmax(0,380px)] lg:items-start lg:gap-5">
        <div class="max-lg:contents lg:flex lg:min-w-0 lg:flex-col lg:gap-5">
        {{-- ===== Perfil ===== --}}
        <form method="POST" action="{{ route('ajustes.perfil') }}" class="v-tarjeta max-lg:order-2 space-y-5">
            @csrf
            @method('PUT')
            <span class="v-etiqueta">Perfil</span>

            <div>
                <label for="ajustes-zona" class="mb-1.5 block text-sm text-muted">Zona horaria</label>
                <select id="ajustes-zona" name="timezone" class="v-campo">
                    <optgroup label="México">
                        @foreach ($zonas as $zona => $texto)
                            <option value="{{ $zona }}" @selected($zonaActual === $zona)>{{ $texto }}</option>
                        @endforeach
                    </optgroup>
                    <optgroup label="Otras">
                        @foreach (DateTimeZone::listIdentifiers() as $zona)
                            @unless (isset($zonas[$zona]))
                                <option value="{{ $zona }}" @selected($zonaActual === $zona)>{{ str_replace('_', ' ', $zona) }}</option>
                            @endunless
                        @endforeach
                    </optgroup>
                </select>
                <p class="mt-1 text-[13px] text-muted">Con ella se decide qué es “hoy” en tus pendientes, tu rutina y tu diario.</p>
            </div>

            <fieldset>
                <legend class="mb-1.5 block text-sm text-muted">Apariencia</legend>
                <div class="grid grid-cols-3 gap-2">
                    @foreach (['auto' => ['Automática', 'monitor-smartphone'], 'light' => ['Clara', 'sun'], 'dark' => ['Oscura', 'moon']] as $valor => [$texto, $icono])
                        <label class="cursor-pointer">
                            <input type="radio" name="theme" value="{{ $valor }}" class="peer sr-only" @checked(($usuario->theme ?? 'auto') === $valor)>
                            <span class="flex min-h-[64px] flex-col items-center justify-center gap-1 rounded-2xl border-[1.5px] border-transparent bg-soft text-sm text-ink transition-colors lg:text-[13px] xl:text-sm peer-checked:border-azul peer-checked:font-medium peer-checked:text-azul peer-focus-visible:ring-2 peer-focus-visible:ring-azul">
                                <x-dynamic-component :component="'lucide-' . $icono" class="h-5 w-5" />
                                {{ $texto }}
                            </span>
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <div>
                <label for="ajustes-frase" class="mb-1.5 block text-sm text-muted">Frase del día <span class="font-normal text-muted">(opcional)</span></label>
                <textarea id="ajustes-frase" name="daily_tip" maxlength="255" rows="2" class="v-campo" placeholder="Ej. Hoy no es perfecto, es constante.">{{ old('daily_tip', $usuario->daily_tip) }}</textarea>
                <p class="mt-1 text-[13px] text-muted">Sale al pie de tu rutina y en Hoy.</p>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3">
                @if (Route::has('perfil.index'))
                    <a href="{{ route('perfil.index') }}" class="v-liga">Cambiar contraseña y datos de la cuenta</a>
                @endif
                <button type="submit" class="v-btn-principal min-h-[48px]">Guardar ajustes</button>
            </div>
        </form>

        {{-- ===== Categorías ===== --}}
        @if ($categorias !== null)
            <section id="categorias" class="v-tarjeta max-lg:order-5 space-y-5" aria-label="Categorías"
                x-data="{
                    cat: { id: null, type: 'expense', name: '', icon: '', color: '#8A94A6' },
                    nueva(tipo) { this.cat = { id: null, type: tipo, name: '', icon: '', color: '#8A94A6' }; window.abrirHoja('categoria'); },
                    editar(c) { this.cat = { ...c }; window.abrirHoja('categoria'); },
                }">
                <div class="flex items-center justify-between gap-2">
                    <span class="v-etiqueta">Categorías</span>
                </div>

                @foreach (Category::TIPOS as $tipo => $nombreTipo)
                    @php
                        $lista = $categorias->get($tipo, collect());
                        $activas = $lista->whereNull('archived_at');
                        $archivadas = $lista->whereNotNull('archived_at');
                    @endphp
                    <div>
                        <div class="mb-2 flex items-center justify-between gap-2">
                            <h3 class="m-0 text-[15px] font-medium text-ink">De {{ mb_strtolower($nombreTipo) }}</h3>
                            <button type="button" @click="nueva(@js($tipo))" class="v-btn-suave !min-h-[40px] !px-3 !text-sm">
                                <x-lucide-plus class="h-4 w-4" /> Agregar
                            </button>
                        </div>
                        <ul class="grid gap-1 sm:grid-cols-2">
                            @foreach ($activas as $c)
                                <li>
                                    <button type="button" @click="editar(@js($c->only('id', 'type', 'name', 'icon', 'color')))"
                                        class="flex min-h-[48px] w-full items-center gap-3 rounded-xl px-3 text-left hover:bg-soft/50">
                                        <span class="flex h-9 w-9 items-center justify-center rounded-lg text-lg" style="background-color: {{ $c->color ?? '#8A94A6' }}22">{{ $c->icon ?? '•' }}</span>
                                        <span class="flex-1 truncate text-[15px] text-ink">{{ $c->name }}</span>
                                        <x-lucide-pencil class="h-4 w-4 text-muted" />
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                        @if ($archivadas->isNotEmpty())
                            <details class="mt-2">
                                <summary class="cursor-pointer text-[13px] text-muted">Archivadas ({{ $archivadas->count() }})</summary>
                                <ul class="mt-1 space-y-1">
                                    @foreach ($archivadas as $c)
                                        <li class="flex min-h-[44px] items-center gap-3 px-3">
                                            <span class="text-lg opacity-60">{{ $c->icon ?? '•' }}</span>
                                            <span class="flex-1 truncate text-sm text-muted">{{ $c->name }}</span>
                                            <form method="POST" action="{{ route('ajustes.categorias.archive', $c) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="v-liga">Activar</button>
                                            </form>
                                        </li>
                                    @endforeach
                                </ul>
                            </details>
                        @endif
                    </div>
                @endforeach

                <x-bottom-sheet nombre="categoria">
                    <div class="flex items-center justify-between gap-3 pb-4 lg:pt-6">
                        <h2 class="text-xl font-semibold leading-tight tracking-[-0.02em] text-ink" x-text="cat.id ? 'Editar categoría' : (cat.type === 'expense' ? 'Nueva categoría de gasto' : 'Nueva categoría de ingreso')"></h2>
                        <button type="button" data-cerrar-hoja class="flex h-9 w-9 items-center justify-center rounded-full bg-soft text-muted hover:text-ink">
                            <x-lucide-x class="h-[18px] w-[18px]" /><span class="sr-only">Cerrar</span>
                        </button>
                    </div>
                    <form method="POST" :action="cat.id ? @js(url('/ajustes/categorias')) + '/' + cat.id : @js(route('ajustes.categorias.store'))" class="space-y-4">
                        @csrf
                        <input type="hidden" name="_method" :value="cat.id ? 'PUT' : 'POST'">
                        <input type="hidden" name="type" :value="cat.type" :disabled="!!cat.id">

                        <div class="grid grid-cols-[88px_minmax(0,1fr)] gap-3">
                            <div>
                                <label for="categoria-icono" class="mb-1.5 block text-sm text-muted">Ícono</label>
                                <input id="categoria-icono" name="icon" x-model="cat.icon" maxlength="16" class="v-campo text-center text-xl" placeholder="🙂">
                            </div>
                            <div>
                                <label for="categoria-nombre" class="mb-1.5 block text-sm text-muted">Nombre</label>
                                <input id="categoria-nombre" name="name" x-model="cat.name" maxlength="50" required class="v-campo" placeholder="Ej. Mascotas">
                            </div>
                        </div>
                        <p class="-mt-2 text-[13px] text-muted">Para el ícono usa un emoji (en el celular, desde el teclado).</p>

                        <fieldset>
                            <legend class="mb-1.5 block text-sm text-muted">Color</legend>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($colores as $color)
                                    <label class="cursor-pointer">
                                        <input type="radio" name="color" value="{{ $color }}" x-model="cat.color" class="peer sr-only">
                                        <span class="block h-10 w-10 rounded-full ring-offset-2 ring-offset-surface peer-checked:ring-2 peer-checked:ring-azul peer-focus-visible:ring-2 peer-focus-visible:ring-azul" style="background-color: {{ $color }}"></span>
                                        <span class="sr-only">{{ $color }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>

                        <div class="flex items-center gap-2">
                            <button type="submit" x-show="cat.id" form="categoria-archivar" class="min-h-[48px] rounded-full px-4 text-[15px] text-loss hover:bg-loss/10">Archivar</button>
                            <button type="submit" class="v-btn-principal ml-auto min-h-[48px]">Guardar</button>
                        </div>
                    </form>
                    <form id="categoria-archivar" method="POST" :action="@js(url('/ajustes/categorias')) + '/' + cat.id + '/archive'" class="hidden">
                        @csrf
                        @method('PATCH')
                    </form>
                </x-bottom-sheet>
            </section>
        @endif
        </div>

        <div class="max-lg:contents lg:flex lg:min-w-0 lg:flex-col lg:gap-5">
        {{-- ===== Tu cuenta ===== --}}
        <section class="max-lg:order-1 v-tarjeta flex items-center gap-3.5" aria-label="Tu cuenta">
            <span class="grid h-14 w-14 shrink-0 place-items-center rounded-full bg-boton text-[22px] font-semibold text-white">{{ mb_strtoupper(mb_substr($usuario->name, 0, 1)) }}</span>
            <span class="min-w-0 flex-1">
                <span class="block truncate text-[19px] font-semibold text-ink">{{ $usuario->name }}</span>
                <span class="block truncate text-[15px] text-muted">{{ $usuario->email }}</span>
            </span>
        </section>

        {{-- ===== Entrar con huella ===== --}}
        <section class="v-tarjeta max-lg:order-3 space-y-4" aria-label="Entrar con huella"
            x-data="huellaAjustes(@js($llaves), @js(['opciones' => route('ajustes.huella.opciones'), 'guardar' => route('ajustes.huella.store'), 'base' => url('/ajustes/huella')]))">
            <span class="v-etiqueta">Entrar con huella</span>
            <p class="m-0 text-[15px] text-muted">Activa la huella en tu celular y en el login solo pones el dedo. La huella nunca sale de tu celular: Vitae solo guarda una llave pública.</p>

            <ul class="m-0 list-none divide-y divide-linea p-0" x-show="llaves.length">
                <template x-for="l in llaves" :key="l.id">
                    <li class="flex min-h-[56px] items-center gap-3 py-2">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-soft text-ink"><x-lucide-fingerprint class="h-5 w-5" /></span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-[15px] text-ink" x-text="l.nombre"></span>
                            <span class="block text-[13px] text-muted" x-text="l.usada ? 'Último uso: ' + fecha(l.usada) : 'Activada el ' + fecha(l.creada)"></span>
                        </span>
                        <button type="button" class="min-h-[40px] rounded-full px-3 text-[15px] text-loss hover:bg-loss/10" @click="quitar(l)">Quitar</button>
                    </li>
                </template>
            </ul>

            <p x-show="error" x-text="error" role="alert" class="m-0 text-sm text-loss"></p>
            <template x-if="disponible === false">
                <p class="m-0 text-[13px] text-muted">Este equipo no tiene huella o rostro configurado. Actívala desde tu celular.</p>
            </template>
            <button type="button" x-show="disponible" @click="activar()" :disabled="activando" class="v-btn-secundario min-h-[48px]">
                <x-lucide-fingerprint class="h-5 w-5" /> <span x-text="activando ? 'Esperando tu huella…' : 'Activar en este celular'"></span>
            </button>
        </section>

        {{-- ===== Avisos (notificaciones push) ===== --}}
        <section class="v-tarjeta max-lg:order-4 space-y-4" aria-label="Avisos" id="avisos"
            x-data="avisosAjustes(@js($avisos + ['rutas' => ['suscribir' => route('avisos.suscribir'), 'desuscribir' => route('avisos.desuscribir'), 'probar' => route('avisos.probar'), 'ajustes' => route('ajustes.avisos')]]))">
            <span class="v-etiqueta">Avisos</span>
            <p class="m-0 text-[15px] text-muted">Vitae te avisa en el celular lo que toca. También los ves en la campana de Hoy, aunque no actives las notificaciones.</p>

            @if (! $avisos['publica'])
                <p class="m-0 text-[13px] text-muted">Las notificaciones todavía no están configuradas en este servidor.</p>
            @else
                <template x-if="!soporte">
                    <p class="m-0 text-[13px] text-muted">Este navegador no recibe notificaciones. Instala Vitae en tu celular (Agregar a pantalla de inicio) y actívalas desde ahí.</p>
                </template>
                <template x-if="soporte && permiso === 'denied'">
                    <p class="m-0 text-[13px] text-loss">Bloqueaste las notificaciones de Vitae. Para recibirlas, permítelas en los ajustes del celular (Notificaciones › Vitae).</p>
                </template>
                <div class="flex flex-wrap gap-2" x-show="soporte && permiso !== 'denied'">
                    <button type="button" x-show="!activo" @click="activar()" :disabled="ocupado" class="v-btn-secundario min-h-[48px]">
                        <x-lucide-bell-ring class="h-5 w-5" /> Activar en este celular
                    </button>
                    <template x-if="activo">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="flex items-center gap-1.5 text-[15px] text-gain"><x-lucide-check class="h-4 w-4" /> Activados en este celular</span>
                            <button type="button" @click="probar()" :disabled="ocupado" class="v-btn-suave min-h-[40px]">Mandar una de prueba</button>
                            <button type="button" @click="quitar()" :disabled="ocupado" class="min-h-[40px] rounded-full px-3 text-[15px] text-loss hover:bg-loss/10">Quitar</button>
                        </div>
                    </template>
                </div>
                <p class="m-0 text-[13px] text-muted" x-show="celulares" x-text="celulares === 1 ? 'Los recibes en 1 celular o navegador.' : 'Los recibes en ' + celulares + ' celulares o navegadores.'"></p>
            @endif

            @if ($avisos['tipos'])
                <ul class="m-0 list-none divide-y divide-linea p-0">
                    @foreach (['tareas' => ['Pendientes de hoy', 'Los de hoy y los atrasados, en la mañana.'], 'pagos' => ['Pagos de tarjeta', 'Cuando faltan 3 días o menos para pagar.'], 'fijos' => ['Gastos fijos', 'El día que toca pagarlos (y si se atrasan).'], 'rutina' => ['Rutina', 'En la noche, si te faltan pasos del día.']] as $tipo => [$texto, $ayuda])
                        @if (in_array($tipo, $avisos['tipos'], true))
                            <li class="flex min-h-[56px] items-center gap-3 py-2">
                                <label for="aviso-{{ $tipo }}" class="min-w-0 flex-1 cursor-pointer">
                                    <span class="block text-[15px] text-ink">{{ $texto }}</span>
                                    <span class="block text-[13px] text-muted">{{ $ayuda }}</span>
                                </label>
                                <input id="aviso-{{ $tipo }}" type="checkbox" x-model="a.{{ $tipo }}" @change="guardar()" class="h-6 w-6 shrink-0 rounded-md border-borde text-boton focus:ring-azul">
                            </li>
                        @endif
                    @endforeach
                </ul>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="aviso-hora" class="mb-1.5 block text-sm text-muted">Resumen de la mañana</label>
                        <input id="aviso-hora" type="time" x-model="a.hora" @change="guardar()" class="v-campo cifra">
                    </div>
                    @if (in_array('rutina', $avisos['tipos'], true))
                        <div>
                            <label for="aviso-hora-rutina" class="mb-1.5 block text-sm text-muted">Recordar la rutina</label>
                            <input id="aviso-hora-rutina" type="time" x-model="a.hora_rutina" @change="guardar()" class="v-campo cifra">
                        </div>
                    @endif
                </div>
            @endif
        </section>

        {{-- ===== Cerrar sesión ===== --}}
        <form method="POST" action="{{ route('logout') }}" class="m-0 max-lg:order-6">
            @csrf
            <button type="submit" class="v-tarjeta flex w-full items-center justify-center gap-2 !py-3.5 text-[17px] font-medium text-loss hover:bg-loss/5">
                <x-lucide-log-out class="h-5 w-5" /> Cerrar sesión
            </button>
        </form>
        </div>
    </div>
</x-vitae-layout>
