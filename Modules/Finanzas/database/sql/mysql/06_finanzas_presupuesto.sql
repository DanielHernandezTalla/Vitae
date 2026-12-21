-- Nombre de la base: cámbialo solo aquí (USE). instalar-mysql.ps1 lo reescribe.
USE VITAE;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
/*
    Vitae · Finanzas · Presupuesto por categoría (Rediseño móvil, fase R4) · MySQL 8 / MariaDB
      category_budgets  Cuánto se le da a una categoría de gasto y cada cuándo: por semana (de lunes a domingo), por
                        quincena (1 al 15 y 16 a fin de mes) o al mes. Cada cambio es una fila nueva que vale desde el
                        inicio de su periodo (starts_on), así el historial compara cada periodo con el presupuesto que
                        tenía entonces. amount_cents = 0 quita el presupuesto desde esa fecha.
    Pantalla "Presupuesto" (finanzas.presupuesto) en el menú, con su permiso.
    Repetible: solo crea lo que falte.
*/

CREATE TABLE IF NOT EXISTS category_budgets (
    id            BIGINT        NOT NULL AUTO_INCREMENT,
    category_id   BIGINT        NOT NULL,
    period        VARCHAR(10)   NOT NULL,
    amount_cents  BIGINT        NOT NULL,
    starts_on     DATE          NOT NULL,
    created_at    DATETIME(3)   NULL,
    updated_at    DATETIME(3)   NULL,
    CONSTRAINT PK_category_budgets PRIMARY KEY (id),
    CONSTRAINT UQ_category_budgets_category_start UNIQUE (category_id, starts_on),
    CONSTRAINT CK_category_budgets_period CHECK (period IN ('week', 'fortnight', 'month')),
    CONSTRAINT CK_category_budgets_amount CHECK (amount_cents >= 0),
    CONSTRAINT FK_category_budgets_categories FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

START TRANSACTION;

INSERT INTO type_permissions (category_type_permissions_id, name, route_name, description, target, orden, color, icon)
SELECT ca.id, p.Nombre, p.Ruta, p.Descripcion, '_self', p.Orden, 'indigo', p.Icono
FROM (
    SELECT 'finanzas.presupuesto' AS Ruta, 'Presupuesto' AS Nombre, 'Cuánto le das a cada categoría por semana, quincena o mes, y si lo has cumplido.' AS Descripcion, 'bi-pie-chart' AS Icono, 6 AS Orden
) p
JOIN category_type_permissions ca ON ca.route_name = 'finanzas.categoria'
WHERE NOT EXISTS (SELECT 1 FROM type_permissions WHERE route_name = p.Ruta);

INSERT INTO permissions (type_permissions_id, name, guard_name, route_name, orden, created_at, updated_at)
SELECT tp.id, p.Ruta, 'web', CONCAT('Ver ', p.Nombre), p.Orden, NOW(3), NOW(3)
FROM (SELECT 'finanzas.presupuesto' AS Ruta, 'Presupuesto' AS Nombre, 6 AS Orden) p
JOIN type_permissions tp ON tp.route_name = p.Ruta
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE name = p.Ruta AND guard_name = 'web');

INSERT INTO role_has_permissions (permission_id, role_id)
SELECT pe.id, r.id
FROM (SELECT 'finanzas.presupuesto' AS Ruta) p
JOIN permissions pe ON pe.name = p.Ruta AND pe.guard_name = 'web'
JOIN roles r ON r.name IN ('Administrador', 'Personal') AND r.guard_name = 'web'
WHERE NOT EXISTS (SELECT 1 FROM role_has_permissions x WHERE x.permission_id = pe.id AND x.role_id = r.id);

COMMIT;
