/*
    Vitae · Finanzas · Fase 4a
    Pantallas del módulo en el menú: "Patrimonio" (finanzas.index), "Cuentas" (finanzas.cuentas) y "Movimientos"
    (finanzas.movimientos), con su permiso de menú (el acceso lo da el permiso "finanzas" en las rutas).
    Repetible: solo agrega lo que falte. Todo o nada.
*/
:setvar BD VITAE
USE [$(BD)];
SET NOCOUNT ON;
SET XACT_ABORT ON;

BEGIN TRAN;

UPDATE dbo.type_permissions
SET name = N'Patrimonio', description = N'Cuánto vale todo lo que tienes, por grupo, y los pagos que vienen.', icon = N'bi-wallet2', orden = 1
WHERE route_name = N'finanzas.index' AND name <> N'Patrimonio';

DECLARE @Pantallas TABLE (Ruta NVARCHAR(100), Nombre NVARCHAR(100), Descripcion NVARCHAR(255), Icono NVARCHAR(50), Orden INT);
INSERT INTO @Pantallas VALUES
    (N'finanzas.cuentas', N'Cuentas', N'Tus cuentas, tarjetas y créditos con su saldo exacto.', N'bi-bank', 2),
    (N'finanzas.movimientos', N'Movimientos', N'Gastos, ingresos y transferencias del mes, por categoría.', N'bi-arrow-left-right', 3);

INSERT INTO dbo.type_permissions (category_type_permissions_id, name, route_name, description, target, orden, color, icon)
SELECT ca.id, p.Nombre, p.Ruta, p.Descripcion, '_self', p.Orden, N'indigo', p.Icono
FROM @Pantallas p
JOIN dbo.category_type_permissions ca ON ca.route_name = N'finanzas.categoria'
WHERE NOT EXISTS (SELECT 1 FROM dbo.type_permissions WHERE route_name = p.Ruta);

INSERT INTO dbo.permissions (type_permissions_id, name, guard_name, route_name, orden, created_at, updated_at)
SELECT tp.id, p.Ruta, 'web', N'Ver ' + p.Nombre, p.Orden, SYSDATETIME(), SYSDATETIME()
FROM @Pantallas p
JOIN dbo.type_permissions tp ON tp.route_name = p.Ruta
WHERE NOT EXISTS (SELECT 1 FROM dbo.permissions WHERE name = p.Ruta AND guard_name = 'web');

INSERT INTO dbo.role_has_permissions (permission_id, role_id)
SELECT pe.id, r.id
FROM @Pantallas p
JOIN dbo.permissions pe ON pe.name = p.Ruta AND pe.guard_name = 'web'
JOIN dbo.roles r ON r.name IN (N'Administrador', N'Personal') AND r.guard_name = 'web'
WHERE NOT EXISTS (SELECT 1 FROM dbo.role_has_permissions x WHERE x.permission_id = pe.id AND x.role_id = r.id);

COMMIT;
