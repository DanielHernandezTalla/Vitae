/*
    Vitae · Finanzas
    Tablas categories, accounts, account_rates, term_deposits, securities, security_prices, stock_trades,
    transactions y net_worth_snapshots + registro del módulo (permiso "finanzas").
    Repetible: solo crea lo que falte. Todo o nada.

    Dinero en centavos enteros con signo (BIGINT): entra +, sale −. Deudas en negativo.
    Precios y cantidades de acciones en DECIMAL (en PHP con brick/math, nunca float).
    Solo las tablas de primer nivel bajan en cascada desde users; las demás llaves no hacen nada al borrar
    (SQL Server no admite dos caminos de cascada hacia la misma tabla).
*/
:setvar BD VITAE
USE [$(BD)];
SET NOCOUNT ON;
SET XACT_ABORT ON;

BEGIN TRAN;

IF OBJECT_ID(N'dbo.categories', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.categories (
        id            BIGINT IDENTITY(1,1) NOT NULL CONSTRAINT PK_categories PRIMARY KEY,
        user_id       BIGINT         NOT NULL CONSTRAINT FK_categories_users REFERENCES dbo.users (id) ON DELETE CASCADE,
        type          NVARCHAR(10)   NOT NULL CONSTRAINT CK_categories_type CHECK (type IN (N'expense', N'income')),
        name          NVARCHAR(50)   NOT NULL,
        icon          NVARCHAR(16)   NULL,
        color         CHAR(7)        NULL,
        position      INT            NOT NULL CONSTRAINT DF_categories_position DEFAULT 0,
        archived_at   DATETIME2(3)   NULL,
        created_at    DATETIME2(3)   NULL,
        updated_at    DATETIME2(3)   NULL,
        CONSTRAINT UQ_categories_user_type_name UNIQUE (user_id, type, name)
    );
END

IF OBJECT_ID(N'dbo.accounts', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.accounts (
        id                           BIGINT IDENTITY(1,1) NOT NULL CONSTRAINT PK_accounts PRIMARY KEY,
        user_id                      BIGINT         NOT NULL CONSTRAINT FK_accounts_users REFERENCES dbo.users (id) ON DELETE CASCADE,
        name                         NVARCHAR(60)   NOT NULL,
        institution                  NVARCHAR(60)   NULL,
        kind                         NVARCHAR(15)   NOT NULL CONSTRAINT CK_accounts_kind
                                     CHECK (kind IN (N'cash', N'bank', N'fixed_term', N'demand_yield', N'brokerage', N'credit_card', N'loan')),
        opening_balance_cents        BIGINT         NOT NULL CONSTRAINT DF_accounts_opening DEFAULT 0,
        opened_on                    DATE           NOT NULL,
        balance_cents                BIGINT         NOT NULL CONSTRAINT DF_accounts_balance DEFAULT 0,
        credit_limit_cents           BIGINT         NULL CONSTRAINT CK_accounts_limit CHECK (credit_limit_cents >= 0),
        statement_day                TINYINT        NULL CONSTRAINT CK_accounts_statement CHECK (statement_day BETWEEN 1 AND 31),
        due_day                      TINYINT        NULL CONSTRAINT CK_accounts_due CHECK (due_day BETWEEN 1 AND 31),
        loan_original_cents          BIGINT         NULL CONSTRAINT CK_accounts_loan_original CHECK (loan_original_cents >= 0),
        loan_monthly_payment_cents   BIGINT         NULL CONSTRAINT CK_accounts_loan_payment CHECK (loan_monthly_payment_cents >= 0),
        loan_ends_on                 DATE           NULL,
        color                        CHAR(7)        NULL,
        position                     INT            NOT NULL CONSTRAINT DF_accounts_position DEFAULT 0,
        archived_at                  DATETIME2(3)   NULL,
        created_at                   DATETIME2(3)   NULL,
        updated_at                   DATETIME2(3)   NULL
    );
    CREATE INDEX IX_accounts_user ON dbo.accounts (user_id, archived_at);
END

-- Tasas de las cuentas a la vista: la vigente es la última con effective_from <= hoy
IF OBJECT_ID(N'dbo.account_rates', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.account_rates (
        id              BIGINT IDENTITY(1,1) NOT NULL CONSTRAINT PK_account_rates PRIMARY KEY,
        account_id      BIGINT         NOT NULL CONSTRAINT FK_account_rates_accounts REFERENCES dbo.accounts (id) ON DELETE CASCADE,
        annual_rate     DECIMAL(6,4)   NOT NULL,
        effective_from  DATE           NOT NULL,
        created_at      DATETIME2(3)   NULL,
        updated_at      DATETIME2(3)   NULL
    );
    CREATE INDEX IX_account_rates_account ON dbo.account_rates (account_id, effective_from);
END

-- Inversiones a plazo (CETES, pagarés). Crear una registra un deposit_lock; liquidarla, deposit_release + interest.
IF OBJECT_ID(N'dbo.term_deposits', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.term_deposits (
        id                        BIGINT IDENTITY(1,1) NOT NULL CONSTRAINT PK_term_deposits PRIMARY KEY,
        user_id                   BIGINT         NOT NULL CONSTRAINT FK_term_deposits_users REFERENCES dbo.users (id) ON DELETE CASCADE,
        account_id                BIGINT         NOT NULL CONSTRAINT FK_term_deposits_accounts REFERENCES dbo.accounts (id),
        name                      NVARCHAR(60)   NULL,
        principal_cents           BIGINT         NOT NULL CONSTRAINT CK_term_deposits_principal CHECK (principal_cents >= 0),
        annual_rate               DECIMAL(6,4)   NOT NULL,
        started_on                DATE           NOT NULL,
        term_days                 SMALLINT       NOT NULL CONSTRAINT CK_term_deposits_days CHECK (term_days > 0),
        matures_on                DATE           NOT NULL,
        estimated_interest_cents  BIGINT         NOT NULL CONSTRAINT DF_term_deposits_estimated DEFAULT 0,
        payout                    NVARCHAR(12)   NOT NULL CONSTRAINT DF_term_deposits_payout DEFAULT N'at_maturity'
                                  CONSTRAINT CK_term_deposits_payout CHECK (payout IN (N'at_maturity', N'monthly')),
        actual_interest_cents     BIGINT         NULL,
        status                    NVARCHAR(10)   NOT NULL CONSTRAINT DF_term_deposits_status DEFAULT N'active'
                                  CONSTRAINT CK_term_deposits_status CHECK (status IN (N'active', N'matured', N'settled')),
        settled_on                DATE           NULL,
        renewed_from_id           BIGINT         NULL CONSTRAINT FK_term_deposits_renewed REFERENCES dbo.term_deposits (id),
        created_at                DATETIME2(3)   NULL,
        updated_at                DATETIME2(3)   NULL
    );
    CREATE INDEX IX_term_deposits_user_status ON dbo.term_deposits (user_id, status, matures_on);
END

IF OBJECT_ID(N'dbo.securities', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.securities (
        id            BIGINT IDENTITY(1,1) NOT NULL CONSTRAINT PK_securities PRIMARY KEY,
        user_id       BIGINT         NOT NULL CONSTRAINT FK_securities_users REFERENCES dbo.users (id) ON DELETE CASCADE,
        ticker        NVARCHAR(20)   NOT NULL,
        name          NVARCHAR(100)  NOT NULL,
        kind          NVARCHAR(5)    NOT NULL CONSTRAINT CK_securities_kind CHECK (kind IN (N'etf', N'stock')),
        created_at    DATETIME2(3)   NULL,
        updated_at    DATETIME2(3)   NULL,
        CONSTRAINT UQ_securities_user_ticker UNIQUE (user_id, ticker)
    );
END

-- Capturar dos veces el mismo día reemplaza el precio
IF OBJECT_ID(N'dbo.security_prices', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.security_prices (
        id            BIGINT IDENTITY(1,1) NOT NULL CONSTRAINT PK_security_prices PRIMARY KEY,
        security_id   BIGINT         NOT NULL CONSTRAINT FK_security_prices_securities REFERENCES dbo.securities (id) ON DELETE CASCADE,
        price         DECIMAL(18,4)  NOT NULL,
        priced_on     DATE           NOT NULL,
        created_at    DATETIME2(3)   NULL,
        updated_at    DATETIME2(3)   NULL,
        CONSTRAINT UQ_security_prices_security_date UNIQUE (security_id, priced_on)
    );
END

IF OBJECT_ID(N'dbo.stock_trades', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.stock_trades (
        id                   BIGINT IDENTITY(1,1) NOT NULL CONSTRAINT PK_stock_trades PRIMARY KEY,
        user_id              BIGINT         NOT NULL CONSTRAINT FK_stock_trades_users REFERENCES dbo.users (id) ON DELETE CASCADE,
        account_id           BIGINT         NOT NULL CONSTRAINT FK_stock_trades_accounts REFERENCES dbo.accounts (id),
        security_id          BIGINT         NOT NULL CONSTRAINT FK_stock_trades_securities REFERENCES dbo.securities (id),
        side                 NVARCHAR(4)    NOT NULL CONSTRAINT CK_stock_trades_side CHECK (side IN (N'buy', N'sell')),
        quantity             DECIMAL(18,6)  NOT NULL CONSTRAINT CK_stock_trades_quantity CHECK (quantity > 0),
        price                DECIMAL(18,4)  NOT NULL CONSTRAINT CK_stock_trades_price CHECK (price >= 0),
        commission_cents     BIGINT         NOT NULL CONSTRAINT DF_stock_trades_commission DEFAULT 0,
        traded_on            DATE           NOT NULL,
        realized_gain_cents  BIGINT         NULL,
        created_at           DATETIME2(3)   NULL,
        updated_at           DATETIME2(3)   NULL
    );
    CREATE INDEX IX_stock_trades_user_security ON dbo.stock_trades (user_id, security_id, traded_on);
END

-- El libro de movimientos. amount_cents con signo. Una transferencia son 2 filas con el mismo transfer_group.
IF OBJECT_ID(N'dbo.transactions', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.transactions (
        id               BIGINT IDENTITY(1,1) NOT NULL CONSTRAINT PK_transactions PRIMARY KEY,
        user_id          BIGINT            NOT NULL CONSTRAINT FK_transactions_users REFERENCES dbo.users (id) ON DELETE CASCADE,
        account_id       BIGINT            NOT NULL CONSTRAINT FK_transactions_accounts REFERENCES dbo.accounts (id),
        type             NVARCHAR(16)      NOT NULL CONSTRAINT CK_transactions_type CHECK (type IN (
                             N'expense', N'income', N'transfer', N'interest', N'dividend', N'adjustment',
                             N'deposit_lock', N'deposit_release', N'trade')),
        amount_cents     BIGINT            NOT NULL,
        category_id      BIGINT            NULL CONSTRAINT FK_transactions_categories REFERENCES dbo.categories (id),
        transfer_group   UNIQUEIDENTIFIER  NULL,
        term_deposit_id  BIGINT            NULL CONSTRAINT FK_transactions_term_deposits REFERENCES dbo.term_deposits (id),
        stock_trade_id   BIGINT            NULL CONSTRAINT FK_transactions_stock_trades REFERENCES dbo.stock_trades (id),
        security_id      BIGINT            NULL CONSTRAINT FK_transactions_securities REFERENCES dbo.securities (id),
        occurred_on      DATE              NOT NULL,
        note             NVARCHAR(255)     NULL,
        deleted_at       DATETIME2(3)      NULL,
        created_at       DATETIME2(3)      NULL,
        updated_at       DATETIME2(3)      NULL
    );
    CREATE INDEX IX_transactions_user_date ON dbo.transactions (user_id, occurred_on);
    CREATE INDEX IX_transactions_account_date ON dbo.transactions (account_id, occurred_on);
    CREATE INDEX IX_transactions_transfer ON dbo.transactions (transfer_group) WHERE transfer_group IS NOT NULL;
END

-- Foto diaria del patrimonio (23:59)
IF OBJECT_ID(N'dbo.net_worth_snapshots', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.net_worth_snapshots (
        id                BIGINT IDENTITY(1,1) NOT NULL CONSTRAINT PK_net_worth_snapshots PRIMARY KEY,
        user_id           BIGINT         NOT NULL CONSTRAINT FK_net_worth_snapshots_users REFERENCES dbo.users (id) ON DELETE CASCADE,
        taken_on          DATE           NOT NULL,
        available_cents   BIGINT         NOT NULL,
        passive_cents     BIGINT         NOT NULL,
        stocks_cents      BIGINT         NOT NULL,
        debts_cents       BIGINT         NOT NULL,
        net_worth_cents   BIGINT         NOT NULL,
        created_at        DATETIME2(3)   NULL,
        updated_at        DATETIME2(3)   NULL,
        CONSTRAINT UQ_net_worth_snapshots_user_date UNIQUE (user_id, taken_on)
    );
END

-- ===================== Registro del módulo =====================
-- Módulo > categoría > pantalla > permiso, para que el Core (Roles y permisos) lo pueda asignar.
-- Roles: Administrador (lo usa él mismo) y Personal (todos los módulos de Vitae).
DECLARE @Modulo NVARCHAR(50) = N'Finanzas', @Codigo NVARCHAR(5) = N'FI', @Orden INT = 50,
        @Icono NVARCHAR(50) = N'bi bi-wallet2', @Ruta NVARCHAR(100) = N'finanzas.index', @Permiso NVARCHAR(100) = N'finanzas',
        @Descripcion NVARCHAR(255) = N'Cuentas, deudas, inversiones, acciones y patrimonio neto.', @Color NVARCHAR(20) = N'#E5A93B';

INSERT INTO dbo.modulos (name, icono, color, route_name, orden, activo, codigo, created_at, updated_at)
SELECT @Modulo, @Icono, @Color, @Ruta, @Orden, 1, @Codigo, SYSDATETIME(), SYSDATETIME()
WHERE NOT EXISTS (SELECT 1 FROM dbo.modulos WHERE LOWER(name) = LOWER(@Modulo));

INSERT INTO dbo.category_type_permissions (name, route_name, orden, modulo_id, icono, color)
SELECT @Modulo, @Permiso + '.categoria', 1, mo.id, @Icono, @Color
FROM dbo.modulos mo
WHERE mo.name = @Modulo
  AND NOT EXISTS (SELECT 1 FROM dbo.category_type_permissions WHERE route_name = @Permiso + '.categoria');

INSERT INTO dbo.type_permissions (category_type_permissions_id, name, route_name, description, target, orden, color, icon)
SELECT ca.id, @Modulo, @Ruta, @Descripcion, '_self', 1, N'indigo', REPLACE(@Icono, N'bi ', N'')
FROM dbo.category_type_permissions ca
WHERE ca.route_name = @Permiso + '.categoria'
  AND NOT EXISTS (SELECT 1 FROM dbo.type_permissions WHERE route_name = @Ruta);

INSERT INTO dbo.permissions (type_permissions_id, name, guard_name, route_name, orden, created_at, updated_at)
SELECT tp.id, @Permiso, 'web', N'Usar ' + @Modulo, 1, SYSDATETIME(), SYSDATETIME()
FROM dbo.type_permissions tp
WHERE tp.route_name = @Ruta
  AND NOT EXISTS (SELECT 1 FROM dbo.permissions WHERE name = @Permiso AND guard_name = 'web');

INSERT INTO dbo.roles (name, guard_name, modulo_id, created_at, updated_at)
SELECT N'Personal', 'web', NULL, SYSDATETIME(), SYSDATETIME()
WHERE NOT EXISTS (SELECT 1 FROM dbo.roles WHERE name = N'Personal' AND guard_name = 'web');

INSERT INTO dbo.role_has_permissions (permission_id, role_id)
SELECT p.id, r.id
FROM dbo.permissions p
JOIN dbo.roles r ON r.name IN (N'Administrador', N'Personal') AND r.guard_name = 'web'
WHERE p.name = @Permiso AND p.guard_name = 'web'
  AND NOT EXISTS (SELECT 1 FROM dbo.role_has_permissions x WHERE x.permission_id = p.id AND x.role_id = r.id);

COMMIT;
