/*
    ERP MTISS · Datos iniciales (base MTISS)
    Correr después de 01_MTISS_estructura.sql. Deja lista la navegación, los permisos, los roles y el usuario administrador:

        Módulo Core (/core)
        ├─ Categoría  Auth           Usuarios, Roles, Roles y permisos, Sistemas, Tipos de usuario
        └─ Categoría  Navegación     Módulos, Categorías, Pantallas, Permisos
        Módulo Herramientas (/herramientas)
        └─ Categoría  Apps           MTISS Archivos, MTISS Notas (se abren en su subdominio)

    Roles:
        Administrador               → todos los permisos
        Autenticación               → pantallas de la categoría Auth
        Archivos                    → archivos.index
        Archivos - Administrador    → archivos.index, archivos.admin
        Notas                       → notas.index

    ANTES DE CORRERLO llena las variables del bloque "Usuario administrador":
      - @AdminHash: hash bcrypt de la contraseña, generado en la carpeta del proyecto con
            php -r "echo password_hash('LA_CONTRASEÑA', PASSWORD_BCRYPT), PHP_EOL;"
        (no escribas la contraseña en este archivo; solo el hash, que empieza con $2y$).
    Se puede correr más de una vez: solo agrega lo que falte.
    Todo o nada: si algo falla no se aplica ningún cambio.
    Después de correrlo: php artisan permission:cache-reset
*/
USE [MTISS];
SET NOCOUNT ON;
SET XACT_ABORT ON;

-- ===================== Usuario administrador (llenar) =====================
DECLARE @AdminNombre NVARCHAR(255) = N'Administrador';
DECLARE @AdminCorreo NVARCHAR(255) = N'';   -- correo con el que vas a entrar
DECLARE @AdminHash   NVARCHAR(255) = N'';   -- hash bcrypt ($2y$...)

IF @AdminCorreo = N'' OR @AdminHash NOT LIKE N'$2y$%'
    THROW 50001, 'Llena @AdminCorreo y @AdminHash (hash bcrypt que empieza con $2y$) antes de correr el script.', 1;

BEGIN TRAN;

-- ===================== Tipos de usuario =====================
INSERT INTO dbo.type_users (name)
SELECT t.name
FROM (VALUES (N'Correo empresarial'), (N'Correo compartido'), (N'Correo personal')) t (name)
WHERE NOT EXISTS (SELECT 1 FROM dbo.type_users x WHERE x.name = t.name);

-- ===================== Módulos =====================
INSERT INTO dbo.modulos (name, icono, color, route_name, orden, activo, codigo, created_at, updated_at)
SELECT m.name, m.icono, m.color, m.route_name, m.orden, 1, m.codigo, SYSDATETIME(), SYSDATETIME()
FROM (VALUES
    (N'Core',         N'bi bi-gear-fill', N'#c93c1e', N'home.index',         900, N'CR'),
    (N'Herramientas', N'bi bi-tools',     N'#4a4a4a', N'herramientas.index', 910, N'HR')
) m (name, icono, color, route_name, orden, codigo)
WHERE NOT EXISTS (SELECT 1 FROM dbo.modulos x WHERE LOWER(x.name) = LOWER(m.name));

-- ===================== Categorías =====================
INSERT INTO dbo.category_type_permissions (name, route_name, orden, modulo_id, icono, color)
SELECT c.name, c.route_name, c.orden, mo.id, c.icono, mo.color
FROM (VALUES
    (N'Core',         N'Auth',       'datos.auth',        1, N'bi bi-shield-lock'),
    (N'Core',         N'Navegación', 'datos.navegacion',  2, N'bi bi-diagram-3'),
    (N'Herramientas', N'Apps',       'herramientas.apps', 1, N'bi bi-grid-3x3-gap')
) c (modulo, name, route_name, orden, icono)
JOIN dbo.modulos mo ON mo.name = c.modulo
WHERE NOT EXISTS (SELECT 1 FROM dbo.category_type_permissions x WHERE x.route_name = c.route_name);

-- ===================== Pantallas =====================
INSERT INTO dbo.type_permissions (category_type_permissions_id, name, route_name, description, target, orden, color, icon)
SELECT ca.id, p.name, p.route_name, p.descripcion, p.target, p.orden, p.color, p.icon
FROM (VALUES
    ('datos.auth',        N'Usuarios',          'datos.users.index',                  N'Alta, edición, baja y roles de los usuarios.',                                  '_self',  1, N'indigo', 'bi-people-fill'),
    ('datos.auth',        N'Roles',             'datos.roles.index',                  N'Catálogo de roles y sus permisos.',                                              '_self',  2, N'purple', 'bi-person-badge-fill'),
    ('datos.auth',        N'Roles y permisos',  'datos.rolesypermisos.index',         N'Asigna permisos a los roles navegando por módulo, categoría y pantalla.',         '_self',  3, N'blue',   'bi-shield-check'),
    ('datos.auth',        N'Sistemas',          'datos.sistemas.index',               N'Sistemas externos a los que se afilian roles y usuarios.',                       '_self',  4, N'gray',   'bi-hdd-network-fill'),
    ('datos.auth',        N'Tipos de usuario',  'datos.typeusers.index',              N'Administra los tipos de usuario (correo empresarial, compartido, personal).',    '_self',  5, N'teal',   'bi-person-vcard-fill'),
    ('datos.navegacion',  N'Módulos',           'datos.modulos.index',                N'Módulos del sistema: nombre, ícono, color y orden.',                             '_self',  1, N'indigo', 'bi-grid-fill'),
    ('datos.navegacion',  N'Categorías',        'datos.categorytypepermissions.index',N'Categorías de pantallas dentro de cada módulo.',                                  '_self',  2, N'blue',   'bi-folder-fill'),
    ('datos.navegacion',  N'Pantallas',         'datos.typepermissions.index',        N'Pantallas de cada categoría (ruta, destino y orden).',                           '_self',  3, N'teal',   'bi-window-stack'),
    ('datos.navegacion',  N'Permisos',          'datos.permissions.index',            N'Permisos (eventos) de cada pantalla.',                                           '_self',  4, N'orange', 'bi-key-fill'),
    ('herramientas.apps', N'MTISS Archivos',    'archivos.index',                     N'Documentos del equipo: sube, comparte y encuentra archivos. Se abre en su propia ventana.', '_blank', 1, N'stone',  'bi-folder2-open'),
    ('herramientas.apps', N'MTISS Notas',       'notas.index',                        N'Notas rápidas: escribe, fija, archiva y comparte notas. Se abre en su propia ventana.',     '_blank', 2, N'lime',   'bi-sticky')
) p (categoria, name, route_name, descripcion, target, orden, color, icon)
JOIN dbo.category_type_permissions ca ON ca.route_name = p.categoria
WHERE NOT EXISTS (SELECT 1 FROM dbo.type_permissions x WHERE x.route_name = p.route_name);

-- ===================== Permisos (eventos de cada pantalla) =====================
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
    ('datos.typeusers.index',               'datos.typeusers.index',                 'Ver todos',              1),
    ('datos.typeusers.index',               'datos.typeusers.store',                 'Crear',                  2),
    ('datos.typeusers.index',               'datos.typeusers.update',                'Actualizar',             3),
    ('datos.typeusers.index',               'datos.typeusers.destroy',               'Eliminar',               4),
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
    ('datos.permissions.index',             'datos.permissions.destroy',             'Eliminar',               4),
    ('archivos.index',                      'archivos.index',                        'Usar MTISS Archivos',    1),
    ('archivos.index',                      'archivos.admin',                        'Administrar Archivos',   2),
    ('notas.index',                         'notas.index',                           'Usar MTISS Notas',       1)
) p (pantalla, name, descripcion, orden)
JOIN dbo.type_permissions tp ON tp.route_name = p.pantalla
WHERE NOT EXISTS (SELECT 1 FROM dbo.permissions x WHERE x.name = p.name AND x.guard_name = 'web');

-- ===================== Roles =====================
INSERT INTO dbo.roles (name, guard_name, modulo_id, created_at, updated_at)
SELECT r.name, 'web', mo.id, SYSDATETIME(), SYSDATETIME()
FROM (VALUES
    (N'Administrador',            NULL),
    (N'Autenticación',            N'Core'),
    (N'Archivos',                 N'Herramientas'),
    (N'Archivos - Administrador', N'Herramientas'),
    (N'Notas',                    N'Herramientas')
) r (name, modulo)
LEFT JOIN dbo.modulos mo ON mo.name = r.modulo
WHERE NOT EXISTS (SELECT 1 FROM dbo.roles x WHERE x.name = r.name AND x.guard_name = 'web');

-- Administrador: todos los permisos (también los que se agreguen después si vuelves a correr este script)
INSERT INTO dbo.role_has_permissions (permission_id, role_id)
SELECT p.id, r.id
FROM dbo.permissions p
CROSS JOIN dbo.roles r
WHERE r.name = N'Administrador' AND r.guard_name = 'web' AND p.guard_name = 'web'
  AND NOT EXISTS (SELECT 1 FROM dbo.role_has_permissions x WHERE x.permission_id = p.id AND x.role_id = r.id);

-- Autenticación: las pantallas de la categoría Auth
INSERT INTO dbo.role_has_permissions (permission_id, role_id)
SELECT p.id, r.id
FROM dbo.permissions p
JOIN dbo.type_permissions tp ON tp.id = p.type_permissions_id
JOIN dbo.category_type_permissions ca ON ca.id = tp.category_type_permissions_id AND ca.route_name = 'datos.auth'
CROSS JOIN dbo.roles r
WHERE r.name = N'Autenticación' AND r.guard_name = 'web'
  AND NOT EXISTS (SELECT 1 FROM dbo.role_has_permissions x WHERE x.permission_id = p.id AND x.role_id = r.id);

INSERT INTO dbo.role_has_permissions (permission_id, role_id)
SELECT p.id, r.id
FROM (VALUES
    (N'Archivos',                 'archivos.index'),
    (N'Archivos - Administrador', 'archivos.index'),
    (N'Archivos - Administrador', 'archivos.admin'),
    (N'Notas',                    'notas.index')
) m (rol, permiso)
JOIN dbo.roles r ON r.name = m.rol AND r.guard_name = 'web'
JOIN dbo.permissions p ON p.name = m.permiso AND p.guard_name = 'web'
WHERE NOT EXISTS (SELECT 1 FROM dbo.role_has_permissions x WHERE x.permission_id = p.id AND x.role_id = r.id);

-- ===================== Usuario administrador =====================
-- email_verified_at con fecha: las rutas usan el middleware 'verified'
IF NOT EXISTS (SELECT 1 FROM dbo.users WHERE email = @AdminCorreo)
    INSERT INTO dbo.users (type_user_id, name, email, email_verified_at, password, activo, created_at, updated_at)
    SELECT (SELECT TOP 1 id FROM dbo.type_users WHERE name = N'Correo empresarial'),
           @AdminNombre, @AdminCorreo, GETDATE(), @AdminHash, 1, GETDATE(), GETDATE();

INSERT INTO dbo.model_has_roles (role_id, model_type, model_id)
SELECT r.id, 'App\Models\User', u.id
FROM dbo.users u
CROSS JOIN dbo.roles r
WHERE u.email = @AdminCorreo
  AND r.name IN (N'Administrador', N'Archivos - Administrador', N'Notas') AND r.guard_name = 'web'
  AND NOT EXISTS (SELECT 1 FROM dbo.model_has_roles x WHERE x.role_id = r.id AND x.model_id = u.id AND x.model_type = 'App\Models\User');

COMMIT;

-- ===================== Revisión =====================
SELECT mo.name AS modulo, ca.name AS categoria, tp.name AS pantalla, tp.route_name, COUNT(p.id) AS permisos
FROM dbo.modulos mo
JOIN dbo.category_type_permissions ca ON ca.modulo_id = mo.id
JOIN dbo.type_permissions tp ON tp.category_type_permissions_id = ca.id
LEFT JOIN dbo.permissions p ON p.type_permissions_id = tp.id
GROUP BY mo.name, mo.orden, ca.name, ca.orden, tp.name, tp.route_name, tp.orden
ORDER BY mo.orden, ca.orden, tp.orden;

SELECT u.id, u.name, u.email, r.name AS rol
FROM dbo.users u
JOIN dbo.model_has_roles mr ON mr.model_id = u.id AND mr.model_type = 'App\Models\User'
JOIN dbo.roles r ON r.id = mr.role_id
WHERE u.email = @AdminCorreo;
