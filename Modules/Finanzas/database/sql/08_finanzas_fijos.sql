/*
    Vitae · Finanzas · Gastos fijos (Rediseño móvil, fase R4)
      fixed_expenses          Lo que pagas cada mes (renta, internet, gimnasio): cuánto, qué día (si el mes es más
                              corto, el último), de qué cuenta sale y con qué categoría de gasto.
      fixed_expense_payments  El pago de un mes (month = día 1 de ese mes). Con transaction_id, el gasto que se anotó
                              al confirmarlo; sin él, se marcó como pagado sin anotar nada (p. ej. el mes en que lo
                              agregaste y ya lo habías pagado). Si el gasto se borra, ese mes vuelve a estar pendiente.
    Pantalla "Gastos fijos" (finanzas.fijos) en el menú, con su permiso.
    Un solo camino en cascada a cada tabla (users → fixed_expenses → fixed_expense_payments); las demás llaves sin cascada.
    Repetible: solo crea lo que falte. Todo o nada.
*/
:setvar BD VITAE
USE [$(BD)];
SET NOCOUNT ON;
SET XACT_ABORT ON;

BEGIN TRAN;

IF OBJECT_ID(N'dbo.fixed_expenses', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.fixed_expenses (
        id            BIGINT IDENTITY(1,1) NOT NULL CONSTRAINT PK_fixed_expenses PRIMARY KEY,
        user_id       BIGINT         NOT NULL CONSTRAINT FK_fixed_expenses_users REFERENCES dbo.users (id) ON DELETE CASCADE,
        name          NVARCHAR(60)   NOT NULL,
        amount_cents  BIGINT         NOT NULL CONSTRAINT CK_fixed_expenses_amount CHECK (amount_cents > 0),
        day_of_month  TINYINT        NOT NULL CONSTRAINT CK_fixed_expenses_day CHECK (day_of_month BETWEEN 1 AND 31),
        account_id    BIGINT         NOT NULL CONSTRAINT FK_fixed_expenses_accounts REFERENCES dbo.accounts (id),
        category_id   BIGINT         NOT NULL CONSTRAINT FK_fixed_expenses_categories REFERENCES dbo.categories (id),
        created_at    DATETIME2(3)   NULL,
        updated_at    DATETIME2(3)   NULL
    );
    CREATE INDEX IX_fixed_expenses_user ON dbo.fixed_expenses (user_id, day_of_month);
END

IF OBJECT_ID(N'dbo.fixed_expense_payments', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.fixed_expense_payments (
        id                BIGINT IDENTITY(1,1) NOT NULL CONSTRAINT PK_fixed_expense_payments PRIMARY KEY,
        fixed_expense_id  BIGINT         NOT NULL CONSTRAINT FK_fixed_expense_payments_fixed REFERENCES dbo.fixed_expenses (id) ON DELETE CASCADE,
        month             DATE           NOT NULL,
        transaction_id    BIGINT         NULL CONSTRAINT FK_fixed_expense_payments_transactions REFERENCES dbo.transactions (id),
        created_at        DATETIME2(3)   NULL,
        updated_at        DATETIME2(3)   NULL,
        CONSTRAINT UQ_fixed_expense_payments_month UNIQUE (fixed_expense_id, month)
    );
END

DECLARE @Pantallas TABLE (Ruta NVARCHAR(100), Nombre NVARCHAR(100), Descripcion NVARCHAR(255), Icono NVARCHAR(50), Orden INT);
INSERT INTO @Pantallas VALUES
    (N'finanzas.fijos', N'Gastos fijos', N'Lo que pagas cada mes: qué día toca, qué falta y confirmar cada pago.', N'bi-arrow-repeat', 8);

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
PRINT 'Finanzas · gastos fijos listo';
