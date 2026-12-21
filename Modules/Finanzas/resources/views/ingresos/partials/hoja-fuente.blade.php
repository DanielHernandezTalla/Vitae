{{--
    Hoja de una fuente de ingreso (agregar o editar): nombre, a qué cuenta entra, categoría, cada cuándo y cuánto llega
    normalmente. Formulario POST/PUT con redirect. Abrir con window.dispatchEvent(new CustomEvent('ingresos:fuente',
    { detail: { ...datos } })) o sin detalle para una nueva. Recibe $catalogo (cuentas y categorías de ingreso).
--}}
@php use Modules\Finanzas\Entities\IncomeSource; @endphp
<div x-data="{
        f: null,
        abrir(d) {
            this.f = Object.assign({ id: null, name: '', account_id: @js($catalogo['cuentas'][0]['id'] ?? null), category_id: @js($catalogo['categorias'][0]['id'] ?? null), frequency: 'fortnight', amount: '' }, d || {});
            window.abrirHoja('fuente');
        },
    }" @ingresos:fuente.window="abrir($event.detail)">
    <x-bottom-sheet nombre="fuente" titulo="Ingreso">
        <template x-if="f">
            <div class="space-y-4">
                <form method="POST" :action="f.id ? '{{ url('/finanzas/ingresos') }}/' + f.id : '{{ route('finanzas.ingresos.store') }}'" class="space-y-4">
                    @csrf
                    <template x-if="f.id"><input type="hidden" name="_method" value="PUT"></template>
                    <h2 class="m-0 text-center text-[17px] font-semibold" x-text="f.id ? 'Editar ' + f.name : 'Agregar ingreso'"></h2>

                    @if (! $catalogo['cuentas'] || ! $catalogo['categorias'])
                        <p class="v-secundario m-0 text-center">
                            {{ ! $catalogo['cuentas'] ? 'Primero agrega la cuenta donde te llega (efectivo o banco).' : 'Primero agrega una categoría de ingreso en Ajustes.' }}
                        </p>
                    @else
                        <div>
                            <label for="fuente-nombre" class="mb-1.5 block text-sm font-bold text-ink">¿De dónde te llega?</label>
                            <input id="fuente-nombre" name="name" x-model="f.name" maxlength="60" required class="v-campo" placeholder="Ej. Nómina">
                        </div>
                        <div class="v-selector" role="radiogroup" aria-label="Cada cuándo">
                            @foreach (IncomeSource::FRECUENCIAS as $clave => $texto)
                                <button type="button" role="radio" :aria-checked="f.frequency === '{{ $clave }}'" :aria-selected="f.frequency === '{{ $clave }}'" @click="f.frequency = '{{ $clave }}'">{{ $texto }}</button>
                            @endforeach
                        </div>
                        <input type="hidden" name="frequency" :value="f.frequency">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="fuente-cuenta" class="mb-1.5 block text-sm font-bold text-ink">Entra a</label>
                                <select id="fuente-cuenta" name="account_id" x-model.number="f.account_id" class="v-campo">
                                    @foreach ($catalogo['cuentas'] as $c)
                                        <option value="{{ $c['id'] }}">{{ $c['nombre'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="fuente-categoria" class="mb-1.5 block text-sm font-bold text-ink">Categoría</label>
                                <select id="fuente-categoria" name="category_id" x-model.number="f.category_id" class="v-campo">
                                    @foreach ($catalogo['categorias'] as $c)
                                        <option value="{{ $c['id'] }}">{{ $c['nombre'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div>
                            <label for="fuente-monto" class="mb-1.5 block text-sm font-bold text-ink">Cuánto te llega normalmente <span class="font-normal text-muted">(opcional)</span></label>
                            <input id="fuente-monto" name="amount" x-model="f.amount" inputmode="decimal" class="v-campo cifra" placeholder="0.00">
                            <p class="m-0 mt-1.5 text-[13px] text-muted">Con esto calculo el reparto de ejemplo y lo pongo al anotarlo. Si un día llega otra cantidad, la cambias.</p>
                        </div>
                        <button type="submit" class="v-btn-principal w-full" x-text="f.id ? 'Guardar' : 'Agregar'"></button>
                    @endif
                </form>
                <template x-if="f.id">
                    <form method="POST" :action="'{{ url('/finanzas/ingresos') }}/' + f.id" class="text-center" x-data="{ seguro: false }"
                        @submit="if (!seguro) { $event.preventDefault(); seguro = true; setTimeout(() => (seguro = false), 4000) }">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="v-liga !text-loss" x-text="seguro ? 'Toca otra vez para quitarlo' : 'Quitar este ingreso'"></button>
                    </form>
                </template>
            </div>
        </template>
    </x-bottom-sheet>
</div>
