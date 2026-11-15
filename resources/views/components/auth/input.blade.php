{{--
    Campo para pantallas de autenticación: etiqueta arriba (por fuera) con su ícono.
    El slot "aside" se muestra a la derecha de la etiqueta (p. ej. "¿Olvidaste tu contraseña?").
--}}
@props([
    'name',
    'label',
    'type' => 'text',
    'id' => null,
    'value' => null,
    'icon' => null, // mail | lock
])

@php
    $id = $id ?? $name;
    $hasError = $errors->has($name);
    $isPassword = $type === 'password';
    $icons = [
        'mail' => 'M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z',
        'lock' => 'M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z',
    ];
@endphp

<div class="mb-6">
    <div class="mb-1.5 flex items-center justify-between gap-3">
        <label for="{{ $id }}" @class(['flex items-center gap-1.5 text-sm font-semibold', 'text-red-600' => $hasError, 'text-gray-700' => !$hasError])>
            @if ($icon && isset($icons[$icon]))
                <svg @class(['h-4 w-4 shrink-0', 'text-red-500' => $hasError, 'text-indigo-600' => !$hasError]) fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $icons[$icon] }}" />
                </svg>
            @endif
            {{ $label }}
        </label>
        {{ $aside ?? '' }}
    </div>

    <div class="relative">

        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
            @if (!$isPassword) value="{{ $value ?? old($name) }}" @endif
            {{ $attributes->class([
                'block h-12 w-full rounded-xl border bg-white text-sm text-gray-900 placeholder:text-gray-400 transition',
                'focus:outline-none focus:ring-4 autofill:shadow-[inset_0_0_0_1000px_#fff]',
                'disabled:cursor-not-allowed disabled:border-gray-200 disabled:bg-gray-50 disabled:text-gray-500',
                'pl-4',
                'pr-12' => $isPassword,
                'pr-4' => !$isPassword,
                'border-red-300 focus:border-red-500 focus:ring-red-500/10' => $hasError,
                'border-gray-300 hover:border-gray-400 focus:border-indigo-600 focus:ring-indigo-600/10' => !$hasError,
            ]) }}
            @if ($hasError) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>

        @if ($isPassword)
            <button type="button" data-toggle-password="{{ $id }}" aria-label="Mostrar contraseña"
                class="absolute right-2 top-1/2 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-lg text-gray-400 transition hover:bg-gray-100 hover:text-gray-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-600/30">
                <svg data-eye class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                </svg>
                <svg data-eye-off class="hidden h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                </svg>
            </button>
        @endif
    </div>

    @error($name)
        <p id="{{ $id }}-error" class="mt-1.5 flex items-center gap-1.5 text-xs text-red-600">
            <svg class="h-3.5 w-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" /></svg>
            {{ $message }}
        </p>
    @enderror
</div>
