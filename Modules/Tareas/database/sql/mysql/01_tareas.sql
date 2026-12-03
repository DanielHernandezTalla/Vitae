-- Nombre de la base: cámbialo solo aquí (USE). instalar-mysql.ps1 lo reescribe.
USE VITAE;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
/*
    Vitae · Tareas · MySQL 8 / MariaDB
    Tabla tasks + registro del módulo (modulos, categoría, pantalla y permiso "tareas").
    Repetible: solo crea lo que falte. La tabla se crea fuera de la transacción (en MySQL, CREATE TABLE confirma
    solo); el registro del módulo es todo o nada.
*/

CREATE TABLE IF NOT EXISTS tasks (
    id            BIGINT            NOT NULL AUTO_INCREMENT,
    user_id       BIGINT            NOT NULL,
    title         VARCHAR(200)      NOT NULL,
    notes         LONGTEXT          NULL,
    due_date      DATE              NULL,
    priority      TINYINT UNSIGNED  NOT NULL DEFAULT 0,
    position      INT               NOT NULL DEFAULT 0,
    completed_at  DATETIME(3)       NULL,
    deleted_at    DATETIME(3)       NULL,
    created_at    DATETIME(3)       NULL,
    updated_at    DATETIME(3)       NULL,
    CONSTRAINT PK_tasks PRIMARY KEY (id),
    INDEX IX_tasks_user_completed_due (user_id, completed_at, due_date),
    CONSTRAINT CK_tasks_priority CHECK (priority IN (0, 1)),
    CONSTRAINT FK_tasks_users FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================== Registro del módulo =====================
-- Módulo > categoría > pantalla > permiso, para que el Core (Roles y permisos) lo pueda asignar.
-- Roles: Administrador (lo usa él mismo) y Personal (todos los módulos de Vitae).
SET @Modulo := 'Tareas', @Codigo := 'TA', @Orden := 10,
    @Icono := 'bi bi-check2-square', @Ruta := 'tareas.index', @Permiso := 'tareas',
    @Descripcion := 'Pendientes con fecha, prioridad y notas.', @Color := '#E5A93B';

START TRANSACTION;

INSERT INTO modulos (name, icono, color, route_name, orden, activo, codigo, created_at, updated_at)
SELECT @Modulo, @Icono, @Color, @Ruta, @Orden, 1, @Codigo, NOW(3), NOW(3)
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM modulos WHERE LOWER(name) = LOWER(@Modulo));

INSERT INTO category_type_permissions (name, route_name, orden, modulo_id, icono, color)
SELECT @Modulo, CONCAT(@Permiso, '.categoria'), 1, mo.id, @Icono, @Color
FROM modulos mo
WHERE mo.name = @Modulo
  AND NOT EXISTS (SELECT 1 FROM category_type_permissions WHERE route_name = CONCAT(@Permiso, '.categoria'));

INSERT INTO type_permissions (category_type_permissions_id, name, route_name, description, target, orden, color, icon)
SELECT ca.id, @Modulo, @Ruta, @Descripcion, '_self', 1, 'indigo', REPLACE(@Icono, 'bi ', '')
FROM category_type_permissions ca
WHERE ca.route_name = CONCAT(@Permiso, '.categoria')
  AND NOT EXISTS (SELECT 1 FROM type_permissions WHERE route_name = @Ruta);

INSERT INTO permissions (type_permissions_id, name, guard_name, route_name, orden, created_at, updated_at)
SELECT tp.id, @Permiso, 'web', CONCAT('Usar ', @Modulo), 1, NOW(3), NOW(3)
FROM type_permissions tp
WHERE tp.route_name = @Ruta
  AND NOT EXISTS (SELECT 1 FROM permissions WHERE name = @Permiso AND guard_name = 'web');

INSERT INTO roles (name, guard_name, modulo_id, created_at, updated_at)
SELECT 'Personal', 'web', NULL, NOW(3), NOW(3)
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM roles WHERE name = 'Personal' AND guard_name = 'web');

INSERT INTO role_has_permissions (permission_id, role_id)
SELECT p.id, r.id
FROM permissions p
JOIN roles r ON r.name IN ('Administrador', 'Personal') AND r.guard_name = 'web'
WHERE p.name = @Permiso AND p.guard_name = 'web'
  AND NOT EXISTS (SELECT 1 FROM role_has_permissions x WHERE x.permission_id = p.id AND x.role_id = r.id);

COMMIT;
