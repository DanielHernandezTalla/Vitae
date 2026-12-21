/*
    Vitae · Finanzas · Ingresos con su reparto (Rediseño móvil, fase R4)
      income_sources  De dónde te llega dinero (Nómina, Comisiones): a qué cuenta entra, con qué categoría de ingreso,
                      cada cuándo (semana, quincena, mes o variable) y cuánto llega normalmente.
      income_rules    El reparto de cada ingreso: un porcentaje de lo que entra o una cantidad fija, hacia otra cuenta
                      (transferencia o abono a una deuda) o hacia un apartado (to_pocket_id, dentro de to_account_id).
      income_splits   Cada ingreso de una fuente con reparto: pending (por repartir) hasta que se aprueba (done, con
                      cuántos movimientos hizo) o se repartió sin mover nada. Nada se mueve sin aprobarlo.
    Pantalla "Ingresos" (finanzas.ingresos) en el menú, con su permiso.
    Un solo camino en cascada a cada tabla (users → income_sources → income_rules / income_splits); las demás llaves sin
    cascada: borrar un apartado quita sus reglas en AccountPocket::deleting.
    Repetible: solo crea lo que falte. Todo o nada.
*/
:setvar BD VITAE
USE [$(BD)];
SET NOCOUNT ON;
SET XACT_ABORT ON;

BEGIN TRAN;

IF OBJECT_ID(N'dbo.income_sources', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.income_sources (
        id            BIGINT IDENTITY(1,1) NOT NULL CONSTRAINT PK_income_sources PRIMARY KEY,
        user_id       BIGINT         NOT NULL CONSTRAINT FK_income_sources_users REFERENCES dbo.users (id) ON DELETE CASCADE,
        name          NVARCHAR(60)   NOT NULL,
        account_id    BIGINT         NOT NULL CONSTRAINT FK_income_sources_accounts REFERENCES dbo.accounts (id),
        category_id   BIGINT         NOT NULL CONSTRAINT FK_income_sources_categories REFERENCES dbo.categories (id),
        frequency     NVARCHAR(10)   NOT NULL CONSTRAINT CK_income_sources_frequency CHECK (frequency IN (N'week', N'fortnight', N'month', N'other')),
        amount_cents  BIGINT         NULL CONSTRAINT CK_income_sources_amount CHECK (amount_cents >= 0),
        position      INT            NOT NULL CONSTRAINT DF_income_sources_position DEFAULT 0,
        created_at    DATETIME2(3)   NULL,
        updated_at    DATETIME2(3)   NULL
    );
    CREATE INDEX IX_income_sources_user ON dbo.income_sources (user_id, position);
END

IF OBJECT_ID(N'dbo.income_rules', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.income_rules (
        id                BIGINT IDENTITY(1,1) NOT NULL CONSTRAINT PK_income_rules PRIMARY KEY,
        income_source_id  BIGINT         NOT NULL CONSTRAINT FK_income_rules_sources REFERENCES dbo.income_sources (id) ON DELETE CASCADE,
        kind              NVARCHAR(10)   NOT NULL CONSTRAINT CK_income_rules_kind CHECK (kind IN (N'percent', N'fixed')),
        [percent]         DECIMAL(7,4)   NULL,
        amount_cents      BIGINT         NULL,
        to_account_id     BIGINT         NOT NULL CONSTRAINT FK_income_rules_accounts REFERENCES dbo.accounts (id),
        to_pocket_id      BIGINT         NULL CONSTRAINT FK_income_rules_pockets REFERENCES dbo.account_pockets (id),
        position          INT            NOT NULL CONSTRAINT DF_income_rules_position DEFAULT 0,
        created_at        DATETIME2(3)   NULL,
        updated_at        DATETIME2(3)   NULL,
        CONSTRAINT CK_income_rules_value CHECK (
            (kind = N'percent' AND [percent] > 0 AND [percent] <= 100 AND amount_cents IS NULL)
            OR (kind = N'fixed' AND amount_cents > 0 AND [percent] IS NULL))
    );
    CREATE INDEX IX_income_rules_source ON dbo.income_rules (income_source_id, position);
END

IF OBJECT_ID(N'dbo.income_splits', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.income_splits (
        id                BIGINT IDENTITY(1,1) NOT NULL CONSTRAINT PK_income_splits PRIMARY KEY,
        income_source_id  BIGINT         NOT NULL CONSTRAINT FK_income_splits_sources REFERENCES dbo.income_sources (id) ON DELETE CASCADE,
        transaction_id    BIGINT         NOT NULL CONSTRAINT FK_income_splits_transactions REFERENCES dbo.transactions (id),
        status            NVARCHAR(10)   NOT NULL CONSTRAINT CK_income_splits_status CHECK (status IN (N'pending', N'done')),
        moves             INT            NOT NULL CONSTRAINT DF_income_splits_moves DEFAULT 0,
        decided_at        DATETIME2(3)   NULL,
        created_at        DATETIME2(3)   NULL,
        updated_at        DATETIME2(3)   NULL,
        CONSTRAINT UQ_income_splits_transaction UNIQUE (transaction_id)
    );
    CREATE INDEX IX_income_splits_source ON dbo.income_splits (income_source_id, status);
END

DECLARE @Pantallas TABLE (Ruta NVARCHAR(100), Nombre NVARCHAR(100), Descripcion NVARCHAR(255), Icono NVARCHAR(50), Orden INT);
INSERT INTO @Pantallas VALUES
    (N'finanzas.ingresos', N'Ingresos', N'De dónde te llega dinero y a dónde va cada parte; nada se mueve hasta que lo apruebas.', N'bi-cash-stack', 7);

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
PRINT 'Finanzas · ingresos listo';
