/*
    Vitae · Finanzas · Apartados y orden de las cuentas (Rediseño móvil, fase R3)
      account_pockets  Dinero separado dentro de una cuenta de efectivo, banco o inversión a la vista. No es una cuenta
                       ni un movimiento: el saldo no cambia. Disponible = saldo − suma de apartados.
      accounts.position            Orden de las cuentas en Finanzas (lo elige el usuario).
      accounts.hidden_in_summary   1 = no sale en la pila de Finanzas (sigue contando en el patrimonio).
    Repetible: solo crea lo que falte. Todo o nada.
*/
:setvar BD VITAE
USE [$(BD)];
SET NOCOUNT ON;
SET XACT_ABORT ON;

BEGIN TRAN;

IF OBJECT_ID(N'dbo.account_pockets', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.account_pockets (
        id            BIGINT IDENTITY(1,1) NOT NULL CONSTRAINT PK_account_pockets PRIMARY KEY,
        account_id    BIGINT         NOT NULL CONSTRAINT FK_account_pockets_accounts REFERENCES dbo.accounts (id) ON DELETE CASCADE,
        name          NVARCHAR(60)   NOT NULL,
        icon          NVARCHAR(30)   NULL,
        amount_cents  BIGINT         NOT NULL CONSTRAINT DF_account_pockets_amount DEFAULT 0
                                     CONSTRAINT CK_account_pockets_amount CHECK (amount_cents >= 0),
        position      INT            NOT NULL CONSTRAINT DF_account_pockets_position DEFAULT 0,
        created_at    DATETIME2(3)   NULL,
        updated_at    DATETIME2(3)   NULL
    );
    CREATE INDEX IX_account_pockets_account ON dbo.account_pockets (account_id, position);
END

IF COL_LENGTH('dbo.accounts', 'position') IS NULL
    ALTER TABLE dbo.accounts ADD position INT NOT NULL CONSTRAINT DF_accounts_position DEFAULT 0;

IF COL_LENGTH('dbo.accounts', 'hidden_in_summary') IS NULL
    ALTER TABLE dbo.accounts ADD hidden_in_summary BIT NOT NULL CONSTRAINT DF_accounts_hidden_in_summary DEFAULT 0;

COMMIT;
PRINT 'Finanzas · apartados listos';
