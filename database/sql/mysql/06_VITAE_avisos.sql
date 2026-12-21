-- Nombre de la base: cámbialo solo aquí (USE). instalar-mysql.ps1 lo reescribe.
USE VITAE;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
/*
    Vitae · Notificaciones y centro de avisos (rediseño móvil, fase R5) · MySQL 8 / MariaDB
      push_subscriptions  Un celular o navegador donde el usuario activó las notificaciones (Web Push). endpoint es la
                          dirección del servicio de push del navegador; endpoint_hash (sha256) la hace única.
      notices             Los avisos (también los ve en la campana de Hoy aunque no tenga push). kind: pagos (tarjetas
                          por pagar), fijos (gastos fijos que tocan), tareas (pendientes de hoy), rutina (pasos que
                          faltan), prueba. Uno por tipo y día: UNIQUE (user_id, kind, day).
      users.notifications JSON con qué tipos manda y a qué hora; NULL = todo prendido, resumen 08:00 y rutina 21:00.
    Repetible: solo crea lo que falte.
*/

CREATE TABLE IF NOT EXISTS push_subscriptions (
    id             BIGINT         NOT NULL AUTO_INCREMENT,
    user_id        BIGINT         NOT NULL,
    endpoint       TEXT           NOT NULL,
    endpoint_hash  CHAR(64)       NOT NULL,
    p256dh         VARCHAR(200)   NOT NULL,
    auth           VARCHAR(100)   NOT NULL,
    device         VARCHAR(120)   NULL,
    last_used_at   DATETIME(3)    NULL,
    created_at     DATETIME(3)    NULL,
    updated_at     DATETIME(3)    NULL,
    CONSTRAINT PK_push_subscriptions PRIMARY KEY (id),
    CONSTRAINT UQ_push_subscriptions_endpoint UNIQUE (endpoint_hash),
    INDEX IX_push_subscriptions_user (user_id),
    CONSTRAINT FK_push_subscriptions_users FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notices (
    id          BIGINT         NOT NULL AUTO_INCREMENT,
    user_id     BIGINT         NOT NULL,
    kind        VARCHAR(10)    NOT NULL,
    title       VARCHAR(120)   NOT NULL,
    body        VARCHAR(400)   NOT NULL,
    url         VARCHAR(300)   NULL,
    `day`       DATE           NOT NULL,
    read_at     DATETIME(3)    NULL,
    created_at  DATETIME(3)    NULL,
    updated_at  DATETIME(3)    NULL,
    CONSTRAINT PK_notices PRIMARY KEY (id),
    CONSTRAINT UQ_notices_user_kind_day UNIQUE (user_id, kind, `day`),
    INDEX IX_notices_user_read (user_id, read_at),
    CONSTRAINT CK_notices_kind CHECK (kind IN ('pagos', 'fijos', 'tareas', 'rutina', 'prueba')),
    CONSTRAINT FK_notices_users FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'notifications') = 0,
    'ALTER TABLE users ADD COLUMN notifications VARCHAR(400) NULL',
    'DO 0');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SELECT 'Avisos listos' AS resultado;
