# GSK Archivos – Guía de uso (para integrar módulos y para la app)

Referencia rápida para usar el módulo sin volver a leer el código. Cómo se llegó a cada regla está en
[DECISIONES.md](DECISIONES.md); el plan por fases en [PLAN.md](PLAN.md); la publicación en [PUBLICAR-QA.md](PUBLICAR-QA.md).

> **"La API" del módulo es un contrato PHP, no HTTP.** Los demás módulos inyectan `Modules\Archivos\Contratos\Archivos`
> y llaman sus métodos. `routes/api.php` está vacío a propósito. Las rutas HTTP que existen (sección 6) son solo de la
> app GSK Archivos (el explorador) y viven en su subdominio: **ningún módulo debe llamarlas**.

---

## 1. Conceptos en 1 minuto

| Concepto | Tabla (base `ARCHIVOS`) | Qué es |
| --- | --- | --- |
| **Archivo** | `archivos` + `contenidos` | El contenido físico, uno por SHA-256 (sin duplicados). Los bytes van en `contenidos`, en bloques de 2 MB. Nadie fuera del módulo lo toca. |
| **Elemento** | `elementos` | Lo que ve el usuario: nombre, carpeta, dueño, `uuid`. Apunta a un archivo. `modulo = NULL` → personal; `modulo = 'CHAT'` → de un módulo (solo lectura en el explorador). |
| **Vínculo** | `vinculos` | "Este elemento se usa en el registro X del módulo Y" (`tipo` = `chat.mensaje`, `registro_id` = `1520`, `contexto_id` = conversación). Da acceso y evita que la limpieza lo borre. |
| **Tipo de vínculo** | (en memoria, `TiposVinculo`) | Lo registra cada módulo: permiso spatie necesario + resolvedor que dice qué registros ve cada usuario. |
| **Permiso** | `permisos` | Compartir a mano un elemento o carpeta con un usuario o rol (`ver` / `editar` / `administrar`, vencimiento opcional). |
| **Carpeta** | `carpetas` | Solo para archivos personales. `ruta` materializada con ids (`1/5/9`). |
| Versión, Actividad, Cuota | `versiones`, `actividad`, `cuotas` | Últimas 5 versiones, registro de quién hizo qué (1 año), límites de espacio. |

Reglas de oro:
- **Los módulos nunca leen las tablas de ARCHIVOS**; usan el contrato.
- **Archivos nunca lee las tablas de los módulos**; pregunta al resolvedor del módulo.
- Los archivos **nunca tienen URL pública**: el módulo los sirve desde su propia ruta, después de validar sus permisos.

---

## 2. Receta: usar Archivos desde un módulo nuevo

Ejemplo: guardar evidencias de una asignación de InventarioTI.

### 2.1 Registrar el tipo de vínculo (ServiceProvider del módulo, en `boot()`)

```php
use Modules\Archivos\Services\TiposVinculo;

app(TiposVinculo::class)->registrar(
    'inventarioti.asignacion',            // tipo: <modulo>.<registro>, minúsculas
    etiqueta: 'Inventario TI',            // nombre en "Por origen" del explorador
    permiso: 'inventarioti.index',        // spatie: sin él, el usuario no ve nada de este tipo
    resolvedor: AsignacionesResolvedor::class,
    oculto: false,                        // true = no sale en el explorador (fotos de perfil, stickers)
    sensible: false,                      // true = su texto no se indexará para búsqueda (fase 4)
);
```

Si el tipo no está registrado, `vincular()` lanza `InvalidArgumentException`.

### 2.2 Escribir el resolvedor (por lotes)

```php
namespace Modules\InventarioTI\Resolvedores;

use Illuminate\Support\Facades\DB;
use Modules\Archivos\Contratos\Resolvedor;

class AsignacionesResolvedor implements Resolvedor
{
    /** De $registroIds (strings), los que $userId puede ver */
    public function visibles(int $userId, array $registroIds): array
    {
        if (! $registroIds) {
            return [];
        }

        // Los ids viajan como UN JSON con OPENJSON (SQL Server acepta máx. 2100 parámetros)
        return DB::connection('INVENTARIOTI')->table('asignaciones')
            ->whereRaw('id IN (SELECT TRY_CAST(value AS BIGINT) FROM OPENJSON(?))', [json_encode(array_values(array_map('strval', $registroIds)))])
            ->where(/* reglas del módulo */)
            ->pluck('id')->map(fn ($id) => (string) $id)->all();
    }
}
```

- Recibe y devuelve **strings**. Archivos ya revisó el permiso spatie del tipo antes de llamarlo.
- Si todos los que tienen el permiso ven todo: devolver `array_values($registroIds)` (como `Chat\Resolvedores\TodosResolvedor`).
- Opcional: implementar también `Contratos\ConContextos::contextos(int $userId): array` (`contexto_id => nombre`) para
  que "Por origen" agrupe en carpetas (el chat agrupa por conversación). Ejemplo: `Chat\Resolvedores\MensajesResolvedor`.

### 2.3 Subir y vincular

```php
use Modules\Archivos\Contratos\Archivos;

public function __construct(private Archivos $archivos) {}

// Validar con el máximo configurado
$request->validate(['archivo' => 'required|file|max:' . (config('archivos.max_mb') * 1024)]);

$elemento = $this->archivos->subir($request->file('archivo'), auth()->id(), 'INVENTARIOTI');
$this->archivos->vincular($elemento, 'inventarioti.asignacion', (string) $asignacion->id, auth()->id(),
    contextoId: null, etiqueta: null);

// Guardar en la tabla del módulo el id (o uuid) del elemento, como hace el chat con adjuntos.elemento_id
$asignacion->update(['evidencia_elemento_id' => $elemento->id]);
```

`subir()` valida tamaño, extensión bloqueada y cuota (lanza `ValidationException` con la llave `archivo`), comprime
imágenes y genera miniatura. Si el contenido ya existía, reutiliza el archivo físico.

### 2.4 Servir (ver / descargar) desde una ruta del módulo

```php
public function descargar(int $asignacion)
{
    $a = /* buscar y validar con las reglas del módulo; 404 si no le toca */;
    $elemento = $this->archivos->elemento($a->evidencia_elemento_id);   // id o uuid; 404 si no existe

    $this->archivos->registrarActividad($elemento, 'descargar', auth()->id(), 'INVENTARIOTI');

    return $this->archivos->servir($elemento);                          // attachment
    // return $this->archivos->servir($elemento, enLinea: true);        // imágenes/PDF en el navegador
    // return $this->archivos->servir($elemento, enLinea: true, miniatura: true);
}
```

`servir()` **no valida permisos**: los valida quien la llama. Alternativa: `abort_unless($this->archivos->puedeVer(auth()->id(), $elemento), 404)`.

### 2.5 Cuando el módulo borra su registro

```php
$this->archivos->desvincular('inventarioti.asignacion', (string) $asignacion->id, auth()->id());
```

El elemento deja de ser visible por ese vínculo. Con `ARCHIVOS_LIMPIEZA=true`, la tarea diaria borra los elementos de
módulo sin vínculos vigentes y el contenido que ya nadie usa.

### 2.6 Archivos de sistema (no los sube un usuario)

Para contenido generado o que ya tienes en memoria (foto de perfil, PDF generado):

```php
$fisico   = app(\Modules\Archivos\Services\ArchivosService::class)->guardarContenido($bytes, 'perfil.jpg', 'image/jpeg', $userId);
$elemento = $this->archivos->crearElemento($fisico, 'perfil.jpg', $userId, 'CHAT');
$this->archivos->vincular($elemento, 'chat.perfil', (string) $userId, $userId);
```

Registrar ese tipo con `oculto: true`. Patrón completo (reemplazar el anterior si cambió) en
`Modules/Chat/Services/ArchivosChatService::ligar()`.

### 2.7 Checklist de un módulo nuevo

1. Tipo(s) registrados en el ServiceProvider + resolvedor(es).
2. Columna en la tabla del módulo para el `elemento_id` (script SQL en `Modules/<X>/database/scripts/`; preguntar quién lo corre y en qué base).
3. Subir con `subir(..., '<MODULO>')` + `vincular()`.
4. Ruta propia para ver/descargar que valide con las reglas del módulo y llame `servir()`.
5. `desvincular()` al borrar el registro.
6. Opcional: cuota del módulo en Administración (por omisión, sin límite y en modo aviso).

---

## 3. Referencia del contrato `Contratos\Archivos`

Implementado por `Services\ArchivosService` (bind en `ArchivosServiceProvider`). Inyectar siempre **la interfaz**.

| Método | Qué hace | Notas |
| --- | --- | --- |
| `subir(UploadedFile, int $userId, ?string $modulo = null, ?Carpeta $carpeta = null): Elemento` | Guarda contenido + crea elemento | `$modulo` null = personal. Elementos de módulo no van en carpetas (excepción). Personal: renombra a `X (2).pdf` si ya existe. Valida cuota. |
| `nuevaVersion(Elemento, UploadedFile, int $userId): Elemento` | La actual pasa a `versiones` | Mismo contenido → no hace nada. Se guardan las últimas `config('archivos.versiones')`. |
| `crearElemento(Archivo, string $nombre, int $userId, ?string $modulo, ?Carpeta): Elemento` | Elemento para un contenido ya guardado | Usar con `guardarContenido()`. |
| `vincular(Elemento, string $tipo, string $registroId, int $userId, ?string $contextoId, ?string $etiqueta): Vinculo` | Liga al registro | Idempotente (si ya existe vigente, lo devuelve). |
| `desvincular(string $tipo, string $registroId, int $userId): int` | Quita **todos** los vínculos del registro | Devuelve cuántos. Soft delete (`eliminado_at`). |
| `elementosDe(string $tipo, string $registroId): Collection<Elemento>` | Elementos ligados hoy a un registro | Con `archivo` cargado. |
| `elemento(int\|string $id): Elemento` | Por id o uuid | 404 si no existe. **No** filtra los borrados. |
| `nivel(int $userId, Elemento): ?string` | `ver` / `editar` / `administrar` / null | Ver sección 4. |
| `puedeVer(int $userId, Elemento): bool` | `nivel() !== null` | |
| `registrarActividad(Elemento, string $accion, int $userId, ?string $modulo, ?string $detalle): void` | Anota en `actividad` | Acciones válidas en `Entities\Actividad::ACCIONES` (`ver`, `descargar`, `subir`, ...). Nunca lanza error (solo log). |
| `servir(Elemento, bool $enLinea = false, bool $miniatura = false): StreamedResponse` | Respuesta HTTP en streaming | Sin validar permisos. En línea solo jpeg/png/webp/gif/pdf (lo demás se descarga). `Cache-Control: private, max-age=1 año, immutable`. |

Métodos extra de `ArchivosService` (fuera del contrato; si el módulo se separa, habría que agregarlos al contrato):
`guardar(UploadedFile)`, `guardarContenido(string, nombre, mime, userId)`, `miniatura(Archivo)`, `contenido(Archivo): string`
(todo en memoria), `respuesta(Archivo, nombre, enLinea)`, `buscar(int $archivoId)`, `versiones()`, `restaurarVersion()`,
`servirVersion()`. **Obsoletos:** `darAcceso()` y la tabla `accesos` (modelo anterior del chat; se eliminan tras migrar).

---

## 4. Permisos: quién ve qué (`Services\PermisosService`)

Solo usuarios con `users.activo`. Siempre por lotes (`visibles($userId, $elementos)` → `elemento_id => nivel`).

- **Personal** (`modulo` NULL): el dueño → `administrar`. Otros → el nivel más alto compartido con él o sus roles,
  sobre el elemento o cualquier carpeta de su ruta (se hereda). En la papelera (o dentro de una carpeta borrada) solo lo ve el dueño.
- **De módulo**: `ver` si tiene el permiso spatie del tipo **y** el resolvedor dice que ve el registro. Lo compartido a
  mano cuenta solo si además tiene acceso al módulo. Nunca se edita desde el explorador. Los tipos **ocultos no dan acceso** en Archivos (los sirve su módulo).
- Editar (renombrar, mover, versión, borrar): solo personales con `editar` o `administrar`. Compartir: solo `administrar` (el dueño).

---

## 5. Comportamiento del almacenamiento

- Contenido en la base `ARCHIVOS` (conexión `ARCHIVOS`, env `DB_ARCHIVOS_*`), tabla `contenidos` en el filegroup
  `FG_CONTENIDO`, bloques de 2 MB (`Services\Almacen`). Se lee bloque a bloque (no carga 50 MB en memoria).
- Los bytes se enlazan con PDO como binarios (`PDO::SQLSRV_ENCODING_BINARY`); con el binding normal de Laravel se corrompen.
- Deduplicación por SHA-256 (también contra `hash_original` de imágenes ya comprimidas).
- Imágenes jpeg/png/webp: se enderezan por EXIF, se reducen a 1920 px, calidad 80; miniatura de 640 px (320 × 2) si la imagen es mayor.
  Si comprimir no reduce el tamaño, se guarda el original. Más de 40 MP no se procesan.
- `archivos.disco <> 'bd'`: archivo anterior a la fase 1 todavía en disco (`config/filesystems.php`, disco `archivos`); se pasa con `archivos:mover-a-bd`.
- Nombres: se limpian `\ / : * ? " < > |` y control; máximo 200 caracteres. La collation no distingue mayúsculas.

---

## 6. Endpoints HTTP del explorador (solo la app GSK Archivos)

Dominio `config('domains.archivos')` (`ARCHIVOS_DOMAIN`), prefijo `/archivos`, nombres `archivos.*`, grupo `web`
(sesión + CSRF), middleware `AutenticarArchivos` y `can:archivos.index`. En ese subdominio el resto de GSK no responde
(`App\Http\Middleware\SoloRutasApp`). **PUT/DELETE se mandan como POST con `X-HTTP-Method-Override`** (WebDAV de IIS).
Cabeceras: `Accept: application/json`, `X-CSRF-TOKEN`. Helper JS en `explorador/index.blade.php` (~línea 970).

### Listados (GET, JSON)

| Ruta | Nombre | Devuelve |
| --- | --- | --- |
| `/datos/carpeta/{uuid?}` | `datos.carpeta` | `{carpeta, nivel, migas[], carpetas[], archivos[]}` (sin uuid = raíz personal) |
| `/datos/compartidos` | `datos.compartidos` | `{carpetas[], archivos[]}` compartidos directo con él o sus roles |
| `/datos/papelera` | `datos.papelera` | `{carpetas[], archivos[], dias}`; cada uno con `eliminado`, `se_borra` |
| `/datos/uso` | `datos.uso` | `{uso, limite, porcentaje, aviso}` (bytes; `limite` null = sin límite) |
| `/datos/origenes` | `datos.origenes` | `[{tipo, nombre, agrupado}]` tipos visibles para él |
| `/datos/origenes/{tipo}?grupo=&de=todos\|mios\|otros` | `datos.origen` | Agrupado sin `grupo`: `{grupos[{id,nombre}], archivos:[]}`; si no: `{grupo, archivos[]}` |
| `/datos/buscar?q=` | `datos.buscar` | `{carpetas[], archivos[]}` por nombre (mín. 2 letras) |

Forma de cada item:
- carpeta: `{tipo:'carpeta', uuid, nombre, dueno:{id,nombre}, modificado, nivel, editable}`
- archivo: `{tipo:'archivo', uuid, nombre, extension, mime, tamano, imagen, dueno, modificado, modulo, url_ver, url_descargar, nivel, editable}`

### Ver y descargar

`GET /ver/{uuid}` (`?miniatura=1`), `GET /descargar/{uuid}`: validan `puedeVer` (404 si no) y anotan actividad (salvo miniaturas).

### Acciones (JSON)

Los `items` son `[{tipo:'carpeta'|'archivo', uuid}]`, de 1 a 200.

| Método | Ruta | Cuerpo | Notas |
| --- | --- | --- | --- |
| POST | `/subir` | multipart `archivo`, `carpeta?` (uuid) | 201 `{uuid, nombre}` |
| POST | `/carpetas` | `nombre`, `padre?` | 201 `{uuid, nombre}` |
| PUT | `/renombrar` | `tipo`, `uuid`, `nombre` | |
| PUT | `/mover` | `items`, `destino?` (null = raíz) | A la raíz propia solo lo propio; no dentro de sí misma |
| DELETE | `/borrar` | `items` | A la papelera |
| PUT | `/restaurar` | `items` | A su carpeta o a la raíz (renombra si choca) |
| GET / POST | `/versiones/{uuid}` | POST: multipart `archivo` | Lista de versiones (la actual primero) |
| PUT | `/versiones/{uuid}/{n}/restaurar` | | |
| GET | `/versiones/{uuid}/{n}/descargar` | | |
| GET | `/compartir/{carpeta\|archivo}/{uuid}` | | Con quién está compartido |
| POST | `/compartir` | `tipo, uuid, quien: usuario\|rol, quien_id, nivel: ver\|editar, vence?: Y-m-d` | Solo el dueño |
| DELETE | `/compartir/{permisoId}` | | |
| GET | `/candidatos?q=` | | `{usuarios[{id,nombre,detalle}], roles[{id,nombre}]}` |

### Administración (`can:archivos.admin`)

`GET /admin/cuotas`, `POST /admin/cuotas` (`ambito: general|rol|usuario|modulo`, `ambito_id`, `limite_gb` (null = sin límite), `modo: bloqueo|aviso`),
`DELETE /admin/cuotas/{id}`, `GET /admin/actividad?usuario=&accion=&modulo=&desde=&hasta=&q=&pagina=`.

Errores: validación → 422 `{errors:{campo:[...]}}`; sin permiso de ver → 404 (no se revela que existe); ver sin editar → 403 con mensaje.

---

## 7. Configuración, comandos y tareas

`Modules/Archivos/config/config.php` → `config('archivos.*')`:

| Clave | Valor | Env |
| --- | --- | --- |
| `max_mb` | 50 | `ARCHIVOS_MAX_MB` (revisar también `upload_max_filesize`, `post_max_size` y `maxAllowedContentLength` de IIS) |
| `imagenes` | tipos, `ancho_max` 1920, `calidad` 80, `miniatura` 320 | |
| `papelera_dias` / `versiones` / `actividad_dias` | 30 / 5 / 365 | |
| `limpieza` | false | `ARCHIVOS_LIMPIEZA` (encender solo tras `archivos:mover-a-bd` y `chat:archivos-a-elementos`) |
| `extensiones_bloqueadas` | exe, bat, cmd, com, msi, ps1, vbs, js, jar, scr, dll | |

Otros env: `ARCHIVOS_DOMAIN`, `DB_ARCHIVOS_*`, `ARCHIVOS_RUTA` (solo archivos viejos en disco).

Comandos:
- `php artisan archivos:limpiar`: papelera vieja, actividad vieja y (con `limpieza`) elementos sin vínculo y contenido sin uso (24 h de gracia). Programado diario a las 02:30 (requiere `schedule:run`).
- `php artisan archivos:mover-a-bd [--borrar]`: pasa a la base lo que siga en disco en ese servidor.
- `php artisan chat:archivos-a-elementos`: migración del chat al modelo de elementos/vínculos.

Cuotas: personal = la del usuario > la mayor de sus roles > la general (2 GB). Cuenta lo personal vigente + sus versiones;
lo de módulos no cuenta. Módulos: por omisión sin límite y modo aviso (CHAT: 50 GB aviso).

Permisos spatie: `archivos.index` (rol "Archivos") y `archivos.admin` (rol "Archivos - Administrador").

Scripts SQL: la base nueva se crea con `database/sql/02_MTISS_ARCHIVOS_estructura.sql` y la navegación/permisos con
`database/sql/04_MTISS_datos_iniciales.sql`. Los cambios posteriores van en `Modules/Archivos/database/scripts/` (repetibles).

---

## 8. Mapa de archivos

| Qué | Dónde |
| --- | --- |
| Contrato para módulos | `Modules/Archivos/Contratos/{Archivos,Resolvedor,ConContextos}.php` |
| Implementación | `Services/ArchivosService.php` (+ `Almacen`, `PermisosService`, `CuotasService`, `ActividadService`) |
| Registro de tipos | `Services/TiposVinculo.php` (singleton) |
| Explorador | `Services/{ExploradorService,AccionesService,AdministracionService}.php`, `Http/Controllers/*`, `resources/views/explorador/index.blade.php` (Alpine) |
| Limpieza | `Services/LimpiezaService.php`, `Console/Limpiar.php` |
| Ejemplo real de integración | Chat: `Providers/ChatServiceProvider::registerTiposArchivo()`, `Resolvedores/*`, `Services/ConversacionesService::enviarAdjunto()`, `Services/ArchivosChatService.php`, `Http/Controllers/AdjuntosController.php` |

## 9. Trampas conocidas

- Pasar `registro_id` / `contexto_id` siempre como **string** (`(string) $id`).
- Más de 2100 ids en una consulta revienta SQL Server: usar `OPENJSON` o lotes de 500.
- `elemento()` devuelve también elementos en la papelera; si importa, revisar `eliminado_at` o usar `puedeVer()`.
- `servir()` no valida permisos.
- Para un elemento de módulo, `nuevaVersion()` solo la debe llamar el módulo dueño.
- El `uuid` se genera en PHP (`creating`), no en la base: no insertar elementos/carpetas con SQL directo sin uuid.
- Un tipo registrado con un resolvedor que no implementa `Resolvedor` lanza excepción al arrancar.
