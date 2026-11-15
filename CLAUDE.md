# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

ERP MTISS: Laravel 11 + Blade + SQL Server (multiple connections), PHP ^8.2. The UI is entirely in Spanish. See also `AGENTS.md`, which covers the same conventions.

This project started as a copy of GSK (Gestor de Servicios Kowi, `C:\inetpub\wwwroot\GSK`) on 2026-11-15, keeping only the Core, Archivos and Notas modules plus the shared layout, components, roles/permissions and navigation. Internal keys such as the PWA key `gsk`, `gsk-mark*.svg` and the localStorage prefix `gsk:` were left as they are.

## Commands
- Assets: `npm run dev` (Vite) / `npm run build`. A build is REQUIRED after adding or changing Tailwind classes. Tailwind only emits classes it can find, so many arbitrary, `!` and state classes must be added to `safelist` in `tailwind.config.js`. Vite entry points are listed in the root `vite.config.js`.
- Validate Blade after edits: `php artisan view:clear` then `php artisan view:cache`.
- Lint one PHP file: `php -l <path>`. Format: `vendor/bin/pint` (defaults, no `pint.json`).
- Routes: `php artisan route:list --name=<pattern>`. If a new route is missing, run `php artisan route:clear`.
- Tests: `php artisan test`, or run a single test with `php artisan test --filter=<TestName>`. Only the default `ExampleTest`s exist, so don't assume there is a real suite.
- New module: `php artisan module:make <Name>`, add `"Modules\\<Name>\\": "Modules/<Name>/"` to `composer.json` `autoload.psr-4` (namespaces are listed by hand), then run `composer dump-autoload` and `php artisan optimize:clear`.

## Architecture
- **Modules** (nwidart/laravel-modules): active modules are listed in `modules_statuses.json`: Core, Archivos, Notas. Each `Modules/<Name>/` has `Http/Controllers`, `Entities` (models), `Providers/{<Name>ServiceProvider,RouteServiceProvider}.php`, `routes/web.php`, and `resources/views`.
- **Module routes** load under the `web` middleware through each module's `RouteServiceProvider`. By convention the routes are wrapped in `Route::prefix('<modulo>')->middleware('verified')->name('<modulo>.')`. The URL prefix must match `LOWER(modulos.name)` in the DB (see Navigation below).
- **Module views** resolve by namespace: `view('calidad::microbiologicos.captura')` → `Modules/Calidad/resources/views/microbiologicos/captura.blade.php`.
- Screens live only in modules (no legacy `app/Http/Controllers/<Name>` layer).
- **Authorization**: spatie/laravel-permission, with permission names like `datos.typepermissions.index`. Controllers gate actions with `$this->middleware('can:...')`. To read the current user's permissions, use `App\Helpers\PermissionHelper::getUserPermissions()` (autoloaded through composer `files`, and also used in Blade).

## Database (high risk)
- SQL Server through the `sqlsrv` driver. Connections are defined in `config/database.php`, each with its own env prefix: `sqlsrv` (default, main DB), `ARCHIVOS`, `NOTAS`. Select non-default ones explicitly, e.g. `DB::connection('ARCHIVOS')`.
- SQL Server runs with Spanish language settings: a `'Y-m-d'` string compared against a `datetime` column is read as year-day-month and fails ("fuera de intervalo"). Pass dates as `->format('Ymd')` (or use `whereDate`).
- Some columns of `type_permissions` (`description`, `target`) are managed outside migrations. Check `Schema::getColumnListing('type_permissions')` before assuming a column or migration exists.

## Navigation / UI conventions (not stock Laravel)
- Navigation is data-driven. The `modulos` and `type_permissions` tables define modules and screens (`route_name`, `target` = `_self`/`_blank`). `CoreServiceProvider` shares `$modulo` / `$modulos` with every view (`View::composer('*')`) by matching `request()->segment(1)` against `LOWER(modulos.name)`. For `/`, `$modulo` is `null`. The composer also runs on component views and overwrites props with those names, so a component that receives a different module must not call its prop `modulo`/`modulos` (e.g. `<x-modulo-sello :de="$m">`).
- Module home screens (`x-module-home`) list only screens whose `route_name` is a registered route.
- Layout: `x-app-module-layout` (props `title`, `modulo`, `modulos`, `dashboard`, `carousel`) renders `x-topbar` and an optional sticky `x-module-carousel`, plus (lg+, prop `lateral`, default true) the side menu `x-navegacion.lateral`: a rail with the user's modules (overflow goes to a "Más" button) and a panel with the selected module's screens, built from the shared `$modulos`. Recent screens live in localStorage (`gsk:recientes:{user}`); favorites live in `pantallas_favoritas` through `Alpine.store('favoritos')` (`resources/js/favoritos.js`, routes `home.favoritos*`). `x-navegacion.buscador` is the global screen search (Ctrl K or "/", rail magnifier, event `buscador:abrir`); on the home it defers to the home's own search input (`[data-buscador-inicio]`). On desktop the header is hidden and the user menu lives at the foot of the rail; `GSK_MENU_LATERAL=false` restores the header everywhere. The scroll container is `<div class="relative flex-1 overflow-y-auto">`.
- Legacy standard screen: `<div class="dsh-card m-4">` + `<x-page-header>` + `<div class="mt-4 border-t border-gray-100 pt-4"></div>` + content.
- Redesigned screens (dark `x-page-header variante="oscuro"` + gray grid background):
  - Catalogs (CRUD, e.g. all Core catalogs): `<x-catalogo.pagina titulo :boton :regresar>` (`regresar` = URL of the Regresar button, default the module home; detail pages point it to their catalog) > `<x-catalogo.filtros action subtitulo>` (GET form) + `<x-catalogo.listado titulo icono :chips>` (table + `x-tablas.paginate`). No KPIs, no record count.
  - Reports: same header/background with `x-molecules.form-filter layout="grid"`, a row of `x-molecules.kpi` and the table (see Embarques/Produccion reports).
  - `x-tablas.delete-row` accepts an optional `:label` shown in the delete modal ("Usuario: …"). Modals: `x-modal-ajax` (AJAX) or `x-modal` (plain form); both create their own Flowbite instance (no `data-modal-target`).
  - **Catalogs never reload the page** (`docs/CATALOGOS-AJAX.md`, read it before building a catalog): add/edit/delete/paginate/filter refresh only the regions (`x-catalogo.filtros`, `x-catalogo.listado`, `x-catalogo.modales`) via `window.refrescarCatalogo()` (`resources/js/catalogo-ajax.js`). Create/edit modals are `x-modal-ajax` without `:reload-on-success`; row buttons use `data-abrir-modal="id"` (not `data-modal-toggle`); per-row modals go inside `<x-catalogo.modales>`. Controllers keep returning `back()->with('success'|'error', …)`: the `RespuestaAjax` middleware turns that into JSON for fetch requests.
- Components live in `resources/views/components/` (`page-header`, `module-home`, `module-carousel`, `topbar`, `form/*`, `tablas/*`, `molecules/*`):
  - `x-form.text/select/date` accept `:full="true"` to take the full width.
  - `x-molecules.form-filter` supports `layout="sidebar"|"responsive"|"grid"`. `grid` is used by the Rutas reports.
- Tables use `dsh-table` / `dsh-table-wrap` from `resources/css/dashboard.css`. The legacy `x-tablas.table` also renders `dsh-table`. `resources/css/tables.css` and `layout.css` load only in the legacy `app.blade.php` layout, so they don't affect new screens.
- **No CDNs** (some sites run local-only or behind VPNs that block them): every library comes from npm through Vite. Flowbite and Alpine are imported once in `resources/js/app.js` (`window.Alpine`, `window.Modal`, …); ApexCharts and flatpickr have their own entries, loaded only where needed with `@vite('resources/js/apexcharts.js')` / `@vite(['resources/css/flatpickr.css', 'resources/js/flatpickr.js'])` (el CSS va como entrada aparte: importado desde el JS no se aplica con el servidor de desarrollo). Don't add `<script src="https://…">` or Google/bunny fonts.
  - Load order: Vite entries are modules (run after the HTML is parsed, before `DOMContentLoaded`). `app.js` comes first, so Alpine starts before page-specific entries: create charts in `DOMContentLoaded`, or, inside an Alpine `init()`, wait for it when `window.ApexCharts` isn't there yet. Flowbite auto-inits on `window` `load`, after `x-modal-ajax` / `x-modal-editar` create their instances.
  - The former `flowbite.min.css` CDN used its own palette; `tailwind.config.js` (`tonosFlowbite`) pins those shades for red/orange/yellow/green/teal/blue/purple/pink. `indigo` is no longer indigo: it is the MTISS accent (see Identidad MTISS).
- Use `x-cloak` for Alpine elements that start hidden; the global `[x-cloak]` rule is in `dashboard.css`.
- Alerts: the global JS helper `showAlert(type, message)` comes from `<x-alerts />` (`resources/views/components/alerts.blade.php`), which is included in the layout.
- **Identidad MTISS** (fusión del layout de GSK con el prototipo ERP MTISS V1, maqueta en `docs/plan/diseno/fusion.html`):
  - Colors (`tailwind.config.js`): `indigo` IS the MTISS accent (600 = `#c93c1e`, 500 = `#e5502f` logo red), also available as `mtiss-*`; `kowi-*` is an alias of it. `grafito-*` = dark surfaces (800 `#333333` panel, 900 `#2a2a2a` rail/topbar). `bg-fondo` = `#eef2f5`.
  - Fonts from npm (`resources/css/app.css`): Public Sans (`font-sans`, body), Archivo (`font-marca` / `font-titulo`, headings), JetBrains Mono (`font-mono`, `.mtiss-mono` for folios, accounts, RFC).
  - Dark surfaces: `<x-fondo-mtiss />` (grafito + grid + red ring; replaces the Kowi photo) in login, error card, home and `x-page-header variante="oscuro"`. Work area: `.mtiss-cuadricula-clara`. The side panel is dark; the current screen is solid accent (`.nl-item-on`).
- Brand assets live in `public/images/brand/`, generated by `node resources/brand/marca.mjs` from the hand-traced MTISS "S" symbol (source logo: `resources/brand/mtiss-logo-original.jpg`): `mtiss-mark.svg` (red, for dark or light backgrounds), `mtiss-mark-white.svg`, `mtiss-icon.svg` / `mtiss-icon-maskable.svg` (app icon), `mtiss-logo.jpg` / `mtiss-logo-220.jpg` (full logo on grafito, login). Then `npm run iconos`.
- Installable apps (PWAs: the main app, Archivos and Notas) are defined only in `resources/brand/apps.json` (read by `config('apps')`). `npm run iconos [clave]` generates `public/images/apps/{clave}/` (icons, maskable, favicons, push badge) and `public/apps/{clave}.manifest.json`; bump the app's `version` when its icon changes. Layout `<head>`: `@include('partials.app-head', ['pwa' => clave])` (GSK layouts get it through `partials.favicon`); login: `<x-auth.shell pwa="clave">` with optional `vitrina` / `fondo` slots. Use `pwa`, not `app`: `$app` is Laravel's global view variable. PDF reports still use `images/logo-reports.png` (Kowi, pending to replace with the MTISS logo).
- `public/web.config` sets browser caching: `/build` 1 year immutable (Vite hashes file names), `/images` 30 days. When replacing an image, rename it or add `?v=N`.
- Reports usually expose a GET screen plus POST `/excel` (maatwebsite/excel) and `/pdf` (dompdf/snappy) routes.

## Archivos (`Modules/Archivos`, connection `ARCHIVOS`)
- Central file storage (content in SQL Server) + the GSK Archivos app on its own subdomain. **Read `docs/archivos/GUIA.md` before using it**: contract, recipe to integrate a module (register a link type + batch resolver, `subir` + `vincular`, serve from the module's own route), permission rules, explorer endpoints, config and pitfalls.
- Other modules inject `Modules\Archivos\Contratos\Archivos` (never read ARCHIVOS tables, never call the explorer routes). Decisions log: `docs/archivos/DECISIONES.md`.

