-- Nombre de la base: cámbialo solo aquí (USE). instalar-mysql.ps1 lo reescribe.
USE VITAE;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
/*
    Vitae · Finanzas · Fase 4a · MySQL 8 / MariaDB
    Pantallas del módulo en el menú: "Patrimonio" (finanzas.index), "Cuentas" (finanzas.cuentas) y "Movimientos"
    (finanzas.movimientos), con su permiso de menú (el acceso lo da el permiso "finanzas" en las rutas).
    Repetible: solo agrega lo que falte. Todo o nada.
    La variable de tabla @Pantallas de SQL Server es aquí una tabla derivada (se repite en cada INSERT).
*/

START TRANSACTION;

UPDATE type_permissions
SET name = 'Patrimonio', description = 'Cuánto vale todo lo que tienes, por grupo, y los pagos que vienen.', icon = 'bi-wallet2', orden = 1
WHERE route_name = 'finanzas.index' AND name <> 'Patrimonio';

INSERT INTO type_permissions (category_type_permissions_id, name, route_name, description, target, orden, color, icon)
SELECT ca.id, p.Nombre, p.Ruta, p.Descripcion, '_self', p.Orden, 'indigo', p.Icono
FROM (
              SELECT 'finanzas.cuentas' AS Ruta, 'Cuentas' AS Nombre, 'Tus cuentas, tarjetas y créditos con su saldo exacto.' AS Descripcion, 'bi-bank' AS Icono, 2 AS Orden
    UNION ALL SELECT 'finanzas.movimientos', 'Movimientos', 'Gastos, ingresos y transferencias del mes, por categoría.', 'bi-arrow-left-right', 3
) p
JOIN category_type_permissions ca ON ca.route_name = 'finanzas.categoria'
WHERE NOT EXISTS (SELECT 1 FROM type_permissions WHERE route_name = p.Ruta);

INSERT INTO permissions (type_permissions_id, name, guard_name, route_name, orden, created_at, updated_at)
SELECT tp.id, p.Ruta, 'web', CONCAT('Ver ', p.Nombre), p.Orden, NOW(3), NOW(3)
FROM (
              SELECT 'finanzas.cuentas' AS Ruta, 'Cuentas' AS Nombre, 2 AS Orden
    UNION ALL SELECT 'finanzas.movimientos', 'Movimientos', 3
) p
JOIN type_permissions tp ON tp.route_name = p.Ruta
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE name = p.Ruta AND guard_name = 'web');

INSERT INTO role_has_permissions (permission_id, role_id)
SELECT pe.id, r.id
FROM (
              SELECT 'finanzas.cuentas' AS Ruta
    UNION ALL SELECT 'finanzas.movimientos'
) p
JOIN permissions pe ON pe.name = p.Ruta AND pe.guard_name = 'web'
JOIN roles r ON r.name IN ('Administrador', 'Personal') AND r.guard_name = 'web'
WHERE NOT EXISTS (SELECT 1 FROM role_has_permissions x WHERE x.permission_id = pe.id AND x.role_id = r.id);

COMMIT;
