# ERP MTISS

Proyecto basado en GSK (Gestor de Servicios Kowi): conserva el Core (usuarios, roles, permisos, módulos y pantallas),
la forma de trabajo por módulos y las apps Archivos y Notas, cada una en su subdominio.

**Laravel 11 · PHP 8.2+ · SQL Server (driver `sqlsrv`) · Blade + Alpine + Tailwind (Vite)**

---

## Comandos de cada día

### Después de descargar cambios (`git pull`) o de crear un módulo

```bash
composer dump-autoload
php artisan optimize:clear
php artisan optimize
php artisan permission:cache-reset
npm run build
```

| Comando | Para qué |
|---|---|
| `composer dump-autoload` | Registra clases y módulos nuevos (namespaces de `composer.json`). |
| `php artisan optimize:clear` | Borra todas las cachés: config, rutas, vistas, eventos. |
| `php artisan optimize` | Vuelve a armar la caché de config y rutas (más rápido en servidor). |
| `php artisan permission:cache-reset` | Recarga roles y permisos (después de cambiarlos en la base). |
| `npm run build` | Compila CSS y JS. **Obligatorio** si cambiaron clases de Tailwind o archivos de `resources/js` / `resources/css`. |

> Si cambiaste el `.env` y no se nota, es la caché: `php artisan optimize:clear`.

### Solo limpiar caché

```bash
php artisan optimize:clear
```

Si un cambio de vista, ruta o permiso no aparece, esto casi siempre lo resuelve. Variantes sueltas:

```bash
php artisan cache:clear
php artisan view:clear
php artisan route:clear
php artisan config:clear
```

---

## Instalación (primera vez)

Requisitos: PHP 8.2+ con los drivers de SQL Server (`pdo_sqlsrv`, `sqlsrv`), Composer, Node.js y acceso a los
servidores de SQL Server.

```bash
git clone https://github.com/DesarrolloWebGrupoKowi/GSK.git
cd GSK
composer install
npm install
copy .env.example .env
php artisan key:generate
```

Después:

1. Llena el `.env`: conexiones `DB_*` de cada base, dominios de las apps (`CHAT_DOMAIN`, `ARCHIVOS_DOMAIN`,
   `NOTAS_DOMAIN`) y `SESSION_DOMAIN`. Guía: `.env.example`.
2. Corre los [comandos de cada día](#después-de-descargar-cambios-git-pull-o-de-crear-un-módulo).

> Las bases ya existen y se cambian con scripts SQL (en `Modules/<Modulo>/database/scripts`). **No** corras
> `php artisan migrate:fresh`: borra las tablas.

---

## Levantar en local

```bash
php artisan serve
npm run dev
```

| App | URL |
|---|---|
| ERP MTISS | http://mtiss.localhost:8000 |
| Archivos | http://archivos.mtiss.localhost:8000 |
| Notas | http://notas.mtiss.localhost:8000 |


---

## Crear un módulo

```bash
php artisan module:make NombreModulo
```

1. Agrega el namespace en `composer.json` → `autoload.psr-4`:
   ```json
   "Modules\\NombreModulo\\": "Modules/NombreModulo/"
   ```
2. Revisa que esté activo en `modules_statuses.json`.
3. Corre los [comandos de cada día](#después-de-descargar-cambios-git-pull-o-de-crear-un-módulo).

---

## Git

```bash
git pull
git push -u origin <rama>
```

---

## Documentación

- `CLAUDE.md` / `AGENTS.md`: arquitectura y convenciones del proyecto.
- `docs/archivos`, `docs/notas`: guía y puesta en marcha de cada app.
