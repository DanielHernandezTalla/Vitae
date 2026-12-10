-- Nombre de la base: cámbialo solo aquí (USE). instalar-mysql.ps1 lo reescribe.
USE VITAE;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
/*
    Vitae · Finanzas · Créditos con amortización · MySQL 8 / MariaDB
    Datos del crédito personal (kind = 'loan') para armar su tabla de pagos:
      loan_monthly_rate      Tasa de interés MENSUAL en % (p. ej. 2.9990). En pagos quincenales el interés de cada pago
                             es saldo × tasa / 2; en mensuales, saldo × tasa.
      loan_frequency         monthly | biweekly (los días 15 y 30, o los que marque el primer pago).
      loan_payments          Número de pagos pactados (informativo: la proyección termina cuando el saldo llega a cero).
      loan_first_payment_on  Fecha del primer pago: de ella salen las fechas de los siguientes.
    El pago fijo de cada periodo sigue en loan_monthly_payment_cents (en quincenales es el pago de cada quincena).
    Repetible: solo agrega lo que falte. MySQL no tiene ADD COLUMN IF NOT EXISTS: cada columna se revisa en
    information_schema y el ALTER se arma con PREPARE ('DO 0' cuando ya existe). Cada ALTER confirma solo.
*/

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'accounts' AND COLUMN_NAME = 'loan_monthly_rate') = 0,
    'ALTER TABLE accounts ADD COLUMN loan_monthly_rate DECIMAL(8, 4) NULL, ADD CONSTRAINT CK_accounts_loan_monthly_rate CHECK (loan_monthly_rate >= 0)',
    'DO 0');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'accounts' AND COLUMN_NAME = 'loan_frequency') = 0,
    'ALTER TABLE accounts ADD COLUMN loan_frequency VARCHAR(10) NULL, ADD CONSTRAINT CK_accounts_loan_frequency CHECK (loan_frequency IN (''monthly'', ''biweekly''))',
    'DO 0');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'accounts' AND COLUMN_NAME = 'loan_payments') = 0,
    'ALTER TABLE accounts ADD COLUMN loan_payments SMALLINT NULL, ADD CONSTRAINT CK_accounts_loan_payments CHECK (loan_payments > 0)',
    'DO 0');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'accounts' AND COLUMN_NAME = 'loan_first_payment_on') = 0,
    'ALTER TABLE accounts ADD COLUMN loan_first_payment_on DATE NULL',
    'DO 0');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;
