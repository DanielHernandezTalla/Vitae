/*
    Vitae · Rutina
    Tablas habits y habit_logs + registro del módulo (permiso "rutina").
    Repetible: solo crea lo que falte. Todo o nada.
*/
:setvar BD VITAE
USE [$(BD)];
SET NOCOUNT ON;
SET XACT_ABORT ON;

BEGIN TRAN;

-- Cada fila es un paso de la rutina. days_of_week: NULL = todos los días; si no, JSON ISO [2,3,4,5,6,7] (1 lunes … 7 domingo).
IF OBJECT_ID(N'dbo.habits', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.habits (
        id            BIGINT IDENTITY(1,1) NOT NULL CONSTRAINT PK_habits PRIMARY KEY,
        user_id       BIGINT         NOT NULL CONSTRAINT FK_habits_users REFERENCES dbo.users (id) ON DELETE CASCADE,
        name          NVARCHAR(100)  NOT NULL,
        block         NVARCHAR(10)   NOT NULL CONSTRAINT CK_habits_block CHECK (block IN (N'morning', N'day', N'night', N'weekly')),
        days_of_week  NVARCHAR(50)   NULL CONSTRAINT CK_habits_days CHECK (days_of_week IS NULL OR ISJSON(days_of_week) = 1),
        position      INT            NOT NULL CONSTRAINT DF_habits_position DEFAULT 0,
        note          NVARCHAR(255)  NULL,
        archived_at   DATETIME2(3)   NULL,
        created_at    DATETIME2(3)   NULL,
        updated_at    DATETIME2(3)   NULL
    );
    CREATE INDEX IX_habits_user_block ON dbo.habits (user_id, block, position);
END

-- Marcar = insertar, desmarcar = borrar la fila. Un paso weekly cuenta si tiene registro entre el lunes y el domingo.
IF OBJECT_ID(N'dbo.habit_logs', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.habit_logs (
        id            BIGINT IDENTITY(1,1) NOT NULL CONSTRAINT PK_habit_logs PRIMARY KEY,
        habit_id      BIGINT         NOT NULL CONSTRAINT FK_habit_logs_habits REFERENCES dbo.habits (id) ON DELETE CASCADE,
        [date]        DATE           NOT NULL,
        created_at    DATETIME2(3)   NULL,
        updated_at    DATETIME2(3)   NULL,
        CONSTRAINT UQ_habit_logs_habit_date UNIQUE (habit_id, [date])
    );
END

-- ===================== Registro del módulo =====================
-- Módulo > categoría > pantalla > permiso, para que el Core (Roles y permisos) lo pueda asignar.
-- Roles: Administrador (lo usa él mismo) y Personal (todos los módulos de Vitae).
DECLARE @Modulo NVARCHAR(50) = N'Rutina', @Codigo NVARCHAR(5) = N'RU', @Orden INT = 20,
        @Icono NVARCHAR(50) = N'bi bi-sun', @Ruta NVARCHAR(100) = N'rutina.index', @Permiso NVARCHAR(100) = N'rutina',
        @Descripcion NVARCHAR(255) = N'Rutina por bloques: mañana, durante el día, noche y semanal.', @Color NVARCHAR(20) = N'#E5A93B';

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
