# GSK Archivos: publicar en QA (fases 1 a 3)

Guía de punta a punta para subir a QA el módulo Archivos y los cambios que trae al chat. Se hace en un solo día,
**en este orden**: el orden importa (el código nuevo necesita las tablas nuevas, y los archivos se migran solo cuando el
código nuevo ya está funcionando).

> En QA: GSK es `qa-gsk.kowi.com.mx`, el chat `chat-gsk.kowi.com.mx` y Archivos será **`archivos-gsk.kowi.com.mx`**
> (un solo nivel bajo `kowi.com.mx`, para que lo cubra el certificado comodín). Carpeta del sitio:
> `E:\inetpub\wwwroot\qa-gsk`. Bases: SQL Server `192.168.4.22` (GSK, CHAT, ARCHIVOS).
>
> Particularidades de QA que ya dieron problemas con el chat (detalle en [docs/chat/PUBLICAR-PRODUCCION.md](../chat/PUBLICAR-PRODUCCION.md)):
> - **Dos PHP**: IIS usa `C:\PHP\v8.2\php-cgi.exe`; los servicios de NSSM (`GSK-Colas`, `GSK-Reverb`) usan
>   `C:\PHP\v8.2.35\php.exe`. Cada uno con su `php.ini`. Los comandos de `artisan` de esta guía, con el de NSSM.
> - `nssm restart` a veces **no mata** el proceso PHP hijo: revisar con
>   `Get-CimInstance Win32_Process -Filter "name='php.exe'" | Select ProcessId, CreationDate, CommandLine`.
> - IIS tiene WebDAV: **no** agregar secciones `modules`/`handlers` al `web.config` (todo el sitio da 500).
>   Archivos manda PUT/DELETE como POST con `X-HTTP-Method-Override`, igual que el chat.

---

## 0. Qué se publica

| Fase | Qué trae | Commits |
| --- | --- | --- |
| 1 | Contenido de los archivos dentro de la base (bloques), contrato del módulo, elementos y vínculos; el chat pasa a elementos | `27cfc17`, `a247868`, `214c656` |
| 2 | App GSK Archivos en su subdominio: login, explorador, carpetas, subir, mover, compartir, búsqueda; `config/domains.php` | `577b2d3` |
| 3 | Papelera, registro de actividad, versiones, cuotas (2 GB / chat 50 GB aviso), Administración, limpieza diaria | (por hacer commit) |

Estado de las bases de QA hoy (192.168.4.22):

| Script | Base | ¿Ya está en QA? |
| --- | --- | --- |
| `Modules/Archivos/database/scripts/2026-10-30_01_base_archivos.sql` | ARCHIVOS | Sí |
| `Modules/Archivos/database/scripts/2026-11-03_02_fase1.sql` | ARCHIVOS | **Sí** (se corrió el 3 de noviembre) |
| `Modules/Archivos/database/scripts/2026-11-03_03_gsk_registro.sql` | GSK | **Sí** (GSK es la misma base para local y QA) |
| `Modules/Archivos/database/scripts/2026-11-03_04_fase3.sql` | ARCHIVOS | **No: correr** |
| `Modules/Chat/database/scripts/2026-11-03_07_archivos_elementos.sql` | CHAT | **No: correr** |

> Todos los scripts se pueden repetir sin dañar nada. Si dudas si uno ya se corrió, córrelo otra vez.

---

## 1. En tu equipo (antes de ir al servidor)

1. Commit de la fase 3 (lo que esté pendiente).
2. Subir la rama `qa` (hoy tiene 4 commits sin subir, más el de la fase 3):
   ```bash
   git push origin qa
   ```
3. Revisar que `npm run build` funcione en tu equipo (si el servidor no tiene Node, se copia `public\build` desde aquí).

---

## 2. DNS, IIS y certificado (pedir a sistemas si no tienes acceso)

1. **DNS:** registro `archivos-gsk.kowi.com.mx` → mismo servidor que `qa-gsk.kowi.com.mx`.
2. **IIS:** en el **mismo sitio** de GSK, agregar el binding `https`, host `archivos-gsk.kowi.com.mx`, puerto 443, con el
   certificado comodín `*.kowi.com.mx`. Opcional: binding `http` que redirija a `https`.
3. **No** hace falta tocar `web.config` (Archivos no usa tiempo real). El límite de subida ya es de 55 MB.

Se puede hacer antes que todo lo demás: mientras el código no esté publicado, ese nombre solo muestra GSK.

---

## 3. Bases de datos (antes del código)

En SSMS, conectado a `192.168.4.22`:

1. `Modules/Archivos/database/scripts/2026-11-03_04_fase3.sql` (base ARCHIVOS): tablas `versiones`, `actividad` y
   `cuotas`, con las cuotas iniciales (general 2 GB bloqueo, CHAT 50 GB aviso). Al final muestra las cuotas cargadas.
2. `Modules/Chat/database/scripts/2026-11-03_07_archivos_elementos.sql` (base CHAT): columna `adjuntos.elemento_id`.

> **Esto no afecta al QA actual:** el código viejo ignora las tablas y la columna nuevas. Pero el código nuevo **falla
> sin ellas** (al subir, al enviar un adjunto en el chat), así que van primero.

Comprobación rápida:
```sql
SELECT name FROM ARCHIVOS.sys.tables ORDER BY name;          -- accesos, actividad, archivos, carpetas, contenidos, cuotas, elementos, permisos, versiones, vinculos
SELECT COL_LENGTH('CHAT.dbo.adjuntos', 'elemento_id');       -- 8 (no NULL)
```

---

## 4. Código en el servidor

En `E:\inetpub\wwwroot\qa-gsk`:

```bat
git switch qa
git pull
composer install --no-dev --optimize-autoloader
npm ci
npm run build
```

- No hay paquetes nuevos de Composer ni de npm, pero `npm run build` **es obligatorio**: la pantalla de Archivos usa
  clases nuevas de Tailwind (sin el build se ve sin estilos).

### 4.1 `.env` de QA

Agregar:
```ini
ARCHIVOS_DOMAIN=archivos-gsk.kowi.com.mx
ARCHIVOS_LIMPIEZA=false        # se enciende en el paso 8, días después
```

Revisar:
```ini
CHAT_DOMAIN=chat-gsk.kowi.com.mx      # ya existía; ahora lo lee config/domains.php
SESSION_DOMAIN=.kowi.com.mx           # ya existía: comparte la sesión con archivos-gsk también
DB_ARCHIVOS_HOST=192.168.4.22         # ya existía
ARCHIVOS_MAX_MB=50
```

Quitar (ya no se usa; si se queda, no pasa nada):
```ini
ARCHIVOS_DISCO=archivos
```

**No** quitar `ARCHIVOS_RUTA` (si está): el disco `archivos` todavía se usa para leer los archivos anteriores hasta el
paso 7.

> No copies tu `.env` local: en local las bases CHAT y ARCHIVOS están en `AUX-DESARROLLO2\SQLEXPRESS` con el puerto
> vacío; en QA siguen en `192.168.4.22`.

### 4.2 Comandos de Laravel (con el PHP de NSSM, `C:\PHP\v8.2.35\php.exe`)

```bat
php artisan optimize:clear
php artisan permission:cache-reset
php artisan optimize
```

Después:
- Reiniciar los servicios: `nssm restart GSK-Colas` y `nssm restart GSK-Reverb`. **Comprobar** con `Get-CimInstance`
  (arriba) que los `php.exe` tengan hora de inicio nueva; si no, `nssm stop` + matar el proceso + `nssm start`.
- Reciclar el grupo de aplicaciones de GSK en IIS (OPcache guarda el código viejo).

---

## 5. Primera revisión (antes de migrar archivos)

Con el código nuevo, los archivos viejos del chat **se siguen viendo** (se leen del disco como antes). Revisar:

1. `https://chat-gsk.kowi.com.mx`: abrir una conversación con imágenes y adjuntos viejos → se ven y se descargan.
2. Mandar una imagen y un PDF nuevos → llegan, con miniatura (estos ya se guardan en la base).
3. `https://archivos-gsk.kowi.com.mx` → abre el login de Archivos (o entra directo si ya hay sesión en GSK).
4. En GSK, el módulo **Archivos** aparece para quien tenga el rol.

Si algo de esto falla, **no sigas al paso 6**: revisa `storage\logs\laravel.log`. Mientras no corras el paso 6, volver
al código anterior (`git checkout bc15757` + build + optimize) deja QA como estaba.

---

## 6. Migrar lo que ya existe (una sola vez, en este orden)

```bat
php artisan archivos:mover-a-bd
php artisan chat:archivos-a-elementos
```

1. **`archivos:mover-a-bd`**: copia a la base el contenido de los archivos que siguen en el disco de QA, verificando cada
   uno con su hash. Debe decir algo como *"N copiados a la base de N pendientes"*.
   - *"no están en este servidor"*: son archivos subidos desde otro servidor (en QA no debería haber; anótalos).
   - *"no coinciden con su hash"*: revisarlos a mano (no se copian; el comando termina con error).
   - Se puede repetir: lo que ya está en la base no se toca. **No borra nada del disco** (eso es el paso 8).
2. **`chat:archivos-a-elementos`**: crea los elementos y vínculos de lo que ya tiene el chat (adjuntos, fotos de
   perfil, de grupo y stickers). Se puede repetir sin duplicar.
   - *"no existe en ARCHIVOS"*: un adjunto que apunta a un archivo que no está; anótalo.

> **Importante:** después del paso 6, el código anterior ya **no** puede leer los archivos migrados. Si hubiera que
> regresar, es hacia adelante (corregir), no hacia atrás.

---

## 7. Pruebas en QA

Con dos usuarios (uno en ventana normal, otro en incógnito):

**Chat**
- [ ] Imágenes y adjuntos viejos se ven y se descargan (ahora desde la base).
- [ ] Mandar imagen, PDF y un archivo de ~20 MB.
- [ ] Reenviar un archivo a otra conversación.
- [ ] Eliminar para todos un mensaje con archivo.
- [ ] Fotos de perfil y de grupo; cambiar la foto de un grupo.
- [ ] Stickers.

**Archivos** (`https://archivos-gsk.kowi.com.mx`; a los usuarios de prueba darles el rol "Archivos")
- [ ] Crear carpeta, subir varios archivos (con barra de avance), renombrar, mover, borrar.
- [ ] Vista previa de imagen y PDF; descargar un Word/Excel.
- [ ] Compartir una carpeta con el otro usuario (ver / editar) y revisar "Compartidos conmigo".
- [ ] "Por origen → Chat": salen las conversaciones con archivos; los archivos con candado.
- [ ] Buscar por nombre.
- [ ] Papelera: restaurar algo.
- [ ] Versiones: subir una nueva y restaurar la anterior.
- [ ] Barra de "Espacio" abajo a la izquierda.
- [ ] Administración (rol "Archivos - Administrador"): cuotas, usuarios con más espacio, registro de actividad (con IP).
- [ ] En celular: entrar e instalar la app (ícono de GSK Archivos).

**Logs**: `storage\logs\laravel.log` y `colas.log` sin errores nuevos.

---

## 8. Días después (cuando todo se vea bien)

1. **Tarea de Windows** (si no existe ya por el chat): Programador de tareas → cada minuto →
   `C:\PHP\v8.2.35\php.exe artisan schedule:run`, iniciando en `E:\inetpub\wwwroot\qa-gsk`. Corre `archivos:limpiar` a
   las 2:30 (papelera de más de 30 días y registro de actividad de más de un año) y la sincronización del chat a las 3:00.
   Sin esta tarea no se rompe nada: solo no se vacía la papelera.
2. **Liberar el disco**: `php artisan archivos:mover-a-bd --borrar` (borra del disco de QA lo que ya está en la base).
3. **Encender la limpieza del contenido** sin uso: `ARCHIVOS_LIMPIEZA=true` en el `.env` + `php artisan optimize`.
   Solo después de haber corrido el paso 6; antes, hay archivos en uso que todavía no tienen vínculo y se borrarían.
   Para probarla a mano una vez: `php artisan archivos:limpiar`.

---

## Si algo falla

| Síntoma | Causa probable | Qué revisar |
| --- | --- | --- |
| `archivos-gsk...` muestra GSK o redirige raro | Falta `ARCHIVOS_DOMAIN` o la caché de configuración vieja | `.env` y `php artisan optimize` |
| Error de certificado en `archivos-gsk...` | Nombre con dos niveles o binding sin certificado | Debe ser `archivos-gsk.kowi.com.mx` con el comodín |
| La pantalla de Archivos sin estilos | Falta `npm run build` | `public\build\manifest.json` reciente |
| Error al subir o al mandar un adjunto: *El nombre de objeto 'cuotas' no es válido* / *El nombre de columna 'elemento_id' no es válido* | Faltan los scripts del paso 3 | Correr `04_fase3.sql` y `07_archivos_elementos.sql` |
| 403 al entrar a Archivos | El usuario no tiene el rol "Archivos" | Core → Usuarios; `permission:cache-reset` |
| Imágenes viejas del chat en blanco después del paso 6 | `mover-a-bd` no copió alguno (*no están en este servidor*) | Salida del comando; el archivo puede estar en el disco de otro servidor |
| Subidas grandes fallan con *pesa más de lo que acepta el servidor* | `php.ini` del PHP de IIS | `upload_max_filesize=50M`, `post_max_size=55M` |
| Cambios que no se ven | OPcache o servicios con código viejo | Reciclar el grupo de aplicaciones; reiniciar los servicios de verdad |

---

## Producción

Mismo orden. Diferencias:
- Correr en la base de producción **todos** los scripts de Archivos (`01`, `02`, `03` en GSK de producción, `04`) y el
  `07` del chat.
- Nombre del subdominio de producción (con el comodín que corresponda) en `ARCHIVOS_DOMAIN`, DNS e IIS.
- Activar **TDE** en la base ARCHIVOS cuando lo aprueben los administradores (bloque comentado al final de
  `2026-11-03_02_fase1.sql`), antes de guardar contratos reales.
