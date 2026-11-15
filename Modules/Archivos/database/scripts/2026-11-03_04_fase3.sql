/*
    Archivos · Fase 3: versiones, registro de actividad y cuotas (docs/archivos/PLAN.md, 9.2)

    - versiones: las anteriores de cada elemento (se guardan las últimas 5). La actual es elementos.archivo_id; aquí
      queda cada contenido anterior con su número. Subir el mismo contenido no ocupa espacio extra (hash).
    - actividad: quién hizo qué (ver, descargar, subir, renombrar, mover, compartir, dejar de compartir, borrar,
      restaurar, nueva versión). Lo ven los administradores (archivos.admin). Se guarda un año.
    - cuotas: límites de espacio. ambito general (sin ambito_id), rol (GSK.dbo.roles.id), usuario (GSK.dbo.users.id) o
      modulo (CHAT...). limite_bytes NULL = sin límite. modo: bloqueo (no deja subir al llegar al 100%) o aviso (avisa
      y deja pasar; para módulos críticos). Personal: usuario > el mayor de sus roles > general.
      Se cargan: general 2 GB (bloqueo) y CHAT 50 GB (aviso).

    Correr completo en SSMS sobre ARCHIVOS (después de 01 y 02). Todo o nada; repetible (no duplica las cuotas).
*/
USE ARCHIVOS;
GO
SET XACT_ABORT ON;
BEGIN TRAN;

-- ===================== Versiones =====================

IF OBJECT_ID('dbo.versiones') IS NULL
BEGIN
    CREATE TABLE dbo.versiones (
        id           BIGINT IDENTITY(1,1) CONSTRAINT pk_versiones PRIMARY KEY,
        elemento_id  BIGINT        NOT NULL CONSTRAINT fk_version_elemento REFERENCES dbo.elementos (id),
        archivo_id   BIGINT        NOT NULL CONSTRAINT fk_version_archivo REFERENCES dbo.archivos (id),
        numero       INT           NOT NULL,                                       -- 1 = la primera que se subió
        nombre       NVARCHAR(255) NOT NULL,                                       -- como se llamaba entonces
        subido_por   BIGINT        NOT NULL,                                       -- GSK.dbo.users.id
        creado_at    DATETIME2(3)  NOT NULL CONSTRAINT df_version_creado DEFAULT SYSDATETIME(),
        CONSTRAINT uq_version_numero UNIQUE (elemento_id, numero)
    );
    CREATE INDEX ix_version_archivo ON dbo.versiones (archivo_id);
END

-- ===================== Registro de actividad =====================

IF OBJECT_ID('dbo.actividad') IS NULL
BEGIN
    CREATE TABLE dbo.actividad (
        id           BIGINT IDENTITY(1,1) CONSTRAINT pk_actividad PRIMARY KEY,
        elemento_id  BIGINT         NULL,                                          -- sin llave foránea: el registro sobrevive a la purga
        carpeta_id   BIGINT         NULL,
        nombre       NVARCHAR(255)  NOT NULL,                                      -- del archivo o carpeta en ese momento
        usuario_id   BIGINT         NOT NULL,                                      -- GSK.dbo.users.id
        accion       VARCHAR(20)    NOT NULL,
        modulo       VARCHAR(30)    NULL,                                          -- NULL = desde el explorador; CHAT...
        detalle      NVARCHAR(400)  NULL,                                          -- "a Contratos / 2026", "con Juan (ver)"...
        ip           VARCHAR(45)    NULL,
        creado_at    DATETIME2(3)   NOT NULL CONSTRAINT df_actividad_creado DEFAULT SYSDATETIME(),
        CONSTRAINT ck_actividad_accion CHECK (accion IN ('ver', 'descargar', 'subir', 'renombrar', 'mover', 'compartir',
            'dejar_compartir', 'borrar', 'restaurar', 'version', 'crear_carpeta'))
    );
    CREATE INDEX ix_actividad_fecha ON dbo.actividad (creado_at);
    CREATE INDEX ix_actividad_elemento ON dbo.actividad (elemento_id, creado_at) WHERE elemento_id IS NOT NULL;
    CREATE INDEX ix_actividad_usuario ON dbo.actividad (usuario_id, creado_at);
END

-- ===================== Cuotas =====================

IF OBJECT_ID('dbo.cuotas') IS NULL
BEGIN
    CREATE TABLE dbo.cuotas (
        id               BIGINT IDENTITY(1,1) CONSTRAINT pk_cuotas PRIMARY KEY,
        ambito           VARCHAR(10)   NOT NULL,
        ambito_id        VARCHAR(50)   NULL,                                       -- id del rol o usuario, o el módulo (CHAT)
        limite_bytes     BIGINT        NULL,                                       -- NULL = sin límite
        modo             VARCHAR(10)   NOT NULL CONSTRAINT df_cuota_modo DEFAULT ('bloqueo'),
        actualizado_por  BIGINT        NULL,
        actualizado_at   DATETIME2(3)  NOT NULL CONSTRAINT df_cuota_actualizado DEFAULT SYSDATETIME(),
        CONSTRAINT ck_cuota_ambito CHECK (ambito IN ('general', 'rol', 'usuario', 'modulo')),
        CONSTRAINT ck_cuota_modo CHECK (modo IN ('bloqueo', 'aviso')),
        CONSTRAINT ck_cuota_ambito_id CHECK ((ambito = 'general' AND ambito_id IS NULL) OR (ambito <> 'general' AND ambito_id IS NOT NULL)),
        CONSTRAINT ck_cuota_limite CHECK (limite_bytes IS NULL OR limite_bytes >= 0)
    );
    CREATE UNIQUE INDEX uq_cuota ON dbo.cuotas (ambito, ambito_id) WHERE ambito_id IS NOT NULL;
    CREATE UNIQUE INDEX uq_cuota_general ON dbo.cuotas (ambito) WHERE ambito_id IS NULL;
END

IF NOT EXISTS (SELECT 1 FROM dbo.cuotas WHERE ambito = 'general')
    INSERT INTO dbo.cuotas (ambito, ambito_id, limite_bytes, modo) VALUES ('general', NULL, 2147483648, 'bloqueo');      -- 2 GB

IF NOT EXISTS (SELECT 1 FROM dbo.cuotas WHERE ambito = 'modulo' AND ambito_id = 'CHAT')
    INSERT INTO dbo.cuotas (ambito, ambito_id, limite_bytes, modo) VALUES ('modulo', 'CHAT', 53687091200, 'aviso');     -- 50 GB

COMMIT;
GO

SELECT ambito, ambito_id, limite_bytes / 1073741824.0 AS gb, modo FROM ARCHIVOS.dbo.cuotas;
