/*
    Vitae · Finanzas · Presupuesto por categoría (Rediseño móvil, fase R4)
      category_budgets  Cuánto se le da a una categoría de gasto y cada cuándo: por semana (de lunes a domingo), por
                        quincena (1 al 15 y 16 a fin de mes) o al mes. Cada cambio es una fila nueva que vale desde el
                        inicio de su periodo (starts_on), así el historial compara cada periodo con el presupuesto que
                        tenía entonces. amount_cents = 0 quita el presupuesto desde esa fecha.
    Pantalla "Presupuesto" (finanzas.presupuesto) en el menú, con su permiso.
    Repetible: solo crea lo que falte. Todo o nada.
*/
:setvar BD VITAE
USE [$(BD)];
SET NOCOUNT ON;
SET XACT_ABORT ON;

BEGIN TRAN;

IF OBJECT_ID(N'dbo.category_budgets', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.category_budgets (
        id            BIGINT IDENTITY(1,1) NOT NULL CONSTRAINT PK_category_budgets PRIMARY KEY,
        category_id   BIGINT         NOT NULL CONSTRAINT FK_category_budgets_categories REFERENCES dbo.categories (id) ON DELETE CASCADE,
        period        NVARCHAR(10)   NOT NULL CONSTRAINT CK_category_budgets_period CHECK (period IN (N'week', N'fortnight', N'month')),
        amount_cents  BIGINT         NOT NULL CONSTRAINT CK_category_budgets_amount CHECK (amount_cents >= 0),
        starts_on     DATE           NOT NULL,
        created_at    DATETIME2(3)   NULL,
        updated_at    DATETIME2(3)   NULL,
        CONSTRAINT UQ_category_budgets_category_start UNIQUE (category_id, starts_on)
    );
END

DECLARE @Pantallas TABLE (Ruta NVARCHAR(100), Nombre NVARCHAR(100), Descripcion NVARCHAR(255), Icono NVARCHAR(50), Orden INT);
INSERT INTO @Pantallas VALUES
    (N'finanzas.presupuesto', N'Presupuesto', N'Cuánto le das a cada categoría por semana, quincena o mes, y si lo has cumplido.', N'bi-pie-chart', 6);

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
PRINT 'Finanzas · presupuesto listo';
