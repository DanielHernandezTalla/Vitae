-- Nombre de la base: cámbialo solo aquí (USE). instalar-mysql.ps1 lo reescribe.
USE VITAE;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
/*
    Vitae · Finanzas · Apartados y orden de las cuentas (Rediseño móvil, fase R3) · MySQL 8 / MariaDB
      account_pockets  Dinero separado dentro de una cuenta de efectivo, banco o inversión a la vista. No es una cuenta
                       ni un movimiento: el saldo no cambia. Disponible = saldo − suma de apartados.
      accounts.position            Orden de las cuentas en Finanzas (lo elige el usuario).
      accounts.hidden_in_summary   1 = no sale en la pila de Finanzas (sigue contando en el patrimonio).
    Repetible: solo crea lo que falte. Las columnas se revisan en information_schema y el ALTER se arma con PREPARE.
*/

CREATE TABLE IF NOT EXISTS account_pockets (
    id            BIGINT        NOT NULL AUTO_INCREMENT,
    account_id    BIGINT        NOT NULL,
    name          VARCHAR(60)   NOT NULL,
    icon          VARCHAR(30)   NULL,
    amount_cents  BIGINT        NOT NULL DEFAULT 0,
    position      INT           NOT NULL DEFAULT 0,
    created_at    DATETIME(3)   NULL,
    updated_at    DATETIME(3)   NULL,
    CONSTRAINT PK_account_pockets PRIMARY KEY (id),
    INDEX IX_account_pockets_account (account_id, position),
    CONSTRAINT CK_account_pockets_amount CHECK (amount_cents >= 0),
    CONSTRAINT FK_account_pockets_accounts FOREIGN KEY (account_id) REFERENCES accounts (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'accounts' AND COLUMN_NAME = 'position') = 0,
    'ALTER TABLE accounts ADD COLUMN position INT NOT NULL DEFAULT 0',
    'DO 0');
PREPARE paso FROM @sql; EXECUTE paso; DEALLOCATE PREPARE paso;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'accounts' AND COLUMN_NAME = 'hidden_in_summary') = 0,
    'ALTER TABLE accounts ADD COLUMN hidden_in_summary TINYINT(1) NOT NULL DEFAULT 0',
    'DO 0');
PREPARE paso FROM @sql; EXECUTE paso; DEALLOCATE PREPARE paso;
