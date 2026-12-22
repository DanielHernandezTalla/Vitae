/*
    Vitae · Permiso para cambiar la contraseña de otro usuario (datos.users.password)

    La pantalla Usuarios ya traía el botón y la ruta, pero el permiso nunca se registró. Se lo da solo al rol
    Administrador: quien lo tiene puede entrar como cualquier otro usuario.
    Se puede correr más de una vez: solo agrega lo que falte. Todo o nada.
    Después: php artisan permission:cache-reset
*/
:setvar BD VITAE
USE [$(BD)];
SET NOCOUNT ON;
SET XACT_ABORT ON;

BEGIN TRAN;

INSERT INTO dbo.permissions (type_permissions_id, name, guard_name, route_name, orden, created_at, updated_at)
SELECT tp.id, 'datos.users.password', 'web', N'Cambiar contraseña', 8, SYSDATETIME(), SYSDATETIME()
FROM dbo.type_permissions tp
WHERE tp.route_name = 'datos.users.index'
  AND NOT EXISTS (SELECT 1 FROM dbo.permissions x WHERE x.name = 'datos.users.password' AND x.guard_name = 'web');

INSERT INTO dbo.role_has_permissions (permission_id, role_id)
SELECT p.id, r.id
FROM dbo.permissions p
JOIN dbo.roles r ON r.name = N'Administrador' AND r.guard_name = 'web'
WHERE p.name = 'datos.users.password' AND p.guard_name = 'web'
  AND NOT EXISTS (SELECT 1 FROM dbo.role_has_permissions x WHERE x.permission_id = p.id AND x.role_id = r.id);

COMMIT;
