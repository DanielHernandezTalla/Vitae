@php
    use App\Helpers\PermissionHelper;
    $permissions = PermissionHelper::getUserPermissions();
@endphp

@if (in_array($route, $permissions->toArray()))
    <button type="submit" class="btn btn-form-success">Guardar</button>
@endif
