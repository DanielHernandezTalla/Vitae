# CLAUDE.md

Vitae: app personal para administrar el día (pendientes, rutina, Mi semana, diario y dinero), instalable como PWA, para
celular y computadora. Laravel 11 + Blade + Alpine.js + Tailwind, MySQL/MariaDB o SQL Server (driver desde el `.env`), PHP ^8.2. Toda la interfaz en español de México.

Nació el 2026-12-02 como copia de la rama `base` de ERP MTISS (commit `7099fa2`: Core, layout, componentes, roles y
permisos). De la base se usan el login, los usuarios, Spatie y la administración de Core; Archivos y Notas están desactivados.

## Documentos fuente (léelos completos antes de cada fase)

- `docs/spec.md`: especificación funcional y técnica (módulos, permisos, modelo de datos, rutas, plan por fases). Es la fuente de verdad.
- `docs/diseno-visual.md`: colores, tipografía, componentes y pantallas. Todo lo visual sale de aquí.
- `database/sql/README.md`: cómo se crean y cambian las tablas.
- `docs/DECISIONES.md`: detalles que la spec no define y cómo se decidieron. Anota ahí cada decisión nueva.

## Cómo trabajar

- **Una fase a la vez**, en el orden del "Plan de construcción" de `docs/spec.md`. Al terminar una fase, detente y resume
  qué hiciste para que Daniel la pruebe antes de seguir.
- Marca las casillas `- [ ]` → `- [x]` de `docs/spec.md` conforme completes cada punto, incluidos los criterios de aceptación.
- Stack fijo: Blade con controladores clásicos, Alpine.js, Tailwind. **No** Livewire, Inertia, Vue ni React. **No** otro
  sistema de autenticación: el de la base (laravel/ui, registro cerrado, las cuentas las crea el administrador).
- Si algo de la especificación es ambiguo o choca con el código existente, pregunta antes de decidir.
- Fechas con la zona del usuario: `App\Services\UserClock` (`app(UserClock::class)->today()`, `$user->clock()`), nunca
  `now()` / `today()` directo. `config('app.timezone')` es UTC (marcas de tiempo).
- Dinero en centavos enteros (`*_cents`, BIGINT con signo); decimales de acciones y tasas con `brick/math`, nunca `float`
  (cast `App\Casts\Decimal`: pdo_sqlsrv regresa `.1200` sin el cero y el cast lo normaliza).
- Tests para los servicios (`Ledger`, `HabitStreak`, `WeekPlanner`, `TermDeposits`, `Portfolio`, `NetWorth`), para los
  permisos por módulo y para el aislamiento de datos por usuario.
- Antes de dar una fase por terminada: `php artisan test` en verde y `npm run build` sin errores.

## Commands

- Assets: `npm run dev` / `npm run build`. Build OBLIGATORIO al agregar clases de Tailwind; clases dinámicas van en
  `safelist` de `tailwind.config.js`. `public/build` va en el repo (Hostinger no tiene Node): commitea el build junto con
  cualquier cambio de CSS/JS/clases.
- Blade: `php artisan view:clear` y `php artisan view:cache`. Lint: `php -l <archivo>`. Formato: `vendor/bin/pint`.
- Rutas: `php artisan route:list --name=<patrón>`.
- Tests: `php artisan test` (base de `.env.testing`, fuera del repo; `TestCase` falla si su nombre no lleva "test"; cada test usa `DatabaseTransactions`).
- Servidor local: `php artisan serve --port=8001` (config `vitae` en `.claude/launch.json`).
- Tablas: SQL Server `.\database\sql\instalar.ps1 -BD VITAE`; MySQL `.\database\sql\instalar-mysql.ps1` (ver
  `database/sql/README.md` y `database/sql/mysql/README.md`).
- Usuario creado por SQL (sin la siembra inicial): `php artisan vitae:preparar-usuario <correo>`.
- Rutina y semana tipo del Anexo de la spec a un usuario: `php artisan vitae:cargar-anexo <correo>` (repetible).
- Finanzas diario (en el scheduler cada 5 min; el servidor necesita `php artisan schedule:run` cada minuto en cron):
  `php artisan vitae:finanzas-diario` (inversiones vencidas y la foto de patrimonio desde las 23:55 locales; `--foto` la fuerza).
- Notificaciones (en el scheduler cada 5 min): `php artisan vitae:avisos` (resumen de la mañana y rutina, a la hora de
  cada usuario). Llaves VAPID del servidor, una vez: `php artisan vitae:llaves-push` (las escribe en el .env).
- Inversiones a plazo desde CSV (`nombre,capital,tasa,vence,dias`; salta las que ya existen por nombre; `--probar`):
  `php artisan vitae:cargar-inversiones <correo> <archivo.csv> --cuenta="<cuenta a plazo>" [--desde="<cuenta>"]`.
- Si `artisan` truena por un proveedor que ya no existe: borra `bootstrap/cache/*.php` y `storage/framework/cache/data/*`.

## Arquitectura

- **Módulos** (nwidart, activos en `modules_statuses.json`): `Core` (administración de la base), `Vitae` (Hoy en `/` con
  nombre `home.home`, y Ajustes), `Tareas`, `Rutina`, `Semana`, `Diario`, `Finanzas`, `Metas`. Cada uno: `module.json`,
  `Providers/{Nombre}ServiceProvider` + `RouteServiceProvider`, `routes/web.php`, `Entities/` (modelos),
  `Http/Controllers/`, `resources/views/` (namespace = alias en minúsculas: `view('tareas::index')`), `database/sql/`.
  Un módulo nuevo se agrega a mano (no `module:make`, que genera otra estructura) y su namespace en `composer.json`.
- **Rutas de módulo:** `Route::prefix('<modulo>')->middleware(['auth', 'verified', 'can:<permiso>'])->name('<modulo>.')`.
  Las acciones rápidas (marcar, completar, autoguardar) responden JSON cuando `$request->wantsJson()`.
- **Permisos:** uno por módulo (`tareas`, `rutina`, `semana`, `diario`, `finanzas`, `metas`). Cada script de módulo lo registra en
  `modulos` > categoría > pantalla > permiso (así lo asigna el Core en Roles y permisos) y lo da a los roles
  Administrador y Personal. El menú (`App\Support\NavegacionVitae`) muestra solo los módulos permitidos.
- **Datos privados:** todo modelo con `user_id` usa `App\Models\Concerns\BelongsToUser` (global scope por usuario en
  sesión, también para el administrador; asigna `user_id` al crear). Las tablas hijas sin `user_id` (`habit_logs`,
  `account_rates`, `security_prices`) se filtran con `whereHas` del padre. Sin sesión no se ve nada: el scheduler y la
  siembra usan `Modelo::deUsuario($usuario)`. Además, una Policy por modelo en cada método que recibe un modelo.
- **Login y huella:** `resources/views/auth/login.blade.php` + `resources/js/login.js` (entrada propia de Vite, sin Alpine). Entrar con huella: `App\Services\LlavesDeAcceso` (WebAuthn, `lbuchs/webauthn`), `Auth\PasskeyController`, tabla `user_passkeys`; se activa en Ajustes.
- **Usuario nuevo:** `User::created` → `App\Services\VitaeStarterKit` (categorías, filas y etiquetas de Mi semana).

## Base de datos (riesgo alto)

- Dos motores: `DB_CONNECTION=mysql` (producción en Hostinger, MariaDB 11.8) o `sqlsrv`. Las tablas NO se crean con
  migraciones: scripts SQL repetibles por módulo en `Modules/<Modulo>/database/sql/` (y los de la plataforma en
  `database/sql/`), cada uno con su copia MySQL del mismo nombre en la subcarpeta `mysql/`. **Si cambias un script,
  cambia los dos.** Claude escribe los scripts; correrlos sobre una base requiere el visto bueno de Daniel.
- Consultas que sirvan en los dos motores: `COALESCE`, `CONCAT`, `->limit()`; lo que cambia va en `App\Support\Sql`.
- Fechas de día en `DATE` y marcas de tiempo en `DATETIME2(3)`: no dependen del idioma español del servidor. Las tablas
  heredadas del Core usan `datetime`: ahí compara con `->format('Ymd')` o `whereDate`.
- Solo un camino de borrado en cascada hacia cada tabla (SQL Server no admite dos); lo demás se resuelve en eventos del
  modelo (p. ej. `ScheduleTag::deleting` suelta la etiqueta de las actividades).
- `type_permissions` tiene columnas (`description`, `target`) que no están en migraciones.

## Interfaz

- **Diseño de computadora (v1.2, fases E0–E4 en `docs/spec.md`):** todas las pantallas usan en computadora el mismo estilo
  del celular (`docs/diseno-visual.md`, "Diseño de computadora"): barra lateral `x-navegacion.lateral-vitae`, encabezado
  `x-encabezado-escritorio`, fondo liso. Una sola vista por pantalla para los dos tamaños. El diseño híbrido ya no existe.
- **Pantallas del Core:** `<x-app-module-layout title>` (envuelve al layout de Vitae con `libre`) + `<x-catalogo.pagina
  titulo subtitulo :boton :regresar>`, y dentro `x-catalogo.filtros`, `x-catalogo.listado` y `dsh-*`
  (`resources/css/dashboard.css`). `body.v-admin` conecta `gray`, `indigo` y demás tonos de Tailwind a variables con modo
  oscuro (`tailwind.config.js`): ahí se usan esas clases normales; en las pantallas de Vitae, los tokens.
- **Layout:** `<x-vitae-layout titulo seccion subtitulo antetitulo :botones>`. Escritorio (lg+): `x-navegacion.lateral-vitae`
  (secciones y pantallas desde la base de datos) y buscador Ctrl K. Encabezado `x-encabezado-escritorio` (el slot
  `encabezado` lo reemplaza). Contenido en fondo `canvas` con `max-w-[1080px]`. Celular:
  `<x-encabezado-movil>` (título, buscador, cuenta), selector con las pantallas de la sección y `<x-tab-bar>` con el "+".
- **Diseño móvil (v1.1):** en menos de 1024 px manda `docs/diseno-visual.md`, sección "Diseño móvil"
  (fases R1–R5 en `docs/spec.md`). Colores y letra en `.vitae` (`app.css`), encabezado
  `<x-encabezado-movil>`, 4 pestañas (Hoy, Plan, Finanzas, Diario) y piezas `.v-lista`, `.v-fila`, `.v-seccion`, `.v-teja`,
  `.v-casilla`, `.v-selector`, `.v-redondo`, `.v-liga`. Plan junta Rutina, Tareas, Semana y Metas. Pesos de letra: máximo 600.
- **Pantallas nuevas:** regístralas en `type_permissions` desde el script SQL del módulo (categoría y orden): así salen
  en la barra lateral, el selector del celular y el buscador (con sus favoritos y recientes).
- **Marca y patrones** (`docs/diseno-visual.md`, "Marca final y patrones"): logo `<x-vitae-logo>` (anillo del día +
  "Vitae" a mano). SVG generados con `npm run marca` y luego `npm run iconos -- gsk`; nunca se editan a mano. Fondos
  solo en el login (amanecer), los errores (noche) y los vacíos (Puntos de la semana).
- **Componentes Vitae:** `x-bottom-sheet` (hoja inferior en celular, modal en escritorio; abrir con
  `$dispatch('hoja:abrir', 'nombre')`), `x-destello`, `x-estado-vacio` (`ilustracion` para pantallas completas),
  `x-mood-picker`, `x-money :cents signo color` (cifras de dinero), `x-captura-dinero` (hoja Gasto / Ingreso /
  Transferencia en el layout; abrir con el evento `finanzas:capturar`) y `x-aviso` (muestra también `session('success')`
  y el primer error de validación), `x-grafica-linea :puntos formato` (línea SVG sin librerías; `formato="precio"` o dinero). Aviso tras recargar: `window.avisoTrasRecargar(texto, urlDeshacer)`.
- **Dinero en pantalla:** `App\Support\Dinero` (`aCentavos("1,250.50")`, `formato($centavos)`); en JS `window.dinero()`.
  Movimientos solo por `Modules\Finanzas\Services\Ledger` (recalcula `balance_cents`); nunca se escribe un saldo a mano.
- **Colores** como variables CSS en `resources/css/app.css`, conectadas a Tailwind: `ink`, `muted`, `canvas` (el `bg`
  del diseño), `surface`, `soft`, `gold`, `gain`, `loss` (con opacidad: `bg-gold/20`). Modo oscuro por clase (`dark`),
  según `users.theme` (auto / light / dark). Texto sobre dorado siempre `#1E2A44`.
- **Clases de componente:** `.v-tarjeta`, `.v-etiqueta`, `.v-titulo`, `.v-btn-principal` (uno por pantalla),
  `.v-btn-secundario`, `.v-btn-suave`, `.v-campo`, `.v-avance > span`, `.cifra` (números tabulares).
- **Fuentes** desde npm (sin CDN): Nunito Sans (`font-sans`), Barlow Condensed (`font-titulo`), Caveat (`font-mano`, solo
  saludo y frase del día).
- **Íconos:** Lucide (`<x-lucide-sun class="h-5 w-5" />`, trazo 1.75 en `config/blade-lucide-icons.php`); dinámicos con
  `<x-dynamic-component :component="'lucide-' . $icono" />`.
- **JS:** `resources/js/vitae.js` (importado en `app.js` antes de `Alpine.start()`): `api(url, method, body)` con CSRF y JSON,
  el aviso `Alpine.store('aviso').mostrar(texto, { accion: 'Deshacer', alHacer })` (`<x-aviso>` en el layout) y los
  `Alpine.data` compartidos (`vitaeHoja`). Cada pantalla grande tiene su componente en `resources/js/vitae/<pantalla>.js`
  (p. ej. `tareasApp`), importado y registrado en `vitae.js`: los datos llegan del servidor como JSON (`@js`) y cada
  cambio es optimista (se ve al instante, se revierte con aviso si el servidor falla).
- **Patrón de módulo (Tareas es el modelo):** servicio en `Modules/<M>/Services` (reglas y forma JSON), Form Request en
  `Http/Requests`, Policy registrada con `Gate::policy` en el ServiceProvider (`App\Policies\DuenoPolicy` sirve para cualquier modelo con `user_id`), controlador que responde
  JSON con `wantsJson()` y redirige si no, y tests de feature con el aislamiento entre usuarios. Formularios funcionan sin JS (POST y redirect); Alpine los intercepta.
- **Hoy:** `Modules\Vitae\Services\Hoy` arma los bloques (null sin permiso) para la vista y para `GET /` con JSON;
  `resources/js/vitae/hoy.js` (`hoyApp`) los actualiza sin recargar y los vuelve a pedir al regresar a la app.
- **PWA:** manifest e íconos de `npm run iconos` (`resources/brand/apps.json`, clave `gsk`); `public/sw.js` a mano (páginas
  del servidor con `offline.html` sin red; `/build/`, `/images/`, `/fonts/` de caché). Al cambiarlo, sube `VERSION`.
- **Sin CDN:** todo desde npm vía Vite; nada de `<script src="https://…">` ni Google Fonts.
- `CoreServiceProvider` comparte `$modulo` / `$modulos` con todas las vistas: no uses esos nombres como props.

## Producción (Hostinger)

- https://vitae.mtiss.com.mx, misma cuenta que ERP MTISS (hosting compartido, PHP 8.4, MariaDB 11.8, base
  `u552137685_vitae`). El subdominio no tiene la opción de GitHub en hPanel: el repo está clonado por SSH en
  `~/domains/vitae.mtiss.com.mx/public_html/public` con una deploy key de solo lectura (alias `github-vitae` en
  `~/.ssh/config` del servidor). Para publicar: push a `main` y en el servidor
  `git pull && composer install --no-dev --optimize-autoloader && php artisan optimize`.
  Sin `proc_open`: por eso `App\Support\ComposerScripts` y la plataforma PHP 8.2 fija en `composer.json`.
  `public_html/.htaccess` (fuera del repo) manda todo a `public/public`; el `.htaccess` de la raíz del repo bloquea lo demás.
- SSH: `ssh -i ~/.ssh/hostinger_mtiss -p 65002 u552137685@82.180.138.133`. Scripts SQL de producción desde esta máquina:
  `instalar-mysql.ps1 -Servidor srv764.hstgr.io -SinCrearBase` con los datos de `.env.production` (fuera del repo).
- `.env` y `storage` viven en `~/domains/vitae.mtiss.com.mx/vitae_privado/` (`bootstrap/app.php` los toma si existe).
  Sin enlace `public/storage`: la ruta `storage.publico` sirve el disco public.
- Scheduler: cron de hPanel cada minuto con `php artisan schedule:run`.
