/*
    Vitae · Estructura base (usuarios, roles y permisos de Spatie, módulos, categorías, pantallas, favoritos).
    Copia para MySQL 8.0.16+ / MariaDB 10.8+ (Hostinger: MariaDB 11.8) de ../01_VITAE_estructura.sql.
    Va en VITAE (la app) y en VITAE_TEST (los tests): cambia el nombre en CREATE DATABASE y USE, o usa
    instalar-mysql.ps1, que corre todos los scripts en la base que le digas (ver README de esta carpeta).
    Repetible: la base, las tablas y las funciones solo se crean si faltan (las funciones se reemplazan).
    Hosting compartido (Hostinger): la base se crea en el panel; borra solo la línea CREATE DATABASE.
*/
CREATE DATABASE IF NOT EXISTS VITAE CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE VITAE;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Usuario de la app: créalo y dale permisos aparte (ver README de esta carpeta).

-- ===================== Tablas =====================
-- Primero las tablas padre; las llaves foráneas e índices van dentro de cada CREATE TABLE.

-- Tabla: modulos
CREATE TABLE IF NOT EXISTS modulos (
    id          BIGINT        NOT NULL AUTO_INCREMENT,
    name        VARCHAR(255)  NOT NULL,
    icono       VARCHAR(50)   NULL,
    color       VARCHAR(50)   NULL,
    route_name  VARCHAR(100)  NULL,
    orden       INT           NULL DEFAULT 0,
    activo      TINYINT UNSIGNED NULL DEFAULT 1,
    created_at  DATETIME(3)   NULL,
    updated_at  DATETIME(3)   NULL,
    codigo      VARCHAR(2)    NULL,
    CONSTRAINT PK_modulos PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla: category_type_permissions
CREATE TABLE IF NOT EXISTS category_type_permissions (
    id          BIGINT        NOT NULL AUTO_INCREMENT,
    name        VARCHAR(255)  NOT NULL,
    route_name  VARCHAR(50)   NULL,
    orden       INT           NULL,
    modulo_id   BIGINT        NULL,
    icono       VARCHAR(50)   NULL,
    color       VARCHAR(50)   NULL,
    PRIMARY KEY (id),
    CONSTRAINT FK_categoria_modulo FOREIGN KEY (modulo_id)
        REFERENCES modulos (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla: type_permissions
CREATE TABLE IF NOT EXISTS type_permissions (
    id                            BIGINT        NOT NULL AUTO_INCREMENT,
    category_type_permissions_id  BIGINT        NULL,
    name                          VARCHAR(255)  NOT NULL,
    route_name                    VARCHAR(50)   NULL,
    description                   VARCHAR(255)  NULL,
    target                        VARCHAR(20)   NULL,
    orden                         INT           NULL,
    color                         VARCHAR(50)   NULL,
    icon                          VARCHAR(255)  NULL,
    CONSTRAINT PK__type_per__3213E83FC5182EDB PRIMARY KEY (id),
    CONSTRAINT categorry_permissions_type_permissions_id_foreign FOREIGN KEY (category_type_permissions_id)
        REFERENCES category_type_permissions (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla: permissions
CREATE TABLE IF NOT EXISTS permissions (
    id                   BIGINT        NOT NULL AUTO_INCREMENT,
    type_permissions_id  BIGINT        NULL,
    name                 VARCHAR(255)  NOT NULL,
    guard_name           VARCHAR(255)  NOT NULL,
    created_at           DATETIME(3)   NULL,
    updated_at           DATETIME(3)   NULL,
    route_name           VARCHAR(50)   NULL,
    orden                INT           NULL,
    PRIMARY KEY (id),
    UNIQUE KEY permissions_name_guard_name_unique (name, guard_name),
    CONSTRAINT permissions_type_permissions_id_foreign FOREIGN KEY (type_permissions_id)
        REFERENCES type_permissions (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla: roles
CREATE TABLE IF NOT EXISTS roles (
    id          BIGINT        NOT NULL AUTO_INCREMENT,
    name        VARCHAR(255)  NOT NULL,
    guard_name  VARCHAR(255)  NOT NULL,
    created_at  DATETIME(3)   NULL,
    updated_at  DATETIME(3)   NULL,
    modulo_id   BIGINT        NULL,
    PRIMARY KEY (id),
    UNIQUE KEY roles_name_guard_name_unique (name, guard_name),
    KEY IX_roles_modulo_id (modulo_id),
    CONSTRAINT FK_roles_modulos FOREIGN KEY (modulo_id)
        REFERENCES modulos (id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla: users
CREATE TABLE IF NOT EXISTS users (
    id                 BIGINT         NOT NULL AUTO_INCREMENT,
    name               VARCHAR(255)   NOT NULL,
    no_nomina          DECIMAL(18,0)  NULL,
    email              VARCHAR(255)   NOT NULL,
    email_verified_at  DATETIME       NULL,
    password           VARCHAR(255)   NOT NULL,
    remember_token     VARCHAR(100)   NULL,
    created_at         DATETIME       NULL,
    updated_at         DATETIME       NULL,
    email_heads        VARCHAR(1024)  NULL,
    activo             TINYINT(1)     NOT NULL DEFAULT 1,
    desactivado_at     DATETIME(3)    NULL,
    desactivado_por    BIGINT         NULL,
    extension          VARCHAR(10)    NULL,
    CONSTRAINT PK__users__3213E83F6EACCCEB PRIMARY KEY (id),
    UNIQUE KEY users_email_unique (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla: systems
CREATE TABLE IF NOT EXISTS systems (
    id          BIGINT        NOT NULL AUTO_INCREMENT,
    name        VARCHAR(255)  NOT NULL,
    db_name     VARCHAR(255)  NULL,
    created_at  DATETIME      NULL,
    updated_at  DATETIME      NULL,
    CONSTRAINT PK__sistemas__3213E83F6508B3CC PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla: model_has_permissions
CREATE TABLE IF NOT EXISTS model_has_permissions (
    permission_id  BIGINT        NOT NULL,
    model_type     VARCHAR(255)  NOT NULL,
    model_id       BIGINT        NOT NULL,
    CONSTRAINT model_has_permissions_permission_model_type_primary PRIMARY KEY (permission_id, model_id, model_type),
    KEY model_has_permissions_model_id_model_type_index (model_id, model_type),
    CONSTRAINT model_has_permissions_permission_id_foreign FOREIGN KEY (permission_id)
        REFERENCES permissions (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla: model_has_roles
CREATE TABLE IF NOT EXISTS model_has_roles (
    role_id     BIGINT        NOT NULL,
    model_type  VARCHAR(255)  NOT NULL,
    model_id    BIGINT        NOT NULL,
    CONSTRAINT model_has_roles_role_model_type_primary PRIMARY KEY (role_id, model_id, model_type),
    KEY model_has_roles_model_id_model_type_index (model_id, model_type),
    CONSTRAINT model_has_roles_role_id_foreign FOREIGN KEY (role_id)
        REFERENCES roles (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla: role_has_permissions
CREATE TABLE IF NOT EXISTS role_has_permissions (
    permission_id  BIGINT  NOT NULL,
    role_id        BIGINT  NOT NULL,
    CONSTRAINT role_has_permissions_permission_id_role_id_primary PRIMARY KEY (permission_id, role_id),
    CONSTRAINT role_has_permissions_permission_id_foreign FOREIGN KEY (permission_id)
        REFERENCES permissions (id)
        ON DELETE CASCADE,
    CONSTRAINT role_has_permissions_role_id_foreign FOREIGN KEY (role_id)
        REFERENCES roles (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla: systems_has_roles
CREATE TABLE IF NOT EXISTS systems_has_roles (
    system_id     BIGINT       NOT NULL,
    role_id       BIGINT       NOT NULL,
    serie_filial  VARCHAR(20)  NULL,
    name_filial   VARCHAR(50)  NULL,
    table_name    VARCHAR(50)  NULL,
    CONSTRAINT systems_has_roles_system_id_role_id_primary PRIMARY KEY (system_id, role_id),
    CONSTRAINT role_has_permissions_system_id_foreign FOREIGN KEY (system_id)
        REFERENCES systems (id)
        ON DELETE CASCADE,
    CONSTRAINT system_has_permissions_role_id_foreign FOREIGN KEY (role_id)
        REFERENCES roles (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla: systems_has_users
CREATE TABLE IF NOT EXISTS systems_has_users (
    system_id     BIGINT        NOT NULL,
    user_id       BIGINT        NOT NULL,
    serie_filial  VARCHAR(100)  NULL,
    name_filial   VARCHAR(50)   NULL,
    table_name    VARCHAR(50)   NULL,
    CONSTRAINT systems_has_users_system_id_user_id_primary PRIMARY KEY (system_id, user_id),
    CONSTRAINT system_has_permissions_user_id_foreign FOREIGN KEY (user_id)
        REFERENCES users (id)
        ON DELETE CASCADE,
    CONSTRAINT user_has_permissions_system_id_foreign FOREIGN KEY (system_id)
        REFERENCES systems (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla: pantallas_favoritas
CREATE TABLE IF NOT EXISTS pantallas_favoritas (
    id                  BIGINT       NOT NULL AUTO_INCREMENT,
    user_id             BIGINT       NOT NULL,
    type_permission_id  BIGINT       NOT NULL,
    orden               INT          NOT NULL DEFAULT 0,   -- DF_pantallas_favoritas_orden
    created_at          DATETIME(6)  NULL,
    updated_at          DATETIME(6)  NULL,
    CONSTRAINT PK_pantallas_favoritas PRIMARY KEY (id),
    CONSTRAINT UQ_pantallas_favoritas_usuario_pantalla UNIQUE KEY (user_id, type_permission_id),
    CONSTRAINT FK_pantallas_favoritas_type_permissions FOREIGN KEY (type_permission_id)
        REFERENCES type_permissions (id)
        ON DELETE CASCADE,
    CONSTRAINT FK_pantallas_favoritas_users FOREIGN KEY (user_id)
        REFERENCES users (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla: failed_jobs
CREATE TABLE IF NOT EXISTS failed_jobs (
    id          BIGINT        NOT NULL AUTO_INCREMENT,
    uuid        VARCHAR(255)  NOT NULL,
    connection  LONGTEXT      NOT NULL,
    queue       LONGTEXT      NOT NULL,
    payload     LONGTEXT      NOT NULL,
    exception   LONGTEXT      NOT NULL,
    failed_at   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY failed_jobs_uuid_unique (uuid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla: migrations
CREATE TABLE IF NOT EXISTS migrations (
    id         INT           NOT NULL AUTO_INCREMENT,
    migration  VARCHAR(255)  NOT NULL,
    batch      INT           NOT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla: password_reset_tokens
CREATE TABLE IF NOT EXISTS password_reset_tokens (
    email       VARCHAR(255)  NOT NULL,
    token       VARCHAR(255)  NOT NULL,
    created_at  DATETIME      NULL,
    CONSTRAINT password_reset_tokens_email_primary PRIMARY KEY (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla: password_resets (sin llave primaria, igual que en SQL Server)
CREATE TABLE IF NOT EXISTS password_resets (
    email       VARCHAR(255)  NOT NULL,
    token       VARCHAR(255)  NOT NULL,
    created_at  DATETIME      NULL,
    KEY password_resets_email_index (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla: personal_access_tokens
CREATE TABLE IF NOT EXISTS personal_access_tokens (
    id              BIGINT        NOT NULL AUTO_INCREMENT,
    tokenable_type  VARCHAR(255)  NOT NULL,
    tokenable_id    BIGINT        NOT NULL,
    name            VARCHAR(255)  NOT NULL,
    token           VARCHAR(64)   NOT NULL,
    abilities       LONGTEXT      NULL,
    last_used_at    DATETIME      NULL,
    expires_at      DATETIME      NULL,
    created_at      DATETIME      NULL,
    updated_at      DATETIME      NULL,
    PRIMARY KEY (id),
    UNIQUE KEY personal_access_tokens_token_unique (token),
    KEY personal_access_tokens_tokenable_type_tokenable_id_index (tokenable_type, tokenable_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================== Funciones =====================
-- La app no las usa (las afiliaciones se leen con joins de Eloquent); se conservan por compatibilidad con SQL Server.
-- Los parámetros llevan prefijo p_ para que no se confundan con columnas del mismo nombre
-- (en MySQL una variable local gana sobre la columna). Se llaman igual: afiliaciones(user_id, 'Sistema').
-- En hosting compartido con binlog activo pueden fallar por falta de privilegio SUPER
-- (log_bin_trust_function_creators): instalar-mysql.ps1 -SinFunciones las omite.

DROP FUNCTION IF EXISTS afiliaciones;
DROP FUNCTION IF EXISTS afiliaciones_user;

DELIMITER $$

-- Función: afiliaciones
CREATE FUNCTION afiliaciones(p_user_id BIGINT, p_afiliacion VARCHAR(50))
    RETURNS VARCHAR(20)
    READS SQL DATA
BEGIN
    DECLARE resultado INT DEFAULT NULL;

    -- SQL Server se quedaba con el último renglón si había varios; MySQL falla con varios: LIMIT 1
    SELECT SR.serie_filial INTO resultado
    FROM model_has_roles AS MR
    JOIN roles AS R ON MR.role_id = R.id
    JOIN systems_has_roles AS SR ON R.id = SR.role_id
    JOIN systems AS S ON SR.system_id = S.id
    WHERE MR.model_id = p_user_id
        AND S.name = p_afiliacion
    LIMIT 1;

    RETURN resultado;
END$$

-- Función: afiliaciones_user
CREATE FUNCTION afiliaciones_user(p_user_id BIGINT, p_afiliacion VARCHAR(50))
    RETURNS VARCHAR(100)
    READS SQL DATA
BEGIN
    DECLARE resultado LONGTEXT DEFAULT NULL;

    SELECT SR.serie_filial INTO resultado
    FROM users AS R
    JOIN systems_has_users AS SR ON R.id = SR.user_id
    JOIN systems AS S ON SR.system_id = S.id
    WHERE R.id = p_user_id AND S.name = p_afiliacion
    LIMIT 1;

    RETURN resultado;
END$$

DELIMITER ;
