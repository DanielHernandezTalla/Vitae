{{-- Tira de ánimo de 28 días (7 × 4): cada cuadro con el color de su ánimo; tocarlo abre ese día. Usa tira/fecha/hoy del x-data. --}}
<div class="mb-3 flex items-center justify-between gap-2">
    <span class="v-etiqueta">Últimos 28 días</span>
</div>
<div class="grid grid-cols-7 gap-1.5">
    <template x-for="t in tira" :key="t.fecha">
        <a :href="`{{ url('/diario') }}/${t.fecha}`" :title="`${t.fecha}: ${nombreDe(t.mood)}${t.escrita ? ', con texto' : ''}`"
            class="cifra relative flex aspect-square items-center justify-center rounded-lg text-[11px] font-medium no-underline transition-transform hover:scale-105"
            :class="[t.mood ? 'text-[#1E2A44]' : 'bg-soft text-muted', t.fecha === fecha && 'ring-2 ring-azul ring-offset-2 ring-offset-surface']"
            :style="t.mood ? `background: ${colorDe(t.mood)}` : ''">
            <span x-text="t.numero"></span>
            <span x-show="t.escrita" class="absolute bottom-1 h-1 w-1 rounded-full" :class="t.mood ? 'bg-[#1E2A44]/70' : 'bg-muted'"></span>
        </a>
    </template>
</div>
<p class="m-0 mt-2 text-[12px] text-muted">El punto indica que ese día escribiste.</p>
