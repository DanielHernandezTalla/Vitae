# Catálogos con AJAX

En un catálogo, agregar, editar y eliminar **no recargan la pantalla**: solo se refrescan la tabla, el paginado, los
chips de filtros y los modales de las filas. Paginar y filtrar tampoco recargan (la URL sí cambia, y Atrás/Adelante
funcionan). Así deben hacerse **todas las pantallas nuevas** de catálogo.

## Cómo funciona

1. **Regiones.** Las partes que se refrescan llevan `data-catalogo-region` y un `id`. Ya lo traen:
   - `x-catalogo.filtros` → `#catalogo-filtros`
   - `x-catalogo.listado` → `#catalogo-<título>` (o el `region="..."` que le pases)
   - `x-catalogo.modales` → `#catalogo-modales` (los modales de cada fila)
2. **Refrescar** (`window.refrescarCatalogo()`, en `resources/js/catalogo-ajax.js`): vuelve a pedir la misma URL
   (con filtros y página), lee el HTML y reemplaza solo las regiones. No hacen falta vistas parciales: el `index`
   del catálogo es la misma vista de siempre.
3. **Guardar**: `x-modal-ajax` envía por `fetch` y, si sale bien, llama a `refrescarCatalogo()`.
   **Eliminar**: el modal global de `x-tablas.delete-row` envía el DELETE por `fetch` y refresca.
4. **Servidor**: el middleware `App\Http\Middleware\RespuestaAjax` convierte la respuesta de siempre del
   controlador (`back()->with('success', '...')`, `->with('error', '...')`, `->withErrors([...])`) en JSON
   `{success, message}` (200 o 422) cuando la petición vino por `fetch`. **El controlador no cambia**, y sin
   JavaScript sigue funcionando con redirección.

## Receta para un catálogo nuevo

```blade
<x-app-module-layout title="Catálogo de Clientes">
    <x-catalogo.pagina titulo="Clientes" :boton="['name' => 'Nuevo cliente', 'modal' => 'modalCrearCliente',
        'permission' => 'catalogos.clientes.store', 'color' => 'primary', 'icon' => 'plus-lg']">

        <x-catalogo.filtros action="{{ route('catalogos.clientes.index') }}" subtitulo="Busca por nombre o RFC">
            ... x-form.text / x-form.submit / x-form.clear ...
        </x-catalogo.filtros>

        <x-catalogo.listado titulo="Clientes" icono="bi-people" :chips="$chips">
            <div class="dsh-table-wrap rounded-xl">
                <table class="dsh-table"> ...
                    {{-- Editar: data-abrir-modal (NO data-modal-toggle) --}}
                    <button type="button" class="dsh-btn dsh-btn-edit" data-abrir-modal="modalEditarCliente{{ $c->id }}">
                        <i class="bi bi-pencil"></i>
                    </button>
                    <x-tablas.delete-row id="{{ $c->id }}" route="catalogos.clientes.destroy" :label="'Cliente: ' . $c->nombre" />
                </table>
                <x-tablas.paginate :data="$clientes" />
            </div>
        </x-catalogo.listado>
    </x-catalogo.pagina>

    {{-- Alta: un solo modal, fuera de las regiones --}}
    @include('catalogos::clientes.modalcreate')   {{-- <x-modal-ajax id="modalCrearCliente" ...> --}}

    {{-- Editar: un modal por fila, DENTRO de x-catalogo.modales para que se refresquen con la tabla --}}
    <x-catalogo.modales>
        @foreach ($clientes as $cliente)
            @include('catalogos::clientes.modal[id]')   {{-- <x-modal-ajax id="modalEditarCliente{{ $cliente->id }}" method="PUT" ...> --}}
        @endforeach
    </x-catalogo.modales>
</x-app-module-layout>
```

Controlador (lo normal; el middleware hace el resto):

```php
public function store(Request $request)
{
    $request->validate([...]);          // errores de campo: 422 JSON, el modal los pinta junto al input
    Cliente::create([...]);
    return back()->with('success', 'Cliente creado correctamente.');
}

public function destroy(string $id)
{
    if ($cliente->ventas()->exists()) {
        return back()->with('error', 'El cliente tiene ventas registradas.');   // aviso rojo, no se borra
    }
    ...
    return back()->with('success', 'Cliente eliminado correctamente.');
}
```

## Reglas

- Modales de alta y edición: **`x-modal-ajax`** (nunca `x-modal`), **sin** `:reload-on-success`.
- Botones de las filas: **`data-abrir-modal="id"`**. `data-modal-toggle` solo lo conecta Flowbite al cargar la
  página; los botones que llegan al refrescar no funcionarían.
- Modales por fila dentro de **`<x-catalogo.modales>`**.
- Dos listados en la misma pantalla con el mismo título: dales `region="..."` distinto.
- Código que deba volver a correr cuando cambia la tabla: escucha el evento
  `document.addEventListener('catalogo:actualizado', ...)`.
- Fuera de un catálogo (sin regiones) los mismos componentes se comportan como antes: recargan o redirigen.
