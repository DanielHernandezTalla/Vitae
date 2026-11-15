{{--
    Color (hex) y código de dos letras de un módulo, con vista previa del sello (manual de identidad, sección 03).
    Envía "color" (#RRGGBB) y "codigo". Los modales que llenan los campos por JS (input.value = …) también
    actualizan la vista previa.
--}}
@props([
    'color' => null,
    'codigo' => null,
])

<div class="mb-3 grid grid-cols-[auto_minmax(0,1fr)_5rem] items-end gap-2" data-color-modulo>
    <svg viewBox="0 0 100 100" class="mb-0.5 h-9 w-9" aria-hidden="true">
        <path d="M50 3 90.7 26.5V73.5L50 97 9.3 73.5V26.5Z" fill="#4338CA" data-sello-fondo />
        <path d="M50 12 83 31V69L50 88 17 69V31Z" fill="none" stroke="#fff" stroke-opacity=".32" stroke-width="2.5" />
        <text x="50" y="51" text-anchor="middle" dominant-baseline="central" fill="#fff" font-family="system-ui, 'Segoe UI', sans-serif"
            font-weight="800" font-size="31" letter-spacing="1" data-sello-codigo></text>
    </svg>
    <div>
        <label class="mb-1 block text-xs font-medium text-gray-600">Color</label>
        <div class="flex">
            <input type="color" value="#4338CA" aria-label="Elegir color" data-color-muestra
                class="h-[34px] w-10 shrink-0 cursor-pointer rounded-l-md border border-gray-300 bg-white p-0.5">
            <input type="text" name="color" value="{{ $color ?? old('color') }}" placeholder="#4338CA" maxlength="7" data-color-texto
                class="w-full rounded-e-md border border-l-0 border-gray-300 px-3 py-2 font-mono text-xs uppercase text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
        </div>
    </div>
    <div>
        <label class="mb-1 block text-xs font-medium text-gray-600">Código</label>
        <input type="text" name="codigo" value="{{ $codigo ?? old('codigo') }}" placeholder="CR" maxlength="2" data-color-codigo
            class="w-full rounded-md border border-gray-300 px-3 py-2 text-center font-mono text-xs font-bold uppercase text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
    </div>
    <span data-error="color" class="col-span-3 hidden text-xs text-red-600"></span>
    <span data-error="codigo" class="col-span-3 hidden text-xs text-red-600"></span>
</div>

@once
    @push('scripts')
        <script>
            // Sincroniza muestra, texto y sello; también cuando otro script asigna .value a los campos
            document.querySelectorAll('[data-color-modulo]').forEach((caja) => {
                const texto = caja.querySelector('[data-color-texto]');
                const muestra = caja.querySelector('[data-color-muestra]');
                const codigo = caja.querySelector('[data-color-codigo]');
                const esHex = (v) => /^#[0-9a-f]{6}$/i.test(v || '');
                const pintar = () => {
                    const color = esHex(texto.value) ? texto.value : '#4338CA';
                    muestra.value = color.toLowerCase();
                    caja.querySelector('[data-sello-fondo]').setAttribute('fill', color);
                    caja.querySelector('[data-sello-codigo]').textContent = (codigo.value || '').toUpperCase();
                };
                const valor = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');
                [texto, codigo].forEach((campo) => Object.defineProperty(campo, 'value', {
                    get() { return valor.get.call(this); },
                    set(v) { valor.set.call(this, v); pintar(); },
                }));
                muestra.addEventListener('input', () => { texto.value = muestra.value.toUpperCase(); });
                texto.addEventListener('input', pintar);
                codigo.addEventListener('input', pintar);
                pintar();
            });
        </script>
    @endpush
@endonce
