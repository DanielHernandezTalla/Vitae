# Bases de datos de ERP MTISS

Scripts para crear desde cero las 3 bases de SQL Server. Se hicieron a partir de la estructura de GSK, ARCHIVOS y NOTAS
(copias en `referencia_gsk/`, solo como consulta: no se corren).

| Orden | Script | Base | Qué hace |
|---|---|---|---|
| 1 | `01_MTISS_estructura.sql` | MTISS | Usuarios, roles y permisos (spatie), módulos, categorías, pantallas, favoritos, sistemas. Sin el esquema `kofanor` de GSK. |
| 2 | `02_MTISS_ARCHIVOS_estructura.sql` | MTISS_ARCHIVOS | Tablas de Archivos y el filegroup `FG_CONTENIDO` (contenido de los archivos). |
| 3 | `03_MTISS_NOTAS_estructura.sql` | MTISS_NOTAS | Tablas de Notas. |
| 4 | `04_MTISS_datos_iniciales.sql` | MTISS | Módulos Core y Herramientas, sus pantallas y permisos, roles y el usuario administrador. |
| 5 | `05_MTISS_colores_marca.sql` | MTISS | Solo si corriste el 04 antes del 2026-11-15 (tarde): pasa Core y Herramientas a los colores de la identidad MTISS. |
| 6 | `06_MTISS_quitar_tipos_usuario.sql` | MTISS | Solo si corriste el 01 o el 04 antes del 2026-11-15 (noche): quita la pantalla Tipos de usuario, sus permisos, la columna `users.type_user_id` y la tabla `type_users`. |

- Los scripts 01 a 03 crean la base y se detienen sin hacer nada si ya existe. Los archivos `.mdf`/`.ldf`/`.ndf` quedan
  en la carpeta de datos por defecto del servidor.
- El 04 se puede correr más de una vez (solo agrega lo que falte). **Antes**, llena `@AdminCorreo` y `@AdminHash`.
  El hash se genera en la carpeta del proyecto (no escribas la contraseña en el script):

```bash
php -r "echo password_hash('LA_CONTRASEÑA', PASSWORD_BCRYPT), PHP_EOL;"
```

## Usuario de la aplicación

Los scripts no crean el usuario de SQL Server (en GSK era `usr_app`). Si la app va a entrar con uno propio, créalo
y dale acceso a las 3 bases (cambia el nombre y la contraseña):

```sql
USE [master];
CREATE LOGIN [usr_mtiss] WITH PASSWORD = N'<contraseña>', CHECK_POLICY = ON;
GO
USE [MTISS];          CREATE USER [usr_mtiss] FOR LOGIN [usr_mtiss]; ALTER ROLE db_datareader ADD MEMBER [usr_mtiss]; ALTER ROLE db_datawriter ADD MEMBER [usr_mtiss];
GO
USE [MTISS_ARCHIVOS]; CREATE USER [usr_mtiss] FOR LOGIN [usr_mtiss]; ALTER ROLE db_datareader ADD MEMBER [usr_mtiss]; ALTER ROLE db_datawriter ADD MEMBER [usr_mtiss];
GO
USE [MTISS_NOTAS];    CREATE USER [usr_mtiss] FOR LOGIN [usr_mtiss]; ALTER ROLE db_datareader ADD MEMBER [usr_mtiss]; ALTER ROLE db_datawriter ADD MEMBER [usr_mtiss];
GO
```

## Después

En el `.env`: `DB_DATABASE=MTISS`, `DB_ARCHIVOS_DATABASE=MTISS_ARCHIVOS`, `DB_NOTAS_DATABASE=MTISS_NOTAS` (más host,
usuario y contraseña de cada una). Luego:

```bash
php artisan optimize:clear
php artisan permission:cache-reset
```

Los cambios a la estructura de aquí en adelante van como scripts repetibles en `Modules/<Modulo>/database/scripts/`
(o aquí, si son del Core).
