/*
    Vitae · Mi semana · Fase 2
    - schedule_weeks: qué semanas ya se armaron desde la plantilla (WeekPlanner::ensureWeek). Sin esta marca,
      una semana a la que le quitaste todas sus actividades se volvería a llenar al abrirla.
    - Pantallas del módulo en el menú: "Mi semana" (semana.index) y "Semana tipo" (semana.plantilla), con su
      permiso de menú (el acceso lo da el permiso "semana" en las rutas).
    Repetible: solo agrega lo que falte. Todo o nada.
*/
:setvar BD VITAE
USE [$(BD)];
SET NOCOUNT ON;
SET XACT_ABORT ON;

BEGIN TRAN;

IF OBJECT_ID(N'dbo.schedule_weeks', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.schedule_weeks (
        id            BIGINT IDENTITY(1,1) NOT NULL CONSTRAINT PK_schedule_weeks PRIMARY KEY,
        user_id       BIGINT         NOT NULL CONSTRAINT FK_schedule_weeks_users REFERENCES dbo.users (id) ON DELETE CASCADE,
        monday        DATE           NOT NULL,
        created_at    DATETIME2(3)   NULL,
        updated_at    DATETIME2(3)   NULL,
        CONSTRAINT UQ_schedule_weeks_user_monday UNIQUE (user_id, monday)
    );
END

UPDATE dbo.type_permissions
SET name = N'Mi semana', description = N'Tu plan de lunes a domingo, el avance de tu rutina y tus pendientes.', icon = N'bi-calendar-week'
WHERE route_name = N'semana.index' AND name <> N'Mi semana';

DECLARE @Ruta NVARCHAR(100) = N'semana.plantilla', @Nombre NVARCHAR(100) = N'Semana tipo',
        @Descripcion NVARCHAR(255) = N'Tu plan base, etiquetas de color, filas y notas de la semana.', @Icono NVARCHAR(50) = N'bi-grid-3x3-gap',
        @Orden INT = 2, @Categoria NVARCHAR(100) = N'semana.categoria';

INSERT INTO dbo.type_permissions (category_type_permissions_id, name, route_name, description, target, orden, color, icon)
SELECT ca.id, @Nombre, @Ruta, @Descripcion, '_self', @Orden, N'indigo', @Icono
FROM dbo.category_type_permissions ca
WHERE ca.route_name = @Categoria
  AND NOT EXISTS (SELECT 1 FROM dbo.type_permissions WHERE route_name = @Ruta);

INSERT INTO dbo.permissions (type_permissions_id, name, guard_name, route_name, orden, created_at, updated_at)
SELECT tp.id, @Ruta, 'web', N'Ver ' + @Nombre, @Orden, SYSDATETIME(), SYSDATETIME()
FROM dbo.type_permissions tp
WHERE tp.route_name = @Ruta
  AND NOT EXISTS (SELECT 1 FROM dbo.permissions WHERE name = @Ruta AND guard_name = 'web');

INSERT INTO dbo.role_has_permissions (permission_id, role_id)
SELECT p.id, r.id
FROM dbo.permissions p
JOIN dbo.roles r ON r.name IN (N'Administrador', N'Personal') AND r.guard_name = 'web'
WHERE p.name = @Ruta AND p.guard_name = 'web'
  AND NOT EXISTS (SELECT 1 FROM dbo.role_has_permissions x WHERE x.permission_id = p.id AND x.role_id = r.id);

COMMIT;
