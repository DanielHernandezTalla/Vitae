-- Nombre de la base: cámbialo solo aquí (USE). instalar-mysql.ps1 lo reescribe.
USE VITAE;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
/*
    Vitae · Rutina · MySQL 8 / MariaDB
    Tablas habits y habit_logs + registro del módulo (permiso "rutina").
    Repetible: solo crea lo que falte. Las tablas se crean fuera de la transacción (en MySQL, CREATE TABLE confirma
    solo); el registro del módulo es todo o nada.
*/

-- Cada fila es un paso de la rutina. days_of_week: NULL = todos los días; si no, JSON ISO [2,3,4,5,6,7] (1 lunes … 7 domingo).
-- ISJSON de SQL Server → JSON_VALID.
CREATE TABLE IF NOT EXISTS habits (
    id            BIGINT        NOT NULL AUTO_INCREMENT,
    user_id       BIGINT        NOT NULL,
    name          VARCHAR(100)  NOT NULL,
    block         VARCHAR(10)   NOT NULL,
    days_of_week  VARCHAR(50)   NULL,
    position      INT           NOT NULL DEFAULT 0,
    note          VARCHAR(255)  NULL,
    archived_at   DATETIME(3)   NULL,
    created_at    DATETIME(3)   NULL,
    updated_at    DATETIME(3)   NULL,
    CONSTRAINT PK_habits PRIMARY KEY (id),
    INDEX IX_habits_user_block (user_id, block, position),
    CONSTRAINT CK_habits_block CHECK (block IN ('morning', 'day', 'night', 'weekly')),
    CONSTRAINT CK_habits_days CHECK (days_of_week IS NULL OR JSON_VALID(days_of_week)),
    CONSTRAINT FK_habits_users FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Marcar = insertar, desmarcar = borrar la fila. Un paso weekly cuenta si tiene registro entre el lunes y el domingo.
CREATE TABLE IF NOT EXISTS habit_logs (
    id            BIGINT       NOT NULL AUTO_INCREMENT,
    habit_id      BIGINT       NOT NULL,
    `date`        DATE         NOT NULL,
    created_at    DATETIME(3)  NULL,
    updated_at    DATETIME(3)  NULL,
    CONSTRAINT PK_habit_logs PRIMARY KEY (id),
    CONSTRAINT UQ_habit_logs_habit_date UNIQUE (habit_id, `date`),
    CONSTRAINT FK_habit_logs_habits FOREIGN KEY (habit_id) REFERENCES habits (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================== Registro del módulo =====================
-- Módulo > categoría > pantalla > permiso, para que el Core (Roles y permisos) lo pueda asignar.
-- Roles: Administrador (lo usa él mismo) y Personal (todos los módulos de Vitae).
SET @Modulo := 'Rutina', @Codigo := 'RU', @Orden := 20,
    @Icono := 'bi bi-sun', @Ruta := 'rutina.index', @Permiso := 'rutina',
    @Descripcion := 'Rutina por bloques: mañana, durante el día, noche y semanal.', @Color := '#E5A93B';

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
