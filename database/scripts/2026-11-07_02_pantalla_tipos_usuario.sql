/*
   Pantalla "Tipos de usuario" del Core (catálogo /core/typeusers).

   Antes no tenía pantalla ni permisos en la BD, así que nadie podía abrirla.
   Este script la da de alta en la categoría "Auth" (la del resto de catálogos del Core),
   crea sus 4 permisos y se los da al rol "Autenticación" (el mismo que tiene Sistemas).

   Idempotente: se puede correr más de una vez.
   Al terminar: php artisan permission:cache-reset
*/
SET NOCOUNT ON;
BEGIN TRAN;

DECLARE @Categoria BIGINT = (SELECT category_type_permissions_id FROM GSK.dbo.type_permissions WHERE route_name = N'datos.sistemas.index');

IF NOT EXISTS (SELECT 1 FROM GSK.dbo.type_permissions WHERE route_name = N'datos.typeusers.index')
    INSERT INTO GSK.dbo.type_permissions (category_type_permissions_id, name, route_name, description, icon, color, orden, target)
    VALUES (@Categoria, N'Tipos de usuario', N'datos.typeusers.index',
            N'Administra los tipos de usuario (correo empresarial, compartido, personal).',
            N'bi-person-vcard-fill', N'teal', 9, N'_self');

DECLARE @Pantalla BIGINT = (SELECT id FROM GSK.dbo.type_permissions WHERE route_name = N'datos.typeusers.index');

DECLARE @Permisos TABLE (name NVARCHAR(255), descripcion VARCHAR(255), orden INT);
INSERT INTO @Permisos VALUES
    (N'datos.typeusers.index',   'Ver todos',  1),
    (N'datos.typeusers.store',   'Crear',      2),
    (N'datos.typeusers.update',  'Actualizar', 3),
    (N'datos.typeusers.destroy', 'Eliminar',   4);

INSERT INTO GSK.dbo.permissions (type_permissions_id, name, guard_name, route_name, orden, created_at, updated_at)
SELECT @Pantalla, p.name, N'web', p.descripcion, p.orden, GETDATE(), GETDATE()
FROM @Permisos p
WHERE NOT EXISTS (SELECT 1 FROM GSK.dbo.permissions x WHERE x.name = p.name AND x.guard_name = N'web');

INSERT INTO GSK.dbo.role_has_permissions (permission_id, role_id)
SELECT pe.id, r.id
FROM GSK.dbo.permissions pe
JOIN @Permisos p ON p.name = pe.name
CROSS JOIN GSK.dbo.roles r
WHERE r.name = N'Autenticación' AND pe.guard_name = N'web'
  AND NOT EXISTS (SELECT 1 FROM GSK.dbo.role_has_permissions x WHERE x.permission_id = pe.id AND x.role_id = r.id);

COMMIT;

SELECT tp.id, tp.name, tp.route_name, pe.name AS permiso
FROM GSK.dbo.type_permissions tp
JOIN GSK.dbo.permissions pe ON pe.type_permissions_id = tp.id
WHERE tp.route_name = N'datos.typeusers.index';
