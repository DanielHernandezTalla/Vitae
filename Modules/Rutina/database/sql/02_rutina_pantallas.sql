/*
    Vitae · Rutina · Fase 2
    Pantallas del módulo en el menú: "Rutina de hoy" (rutina.index) y "Rutina semanal" (rutina.semana).
    El acceso lo da el permiso del módulo ("rutina", en las rutas); cada pantalla extra lleva además su propio
    permiso (rutina.semana) porque así decide el menú de la base qué pantallas mostrar.
    Repetible: solo agrega lo que falte. Todo o nada.
*/
:setvar BD VITAE
USE [$(BD)];
SET NOCOUNT ON;
SET XACT_ABORT ON;

BEGIN TRAN;

-- La pantalla principal ya existe (01_rutina.sql): solo su nombre en el menú
UPDATE dbo.type_permissions
SET name = N'Rutina de hoy', description = N'Los 4 bloques de hoy con sus pasos, avance y racha.', icon = N'bi-sun'
WHERE route_name = N'rutina.index' AND name <> N'Rutina de hoy';

DECLARE @Ruta NVARCHAR(100) = N'rutina.semana', @Nombre NVARCHAR(100) = N'Rutina semanal',
        @Descripcion NVARCHAR(255) = N'Tu hoja de rutina: pasos × lunes a domingo.', @Icono NVARCHAR(50) = N'bi-table',
        @Orden INT = 2, @Categoria NVARCHAR(100) = N'rutina.categoria';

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
