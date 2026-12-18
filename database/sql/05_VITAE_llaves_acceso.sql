/*
    Vitae · Entrar con huella (llaves de acceso / passkeys, WebAuthn)
      user_passkeys  Una fila por celular o equipo donde el usuario activó "Entrar con huella". Solo se guarda la llave
                     pública; la huella y la llave privada nunca salen del celular.
                     credential_id   Id de la credencial en base64url (único).
                     public_key      Llave pública en PEM.
                     sign_count      Contador de firmas del autenticador (0 en las passkeys sincronizadas).
    Repetible: solo crea lo que falte. Todo o nada.
*/
:setvar BD VITAE
USE [$(BD)];
SET NOCOUNT ON;
SET XACT_ABORT ON;

BEGIN TRAN;

IF OBJECT_ID(N'dbo.user_passkeys', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.user_passkeys (
        id             BIGINT IDENTITY(1,1) NOT NULL CONSTRAINT PK_user_passkeys PRIMARY KEY,
        user_id        BIGINT          NOT NULL CONSTRAINT FK_user_passkeys_users REFERENCES dbo.users (id) ON DELETE CASCADE,
        name           NVARCHAR(60)    NOT NULL,
        credential_id  NVARCHAR(255)   NOT NULL,
        public_key     NVARCHAR(MAX)   NOT NULL,
        sign_count     BIGINT          NOT NULL CONSTRAINT DF_user_passkeys_sign_count DEFAULT 0,
        last_used_at   DATETIME2(3)    NULL,
        created_at     DATETIME2(3)    NULL,
        updated_at     DATETIME2(3)    NULL,
        CONSTRAINT UQ_user_passkeys_credential UNIQUE (credential_id)
    );
    CREATE INDEX IX_user_passkeys_user ON dbo.user_passkeys (user_id);
END

COMMIT;
PRINT 'Llaves de acceso listas';
