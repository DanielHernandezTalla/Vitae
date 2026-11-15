# Plantillas de pantalla

Esqueletos mínimos. Cambia nombres, rutas, permisos e íconos; conserva la estructura y las clases.

## Catálogo (CRUD)

```blade
@php
    use App\Helpers\PermissionHelper;
    $permissions = PermissionHelper::getUserPermissions();

    $chips = [request('name') ? 'Búsqueda: ' . request('name') : null];
@endphp

<x-app-module-layout title="Catálogo de Cosas">
    <x-catalogo.pagina
        titulo="Catálogo de Cosas"
        :boton="[
            'name' => 'Agregar cosa',
            'modal' => 'modalCrearCosa',
            'permission' => 'modulo.cosas.create',
            'color' => 'primary',
            'icon' => 'plus-lg',
        ]"
    >
        <x-catalogo.filtros action="{{ route('modulo.cosas.index') }}" subtitulo="Busca una cosa por nombre">
            <x-form.group>
                <x-form.text name="name" label="Nombre" icon="search" placeholder="Buscar por nombre..." class="!pl-11" />
                <x-form.submit />
                <x-form.clear />
            </x-form.group>
        </x-catalogo.filtros>

        <x-catalogo.listado titulo="Cosas" icono="bi-box" :chips="$chips">
            <div class="dsh-table-wrap rounded-xl">
                <table class="dsh-table">
                    <thead>
                        <tr><th>Id</th><th>Nombre</th><th></th></tr>
                    </thead>
                    <tbody>
                        @forelse ($cosas as $cosa)
                            <tr>
                                <td class="text-sm font-medium text-gray-500">{{ $cosa->id }}</td>
                                <td>
                                    <div class="flex items-center gap-2.5">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600">
                                            <i class="bi bi-box"></i>
                                        </span>
                                        <span class="text-sm font-semibold text-gray-800">{{ $cosa->name }}</span>
                                    </div>
                                </td>
                                <td>
                                    <div class="dsh-flex dsh-gap-2">
                                        @if ($permissions->contains('modulo.cosas.show'))
                                            <a href="{{ route('modulo.cosas.show', $cosa->id) }}" class="dsh-btn dsh-btn-edit" title="Editar">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                        @endif
                                        <x-tablas.delete-row id="{{ $cosa->id }}" route="modulo.cosas.destroy" :label="'Cosa: ' . $cosa->name" />
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <x-tablas.empty-data :colspan="3" icon="box" title="No hay cosas" message="No se encontraron cosas registradas" />
                        @endforelse
                    </tbody>
                </table>
                <x-tablas.paginate :data="$cosas" />
            </div>
        </x-catalogo.listado>
    </x-catalogo.pagina>

    @include('modulo::cosas.modalcreate')
</x-app-module-layout>
```

## Tabla en celular · opción A (columnas ocultas + resumen)

Para catálogos administrativos. Misma tabla en escritorio y celular.

```blade
<table class="dsh-table">
    <thead>
        <tr>
            <th class="hidden lg:table-cell">Id</th>
            <th>Nombre</th>
            <th class="hidden lg:table-cell">RFC</th>
            <th class="hidden lg:table-cell">Estatus</th>
            <th></th>
        </tr>
    </thead>
    <tbody>
        @forelse ($cosas as $cosa)
            <tr>
                <td class="hidden text-sm font-medium tabular-nums text-gray-500 lg:table-cell">{{ $cosa->id }}</td>
                <td>
                    <p class="m-0 text-sm font-semibold text-gray-800">{{ $cosa->name }}</p>
                    {{-- Resumen solo en pantallas chicas: los datos de las columnas ocultas --}}
                    <div class="mt-1 flex flex-wrap items-center gap-1 text-xs text-gray-500 lg:hidden">
                        <span>{{ $cosa->rfc ?: 'Sin RFC' }}</span>
                        @unless ($cosa->activo)
                            <span class="dsh-badge dsh-badge-gray">Inactivo</span>
                        @endunless
                    </div>
                </td>
                <td class="hidden font-mono text-xs text-gray-700 lg:table-cell">{{ $cosa->rfc ?: '—' }}</td>
                <td class="hidden lg:table-cell">
                    <span @class(['dsh-badge', 'dsh-badge-green' => $cosa->activo, 'dsh-badge-gray' => !$cosa->activo])>
                        {{ $cosa->activo ? 'Activo' : 'Inactivo' }}
                    </span>
                </td>
                <td>
                    <div class="inline-grid grid-cols-2 gap-1.5 sm:flex sm:items-center sm:gap-2">
                        {{-- dsh-btn de ícono con title + x-tablas.delete-row --}}
                    </div>
                </td>
            </tr>
        @empty
            <x-tablas.empty-data :colspan="5" />
        @endforelse
    </tbody>
</table>
```

## Tabla en celular · opción B (tarjetas)

Para pantallas de planta usadas con el teléfono. Los datos de cada registro se calculan una vez.

```blade
@php
    $filas = $cosas->map(fn ($c) => (object) [
        'id' => $c->id,
        'nombre' => $c->name,
        'rfc' => $c->rfc ?: '—',
        'activo' => (bool) $c->activo,
    ]);
@endphp

{{-- Escritorio --}}
<div class="dsh-table-wrap hidden rounded-xl md:block">
    <table class="dsh-table">…pinta $filas…</table>
</div>

{{-- Celular --}}
<div class="flex flex-col gap-2 md:hidden">
    @foreach ($filas as $f)
        <div class="rounded-xl border border-slate-200 bg-white p-3">
            <p class="m-0 text-sm font-semibold text-gray-800">{{ $f->nombre }}</p>
            <p class="m-0 mt-0.5 text-xs text-gray-500">RFC {{ $f->rfc }}</p>
            <div class="mt-3 grid grid-cols-2 gap-2">
                {{-- botones con texto, min-h-10 --}}
            </div>
        </div>
    @endforeach
</div>
<x-tablas.paginate :data="$cosas" />
```

## Reporte

```blade
<x-app-module-layout title="Reporte de Cosas" :dashboard="false">
    <div class="relative flex min-h-full flex-col bg-[#e7ecf2]">
        <x-page-header variante="oscuro" title="Reporte de Cosas" subtitle="Qué muestra este reporte" />

        <div class="relative flex-1" style="background-image: linear-gradient(to right, rgba(15,23,42,.06) 1px, transparent 1px), linear-gradient(to bottom, rgba(15,23,42,.06) 1px, transparent 1px); background-size: 40px 40px;">
            <div class="mx-auto flex max-w-7xl flex-col gap-4 px-4 py-5 sm:px-6">

                <div class="-mb-4">
                    <x-molecules.form-filter
                        layout="grid"
                        title="Filtros"
                        subtitle="Elige el periodo"
                        icon="funnel"
                        clearUrl="{{ route('modulo.reporte') }}"
                        :entries="[
                            ['type' => 'date', 'name' => 'desde', 'label' => 'Desde', 'value' => request('desde')],
                            ['type' => 'date', 'name' => 'hasta', 'label' => 'Hasta', 'value' => request('hasta')],
                        ]"
                    />
                </div>

                <x-molecules.seccion-datos>
                    <div class="grid gap-3 max-[1023px]:grid-cols-2 min-[1024px]:grid-cols-4">
                        <x-molecules.kpi label="Registros" :valor="number_format(count($data))" icono="bi-list-ol" tono="indigo" />
                        {{-- 2 a 4 KPIs que respondan lo primero que el usuario quiere saber --}}
                    </div>

                    <x-reporte.resultados titulo="Cosas" :chips="$chips" exportar>
                        <div class="dsh-table-wrap rounded-xl">
                            <table class="dsh-table">…</table>
                        </div>
                    </x-reporte.resultados>
                </x-molecules.seccion-datos>
            </div>
        </div>
    </div>
</x-app-module-layout>
```
Recuerda: las fechas a SQL Server van como `->format('Ymd')`.

## Detalle / edición

```blade
<x-app-module-layout title="Modificar Cosa">
    <x-catalogo.pagina
        :titulo="'Cosa: ' . $cosa->name"
        subtitulo="Qué se puede hacer aquí"
        :regresar="route('modulo.cosas.index')"
    >
        <div class="grid items-start gap-4 lg:grid-cols-3">
            <div class="flex min-w-0 flex-col gap-4">
                <div class="rounded-2xl border border-slate-300/70 bg-white shadow-sm">
                    <div class="flex items-center justify-between gap-3 rounded-t-2xl border-b border-indigo-100 bg-gradient-to-r from-indigo-50 to-blue-50 px-4 py-3">
                        <h2 class="m-0 flex items-center gap-2.5 text-sm font-bold text-gray-800">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-sm">
                                <i class="bi bi-box"></i>
                            </span>
                            Información
                        </h2>
                    </div>
                    <div class="p-4">…</div>
                </div>
            </div>

            <div class="min-w-0 lg:col-span-2">
                <x-catalogo.listado titulo="Relacionados" icono="bi-list-ul">…</x-catalogo.listado>
            </div>
        </div>
    </x-catalogo.pagina>
</x-app-module-layout>
```

## Modal de alta

```blade
<x-modal-ajax
    id="modalCrearCosa"
    title="Nueva cosa"
    icon="bi bi-box"
    action="{{ route('modulo.cosas.store') }}"
    method="POST"
    :reload-on-success="true"
>
    <div class="mb-3">
        <label class="mb-1 block text-xs font-medium text-gray-600">
            Nombre <span class="text-red-500">*</span>
        </label>
        <div class="flex">
            <span class="inline-flex items-center rounded-l-md border border-gray-300 bg-gray-50 px-3 text-gray-500">
                <i class="bi bi-box"></i>
            </span>
            <input type="text" name="name" value="{{ old('name') }}" required placeholder="Nombre"
                class="w-full rounded-r-md border border-l-0 border-gray-300 px-3 py-2 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
        </div>
        @error('name')
            <span class="mt-1 text-xs text-red-600">{{ $message }}</span>
        @enderror
    </div>
</x-modal-ajax>
```
