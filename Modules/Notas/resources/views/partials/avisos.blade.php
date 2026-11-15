        {{-- Avisos --}}
        <div class="pointer-events-none fixed inset-x-0 bottom-4 z-[75] flex flex-col items-center gap-2 px-4">
            <template x-for="a in avisos" :key="a.id">
                <div class="pointer-events-auto flex max-w-md items-center gap-2 rounded-lg px-4 py-2.5 text-sm text-white shadow-lg"
                    :class="a.tipo === 'error' ? 'bg-red-700' : 'bg-gray-900'">
                    <span x-text="a.texto"></span>
                    {{-- !! : si la expresión devuelve una función, Alpine la ejecuta (correría el deshacer al mostrar el aviso) --}}
                    <button type="button" x-show="!!a.deshacer" @click="a.deshacer(); avisos = avisos.filter(x => x.id !== a.id)" class="ml-2 font-semibold text-lime-300 hover:text-lime-200">Deshacer</button>
                </div>
            </template>
        </div>
