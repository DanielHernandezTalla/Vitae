-- Nombre de la base: cámbialo solo aquí (USE). instalar-mysql.ps1 lo reescribe.
USE VITAE;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
/*
    Vitae · Rutina · Fase 2 · MySQL 8 / MariaDB
    Pantallas del módulo en el menú: "Rutina de hoy" (rutina.index) y "Rutina semanal" (rutina.semana).
    El acceso lo da el permiso del módulo ("rutina", en las rutas); cada pantalla extra lleva además su propio
    permiso (rutina.semana) porque así decide el menú de la base qué pantallas mostrar.
    Repetible: solo agrega lo que falte. Todo o nada.
*/

START TRANSACTION;

-- La pantalla principal ya existe (01_rutina.sql): solo su nombre en el menú
UPDATE type_permissions
SET name = 'Rutina de hoy', description = 'Los 4 bloques de hoy con sus pasos, avance y racha.', icon = 'bi-sun'
WHERE route_name = 'rutina.index' AND name <> 'Rutina de hoy';

SET @Ruta := 'rutina.semana', @Nombre := 'Rutina semanal',
    @Descripcion := 'Tu hoja de rutina: pasos × lunes a domingo.', @Icono := 'bi-table',
    @Orden := 2, @Categoria := 'rutina.categoria';

INSERT INTO type_permissions (category_type_permissions_id, name, route_name, description, target, orden, color, icon)
SELECT ca.id, @Nombre, @Ruta, @Descripcion, '_self', @Orden, 'indigo', @Icono
FROM category_type_permissions ca
WHERE ca.route_name = @Categoria
  AND NOT EXISTS (SELECT 1 FROM type_permissions WHERE route_name = @Ruta);

INSERT INTO permissions (type_permissions_id, name, guard_name, route_name, orden, created_at, updated_at)
SELECT tp.id, @Ruta, 'web', CONCAT('Ver ', @Nombre), @Orden, NOW(3), NOW(3)
FROM type_permissions tp
WHERE tp.route_name = @Ruta
  AND NOT EXISTS (SELECT 1 FROM permissions WHERE name = @Ruta AND guard_name = 'web');

INSERT INTO role_has_permissions (permission_id, role_id)
SELECT p.id, r.id
FROM permissions p
JOIN roles r ON r.name IN ('Administrador', 'Personal') AND r.guard_name = 'web'
WHERE p.name = @Ruta AND p.guard_name = 'web'
  AND NOT EXISTS (SELECT 1 FROM role_has_permissions x WHERE x.permission_id = p.id AND x.role_id = r.id);

COMMIT;
