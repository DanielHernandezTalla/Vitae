{{--
    Campos de una actividad (Mi semana y semana tipo). $id: prefijo de los ids; $dia: 'date' (una semana, elige de
    `dias`) o 'day_of_week' (plantilla, elige de `dias` con iso). Usa `form`, `filas`, `etiquetas` y `dias` del x-data.
--}}
<div class="space-y-5">
    <div>
        <label for="{{ $id }}-titulo" class="mb-1.5 block text-sm font-bold text-ink">Actividad</label>
        <input id="{{ $id }}-titulo" x-model="form.title" maxlength="100" required class="v-campo" placeholder="Ej. Gym, Novia desde las 19:00">
    </div>

    <div class="grid grid-cols-2 gap-3">
        <div>
            <label for="{{ $id }}-inicio" class="mb-1.5 block text-sm font-bold text-ink">Inicio <span class="font-normal text-muted">(opcional)</span></label>
            <input id="{{ $id }}-inicio" type="time" x-model="form.start_time" class="v-campo">
        </div>
        <div>
            <label for="{{ $id }}-fin" class="mb-1.5 block text-sm font-bold text-ink">Fin <span class="font-normal text-muted">(opcional)</span></label>
            <input id="{{ $id }}-fin" type="time" x-model="form.end_time" class="v-campo">
        </div>
    </div>

    <div>
        <span class="mb-1.5 block text-sm font-bold text-ink">Día</span>
        <div class="flex gap-1.5">
            <template x-for="d in dias" :key="d.iso">
                <button type="button" :aria-label="d.largo ?? d.nombre"
                    @if ($dia === 'date')
                        @click="form.date = d.fecha" :aria-pressed="form.date === d.fecha"
                        :class="form.date === d.fecha ? 'border-ink bg-ink text-surface' : 'border-soft text-muted'"
                    @else
                        @click="form.day_of_week = d.iso" :aria-pressed="form.day_of_week === d.iso"
                        :class="form.day_of_week === d.iso ? 'border-ink bg-ink text-surface' : 'border-soft text-muted'"
                    @endif
                    class="flex h-11 flex-1 items-center justify-center rounded-full border text-sm font-extrabold transition-colors" x-text="d.inicial"></button>
            </template>
        </div>
    </div>

    <div>
        <label for="{{ $id }}-fila" class="mb-1.5 block text-sm font-bold text-ink">Fila</label>
        <select id="{{ $id }}-fila" x-model.number="form.schedule_row_id" class="v-campo">
            <template x-for="f in filas" :key="f.id">
                <option :value="f.id" x-text="f.name" :selected="f.id === form.schedule_row_id"></option>
            </template>
        </select>
    </div>

    <div>
        <span class="mb-1.5 block text-sm font-bold text-ink">Etiqueta</span>
        <div class="flex flex-wrap gap-2">
            <button type="button" @click="form.schedule_tag_id = null" :aria-pressed="form.schedule_tag_id === null"
                class="min-h-[40px] rounded-full border px-3 text-sm font-semibold"
                :class="form.schedule_tag_id === null ? 'border-ink text-ink' : 'border-soft text-muted'">Sin etiqueta</button>
            <template x-for="t in etiquetas" :key="t.id">
                <button type="button" @click="form.schedule_tag_id = t.id" :aria-pressed="form.schedule_tag_id === t.id"
                    class="inline-flex min-h-[40px] items-center gap-2 rounded-full border px-3 text-sm font-semibold text-ink"
                    :style="`background: ${fondoDe(t.id)}`" :class="form.schedule_tag_id === t.id ? 'border-ink ring-1 ring-ink' : 'border-transparent'">
                    <span class="h-2.5 w-2.5 rounded-full" :style="`background: ${t.color}`"></span>
                    <span x-text="t.name"></span>
                </button>
            </template>
        </div>
    </div>
</div>
