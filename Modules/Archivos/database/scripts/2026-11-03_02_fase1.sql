/*
    Archivos · Fase 1: contenido en la base, elementos, carpetas, vínculos y permisos
    (plan en docs/archivos/PLAN.md, decisiones en docs/archivos/DECISIONES.md)

    - El contenido de los archivos pasa a la base: tabla contenidos, en bloques de ~2 MB, en su propio filegroup
      (FG_CONTENIDO) para poder moverlo a otro disco. Un solo respaldo de la base incluye todo.
    - archivos sigue siendo el contenido físico (uno por SHA-256). disco = 'bd' cuando el contenido está en contenidos;
      los registros actuales (disco = 'archivos') siguen en el disco hasta correr el comando de migración.
    - elementos: lo que ve el usuario (nombre, carpeta, dueño). Dos usuarios con el mismo PDF = dos elementos, un archivo.
      modulo NULL = archivo personal del explorador; con módulo (CHAT, ...) es de solo lectura en el explorador.
    - carpetas: árbol de carpetas personales. ruta = ids desde la raíz ('1/5/9/') para sacar contenido, migas y herencia
      de permisos en una consulta; la llena el servicio al crear o mover la carpeta.
    - vinculos: en qué registro de otro módulo se usa un elemento (chat.mensaje / 1520, contexto = conversación 15).
      Quién puede ver el registro lo decide el módulo dueño.
    - permisos: compartir un elemento o carpeta con un usuario o un rol de GSK. Lo compartido en una carpeta se hereda.
    - accesos (modelo anterior del chat) se queda hasta migrar el chat a vínculos; después se elimina.

    Los ids de usuario y rol son GSK.dbo.users.id / GSK.dbo.roles.id. Sin llaves foráneas hacia otras bases.
    Llaves BIGINT IDENTITY; uuid es el identificador que va en las URLs. Fechas en hora local (America/Hermosillo).

    Correr completo en SSMS o sqlcmd (usa GO), sobre una base ARCHIVOS que ya tenga el script 01.
    Parte 1 (filegroup) no puede ir en transacción; es repetible. Parte 2 es todo o nada.
*/
USE ARCHIVOS;
GO

-- ===================== Parte 1: filegroup del contenido =====================
-- El archivo .ndf se crea en la carpeta de datos por omisión de la instancia. Para otro disco, cambiar @ruta.

IF NOT EXISTS (SELECT 1 FROM sys.filegroups WHERE name = 'FG_CONTENIDO')
    ALTER DATABASE ARCHIVOS ADD FILEGROUP FG_CONTENIDO;
GO

IF NOT EXISTS (SELECT 1 FROM sys.database_files WHERE name = 'ARCHIVOS_contenido')
BEGIN
    DECLARE @ruta NVARCHAR(400) = CAST(SERVERPROPERTY('InstanceDefaultDataPath') AS NVARCHAR(400)) + N'ARCHIVOS_contenido.ndf';
    DECLARE @sql NVARCHAR(MAX) = N'ALTER DATABASE ARCHIVOS ADD FILE (NAME = ARCHIVOS_contenido, FILENAME = '
        + N'''' + REPLACE(@ruta, N'''', N'''''') + N''', SIZE = 256MB, FILEGROWTH = 256MB) TO FILEGROUP FG_CONTENIDO;';
    EXEC (@sql);
END
GO

-- ===================== Parte 2: tablas =====================

SET XACT_ABORT ON;
BEGIN TRAN;

-- ---------- archivos (existente): miniatura y bloques ----------

ALTER TABLE dbo.archivos ALTER COLUMN ruta NVARCHAR(400) NULL;                    -- NULL cuando disco = 'bd'
ALTER TABLE dbo.archivos ADD
    bloques       INT     NULL,                                                   -- bloques en contenidos (disco = 'bd')
    miniatura_id  BIGINT  NULL CONSTRAINT fk_archivo_miniatura REFERENCES dbo.archivos (id);   -- versión reducida, si es imagen

-- ---------- contenidos: los bytes, en bloques ----------

CREATE TABLE dbo.contenidos (
    archivo_id  BIGINT          NOT NULL CONSTRAINT fk_contenido_archivo REFERENCES dbo.archivos (id),
    numero      INT             NOT NULL,                                         -- 1, 2, 3... en orden
    datos       VARBINARY(MAX)  NOT NULL,
    CONSTRAINT pk_contenidos PRIMARY KEY (archivo_id, numero),
    CONSTRAINT ck_contenido_numero CHECK (numero >= 1)
) ON FG_CONTENIDO TEXTIMAGE_ON FG_CONTENIDO;

-- Los bytes siempre fuera de la fila: el índice queda chico y listar bloques no lee el contenido
EXEC sp_tableoption 'dbo.contenidos', 'large value types out of row', 1;

-- ---------- carpetas ----------

CREATE TABLE dbo.carpetas (
    id              BIGINT IDENTITY(1,1) CONSTRAINT pk_carpetas PRIMARY KEY,
    uuid            UNIQUEIDENTIFIER  NOT NULL CONSTRAINT df_carpeta_uuid DEFAULT NEWID() CONSTRAINT uq_carpeta_uuid UNIQUE,
    nombre          NVARCHAR(255)     NOT NULL,
    padre_id        BIGINT            NULL CONSTRAINT fk_carpeta_padre REFERENCES dbo.carpetas (id),   -- NULL = raíz del dueño
    ruta            VARCHAR(900)      NULL,                                       -- '1/5/9/' (incluye la propia)
    dueno_id        BIGINT            NOT NULL,                                   -- GSK.dbo.users.id
    creado_at       DATETIME2(3)      NOT NULL CONSTRAINT df_carpeta_creado DEFAULT SYSDATETIME(),
    actualizado_at  DATETIME2(3)      NULL,
    eliminado_at    DATETIME2(3)      NULL,                                       -- papelera
    eliminado_por   BIGINT            NULL
);

-- Sin nombres repetidos en la misma carpeta (ni en la raíz de cada dueño)
CREATE UNIQUE INDEX uq_carpeta_nombre ON dbo.carpetas (padre_id, nombre) WHERE padre_id IS NOT NULL AND eliminado_at IS NULL;
CREATE UNIQUE INDEX uq_carpeta_nombre_raiz ON dbo.carpetas (dueno_id, nombre) WHERE padre_id IS NULL AND eliminado_at IS NULL;
-- Subcarpetas (ruta LIKE '1/5/%') y carpetas de cada dueño
CREATE INDEX ix_carpeta_ruta ON dbo.carpetas (ruta);
CREATE INDEX ix_carpeta_dueno ON dbo.carpetas (dueno_id, padre_id) WHERE eliminado_at IS NULL;

-- ---------- elementos: lo que ve el usuario ----------

CREATE TABLE dbo.elementos (
    id              BIGINT IDENTITY(1,1) CONSTRAINT pk_elementos PRIMARY KEY,
    uuid            UNIQUEIDENTIFIER  NOT NULL CONSTRAINT df_elemento_uuid DEFAULT NEWID() CONSTRAINT uq_elemento_uuid UNIQUE,
    archivo_id      BIGINT            NOT NULL CONSTRAINT fk_elemento_archivo REFERENCES dbo.archivos (id),   -- versión actual
    nombre          NVARCHAR(255)     NOT NULL,                                   -- con extensión, como lo ve el usuario
    extension       VARCHAR(20)       NULL,
    carpeta_id      BIGINT            NULL CONSTRAINT fk_elemento_carpeta REFERENCES dbo.carpetas (id),   -- NULL = raíz
    dueno_id        BIGINT            NOT NULL,                                   -- GSK.dbo.users.id (quien lo subió)
    modulo          VARCHAR(30)       NULL,                                       -- NULL = personal; CHAT, INVENTARIO...
    version         INT               NOT NULL CONSTRAINT df_elemento_version DEFAULT (1),
    creado_at       DATETIME2(3)      NOT NULL CONSTRAINT df_elemento_creado DEFAULT SYSDATETIME(),
    actualizado_at  DATETIME2(3)      NULL,
    eliminado_at    DATETIME2(3)      NULL,                                       -- papelera (solo personales)
    eliminado_por   BIGINT            NULL,
    CONSTRAINT ck_elemento_version CHECK (version >= 1),
    CONSTRAINT ck_elemento_modulo_sin_carpeta CHECK (modulo IS NULL OR carpeta_id IS NULL)   -- los de módulo no van en carpetas
);

-- Sin nombres repetidos en la misma carpeta, solo entre archivos personales (en el chat se repite "foto.jpg")
CREATE UNIQUE INDEX uq_elemento_nombre ON dbo.elementos (carpeta_id, nombre)
    WHERE carpeta_id IS NOT NULL AND modulo IS NULL AND eliminado_at IS NULL;
CREATE UNIQUE INDEX uq_elemento_nombre_raiz ON dbo.elementos (dueno_id, nombre)
    WHERE carpeta_id IS NULL AND modulo IS NULL AND eliminado_at IS NULL;
-- Mis archivos (por carpeta) y archivos de cada módulo
CREATE INDEX ix_elemento_dueno ON dbo.elementos (dueno_id, carpeta_id) INCLUDE (archivo_id, modulo) WHERE eliminado_at IS NULL;
-- Qué elementos usan un archivo físico (purga) y búsqueda por nombre
CREATE INDEX ix_elemento_archivo ON dbo.elementos (archivo_id);
CREATE INDEX ix_elemento_nombre ON dbo.elementos (nombre) INCLUDE (dueno_id, carpeta_id, modulo) WHERE eliminado_at IS NULL;

-- ---------- vínculos con registros de otros módulos ----------

CREATE TABLE dbo.vinculos (
    id             BIGINT IDENTITY(1,1) CONSTRAINT pk_vinculos PRIMARY KEY,
    elemento_id    BIGINT         NOT NULL CONSTRAINT fk_vinculo_elemento REFERENCES dbo.elementos (id),
    tipo           VARCHAR(50)    NOT NULL,                                       -- chat.mensaje, chat.perfil, inventario.asignacion...
    registro_id    VARCHAR(50)    NOT NULL,
    contexto_id    VARCHAR(50)    NULL,                                           -- agrupador: la conversación de un mensaje
    etiqueta       NVARCHAR(100)  NULL,                                           -- "Responsiva firmada"
    vinculado_por  BIGINT         NOT NULL,                                       -- GSK.dbo.users.id
    creado_at      DATETIME2(3)   NOT NULL CONSTRAINT df_vinculo_creado DEFAULT SYSDATETIME(),
    eliminado_at   DATETIME2(3)   NULL,                                           -- el módulo borró su registro
    eliminado_por  BIGINT         NULL
);

-- Un solo vínculo vigente por elemento y registro
CREATE UNIQUE INDEX uq_vinculo_vigente ON dbo.vinculos (elemento_id, tipo, registro_id) WHERE eliminado_at IS NULL;
-- Archivos de un registro (los adjuntos de un mensaje) y de un contexto (los archivos de una conversación)
CREATE INDEX ix_vinculo_registro ON dbo.vinculos (tipo, registro_id) INCLUDE (elemento_id) WHERE eliminado_at IS NULL;
CREATE INDEX ix_vinculo_contexto ON dbo.vinculos (tipo, contexto_id) INCLUDE (elemento_id, registro_id)
    WHERE contexto_id IS NOT NULL AND eliminado_at IS NULL;

-- ---------- permisos: compartir con usuarios o roles ----------

CREATE TABLE dbo.permisos (
    id            BIGINT IDENTITY(1,1) CONSTRAINT pk_permisos PRIMARY KEY,
    elemento_id   BIGINT        NULL CONSTRAINT fk_permiso_elemento REFERENCES dbo.elementos (id),
    carpeta_id    BIGINT        NULL CONSTRAINT fk_permiso_carpeta REFERENCES dbo.carpetas (id),
    usuario_id    BIGINT        NULL,                                             -- GSK.dbo.users.id
    rol_id        BIGINT        NULL,                                             -- GSK.dbo.roles.id
    nivel         VARCHAR(15)   NOT NULL,
    otorgado_por  BIGINT        NOT NULL,
    vence_at      DATETIME2(3)  NULL,
    creado_at     DATETIME2(3)  NOT NULL CONSTRAINT df_permiso_creado DEFAULT SYSDATETIME(),
    revocado_at   DATETIME2(3)  NULL,
    revocado_por  BIGINT        NULL,
    CONSTRAINT ck_permiso_nivel CHECK (nivel IN ('ver', 'editar', 'administrar')),
    -- elemento o carpeta, no ambos; usuario o rol, no ambos
    CONSTRAINT ck_permiso_objeto CHECK ((elemento_id IS NOT NULL AND carpeta_id IS NULL) OR (elemento_id IS NULL AND carpeta_id IS NOT NULL)),
    CONSTRAINT ck_permiso_quien CHECK ((usuario_id IS NOT NULL AND rol_id IS NULL) OR (usuario_id IS NULL AND rol_id IS NOT NULL))
);

-- Compartidos conmigo (directo o por rol) y quién tiene acceso a cada elemento o carpeta
CREATE INDEX ix_permiso_usuario ON dbo.permisos (usuario_id) INCLUDE (elemento_id, carpeta_id, nivel, vence_at)
    WHERE usuario_id IS NOT NULL AND revocado_at IS NULL;
CREATE INDEX ix_permiso_rol ON dbo.permisos (rol_id) INCLUDE (elemento_id, carpeta_id, nivel, vence_at)
    WHERE rol_id IS NOT NULL AND revocado_at IS NULL;
CREATE INDEX ix_permiso_elemento ON dbo.permisos (elemento_id) WHERE elemento_id IS NOT NULL AND revocado_at IS NULL;
CREATE INDEX ix_permiso_carpeta ON dbo.permisos (carpeta_id) WHERE carpeta_id IS NOT NULL AND revocado_at IS NULL;

COMMIT;
GO

/*
    ===================== TDE (pendiente: lo deciden los administradores) =====================
    Cifra la base y sus respaldos en disco. No requiere cambios en GSK. Activarlo antes de guardar contratos reales
    en producción. Al activarlo en cualquier base, SQL Server cifra también tempdb (afecta a toda la instancia).
    RESPALDAR EL CERTIFICADO Y SU LLAVE PRIVADA: sin ellos no se puede restaurar ningún respaldo de ARCHIVOS.

USE master;
CREATE MASTER KEY ENCRYPTION BY PASSWORD = '<contraseña fuerte>';          -- solo si la instancia no tiene una
CREATE CERTIFICATE cert_tde_archivos WITH SUBJECT = 'TDE base ARCHIVOS';
BACKUP CERTIFICATE cert_tde_archivos TO FILE = '<ruta segura>\cert_tde_archivos.cer'
    WITH PRIVATE KEY (FILE = '<ruta segura>\cert_tde_archivos.pvk', ENCRYPTION BY PASSWORD = '<otra contraseña>');

USE ARCHIVOS;
CREATE DATABASE ENCRYPTION KEY WITH ALGORITHM = AES_256 ENCRYPTION BY SERVER CERTIFICATE cert_tde_archivos;
ALTER DATABASE ARCHIVOS SET ENCRYPTION ON;

-- Avance del cifrado (encryption_state 3 = cifrada)
SELECT DB_NAME(database_id) AS base, encryption_state, percent_complete FROM sys.dm_database_encryption_keys;
*/
