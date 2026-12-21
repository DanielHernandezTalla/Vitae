{{--
    Hoja de captura de dinero: Gasto / Ingreso / Transferencia (también pagar la tarjeta o abonar al crédito).
    Vive en el layout para abrirse desde cualquier pantalla:
        window.dispatchEvent(new CustomEvent('finanzas:capturar', { detail: { tipo: 'expense', cuenta: 3 } }))
        detail.movimiento = un movimiento de Cuentas::movimiento() para editarlo.
    Las cuentas y categorías se piden al abrirla (GET /finanzas/captura). Recuerda la última cuenta usada.
    Lógica: resources/js/vitae/finanzas.js (capturaDinero).
    Celular: el monto se ve grande y se escribe con un teclado propio fijo abajo (sin abrir el del sistema); las
    categorías van en dos filas con scroll horizontal. El teclado se esconde mientras escribes la nota u otro campo.
--}}
@if (auth()->user()?->can('finanzas') && Route::has('finanzas.captura'))
    <div x-data="capturaDinero(@js(['catalogo' => route('finanzas.captura'), 'movimientos' => url('/finanzas/movimientos'), 'transferencias' => url('/finanzas/transferencias')]))"
        @finanzas:capturar.window="abrir($event.detail || {})">
        <x-bottom-sheet nombre="captura-dinero">
            <form @submit.prevent="guardar()" class="space-y-4 pt-1 lg:pt-6" novalidate
                @focusin="escribiendo = $event.target.matches('input:not([type=date]), textarea')" @focusout="escribiendo = false">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-xl font-semibold leading-tight tracking-[-0.02em] text-ink" x-text="titulo"></h2>
                    <button type="button" data-cerrar-hoja class="flex h-11 w-11 items-center justify-center rounded-xl text-muted hover:bg-soft/60 hover:text-ink">
                        <x-lucide-x class="h-5 w-5" /><span class="sr-only">Cerrar</span>
                    </button>
                </div>

                {{-- Gasto / Ingreso / Transferencia (al editar no se cambia el tipo) --}}
                <div x-show="!editando" class="grid grid-cols-3 gap-1 rounded-2xl bg-soft/70 p-1" role="radiogroup" aria-label="Tipo de movimiento">
                    <template x-for="[clave, texto] in [['expense', 'Gasto'], ['income', 'Ingreso'], ['transfer', 'Transferencia']]" :key="clave">
                        <button type="button" role="radio" :aria-checked="tipo === clave" @click="cambiarTipo(clave)"
                            :class="tipo === clave ? 'bg-surface text-ink shadow-sm' : 'text-muted hover:text-ink'"
                            class="min-h-[44px] rounded-xl px-2 text-sm font-bold transition-colors" x-text="texto"></button>
                    </template>
                </div>

                <template x-if="!cargado">
                    <p class="py-8 text-center text-sm text-muted" x-text="errorCarga || 'Cargando tus cuentas…'"></p>
                </template>

                <template x-if="cargado && !catalogo.cuentas.length">
                    <div class="space-y-3 py-4 text-center">
                        <p class="text-sm text-muted">Primero agrega una cuenta (tu efectivo, tu banco o tu tarjeta).</p>
                        <a href="{{ route('finanzas.cuentas', ['nueva' => 1]) }}" class="v-btn-principal inline-flex">Agregar cuenta</a>
                    </div>
                </template>

                <div x-show="cargado && catalogo.cuentas.length" class="space-y-4">
                    {{-- Monto: en celular, grande y con el teclado propio --}}
                    <div class="py-1 text-center lg:hidden" aria-live="polite">
                        <span class="v-secundario block" x-text="tipo === 'transfer' && destinoEsDeuda ? 'Cuánto pagaste' : 'Monto'"></span>
                        <span class="cifra block text-[46px] font-semibold leading-tight tracking-tight" :class="form.amount ? 'text-ink' : 'text-muted'" x-text="montoVisible"></span>
                    </div>
                    <div class="max-lg:hidden">
                        <label for="captura-monto" class="mb-1.5 block text-sm font-bold text-ink" x-text="tipo === 'transfer' && destinoEsDeuda ? 'Cuánto pagaste' : 'Monto'"></label>
                        <div class="flex items-center gap-2 rounded-2xl bg-soft px-4 focus-within:ring-2 focus-within:ring-azul">
                            <span class="text-3xl font-semibold text-muted">$</span>
                            <input id="captura-monto" x-ref="monto" x-model="form.amount" inputmode="decimal" autocomplete="off" placeholder="0.00"
                                class="cifra min-h-[64px] w-full border-0 bg-transparent p-0 text-[34px] font-bold text-ink shadow-none outline-none focus:shadow-none focus:outline-none focus:ring-0">
                        </div>
                    </div>

                    {{-- Ingreso de una de tus fuentes: llena cuenta, categoría y monto, y luego propone el reparto --}}
                    <div x-show="tipo === 'income' && !editando && catalogo.fuentes?.length">
                        <span class="mb-1.5 block text-sm font-bold text-ink">Es de</span>
                        <div class="flex gap-2 overflow-x-auto max-lg:-mx-5 max-lg:px-5 [scrollbar-width:none]" role="radiogroup" aria-label="De dónde viene">
                            <template x-for="f in [...(catalogo.fuentes ?? []), { id: null, name: 'Otro' }]" :key="f.id ?? 'otro'">
                                <button type="button" role="radio" :aria-checked="form.income_source_id === f.id" @click="elegirFuente(f)"
                                    :class="form.income_source_id === f.id ? 'border-ink bg-ink text-canvas' : 'border-soft text-ink hover:bg-soft/50'"
                                    class="min-h-[40px] shrink-0 whitespace-nowrap rounded-full border px-4 text-sm font-semibold transition-colors" x-text="f.name"></button>
                            </template>
                        </div>
                    </div>

                    {{-- Cuenta(s) --}}
                    <div class="grid gap-3" :class="tipo === 'transfer' ? 'grid-cols-2' : ''">
                        <div>
                            <label for="captura-cuenta" class="mb-1.5 block text-sm font-bold text-ink" x-text="tipo === 'transfer' ? 'De' : (tipo === 'income' ? 'Entra a' : 'Pagado con')"></label>
                            <select id="captura-cuenta" x-model.number="form.account_id" class="v-campo">
                                <template x-for="c in catalogo.cuentas" :key="c.id">
                                    <option :value="c.id" x-text="c.name" :selected="c.id === form.account_id"></option>
                                </template>
                            </select>
                        </div>
                        <div x-show="tipo === 'transfer'">
                            <label for="captura-destino" class="mb-1.5 block text-sm font-bold text-ink">A</label>
                            <select id="captura-destino" x-model.number="form.to_account_id" class="v-campo">
                                <template x-for="c in catalogo.cuentas.filter(c => c.id !== form.account_id)" :key="c.id">
                                    <option :value="c.id" x-text="c.name" :selected="c.id === form.to_account_id"></option>
                                </template>
                            </select>
                        </div>
                    </div>

                    {{-- Intereses de un pago de tarjeta o crédito --}}
                    {{-- En un crédito se pueden sacar con lo que el banco dice que debes después del pago --}}
                    <div x-show="tipo === 'transfer' && destinoEsDeuda" class="space-y-2">
                        <div x-show="destinoEsCredito" class="grid grid-cols-2 gap-1 rounded-xl bg-soft/60 p-1" role="radiogroup" aria-label="Cómo separar los intereses">
                            <button type="button" role="radio" :aria-checked="separarCon === 'saldo'" @click="separarCon = 'saldo'"
                                :class="separarCon === 'saldo' ? 'bg-surface text-ink shadow-sm' : 'text-muted'"
                                class="min-h-[40px] rounded-lg text-sm font-bold">Lo que debes ahora</button>
                            <button type="button" role="radio" :aria-checked="separarCon === 'intereses'" @click="separarCon = 'intereses'"
                                :class="separarCon === 'intereses' ? 'bg-surface text-ink shadow-sm' : 'text-muted'"
                                class="min-h-[40px] rounded-lg text-sm font-bold">Intereses</button>
                        </div>
                        <div x-show="conSaldoDelBanco">
                            <label for="captura-debe" class="mb-1.5 block text-sm font-bold text-ink">Lo que debes después del pago</label>
                            <input id="captura-debe" x-model="form.debt_after" inputmode="decimal" autocomplete="off" placeholder="Lo que dice el banco" class="v-campo cifra">
                            <p class="mt-1 text-xs" :class="separacion?.error ? 'font-semibold text-loss' : 'text-muted'">
                                <template x-if="separacion && !separacion.error">
                                    <span>Capital <strong class="cifra text-ink" x-text="separacion.capital"></strong> · intereses <strong class="cifra text-ink" x-text="separacion.interes"></strong></span>
                                </template>
                                <template x-if="separacion?.error">
                                    <span>Con ese saldo no cuadra el pago: revisa los dos montos.</span>
                                </template>
                                <template x-if="!separacion">
                                    <span>Lo que dice el banco que debes ya con este pago. Con eso se calcula cuánto fue a capital y cuánto a intereses.</span>
                                </template>
                            </p>
                        </div>
                        <div x-show="!conSaldoDelBanco">
                            <label for="captura-intereses" class="mb-1.5 block text-sm font-bold text-ink">De eso, intereses <span class="font-normal text-muted">(opcional)</span></label>
                            <input id="captura-intereses" x-model="form.interest" inputmode="decimal" autocomplete="off" placeholder="0.00" class="v-campo cifra">
                            <p class="mt-1 text-xs text-muted">Los intereses cuentan como gasto; el resto baja tu deuda.</p>
                        </div>
                    </div>

                    {{-- Categoría: toques grandes con su ícono --}}
                    <div x-show="conCategoria">
                        <span class="mb-1.5 block text-sm font-bold text-ink">Categoría</span>
                        <div class="grid gap-2 lg:grid-cols-4 max-lg:-mx-5 max-lg:auto-cols-[78px] max-lg:grid-flow-col max-lg:grid-rows-2 max-lg:overflow-x-auto max-lg:px-5 max-lg:[scrollbar-width:none]" role="radiogroup" aria-label="Categoría">
                            <template x-for="c in categorias" :key="c.id">
                                <button type="button" role="radio" :aria-checked="form.category_id === c.id" @click="form.category_id = c.id"
                                    :class="form.category_id === c.id ? 'border-ink bg-ink text-canvas' : 'border-soft text-ink hover:bg-soft/50'"
                                    class="flex min-h-[64px] flex-col items-center justify-center gap-0.5 rounded-2xl border px-1 py-2 text-center transition-colors">
                                    <span class="text-xl leading-none" x-text="c.icon || '•'" aria-hidden="true"></span>
                                    <span class="line-clamp-1 text-xs font-semibold" x-text="c.name"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    {{-- Fecha y nota --}}
                    <div class="grid grid-cols-[150px_minmax(0,1fr)] gap-3">
                        <div>
                            <label for="captura-fecha" class="mb-1.5 block text-sm font-bold text-ink">Fecha</label>
                            <input id="captura-fecha" type="date" x-model="form.occurred_on" :max="catalogo.hoy" class="v-campo">
                        </div>
                        <div>
                            <label for="captura-nota" class="mb-1.5 block text-sm font-bold text-ink">Nota <span class="font-normal text-muted">(opcional)</span></label>
                            <input id="captura-nota" x-model="form.note" maxlength="255" class="v-campo" placeholder="Ej. Café con Ana">
                        </div>
                    </div>

                    {{-- Celular: teclado y Guardar fijos abajo de la hoja --}}
                    <div class="space-y-3 max-lg:sticky max-lg:bottom-0 max-lg:-mx-5 max-lg:bg-surface max-lg:px-5 max-lg:pt-2">
                    <p x-show="error" x-text="error" class="rounded-xl bg-loss/10 px-3 py-2 text-sm font-semibold text-loss" role="alert"></p>

                    <div class="grid grid-cols-3 gap-1.5 lg:hidden" x-show="!escribiendo" role="group" aria-label="Teclado del monto">
                        <template x-for="k in ['1', '2', '3', '4', '5', '6', '7', '8', '9', '.', '0', 'borrar']" :key="k">
                            <button type="button" @click="tecla(k)" :aria-label="k === 'borrar' ? 'Borrar un dígito' : (k === '.' ? 'Punto decimal' : k)"
                                class="cifra flex h-12 items-center justify-center rounded-[14px] bg-soft text-[24px] text-ink transition-colors active:bg-borde/60 dark:bg-[#2C2C2E]">
                                <span x-show="k !== 'borrar'" x-text="k"></span>
                                <x-lucide-delete x-show="k === 'borrar'" class="h-6 w-6" />
                            </button>
                        </template>
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="button" x-show="editando" @click="borrar()" :disabled="guardando"
                            :class="confirmarBorrar ? 'bg-loss text-white' : 'text-loss hover:bg-loss/10'"
                            class="min-h-[48px] rounded-xl px-4 text-sm font-bold transition-colors"
                            x-text="confirmarBorrar ? '¿Borrar?' : 'Borrar'"></button>
                        <button type="submit" class="v-btn-principal ml-auto min-h-[48px] flex-1 justify-center sm:flex-none" :disabled="guardando">
                            <span x-text="guardando ? 'Guardando…' : 'Guardar'"></span>
                        </button>
                    </div>
                    </div>
                </div>
            </form>
        </x-bottom-sheet>
    </div>
@endif
