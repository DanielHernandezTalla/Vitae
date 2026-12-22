/*
    Vitae · Datos iniciales (Core)
    Correr después de 01_VITAE_estructura.sql. Deja lista la administración de usuarios y roles:

        Módulo Core (/core)
        ├─ Categoría  Auth           Usuarios, Roles, Roles y permisos, Sistemas
        └─ Categoría  Navegación     Módulos, Categorías, Pantallas, Permisos

    Roles: Administrador (todos los permisos) y Autenticación (pantallas de Auth).
    Los módulos de Vitae (Tareas, Rutina, Semana, Diario, Finanzas) traen sus propios scripts en
    Modules/<Modulo>/database/sql/ y agregan su permiso a Administrador y al rol Personal.

    El usuario administrador:
      - En VITAE llena @AdminCorreo y @AdminHash (hash bcrypt de la contraseña, generado en la carpeta del proyecto con
            php -r "echo password_hash('LA_CONTRASEÑA', PASSWORD_BCRYPT), PHP_EOL;"
        no escribas la contraseña aquí). instalar.ps1 los pasa como -Correo y -Hash.
      - En VITAE_TEST déjalos vacíos: los tests crean sus propios usuarios.
    Se puede correr más de una vez: solo agrega lo que falte. Todo o nada.
    Después: php artisan permission:cache-reset
*/
:setvar BD VITAE
:setvar ADMIN_CORREO ""
:setvar ADMIN_HASH ""
USE [$(BD)];
SET NOCOUNT ON;
SET XACT_ABORT ON;

DECLARE @AdminNombre NVARCHAR(255) = N'Administrador';
DECLARE @AdminCorreo NVARCHAR(255) = N'$(ADMIN_CORREO)';   -- correo con el que vas a entrar
DECLARE @AdminHash   NVARCHAR(255) = N'$(ADMIN_HASH)';     -- hash bcrypt ($2y$...)

IF @AdminCorreo <> N'' AND @AdminHash NOT LIKE N'$2y$%'
    THROW 50001, 'El hash del administrador debe ser bcrypt (empieza con $2y$).', 1;

BEGIN TRAN;

-- ===================== Módulo Core =====================
INSERT INTO dbo.modulos (name, icono, color, route_name, orden, activo, codigo, created_at, updated_at)
SELECT N'Core', N'bi bi-gear-fill', N'#E5A93B', N'home.index', 900, 1, N'CR', SYSDATETIME(), SYSDATETIME()
WHERE NOT EXISTS (SELECT 1 FROM dbo.modulos x WHERE LOWER(x.name) = N'core');

INSERT INTO dbo.category_type_permissions (name, route_name, orden, modulo_id, icono, color)
SELECT c.name, c.route_name, c.orden, mo.id, c.icono, mo.color
FROM (VALUES
    (N'Auth',       'datos.auth',       1, N'bi bi-shield-lock'),
    (N'Navegación', 'datos.navegacion', 2, N'bi bi-diagram-3')
) c (name, route_name, orden, icono)
JOIN dbo.modulos mo ON mo.name = N'Core'
WHERE NOT EXISTS (SELECT 1 FROM dbo.category_type_permissions x WHERE x.route_name = c.route_name);

INSERT INTO dbo.type_permissions (category_type_permissions_id, name, route_name, description, target, orden, color, icon)
SELECT ca.id, p.name, p.route_name, p.descripcion, '_self', p.orden, p.color, p.icon
FROM (VALUES
    ('datos.auth',       N'Usuarios',         'datos.users.index',                   N'Alta, edición, baja y roles de los usuarios.',                          1, N'indigo', 'bi-people-fill'),
    ('datos.auth',       N'Roles',            'datos.roles.index',                   N'Catálogo de roles y sus permisos.',                                      2, N'purple', 'bi-person-badge-fill'),
    ('datos.auth',       N'Roles y permisos', 'datos.rolesypermisos.index',          N'Asigna permisos a los roles navegando por módulo, categoría y pantalla.', 3, N'blue',   'bi-shield-check'),
    ('datos.auth',       N'Sistemas',         'datos.sistemas.index',                N'Sistemas externos a los que se afilian roles y usuarios.',               4, N'gray',   'bi-hdd-network-fill'),
    ('datos.navegacion', N'Módulos',          'datos.modulos.index',                 N'Módulos del sistema: nombre, ícono, color y orden.',                     1, N'indigo', 'bi-grid-fill'),
    ('datos.navegacion', N'Categorías',       'datos.categorytypepermissions.index', N'Categorías de pantallas dentro de cada módulo.',                          2, N'blue',   'bi-folder-fill'),
    ('datos.navegacion', N'Pantallas',        'datos.typepermissions.index',         N'Pantallas de cada categoría (ruta, destino y orden).',                   3, N'teal',   'bi-window-stack'),
    ('datos.navegacion', N'Permisos',         'datos.permissions.index',             N'Permisos (eventos) de cada pantalla.',                                   4, N'orange', 'bi-key-fill')
) p (categoria, name, route_name, descripcion, orden, color, icon)
JOIN dbo.category_type_permissions ca ON ca.route_name = p.categoria
WHERE NOT EXISTS (SELECT 1 FROM dbo.type_permissions x WHERE x.route_name = p.route_name);

-- permissions.route_name guarda la descripción corta del permiso (así lo usa el Core)
INSERT INTO dbo.permissions (type_permissions_id, name, guard_name, route_name, orden, created_at, updated_at)
SELECT tp.id, p.name, 'web', p.descripcion, p.orden, SYSDATETIME(), SYSDATETIME()
FROM (VALUES
    ('datos.users.index',                   'datos.users.index',                     'Ver todos',              1),
    ('datos.users.index',                   'datos.users.show',                      'Ver detalle',            2),
    ('datos.users.index',                   'datos.users.create',                    'Pantalla de alta',       3),
    ('datos.users.index',                   'datos.users.store',                     'Crear',                  4),
    ('datos.users.index',                   'datos.users.edit',                      'Pantalla de edición',    5),
    ('datos.users.index',                   'datos.users.update',                    'Actualizar',             6),
    ('datos.users.index',                   'datos.users.destroy',                   'Dar de baja',            7),
    ('datos.roles.index',                   'datos.roles.index',                     'Ver todos',              1),
    ('datos.roles.index',                   'datos.roles.show',                      'Ver detalle',            2),
    ('datos.roles.index',                   'datos.roles.store',                     'Crear',                  3),
    ('datos.roles.index',                   'datos.roles.update',                    'Actualizar',             4),
    ('datos.roles.index',                   'datos.roles.destroy',                   'Eliminar',               5),
    ('datos.roles.index',                   'datos.destroyPermissions',              'Quitar permisos al rol', 6),
    ('datos.rolesypermisos.index',          'datos.rolesypermisos.index',            'Ver todos',              1),
    ('datos.rolesypermisos.index',          'datos.rolesypermisos.store',            'Crear',                  2),
    ('datos.rolesypermisos.index',          'datos.rolesypermisos.update',           'Actualizar',             3),
    ('datos.rolesypermisos.index',          'datos.rolesypermisos.destroy',          'Eliminar',               4),
    ('datos.sistemas.index',                'datos.sistemas.index',                  'Ver todos',              1),
    ('datos.sistemas.index',                'datos.sistemas.store',                  'Crear',                  2),
    ('datos.sistemas.index',                'datos.sistemas.update',                 'Actualizar',             3),
    ('datos.sistemas.index',                'datos.sistemas.destroy',                'Eliminar',               4),
    ('datos.modulos.index',                 'datos.modulos.index',                   'Ver todos',              1),
    ('datos.modulos.index',                 'datos.modulos.store',                   'Crear',                  2),
    ('datos.modulos.index',                 'datos.modulos.update',                  'Actualizar',             3),
    ('datos.modulos.index',                 'datos.modulos.destroy',                 'Eliminar',               4),
    ('datos.categorytypepermissions.index', 'datos.categorytypepermissions.index',   'Ver todos',              1),
    ('datos.categorytypepermissions.index', 'datos.categorytypepermissions.store',   'Crear',                  2),
    ('datos.categorytypepermissions.index', 'datos.categorytypepermissions.update',  'Actualizar',             3),
    ('datos.categorytypepermissions.index', 'datos.categorytypepermissions.destroy', 'Eliminar',               4),
    ('datos.typepermissions.index',         'datos.typepermissions.index',           'Ver todos',              1),
    ('datos.typepermissions.index',         'datos.typepermissions.store',           'Crear',                  2),
    ('datos.typepermissions.index',         'datos.typepermissions.update',          'Actualizar',             3),
    ('datos.typepermissions.index',         'datos.typepermissions.destroy',         'Eliminar',               4),
    ('datos.permissions.index',             'datos.permissions.index',               'Ver todos',              1),
    ('datos.permissions.index',             'datos.permissions.store',               'Crear',                  2),
    ('datos.permissions.index',             'datos.permissions.update',              'Actualizar',             3),
    ('datos.permissions.index',             'datos.permissions.destroy',             'Eliminar',               4)
) p (pantalla, name, descripcion, orden)
JOIN dbo.type_permissions tp ON tp.route_name = p.pantalla
WHERE NOT EXISTS (SELECT 1 FROM dbo.permissions x WHERE x.name = p.name AND x.guard_name = 'web');

-- ===================== Roles =====================
INSERT INTO dbo.roles (name, guard_name, modulo_id, created_at, updated_at)
SELECT r.name, 'web', mo.id, SYSDATETIME(), SYSDATETIME()
FROM (VALUES (N'Administrador', NULL), (N'Autenticación', N'Core')) r (name, modulo)
LEFT JOIN dbo.modulos mo ON mo.name = r.modulo
WHERE NOT EXISTS (SELECT 1 FROM dbo.roles x WHERE x.name = r.name AND x.guard_name = 'web');

INSERT INTO dbo.role_has_permissions (permission_id, role_id)
SELECT p.id, r.id
FROM dbo.permissions p
CROSS JOIN dbo.roles r
WHERE r.name = N'Administrador' AND r.guard_name = 'web' AND p.guard_name = 'web'
  AND NOT EXISTS (SELECT 1 FROM dbo.role_has_permissions x WHERE x.permission_id = p.id AND x.role_id = r.id);

INSERT INTO dbo.role_has_permissions (permission_id, role_id)
SELECT p.id, r.id
FROM dbo.permissions p
JOIN dbo.type_permissions tp ON tp.id = p.type_permissions_id
JOIN dbo.category_type_permissions ca ON ca.id = tp.category_type_permissions_id AND ca.route_name = 'datos.auth'
CROSS JOIN dbo.roles r
WHERE r.name = N'Autenticación' AND r.guard_name = 'web'
  AND p.name <> 'datos.users.password'   -- solo Administrador (07_VITAE_permiso_contrasena.sql)
  AND NOT EXISTS (SELECT 1 FROM dbo.role_has_permissions x WHERE x.permission_id = p.id AND x.role_id = r.id);

-- ===================== Usuario administrador =====================
-- email_verified_at con fecha: las rutas usan el middleware 'verified'
IF @AdminCorreo <> N'' AND NOT EXISTS (SELECT 1 FROM dbo.users WHERE email = @AdminCorreo)
    INSERT INTO dbo.users (name, email, email_verified_at, password, activo, created_at, updated_at)
    VALUES (@AdminNombre, @AdminCorreo, GETDATE(), @AdminHash, 1, GETDATE(), GETDATE());

INSERT INTO dbo.model_has_roles (role_id, model_type, model_id)
SELECT r.id, 'App\Models\User', u.id
FROM dbo.users u
JOIN dbo.roles r ON r.name = N'Administrador' AND r.guard_name = 'web'
WHERE u.email = @AdminCorreo
  AND NOT EXISTS (SELECT 1 FROM dbo.model_has_roles x WHERE x.role_id = r.id AND x.model_id = u.id AND x.model_type = 'App\Models\User');

COMMIT;
