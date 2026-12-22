{{-- Aviso (toast) de Vitae: píldora oscura arriba al centro (clara en modo oscuro), con acción opcional ("Deshacer"). Ver Alpine.store('aviso') en resources/js/vitae.js --}}
{{-- Los formularios sin JS regresan con session('success'), 'error', 'warning' o 'info', o con errores: también salen aquí --}}
@php $avisoServidor = session('error') ?? session('warning') ?? session('success') ?? session('info') ?? ($errors ?? null)?->first(); @endphp
<div x-data @if ($avisoServidor) x-init="$nextTick(() => $store.aviso.mostrar(@js($avisoServidor), { duracion: 4000 }))" @endif x-cloak x-show="$store.aviso.visible"
    x-transition:enter="transition ease-out duration-200" x-transition:enter-start="-translate-y-4 opacity-0" x-transition:enter-end="translate-y-0 opacity-100"
    x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
    class="pointer-events-none fixed inset-x-0 z-[80] flex justify-center px-4"
    style="top: calc(12px + env(safe-area-inset-top))" role="status" aria-live="polite">
    <div class="pointer-events-auto flex min-h-[44px] max-w-md items-center gap-3 rounded-[22px] bg-[#1C1C1E] py-1.5 pl-5 pr-2 text-[15px] font-medium text-[#F4F4F6] shadow-[0_10px_28px_rgba(0,0,0,.28)] dark:bg-[#F4F4F6] dark:text-[#111318]">
        <span x-text="$store.aviso.texto"></span>
        <button type="button" x-show="$store.aviso.accion" @click="$store.aviso.hacer()"
            class="min-h-[36px] rounded-full px-3 font-semibold text-[#82ABFF] hover:bg-white/10 dark:text-[#2B62C9] dark:hover:bg-black/5"
            x-text="$store.aviso.accion"></button>
        <button type="button" x-show="!$store.aviso.accion" @click="$store.aviso.cerrar()" class="flex h-9 w-9 items-center justify-center rounded-full opacity-70 hover:opacity-100">
            <x-lucide-x class="h-4 w-4" />
            <span class="sr-only">Cerrar aviso</span>
        </button>
    </div>
</div>
