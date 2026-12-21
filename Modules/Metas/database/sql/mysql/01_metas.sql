-- Nombre de la base: cámbialo solo aquí (USE). instalar-mysql.ps1 lo reescribe.
USE VITAE;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
/*
    Vitae · Metas (rediseño móvil, fase R5) · MySQL 8 / MariaDB
    goals       Una meta. kind dice cómo se mide el avance:
                  count   a mano: progress de target (p. ej. 2 de 6 libros)
                  steps   por sus pasos: hechos de todos
                  pocket  con un apartado de Finanzas: amount_cents del apartado de target_cents
                  habit   con un paso de la rutina: días marcados desde starts_on de target
                pocket_id y habit_id sin llave foránea: son de otros módulos; si el apartado o el paso ya no existe,
                la pantalla lo dice. due_on = para cuándo (opcional, se muestra el mes).
    goal_steps  Pasos de cualquier meta (en las de tipo steps, también son su avance).
    Más el registro del módulo (modulos, categoría, pantalla y permiso "metas").
    Repetible: solo crea lo que falte. Las tablas se crean fuera de la transacción (CREATE TABLE confirma solo).
*/

CREATE TABLE IF NOT EXISTS goals (
    id            BIGINT        NOT NULL AUTO_INCREMENT,
    user_id       BIGINT        NOT NULL,
    name          VARCHAR(80)   NOT NULL,
    icon          VARCHAR(16)   NOT NULL,
    kind          VARCHAR(10)   NOT NULL,
    target        INT           NULL,
    progress      INT           NOT NULL DEFAULT 0,
    target_cents  BIGINT        NULL,
    pocket_id     BIGINT        NULL,
    habit_id      BIGINT        NULL,
    starts_on     DATE          NOT NULL,
    due_on        DATE          NULL,
    position      INT           NOT NULL DEFAULT 0,
    created_at    DATETIME(3)   NULL,
    updated_at    DATETIME(3)   NULL,
    CONSTRAINT PK_goals PRIMARY KEY (id),
    INDEX IX_goals_user (user_id, position),
    CONSTRAINT CK_goals_kind CHECK (kind IN ('count', 'steps', 'pocket', 'habit')),
    CONSTRAINT CK_goals_target CHECK (target > 0),
    CONSTRAINT CK_goals_progress CHECK (progress >= 0),
    CONSTRAINT CK_goals_target_cents CHECK (target_cents > 0),
    CONSTRAINT FK_goals_users FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS goal_steps (
    id            BIGINT        NOT NULL AUTO_INCREMENT,
    goal_id       BIGINT        NOT NULL,
    title         VARCHAR(200)  NOT NULL,
    done_at       DATETIME(3)   NULL,
    position      INT           NOT NULL DEFAULT 0,
    created_at    DATETIME(3)   NULL,
    updated_at    DATETIME(3)   NULL,
    CONSTRAINT PK_goal_steps PRIMARY KEY (id),
    INDEX IX_goal_steps_goal (goal_id, position),
    CONSTRAINT FK_goal_steps_goals FOREIGN KEY (goal_id) REFERENCES goals (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================== Registro del módulo =====================
-- Módulo > categoría > pantalla > permiso, para que el Core (Roles y permisos) lo pueda asignar.
-- Roles: Administrador (lo usa él mismo) y Personal (todos los módulos de Vitae).
SET @Modulo := 'Metas', @Codigo := 'MT', @Orden := 35,
    @Icono := 'bi bi-bullseye', @Ruta := 'metas.index', @Permiso := 'metas',
    @Descripcion := 'Lo que quieres lograr: pasos y avance, a mano, con un apartado o con tu rutina.', @Color := '#E5A93B';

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
