/*
    Notas · Base de datos NOTAS (notas tipo sticky notes, personales y compartidas)
    - notas: el contenido de cada nota (título, texto y color). El color es de la nota: lo ven igual todos.
    - accesos: quién ve cada nota y cómo la tiene acomodada. El creador tiene un renglón con nivel 'dueno'; compartir
      una nota es agregar un renglón 'ver' o 'editar' para otro usuario. Fijada, archivada y el orden son de cada
      usuario (cada quien acomoda su tablero).
    Los ids de usuario son GSK.dbo.users.id. No hay llaves foráneas hacia otras bases: el módulo debe poder vivir aparte.
    Fechas en hora local (America/Hermosillo), igual que el resto de GSK.

    Correr completo en SSMS o sqlcmd (usa GO). Si algo falla en las tablas no se crea ninguna; la base sí queda creada.
    Se puede correr varias veces: si las tablas ya existen no hace nada.
*/
IF DB_ID('NOTAS') IS NULL
    CREATE DATABASE NOTAS COLLATE Modern_Spanish_100_CI_AS_SC;
GO
ALTER DATABASE NOTAS SET READ_COMMITTED_SNAPSHOT ON;  -- las lecturas no esperan a las escrituras
GO
USE NOTAS;
GO
SET XACT_ABORT ON;
BEGIN TRAN;

IF OBJECT_ID('dbo.notas') IS NULL
BEGIN
    CREATE TABLE dbo.notas (
        id               BIGINT IDENTITY(1,1) CONSTRAINT pk_notas PRIMARY KEY,
        titulo           NVARCHAR(200)  NULL,
        contenido        NVARCHAR(MAX)  NULL,                                            -- texto plano
        color            VARCHAR(20)    NOT NULL CONSTRAINT df_nota_color DEFAULT 'amarillo',
        creado_por       BIGINT         NOT NULL,                                        -- GSK.dbo.users.id
        creado_at        DATETIME2(3)   NOT NULL CONSTRAINT df_nota_creado DEFAULT SYSDATETIME(),
        actualizado_por  BIGINT         NULL,
        actualizado_at   DATETIME2(3)   NOT NULL CONSTRAINT df_nota_actualizado DEFAULT SYSDATETIME(),
        eliminado_at     DATETIME2(3)   NULL                                             -- borrada por el dueño
    );
END

IF OBJECT_ID('dbo.accesos') IS NULL
BEGIN
    CREATE TABLE dbo.accesos (
        id             BIGINT IDENTITY(1,1) CONSTRAINT pk_accesos PRIMARY KEY,
        nota_id        BIGINT        NOT NULL CONSTRAINT fk_acceso_nota REFERENCES dbo.notas (id),
        usuario_id     BIGINT        NOT NULL,                                           -- GSK.dbo.users.id
        nivel          VARCHAR(10)   NOT NULL CONSTRAINT ck_acceso_nivel CHECK (nivel IN ('dueno', 'editar', 'ver')),
        fijada         BIT           NOT NULL CONSTRAINT df_acceso_fijada DEFAULT 0,
        archivada      BIT           NOT NULL CONSTRAINT df_acceso_archivada DEFAULT 0,
        orden          INT           NOT NULL CONSTRAINT df_acceso_orden DEFAULT 0,      -- menor = primero
        otorgado_por   BIGINT        NULL,
        creado_at      DATETIME2(3)  NOT NULL CONSTRAINT df_acceso_creado DEFAULT SYSDATETIME(),
        CONSTRAINT uq_acceso_nota_usuario UNIQUE (nota_id, usuario_id)
    );

    CREATE INDEX ix_acceso_usuario ON dbo.accesos (usuario_id, archivada, fijada, orden) INCLUDE (nota_id, nivel);
END

COMMIT;
GO

-- Revisión
SELECT name FROM NOTAS.sys.tables ORDER BY name;   -- accesos, notas
