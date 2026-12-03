/*
    Vitae · Diario
    Tabla journal_entries + registro del módulo (permiso "diario").
    body va cifrado por Laravel (cast encrypted con APP_KEY): en la base solo se ve el texto cifrado.
    Repetible: solo crea lo que falte. Todo o nada.
*/
:setvar BD VITAE
USE [$(BD)];
SET NOCOUNT ON;
SET XACT_ABORT ON;

BEGIN TRAN;

IF OBJECT_ID(N'dbo.journal_entries', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.journal_entries (
        id            BIGINT IDENTITY(1,1) NOT NULL CONSTRAINT PK_journal_entries PRIMARY KEY,
        user_id       BIGINT         NOT NULL CONSTRAINT FK_journal_entries_users REFERENCES dbo.users (id) ON DELETE CASCADE,
        [date]        DATE           NOT NULL,
        mood          TINYINT        NULL CONSTRAINT CK_journal_entries_mood CHECK (mood BETWEEN 1 AND 5),
        body          NVARCHAR(MAX)  NULL,
        created_at    DATETIME2(3)   NULL,
        updated_at    DATETIME2(3)   NULL,
        CONSTRAINT UQ_journal_entries_user_date UNIQUE (user_id, [date])
    );
END

-- ===================== Registro del módulo =====================
-- Módulo > categoría > pantalla > permiso, para que el Core (Roles y permisos) lo pueda asignar.
-- Roles: Administrador (lo usa él mismo) y Personal (todos los módulos de Vitae).
DECLARE @Modulo NVARCHAR(50) = N'Diario', @Codigo NVARCHAR(5) = N'DI', @Orden INT = 40,
        @Icono NVARCHAR(50) = N'bi bi-journal-text', @Ruta NVARCHAR(100) = N'diario.index', @Permiso NVARCHAR(100) = N'diario',
        @Descripcion NVARCHAR(255) = N'Una entrada por día con tu estado de ánimo.', @Color NVARCHAR(20) = N'#E5A93B';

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
