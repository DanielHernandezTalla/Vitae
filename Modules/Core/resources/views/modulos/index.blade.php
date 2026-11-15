@php
    use App\Helpers\PermissionHelper;
    $userPermissions = PermissionHelper::getUserPermissions();

    // Filtros aplicados, para mostrarlos como chips sobre la tabla
    $chips = [request('name') ? 'Búsqueda: ' . request('name') : null];
@endphp

<x-app-module-layout title="Catálogo de Módulos">
    <x-catalogo.pagina
        titulo="Catálogo de Módulos"
        :boton="[
            'name' => 'Agregar módulo',
            'modal' => 'modalCrearModulo',
            'permission' => 'datos.modulos.create',
            'color' => 'primary',
            'icon' => 'box',
        ]"
    >
        <x-catalogo.filtros action="{{ route('datos.modulos.index') }}" subtitulo="Busca un módulo por nombre">
            <x-form.group>
                <x-form.text
                    name="name"
                    label="Nombre"
                    icon="search"
                    placeholder="Buscar por nombre..."
                    autofocus
                />
                <x-form.submit
                    text="Buscar"
                    icon="funnel"
                />
                <x-form.clear />
            </x-form.group>
        </x-catalogo.filtros>

        <x-catalogo.listado titulo="Módulos" icono="bi-box" :chips="$chips">
            {{-- Contenedor que se actualiza por AJAX al guardar (ModulosController devuelve core::modulos._table) --}}
            <div id="contenedor-tabla-modulos">
                @include('core::modulos._table')
            </div>
        </x-catalogo.listado>
    </x-catalogo.pagina>

    @include('core::modulos.modalcreate')
    @include('core::modulos.modaleditar')
</x-app-module-layout>
