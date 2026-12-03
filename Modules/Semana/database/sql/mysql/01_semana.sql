-- Nombre de la base: cámbialo solo aquí (USE). instalar-mysql.ps1 lo reescribe.
USE VITAE;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
/*
    Vitae · Mi semana · MySQL 8 / MariaDB
    Tablas schedule_rows, schedule_tags, schedule_items (semana tipo), schedule_entries (cada semana real)
    y week_notes + registro del módulo (permiso "semana").
    Repetible: solo crea lo que falte. Las tablas se crean fuera de la transacción (en MySQL, CREATE TABLE confirma
    solo); el registro del módulo es todo o nada.

    Las llaves foráneas son las mismas que en SQL Server (que no admite dos caminos de borrado en cascada hacia la
    misma tabla): en schedule_items y schedule_entries la cascada viene de su fila (schedule_row_id), y la etiqueta
    o la actividad de plantilla se ponen en NULL desde la app (eventos de los modelos), no con la llave foránea.
    MySQL sí admitiría varios caminos, pero se deja igual para que la app se comporte igual con las dos bases.
*/

CREATE TABLE IF NOT EXISTS schedule_rows (
    id            BIGINT       NOT NULL AUTO_INCREMENT,
    user_id       BIGINT       NOT NULL,
    name          VARCHAR(50)  NOT NULL,
    position      INT          NOT NULL DEFAULT 0,
    created_at    DATETIME(3)  NULL,
    updated_at    DATETIME(3)  NULL,
    CONSTRAINT PK_schedule_rows PRIMARY KEY (id),
    CONSTRAINT FK_schedule_rows_users FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS schedule_tags (
    id            BIGINT       NOT NULL AUTO_INCREMENT,
    user_id       BIGINT       NOT NULL,
    name          VARCHAR(50)  NOT NULL,
    color         CHAR(7)      NOT NULL,
    position      INT          NOT NULL DEFAULT 0,
    created_at    DATETIME(3)  NULL,
    updated_at    DATETIME(3)  NULL,
    CONSTRAINT PK_schedule_tags PRIMARY KEY (id),
    CONSTRAINT FK_schedule_tags_users FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS schedule_items (
    id               BIGINT            NOT NULL AUTO_INCREMENT,
    user_id          BIGINT            NOT NULL,
    schedule_row_id  BIGINT            NOT NULL,
    schedule_tag_id  BIGINT            NULL,
    day_of_week      TINYINT UNSIGNED  NOT NULL,
    title            VARCHAR(100)      NOT NULL,
    start_time       TIME              NULL,
    end_time         TIME              NULL,
    position         INT               NOT NULL DEFAULT 0,
    created_at       DATETIME(3)       NULL,
    updated_at       DATETIME(3)       NULL,
    CONSTRAINT PK_schedule_items PRIMARY KEY (id),
    INDEX IX_schedule_items_user_day (user_id, day_of_week),
    CONSTRAINT CK_schedule_items_day CHECK (day_of_week BETWEEN 1 AND 7),
    CONSTRAINT FK_schedule_items_users FOREIGN KEY (user_id) REFERENCES users (id),
    CONSTRAINT FK_schedule_items_rows FOREIGN KEY (schedule_row_id) REFERENCES schedule_rows (id) ON DELETE CASCADE,
    CONSTRAINT FK_schedule_items_tags FOREIGN KEY (schedule_tag_id) REFERENCES schedule_tags (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS schedule_entries (
    id                BIGINT        NOT NULL AUTO_INCREMENT,
    user_id           BIGINT        NOT NULL,
    schedule_item_id  BIGINT        NULL,
    schedule_row_id   BIGINT        NOT NULL,
    schedule_tag_id   BIGINT        NULL,
    `date`            DATE          NOT NULL,
    title             VARCHAR(100)  NOT NULL,
    start_time        TIME          NULL,
    end_time          TIME          NULL,
    position          INT           NOT NULL DEFAULT 0,
    status            VARCHAR(10)   NOT NULL DEFAULT 'planned',
    is_customized     TINYINT(1)    NOT NULL DEFAULT 0,
    created_at        DATETIME(3)   NULL,
    updated_at        DATETIME(3)   NULL,
    CONSTRAINT PK_schedule_entries PRIMARY KEY (id),
    INDEX IX_schedule_entries_user_date (user_id, `date`),
    CONSTRAINT CK_schedule_entries_status CHECK (status IN ('planned', 'done', 'skipped')),
    CONSTRAINT FK_schedule_entries_users FOREIGN KEY (user_id) REFERENCES users (id),
    CONSTRAINT FK_schedule_entries_items FOREIGN KEY (schedule_item_id) REFERENCES schedule_items (id),
    CONSTRAINT FK_schedule_entries_rows FOREIGN KEY (schedule_row_id) REFERENCES schedule_rows (id) ON DELETE CASCADE,
    CONSTRAINT FK_schedule_entries_tags FOREIGN KEY (schedule_tag_id) REFERENCES schedule_tags (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS week_notes (
    id            BIGINT       NOT NULL AUTO_INCREMENT,
    user_id       BIGINT       NOT NULL,
    title         VARCHAR(50)  NOT NULL,
    body          LONGTEXT     NOT NULL,
    position      INT          NOT NULL DEFAULT 0,
    created_at    DATETIME(3)  NULL,
    updated_at    DATETIME(3)  NULL,
    CONSTRAINT PK_week_notes PRIMARY KEY (id),
    CONSTRAINT FK_week_notes_users FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================== Registro del módulo =====================
-- Módulo > categoría > pantalla > permiso, para que el Core (Roles y permisos) lo pueda asignar.
-- Roles: Administrador (lo usa él mismo) y Personal (todos los módulos de Vitae).
SET @Modulo := 'Semana', @Codigo := 'SE', @Orden := 30,
    @Icono := 'bi bi-calendar-week', @Ruta := 'semana.index', @Permiso := 'semana',
    @Descripcion := 'Mi semana: tu plan de lunes a domingo y lo que hiciste.', @Color := '#E5A93B';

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
