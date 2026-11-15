# GSK Notas: puesta en marcha

App de notas tipo post-it en su propio subdominio (`NOTAS_DOMAIN`), con el mismo login de GSK (sesión compartida por
`SESSION_DOMAIN`). Módulo `Modules/Notas`, base `NOTAS`.

## Qué hace

- Cuadrícula de notas: título, texto y color. Se escriben arriba ("Escribe una nota…") y se editan al abrirlas; se
  guardan solas mientras escribes.
- Estilo de hoja por nota (lisa, rayada, cuadriculada, puntos), junto al color.
- Checklist: casillas dentro de la nota (botón de lista en "Escribe una nota…" o en el editor). Se palomean desde la
  tarjeta sin abrir la nota; los completados bajan a "Completados". Enter agrega otro elemento y retroceso en uno
  vacío lo quita.
- Fijar (van arriba), archivar (vista "Archivadas"), borrar, buscar, y ordenar arrastrando (escritorio, sin búsqueda).
- **Carpetas** (como Samsung Notes): barra lateral con árbol de carpetas y subcarpetas, color y contador. Mover una
  nota con su botón o arrastrándola a una carpeta de la barra (o a "Todas las notas" para sacarla). Cada quien acomoda
  sus notas en sus carpetas. **Compartir una carpeta** comparte todo lo de adentro (también lo que se agregue después):
  quien la recibe la ve en "Compartidas conmigo", no mezclada con sus notas. Con "Puede editar" puede editar notas,
  crear notas y subcarpetas y mover notas dentro de la carpeta; borrar o compartir la carpeta, solo el dueño; borrar
  notas, solo las que creó. Borrar una carpeta no borra sus notas: quedan sin carpeta. En el panel de GSK, "Todas mis
  notas" se filtra por carpeta.
- Compartir: solo el dueño comparte con otros usuarios, con permiso **Puede editar** o **Solo ver**. Fijar, archivar y
  el orden son de cada quien. Si el dueño borra la nota, desaparece para todos; los demás solo la quitan de su tablero.
- Si dos personas editan la misma nota, gana la primera que guarda: a la otra se le avisa y se le carga la versión
  nueva (no se pisan cambios en silencio). Los cambios de otros se ven al volver a la ventana o cada minuto.
- **Notas en las pantallas de GSK**: botón flotante (abajo a la derecha) en todas las pantallas con
  `x-app-module-layout`, para quien tiene `notas.index`. El globito cuenta las notas de esa pantalla. Panel con
  "En esta pantalla" (escribir una nota la liga a la pantalla) y "Todas mis notas" (buscador; ligar una nota existente).
  Edición completa igual que en la app. La nota se liga a la **pantalla** (nombre de la ruta), no al registro: una nota
  del detalle de un rol aparece en el detalle de cualquier rol. Las compartidas también aparecen ahí para quien las
  tiene. En la app, la tarjeta muestra la etiqueta (p. ej. "Core · Usuarios") con enlace a la pantalla.
  - El panel usa las mismas acciones que la app, en el dominio de GSK bajo `/notas-panel` (`routes/panel.php`).
  - Pantallas sin el layout nuevo (unas 10 antiguas, p. ej. el detalle de usuario) y las apps Chat/Archivos no lo tienen.

## Pasos (en cada servidor)

1. **Bases** (SSMS):
   - `Modules/Notas/database/scripts/2026-11-07_01_base_notas.sql`: crea la base `NOTAS` (tablas `notas` y `accesos`).
   - `Modules/Notas/database/scripts/2026-11-07_02_gsk_registro.sql` (base GSK): módulo, pantalla, permiso
     `notas.index` y rol `Notas`. Después: `php artisan permission:cache-reset`.
   - `Modules/Notas/database/scripts/2026-11-07_03_hoja_y_lista.sql` (base NOTAS): columnas `hoja` y `lista`. Va
     **antes** del código que trae el checklist (sin ellas, listar y guardar fallan).
   - `Modules/Notas/database/scripts/2026-11-07_04_pantalla.sql` (base NOTAS): columnas `ruta`, `url`, `etiqueta` e
     índice `ix_nota_ruta`. Igual: **antes** del código del panel de notas en GSK.
   - `Modules/Notas/database/scripts/2026-11-07_05_carpetas.sql` (base NOTAS): tablas `carpetas` y `carpeta_accesos`,
     columna `accesos.carpeta_id`. **Antes** del código de carpetas.
   - Asignar el rol **Notas** a quien la vaya a usar (al final del script hay un bloque opcional para todos los activos).
2. **.env**: `NOTAS_DOMAIN` y `DB_NOTAS_HOST/PORT/DATABASE/USERNAME/PASSWORD` (ver `.env.example`).
3. **DNS / IIS**: el nombre de `NOTAS_DOMAIN` apuntando al mismo sitio de GSK (binding https con el certificado comodín,
   igual que Archivos). No hace falta tocar `web.config`.
4. `composer dump-autoload`, `php artisan optimize:clear` y `npm run build` (o copiar `public/build`).

Los scripts se pueden repetir sin dañar nada.
