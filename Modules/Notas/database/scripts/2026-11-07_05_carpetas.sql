/*
    Notas · Carpetas (base NOTAS), como en Samsung Notes
    - carpetas: árbol de carpetas de cada usuario (padre_id; ruta = camino de ids '1/5/9/' para buscar todo lo de
      adentro con LIKE). Toda carpeta tiene un dueño; las subcarpetas que crea otra persona dentro de una carpeta
      compartida siguen siendo del dueño de la carpeta (creado_por dice quién la hizo).
    - carpeta_accesos: carpeta compartida con un usuario ('ver' o 'editar'). Aplica a la carpeta y todo lo de adentro.
    - accesos.carpeta_id: en qué carpeta acomoda cada usuario la nota (cada quien en sus carpetas). Lo que hay dentro
      de una carpeta compartida es lo que su dueño acomodó ahí.
    Los ids de usuario son GSK.dbo.users.id.

    Se puede correr varias veces: solo agrega lo que falte. No usa GO.
*/
USE NOTAS;

IF OBJECT_ID('dbo.carpetas') IS NULL
BEGIN
    CREATE TABLE dbo.carpetas (
        id          BIGINT IDENTITY(1,1) CONSTRAINT pk_carpetas PRIMARY KEY,
        dueno_id    BIGINT         NOT NULL,                                          -- GSK.dbo.users.id
        padre_id    BIGINT         NULL CONSTRAINT fk_carpeta_padre REFERENCES dbo.carpetas (id),
        nombre      NVARCHAR(100)  NOT NULL,
        color       VARCHAR(20)    NOT NULL CONSTRAINT df_carpeta_color DEFAULT 'gris',
        ruta        VARCHAR(900)   NOT NULL CONSTRAINT df_carpeta_ruta DEFAULT '',     -- '1/5/9/' (incluye la propia)
        orden       INT            NOT NULL CONSTRAINT df_carpeta_orden DEFAULT 0,
        creado_por  BIGINT         NULL,
        creado_at   DATETIME2(3)   NOT NULL CONSTRAINT df_carpeta_creado DEFAULT SYSDATETIME()
    );
    CREATE INDEX ix_carpeta_dueno ON dbo.carpetas (dueno_id, padre_id);
    CREATE INDEX ix_carpeta_ruta ON dbo.carpetas (ruta);
END

IF OBJECT_ID('dbo.carpeta_accesos') IS NULL
BEGIN
    CREATE TABLE dbo.carpeta_accesos (
        id            BIGINT IDENTITY(1,1) CONSTRAINT pk_carpeta_accesos PRIMARY KEY,
        carpeta_id    BIGINT        NOT NULL CONSTRAINT fk_cacceso_carpeta REFERENCES dbo.carpetas (id),
        usuario_id    BIGINT        NOT NULL,
        nivel         VARCHAR(10)   NOT NULL CONSTRAINT ck_cacceso_nivel CHECK (nivel IN ('editar', 'ver')),
        otorgado_por  BIGINT        NULL,
        creado_at     DATETIME2(3)  NOT NULL CONSTRAINT df_cacceso_creado DEFAULT SYSDATETIME(),
        CONSTRAINT uq_cacceso_carpeta_usuario UNIQUE (carpeta_id, usuario_id)
    );
    CREATE INDEX ix_cacceso_usuario ON dbo.carpeta_accesos (usuario_id);
END

IF COL_LENGTH('dbo.accesos', 'carpeta_id') IS NULL
    ALTER TABLE dbo.accesos ADD carpeta_id BIGINT NULL CONSTRAINT fk_acceso_carpeta REFERENCES dbo.carpetas (id);

IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name = 'ix_acceso_carpeta' AND object_id = OBJECT_ID('dbo.accesos'))
    EXEC('CREATE INDEX ix_acceso_carpeta ON dbo.accesos (carpeta_id, usuario_id) WHERE carpeta_id IS NOT NULL');

-- Revisión
SELECT OBJECT_ID('dbo.carpetas') AS carpetas, OBJECT_ID('dbo.carpeta_accesos') AS carpeta_accesos, COL_LENGTH('dbo.accesos', 'carpeta_id') AS acceso_carpeta;
