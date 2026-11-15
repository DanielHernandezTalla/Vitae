# AGENTS.md

ERP MTISS (copy of GSK with Core, Archivos and Notas): Laravel 11 + Blade + SQL Server (multiple connections). UI entirely in Spanish.

## Commands
- Build assets: `npm run build` — REQUIRED after adding/changing Tailwind classes. Tailwind only emits classes it can find; many arbitrary/`!`/state classes must be added to `safelist` in `tailwind.config.js`.
- Clear/cache views: `php artisan view:clear` then `php artisan view:cache` — use to validate Blade syntax after edits.
- Lint a PHP file: `php -l <path>`.
- Routes: `php artisan route:list --name=<pattern>`. If a newly added route does not appear, run `php artisan route:clear`.
- Format: `vendor/bin/pint` (Laravel Pint), no `pint.json` (defaults).
- Tests: `php artisan test` (PHPUnit; `tests/Feature`, `tests/Unit`). There are effectively no tests in the repo — do not assume a suite exists.
- After adding a module: `composer dump-autoload` then `php artisan optimize:clear`.

## Architecture
- nwidart/laravel-modules. Active modules in `modules_statuses.json`: Core, Archivos, Notas. Namespaces are manually listed in `composer.json` `autoload.psr-4` — adding a module requires adding its namespace there too.
- Module code lives in `Modules/<Name>/` (controllers, routes, entity models, views). Module views resolve via the `calidad::`, `core::`, etc. namespace (e.g. `view('calidad::microbiologicos.captura')`) from `Modules/<Name>/resources/views/`.

## Database (high risk)
- SQL Server via `sqlsrv` driver. Multiple connections in `config/database.php`, each with its own env prefix: `sqlsrv` (default), `ARCHIVOS`, `NOTAS`. Select non-default ones explicitly.
- `type_permissions` table drives navigation. Its columns are managed partly outside migrations (`description`, `target` exist in DB; do not recreate). Check `Schema::getColumnListing('type_permissions')` before assuming a column/migration exists.

## Navigation / UI conventions (this is not stock Laravel)
- New layout: `x-app-module-layout` (props `title`, `modulo`, `modulos`, `dashboard`, `carousel`). Renders `x-topbar` + optional sticky `x-module-carousel`; no sidebar. The scroll container is `<div class="relative flex-1 overflow-y-auto">`.
- `$modulo` / `$modulos` are shared globally by `CoreServiceProvider` (`View::composer('*')`) using `request()->segment(1)` matched against `LOWER(modulos.name)`. For `/` it is `null`.
- Standard screen structure: `<div class="dsh-card m-4">` + `<x-page-header>` + `<div class="mt-4 border-t border-gray-100 pt-4"></div>` + content.
- Reusable components: `resources/views/components/{page-header,module-home,module-carousel,topbar,form/*,tablas/*,molecules/*}.blade.php`. `x-form.text/select/date` accept `:full="true"` to take full width. `x-molecules.form-filter` supports `layout="sidebar"|"responsive"|"grid"` (`grid` = card header + responsive grid, used by Rutas reports).
- Tables use `dsh-table` / `dsh-table-wrap` from `resources/css/dashboard.css` (dark header, zebra + hover). The legacy `x-tablas.table` component now also renders `dsh-table`.
- `resources/css/tables.css` / `layout.css` load ONLY in the legacy `app.blade.php` layout, not in `x-app-module-layout`. Legacy table CSS does not affect new screens.
- Alpine.js is loaded from CDN in the layout. Use `x-cloak` for initially-hidden elements; the global `[x-cloak]{display:none!important}` rule lives in `dashboard.css`.
- Module home screens (`x-module-home`) show only screens whose `route_name` exists as a registered route; the `target` column controls `_self`/`_blank`.

## Data / permissions
- Permissions via spatie/laravel-permission; permission names look like `datos.typepermissions.index`. Controllers gate actions with `$this->middleware('can:...')`.
- `App\Helpers\PermissionHelper::getUserPermissions()` (autoloaded via composer `files`) is the standard way to read the current user's permission list; Blade uses `PermissionHelper::getUserPermissions()` too.
- Flash/alerts use the global JS helper `showAlert(type, message)`, defined in `resources/views/components/alerts.blade.php` and included via `<x-alerts />` in the layout.
