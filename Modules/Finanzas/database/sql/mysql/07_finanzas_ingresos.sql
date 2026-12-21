-- Nombre de la base: cámbialo solo aquí (USE). instalar-mysql.ps1 lo reescribe.
USE VITAE;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
/*
    Vitae · Finanzas · Ingresos con su reparto (Rediseño móvil, fase R4) · MySQL 8 / MariaDB
      income_sources  De dónde te llega dinero (Nómina, Comisiones): a qué cuenta entra, con qué categoría de ingreso,
                      cada cuándo (semana, quincena, mes o variable) y cuánto llega normalmente.
      income_rules    El reparto de cada ingreso: un porcentaje de lo que entra o una cantidad fija, hacia otra cuenta
                      (transferencia o abono a una deuda) o hacia un apartado (to_pocket_id, dentro de to_account_id).
      income_splits   Cada ingreso de una fuente con reparto: pending (por repartir) hasta que se aprueba (done, con
                      cuántos movimientos hizo) o se repartió sin mover nada. Nada se mueve sin aprobarlo.
    Pantalla "Ingresos" (finanzas.ingresos) en el menú, con su permiso.
    Repetible: solo crea lo que falte.
*/

CREATE TABLE IF NOT EXISTS income_sources (
    id            BIGINT        NOT NULL AUTO_INCREMENT,
    user_id       BIGINT        NOT NULL,
    name          VARCHAR(60)   NOT NULL,
    account_id    BIGINT        NOT NULL,
    category_id   BIGINT        NOT NULL,
    frequency     VARCHAR(10)   NOT NULL,
    amount_cents  BIGINT        NULL,
    position      INT           NOT NULL DEFAULT 0,
    created_at    DATETIME(3)   NULL,
    updated_at    DATETIME(3)   NULL,
    CONSTRAINT PK_income_sources PRIMARY KEY (id),
    CONSTRAINT CK_income_sources_frequency CHECK (frequency IN ('week', 'fortnight', 'month', 'other')),
    CONSTRAINT CK_income_sources_amount CHECK (amount_cents >= 0),
    CONSTRAINT FK_income_sources_users FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT FK_income_sources_accounts FOREIGN KEY (account_id) REFERENCES accounts (id),
    CONSTRAINT FK_income_sources_categories FOREIGN KEY (category_id) REFERENCES categories (id),
    INDEX IX_income_sources_user (user_id, position)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS income_rules (
    id                BIGINT         NOT NULL AUTO_INCREMENT,
    income_source_id  BIGINT         NOT NULL,
    kind              VARCHAR(10)    NOT NULL,
    `percent`         DECIMAL(7,4)   NULL,
    amount_cents      BIGINT         NULL,
    to_account_id     BIGINT         NOT NULL,
    to_pocket_id      BIGINT         NULL,
    position          INT            NOT NULL DEFAULT 0,
    created_at        DATETIME(3)    NULL,
    updated_at        DATETIME(3)    NULL,
    CONSTRAINT PK_income_rules PRIMARY KEY (id),
    CONSTRAINT CK_income_rules_kind CHECK (kind IN ('percent', 'fixed')),
    CONSTRAINT CK_income_rules_value CHECK (
        (kind = 'percent' AND `percent` > 0 AND `percent` <= 100 AND amount_cents IS NULL)
        OR (kind = 'fixed' AND amount_cents > 0 AND `percent` IS NULL)),
    CONSTRAINT FK_income_rules_sources FOREIGN KEY (income_source_id) REFERENCES income_sources (id) ON DELETE CASCADE,
    CONSTRAINT FK_income_rules_accounts FOREIGN KEY (to_account_id) REFERENCES accounts (id),
    CONSTRAINT FK_income_rules_pockets FOREIGN KEY (to_pocket_id) REFERENCES account_pockets (id),
    INDEX IX_income_rules_source (income_source_id, position)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS income_splits (
    id                BIGINT        NOT NULL AUTO_INCREMENT,
    income_source_id  BIGINT        NOT NULL,
    transaction_id    BIGINT        NOT NULL,
    status            VARCHAR(10)   NOT NULL,
    moves             INT           NOT NULL DEFAULT 0,
    decided_at        DATETIME(3)   NULL,
    created_at        DATETIME(3)   NULL,
    updated_at        DATETIME(3)   NULL,
    CONSTRAINT PK_income_splits PRIMARY KEY (id),
    CONSTRAINT UQ_income_splits_transaction UNIQUE (transaction_id),
    CONSTRAINT CK_income_splits_status CHECK (status IN ('pending', 'done')),
    CONSTRAINT FK_income_splits_sources FOREIGN KEY (income_source_id) REFERENCES income_sources (id) ON DELETE CASCADE,
    CONSTRAINT FK_income_splits_transactions FOREIGN KEY (transaction_id) REFERENCES transactions (id),
    INDEX IX_income_splits_source (income_source_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

START TRANSACTION;

INSERT INTO type_permissions (category_type_permissions_id, name, route_name, description, target, orden, color, icon)
SELECT ca.id, p.Nombre, p.Ruta, p.Descripcion, '_self', p.Orden, 'indigo', p.Icono
FROM (
    SELECT 'finanzas.ingresos' AS Ruta, 'Ingresos' AS Nombre, 'De dónde te llega dinero y a dónde va cada parte; nada se mueve hasta que lo apruebas.' AS Descripcion, 'bi-cash-stack' AS Icono, 7 AS Orden
) p
JOIN category_type_permissions ca ON ca.route_name = 'finanzas.categoria'
WHERE NOT EXISTS (SELECT 1 FROM type_permissions WHERE route_name = p.Ruta);

INSERT INTO permissions (type_permissions_id, name, guard_name, route_name, orden, created_at, updated_at)
SELECT tp.id, p.Ruta, 'web', CONCAT('Ver ', p.Nombre), p.Orden, NOW(3), NOW(3)
FROM (SELECT 'finanzas.ingresos' AS Ruta, 'Ingresos' AS Nombre, 7 AS Orden) p
JOIN type_permissions tp ON tp.route_name = p.Ruta
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE name = p.Ruta AND guard_name = 'web');

INSERT INTO role_has_permissions (permission_id, role_id)
SELECT pe.id, r.id
FROM (SELECT 'finanzas.ingresos' AS Ruta) p
JOIN permissions pe ON pe.name = p.Ruta AND pe.guard_name = 'web'
JOIN roles r ON r.name IN ('Administrador', 'Personal') AND r.guard_name = 'web'
WHERE NOT EXISTS (SELECT 1 FROM role_has_permissions x WHERE x.permission_id = pe.id AND x.role_id = r.id);

COMMIT;
