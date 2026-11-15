# GSK Archivos – Plan general

Plan de implementación del módulo, ajustado al código actual y a las decisiones de [DECISIONES.md](DECISIONES.md).
El diseño original es `modulo-archivos.md`; aquí está cómo se aterriza en GSK.

## 1. Qué es

Un módulo central de archivos con dos caras:

- **Servicio interno** (`ArchivosService`): lo usan los demás módulos para guardar, ligar y servir archivos. Hoy ya lo usa el chat.
- **App GSK Archivos** (`archivos.<dominio>`): explorador tipo Drive donde cada usuario ve sus archivos, los compartidos y los de los módulos a los que tiene acceso.

El contenido vive en SQL Server (base `ARCHIVOS`, mismo servidor que las demás, protegida con TDE). El NAS solo recibe los respaldos.

## 2. Arquitectura

```
Módulos (Chat, InventarioTI, Legal...)          App GSK Archivos (explorador)
        │  guardar / vincular / servir                  │  listar, subir, compartir, papelera
        ▼                                               ▼
                 ArchivosService (contrato)
        ├─ Almacen: guarda y lee el contenido en bloques (BD)
        ├─ Permisos: dueño, compartidos, vínculos (pregunta al módulo dueño)
        ├─ RegistroVinculos: tipos que registra cada módulo
        └─ Auditoría, cuotas, versiones
                              │
                              ▼
               Base ARCHIVOS (SQL Server + TDE)
        metadatos (filegroup PRIMARY) │ contenido en bloques (FG_CONTENIDO)
```

- **Los módulos nunca leen las tablas de ARCHIVOS**: solo usan el servicio.
- **Archivos nunca lee las tablas de otros módulos**: les pregunta mediante un *resolvedor* que cada módulo registra.
- Si un día el módulo se separa, se le pone una API encima con el mismo contrato.

## 3. Modelo de datos (base ARCHIVOS)

| Tabla | Para qué | Columnas principales |
| --- | --- | --- |
| `archivos` *(existe)* | Contenido físico, uno por SHA-256 | + `miniatura_id`, `bloques`; `disco` = `bd`; `ruta` deja de usarse |
| `contenidos` *(nueva, FG_CONTENIDO)* | Bytes del archivo en bloques de ~2 MB | `archivo_id`, `numero`, `datos VARBINARY(MAX)`; PK (archivo_id, numero) |
| `elementos` | Lo que ve el usuario | `id` BIGINT, `uuid`, `archivo_id`, `nombre`, `extension`, `carpeta_id`, `dueno_id`, `modulo` (NULL = personal), `version`, fechas, `eliminado_at` |
| `carpetas` | Árbol de carpetas personales | `id`, `uuid`, `nombre`, `padre_id`, `ruta` (`1/5/9`), `dueno_id`, fechas, `eliminado_at` |
| `vinculos` | En qué registro de otro módulo se usa un elemento | `elemento_id`, `tipo` (`chat.mensaje`), `registro_id`, `contexto_id` (p. ej. la conversación), `etiqueta`, `vinculado_por`, `creado_at`, `eliminado_at` |
| `permisos` | Compartir con usuarios o roles | `elemento_id` o `carpeta_id`, `usuario_id` o `rol_id`, `nivel` (ver/editar/administrar), `otorgado_por`, `vence_at`, `revocado_at` |
| `versiones` | Versiones anteriores (máx. 5) | `elemento_id`, `archivo_id`, `numero`, `subido_por`, `creado_at` |
| `textos` | Texto extraído para buscar (fase 4) | `archivo_id`, `texto` |
| `auditoria` | Quién hizo qué | `elemento_id`, `usuario_id`, `accion`, `modulo`, `ip`, `creado_at` |
| `cuotas` | Límites de espacio | `ambito` (general/rol/usuario/módulo), `ambito_id`, `limite_bytes`, `modo` (bloqueo/aviso) |
| `accesos` *(existe)* | Modelo anterior del chat | Se convierte a `vinculos` y después se elimina |

Reglas:

- Nombre único por carpeta: índice filtrado `(dueno_id, carpeta_id, nombre) WHERE eliminado_at IS NULL`.
- Un `archivos` sin `elementos`, `versiones` ni miniatura que lo use se puede purgar (tarea nocturna).
- Todo en la misma base: el registro y su contenido se guardan en una sola transacción.

## 4. El servicio (contrato para los módulos)

Implementado en `Modules/Archivos/Contratos/Archivos.php` (lo implementa `ArchivosService`; se inyecta por la interfaz):
`subir`, `crearElemento`, `vincular`, `desvincular`, `elemento` (id o uuid), `nivel`, `puedeVer`, `servir`.
`nuevaVersion` llega en la fase 3.

Cada módulo registra sus tipos en su ServiceProvider:

```php
app(TiposVinculo::class)->registrar('chat.mensaje', etiqueta: 'Chat', permiso: 'chat.index',
    resolvedor: ChatResolvedor::class, oculto: false, sensible: false);
```

El resolvedor (`Contratos/Resolvedor.php`) responde **por lotes**: `visibles(int $userId, array $registroIds): array`.
Para los listados de la fase 2 se agregará algo como `contextos(int $userId)` (p. ej. conversaciones donde participa),
y los IDs viajarán como un solo JSON con `OPENJSON`, por el límite de 2100 parámetros de SQL Server.

## 5. Permisos: quién ve qué

Un usuario **activo** puede ver un elemento si:

1. es el dueño y el elemento es personal, o
2. tiene un permiso vigente sobre el elemento o sobre una carpeta de su ruta (a él o a uno de sus roles), o
3. el elemento tiene un vínculo cuyo módulo le da acceso: tiene el permiso spatie del tipo **y** el resolvedor dice que ve ese registro.

- Se valida en el servidor (Policy `ElementoPolicy`) en cada listado, búsqueda y descarga.
- Elementos de módulo (`modulo` no nulo): solo lectura en el explorador. Se pueden descargar y, si el tipo lo permite, compartir. Renombrar, mover, reemplazar y borrar solo desde el módulo.

## 6. La app (explorador)

- Subdominio desde `config/domains.php` (`ARCHIVOS_DOMAIN`), con middleware genérico de subdominio (el actual `SoloRutasChat` generalizado) y login con `<x-auth.shell pwa="archivos">`.
- Blade + Alpine, layout propio como el del chat, sin SPA.
- Secciones:
  - **Mis archivos**: carpetas y archivos personales; subir, crear carpeta, renombrar, mover, borrar.
  - **Compartidos conmigo**.
  - **Por origen**: Chat (por conversación), Inventario, etc., armado con `vinculos`, con filtro propio / compartido.
  - **Papelera** (30 días).
  - **Búsqueda** por nombre (fase 2) y dentro del texto (fase 4).
- Panel de detalle: vista previa (imágenes, PDF), versiones, compartir, actividad.
- Administración (cuotas, auditoría completa): pantallas en GSK con permiso `archivos.admin`.
- Permisos spatie: `archivos.index` (usar la app), `archivos.admin`.

## 7. Procesos en segundo plano

- **Cola `archivos`** (servicio NSSM `GSK-Colas`): miniaturas, extracción de texto.
- **Tareas programadas** (requieren una tarea de Windows con `php artisan schedule:run`):
  - purgar la papelera de más de 30 días;
  - purgar contenido físico sin referencias;
  - depurar auditoría de más de un año;
  - alertas de cuota (80 %, 95 %, más de 100 %).

## 8. Migración de lo que ya existe

1. Mover los archivos actuales del disco a `contenidos` (comando `archivos:mover-a-bd`; hoy son ~30 archivos, 1 MB en desarrollo).
2. Chat: crear `elementos` y `vinculos` para lo que hoy está en `accesos` (con un comando de artisan, no en el script SQL, porque necesita datos de la base CHAT):
   - adjuntos y miniaturas → `chat.mensaje` (contexto = conversación);
   - fotos de grupo → `chat.grupo`; stickers → `chat.sticker`; fotos de perfil → `chat.perfil` (hoy no tienen acceso registrado).
3. Chat: agregar `elemento_id` en `adjuntos` (base CHAT) y usar el nuevo contrato.
4. Después: InventarioTI (firmas y PDFs en base64 en su base) y fotos de perfil de Core (disco `public`).

## 9. Fases

| Fase | Contenido | Entregables |
| --- | --- | --- |
| **1. Base** | Almacenamiento en BD, contrato, vínculos, permisos por vínculo, migración del chat | Script `2026-11-03_02_fase1.sql`, servicio nuevo, registro de tipos, resolvedor del chat, comando de migración, TDE |
| **2. Explorador** | App en subdominio, carpetas, Mis archivos, Compartidos, Por origen, compartir, búsqueda por nombre, solo lectura de módulos | `config/domains.php`, middleware genérico, pantallas, Policy |
| **3. Control** | Papelera, miniaturas en cola, versiones, cuotas, auditoría, tareas programadas | Jobs, comandos programados, pantallas de administración |
| **4. Búsqueda en texto** | Extracción en cola e índice de texto completo (sin módulos sensibles) | Instalar Full-Text Search en SQL Server, librerías de PDF/Word |
| **5. Opcional** | Word/Excel a PDF con LibreOffice, video MP4 | — |

## 9.1 Fase 2 en pasos

1. **La app**: `config/domains.php` (`GSK_DOMAIN`, `CHAT_DOMAIN`, `ARCHIVOS_DOMAIN`) y el chat leyendo de ahí; middleware
   genérico de subdominio (reemplaza a `SoloRutasChat`); rutas de Archivos en su subdominio; login con
   `<x-auth.shell pwa="archivos">`; layout propio; registro en GSK (módulo, pantalla, permisos `archivos.index` /
   `archivos.admin`, rol "Archivos") con un script para la base GSK.
2. **Consultas del explorador** (`ExploradorService`): Mis archivos (carpeta actual + migas), Compartidos conmigo,
   Por origen (por tipo visible; el chat agrupado por conversación, con `contextos()` en el resolvedor), búsqueda por
   nombre. Siempre filtrando por permisos en el servidor y por lotes.
3. **Acciones**: subir (varios, hasta 50 MB), crear carpeta, renombrar, mover, borrar (a la papelera; la pantalla de
   papelera es de la fase 3), ver / descargar, compartir con usuarios y roles. Archivos de módulo: solo ver y descargar.
4. **Pantallas**: explorador en lista (y cuadrícula), panel de detalle, diálogo de compartir, subida con avance.
5. **Pruebas** con usuarios reales de GSK y datos que se deshacen.

## 9.2 Fase 3 en pasos

1. **Script SQL** (base ARCHIVOS): `versiones`, `actividad`, `cuotas` (con 2 GB general y 50 GB aviso para CHAT).
2. **Registro de actividad**: ver, descargar, subir, renombrar, mover, compartir, dejar de compartir, borrar, restaurar y
   nueva versión, desde el explorador y las descargas de los módulos (no las imágenes que el chat muestra en línea).
3. **Papelera**: pantalla, restaurar (a su carpeta o a la raíz si ya no existe) y tarea diaria que borra lo de más de
   30 días; limpieza del contenido físico sin referencias (apagada hasta migrar cada servidor) y del registro de más
   de un año.
4. **Versiones**: subir una nueva versión encima de un archivo, ver y restaurar las anteriores (máximo 5).
5. **Cuotas**: uso por usuario y por módulo, bloqueo o aviso al subir, barra de uso en la app.
6. **Administración** (`archivos.admin`): cuotas (general, por rol, por usuario, por módulo) y registro de actividad.
7. **Pruebas** y guía de publicación de las fases 1 a 3 en QA.

## 10. Infraestructura

| Tema | Estado | Responsable |
| --- | --- | --- |
| TDE en `ARCHIVOS` | Puede esperar; activarlo **antes de guardar contratos reales** en producción. No requiere cambios de código. | Administradores (por consultar) |
| Respaldos hacia el NAS | Completo + diferencial + log, con copia fuera de la empresa | Administradores |
| Actualizar SQL Server 2019 (RTM 15.0.2000.5) | Por comentar | Administradores |
| Filegroup `FG_CONTENIDO` | Va en el script de la fase 1 | Script (lo corre el usuario) |
| DNS y binding de IIS para la app | Igual que el chat: registro `archivos-gsk...` (un solo nivel por el certificado comodín), binding https en el **mismo sitio** de GSK. No hace falta tocar `web.config`. | Fase 2 |
| Límites de subida | Subida por partes desde el explorador: cada petición pesa unos MB, así que **no hay que subir** los límites de PHP ni de IIS (siguen en 50/55 MB por el chat). El tamaño máximo por archivo se controla en `config('archivos')`. | Fase 2 |
| Full-Text Search | Instalar antes de la fase 4 | Administradores |
| Tarea de Windows para `schedule:run` | Antes de la fase 3 | Administradores |
