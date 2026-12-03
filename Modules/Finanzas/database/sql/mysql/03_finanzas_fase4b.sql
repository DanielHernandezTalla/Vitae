-- Nombre de la base: cámbialo solo aquí (USE). instalar-mysql.ps1 lo reescribe.
USE VITAE;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
/*
    Vitae · Finanzas · Fase 4b · MySQL 8 / MariaDB
    Pantallas de inversiones en el menú: "Inversiones" (finanzas.plazos, plazo fijo) y "Acciones" (finanzas.acciones),
    con su permiso de menú (el acceso lo da el permiso "finanzas" en las rutas).
    Repetible: solo agrega lo que falte. Todo o nada.
    La variable de tabla @Pantallas de SQL Server es aquí una tabla derivada (se repite en cada INSERT).
*/

START TRANSACTION;

INSERT INTO type_permissions (category_type_permissions_id, name, route_name, description, target, orden, color, icon)
SELECT ca.id, p.Nombre, p.Ruta, p.Descripcion, '_self', p.Orden, 'indigo', p.Icono
FROM (
              SELECT 'finanzas.plazos' AS Ruta, 'Inversiones' AS Nombre, 'Plazos fijos: cuánto llevas ganado, cuándo vencen y qué cobrar.' AS Descripcion, 'bi-piggy-bank' AS Icono, 4 AS Orden
    UNION ALL SELECT 'finanzas.acciones', 'Acciones', 'Tus ETFs y acciones: costo, valor de hoy y cuánto le vas ganando.', 'bi-graph-up-arrow', 5
) p
JOIN category_type_permissions ca ON ca.route_name = 'finanzas.categoria'
WHERE NOT EXISTS (SELECT 1 FROM type_permissions WHERE route_name = p.Ruta);

INSERT INTO permissions (type_permissions_id, name, guard_name, route_name, orden, created_at, updated_at)
SELECT tp.id, p.Ruta, 'web', CONCAT('Ver ', p.Nombre), p.Orden, NOW(3), NOW(3)
FROM (
              SELECT 'finanzas.plazos' AS Ruta, 'Inversiones' AS Nombre, 4 AS Orden
    UNION ALL SELECT 'finanzas.acciones', 'Acciones', 5
) p
JOIN type_permissions tp ON tp.route_name = p.Ruta
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE name = p.Ruta AND guard_name = 'web');

INSERT INTO role_has_permissions (permission_id, role_id)
SELECT pe.id, r.id
FROM (
              SELECT 'finanzas.plazos' AS Ruta
    UNION ALL SELECT 'finanzas.acciones'
) p
JOIN permissions pe ON pe.name = p.Ruta AND pe.guard_name = 'web'
JOIN roles r ON r.name IN ('Administrador', 'Personal') AND r.guard_name = 'web'
WHERE NOT EXISTS (SELECT 1 FROM role_has_permissions x WHERE x.permission_id = pe.id AND x.role_id = r.id);

COMMIT;
