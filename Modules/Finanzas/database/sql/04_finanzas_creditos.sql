/*
    Vitae · Finanzas · Créditos con amortización
    Datos del crédito personal (kind = 'loan') para armar su tabla de pagos:
      loan_monthly_rate      Tasa de interés MENSUAL en % (p. ej. 2.9990). En pagos quincenales el interés de cada pago
                             es saldo × tasa / 2; en mensuales, saldo × tasa.
      loan_frequency         monthly | biweekly (los días 15 y 30, o los que marque el primer pago).
      loan_payments          Número de pagos pactados (informativo: la proyección termina cuando el saldo llega a cero).
      loan_first_payment_on  Fecha del primer pago: de ella salen las fechas de los siguientes.
    El pago fijo de cada periodo sigue en loan_monthly_payment_cents (en quincenales es el pago de cada quincena).
    Repetible: solo agrega lo que falte.
*/
:setvar BD VITAE
USE [$(BD)];
SET NOCOUNT ON;
SET XACT_ABORT ON;

IF COL_LENGTH('dbo.accounts', 'loan_monthly_rate') IS NULL
    ALTER TABLE dbo.accounts ADD loan_monthly_rate DECIMAL(8, 4) NULL
        CONSTRAINT CK_accounts_loan_monthly_rate CHECK (loan_monthly_rate >= 0);

IF COL_LENGTH('dbo.accounts', 'loan_frequency') IS NULL
    ALTER TABLE dbo.accounts ADD loan_frequency NVARCHAR(10) NULL
        CONSTRAINT CK_accounts_loan_frequency CHECK (loan_frequency IN (N'monthly', N'biweekly'));

IF COL_LENGTH('dbo.accounts', 'loan_payments') IS NULL
    ALTER TABLE dbo.accounts ADD loan_payments SMALLINT NULL
        CONSTRAINT CK_accounts_loan_payments CHECK (loan_payments > 0);

IF COL_LENGTH('dbo.accounts', 'loan_first_payment_on') IS NULL
    ALTER TABLE dbo.accounts ADD loan_first_payment_on DATE NULL;
