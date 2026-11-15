{{-- Dar de baja (se desactiva, no se borra) o reactivar a un usuario --}}
@if ($user->activo)
    <x-modal-ajax
        id="modalEstadoUsuario{{ $user->id }}"
        title="Dar de baja"
        icon="bi bi-person-x"
        :action="route('datos.users.destroy', $user->id)"
        method="DELETE"
        headerGradient="from-red-600 to-rose-600"
        submitText="Dar de baja"
        submitIcon="bi bi-person-x"
        submitClass="dsh-btn-danger"
    >
        <p class="text-sm text-gray-700">
            ¿Dar de baja a <span class="font-semibold">{{ $user->name }}</span> ({{ $user->email }})?
        </p>
        <ul class="mt-3 list-disc space-y-1 pl-5 text-sm text-gray-500">
            <li>Ya no podrá iniciar sesión y, si tiene una sesión abierta, se le cerrará.</li>
            <li>No se borra: conserva sus roles e historial (en el chat aparece como inactivo).</li>
            <li>Se puede reactivar después desde el filtro "Dados de baja".</li>
        </ul>
    </x-modal-ajax>
@else
    <x-modal-ajax
        id="modalEstadoUsuario{{ $user->id }}"
        title="Reactivar usuario"
        icon="bi bi-person-check"
        :action="route('datos.users.reactivar', $user->id)"
        method="PUT"
        headerGradient="from-emerald-600 to-teal-600"
        submitText="Reactivar"
        submitIcon="bi bi-person-check"
    >
        <p class="text-sm text-gray-700">
            ¿Reactivar a <span class="font-semibold">{{ $user->name }}</span> ({{ $user->email }})?
            Podrá volver a iniciar sesión con sus mismos roles.
        </p>
    </x-modal-ajax>
@endif
