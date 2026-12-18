-- Nombre de la base: cámbialo solo aquí (USE). instalar-mysql.ps1 lo reescribe.
USE VITAE;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
/*
    Vitae · Entrar con huella (llaves de acceso / passkeys, WebAuthn) · MySQL 8 / MariaDB
      user_passkeys  Una fila por celular o equipo donde el usuario activó "Entrar con huella". Solo se guarda la llave
                     pública; la huella y la llave privada nunca salen del celular.
                     credential_id   Id de la credencial en base64url (único).
                     public_key      Llave pública en PEM.
                     sign_count      Contador de firmas del autenticador (0 en las passkeys sincronizadas).
    Repetible: solo crea lo que falte.
*/

CREATE TABLE IF NOT EXISTS user_passkeys (
    id             BIGINT         NOT NULL AUTO_INCREMENT,
    user_id        BIGINT         NOT NULL,
    name           VARCHAR(60)    NOT NULL,
    credential_id  VARCHAR(255)   NOT NULL,
    public_key     TEXT           NOT NULL,
    sign_count     BIGINT         NOT NULL DEFAULT 0,
    last_used_at   DATETIME(3)    NULL,
    created_at     DATETIME(3)    NULL,
    updated_at     DATETIME(3)    NULL,
    CONSTRAINT PK_user_passkeys PRIMARY KEY (id),
    CONSTRAINT UQ_user_passkeys_credential UNIQUE (credential_id),
    INDEX IX_user_passkeys_user (user_id),
    CONSTRAINT FK_user_passkeys_users FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
