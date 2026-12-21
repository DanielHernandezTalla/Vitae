/*
    Vitae · Notificaciones y centro de avisos (rediseño móvil, fase R5)
      push_subscriptions  Un celular o navegador donde el usuario activó las notificaciones (Web Push). endpoint es la
                          dirección del servicio de push del navegador; endpoint_hash (sha256) la hace única.
      notices             Los avisos (también los ve en la campana de Hoy aunque no tenga push). kind: pagos (tarjetas
                          por pagar), fijos (gastos fijos que tocan), tareas (pendientes de hoy), rutina (pasos que
                          faltan), prueba. Uno por tipo y día: UNIQUE (user_id, kind, day).
      users.notifications JSON con qué tipos manda y a qué hora; NULL = todo prendido, resumen 08:00 y rutina 21:00.
    Repetible: solo crea lo que falte. Todo o nada.
*/
:setvar BD VITAE
USE [$(BD)];
SET NOCOUNT ON;
SET XACT_ABORT ON;

BEGIN TRAN;

IF OBJECT_ID(N'dbo.push_subscriptions', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.push_subscriptions (
        id             BIGINT IDENTITY(1,1) NOT NULL CONSTRAINT PK_push_subscriptions PRIMARY KEY,
        user_id        BIGINT          NOT NULL CONSTRAINT FK_push_subscriptions_users REFERENCES dbo.users (id) ON DELETE CASCADE,
        endpoint       NVARCHAR(MAX)   NOT NULL,
        endpoint_hash  CHAR(64)        NOT NULL,
        p256dh         NVARCHAR(200)   NOT NULL,
        auth           NVARCHAR(100)   NOT NULL,
        device         NVARCHAR(120)   NULL,
        last_used_at   DATETIME2(3)    NULL,
        created_at     DATETIME2(3)    NULL,
        updated_at     DATETIME2(3)    NULL,
        CONSTRAINT UQ_push_subscriptions_endpoint UNIQUE (endpoint_hash)
    );
    CREATE INDEX IX_push_subscriptions_user ON dbo.push_subscriptions (user_id);
END

IF OBJECT_ID(N'dbo.notices', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.notices (
        id          BIGINT IDENTITY(1,1) NOT NULL CONSTRAINT PK_notices PRIMARY KEY,
        user_id     BIGINT          NOT NULL CONSTRAINT FK_notices_users REFERENCES dbo.users (id) ON DELETE CASCADE,
        kind        NVARCHAR(10)    NOT NULL CONSTRAINT CK_notices_kind CHECK (kind IN (N'pagos', N'fijos', N'tareas', N'rutina', N'prueba')),
        title       NVARCHAR(120)   NOT NULL,
        body        NVARCHAR(400)   NOT NULL,
        url         NVARCHAR(300)   NULL,
        [day]       DATE            NOT NULL,
        read_at     DATETIME2(3)    NULL,
        created_at  DATETIME2(3)    NULL,
        updated_at  DATETIME2(3)    NULL,
        CONSTRAINT UQ_notices_user_kind_day UNIQUE (user_id, kind, [day])
    );
    CREATE INDEX IX_notices_user_read ON dbo.notices (user_id, read_at);
END

IF COL_LENGTH('dbo.users', 'notifications') IS NULL
    ALTER TABLE dbo.users ADD notifications NVARCHAR(400) NULL;

COMMIT;
PRINT 'Avisos listos';
