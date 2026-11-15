# Componentes de GSK — referencia rápida

Todos viven en `resources/views/components/`. Si cambias uno, afecta a todas las pantallas que lo usan:
revisa los usos con `grep -rl "x-<nombre>" Modules resources/views` antes de tocarlo.

## Índice
- Layout y encabezado: `x-app-module-layout`, `x-page-header`, `x-modulo-sello`
- Catálogos: `x-catalogo.pagina`, `x-catalogo.filtros`, `x-catalogo.filtro-opcional`, `x-catalogo.listado`
- Formularios de filtro: `x-form.group`, `x-form.text`, `x-form.select`, `x-form.date`, `x-form.checkbox`, `x-form.submit`, `x-form.clear`
- Reportes: `x-molecules.form-filter`, `x-molecules.kpi`, `x-reporte.resultados`, `x-molecules.seccion-datos`
- Tablas: `dsh-table`, `x-tablas.paginate`, `x-tablas.empty-data`, `x-tablas.delete-row`
- Modales: `x-modal-ajax`, `x-modal`
- Clases CSS `dsh-*` (dashboard.css)

---

## Layout y encabezado

### `x-app-module-layout`
Layout de toda pantalla dentro de un módulo. Props: `title` (pestaña del navegador), `modulo`, `modulos`,
`dashboard` (bool), `carousel`. Pinta el topbar y, opcional, el carrusel de pantallas. Sin sidebar.

### `x-page-header`
- `variante="oscuro"`: franja con foto de Kowi, ícono de la pantalla, breadcrumb Módulo › Categoría ›
  Pantalla y el color del módulo. **Es el que usan las pantallas rediseñadas.** Va fuera de cualquier tarjeta.
- `variante="claro"` (default): versión legacy dentro de un `dsh-card`.
- Props: `title`, `subtitle` (default: `type_permissions.description` de la pantalla), `icon` (`bi-*`,
  default el de la pantalla), `regresar` (URL; default el inicio del módulo), `button` o `buttons`.
- Formato de botón: `['name' => 'Agregar', 'icon' => 'plus-lg', 'color' => 'primary', 'permission' => 'x.y.create',
  'modal' => 'idModal' | 'url' => 'ruta.nombre' | 'href' => '...' | 'onclick' => '...', 'target' => '_blank', 'id' => '...']`.
  Colores: `primary`, `secondary`, `success`, `danger`, `warning`, `info`. Se ocultan solos si el usuario no tiene el permiso.

### `x-modulo-sello`
Hexágono con el código o ícono del módulo. `<x-modulo-sello :de="$m" class="h-7 w-7" />`;
`:icono="true"` + `tamano-icono="text-xs"` para el ícono. Sin módulo muestra el símbolo GSK.

---

## Catálogos

### `x-catalogo.pagina`
Props: `titulo`, `subtitulo`, `boton` (uno o lista, formato de `x-page-header`), `regresar`.
Pone encabezado oscuro + fondo `#e7ecf2` con cuadrícula + columna `max-w-7xl` con `gap-4`. El contenido
va en el slot.

### `x-catalogo.filtros`
Props: `action` (URL del GET), `subtitulo`, `opcionales` (clave para recordar filtros opcionales, p. ej.
`"inventarioti.equipos"`). Slot: normalmente `<x-form.group>` con campos + submit + clear.

### `x-catalogo.filtro-opcional`
Dentro de `x-catalogo.filtros opcionales="..."`. Props: `nombre`, `etiqueta`, `campos` (si usa varios
parámetros). Empieza oculto salvo que venga aplicado en la URL; aparece en "Más filtros".

### `x-catalogo.listado`
Props: `titulo`, `icono` (`bi-*`), `chips` (array de textos de filtros aplicados; los vacíos se ignoran).
Slot opcional `<x-slot:acciones>` para botones junto a los chips. La tabla va en el slot.

Patrón de chips:
```php
$chips = [
    request('name') ? 'Búsqueda: ' . request('name') : null,
    request('modulo') ? 'Módulo: ' . $nombreModulo : null,
];
```

---

## Formularios de filtro

- `x-form.group`: fila responsive (apila en móvil). Envuelve los campos y botones.
- `x-form.text`: `name`, `label`, `icon` (sin `bi-`, default `search`), `placeholder`, `value`, `type`, `full`.
  Toma el valor de `old()` → `request()` → `value` solo. Con ícono a la izquierda agrega `class="!pl-11"`.
- `x-form.select`: `name`, `label`, `icon`, `placeholder`, `options` (array `valor => texto`), `selected`.
- `x-form.date`: `name`, `label`, `icon`, `value`, `full`.
- `x-form.checkbox`: `name`, `label`, `checked`.
- `x-form.submit`: `text` (default "Buscar"), `icon` (default `funnel`). Degradado índigo→azul.
- `x-form.clear`: `route` (default la URL actual sin query). Botón "Limpiar".

---

## Reportes

### `x-molecules.form-filter`
Para reportes usa `layout="grid"` (tarjeta con encabezado y campos en grid de hasta 6 columnas).
Props: `entries`, `layout`, `title`, `subtitle`, `icon`, `clearUrl`, `exportExcel`, `exportPdf`, `opcionales`.
Cada entry: `['type' => 'text|date|select|checkbox|radio|hidden', 'name', 'label', 'placeholder', 'value',
'options', 'span', 'opcional' => true, 'campos' => [...]]`.
En `select`, `options` es una colección de objetos con `->name` (valor) y `->value` (texto).
La tarjeta trae `mb-4`; dentro del contenedor con `gap-4` envuélvela en `<div class="-mb-4">`.

Exportar: en reportes nuevos no pases `exportExcel`/`exportPdf` al form-filter; pon `exportar` en `x-reporte.resultados`.

### `x-molecules.kpi`
`<x-molecules.kpi label="Registros" :valor="number_format($n)" icono="bi-list-ol" tono="indigo" nota="..." />`
Tonos: `violeta`, `verde`, `naranja`, `indigo`, `ambar`, `rosa`, `cielo`. Fila típica:
`<div class="grid gap-3 max-[1023px]:grid-cols-2 min-[1024px]:grid-cols-4">`. **Solo en reportes.**
- Se pone gris solo cuando el valor es `0` / `—` (para que no compita); `:atenuar="false"` lo evita.
- `href` + `accion="Ver totales"`: tarjeta clicable que lleva a otra vista del reporte (con los mismos filtros).

### `x-reporte.resultados`
Tarjeta de resultados del reporte (la pareja de `x-catalogo.listado`): título, pestañas, buscador, chips y PDF/Excel.
```blade
<x-reporte.resultados titulo="Recepciones con guía" :chips="$chips" exportar buscador="Buscar guía o granja…">
    <div class="dsh-table-wrap">…tabla…</div>
</x-reporte.resultados>
```
- `pestanas`: `['general' => 'Embarques', 'totales' => ['texto' => 'Totales', 'icono' => 'bi-house']]`; cambian
  `?tipo=` (prop `parametro`) conservando los filtros; `conteo` se muestra en la activa. Con pestañas no hay título.
  El valor viaja en el form-filter como campo `hidden` para que Buscar y Exportar lo respeten.
- `buscador`: crea `q` (Alpine); cada `<tr>` lleva `x-show="!q || @js($texto).includes(q.toLowerCase())"`.
  Solo en tablas planas (sin renglones de grupo).
- `exportar` (`"excel"`/`"pdf"` para uno solo) usa `x-molecules.exportar`: envía el form-filter a `/excel` y `/pdf`.
- Nombres que vienen en MAYÚSCULAS (GCS): `{{ \App\Support\Texto::titulo($f['granja']) }}`.
- Columnas Sí/No: muestra solo el badge cuando es Sí; vacío si es No.

### `x-molecules.seccion-datos`
Envuelve los resultados; mientras no se haya consultado (`request()->has('_token')`) muestra el estado
"No hay información disponible". Prop `show` para otra condición.

---

## Tablas

```blade
<div class="dsh-table-wrap rounded-xl">
    <table class="dsh-table">
        <thead><tr><th>Id</th><th>Nombre</th><th></th></tr></thead>
        <tbody>
            @forelse ($items as $item)
                <tr>…</tr>
            @empty
                <x-tablas.empty-data :colspan="3" icon="inbox" title="No hay registros" message="…" />
            @endforelse
        </tbody>
    </table>
    <x-tablas.paginate :data="$items" />
</div>
```
- `x-tablas.paginate`: `:data` (paginator) o `manual` + `currentPage` + `maxPages`.
- `x-tablas.delete-row`: `id`, `route` (ruta DELETE = permiso), `label` ("Rol: X"), opcionales `idDetalle`,
  `values`, `url`, `permiso`. Abre el modal global de borrado y se oculta sin permiso.
- Celda principal con ícono: `<span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600"><i class="bi bi-…"></i></span>` + texto `text-sm font-semibold text-gray-800`.
- Id: `text-sm font-medium text-gray-500`. Etiquetas: `rounded-full bg-indigo-50 px-2 py-0.5 text-[10px] font-semibold text-indigo-600` o `dsh-badge dsh-badge-{color}`.
- Acciones: `<div class="dsh-flex dsh-gap-2">` con `dsh-btn dsh-btn-edit` (lápiz), `dsh-btn-view` (ojo), delete-row.
  Revisa permisos con `PermissionHelper::getUserPermissions()`.

---

## Modales

### `x-modal-ajax`
Envía por AJAX y muestra errores de validación en el modal. Props principales: `id`, `title`, `icon`
(`bi bi-…`), `action`, `method`, `maxWidth` (`max-w-lg`), `headerGradient` (`from-indigo-600 to-blue-600`),
`submitText`, `submitIcon`, `reloadOnSuccess`, `redirectOnSuccess`, `callback`, `closeOnSuccess`, `resetOnSuccess`.

### `x-modal`
Mismo aspecto, formulario normal. Extras: `submitClass` (p. ej. `dsh-btn-danger`), `enctype`.

Se abren con `data-modal-toggle="{id}"` únicamente. Campo dentro del modal: label `mb-1 block text-xs
font-medium text-gray-600`, input con ícono a la izquierda en `rounded-l-md border bg-gray-50`, input
`text-xs ... focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100`, error `mt-1 text-xs text-red-600`.

---

## Clases `dsh-*` (resources/css/dashboard.css)

- Tarjeta legacy: `dsh-card`, `dsh-card-header`, `dsh-card-title`.
- Botones: `dsh-btn` + `dsh-btn-primary | dsh-btn-secondary | dsh-btn-edit | dsh-btn-view | dsh-btn-danger | dsh-btn-amber`.
- Badges: `dsh-badge` + `dsh-badge-blue|green|red|yellow|indigo|orange|purple|gray`.
- Formularios legacy: `dsh-input`, `dsh-select`, `form-label`.
- Utilidades: `dsh-flex`, `dsh-flex-between`, `dsh-gap-1..4`, `dsh-mb-2/4`, `dsh-mt-2/4`.
- Tablas: `dsh-table-wrap`, `dsh-table`.
- `tables.css` y `layout.css` solo cargan en el layout legacy `app.blade.php`: no cuentes con ellos en
  pantallas nuevas.
