-- Nombre de la base: cámbialo solo aquí (USE). instalar-mysql.ps1 lo reescribe.
USE VITAE;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
/*
    Vitae · Finanzas · MySQL 8 / MariaDB
    Tablas categories, accounts, account_rates, term_deposits, securities, security_prices, stock_trades,
    transactions y net_worth_snapshots + registro del módulo (permiso "finanzas").
    Repetible: solo crea lo que falte. Las tablas se crean fuera de la transacción (en MySQL, CREATE TABLE confirma
    solo); el registro del módulo es todo o nada.

    Dinero en centavos enteros con signo (BIGINT): entra +, sale −. Deudas en negativo.
    Precios y cantidades de acciones en DECIMAL (en PHP con brick/math, nunca float).
    Solo las tablas de primer nivel bajan en cascada desde users; las demás llaves no hacen nada al borrar
    (igual que en SQL Server, que no admite dos caminos de cascada hacia la misma tabla).
*/

CREATE TABLE IF NOT EXISTS categories (
    id            BIGINT       NOT NULL AUTO_INCREMENT,
    user_id       BIGINT       NOT NULL,
    type          VARCHAR(10)  NOT NULL,
    name          VARCHAR(50)  NOT NULL,
    icon          VARCHAR(16)  NULL,
    color         CHAR(7)      NULL,
    position      INT          NOT NULL DEFAULT 0,
    archived_at   DATETIME(3)  NULL,
    created_at    DATETIME(3)  NULL,
    updated_at    DATETIME(3)  NULL,
    CONSTRAINT PK_categories PRIMARY KEY (id),
    CONSTRAINT UQ_categories_user_type_name UNIQUE (user_id, type, name),
    CONSTRAINT CK_categories_type CHECK (type IN ('expense', 'income')),
    CONSTRAINT FK_categories_users FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS accounts (
    id                           BIGINT            NOT NULL AUTO_INCREMENT,
    user_id                      BIGINT            NOT NULL,
    name                         VARCHAR(60)       NOT NULL,
    institution                  VARCHAR(60)       NULL,
    kind                         VARCHAR(15)       NOT NULL,
    opening_balance_cents        BIGINT            NOT NULL DEFAULT 0,
    opened_on                    DATE              NOT NULL,
    balance_cents                BIGINT            NOT NULL DEFAULT 0,
    credit_limit_cents           BIGINT            NULL,
    statement_day                TINYINT UNSIGNED  NULL,
    due_day                      TINYINT UNSIGNED  NULL,
    loan_original_cents          BIGINT            NULL,
    loan_monthly_payment_cents   BIGINT            NULL,
    loan_ends_on                 DATE              NULL,
    color                        CHAR(7)           NULL,
    position                     INT               NOT NULL DEFAULT 0,
    archived_at                  DATETIME(3)       NULL,
    created_at                   DATETIME(3)       NULL,
    updated_at                   DATETIME(3)       NULL,
    CONSTRAINT PK_accounts PRIMARY KEY (id),
    INDEX IX_accounts_user (user_id, archived_at),
    CONSTRAINT CK_accounts_kind
        CHECK (kind IN ('cash', 'bank', 'fixed_term', 'demand_yield', 'brokerage', 'credit_card', 'loan')),
    CONSTRAINT CK_accounts_limit CHECK (credit_limit_cents >= 0),
    CONSTRAINT CK_accounts_statement CHECK (statement_day BETWEEN 1 AND 31),
    CONSTRAINT CK_accounts_due CHECK (due_day BETWEEN 1 AND 31),
    CONSTRAINT CK_accounts_loan_original CHECK (loan_original_cents >= 0),
    CONSTRAINT CK_accounts_loan_payment CHECK (loan_monthly_payment_cents >= 0),
    CONSTRAINT FK_accounts_users FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tasas de las cuentas a la vista: la vigente es la última con effective_from <= hoy
CREATE TABLE IF NOT EXISTS account_rates (
    id              BIGINT        NOT NULL AUTO_INCREMENT,
    account_id      BIGINT        NOT NULL,
    annual_rate     DECIMAL(6,4)  NOT NULL,
    effective_from  DATE          NOT NULL,
    created_at      DATETIME(3)   NULL,
    updated_at      DATETIME(3)   NULL,
    CONSTRAINT PK_account_rates PRIMARY KEY (id),
    INDEX IX_account_rates_account (account_id, effective_from),
    CONSTRAINT FK_account_rates_accounts FOREIGN KEY (account_id) REFERENCES accounts (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Inversiones a plazo (CETES, pagarés). Crear una registra un deposit_lock; liquidarla, deposit_release + interest.
CREATE TABLE IF NOT EXISTS term_deposits (
    id                        BIGINT        NOT NULL AUTO_INCREMENT,
    user_id                   BIGINT        NOT NULL,
    account_id                BIGINT        NOT NULL,
    name                      VARCHAR(60)   NULL,
    principal_cents           BIGINT        NOT NULL,
    annual_rate               DECIMAL(6,4)  NOT NULL,
    started_on                DATE          NOT NULL,
    term_days                 SMALLINT      NOT NULL,
    matures_on                DATE          NOT NULL,
    estimated_interest_cents  BIGINT        NOT NULL DEFAULT 0,
    payout                    VARCHAR(12)   NOT NULL DEFAULT 'at_maturity',
    actual_interest_cents     BIGINT        NULL,
    status                    VARCHAR(10)   NOT NULL DEFAULT 'active',
    settled_on                DATE          NULL,
    renewed_from_id           BIGINT        NULL,
    created_at                DATETIME(3)   NULL,
    updated_at                DATETIME(3)   NULL,
    CONSTRAINT PK_term_deposits PRIMARY KEY (id),
    INDEX IX_term_deposits_user_status (user_id, status, matures_on),
    CONSTRAINT CK_term_deposits_principal CHECK (principal_cents >= 0),
    CONSTRAINT CK_term_deposits_days CHECK (term_days > 0),
    CONSTRAINT CK_term_deposits_payout CHECK (payout IN ('at_maturity', 'monthly')),
    CONSTRAINT CK_term_deposits_status CHECK (status IN ('active', 'matured', 'settled')),
    CONSTRAINT FK_term_deposits_users FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT FK_term_deposits_accounts FOREIGN KEY (account_id) REFERENCES accounts (id),
    CONSTRAINT FK_term_deposits_renewed FOREIGN KEY (renewed_from_id) REFERENCES term_deposits (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS securities (
    id            BIGINT        NOT NULL AUTO_INCREMENT,
    user_id       BIGINT        NOT NULL,
    ticker        VARCHAR(20)   NOT NULL,
    name          VARCHAR(100)  NOT NULL,
    kind          VARCHAR(5)    NOT NULL,
    created_at    DATETIME(3)   NULL,
    updated_at    DATETIME(3)   NULL,
    CONSTRAINT PK_securities PRIMARY KEY (id),
    CONSTRAINT UQ_securities_user_ticker UNIQUE (user_id, ticker),
    CONSTRAINT CK_securities_kind CHECK (kind IN ('etf', 'stock')),
    CONSTRAINT FK_securities_users FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Capturar dos veces el mismo día reemplaza el precio
CREATE TABLE IF NOT EXISTS security_prices (
    id            BIGINT         NOT NULL AUTO_INCREMENT,
    security_id   BIGINT         NOT NULL,
    price         DECIMAL(18,4)  NOT NULL,
    priced_on     DATE           NOT NULL,
    created_at    DATETIME(3)    NULL,
    updated_at    DATETIME(3)    NULL,
    CONSTRAINT PK_security_prices PRIMARY KEY (id),
    CONSTRAINT UQ_security_prices_security_date UNIQUE (security_id, priced_on),
    CONSTRAINT FK_security_prices_securities FOREIGN KEY (security_id) REFERENCES securities (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stock_trades (
    id                   BIGINT         NOT NULL AUTO_INCREMENT,
    user_id              BIGINT         NOT NULL,
    account_id           BIGINT         NOT NULL,
    security_id          BIGINT         NOT NULL,
    side                 VARCHAR(4)     NOT NULL,
    quantity             DECIMAL(18,6)  NOT NULL,
    price                DECIMAL(18,4)  NOT NULL,
    commission_cents     BIGINT         NOT NULL DEFAULT 0,
    traded_on            DATE           NOT NULL,
    realized_gain_cents  BIGINT         NULL,
    created_at           DATETIME(3)    NULL,
    updated_at           DATETIME(3)    NULL,
    CONSTRAINT PK_stock_trades PRIMARY KEY (id),
    INDEX IX_stock_trades_user_security (user_id, security_id, traded_on),
    CONSTRAINT CK_stock_trades_side CHECK (side IN ('buy', 'sell')),
    CONSTRAINT CK_stock_trades_quantity CHECK (quantity > 0),
    CONSTRAINT CK_stock_trades_price CHECK (price >= 0),
    CONSTRAINT FK_stock_trades_users FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT FK_stock_trades_accounts FOREIGN KEY (account_id) REFERENCES accounts (id),
    CONSTRAINT FK_stock_trades_securities FOREIGN KEY (security_id) REFERENCES securities (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- El libro de movimientos. amount_cents con signo. Una transferencia son 2 filas con el mismo transfer_group.
-- transfer_group: UNIQUEIDENTIFIER en SQL Server → CHAR(36) (la app genera el UUID y lo compara en minúsculas).
-- IX_transactions_transfer era un índice filtrado (WHERE transfer_group IS NOT NULL): aquí es un índice normal.
CREATE TABLE IF NOT EXISTS transactions (
    id               BIGINT        NOT NULL AUTO_INCREMENT,
    user_id          BIGINT        NOT NULL,
    account_id       BIGINT        NOT NULL,
    type             VARCHAR(16)   NOT NULL,
    amount_cents     BIGINT        NOT NULL,
    category_id      BIGINT        NULL,
    transfer_group   CHAR(36)      NULL,
    term_deposit_id  BIGINT        NULL,
    stock_trade_id   BIGINT        NULL,
    security_id      BIGINT        NULL,
    occurred_on      DATE          NOT NULL,
    note             VARCHAR(255)  NULL,
    deleted_at       DATETIME(3)   NULL,
    created_at       DATETIME(3)   NULL,
    updated_at       DATETIME(3)   NULL,
    CONSTRAINT PK_transactions PRIMARY KEY (id),
    INDEX IX_transactions_user_date (user_id, occurred_on),
    INDEX IX_transactions_account_date (account_id, occurred_on),
    INDEX IX_transactions_transfer (transfer_group),
    CONSTRAINT CK_transactions_type CHECK (type IN (
        'expense', 'income', 'transfer', 'interest', 'dividend', 'adjustment',
        'deposit_lock', 'deposit_release', 'trade')),
    CONSTRAINT FK_transactions_users FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT FK_transactions_accounts FOREIGN KEY (account_id) REFERENCES accounts (id),
    CONSTRAINT FK_transactions_categories FOREIGN KEY (category_id) REFERENCES categories (id),
    CONSTRAINT FK_transactions_term_deposits FOREIGN KEY (term_deposit_id) REFERENCES term_deposits (id),
    CONSTRAINT FK_transactions_stock_trades FOREIGN KEY (stock_trade_id) REFERENCES stock_trades (id),
    CONSTRAINT FK_transactions_securities FOREIGN KEY (security_id) REFERENCES securities (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Foto diaria del patrimonio (23:59)
CREATE TABLE IF NOT EXISTS net_worth_snapshots (
    id                BIGINT       NOT NULL AUTO_INCREMENT,
    user_id           BIGINT       NOT NULL,
    taken_on          DATE         NOT NULL,
    available_cents   BIGINT       NOT NULL,
    passive_cents     BIGINT       NOT NULL,
    stocks_cents      BIGINT       NOT NULL,
    debts_cents       BIGINT       NOT NULL,
    net_worth_cents   BIGINT       NOT NULL,
    created_at        DATETIME(3)  NULL,
    updated_at        DATETIME(3)  NULL,
    CONSTRAINT PK_net_worth_snapshots PRIMARY KEY (id),
    CONSTRAINT UQ_net_worth_snapshots_user_date UNIQUE (user_id, taken_on),
    CONSTRAINT FK_net_worth_snapshots_users FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================== Registro del módulo =====================
-- Módulo > categoría > pantalla > permiso, para que el Core (Roles y permisos) lo pueda asignar.
-- Roles: Administrador (lo usa él mismo) y Personal (todos los módulos de Vitae).
SET @Modulo := 'Finanzas', @Codigo := 'FI', @Orden := 50,
    @Icono := 'bi bi-wallet2', @Ruta := 'finanzas.index', @Permiso := 'finanzas',
    @Descripcion := 'Cuentas, deudas, inversiones, acciones y patrimonio neto.', @Color := '#E5A93B';

START TRANSACTION;

INSERT INTO modulos (name, icono, color, route_name, orden, activo, codigo, created_at, updated_at)
SELECT @Modulo, @Icono, @Color, @Ruta, @Orden, 1, @Codigo, NOW(3), NOW(3)
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM modulos WHERE LOWER(name) = LOWER(@Modulo));

INSERT INTO category_type_permissions (name, route_name, orden, modulo_id, icono, color)
SELECT @Modulo, CONCAT(@Permiso, '.categoria'), 1, mo.id, @Icono, @Color
FROM modulos mo
WHERE mo.name = @Modulo
  AND NOT EXISTS (SELECT 1 FROM category_type_permissions WHERE route_name = CONCAT(@Permiso, '.categoria'));

INSERT INTO type_permissions (category_type_permissions_id, name, route_name, description, target, orden, color, icon)
SELECT ca.id, @Modulo, @Ruta, @Descripcion, '_self', 1, 'indigo', REPLACE(@Icono, 'bi ', '')
FROM category_type_permissions ca
WHERE ca.route_name = CONCAT(@Permiso, '.categoria')
  AND NOT EXISTS (SELECT 1 FROM type_permissions WHERE route_name = @Ruta);

INSERT INTO permissions (type_permissions_id, name, guard_name, route_name, orden, created_at, updated_at)
SELECT tp.id, @Permiso, 'web', CONCAT('Usar ', @Modulo), 1, NOW(3), NOW(3)
FROM type_permissions tp
WHERE tp.route_name = @Ruta
  AND NOT EXISTS (SELECT 1 FROM permissions WHERE name = @Permiso AND guard_name = 'web');

INSERT INTO roles (name, guard_name, modulo_id, created_at, updated_at)
SELECT 'Personal', 'web', NULL, NOW(3), NOW(3)
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM roles WHERE name = 'Personal' AND guard_name = 'web');

INSERT INTO role_has_permissions (permission_id, role_id)
SELECT p.id, r.id
FROM permissions p
JOIN roles r ON r.name IN ('Administrador', 'Personal') AND r.guard_name = 'web'
WHERE p.name = @Permiso AND p.guard_name = 'web'
  AND NOT EXISTS (SELECT 1 FROM role_has_permissions x WHERE x.permission_id = p.id AND x.role_id = r.id);

COMMIT;
