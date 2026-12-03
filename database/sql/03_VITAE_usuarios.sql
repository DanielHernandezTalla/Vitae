/*
    Vitae · Columnas de Vitae en users
    timezone  Zona horaria del usuario: "hoy" se calcula con ella (UserClock).
    currency  Moneda (MXN).
    locale    Idioma (es_MX).
    daily_tip Frase del día de la rutina ("Tip extra").
    theme     Apariencia: auto (sigue al sistema), light o dark.
    Repetible: solo agrega lo que falte.
*/
:setvar BD VITAE
USE [$(BD)];
SET NOCOUNT ON;
SET XACT_ABORT ON;

BEGIN TRAN;

IF COL_LENGTH('dbo.users', 'timezone') IS NULL
    ALTER TABLE dbo.users ADD timezone NVARCHAR(64) NOT NULL CONSTRAINT DF_users_timezone DEFAULT N'America/Hermosillo';

IF COL_LENGTH('dbo.users', 'currency') IS NULL
    ALTER TABLE dbo.users ADD currency CHAR(3) NOT NULL CONSTRAINT DF_users_currency DEFAULT 'MXN';

IF COL_LENGTH('dbo.users', 'locale') IS NULL
    ALTER TABLE dbo.users ADD locale NVARCHAR(8) NOT NULL CONSTRAINT DF_users_locale DEFAULT N'es_MX';

IF COL_LENGTH('dbo.users', 'daily_tip') IS NULL
    ALTER TABLE dbo.users ADD daily_tip NVARCHAR(255) NULL;

IF COL_LENGTH('dbo.users', 'theme') IS NULL
    ALTER TABLE dbo.users ADD theme NVARCHAR(8) NOT NULL CONSTRAINT DF_users_theme DEFAULT N'auto'
        CONSTRAINT CK_users_theme CHECK (theme IN (N'auto', N'light', N'dark'));

COMMIT;
