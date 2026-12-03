# Scripts para MySQL

Copia en MySQL de los scripts de SQL Server. Cada carpeta `database/sql/` (Core y cada módulo) tiene su
subcarpeta `mysql/` con **el mismo nombre de archivo** y el mismo orden. Los de SQL Server se quedan donde estaban.

| SQL Server (SSMS, modo SQLCMD) | MySQL (Workbench o `mysql`) |
|---|---|
| `database/sql/01_VITAE_estructura.sql` | `database/sql/mysql/01_VITAE_estructura.sql` |
| `Modules/Finanzas/database/sql/02_finanzas_fase4a.sql` | `Modules/Finanzas/database/sql/mysql/02_finanzas_fase4a.sql` |

El orden y lo que hace cada script es el mismo que en [`../README.md`](../README.md).

**Si cambias un script, cambia los dos** (SQL Server y MySQL).

## Bases

Una sola base para la app y otra igual para los tests:

| Base | Para qué |
|---|---|
| `VITAE` | La app (`DB_DATABASE` en `.env`). |
| `VITAE_TEST` | Los tests (`phpunit.xml`). |

## Requisitos

- **MySQL 8.0.16 o más nuevo, o MariaDB 10.8 o más nuevo** (Hostinger usa MariaDB 11.8). Los `CHECK` se validan
  desde esas versiones. Juego de caracteres `utf8mb4`, intercalación `utf8mb4_unicode_ci` (sin distinguir
  mayúsculas, como SQL Server; ojo: tampoco distingue acentos, así que en los índices únicos "Café" y "Cafe" chocan).
- **Hosting compartido (Hostinger)**: la base se crea en el panel (con prefijo, p. ej. `u552137685_vitae`) y no con
  SQL. Corre el 01 sin la línea `CREATE DATABASE` y cambia el `USE VITAE;` de cada script por tu nombre
  (`instalar-mysql.ps1 -SinCrearBase` hace las dos cosas). Las funciones `afiliaciones` / `afiliaciones_user` del 01
  pueden fallar por falta de privilegio SUPER con binlog activo; la app no las usa: `-SinFunciones` las omite.

## Cómo correrlos

### Todos, con el instalador (PowerShell)

La contraseña de MySQL va en la variable de entorno `MYSQL_PWD` (el cliente `mysql` la lee de ahí); nunca como
parámetro ni dentro de un script. Usa el `mysql.exe` de MySQL Workbench 8.0 CE (o el que haya en el `PATH`).

```powershell
php -r "echo password_hash('LA_CONTRASEÑA', PASSWORD_BCRYPT), PHP_EOL;"
$env:MYSQL_PWD = '<contraseña de MySQL>'
.\database\sql\instalar-mysql.ps1 -BD VITAE -Usuario root -Correo tu@correo.com -Hash '$2y$12$...'
.\database\sql\instalar-mysql.ps1 -BD VITAE_TEST -Usuario root
# Hostinger (base ya creada en el panel)
.\database\sql\instalar-mysql.ps1 -BD u552137685_vitae -Servidor <host> -Usuario u552137685_vitae -SinCrearBase -Correo tu@correo.com -Hash '$2y$12$...'
Remove-Item Env:MYSQL_PWD
php artisan permission:cache-reset
```

Parámetros: `-BD`, `-Servidor` (localhost), `-Puerto` (3306), `-Usuario` (root), `-Correo`, `-Hash`,
`-SinCrearBase`, `-SinFunciones`. El instalador reescribe en una copia temporal el `USE VITAE;` (y el
`CREATE DATABASE`) con el nombre de la base y llena `@AdminCorreo` / `@AdminHash`; corre con
`--default-character-set=utf8mb4` y se detiene en el primer error. El hash va entre comillas simples para que
PowerShell no toque los `$`.

### Uno por uno

- **Nombre de la base**: va en la primera línea útil de cada script (`USE VITAE;`; el 01 también lo trae en
  `CREATE DATABASE`). Para `VITAE_TEST` u otro nombre, cámbialo ahí.
- **Workbench**: abre el archivo y ejecuta todo el script (rayo sin cursor), no solo la línea actual.
- **Consola**:

```bash
mysql -u root -p --default-character-set=utf8mb4 < database/sql/mysql/01_VITAE_estructura.sql
```

- Todos se pueden correr más de una vez: solo agregan lo que falte (el 01 usa `CREATE DATABASE IF NOT EXISTS` y
  `CREATE TABLE IF NOT EXISTS`, y reemplaza las dos funciones).
- En el 02 llena `@AdminCorreo` y `@AdminHash` para crear el administrador en `VITAE`; en `VITAE_TEST` déjalos
  vacíos (los tests crean sus propios usuarios).

### Diferencia importante: "todo o nada"

En MySQL, `CREATE TABLE` / `ALTER TABLE` confirman la transacción en curso (commit implícito). Por eso las tablas
se crean antes del `START TRANSACTION` y los scripts solo son "todo o nada" en la parte de datos (menús, permisos,
roles). Si uno falla a la mitad, corrige y córrelo otra vez: solo agrega lo que falte.

## Usuario de la aplicación

```sql
CREATE USER 'usr_vitae'@'%' IDENTIFIED BY '<contraseña>';
GRANT SELECT, INSERT, UPDATE, DELETE ON VITAE.*      TO 'usr_vitae'@'%';
GRANT SELECT, INSERT, UPDATE, DELETE ON VITAE_TEST.* TO 'usr_vitae'@'%';
```

En el `.env`: `DB_CONNECTION=mysql`, puerto 3306 y el usuario de la base. Para volver a SQL Server basta poner
`sqlsrv` y el puerto 1433. En Hostinger el usuario y sus permisos se crean en el panel.

## Equivalencias usadas en la conversión

| SQL Server | MySQL |
|---|---|
| `:setvar BD VITAE` + `USE [$(BD)]` | `USE VITAE;` |
| `:setvar ADMIN_CORREO` / `ADMIN_HASH` | `SET @AdminCorreo := '';` / `SET @AdminHash := '';` |
| `GO` | `;` |
| `[dbo].[tabla]`, `dbo.tabla` | `tabla` (con `` ` `` solo si choca con una palabra de MySQL, p. ej. `` `date` ``) |
| `INT IDENTITY(1,1)` / `BIGINT IDENTITY(1,1)` | `INT AUTO_INCREMENT` / `BIGINT AUTO_INCREMENT` (con signo, igual que en SQL Server, para que las llaves foráneas coincidan) |
| `NVARCHAR(n)` / `VARCHAR(n)` | `VARCHAR(n)` (utf8mb4) |
| `NVARCHAR(MAX)` / `VARCHAR(MAX)` | `LONGTEXT` |
| `BIT` | `TINYINT(1)` |
| `TINYINT` | `TINYINT UNSIGNED` (0 a 255, como en SQL Server) |
| `DATETIME` / `DATETIME2(0)` | `DATETIME` |
| `DATETIME2(n)` | `DATETIME(n)` (7 → 6, el máximo de MySQL) |
| `TIME(0)` | `TIME` |
| `UNIQUEIDENTIFIER` | `CHAR(36)` |
| `SYSDATETIME()`, `GETDATE()` | `NOW(3)` / `NOW()` (`CURRENT_TIMESTAMP` en `DEFAULT`) |
| `ISJSON(x) = 1` | `JSON_VALID(x)` |
| `'a' + 'b'` | `CONCAT('a', 'b')` |
| `IF OBJECT_ID(...) IS NULL CREATE TABLE` + `CREATE INDEX` | `CREATE TABLE IF NOT EXISTS` (índices y llaves dentro del `CREATE TABLE`) |
| `IF COL_LENGTH(...) IS NULL ALTER TABLE ... ADD` | consulta a `information_schema` + `PREPARE` (MySQL no tiene `ADD COLUMN IF NOT EXISTS`) |
| `FROM (VALUES (...), (...)) v (a, b)` | `FROM (SELECT ... AS a, ... AS b UNION ALL SELECT ...) v` |
| `DECLARE @x` | variable de sesión `@x` |
| `DECLARE @Pantallas TABLE (...)` | tabla derivada (`SELECT ... UNION ALL ...`) repetida en cada `INSERT` |
| `UPDATE a SET ... FROM a JOIN b` | `UPDATE a JOIN b SET ...` |
| índice filtrado `WHERE col IS NOT NULL` | índice normal (en MySQL un `UNIQUE` ya admite varios `NULL`) |
| `WITH (PAD_INDEX...)`, `ON [PRIMARY]`, `SET ANSI_NULLS`, `ALTER DATABASE SET ...` | se quitan |
| `THROW` / `RAISERROR` / `SET NOEXEC ON` | `SIGNAL SQLSTATE '45000'` dentro de un procedimiento temporal, o se quita si solo protegía el modo SQLCMD |
| `BEGIN TRAN` / `SET XACT_ABORT ON` | `START TRANSACTION` (el cliente `mysql` se detiene en el primer error y la conexión deshace lo pendiente) |
| funciones `dbo.*` | `DROP FUNCTION IF EXISTS` + `CREATE FUNCTION` con `DELIMITER $$` |
| `'App\Models\User'` | `'App\\Models\\User'` (en MySQL la diagonal inversa escapa) |
