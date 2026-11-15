/*
    Archivos · Base de datos ARCHIVOS (repositorio central de archivos, tipo Drive interno)
    - archivos: un renglón por contenido físico. El hash SHA-256 evita duplicados: si alguien sube algo que ya existe,
      se reutiliza el mismo archivo. Las imágenes se comprimen al subirlas; hash_original guarda el hash de lo que se
      subió para detectar la re-subida antes de comprimir. Se guarda fecha y tamaño de cada archivo.
    - accesos: compartir un archivo es dar acceso, no copiarlo. Cada módulo registra en qué recurso se usa
      (CHAT / conversacion / 15). Quien decide si un usuario puede ver el recurso es el módulo dueño (el chat valida que
      el usuario participe en la conversación); este registro sirve para saber dónde se usa cada archivo y, más adelante,
      para la limpieza (un archivo sin accesos vigentes ya no se usa en ningún lado).
    Los ids de usuario son GSK.dbo.users.id. No hay llaves foráneas hacia otras bases: el módulo debe poder vivir aparte.
    Fechas en hora local (America/Hermosillo), igual que el resto de GSK.

    Correr completo en SSMS o sqlcmd (usa GO). Si algo falla en las tablas no se crea ninguna; la base sí queda creada.
*/
IF DB_ID('ARCHIVOS') IS NULL
    CREATE DATABASE ARCHIVOS COLLATE Modern_Spanish_100_CI_AS_SC;
GO
ALTER DATABASE ARCHIVOS SET READ_COMMITTED_SNAPSHOT ON;  -- las lecturas no esperan a las escrituras
GO
USE ARCHIVOS;
GO
SET XACT_ABORT ON;
BEGIN TRAN;

CREATE TABLE dbo.archivos (
    id               BIGINT IDENTITY(1,1) CONSTRAINT pk_archivos PRIMARY KEY,
    hash             CHAR(64)       NOT NULL CONSTRAINT uq_archivo_hash UNIQUE,   -- SHA-256 (hex) del archivo guardado
    hash_original    CHAR(64)       NULL,                                         -- SHA-256 de lo subido, si se comprimió
    disco            VARCHAR(30)    NOT NULL,                                     -- disco de Laravel: nas, archivos...
    ruta             NVARCHAR(400)  NOT NULL,                                     -- dentro del disco: 2026/10/ab/{hash}.jpg
    nombre_original  NVARCHAR(255)  NOT NULL,                                     -- nombre con el que se subió la primera vez
    extension        VARCHAR(20)    NULL,
    mime             VARCHAR(150)   NOT NULL,
    tamano           BIGINT         NOT NULL,                                     -- bytes guardados
    tamano_original  BIGINT         NULL,                                         -- bytes subidos, si se comprimió
    ancho            INT            NULL,                                         -- imágenes
    alto             INT            NULL,
    subido_por       BIGINT         NOT NULL,                                     -- GSK.dbo.users.id
    creado_at        DATETIME2(3)   NOT NULL CONSTRAINT df_archivo_creado DEFAULT SYSDATETIME(),
    eliminado_at     DATETIME2(3)   NULL,                                         -- para la limpieza que se defina después
    CONSTRAINT ck_archivo_tamano CHECK (tamano >= 0)
);

CREATE INDEX ix_archivo_hash_original ON dbo.archivos (hash_original) WHERE hash_original IS NOT NULL;
CREATE INDEX ix_archivo_subido ON dbo.archivos (subido_por, creado_at);

CREATE TABLE dbo.accesos (
    id            BIGINT IDENTITY(1,1) CONSTRAINT pk_accesos PRIMARY KEY,
    archivo_id    BIGINT        NOT NULL CONSTRAINT fk_acceso_archivo REFERENCES dbo.archivos (id),
    modulo        VARCHAR(30)   NOT NULL,                                         -- CHAT, NOTAS, KANBAN...
    recurso_tipo  VARCHAR(30)   NOT NULL,                                         -- conversacion, usuario...
    recurso_id    VARCHAR(50)   NOT NULL,
    otorgado_por  BIGINT        NOT NULL,                                         -- GSK.dbo.users.id
    creado_at     DATETIME2(3)  NOT NULL CONSTRAINT df_acceso_creado DEFAULT SYSDATETIME(),
    revocado_at   DATETIME2(3)  NULL,
    revocado_por  BIGINT        NULL
);

-- Un solo acceso vigente por archivo y recurso
CREATE UNIQUE INDEX uq_acceso_vigente ON dbo.accesos (archivo_id, modulo, recurso_tipo, recurso_id) WHERE revocado_at IS NULL;
-- Archivos de un recurso (p. ej. "archivos compartidos" de una conversación)
CREATE INDEX ix_acceso_recurso ON dbo.accesos (modulo, recurso_tipo, recurso_id) INCLUDE (archivo_id) WHERE revocado_at IS NULL;

COMMIT;
GO

/*
    Acceso del usuario de SQL con el que se conecta la aplicación (el mismo de DB_ARCHIVOS_USERNAME).
    Cambia [usuario_app] por el login real y descomenta:

USE ARCHIVOS;
CREATE USER [usuario_app] FOR LOGIN [usuario_app];
ALTER ROLE db_datareader ADD MEMBER [usuario_app];
ALTER ROLE db_datawriter ADD MEMBER [usuario_app];
*/
