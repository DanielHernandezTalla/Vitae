-- Nombre de la base: cámbialo solo aquí (USE). instalar-mysql.ps1 lo reescribe.
USE VITAE;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
/*
    Vitae · Finanzas · Gastos fijos (Rediseño móvil, fase R4) · MySQL 8 / MariaDB
      fixed_expenses          Lo que pagas cada mes (renta, internet, gimnasio): cuánto, qué día (si el mes es más
                              corto, el último), de qué cuenta sale y con qué categoría de gasto.
      fixed_expense_payments  El pago de un mes (month = día 1 de ese mes). Con transaction_id, el gasto que se anotó
                              al confirmarlo; sin él, se marcó como pagado sin anotar nada. Si el gasto se borra, ese
                              mes vuelve a estar pendiente.
    Pantalla "Gastos fijos" (finanzas.fijos) en el menú, con su permiso.
    Repetible: solo crea lo que falte.
*/

CREATE TABLE IF NOT EXISTS fixed_expenses (
    id            BIGINT        NOT NULL AUTO_INCREMENT,
    user_id       BIGINT        NOT NULL,
    name          VARCHAR(60)   NOT NULL,
    amount_cents  BIGINT        NOT NULL,
    day_of_month  TINYINT       NOT NULL,
    account_id    BIGINT        NOT NULL,
    category_id   BIGINT        NOT NULL,
    created_at    DATETIME(3)   NULL,
    updated_at    DATETIME(3)   NULL,
    CONSTRAINT PK_fixed_expenses PRIMARY KEY (id),
    CONSTRAINT CK_fixed_expenses_amount CHECK (amount_cents > 0),
    CONSTRAINT CK_fixed_expenses_day CHECK (day_of_month BETWEEN 1 AND 31),
    CONSTRAINT FK_fixed_expenses_users FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT FK_fixed_expenses_accounts FOREIGN KEY (account_id) REFERENCES accounts (id),
    CONSTRAINT FK_fixed_expenses_categories FOREIGN KEY (category_id) REFERENCES categories (id),
    INDEX IX_fixed_expenses_user (user_id, day_of_month)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS fixed_expense_payments (
    id                BIGINT        NOT NULL AUTO_INCREMENT,
    fixed_expense_id  BIGINT        NOT NULL,
    month             DATE          NOT NULL,
    transaction_id    BIGINT        NULL,
    created_at        DATETIME(3)   NULL,
    updated_at        DATETIME(3)   NULL,
    CONSTRAINT PK_fixed_expense_payments PRIMARY KEY (id),
    CONSTRAINT UQ_fixed_expense_payments_month UNIQUE (fixed_expense_id, month),
    CONSTRAINT FK_fixed_expense_payments_fixed FOREIGN KEY (fixed_expense_id) REFERENCES fixed_expenses (id) ON DELETE CASCADE,
    CONSTRAINT FK_fixed_expense_payments_transactions FOREIGN KEY (transaction_id) REFERENCES transactions (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

START TRANSACTION;

INSERT INTO type_permissions (category_type_permissions_id, name, route_name, description, target, orden, color, icon)
SELECT ca.id, p.Nombre, p.Ruta, p.Descripcion, '_self', p.Orden, 'indigo', p.Icono
FROM (
    SELECT 'finanzas.fijos' AS Ruta, 'Gastos fijos' AS Nombre, 'Lo que pagas cada mes: qué día toca, qué falta y confirmar cada pago.' AS Descripcion, 'bi-arrow-repeat' AS Icono, 8 AS Orden
) p
JOIN category_type_permissions ca ON ca.route_name = 'finanzas.categoria'
WHERE NOT EXISTS (SELECT 1 FROM type_permissions WHERE route_name = p.Ruta);

INSERT INTO permissions (type_permissions_id, name, guard_name, route_name, orden, created_at, updated_at)
SELECT tp.id, p.Ruta, 'web', CONCAT('Ver ', p.Nombre), p.Orden, NOW(3), NOW(3)
FROM (SELECT 'finanzas.fijos' AS Ruta, 'Gastos fijos' AS Nombre, 8 AS Orden) p
JOIN type_permissions tp ON tp.route_name = p.Ruta
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE name = p.Ruta AND guard_name = 'web');

INSERT INTO role_has_permissions (permission_id, role_id)
SELECT pe.id, r.id
FROM (SELECT 'finanzas.fijos' AS Ruta) p
JOIN permissions pe ON pe.name = p.Ruta AND pe.guard_name = 'web'
JOIN roles r ON r.name IN ('Administrador', 'Personal') AND r.guard_name = 'web'
WHERE NOT EXISTS (SELECT 1 FROM role_has_permissions x WHERE x.permission_id = pe.id AND x.role_id = r.id);

COMMIT;
