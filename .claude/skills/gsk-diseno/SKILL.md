---
name: gsk-diseno
description: Criterio de diseño de GSK (Gestor de Servicios Kowi) — cómo decidir el aspecto de una pantalla: patrón por tipo de pantalla, tablas en celular, jerarquía visual, formatos, textos de la interfaz, y cuándo se puede tocar un componente compartido. Úsala SIEMPRE antes de crear o modificar cualquier vista Blade, componente, modal, tabla, filtro, tarjeta o estilo Tailwind/CSS en este proyecto, y cuando el usuario hable de diseño, estilos, colores, responsive, celular, "que se vea bien", rediseñar, pulir, homologar o "dejarlo como las demás pantallas", aunque no diga "diseño".
---

# Criterio de diseño GSK

Las convenciones técnicas (componentes `x-catalogo.*`, `dsh-table`, modales, sin CDN, safelist de
Tailwind, paleta Flowbite, `can:`, fechas `Ymd`) ya están en `CLAUDE.md`; síguelas. Esta skill cubre lo
que `CLAUDE.md` no dice: **cómo decidir** cuando hay varias formas válidas de hacer algo. El objetivo es
que dos pantallas hechas por personas distintas, en meses distintos, se resuelvan igual.

## 1. Empieza copiando, no inventando

Identifica el tipo de pantalla y abre su modelo real antes de escribir:

| Tipo | Modelo real |
|---|---|
| Catálogo (CRUD) | `Modules/Core/resources/views/roles/index.blade.php` |
| Detalle / edición | `Modules/Core/resources/views/roles/[id].blade.php` |
| Reporte | `Modules/Sacrificio/resources/views/planeacion/reportes/programacion.blade.php` (filtros, KPIs, `x-reporte.resultados` con pestañas y buscador) |
| Modal de alta | `Modules/Core/resources/views/roles/modalcreate.blade.php` |
| App PWA (Chat, Notas, Archivos…) | `Modules/Notas/resources/views/layouts/notas.blade.php` |

Props de componentes: `references/componentes.md`. Esqueletos listos: `references/plantillas.md`.

## 2. Tablas en celular (estándar)

Una tabla de muchas columnas no cabe a 375px. Hay dos formas aprobadas y se elige por **quién usa la
pantalla**, no por gusto:

**A · Columnas ocultas + resumen** — para pantallas administrativas que se usan sobre todo en
computadora (catálogos de Core, roles, permisos, usuarios, reportes).
- Es la misma tabla para escritorio y celular: un solo HTML que mantener.
- Columnas secundarias con `hidden lg:table-cell` (en `<th>` y `<td>`); se quedan visibles solo la
  columna principal y las acciones.
- Debajo del texto principal, un resumen solo para pantallas chicas (`lg:hidden`, `text-xs
  text-gray-500`) con 2–4 datos clave de las columnas ocultas.
- Acciones en cuadrícula 2×2 en celular, en fila desde `sm`:
  `inline-grid grid-cols-2 gap-1.5 sm:flex sm:items-center sm:gap-2`.
- Textos largos (correo) con `break-all lg:break-normal`.

**B · Tarjetas** — para pantallas que se usan en planta con el teléfono (capturas, pesajes,
liberaciones, consultas rápidas en piso).
- Tabla `hidden md:block` + lista de tarjetas `md:hidden`.
- Para no mantener dos copias del contenido, pon los datos calculados de cada registro en una sola
  variable/`@php` y que tabla y tarjeta solo los pinten; si la fila es compleja, un `@include` de partial.
- Botones con texto (no solo ícono) y área de toque ≥ 40px de alto.

Si no está claro cuál aplica, pregunta al usuario en vez de elegir.

## 3. Componentes compartidos: no se tocan de pasada

Un cambio en `resources/views/components/` cambia **todas** las pantallas que lo usan. Si la tarea es
"arregla la pantalla X", resuélvelo en la pantalla X:
1. Primero intenta con clases en la vista (`class="..."` se mezcla con `$attributes->merge` en la mayoría).
2. Si de verdad el componente necesita cambiar, agrega una opción nueva que por defecto se comporte
   igual que hoy (un prop o aceptar `$attributes`), no cambies su comportamiento por defecto.
3. Si el cambio por defecto es lo correcto (un bug real), busca los usos con
   `grep -rl "x-<nombre>" Modules resources/views`, díselo al usuario con el número de pantallas
   afectadas y espera su visto bueno.

## 4. Alcance: haz lo que se pidió, propone lo demás

Una mejora no pedida (ordenar en móvil, filtros plegables, otra hoja de Excel, editar/eliminar en un
catálogo que solo pidió alta) puede ser buena idea, pero agrega código que alguien tiene que revisar y
mantener. Haz lo que se pidió bien hecho y deja las ideas extra como lista de "propuestas" en tu
respuesta, para que el usuario decida.

## 5. Jerarquía visual

- **Una acción principal por pantalla**, en el encabezado (`boton` de `x-catalogo.pagina` /
  `x-page-header`). Las acciones por registro van en la fila como `dsh-btn` de ícono con `title`.
- **El título grande vive solo en el encabezado oscuro.** Dentro: títulos de tarjeta `text-sm font-bold`,
  con su ícono en pastilla (`h-7 w-7 rounded-lg bg-indigo-100 text-indigo-600`).
- **Color = significado**, no decoración: índigo acción/marca, verde ver/activo, azul editar, rojo
  eliminar/error, ámbar advertencia/pendiente, gris inactivo/sin dato. `kowi-*` solo como acento
  (chips de filtros aplicados). El color del módulo ya entra en el encabezado; no pintes más con él.
- **KPIs solo en reportes**, 2–4, respondiendo lo primero que el usuario quiere saber. Ni KPIs ni
  conteos en catálogos.
- Superficies: tarjetas `rounded-2xl border border-slate-300/70 bg-white shadow-sm`; dentro
  `rounded-xl`/`rounded-lg`. No inventes otra sombra, borde o radio.

## 6. Formatos y estados

- Números: `number_format` y `tabular-nums`; alineados a la derecha en tablas de cifras.
- Fechas en pantalla: `d/m/Y` (hora `H:i`). Rangos cortos: `10/10 – 14/10/2026`.
- Dato vacío: `—` en celdas; "Sin X" en `text-xs text-gray-400` cuando importa decir qué falta.
- Estado como badge: `dsh-badge dsh-badge-{green|gray|yellow|red}` (Activo / Inactivo / Pendiente / Error).
- Tabla sin resultados: `x-tablas.empty-data`. Reporte sin consultar: `x-molecules.seccion-datos`.
- Mensajes: `showAlert(tipo, mensaje)`, nunca `alert()`.

## 7. Textos de la interfaz

- Español, tuteando, como ya está la interfaz ("Busca un rol por nombre").
- Botones: verbo + objeto, sin punto: "Agregar proveedor", "Dar de baja", "Exportar Excel".
- Subtítulos: una frase que diga para qué sirve la pantalla, no repetir el título.
- Errores: qué pasó y qué hacer ("Ese RFC ya está registrado. Revisa el proveedor existente.").
  Nunca mostrar el texto crudo de una excepción.
- Confirmaciones de borrado con el nombre del registro (`:label="'Proveedor: ' . $p->NombreProveedor"`).

## 8. Al terminar

1. `npm run build` si agregaste clases de Tailwind nuevas; `php artisan view:clear && php artisan view:cache`.
2. Revisa a 375px y en escritorio. Compárala con su pantalla modelo: si algo se ve distinto, que sea por
   una razón que puedas explicar.
3. En tu respuesta: qué cambiaste, qué componentes compartidos tocaste (idealmente ninguno) y la lista de
   propuestas que no hiciste.

## Cuando lo que existe no alcanza

Si hace falta un patrón nuevo, no lo resuelvas con HTML suelto en una vista: propón el componente,
explica por qué ninguno de los existentes sirve y espera el visto bueno del usuario. Cuando se apruebe,
agrega el patrón a esta skill.
