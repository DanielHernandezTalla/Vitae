/*
    Vitae · Mi semana
    Tablas schedule_rows, schedule_tags, schedule_items (semana tipo), schedule_entries (cada semana real)
    y week_notes + registro del módulo (permiso "semana").
    Repetible: solo crea lo que falte. Todo o nada.

    SQL Server no admite dos caminos de borrado en cascada hacia la misma tabla. Por eso en schedule_items y
    schedule_entries la cascada viene de su fila (schedule_row_id), y la etiqueta o la actividad de plantilla
    se ponen en NULL desde la app (eventos de los modelos), no con la llave foránea.
*/
:setvar BD VITAE
USE [$(BD)];
SET NOCOUNT ON;
SET XACT_ABORT ON;

BEGIN TRAN;

IF OBJECT_ID(N'dbo.schedule_rows', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.schedule_rows (
        id            BIGINT IDENTITY(1,1) NOT NULL CONSTRAINT PK_schedule_rows PRIMARY KEY,
        user_id       BIGINT         NOT NULL CONSTRAINT FK_schedule_rows_users REFERENCES dbo.users (id) ON DELETE CASCADE,
        name          NVARCHAR(50)   NOT NULL,
        position      INT            NOT NULL CONSTRAINT DF_schedule_rows_position DEFAULT 0,
        created_at    DATETIME2(3)   NULL,
        updated_at    DATETIME2(3)   NULL
    );
END

IF OBJECT_ID(N'dbo.schedule_tags', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.schedule_tags (
        id            BIGINT IDENTITY(1,1) NOT NULL CONSTRAINT PK_schedule_tags PRIMARY KEY,
        user_id       BIGINT         NOT NULL CONSTRAINT FK_schedule_tags_users REFERENCES dbo.users (id) ON DELETE CASCADE,
        name          NVARCHAR(50)   NOT NULL,
        color         CHAR(7)        NOT NULL,
        position      INT            NOT NULL CONSTRAINT DF_schedule_tags_position DEFAULT 0,
        created_at    DATETIME2(3)   NULL,
        updated_at    DATETIME2(3)   NULL
    );
END

IF OBJECT_ID(N'dbo.schedule_items', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.schedule_items (
        id               BIGINT IDENTITY(1,1) NOT NULL CONSTRAINT PK_schedule_items PRIMARY KEY,
        user_id          BIGINT         NOT NULL CONSTRAINT FK_schedule_items_users REFERENCES dbo.users (id),
        schedule_row_id  BIGINT         NOT NULL CONSTRAINT FK_schedule_items_rows REFERENCES dbo.schedule_rows (id) ON DELETE CASCADE,
        schedule_tag_id  BIGINT         NULL CONSTRAINT FK_schedule_items_tags REFERENCES dbo.schedule_tags (id),
        day_of_week      TINYINT        NOT NULL CONSTRAINT CK_schedule_items_day CHECK (day_of_week BETWEEN 1 AND 7),
        title            NVARCHAR(100)  NOT NULL,
        start_time       TIME(0)        NULL,
        end_time         TIME(0)        NULL,
        position         INT            NOT NULL CONSTRAINT DF_schedule_items_position DEFAULT 0,
        created_at       DATETIME2(3)   NULL,
        updated_at       DATETIME2(3)   NULL
    );
    CREATE INDEX IX_schedule_items_user_day ON dbo.schedule_items (user_id, day_of_week);
END

IF OBJECT_ID(N'dbo.schedule_entries', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.schedule_entries (
        id                BIGINT IDENTITY(1,1) NOT NULL CONSTRAINT PK_schedule_entries PRIMARY KEY,
        user_id           BIGINT         NOT NULL CONSTRAINT FK_schedule_entries_users REFERENCES dbo.users (id),
        schedule_item_id  BIGINT         NULL CONSTRAINT FK_schedule_entries_items REFERENCES dbo.schedule_items (id),
        schedule_row_id   BIGINT         NOT NULL CONSTRAINT FK_schedule_entries_rows REFERENCES dbo.schedule_rows (id) ON DELETE CASCADE,
        schedule_tag_id   BIGINT         NULL CONSTRAINT FK_schedule_entries_tags REFERENCES dbo.schedule_tags (id),
        [date]            DATE           NOT NULL,
        title             NVARCHAR(100)  NOT NULL,
        start_time        TIME(0)        NULL,
        end_time          TIME(0)        NULL,
        position          INT            NOT NULL CONSTRAINT DF_schedule_entries_position DEFAULT 0,
        status            NVARCHAR(10)   NOT NULL CONSTRAINT DF_schedule_entries_status DEFAULT N'planned'
                                         CONSTRAINT CK_schedule_entries_status CHECK (status IN (N'planned', N'done', N'skipped')),
        is_customized     BIT            NOT NULL CONSTRAINT DF_schedule_entries_custom DEFAULT 0,
        created_at        DATETIME2(3)   NULL,
        updated_at        DATETIME2(3)   NULL
    );
    CREATE INDEX IX_schedule_entries_user_date ON dbo.schedule_entries (user_id, [date]);
END

IF OBJECT_ID(N'dbo.week_notes', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.week_notes (
        id            BIGINT IDENTITY(1,1) NOT NULL CONSTRAINT PK_week_notes PRIMARY KEY,
        user_id       BIGINT         NOT NULL CONSTRAINT FK_week_notes_users REFERENCES dbo.users (id) ON DELETE CASCADE,
        title         NVARCHAR(50)   NOT NULL,
        body          NVARCHAR(MAX)  NOT NULL,
        position      INT            NOT NULL CONSTRAINT DF_week_notes_position DEFAULT 0,
        created_at    DATETIME2(3)   NULL,
        updated_at    DATETIME2(3)   NULL
    );
END

-- ===================== Registro del módulo =====================
-- Módulo > categoría > pantalla > permiso, para que el Core (Roles y permisos) lo pueda asignar.
-- Roles: Administrador (lo usa él mismo) y Personal (todos los módulos de Vitae).
DECLARE @Modulo NVARCHAR(50) = N'Semana', @Codigo NVARCHAR(5) = N'SE', @Orden INT = 30,
        @Icono NVARCHAR(50) = N'bi bi-calendar-week', @Ruta NVARCHAR(100) = N'semana.index', @Permiso NVARCHAR(100) = N'semana',
        @Descripcion NVARCHAR(255) = N'Mi semana: tu plan de lunes a domingo y lo que hiciste.', @Color NVARCHAR(20) = N'#E5A93B';

INSERT INTO dbo.modulos (name, icono, color, route_name, orden, activo, codigo, created_at, updated_at)
SELECT @Modulo, @Icono, @Color, @Ruta, @Orden, 1, @Codigo, SYSDATETIME(), SYSDATETIME()
WHERE NOT EXISTS (SELECT 1 FROM dbo.modulos WHERE LOWER(name) = LOWER(@Modulo));

INSERT INTO dbo.category_type_permissions (name, route_name, orden, modulo_id, icono, color)
SELECT @Modulo, @Permiso + '.categoria', 1, mo.id, @Icono, @Color
FROM dbo.modulos mo
WHERE mo.name = @Modulo
  AND NOT EXISTS (SELECT 1 FROM dbo.category_type_permissions WHERE route_name = @Permiso + '.categoria');

INSERT INTO dbo.type_permissions (category_type_permissions_id, name, route_name, description, target, orden, color, icon)
SELECT ca.id, @Modulo, @Ruta, @Descripcion, '_self', 1, N'indigo', REPLACE(@Icono, N'bi ', N'')
FROM dbo.category_type_permissions ca
WHERE ca.route_name = @Permiso + '.categoria'
  AND NOT EXISTS (SELECT 1 FROM dbo.type_permissions WHERE route_name = @Ruta);

INSERT INTO dbo.permissions (type_permissions_id, name, guard_name, route_name, orden, created_at, updated_at)
SELECT tp.id, @Permiso, 'web', N'Usar ' + @Modulo, 1, SYSDATETIME(), SYSDATETIME()
FROM dbo.type_permissions tp
WHERE tp.route_name = @Ruta
  AND NOT EXISTS (SELECT 1 FROM dbo.permissions WHERE name = @Permiso AND guard_name = 'web');

INSERT INTO dbo.roles (name, guard_name, modulo_id, created_at, updated_at)
SELECT N'Personal', 'web', NULL, SYSDATETIME(), SYSDATETIME()
WHERE NOT EXISTS (SELECT 1 FROM dbo.roles WHERE name = N'Personal' AND guard_name = 'web');

INSERT INTO dbo.role_has_permissions (permission_id, role_id)
SELECT p.id, r.id
FROM dbo.permissions p
JOIN dbo.roles r ON r.name IN (N'Administrador', N'Personal') AND r.guard_name = 'web'
WHERE p.name = @Permiso AND p.guard_name = 'web'
  AND NOT EXISTS (SELECT 1 FROM dbo.role_has_permissions x WHERE x.permission_id = p.id AND x.role_id = r.id);

COMMIT;
