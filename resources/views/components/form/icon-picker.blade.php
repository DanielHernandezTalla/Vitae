{{-- resources/views/components/form/color-picker.blade.php --}}
@props([
    'name' => 'color',
    'label' => 'Color',
    'icon' => 'bi-palette',
    'value' => null,
    'tabindex' => null,
    'required' => false,
])

@php
    $colors = [
        'slate' => ['name' => 'Slate', 'hex' => '#94a3b8'],
        'gray' => ['name' => 'Gray', 'hex' => '#9ca3af'],
        'zinc' => ['name' => 'Zinc', 'hex' => '#a1a1aa'],
        'neutral' => ['name' => 'Neutral', 'hex' => '#a3a3a3'],
        'stone' => ['name' => 'Stone', 'hex' => '#a8a29e'],
        'red' => ['name' => 'Red', 'hex' => '#f87171'],
        'orange' => ['name' => 'Orange', 'hex' => '#fb923c'],
        'amber' => ['name' => 'Amber', 'hex' => '#fbbf24'],
        'yellow' => ['name' => 'Yellow', 'hex' => '#facc15'],
        'lime' => ['name' => 'Lime', 'hex' => '#a3e635'],
        'green' => ['name' => 'Green', 'hex' => '#4ade80'],
        'emerald' => ['name' => 'Emerald', 'hex' => '#34d399'],
        'teal' => ['name' => 'Teal', 'hex' => '#2dd4bf'],
        'cyan' => ['name' => 'Cyan', 'hex' => '#22d3ee'],
        'sky' => ['name' => 'Sky', 'hex' => '#38bdf8'],
        'blue' => ['name' => 'Blue', 'hex' => '#60a5fa'],
        'indigo' => ['name' => 'Indigo', 'hex' => '#818cf8'],
        'violet' => ['name' => 'Violet', 'hex' => '#a78bfa'],
        'purple' => ['name' => 'Purple', 'hex' => '#c084fc'],
        'fuchsia' => ['name' => 'Fuchsia', 'hex' => '#e879f9'],
        'pink' => ['name' => 'Pink', 'hex' => '#f472b6'],
        'rose' => ['name' => 'Rose', 'hex' => '#fb7185'],
    ];

    $selectedValue = $value ?? old($name);
    $inputId = str_replace(['[', ']'], ['-', ''], $name);
    $selectedColor = $selectedValue && isset($colors[$selectedValue]) ? $colors[$selectedValue] : null;
@endphp

<div class="color-picker-component relative" data-color-picker-wrapper>
    <label for="{{ $inputId }}" class="mb-1 block text-xs font-medium text-gray-600">
        {{ $label }}
        @if($required)
            <span class="text-red-500">*</span>
        @endif
    </label>

    <input type="hidden" name="{{ $name }}" id="{{ $inputId }}" value="{{ $selectedValue }}">

    <!-- Botón selector -->
    <button
        type="button"
        class="flex w-full items-center gap-2 rounded-md border border-gray-300 px-3 py-2 text-left text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100 transition-colors hover:border-gray-400"
        onclick="toggleColorDropdown('{{ $inputId }}', this)"
    >
        <i class="bi {{ $icon }} text-gray-500"></i>
        <span id="{{ $inputId }}-selected" class="flex flex-1 items-center gap-2">
            @if($selectedColor)
                <span class="inline-block h-4 w-4 rounded-full border border-gray-300 shadow-sm" style="background-color: {{ $selectedColor['hex'] }}"></span>
                <span>{{ $selectedColor['name'] }}</span>
            @else
                <span class="text-gray-400">Elige un color</span>
            @endif
        </span>
        <i class="bi bi-chevron-down text-gray-400 transition-transform duration-200" id="{{ $inputId }}-chevron"></i>
    </button>

    <!-- Dropdown flotante -->
    <div
        id="{{ $inputId }}-dropdown"
        class="color-dropdown hidden fixed z-[9999] rounded-lg border border-gray-200 bg-white shadow-2xl"
        style="max-height: 300px; overflow-y: auto; min-width: 280px;"
    >
        <div class="sticky top-0 bg-white px-3 py-2 border-b border-gray-100">
            <p class="text-xs font-semibold text-gray-700">Selecciona un color</p>
        </div>
        <div class="grid grid-cols-4 gap-2 p-3">
            @foreach($colors as $colorValue => $colorData)
                <button
                    type="button"
                    class="group relative flex flex-col items-center gap-1 rounded-md p-2 transition-all hover:bg-gray-50 {{ $selectedValue == $colorValue ? 'bg-indigo-50 ring-2 ring-indigo-500' : '' }}"
                    onclick="selectColorOption('{{ $inputId }}', '{{ $colorValue }}', '{{ $colorData['hex'] }}', '{{ $colorData['name'] }}', this)"
                    title="{{ $colorData['name'] }}"
                >
                    <span
                        class="h-8 w-8 rounded-full border border-gray-300 shadow-sm transition-transform group-hover:scale-110"
                        style="background-color: {{ $colorData['hex'] }}"
                    ></span>
                    <span class="text-[9px] text-gray-600 group-hover:text-gray-900 leading-tight text-center">
                        {{ $colorData['name'] }}
                    </span>
                    @if($selectedValue == $colorValue)
                        <i class="bi bi-check-circle-fill absolute -right-1 -top-1 text-indigo-600 text-sm"></i>
                    @endif
                </button>
            @endforeach
        </div>
    </div>

    @error($name)
        <span class="mt-1 block text-xs text-red-600">{{ $message }}</span>
    @enderror
</div>

@once
    @push('scripts')
        <script>
            function toggleColorDropdown(inputId, button) {
                event.stopPropagation();
                const dropdown = document.getElementById(inputId + '-dropdown');
                const chevron = document.getElementById(inputId + '-chevron');

                // Cerrar otros dropdowns
                document.querySelectorAll('.color-dropdown').forEach(d => {
                    if (d.id !== inputId + '-dropdown') {
                        d.classList.add('hidden');
                        const otherChevron = document.getElementById(d.id.replace('-dropdown', '-chevron'));
                        if (otherChevron) otherChevron.style.transform = 'rotate(0deg)';
                    }
                });

                // Toggle actual
                const isHidden = dropdown.classList.contains('hidden');
                dropdown.classList.toggle('hidden');

                if (chevron) {
                    chevron.style.transform = isHidden ? 'rotate(180deg)' : 'rotate(0deg)';
                }

                // Posicionar dropdown
                if (isHidden) {
                    positionColorDropdown(dropdown, button);
                }
            }

            function positionColorDropdown(dropdown, button) {
                // Usar position fixed para que flote sobre todo
                const rect = button.getBoundingClientRect();
                const dropdownHeight = 300; // max-height
                const dropdownWidth = Math.max(rect.width, 280);
                const viewportHeight = window.innerHeight;
                const viewportWidth = window.innerWidth;

                dropdown.style.width = dropdownWidth + 'px';
                dropdown.style.position = 'fixed';

                // Calcular posición vertical
                const spaceBelow = viewportHeight - rect.bottom;
                const spaceAbove = rect.top;

                let top, left = rect.left;

                if (spaceBelow >= dropdownHeight || spaceBelow > spaceAbove) {
                    // Abrir hacia abajo
                    top = rect.bottom + 4;
                } else {
                    // Abrir hacia arriba
                    top = rect.top - dropdownHeight - 4;
                }

                // Ajustar posición horizontal si se sale por la derecha
                if (left + dropdownWidth > viewportWidth) {
                    left = viewportWidth - dropdownWidth - 10;
                }

                // Ajustar si se sale por la izquierda
                if (left < 10) {
                    left = 10;
                }

                // Asegurar que no se salga por arriba
                if (top < 10) {
                    top = 10;
                }

                dropdown.style.top = top + 'px';
                dropdown.style.left = left + 'px';
            }

            function selectColorOption(inputId, value, hex, name, button) {
                // Actualizar input hidden
                const input = document.getElementById(inputId);
                input.value = value;

                // Actualizar botón selector
                const selectedSpan = document.getElementById(inputId + '-selected');
                selectedSpan.innerHTML = `
                    <span class="inline-block h-4 w-4 rounded-full border border-gray-300 shadow-sm" style="background-color: ${hex}"></span>
                    <span>${name}</span>
                `;

                // Actualizar selección visual
                const dropdown = document.getElementById(inputId + '-dropdown');
                dropdown.querySelectorAll('button').forEach(btn => {
                    btn.classList.remove('bg-indigo-50', 'ring-2', 'ring-indigo-500');
                    const checkIcon = btn.querySelector('.bi-check-circle-fill');
                    if (checkIcon) checkIcon.remove();
                });
                button.classList.add('bg-indigo-50', 'ring-2', 'ring-indigo-500');

                // Agregar checkmark
                const checkIcon = document.createElement('i');
                checkIcon.className = 'bi bi-check-circle-fill absolute -right-1 -top-1 text-indigo-600 text-sm';
                button.appendChild(checkIcon);

                // Cerrar dropdown
                dropdown.classList.add('hidden');
                const chevron = document.getElementById(inputId + '-chevron');
                if (chevron) chevron.style.transform = 'rotate(0deg)';

                // Disparar evento change
                input.dispatchEvent(new Event('change', { bubbles: true }));
            }

            // Cerrar dropdowns al hacer clic fuera
            document.addEventListener('click', function(e) {
                if (!e.target.closest('[data-color-picker-wrapper]')) {
                    document.querySelectorAll('.color-dropdown').forEach(d => {
                        d.classList.add('hidden');
                        const chevron = document.getElementById(d.id.replace('-dropdown', '-chevron'));
                        if (chevron) chevron.style.transform = 'rotate(0deg)';
                    });
                }
            });

            // Cerrar dropdown al presionar Escape
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    document.querySelectorAll('.color-dropdown').forEach(d => {
                        d.classList.add('hidden');
                        const chevron = document.getElementById(d.id.replace('-dropdown', '-chevron'));
                        if (chevron) chevron.style.transform = 'rotate(0deg)';
                    });
                }
            });

            // Reposicionar dropdown al hacer scroll
            window.addEventListener('scroll', function() {
                const openDropdown = document.querySelector('.color-dropdown:not(.hidden)');
                if (openDropdown) {
                    const inputId = openDropdown.id.replace('-dropdown', '');
                    const button = document.querySelector(`[onclick*="${inputId}"]`);
                    if (button) {
                        positionColorDropdown(openDropdown, button);
                    }
                }
            }, true);
        </script>
    @endpush
@endonce
