{{--
    Hoja para agregar o editar una meta. Se abre con window.dispatchEvent(new CustomEvent('metas:editar', { detail }))
    (sin detail = nueva). Funciona sin JS (POST / PUT con redirect). Recibe $opciones (apartados y pasos de la rutina
    que se pueden ligar: vacíos sin el permiso de Finanzas o de Rutina).
--}}
@php
    use Modules\Metas\Entities\Goal;

    $iconos = ['🎯', '📚', '🏋️', '🏖️', '✈️', '💰', '🏃', '🧘', '🎸', '🏠', '🚗', '❤️'];
    $tipos = ['count' => 'A mano', 'steps' => 'Pasos', 'pocket' => 'Apartado', 'habit' => 'Rutina'];
    if (! $opciones['apartados']) {
        unset($tipos['pocket']);
    }
    if (! $opciones['habitos']) {
        unset($tipos['habit']);
    }
    $ayuda = [
        'count' => 'Tú le sumas cada vez que avances (un libro, una carrera…).',
        'steps' => 'Avanza conforme palomeas sus pasos.',
        'pocket' => 'Avanza sola con lo que lleves en el apartado.',
        'habit' => 'Avanza sola con los días que marques ese paso en tu rutina, desde hoy.',
    ];
@endphp
<div x-data="{
        f: null,
        abrir(d) {
            this.f = Object.assign({ id: null, name: '', icon: '🎯', kind: 'count', target: '', amount: '', pocket_id: @js($opciones['apartados'][0]['id'] ?? null), habit_id: @js($opciones['habitos'][0]['id'] ?? null), due_on: '', pasos: '', seguro: false }, d || {});
            window.abrirHoja('meta');
        },
    }" @metas:editar.window="abrir($event.detail)">
    <x-bottom-sheet nombre="meta" titulo="Meta">
        <template x-if="f">
            <div class="space-y-4">
                <form method="POST" :action="f.id ? '{{ url('/metas') }}/' + f.id : '{{ route('metas.store') }}'" class="space-y-4">
                    @csrf
                    <template x-if="f.id"><input type="hidden" name="_method" value="PUT"></template>
                    <h2 class="m-0 text-center text-[17px] font-semibold" x-text="f.id ? 'Editar meta' : 'Nueva meta'"></h2>

                    <div>
                        <label for="meta-nombre" class="mb-1.5 block text-sm font-bold text-ink">¿Qué quieres lograr?</label>
                        <input id="meta-nombre" name="name" x-model="f.name" maxlength="80" required class="v-campo" placeholder="Ej. Leer 6 libros">
                    </div>

                    <div>
                        <span class="mb-1.5 block text-sm font-bold text-ink">Ícono</span>
                        <div class="flex flex-wrap gap-1.5" role="radiogroup" aria-label="Ícono">
                            @foreach ($iconos as $i)
                                <button type="button" role="radio" :aria-checked="f.icon === @js($i)" @click="f.icon = @js($i)"
                                    class="grid h-10 w-10 place-items-center rounded-full text-xl" :class="f.icon === @js($i) ? 'bg-azul/20 ring-2 ring-azul' : 'bg-soft/60'">{{ $i }}</button>
                            @endforeach
                        </div>
                        <input type="hidden" name="icon" :value="f.icon">
                    </div>

                    <div>
                        <span class="mb-1.5 block text-sm font-bold text-ink">¿Cómo la mides?</span>
                        <div class="v-selector" role="radiogroup" aria-label="Cómo la mides">
                            @foreach ($tipos as $clave => $texto)
                                <button type="button" role="radio" :aria-selected="f.kind === '{{ $clave }}'" :aria-checked="f.kind === '{{ $clave }}'" @click="f.kind = '{{ $clave }}'">{{ $texto }}</button>
                            @endforeach
                        </div>
                        <input type="hidden" name="kind" :value="f.kind">
                        <p class="m-0 mt-1.5 text-[13px] text-muted" x-text="@js($ayuda)[f.kind]"></p>
                    </div>

                    <template x-if="f.kind === 'count' || f.kind === 'habit'">
                        <div>
                            <label for="meta-objetivo" class="mb-1.5 block text-sm font-bold text-ink" x-text="f.kind === 'habit' ? '¿Cuántas veces?' : '¿A cuánto quieres llegar?'"></label>
                            <input id="meta-objetivo" name="target" x-model="f.target" type="number" min="1" max="100000" inputmode="numeric" required class="v-campo cifra" placeholder="Ej. 6">
                        </div>
                    </template>
                    @if ($opciones['habitos'])
                        <template x-if="f.kind === 'habit'">
                            <div>
                                <label for="meta-habito" class="mb-1.5 block text-sm font-bold text-ink">Paso de tu rutina</label>
                                <select id="meta-habito" name="habit_id" x-model.number="f.habit_id" class="v-campo">
                                    @foreach ($opciones['habitos'] as $h)
                                        <option value="{{ $h['id'] }}">{{ $h['nombre'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </template>
                    @endif
                    @if ($opciones['apartados'])
                        <template x-if="f.kind === 'pocket'">
                            <div class="space-y-4">
                                <div>
                                    <label for="meta-apartado" class="mb-1.5 block text-sm font-bold text-ink">Apartado</label>
                                    <select id="meta-apartado" name="pocket_id" x-model.number="f.pocket_id" class="v-campo">
                                        @foreach ($opciones['apartados'] as $a)
                                            <option value="{{ $a['id'] }}">{{ $a['nombre'] }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="meta-monto" class="mb-1.5 block text-sm font-bold text-ink">¿Cuánto quieres juntar?</label>
                                    <input id="meta-monto" name="amount" x-model="f.amount" inputmode="decimal" required class="v-campo cifra" placeholder="0.00">
                                </div>
                            </div>
                        </template>
                    @endif
                    <template x-if="f.kind === 'steps' && !f.id">
                        <div>
                            <label for="meta-pasos" class="mb-1.5 block text-sm font-bold text-ink">Pasos <span class="font-normal text-muted">(uno por renglón)</span></label>
                            <textarea id="meta-pasos" name="pasos" x-model="f.pasos" rows="4" class="v-campo resize-y" placeholder="Sacar cita&#10;Pagar derechos&#10;Ir con fotos"></textarea>
                        </div>
                    </template>

                    <div>
                        <label for="meta-cuando" class="mb-1.5 block text-sm font-bold text-ink">¿Para cuándo? <span class="font-normal text-muted">(opcional)</span></label>
                        <input id="meta-cuando" name="due_on" x-model="f.due_on" type="month" class="v-campo">
                    </div>
                    <p class="m-0 text-[13px] text-muted" x-show="f.id && f.kind !== @js('count')">Si cambias cómo se mide, el avance se cuenta de nuevo.</p>

                    <button type="submit" class="v-btn-principal w-full" x-text="f.id ? 'Guardar' : 'Agregar meta'"></button>
                </form>
                <template x-if="f.id">
                    <form method="POST" :action="'{{ url('/metas') }}/' + f.id" class="text-center"
                        @submit="if (!f.seguro) { $event.preventDefault(); f.seguro = true; setTimeout(() => (f.seguro = false), 4000) }">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="v-liga !text-loss" x-text="f.seguro ? 'Toca otra vez para quitarla' : 'Quitar esta meta'"></button>
                    </form>
                </template>
            </div>
        </template>
    </x-bottom-sheet>
</div>
