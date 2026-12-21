# Bases de datos de Vitae

SQL Server en `DANIELHT`. Dos bases con la misma estructura:

| Base | Para qué |
|---|---|
| `VITAE` | La app (`DB_DATABASE` en `.env`). |
| `VITAE_TEST` | Los tests (`phpunit.xml`). Cada test corre dentro de una transacción que se deshace al final. |

Las tablas no se crean con migraciones de Laravel: se crean con scripts SQL repetibles (solo agregan lo que falte).

## Orden

| Orden | Script | Qué hace |
|---|---|---|
| 1 | `database/sql/01_VITAE_estructura.sql` | Crea la base: usuarios, roles y permisos (Spatie), módulos, categorías, pantallas, favoritos. Si la base ya existe, no hace nada. |
| 2 | `database/sql/02_VITAE_datos_iniciales.sql` | Módulo Core (administración de usuarios y roles), roles Administrador y Autenticación, y el usuario administrador. |
| 3 | `database/sql/03_VITAE_usuarios.sql` | Columnas de Vitae en `users`: `timezone`, `currency`, `locale`, `daily_tip`, `theme`. |
| 4 | `Modules/Tareas/database/sql/01_tareas.sql` | `tasks` |
| 5 | `Modules/Rutina/database/sql/01_rutina.sql` | `habits`, `habit_logs` |
| 6 | `Modules/Semana/database/sql/01_semana.sql` | `schedule_rows`, `schedule_tags`, `schedule_items`, `schedule_entries`, `week_notes` |
| 7 | `Modules/Diario/database/sql/01_diario.sql` | `journal_entries` |
| 8 | `Modules/Finanzas/database/sql/01_finanzas.sql` | `categories`, `accounts`, `account_rates`, `term_deposits`, `securities`, `security_prices`, `stock_trades`, `transactions`, `net_worth_snapshots` |
| 9 | `Modules/Metas/database/sql/01_metas.sql` | `goals`, `goal_steps` |

Cada script de módulo también registra el módulo en `modulos` (con su categoría, pantalla y permiso: `tareas`, `rutina`,
`semana`, `diario`, `finanzas`, `metas`) y agrega ese permiso a los roles **Administrador** y **Personal**.

## Correrlos todos

```powershell
php -r "echo password_hash('LA_CONTRASEÑA', PASSWORD_BCRYPT), PHP_EOL;"
.\database\sql\instalar.ps1 -BD VITAE -Correo tu@correo.com -Hash '$2y$12$...'
.\database\sql\instalar.ps1 -BD VITAE_TEST
php artisan permission:cache-reset
```

El hash va entre comillas simples para que PowerShell no toque los `$`. No escribas la contraseña en ningún script.

En SSMS también se pueden correr uno por uno en modo SQLCMD (Consulta > Modo SQLCMD), cambiando la línea `:setvar BD`.
Ojo: un `:setvar` dentro del archivo gana sobre `sqlcmd -v`, por eso `instalar.ps1` reescribe esas líneas.

## Reglas para scripts nuevos

- Van en `Modules/<Modulo>/database/sql/` con número consecutivo (`02_...sql`) y `:setvar BD VITAE`.
- Repetibles (`IF OBJECT_ID(...) IS NULL`, `IF COL_LENGTH(...) IS NULL`, `WHERE NOT EXISTS`), dentro de una transacción con `SET XACT_ABORT ON`.
- Fechas en `DATE` y marcas de tiempo en `DATETIME2(3)`: no dependen del idioma del servidor (el tipo `datetime` con
  idioma español lee `'Y-m-d'` como año-día-mes).
- Solo un camino de borrado en cascada hacia cada tabla (SQL Server no admite dos). Las tablas de primer nivel bajan
  en cascada desde `users`; las hijas, desde su padre; lo demás se resuelve en la app.
