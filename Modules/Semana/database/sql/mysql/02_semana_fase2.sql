-- Nombre de la base: cámbialo solo aquí (USE). instalar-mysql.ps1 lo reescribe.
USE VITAE;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
/*
    Vitae · Mi semana · Fase 2 · MySQL 8 / MariaDB
    - schedule_weeks: qué semanas ya se armaron desde la plantilla (WeekPlanner::ensureWeek). Sin esta marca,
      una semana a la que le quitaste todas sus actividades se volvería a llenar al abrirla.
    - Pantallas del módulo en el menú: "Mi semana" (semana.index) y "Semana tipo" (semana.plantilla), con su
      permiso de menú (el acceso lo da el permiso "semana" en las rutas).
    Repetible: solo agrega lo que falte. La tabla se crea fuera de la transacción (en MySQL, CREATE TABLE confirma
    solo); el menú y los permisos son todo o nada.
*/

CREATE TABLE IF NOT EXISTS schedule_weeks (
    id            BIGINT       NOT NULL AUTO_INCREMENT,
    user_id       BIGINT       NOT NULL,
    monday        DATE         NOT NULL,
    created_at    DATETIME(3)  NULL,
    updated_at    DATETIME(3)  NULL,
    CONSTRAINT PK_schedule_weeks PRIMARY KEY (id),
    CONSTRAINT UQ_schedule_weeks_user_monday UNIQUE (user_id, monday),
    CONSTRAINT FK_schedule_weeks_users FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

START TRANSACTION;

UPDATE type_permissions
SET name = 'Mi semana', description = 'Tu plan de lunes a domingo, el avance de tu rutina y tus pendientes.', icon = 'bi-calendar-week'
WHERE route_name = 'semana.index' AND name <> 'Mi semana';

SET @Ruta := 'semana.plantilla', @Nombre := 'Semana tipo',
    @Descripcion := 'Tu plan base, etiquetas de color, filas y notas de la semana.', @Icono := 'bi-grid-3x3-gap',
    @Orden := 2, @Categoria := 'semana.categoria';

INSERT INTO type_permissions (category_type_permissions_id, name, route_name, description, target, orden, color, icon)
SELECT ca.id, @Nombre, @Ruta, @Descripcion, '_self', @Orden, 'indigo', @Icono
FROM category_type_permissions ca
WHERE ca.route_name = @Categoria
  AND NOT EXISTS (SELECT 1 FROM type_permissions WHERE route_name = @Ruta);

INSERT INTO permissions (type_permissions_id, name, guard_name, route_name, orden, created_at, updated_at)
SELECT tp.id, @Ruta, 'web', CONCAT('Ver ', @Nombre), @Orden, NOW(3), NOW(3)
FROM type_permissions tp
WHERE tp.route_name = @Ruta
  AND NOT EXISTS (SELECT 1 FROM permissions WHERE name = @Ruta AND guard_name = 'web');

INSERT INTO role_has_permissions (permission_id, role_id)
SELECT p.id, r.id
FROM permissions p
JOIN roles r ON r.name IN ('Administrador', 'Personal') AND r.guard_name = 'web'
WHERE p.name = @Ruta AND p.guard_name = 'web'
  AND NOT EXISTS (SELECT 1 FROM role_has_permissions x WHERE x.permission_id = p.id AND x.role_id = r.id);

COMMIT;
