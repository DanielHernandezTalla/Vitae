-- GSK · Extensión telefónica de los usuarios
-- Base: GSK (conexión sqlsrv). Idempotente: se puede correr más de una vez.

IF COL_LENGTH('dbo.users', 'extension') IS NULL
BEGIN
    ALTER TABLE dbo.users ADD extension VARCHAR(10) NULL;
END
GO
