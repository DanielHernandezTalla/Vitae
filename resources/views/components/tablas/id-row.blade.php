@php
    use App\Helpers\PermissionHelper;
    $permissions = PermissionHelper::getUserPermissions();
@endphp

@if (in_array($route, $permissions->toArray()))
    <a href={{ route($route, $id) . '?page=' . request()->page }}>{{ $id }}</a>
@else
    {{ $id }}
@endif
