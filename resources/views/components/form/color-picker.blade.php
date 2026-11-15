@props([
    'name' => 'color',
    'label' => 'Color',
    'icon' => 'bi-palette',
    'value' => null,
    'tabindex' => null,
    'required' => false,
    'prefix' => null,
])

@php
    $colors = [
        'red' => ['name' => 'Red', 'class' => 'bg-red-500'],
        'orange' => ['name' => 'Orange', 'class' => 'bg-orange-500'],
        'amber' => ['name' => 'Amber', 'class' => 'bg-amber-500'],
        'yellow' => ['name' => 'Yellow', 'class' => 'bg-yellow-500'],
        'lime' => ['name' => 'Lime', 'class' => 'bg-lime-500'],
        'green' => ['name' => 'Green', 'class' => 'bg-green-500'],
        'emerald' => ['name' => 'Emerald', 'class' => 'bg-emerald-500'],
        'teal' => ['name' => 'Teal', 'class' => 'bg-teal-500'],
        'cyan' => ['name' => 'Cyan', 'class' => 'bg-cyan-500'],
        'sky' => ['name' => 'Sky', 'class' => 'bg-sky-500'],
        'blue' => ['name' => 'Blue', 'class' => 'bg-blue-500'],
        'indigo' => ['name' => 'Indigo', 'class' => 'bg-indigo-500'],
        'violet' => ['name' => 'Violet', 'class' => 'bg-violet-500'],
        'purple' => ['name' => 'Purple', 'class' => 'bg-purple-500'],
        'fuchsia' => ['name' => 'Fuchsia', 'class' => 'bg-fuchsia-500'],
        'pink' => ['name' => 'Pink', 'class' => 'bg-pink-500'],
        'rose' => ['name' => 'Rose', 'class' => 'bg-rose-500'],
        'slate' => ['name' => 'Slate', 'class' => 'bg-slate-500'],
        'gray' => ['name' => 'Gray', 'class' => 'bg-gray-500'],
        'zinc' => ['name' => 'Zinc', 'class' => 'bg-zinc-500'],
        'neutral' => ['name' => 'Neutral', 'class' => 'bg-neutral-500'],
        'stone' => ['name' => 'Stone', 'class' => 'bg-stone-500'],
        'taupe' => ['name' => 'Taupe', 'class' => 'bg-[#bdb09d]'],
        'mauve' => ['name' => 'Mauve', 'class' => 'bg-[#e0b0ff]'],
        'mist' => ['name' => 'Mist', 'class' => 'bg-[#bfcbd9]'],
        'olive' => ['name' => 'Olive', 'class' => 'bg-[#808000]'],
    ];

    $selectedValue = $value ?? old($name);
    $baseInputId = str_replace(['[', ']'], ['-', ''], $name);
    $inputId = $prefix ? $prefix . '-' . $baseInputId : $baseInputId;
    $selectedColor = $selectedValue && isset($colors[$selectedValue]) ? $colors[$selectedValue] : null;
@endphp

<div
    class="color-picker-component relative"
    data-color-picker-wrapper
>
    <label
        for="{{ $inputId }}"
        class="mb-1 block text-xs font-medium text-gray-600"
    >
        {{ $label }}
        @if ($required)
            <span class="text-red-500">*</span>
        @endif
    </label>

    <input
        type="hidden"
        name="{{ $name }}"
        id="{{ $inputId }}"
        value="{{ $selectedValue }}"
        data-color-input
    >

    <!-- Botón selector -->
    <button
        type="button"
        class="flex w-full items-center gap-2 rounded-md border border-gray-300 px-3 py-2 text-left text-xs text-gray-700 transition-colors hover:border-gray-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
        onclick="toggleColorDropdown('{{ $inputId }}', this)"
    >
        <i class="bi {{ $icon }} text-gray-500"></i>
        <span
            id="{{ $inputId }}-selected"
            class="flex flex-1 items-center gap-2"
        >
            @if ($selectedColor)
                <span
                    class="{{ $selectedColor['class'] }} inline-block h-4 w-4 rounded-full border border-gray-300 shadow-sm"
                ></span>
                <span>{{ $selectedColor['name'] }}</span>
            @else
                <span class="text-gray-400">Elige un color</span>
            @endif
        </span>
        <i
            class="bi bi-chevron-down text-gray-400 transition-transform duration-200"
            id="{{ $inputId }}-chevron"
        ></i>
    </button>

    <!-- Dropdown flotante -->
    <div
        id="{{ $inputId }}-dropdown"
        class="color-dropdown fixed z-[9999] hidden rounded-lg border border-gray-200 bg-white shadow-2xl"
        style="max-height: 300px; overflow-y: auto; min-width: 280px;"
    >
        <div class="grid grid-cols-4 gap-2 p-3">
            @foreach ($colors as $colorValue => $colorData)
                <button
                    type="button"
                    class="{{ $selectedValue == $colorValue ? 'bg-indigo-50 ring-2 ring-indigo-500' : '' }} group relative flex flex-col items-center gap-1 rounded-md p-2 transition-all hover:bg-gray-50"
                    onclick="selectColorOption('{{ $inputId }}', '{{ $colorValue }}', '{{ $colorData['class'] }}', '{{ $colorData['name'] }}', this)"
                    title="{{ $colorData['name'] }}"
                    data-color-option="{{ $colorValue }}"
                >
                    <span
                        class="{{ $colorData['class'] }} h-8 w-8 rounded-full border border-gray-300 shadow-sm transition-transform group-hover:scale-110"
                    ></span>
                    <span class="text-center text-[9px] leading-tight text-gray-600 group-hover:text-gray-900">
                        {{ $colorData['name'] }}
                    </span>
                    @if ($selectedValue == $colorValue)
                        <i class="bi bi-check-circle-fill absolute -right-1 -top-1 text-sm text-indigo-600"></i>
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
                const rect = button.getBoundingClientRect();
                const dropdownHeight = 300;
                const dropdownWidth = Math.max(rect.width, 280);
                const viewportHeight = window.innerHeight;
                const viewportWidth = window.innerWidth;

                dropdown.style.width = dropdownWidth + 'px';
                dropdown.style.position = 'fixed';

                const spaceBelow = viewportHeight - rect.bottom;
                const spaceAbove = rect.top;

                let top, left = rect.left;

                if (spaceBelow >= dropdownHeight || spaceBelow > spaceAbove) {
                    top = rect.bottom + 4;
                } else {
                    top = rect.top - dropdownHeight - 4;
                }

                if (left + dropdownWidth > viewportWidth) {
                    left = viewportWidth - dropdownWidth - 10;
                }

                if (left < 10) {
                    left = 10;
                }

                if (top < 10) {
                    top = 10;
                }

                dropdown.style.top = top + 'px';
                dropdown.style.left = left + 'px';
            }

            function selectColorOption(inputId, value, colorClass, name, button) {
                const input = document.getElementById(inputId);
                input.value = value;
                updateColorPickerUI(inputId, value);
                input.dispatchEvent(new Event('change', {
                    bubbles: true
                }));
            }

            // Nueva función para actualizar la UI del color-picker
            function updateColorPickerUI(inputId, value) {
                const input = document.getElementById(inputId);
                if (!input) return;

                const wrapper = input.closest('[data-color-picker-wrapper]');
                if (!wrapper) return;

                // Buscar el color en los botones del dropdown
                const dropdown = document.getElementById(inputId + '-dropdown');
                const colorButton = dropdown?.querySelector(`[data-color-option="${value}"]`);

                if (colorButton) {
                    // Obtener la clase del color y el nombre
                    const colorSpan = colorButton.querySelector('span[class*="bg-"]');
                    const nameSpan = colorButton.querySelector('span:last-child');
                    const colorClass = colorSpan ? Array.from(colorSpan.classList).find(c => c.startsWith('bg-')) : '';
                    const colorName = nameSpan ? nameSpan.textContent.trim() : value;

                    // Actualizar el botón selector
                    const selectedSpan = document.getElementById(inputId + '-selected');
                    if (selectedSpan && colorClass) {
                        selectedSpan.innerHTML = `
                            <span class="inline-block h-4 w-4 rounded-full border border-gray-300 shadow-sm ${colorClass}"></span>
                            <span>${colorName}</span>
                        `;
                    }

                    // Actualizar selección visual en el dropdown
                    dropdown.querySelectorAll('button').forEach(btn => {
                        btn.classList.remove('bg-indigo-50', 'ring-2', 'ring-indigo-500');
                        const checkIcon = btn.querySelector('.bi-check-circle-fill');
                        if (checkIcon) checkIcon.remove();
                    });

                    colorButton.classList.add('bg-indigo-50', 'ring-2', 'ring-indigo-500');
                    const checkIcon = document.createElement('i');
                    checkIcon.className = 'bi bi-check-circle-fill absolute -right-1 -top-1 text-sm text-indigo-600';
                    colorButton.appendChild(checkIcon);
                }
            }

            // Observer para detectar cambios en los inputs hidden del color-picker
            document.addEventListener('DOMContentLoaded', function() {
                document.querySelectorAll('[data-color-input]').forEach(input => {
                    // Observar cambios en el valor del input
                    const observer = new MutationObserver(function(mutations) {
                        mutations.forEach(function(mutation) {
                            if (mutation.type === 'attributes' && mutation.attributeName ===
                                'value') {
                                updateColorPickerUI(input.id, input.value);
                            }
                        });
                    });

                    observer.observe(input, {
                        attributes: true,
                        attributeFilter: ['value']
                    });
                });
            });

            document.addEventListener('click', function(e) {
                if (!e.target.closest('[data-color-picker-wrapper]')) {
                    document.querySelectorAll('.color-dropdown').forEach(d => {
                        d.classList.add('hidden');
                        const chevron = document.getElementById(d.id.replace('-dropdown', '-chevron'));
                        if (chevron) chevron.style.transform = 'rotate(0deg)';
                    });
                }
            });

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    document.querySelectorAll('.color-dropdown').forEach(d => {
                        d.classList.add('hidden');
                        const chevron = document.getElementById(d.id.replace('-dropdown', '-chevron'));
                        if (chevron) chevron.style.transform = 'rotate(0deg)';
                    });
                }
            });
        </script>
    @endpush
@endonce
