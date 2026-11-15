{{-- resources/views/components/tablas/delete-row.blade.php --}}
{{--
    Botón de eliminar de una fila. Abre el modal global (components.modals.delete-global).
    Parámetros: route (nombre de la ruta DELETE = permiso), id, idDetalle (opcional, sustituye a id en la URL),
    values (opcional, [['campo' => valor], ...] como inputs ocultos), label (opcional, qué se eliminará).
    Opcionales para rutas con varios parámetros o sin permiso propio:
    url (URL ya armada, en lugar de route + id) y permiso (permiso a validar, en lugar de route).
    texto (opcional): texto del botón (por defecto "Eliminar"; en la tabla de un catálogo se muestra sin ícono).
--}}
@php
    use App\Helpers\PermissionHelper;
    $permissions = PermissionHelper::getUserPermissions();

    // Construir la URL correctamente
    $url = $url ?? route($route, isset($idDetalle) ? $idDetalle : $id);
    $permiso = $permiso ?? $route;

    // Preparar los valores como JSON
    $valuesJson = isset($values) ? json_encode($values) : '[]';
@endphp

@if (in_array($permiso, $permissions->toArray()))
    {{-- Sin data-modal-toggle: lo abre solo el script del modal global (si no, Flowbite también lo abría con su propio fondo) --}}
    <button
        type="button"
        class="dsh-btn dsh-btn-danger delete-trigger"
        data-url="{{ $url }}"
        data-values='{{ $valuesJson }}'
        @isset($label) data-label="{{ $label }}" @endisset
        title="Eliminar"
    >
        <i class="bi bi-trash"></i>
        <span>{{ $texto ?? 'Eliminar' }}</span>
    </button>
@endif

@once
    @push('modals')
        @include('components.modals.delete-global')
    @endpush
@endonce
