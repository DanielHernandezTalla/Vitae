{{--
    Campos de una tarea (crear o editar). $m = nombre del objeto de Alpine ("nueva" o "sel"); $id = prefijo de los ids.
    Los name="" permiten que el formulario funcione también sin JavaScript.
--}}
<div class="space-y-5">
    <div>
        <label for="{{ $id }}-titulo" class="mb-1.5 block text-sm font-bold text-ink">¿Qué tienes que hacer?</label>
        <input id="{{ $id }}-titulo" name="title" type="text" required maxlength="200" x-model="{{ $m }}.title"
            class="v-campo" placeholder="Ej. Pagar internet" autocomplete="off">
    </div>

    <div>
        <span class="mb-1.5 block text-sm font-bold text-ink">Fecha</span>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" @click="ponerFecha({{ $m }}, 'hoy')" :aria-pressed="{{ $m }}.due_date === hoy"
                :class="{{ $m }}.due_date === hoy ? 'border-ink bg-ink text-surface' : 'border-soft text-ink hover:bg-soft/50'"
                class="min-h-[40px] rounded-full border px-4 text-sm font-bold">Hoy</button>
            <button type="button" @click="ponerFecha({{ $m }}, 'manana')" :aria-pressed="{{ $m }}.due_date === manana"
                :class="{{ $m }}.due_date === manana ? 'border-ink bg-ink text-surface' : 'border-soft text-ink hover:bg-soft/50'"
                class="min-h-[40px] rounded-full border px-4 text-sm font-bold">Mañana</button>
            <button type="button" @click="ponerFecha({{ $m }}, null)" :aria-pressed="!{{ $m }}.due_date"
                :class="!{{ $m }}.due_date ? 'border-ink bg-ink text-surface' : 'border-soft text-ink hover:bg-soft/50'"
                class="min-h-[40px] rounded-full border px-4 text-sm font-bold">Sin fecha</button>
            <label class="sr-only" for="{{ $id }}-fecha">Elegir fecha</label>
            <input id="{{ $id }}-fecha" name="due_date" type="date" x-model="{{ $m }}.due_date"
                class="v-campo !w-auto !py-2 text-sm">
        </div>
    </div>

    <div>
        <label for="{{ $id }}-repetir" class="mb-1.5 block text-sm font-bold text-ink">Se repite</label>
        <select id="{{ $id }}-repetir" name="repeat" x-model="{{ $m }}.repeat" class="v-campo">
            <option value="">No se repite</option>
            @foreach (\Modules\Tareas\Services\Repeticion::OPCIONES as $valor => $texto)
                <option value="{{ $valor }}">{{ $texto }}</option>
            @endforeach
        </select>
        <p class="m-0 mt-1.5 text-[13px] text-muted" x-show="{{ $m }}.repeat" x-cloak>Al completarla aparece la siguiente con su nueva fecha.</p>
    </div>

    <div>
        <button type="button" @click="{{ $m }}.priority = {{ $m }}.priority ? 0 : 1" :aria-pressed="!!{{ $m }}.priority"
            class="flex min-h-[44px] w-full items-center gap-3 rounded-xl border px-3.5 text-left text-[15px] font-semibold"
            :class="{{ $m }}.priority ? 'border-gold bg-gold/15 text-ink' : 'border-soft text-ink hover:bg-soft/40'">
            <x-lucide-flag class="h-5 w-5" ::class="{{ $m }}.priority ? 'text-[#B07A16]' : 'text-muted'" />
            Prioridad alta
            <span class="ml-auto text-sm font-bold" :class="{{ $m }}.priority ? 'text-ink' : 'text-muted'" x-text="{{ $m }}.priority ? 'Sí' : 'No'"></span>
        </button>
        <input type="hidden" name="priority" :value="{{ $m }}.priority ? 1 : 0">
    </div>

    <div>
        <label for="{{ $id }}-notas" class="mb-1.5 block text-sm font-bold text-ink">Notas <span class="font-normal text-muted">(opcional)</span></label>
        <textarea id="{{ $id }}-notas" name="notes" rows="3" maxlength="5000" x-model="{{ $m }}.notes"
            class="v-campo resize-y" placeholder="Detalles, teléfonos, ligas…"></textarea>
    </div>
</div>
