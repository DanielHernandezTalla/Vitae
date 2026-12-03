/*
    Vitae · Tareas
    Tabla tasks + registro del módulo (modulos, categoría, pantalla y permiso "tareas").
    Repetible: solo crea lo que falte. Todo o nada.
*/
:setvar BD VITAE
USE [$(BD)];
SET NOCOUNT ON;
SET XACT_ABORT ON;

BEGIN TRAN;

IF OBJECT_ID(N'dbo.tasks', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.tasks (
        id            BIGINT IDENTITY(1,1) NOT NULL CONSTRAINT PK_tasks PRIMARY KEY,
        user_id       BIGINT         NOT NULL CONSTRAINT FK_tasks_users REFERENCES dbo.users (id) ON DELETE CASCADE,
        title         NVARCHAR(200)  NOT NULL,
        notes         NVARCHAR(MAX)  NULL,
        due_date      DATE           NULL,
        priority      TINYINT        NOT NULL CONSTRAINT DF_tasks_priority DEFAULT 0 CONSTRAINT CK_tasks_priority CHECK (priority IN (0, 1)),
        position      INT            NOT NULL CONSTRAINT DF_tasks_position DEFAULT 0,
        completed_at  DATETIME2(3)   NULL,
        deleted_at    DATETIME2(3)   NULL,
        created_at    DATETIME2(3)   NULL,
        updated_at    DATETIME2(3)   NULL
    );
    CREATE INDEX IX_tasks_user_completed_due ON dbo.tasks (user_id, completed_at, due_date);
END

-- ===================== Registro del módulo =====================
-- Módulo > categoría > pantalla > permiso, para que el Core (Roles y permisos) lo pueda asignar.
-- Roles: Administrador (lo usa él mismo) y Personal (todos los módulos de Vitae).
DECLARE @Modulo NVARCHAR(50) = N'Tareas', @Codigo NVARCHAR(5) = N'TA', @Orden INT = 10,
        @Icono NVARCHAR(50) = N'bi bi-check2-square', @Ruta NVARCHAR(100) = N'tareas.index', @Permiso NVARCHAR(100) = N'tareas',
        @Descripcion NVARCHAR(255) = N'Pendientes con fecha, prioridad y notas.', @Color NVARCHAR(20) = N'#E5A93B';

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
