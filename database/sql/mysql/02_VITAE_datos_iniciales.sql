-- Nombre de la base: cámbialo solo aquí (USE). instalar-mysql.ps1 lo reescribe.
USE VITAE;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
/*
    Vitae · Datos iniciales (Core) · MySQL 8 / MariaDB
    Correr después de 01_VITAE_estructura.sql. Deja lista la administración de usuarios y roles:

        Módulo Core (/core)
        ├─ Categoría  Auth           Usuarios, Roles, Roles y permisos, Sistemas
        └─ Categoría  Navegación     Módulos, Categorías, Pantallas, Permisos

    Roles: Administrador (todos los permisos) y Autenticación (pantallas de Auth).
    Los módulos de Vitae (Tareas, Rutina, Semana, Diario, Finanzas) traen sus propios scripts en
    Modules/<Modulo>/database/sql/mysql/ y agregan su permiso a Administrador y al rol Personal.

    El usuario administrador:
      - En VITAE llena @AdminCorreo y @AdminHash (hash bcrypt de la contraseña, generado en la carpeta del proyecto con
            php -r "echo password_hash('LA_CONTRASEÑA', PASSWORD_BCRYPT), PHP_EOL;"
        no escribas la contraseña aquí). instalar-mysql.ps1 los pasa como -Correo y -Hash.
      - En VITAE_TEST déjalos vacíos: los tests crean sus propios usuarios (si @AdminCorreo está vacío no se crea).
    Se puede correr más de una vez: solo agrega lo que falte. Todo o nada.
    Después: php artisan permission:cache-reset
*/

-- ===================== Usuario administrador (llenar) =====================
SET @AdminNombre := 'Administrador';
SET @AdminCorreo := '';   -- correo con el que vas a entrar (vacío = no crear administrador)
SET @AdminHash   := '';   -- hash bcrypt ($2y$...)

-- Si hay correo pero el hash no es bcrypt, se detiene aquí sin tocar nada (en MySQL, SIGNAL solo funciona dentro
-- de un procedimiento). Si se detiene, el procedimiento vitae_validar_admin queda creado; la siguiente corrida lo
-- reemplaza y lo borra.
DROP PROCEDURE IF EXISTS vitae_validar_admin;
DELIMITER $$
CREATE PROCEDURE vitae_validar_admin()
BEGIN
    IF IFNULL(@AdminCorreo, '') <> '' AND IFNULL(@AdminHash, '') NOT LIKE '$2y$%' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El hash del administrador debe ser bcrypt (empieza con $2y$).';
    END IF;
END$$
DELIMITER ;
CALL vitae_validar_admin();
DROP PROCEDURE IF EXISTS vitae_validar_admin;

START TRANSACTION;

-- ===================== Módulo Core =====================
INSERT INTO modulos (name, icono, color, route_name, orden, activo, codigo, created_at, updated_at)
SELECT 'Core', 'bi bi-gear-fill', '#E5A93B', 'home.index', 900, 1, 'CR', NOW(3), NOW(3)
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM modulos x WHERE LOWER(x.name) = 'core');

INSERT INTO category_type_permissions (name, route_name, orden, modulo_id, icono, color)
SELECT c.name, c.route_name, c.orden, mo.id, c.icono, mo.color
FROM (
              SELECT 'Auth' AS name, 'datos.auth' AS route_name, 1 AS orden, 'bi bi-shield-lock' AS icono
    UNION ALL SELECT 'Navegación',   'datos.navegacion',         2,          'bi bi-diagram-3'
) c
JOIN modulos mo ON mo.name = 'Core'
WHERE NOT EXISTS (SELECT 1 FROM category_type_permissions x WHERE x.route_name = c.route_name);

INSERT INTO type_permissions (category_type_permissions_id, name, route_name, description, target, orden, color, icon)
SELECT ca.id, p.name, p.route_name, p.descripcion, '_self', p.orden, p.color, p.icon
FROM (
              SELECT 'datos.auth' AS categoria, 'Usuarios' AS name, 'datos.users.index' AS route_name, 'Alta, edición, baja y roles de los usuarios.' AS descripcion, 1 AS orden, 'indigo' AS color, 'bi-people-fill' AS icon
    UNION ALL SELECT 'datos.auth',       'Roles',            'datos.roles.index',                   'Catálogo de roles y sus permisos.',                                        2, 'purple', 'bi-person-badge-fill'
    UNION ALL SELECT 'datos.auth',       'Roles y permisos', 'datos.rolesypermisos.index',          'Asigna permisos a los roles navegando por módulo, categoría y pantalla.', 3, 'blue',   'bi-shield-check'
    UNION ALL SELECT 'datos.auth',       'Sistemas',         'datos.sistemas.index',                'Sistemas externos a los que se afilian roles y usuarios.',                 4, 'gray',   'bi-hdd-network-fill'
    UNION ALL SELECT 'datos.navegacion', 'Módulos',          'datos.modulos.index',                 'Módulos del sistema: nombre, ícono, color y orden.',                       1, 'indigo', 'bi-grid-fill'
    UNION ALL SELECT 'datos.navegacion', 'Categorías',       'datos.categorytypepermissions.index', 'Categorías de pantallas dentro de cada módulo.',                            2, 'blue',   'bi-folder-fill'
    UNION ALL SELECT 'datos.navegacion', 'Pantallas',        'datos.typepermissions.index',         'Pantallas de cada categoría (ruta, destino y orden).',                     3, 'teal',   'bi-window-stack'
    UNION ALL SELECT 'datos.navegacion', 'Permisos',         'datos.permissions.index',             'Permisos (eventos) de cada pantalla.',                                     4, 'orange', 'bi-key-fill'
) p
JOIN category_type_permissions ca ON ca.route_name = p.categoria
WHERE NOT EXISTS (SELECT 1 FROM type_permissions x WHERE x.route_name = p.route_name);

-- permissions.route_name guarda la descripción corta del permiso (así lo usa el Core)
INSERT INTO permissions (type_permissions_id, name, guard_name, route_name, orden, created_at, updated_at)
SELECT tp.id, p.name, 'web', p.descripcion, p.orden, NOW(3), NOW(3)
FROM (
              SELECT 'datos.users.index' AS pantalla, 'datos.users.index' AS name, 'Ver todos' AS descripcion, 1 AS orden
    UNION ALL SELECT 'datos.users.index',                   'datos.users.show',                      'Ver detalle',            2
    UNION ALL SELECT 'datos.users.index',                   'datos.users.create',                    'Pantalla de alta',       3
    UNION ALL SELECT 'datos.users.index',                   'datos.users.store',                     'Crear',                  4
    UNION ALL SELECT 'datos.users.index',                   'datos.users.edit',                      'Pantalla de edición',    5
    UNION ALL SELECT 'datos.users.index',                   'datos.users.update',                    'Actualizar',             6
    UNION ALL SELECT 'datos.users.index',                   'datos.users.destroy',                   'Dar de baja',            7
    UNION ALL SELECT 'datos.roles.index',                   'datos.roles.index',                     'Ver todos',              1
    UNION ALL SELECT 'datos.roles.index',                   'datos.roles.show',                      'Ver detalle',            2
    UNION ALL SELECT 'datos.roles.index',                   'datos.roles.store',                     'Crear',                  3
    UNION ALL SELECT 'datos.roles.index',                   'datos.roles.update',                    'Actualizar',             4
    UNION ALL SELECT 'datos.roles.index',                   'datos.roles.destroy',                   'Eliminar',               5
    UNION ALL SELECT 'datos.roles.index',                   'datos.destroyPermissions',              'Quitar permisos al rol', 6
    UNION ALL SELECT 'datos.rolesypermisos.index',          'datos.rolesypermisos.index',            'Ver todos',              1
    UNION ALL SELECT 'datos.rolesypermisos.index',          'datos.rolesypermisos.store',            'Crear',                  2
    UNION ALL SELECT 'datos.rolesypermisos.index',          'datos.rolesypermisos.update',           'Actualizar',             3
    UNION ALL SELECT 'datos.rolesypermisos.index',          'datos.rolesypermisos.destroy',          'Eliminar',               4
    UNION ALL SELECT 'datos.sistemas.index',                'datos.sistemas.index',                  'Ver todos',              1
    UNION ALL SELECT 'datos.sistemas.index',                'datos.sistemas.store',                  'Crear',                  2
    UNION ALL SELECT 'datos.sistemas.index',                'datos.sistemas.update',                 'Actualizar',             3
    UNION ALL SELECT 'datos.sistemas.index',                'datos.sistemas.destroy',                'Eliminar',               4
    UNION ALL SELECT 'datos.modulos.index',                 'datos.modulos.index',                   'Ver todos',              1
    UNION ALL SELECT 'datos.modulos.index',                 'datos.modulos.store',                   'Crear',                  2
    UNION ALL SELECT 'datos.modulos.index',                 'datos.modulos.update',                  'Actualizar',             3
    UNION ALL SELECT 'datos.modulos.index',                 'datos.modulos.destroy',                 'Eliminar',               4
    UNION ALL SELECT 'datos.categorytypepermissions.index', 'datos.categorytypepermissions.index',   'Ver todos',              1
    UNION ALL SELECT 'datos.categorytypepermissions.index', 'datos.categorytypepermissions.store',   'Crear',                  2
    UNION ALL SELECT 'datos.categorytypepermissions.index', 'datos.categorytypepermissions.update',  'Actualizar',             3
    UNION ALL SELECT 'datos.categorytypepermissions.index', 'datos.categorytypepermissions.destroy', 'Eliminar',               4
    UNION ALL SELECT 'datos.typepermissions.index',         'datos.typepermissions.index',           'Ver todos',              1
    UNION ALL SELECT 'datos.typepermissions.index',         'datos.typepermissions.store',           'Crear',                  2
    UNION ALL SELECT 'datos.typepermissions.index',         'datos.typepermissions.update',          'Actualizar',             3
    UNION ALL SELECT 'datos.typepermissions.index',         'datos.typepermissions.destroy',         'Eliminar',               4
    UNION ALL SELECT 'datos.permissions.index',             'datos.permissions.index',               'Ver todos',              1
    UNION ALL SELECT 'datos.permissions.index',             'datos.permissions.store',               'Crear',                  2
    UNION ALL SELECT 'datos.permissions.index',             'datos.permissions.update',              'Actualizar',             3
    UNION ALL SELECT 'datos.permissions.index',             'datos.permissions.destroy',             'Eliminar',               4
) p
JOIN type_permissions tp ON tp.route_name = p.pantalla
WHERE NOT EXISTS (SELECT 1 FROM permissions x WHERE x.name = p.name AND x.guard_name = 'web');

-- ===================== Roles =====================
INSERT INTO roles (name, guard_name, modulo_id, created_at, updated_at)
SELECT r.name, 'web', mo.id, NOW(3), NOW(3)
FROM (
              SELECT 'Administrador' AS name, NULL AS modulo
    UNION ALL SELECT 'Autenticación',         'Core'
) r
LEFT JOIN modulos mo ON mo.name = r.modulo
WHERE NOT EXISTS (SELECT 1 FROM roles x WHERE x.name = r.name AND x.guard_name = 'web');

INSERT INTO role_has_permissions (permission_id, role_id)
SELECT p.id, r.id
FROM permissions p
CROSS JOIN roles r
WHERE r.name = 'Administrador' AND r.guard_name = 'web' AND p.guard_name = 'web'
  AND NOT EXISTS (SELECT 1 FROM role_has_permissions x WHERE x.permission_id = p.id AND x.role_id = r.id);

INSERT INTO role_has_permissions (permission_id, role_id)
SELECT p.id, r.id
FROM permissions p
JOIN type_permissions tp ON tp.id = p.type_permissions_id
JOIN category_type_permissions ca ON ca.id = tp.category_type_permissions_id AND ca.route_name = 'datos.auth'
CROSS JOIN roles r
WHERE r.name = 'Autenticación' AND r.guard_name = 'web'
  AND p.name <> 'datos.users.password'   -- solo Administrador (07_VITAE_permiso_contrasena.sql)
  AND NOT EXISTS (SELECT 1 FROM role_has_permissions x WHERE x.permission_id = p.id AND x.role_id = r.id);

-- ===================== Usuario administrador =====================
-- email_verified_at con fecha: las rutas usan el middleware 'verified'. Con @AdminCorreo vacío no hace nada.
INSERT INTO users (name, email, email_verified_at, password, activo, created_at, updated_at)
SELECT @AdminNombre, @AdminCorreo, NOW(), @AdminHash, 1, NOW(), NOW()
FROM DUAL
WHERE IFNULL(@AdminCorreo, '') <> ''
  AND NOT EXISTS (SELECT 1 FROM users WHERE email = @AdminCorreo);

-- En MySQL la diagonal inversa escapa dentro de comillas: 'App\\Models\\User' se guarda como App\Models\User
INSERT INTO model_has_roles (role_id, model_type, model_id)
SELECT r.id, 'App\\Models\\User', u.id
FROM users u
JOIN roles r ON r.name = 'Administrador' AND r.guard_name = 'web'
WHERE u.email = @AdminCorreo
  AND NOT EXISTS (SELECT 1 FROM model_has_roles x WHERE x.role_id = r.id AND x.model_id = u.id AND x.model_type = 'App\\Models\\User');

COMMIT;
