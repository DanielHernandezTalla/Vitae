@props([
    'show' => request()->has('_token'), // Permite sobreescribir la condición si quieres
])

@if ($show)
    {{ $slot }}
@else
    <div class="user-select-none flex min-h-72 flex-col items-center justify-center gap-3 rounded-xl bg-white p-8 text-center">
        <span class="flex h-16 w-16 items-center justify-center rounded-full bg-indigo-50 ring-1 ring-indigo-200">
            <i class="bi bi-clipboard2-x text-3xl text-indigo-400"></i>
        </span>
        <div>
            <h4 class="m-0 text-lg font-bold text-gray-800">No hay información disponible</h4>
            <p class="mx-auto mt-1 max-w-lg text-sm font-medium text-gray-500">
                Aún no se han ingresado o seleccionado los datos necesarios. Por favor completa los campos
                requeridos para visualizar la información correspondiente.
            </p>
        </div>
    </div>
@endif
