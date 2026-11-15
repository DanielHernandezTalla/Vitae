@php
    use App\Helpers\PermissionHelper;
    $permissions = PermissionHelper::getUserPermissions();
@endphp

@if (in_array($ruta, $permissions->toArray()))
    <a href="{{ route($ruta) }}"
        class="col-12 col-sm-6 col-md-3 py-3 d-flex gap-3 align-items-center text-decoration-none">
        <i class="bi {{ $icono }} h1 m-0 p-0 text-dark"></i>
        <p class="m-0 fw-bold text-secondary">{{ $text }}</p>
    </a>
@endif
