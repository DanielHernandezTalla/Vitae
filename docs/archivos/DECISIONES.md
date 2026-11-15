# GSK Archivos – Decisiones del plan

Bitácora de lo que se ha decidido sobre el plan del módulo (`modulo-archivos.md`, versión del 2026-11-03) contra el código actual.
El documento compartido en claude.ai es una versión anterior (5 tablas, 3 fases); la vigente es el `.md`.

## Estado actual del código (2026-11-03)

- El módulo `Archivos` ya existe como servicio interno (`Modules/Archivos/Services/ArchivosService.php`), sin pantallas.
- Base `ARCHIVOS`: `archivos` (contenido físico, SHA-256 único, `disco`, `ruta`, `hash_original` si se comprimió) y `accesos` (módulo / recurso_tipo / recurso_id).
- El chat **ya usa** este servicio: adjuntos, miniaturas, fotos de grupo y stickers. No hay que migrarlo desde cero, sino adaptarlo al nuevo contrato.
- Disco `archivos` local (`storage/app/archivos` o `ARCHIVOS_RUTA`); el NAS sigue pendiente.
- SQL Server de desarrollo (192.168.4.22): 2019 Standard RTM (15.0.2000.5), **sin Full-Text Search instalado**, ARCHIVOS sin TDE.

## Decisiones tomadas

| # | Tema | Decisión |
| --- | --- | --- |
| 1 | Nombres de tablas | `archivos` se queda como la tabla **física** (no se renombra; el chat en QA la referencia). La tabla visible para el usuario lleva otro nombre. |
| 2 | Dominios | Se crea `config/domains.php` (`GSK_DOMAIN`, `CHAT_DOMAIN`, `ARCHIVOS_DOMAIN`). El chat se pasa ahí y `SoloRutasChat` se vuelve un middleware genérico de subdominio. |
| 3 | Vínculo del chat | **Por mensaje** (`chat.mensaje`), para respetar `visible_desde_id` / `visible_hasta_id`, "eliminar para todos" y "vaciar chat". |
| 4 | Imágenes | Se **comprimen siempre** (1920 px, calidad 80), también las del explorador. |
| 5 | Almacenamiento | El contenido va **en la base de datos**, no en el NAS (petición de la empresa: un solo respaldo, documentos sensibles). El NAS queda como destino de los respaldos. Diseño propuesto en "Almacenamiento cifrado". |
| 6 | IDs | Tablas nuevas con `BIGINT IDENTITY` como llave y una columna `uuid` única para las URLs. La ruta materializada usa los BIGINT (`1/5/9`). |
| 7 | Tabla visible | `dbo.elementos` (nombre, carpeta, dueño, apuntador a `archivos`). |
| 8 | Scripts SQL | Los escribo en `Modules/Archivos/database/scripts/`; el usuario los corre en cada servidor. |
| 9 | Búsqueda en texto | Cada módulo indica si su contenido se indexa; los sensibles (contratos, legal) solo se buscan por nombre. |
| 10 | Tamaño máximo | 50 MB por archivo, en el chat y en el explorador (`ARCHIVOS_MAX_MB`). |
| 11 | Reenviar en el chat | Mismo elemento con un vínculo nuevo (el dueño sigue siendo quien lo subió; a quien reenvía le aparece en "Compartidos conmigo"). |
| 12 | Archivos de sistema | Fotos de perfil, de grupo y stickers: tipos de vínculo **ocultos** (tienen vínculo para no purgarse, no salen en el explorador). |
| 13 | Acceso a la app | Rol "Archivos" con el permiso `archivos.index`, asignado desde el Core (como "Mensajería" del chat). |
| 14 | Subida en el explorador | Una petición por archivo, hasta 50 MB; varios a la vez con barra de avance. Sin subida por partes por ahora. |
| 15 | Vista del explorador | Lista por omisión (nombre, dueño, fecha, tamaño); se puede cambiar a cuadrícula. |
| 16 | Compartir | Con usuarios y con roles de GSK, nivel ver o editar y vencimiento opcional. |
| 17 | Secciones del explorador | *Mis archivos* = solo archivos personales (no los que subió en un módulo); *Compartidos conmigo* = lo compartido a mano con él o sus roles; los archivos de módulos (chat incluido, propios y de otros) van en *Por origen*, con filtro todos / míos / de otros. Ajuste al plan original, para no llenar Mis archivos con adjuntos del chat. |
| 18 | Cuota personal | 2 GB general para empezar (por rol y por usuario se ajusta desde Administración). Cuenta lo personal vigente y sus versiones; los archivos de módulos no cuentan. |
| 19 | Cuota del chat | 50 GB en modo solo aviso: nunca bloquea; avisa a los administradores al 80 %, 95 % y al pasar del 100 %. |
| 20 | Registro de actividad | Lo ven solo los administradores (`archivos.admin`, rol "Archivos - Administrador"). Se guarda un año. |
| 21 | Papelera | 30 días; después se borra sola (tarea programada). |
| 22 | Versiones | Se guardan las últimas 5 de cada archivo. |
| 23 | Administración | Sección dentro de GSK Archivos, visible solo con `archivos.admin` (cuotas y registro de actividad). |
| 24 | Miniaturas | Se siguen generando al subir (no en cola): tardan milisegundos y no dependen del servicio de colas. |
| 25 | Avisos de cuota | En la app (barra de uso del usuario, alertas en Administración); sin correo por ahora. |
| 26 | Limpieza del contenido físico | Apagada por omisión (`ARCHIVOS_LIMPIEZA=false`): se enciende en cada servidor solo después de correr `archivos:mover-a-bd` y `chat:archivos-a-elementos`. |

## Pendientes de decidir

- Nada por ahora.

## Avance

- 2026-11-03: script de la fase 1 aplicado en ARCHIVOS (192.168.4.22). **QA usa esta misma base.**
- 2026-11-03: `ArchivosService` guarda y lee el contenido en la base (`Almacen`); comando `archivos:mover-a-bd` listo.
  Orden para migrar: publicar el código en QA → `archivos:mover-a-bd` en QA y en local (cada uno tiene sus archivos en disco)
  → verificar → repetir con `--borrar`.
- 2026-11-03: el desarrollo usa copias locales de ARCHIVOS y CHAT (`AUX-DESARROLLO2\SQLEXPRESS`); 192.168.4.22 queda como
  base de QA. Fase 1 aplicada en local y `archivos:mover-a-bd` corrido en local (19 de 30; los otros 11 están en el disco
  de QA). Falta: publicar en QA y correr ahí `archivos:mover-a-bd`.
- 2026-11-03: paso 4 hecho: modelos (`Elemento`, `Carpeta`, `Vinculo`, `Permiso`), contrato `Contratos\Archivos`
  (lo implementa `ArchivosService`), `TiposVinculo` + `Contratos\Resolvedor`, `PermisosService`. Sin pantallas.
  Siguiente: paso 5, pasar el chat (script CHAT, resolvedor, comando de conversión).
- 2026-11-03: paso 5 hecho en local. Script `Modules/Chat/database/scripts/2026-11-03_07_archivos_elementos.sql`
  (`adjuntos.elemento_id`), resolvedores en `Modules/Chat/Resolvedores`, tipos `chat.mensaje` (visible) y
  `chat.perfil` / `chat.grupo` / `chat.sticker` (ocultos), `ArchivosChatService`, comando `chat:archivos-a-elementos`.
  El chat ya no usa `darAcceso`; la tabla `accesos` se elimina cuando QA y producción estén migrados.
  Los adjuntos de sticker no tienen elemento (la imagen es la del catálogo, ligada con `chat.sticker`).

- 2026-11-03: fase 2, paso 1 (la app): `config/domains.php` (`ARCHIVOS_DOMAIN`), middleware global
  `App\Http\Middleware\SoloRutasApp` (reemplaza a `SoloRutasChat`; el chat lee `config('domains.chat')`), rutas, login y
  layout de Archivos en `archivos.<dominio>/archivos`, script GSK `2026-11-03_03_gsk_registro.sql` (módulo, pantalla,
  `archivos.index` / `archivos.admin`, roles "Archivos" y "Archivos - Administrador"). La pantalla del explorador es
  todavía un marco vacío.
- 2026-11-03: fase 2, paso 2 (consultas): `PermisosService::visibles()` por lotes (y `nivelCarpeta`), contrato
  `ConContextos` (el chat agrupa por conversación), `ExploradorService` (contenido, compartidos, orígenes, origen,
  buscar) y rutas JSON `archivos.datos.*`. Los tipos ocultos no dan acceso en Archivos.
- 2026-11-03: fase 2, paso 3 (acciones): `AccionesService` + `AccionesController`: subir, crear carpeta, renombrar,
  mover (actualiza la ruta de todo lo de adentro), borrar (a la papelera), ver / descargar con permisos, compartir con
  usuarios y roles (ver o editar, vencimiento opcional), dejar de compartir y buscar personas/roles. PUT y DELETE llegan
  como POST con `X-HTTP-Method-Override`. Reglas: editar pide nivel editar; compartir pide administrar (el dueño); a la
  raíz propia solo se mueve lo propio; los archivos de módulos solo se ven y descargan. El `uuid` de carpetas y
  elementos se genera en PHP al crearlos.
- 2026-11-03: fase 2, paso 4 (pantalla): `explorador/index.blade.php` con Alpine. Secciones con dirección propia
  (`#mios`, `#carpeta/uuid`, `#compartidos`, `#origen/tipo/grupo`, `#buscar/texto`), lista y cuadrícula, selección
  múltiple con barra flotante, menú por elemento, subir varios con avance (y arrastrando), diálogos de nombre, mover,
  compartir y borrar, vista previa de imágenes y PDF. Probado en el navegador (escritorio y celular). Para
  producción hace falta `npm run build` (clases nuevas de Tailwind).
- 2026-11-03: fase 3, pasos 1 a 3: script `2026-11-03_04_fase3.sql` (aplicado en local). Registro de actividad
  (`ActividadService`, contrato `registrarActividad`; el chat anota sus descargas). Papelera con restaurar (a su
  carpeta o a la raíz, renombrando si hace falta); el dueño ve las miniaturas de lo que está ahí. Tarea diaria
  `archivos:limpiar` (02:30): papelera de más de 30 días, actividad de más de un año y, con `ARCHIVOS_LIMPIEZA=true`,
  elementos de módulos sin vínculos y contenido físico sin uso (24 h de gracia).
- 2026-11-03: fase 3, pasos 4 a 6: versiones (subir nueva, ver, descargar y restaurar; se quedan 5 anteriores; el mismo
  contenido no crea versión), cuotas (`CuotasService`: usuario > mayor de sus roles > general; módulos en bloqueo o
  aviso; barra de espacio en la app) y Administración (`archivos.admin`): cuotas con uso y alertas, usuarios con más
  espacio y registro de actividad con filtros. La búsqueda ya no muestra lo que está dentro de carpetas en la papelera.
- 2026-11-03: guía de publicación de las fases 1 a 3: [PUBLICAR-QA.md](PUBLICAR-QA.md).

## Publicar en QA (y después en producción)

Los pasos completos de las fases 1 a 3 están en [PUBLICAR-QA.md](PUBLICAR-QA.md). Publicación a QA programada para el
2026-11-04.

## Ajustes al plan identificados en el análisis

- Todas las referencias a archivos físicos deben pasar por vínculos antes de activar cualquier purga: fotos de perfil del chat (`UsuariosGskService`, hoy sin acceso registrado), stickers del catálogo, `conversaciones.foto_archivo_id`, miniaturas.
- Contrato con **resolvedor por lotes** por módulo ("qué registros de tipo X puede ver el usuario"), pasando IDs con `OPENJSON` (límite de 2100 parámetros de SQL Server).
- Registro propio de tipos de vínculo (tipo → permiso spatie → resolvedor), en lugar de `morphTo` entre bases.
- Columna de miniatura en la tabla física (una por contenido).
- Validar que extensión y contenido coincidan.
- `Cache-Control` más corto para el explorador (hoy 1 año `immutable`).
- Infraestructura: ruta UNC del NAS, app pool de IIS y servicios NSSM con la cuenta de servicio, tarea de Windows para `schedule:run`, cola `archivos`, Full-Text Search por instalar.
- Después: migrar InventarioTI (firmas/evidencias en base64 en BD) y fotos de perfil de Core (disco `public`).

## Almacenamiento cifrado

Decidido: el contenido vive en SQL Server, protegido **solo con TDE** (sin cifrado en la aplicación). Quien tenga lectura en la base puede leer el contenido; el control de acceso queda en los permisos de SQL Server y de GSK. Diseño:

- **Misma base `ARCHIVOS`**, con el contenido en un filegroup propio (`FG_CONTENIDO`, puede ir en otro disco). Registro y contenido se guardan en la misma transacción: ya no hay archivos sueltos ni registros sin archivo, y la limpieza nocturna de huérfanos sobra.
- **Contenido en bloques** (`contenidos`: archivo_id, número, `VARBINARY(MAX)` de ~1–4 MB). Se sirve bloque por bloque, así PHP no carga 50 MB en memoria y se pueden subir archivos grandes.
- **TDE** en `ARCHIVOS` (SQL Server 2019 Standard lo soporta) y respaldos cifrados con certificado. Respaldar el certificado de TDE con su llave privada: sin él el respaldo no se puede restaurar.
- TDE cifra también `tempdb` de toda la instancia (afecta un poco a las demás bases del servidor).
- La deduplicación sigue con SHA-256, como hoy.
- Respaldo: completo + diferencial + log (modelo FULL) hacia el NAS, con copia fuera de la empresa. Los PDF e imágenes casi no se comprimen, así que el respaldo pesa casi lo mismo que los archivos.
- Rendimiento: el contenido nunca se consulta junto con los datos (tabla aparte, nunca `SELECT *`).
- **Servidor: el mismo que las demás bases** (decidido 2026-11-03). Vigilar memoria de SQL Server, crecimiento del log y del filegroup. Si llega a competir con producción, se mueve a otra instancia cambiando solo `DB_ARCHIVOS_HOST`.
- Se descarta FILESTREAM: TDE no cifra los datos FILESTREAM y PHP no puede usar su API de streaming.
