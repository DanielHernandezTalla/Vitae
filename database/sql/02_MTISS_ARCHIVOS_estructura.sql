USE [master]
GO
/****** Object:  Database [MTISS_ARCHIVOS]    Script Date: 11/15/2026 11:20:03 AM ******/
IF DB_ID(N'MTISS_ARCHIVOS') IS NOT NULL
BEGIN
    RAISERROR(N'La base MTISS_ARCHIVOS ya existe: este script es solo para crearla desde cero. No se ejecutó nada.', 16, 1);
    SET NOEXEC ON;  -- lo que sigue ya no se ejecuta
END
GO
CREATE DATABASE [MTISS_ARCHIVOS]
GO
-- Filegroup del contenido de los archivos (tabla contenidos), en la carpeta de datos por defecto del servidor
ALTER DATABASE [MTISS_ARCHIVOS] ADD FILEGROUP [FG_CONTENIDO]
GO
DECLARE @ruta NVARCHAR(400) = CAST(SERVERPROPERTY('InstanceDefaultDataPath') AS NVARCHAR(400));
EXEC(N'ALTER DATABASE [MTISS_ARCHIVOS] ADD FILE (NAME = N''MTISS_ARCHIVOS_contenido'', FILENAME = N''' + @ruta + N'MTISS_ARCHIVOS_contenido.ndf'', SIZE = 256MB, FILEGROWTH = 256MB) TO FILEGROUP [FG_CONTENIDO]');
GO
ALTER DATABASE [MTISS_ARCHIVOS] SET COMPATIBILITY_LEVEL = 150
GO
IF (1 = FULLTEXTSERVICEPROPERTY('IsFullTextInstalled'))
begin
EXEC [MTISS_ARCHIVOS].[dbo].[sp_fulltext_database] @action = 'enable'
end
GO
ALTER DATABASE [MTISS_ARCHIVOS] SET ANSI_NULL_DEFAULT OFF 
GO
ALTER DATABASE [MTISS_ARCHIVOS] SET ANSI_NULLS OFF 
GO
ALTER DATABASE [MTISS_ARCHIVOS] SET ANSI_PADDING OFF 
GO
ALTER DATABASE [MTISS_ARCHIVOS] SET ANSI_WARNINGS OFF 
GO
ALTER DATABASE [MTISS_ARCHIVOS] SET ARITHABORT OFF 
GO
ALTER DATABASE [MTISS_ARCHIVOS] SET AUTO_CLOSE OFF 
GO
ALTER DATABASE [MTISS_ARCHIVOS] SET AUTO_SHRINK OFF 
GO
ALTER DATABASE [MTISS_ARCHIVOS] SET AUTO_UPDATE_STATISTICS ON 
GO
ALTER DATABASE [MTISS_ARCHIVOS] SET CURSOR_CLOSE_ON_COMMIT OFF 
GO
ALTER DATABASE [MTISS_ARCHIVOS] SET CURSOR_DEFAULT  GLOBAL 
GO
ALTER DATABASE [MTISS_ARCHIVOS] SET CONCAT_NULL_YIELDS_NULL OFF 
GO
ALTER DATABASE [MTISS_ARCHIVOS] SET NUMERIC_ROUNDABORT OFF 
GO
ALTER DATABASE [MTISS_ARCHIVOS] SET QUOTED_IDENTIFIER OFF 
GO
ALTER DATABASE [MTISS_ARCHIVOS] SET RECURSIVE_TRIGGERS OFF 
GO
ALTER DATABASE [MTISS_ARCHIVOS] SET  ENABLE_BROKER 
GO
ALTER DATABASE [MTISS_ARCHIVOS] SET AUTO_UPDATE_STATISTICS_ASYNC OFF 
GO
ALTER DATABASE [MTISS_ARCHIVOS] SET DATE_CORRELATION_OPTIMIZATION OFF 
GO
ALTER DATABASE [MTISS_ARCHIVOS] SET TRUSTWORTHY OFF 
GO
ALTER DATABASE [MTISS_ARCHIVOS] SET ALLOW_SNAPSHOT_ISOLATION OFF 
GO
ALTER DATABASE [MTISS_ARCHIVOS] SET PARAMETERIZATION SIMPLE 
GO
ALTER DATABASE [MTISS_ARCHIVOS] SET READ_COMMITTED_SNAPSHOT ON 
GO
ALTER DATABASE [MTISS_ARCHIVOS] SET HONOR_BROKER_PRIORITY OFF 
GO
ALTER DATABASE [MTISS_ARCHIVOS] SET RECOVERY FULL 
GO
ALTER DATABASE [MTISS_ARCHIVOS] SET  MULTI_USER 
GO
ALTER DATABASE [MTISS_ARCHIVOS] SET PAGE_VERIFY CHECKSUM  
GO
ALTER DATABASE [MTISS_ARCHIVOS] SET DB_CHAINING OFF 
GO
ALTER DATABASE [MTISS_ARCHIVOS] SET FILESTREAM( NON_TRANSACTED_ACCESS = OFF ) 
GO
ALTER DATABASE [MTISS_ARCHIVOS] SET TARGET_RECOVERY_TIME = 60 SECONDS 
GO
ALTER DATABASE [MTISS_ARCHIVOS] SET DELAYED_DURABILITY = DISABLED 
GO
ALTER DATABASE [MTISS_ARCHIVOS] SET ACCELERATED_DATABASE_RECOVERY = OFF  
GO
ALTER DATABASE [MTISS_ARCHIVOS] SET QUERY_STORE = OFF
GO
USE [MTISS_ARCHIVOS]
GO
/****** Object:  Table [dbo].[accesos]    Script Date: 11/15/2026 11:20:03 AM ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE TABLE [dbo].[accesos](
	[id] [bigint] IDENTITY(1,1) NOT NULL,
	[archivo_id] [bigint] NOT NULL,
	[modulo] [varchar](30) NOT NULL,
	[recurso_tipo] [varchar](30) NOT NULL,
	[recurso_id] [varchar](50) NOT NULL,
	[otorgado_por] [bigint] NOT NULL,
	[creado_at] [datetime2](3) NOT NULL,
	[revocado_at] [datetime2](3) NULL,
	[revocado_por] [bigint] NULL,
 CONSTRAINT [pk_accesos] PRIMARY KEY CLUSTERED 
(
	[id] ASC
)WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, IGNORE_DUP_KEY = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
) ON [PRIMARY]
GO
/****** Object:  Table [dbo].[actividad]    Script Date: 11/15/2026 11:20:03 AM ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE TABLE [dbo].[actividad](
	[id] [bigint] IDENTITY(1,1) NOT NULL,
	[elemento_id] [bigint] NULL,
	[carpeta_id] [bigint] NULL,
	[nombre] [nvarchar](255) NOT NULL,
	[usuario_id] [bigint] NOT NULL,
	[accion] [varchar](20) NOT NULL,
	[modulo] [varchar](30) NULL,
	[detalle] [nvarchar](400) NULL,
	[ip] [varchar](45) NULL,
	[creado_at] [datetime2](3) NOT NULL,
 CONSTRAINT [pk_actividad] PRIMARY KEY CLUSTERED 
(
	[id] ASC
)WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, IGNORE_DUP_KEY = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
) ON [PRIMARY]
GO
/****** Object:  Table [dbo].[archivos]    Script Date: 11/15/2026 11:20:03 AM ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE TABLE [dbo].[archivos](
	[id] [bigint] IDENTITY(1,1) NOT NULL,
	[hash] [char](64) NOT NULL,
	[hash_original] [char](64) NULL,
	[disco] [varchar](30) NOT NULL,
	[ruta] [nvarchar](400) NULL,
	[nombre_original] [nvarchar](255) NOT NULL,
	[extension] [varchar](20) NULL,
	[mime] [varchar](150) NOT NULL,
	[tamano] [bigint] NOT NULL,
	[tamano_original] [bigint] NULL,
	[ancho] [int] NULL,
	[alto] [int] NULL,
	[subido_por] [bigint] NOT NULL,
	[creado_at] [datetime2](3) NOT NULL,
	[eliminado_at] [datetime2](3) NULL,
	[bloques] [int] NULL,
	[miniatura_id] [bigint] NULL,
 CONSTRAINT [pk_archivos] PRIMARY KEY CLUSTERED 
(
	[id] ASC
)WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, IGNORE_DUP_KEY = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY],
 CONSTRAINT [uq_archivo_hash] UNIQUE NONCLUSTERED 
(
	[hash] ASC
)WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, IGNORE_DUP_KEY = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
) ON [PRIMARY]
GO
/****** Object:  Table [dbo].[carpetas]    Script Date: 11/15/2026 11:20:03 AM ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE TABLE [dbo].[carpetas](
	[id] [bigint] IDENTITY(1,1) NOT NULL,
	[uuid] [uniqueidentifier] NOT NULL,
	[nombre] [nvarchar](255) NOT NULL,
	[padre_id] [bigint] NULL,
	[ruta] [varchar](900) NULL,
	[dueno_id] [bigint] NOT NULL,
	[creado_at] [datetime2](3) NOT NULL,
	[actualizado_at] [datetime2](3) NULL,
	[eliminado_at] [datetime2](3) NULL,
	[eliminado_por] [bigint] NULL,
 CONSTRAINT [pk_carpetas] PRIMARY KEY CLUSTERED 
(
	[id] ASC
)WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, IGNORE_DUP_KEY = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY],
 CONSTRAINT [uq_carpeta_uuid] UNIQUE NONCLUSTERED 
(
	[uuid] ASC
)WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, IGNORE_DUP_KEY = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
) ON [PRIMARY]
GO
/****** Object:  Table [dbo].[contenidos]    Script Date: 11/15/2026 11:20:03 AM ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE TABLE [dbo].[contenidos](
	[archivo_id] [bigint] NOT NULL,
	[numero] [int] NOT NULL,
	[datos] [varbinary](max) NOT NULL,
 CONSTRAINT [pk_contenidos] PRIMARY KEY CLUSTERED 
(
	[archivo_id] ASC,
	[numero] ASC
)WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, IGNORE_DUP_KEY = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [FG_CONTENIDO]
) ON [FG_CONTENIDO] TEXTIMAGE_ON [FG_CONTENIDO]
GO
/****** Object:  Table [dbo].[cuotas]    Script Date: 11/15/2026 11:20:03 AM ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE TABLE [dbo].[cuotas](
	[id] [bigint] IDENTITY(1,1) NOT NULL,
	[ambito] [varchar](10) NOT NULL,
	[ambito_id] [varchar](50) NULL,
	[limite_bytes] [bigint] NULL,
	[modo] [varchar](10) NOT NULL,
	[actualizado_por] [bigint] NULL,
	[actualizado_at] [datetime2](3) NOT NULL,
 CONSTRAINT [pk_cuotas] PRIMARY KEY CLUSTERED 
(
	[id] ASC
)WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, IGNORE_DUP_KEY = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
) ON [PRIMARY]
GO
/****** Object:  Table [dbo].[elementos]    Script Date: 11/15/2026 11:20:03 AM ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE TABLE [dbo].[elementos](
	[id] [bigint] IDENTITY(1,1) NOT NULL,
	[uuid] [uniqueidentifier] NOT NULL,
	[archivo_id] [bigint] NOT NULL,
	[nombre] [nvarchar](255) NOT NULL,
	[extension] [varchar](20) NULL,
	[carpeta_id] [bigint] NULL,
	[dueno_id] [bigint] NOT NULL,
	[modulo] [varchar](30) NULL,
	[version] [int] NOT NULL,
	[creado_at] [datetime2](3) NOT NULL,
	[actualizado_at] [datetime2](3) NULL,
	[eliminado_at] [datetime2](3) NULL,
	[eliminado_por] [bigint] NULL,
 CONSTRAINT [pk_elementos] PRIMARY KEY CLUSTERED 
(
	[id] ASC
)WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, IGNORE_DUP_KEY = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY],
 CONSTRAINT [uq_elemento_uuid] UNIQUE NONCLUSTERED 
(
	[uuid] ASC
)WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, IGNORE_DUP_KEY = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
) ON [PRIMARY]
GO
/****** Object:  Table [dbo].[permisos]    Script Date: 11/15/2026 11:20:03 AM ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE TABLE [dbo].[permisos](
	[id] [bigint] IDENTITY(1,1) NOT NULL,
	[elemento_id] [bigint] NULL,
	[carpeta_id] [bigint] NULL,
	[usuario_id] [bigint] NULL,
	[rol_id] [bigint] NULL,
	[nivel] [varchar](15) NOT NULL,
	[otorgado_por] [bigint] NOT NULL,
	[vence_at] [datetime2](3) NULL,
	[creado_at] [datetime2](3) NOT NULL,
	[revocado_at] [datetime2](3) NULL,
	[revocado_por] [bigint] NULL,
 CONSTRAINT [pk_permisos] PRIMARY KEY CLUSTERED 
(
	[id] ASC
)WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, IGNORE_DUP_KEY = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
) ON [PRIMARY]
GO
/****** Object:  Table [dbo].[versiones]    Script Date: 11/15/2026 11:20:03 AM ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE TABLE [dbo].[versiones](
	[id] [bigint] IDENTITY(1,1) NOT NULL,
	[elemento_id] [bigint] NOT NULL,
	[archivo_id] [bigint] NOT NULL,
	[numero] [int] NOT NULL,
	[nombre] [nvarchar](255) NOT NULL,
	[subido_por] [bigint] NOT NULL,
	[creado_at] [datetime2](3) NOT NULL,
 CONSTRAINT [pk_versiones] PRIMARY KEY CLUSTERED 
(
	[id] ASC
)WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, IGNORE_DUP_KEY = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY],
 CONSTRAINT [uq_version_numero] UNIQUE NONCLUSTERED 
(
	[elemento_id] ASC,
	[numero] ASC
)WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, IGNORE_DUP_KEY = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
) ON [PRIMARY]
GO
/****** Object:  Table [dbo].[vinculos]    Script Date: 11/15/2026 11:20:03 AM ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE TABLE [dbo].[vinculos](
	[id] [bigint] IDENTITY(1,1) NOT NULL,
	[elemento_id] [bigint] NOT NULL,
	[tipo] [varchar](50) NOT NULL,
	[registro_id] [varchar](50) NOT NULL,
	[contexto_id] [varchar](50) NULL,
	[etiqueta] [nvarchar](100) NULL,
	[vinculado_por] [bigint] NOT NULL,
	[creado_at] [datetime2](3) NOT NULL,
	[eliminado_at] [datetime2](3) NULL,
	[eliminado_por] [bigint] NULL,
 CONSTRAINT [pk_vinculos] PRIMARY KEY CLUSTERED 
(
	[id] ASC
)WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, IGNORE_DUP_KEY = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
) ON [PRIMARY]
GO
SET ANSI_PADDING ON
GO
/****** Object:  Index [ix_acceso_recurso]    Script Date: 11/15/2026 11:20:03 AM ******/
CREATE NONCLUSTERED INDEX [ix_acceso_recurso] ON [dbo].[accesos]
(
	[modulo] ASC,
	[recurso_tipo] ASC,
	[recurso_id] ASC
)
INCLUDE([archivo_id]) 
WHERE ([revocado_at] IS NULL)
WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, SORT_IN_TEMPDB = OFF, DROP_EXISTING = OFF, ONLINE = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
GO
SET ANSI_PADDING ON
GO
/****** Object:  Index [uq_acceso_vigente]    Script Date: 11/15/2026 11:20:03 AM ******/
CREATE UNIQUE NONCLUSTERED INDEX [uq_acceso_vigente] ON [dbo].[accesos]
(
	[archivo_id] ASC,
	[modulo] ASC,
	[recurso_tipo] ASC,
	[recurso_id] ASC
)
WHERE ([revocado_at] IS NULL)
WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, SORT_IN_TEMPDB = OFF, IGNORE_DUP_KEY = OFF, DROP_EXISTING = OFF, ONLINE = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
GO
/****** Object:  Index [ix_actividad_elemento]    Script Date: 11/15/2026 11:20:03 AM ******/
CREATE NONCLUSTERED INDEX [ix_actividad_elemento] ON [dbo].[actividad]
(
	[elemento_id] ASC,
	[creado_at] ASC
)
WHERE ([elemento_id] IS NOT NULL)
WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, SORT_IN_TEMPDB = OFF, DROP_EXISTING = OFF, ONLINE = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
GO
/****** Object:  Index [ix_actividad_fecha]    Script Date: 11/15/2026 11:20:03 AM ******/
CREATE NONCLUSTERED INDEX [ix_actividad_fecha] ON [dbo].[actividad]
(
	[creado_at] ASC
)WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, SORT_IN_TEMPDB = OFF, DROP_EXISTING = OFF, ONLINE = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
GO
/****** Object:  Index [ix_actividad_usuario]    Script Date: 11/15/2026 11:20:03 AM ******/
CREATE NONCLUSTERED INDEX [ix_actividad_usuario] ON [dbo].[actividad]
(
	[usuario_id] ASC,
	[creado_at] ASC
)WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, SORT_IN_TEMPDB = OFF, DROP_EXISTING = OFF, ONLINE = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
GO
SET ANSI_PADDING ON
GO
/****** Object:  Index [ix_archivo_hash_original]    Script Date: 11/15/2026 11:20:03 AM ******/
CREATE NONCLUSTERED INDEX [ix_archivo_hash_original] ON [dbo].[archivos]
(
	[hash_original] ASC
)
WHERE ([hash_original] IS NOT NULL)
WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, SORT_IN_TEMPDB = OFF, DROP_EXISTING = OFF, ONLINE = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
GO
/****** Object:  Index [ix_archivo_subido]    Script Date: 11/15/2026 11:20:03 AM ******/
CREATE NONCLUSTERED INDEX [ix_archivo_subido] ON [dbo].[archivos]
(
	[subido_por] ASC,
	[creado_at] ASC
)WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, SORT_IN_TEMPDB = OFF, DROP_EXISTING = OFF, ONLINE = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
GO
/****** Object:  Index [ix_carpeta_dueno]    Script Date: 11/15/2026 11:20:03 AM ******/
CREATE NONCLUSTERED INDEX [ix_carpeta_dueno] ON [dbo].[carpetas]
(
	[dueno_id] ASC,
	[padre_id] ASC
)
WHERE ([eliminado_at] IS NULL)
WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, SORT_IN_TEMPDB = OFF, DROP_EXISTING = OFF, ONLINE = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
GO
SET ANSI_PADDING ON
GO
/****** Object:  Index [ix_carpeta_ruta]    Script Date: 11/15/2026 11:20:03 AM ******/
CREATE NONCLUSTERED INDEX [ix_carpeta_ruta] ON [dbo].[carpetas]
(
	[ruta] ASC
)WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, SORT_IN_TEMPDB = OFF, DROP_EXISTING = OFF, ONLINE = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
GO
SET ANSI_PADDING ON
GO
/****** Object:  Index [uq_carpeta_nombre]    Script Date: 11/15/2026 11:20:03 AM ******/
CREATE UNIQUE NONCLUSTERED INDEX [uq_carpeta_nombre] ON [dbo].[carpetas]
(
	[padre_id] ASC,
	[nombre] ASC
)
WHERE ([padre_id] IS NOT NULL AND [eliminado_at] IS NULL)
WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, SORT_IN_TEMPDB = OFF, IGNORE_DUP_KEY = OFF, DROP_EXISTING = OFF, ONLINE = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
GO
SET ANSI_PADDING ON
GO
/****** Object:  Index [uq_carpeta_nombre_raiz]    Script Date: 11/15/2026 11:20:03 AM ******/
CREATE UNIQUE NONCLUSTERED INDEX [uq_carpeta_nombre_raiz] ON [dbo].[carpetas]
(
	[dueno_id] ASC,
	[nombre] ASC
)
WHERE ([padre_id] IS NULL AND [eliminado_at] IS NULL)
WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, SORT_IN_TEMPDB = OFF, IGNORE_DUP_KEY = OFF, DROP_EXISTING = OFF, ONLINE = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
GO
SET ANSI_PADDING ON
GO
/****** Object:  Index [uq_cuota]    Script Date: 11/15/2026 11:20:03 AM ******/
CREATE UNIQUE NONCLUSTERED INDEX [uq_cuota] ON [dbo].[cuotas]
(
	[ambito] ASC,
	[ambito_id] ASC
)
WHERE ([ambito_id] IS NOT NULL)
WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, SORT_IN_TEMPDB = OFF, IGNORE_DUP_KEY = OFF, DROP_EXISTING = OFF, ONLINE = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
GO
SET ANSI_PADDING ON
GO
/****** Object:  Index [uq_cuota_general]    Script Date: 11/15/2026 11:20:03 AM ******/
CREATE UNIQUE NONCLUSTERED INDEX [uq_cuota_general] ON [dbo].[cuotas]
(
	[ambito] ASC
)
WHERE ([ambito_id] IS NULL)
WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, SORT_IN_TEMPDB = OFF, IGNORE_DUP_KEY = OFF, DROP_EXISTING = OFF, ONLINE = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
GO
/****** Object:  Index [ix_elemento_archivo]    Script Date: 11/15/2026 11:20:03 AM ******/
CREATE NONCLUSTERED INDEX [ix_elemento_archivo] ON [dbo].[elementos]
(
	[archivo_id] ASC
)WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, SORT_IN_TEMPDB = OFF, DROP_EXISTING = OFF, ONLINE = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
GO
/****** Object:  Index [ix_elemento_dueno]    Script Date: 11/15/2026 11:20:03 AM ******/
CREATE NONCLUSTERED INDEX [ix_elemento_dueno] ON [dbo].[elementos]
(
	[dueno_id] ASC,
	[carpeta_id] ASC
)
INCLUDE([archivo_id],[modulo]) 
WHERE ([eliminado_at] IS NULL)
WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, SORT_IN_TEMPDB = OFF, DROP_EXISTING = OFF, ONLINE = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
GO
SET ANSI_PADDING ON
GO
/****** Object:  Index [ix_elemento_nombre]    Script Date: 11/15/2026 11:20:03 AM ******/
CREATE NONCLUSTERED INDEX [ix_elemento_nombre] ON [dbo].[elementos]
(
	[nombre] ASC
)
INCLUDE([dueno_id],[carpeta_id],[modulo]) 
WHERE ([eliminado_at] IS NULL)
WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, SORT_IN_TEMPDB = OFF, DROP_EXISTING = OFF, ONLINE = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
GO
SET ANSI_PADDING ON
GO
/****** Object:  Index [uq_elemento_nombre]    Script Date: 11/15/2026 11:20:03 AM ******/
CREATE UNIQUE NONCLUSTERED INDEX [uq_elemento_nombre] ON [dbo].[elementos]
(
	[carpeta_id] ASC,
	[nombre] ASC
)
WHERE ([carpeta_id] IS NOT NULL AND [modulo] IS NULL AND [eliminado_at] IS NULL)
WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, SORT_IN_TEMPDB = OFF, IGNORE_DUP_KEY = OFF, DROP_EXISTING = OFF, ONLINE = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
GO
SET ANSI_PADDING ON
GO
/****** Object:  Index [uq_elemento_nombre_raiz]    Script Date: 11/15/2026 11:20:03 AM ******/
CREATE UNIQUE NONCLUSTERED INDEX [uq_elemento_nombre_raiz] ON [dbo].[elementos]
(
	[dueno_id] ASC,
	[nombre] ASC
)
WHERE ([carpeta_id] IS NULL AND [modulo] IS NULL AND [eliminado_at] IS NULL)
WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, SORT_IN_TEMPDB = OFF, IGNORE_DUP_KEY = OFF, DROP_EXISTING = OFF, ONLINE = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
GO
/****** Object:  Index [ix_permiso_carpeta]    Script Date: 11/15/2026 11:20:03 AM ******/
CREATE NONCLUSTERED INDEX [ix_permiso_carpeta] ON [dbo].[permisos]
(
	[carpeta_id] ASC
)
WHERE ([carpeta_id] IS NOT NULL AND [revocado_at] IS NULL)
WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, SORT_IN_TEMPDB = OFF, DROP_EXISTING = OFF, ONLINE = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
GO
/****** Object:  Index [ix_permiso_elemento]    Script Date: 11/15/2026 11:20:03 AM ******/
CREATE NONCLUSTERED INDEX [ix_permiso_elemento] ON [dbo].[permisos]
(
	[elemento_id] ASC
)
WHERE ([elemento_id] IS NOT NULL AND [revocado_at] IS NULL)
WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, SORT_IN_TEMPDB = OFF, DROP_EXISTING = OFF, ONLINE = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
GO
/****** Object:  Index [ix_permiso_rol]    Script Date: 11/15/2026 11:20:03 AM ******/
CREATE NONCLUSTERED INDEX [ix_permiso_rol] ON [dbo].[permisos]
(
	[rol_id] ASC
)
INCLUDE([elemento_id],[carpeta_id],[nivel],[vence_at]) 
WHERE ([rol_id] IS NOT NULL AND [revocado_at] IS NULL)
WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, SORT_IN_TEMPDB = OFF, DROP_EXISTING = OFF, ONLINE = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
GO
/****** Object:  Index [ix_permiso_usuario]    Script Date: 11/15/2026 11:20:03 AM ******/
CREATE NONCLUSTERED INDEX [ix_permiso_usuario] ON [dbo].[permisos]
(
	[usuario_id] ASC
)
INCLUDE([elemento_id],[carpeta_id],[nivel],[vence_at]) 
WHERE ([usuario_id] IS NOT NULL AND [revocado_at] IS NULL)
WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, SORT_IN_TEMPDB = OFF, DROP_EXISTING = OFF, ONLINE = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
GO
/****** Object:  Index [ix_version_archivo]    Script Date: 11/15/2026 11:20:03 AM ******/
CREATE NONCLUSTERED INDEX [ix_version_archivo] ON [dbo].[versiones]
(
	[archivo_id] ASC
)WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, SORT_IN_TEMPDB = OFF, DROP_EXISTING = OFF, ONLINE = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
GO
SET ANSI_PADDING ON
GO
/****** Object:  Index [ix_vinculo_contexto]    Script Date: 11/15/2026 11:20:03 AM ******/
CREATE NONCLUSTERED INDEX [ix_vinculo_contexto] ON [dbo].[vinculos]
(
	[tipo] ASC,
	[contexto_id] ASC
)
INCLUDE([elemento_id],[registro_id]) 
WHERE ([contexto_id] IS NOT NULL AND [eliminado_at] IS NULL)
WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, SORT_IN_TEMPDB = OFF, DROP_EXISTING = OFF, ONLINE = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
GO
SET ANSI_PADDING ON
GO
/****** Object:  Index [ix_vinculo_registro]    Script Date: 11/15/2026 11:20:03 AM ******/
CREATE NONCLUSTERED INDEX [ix_vinculo_registro] ON [dbo].[vinculos]
(
	[tipo] ASC,
	[registro_id] ASC
)
INCLUDE([elemento_id]) 
WHERE ([eliminado_at] IS NULL)
WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, SORT_IN_TEMPDB = OFF, DROP_EXISTING = OFF, ONLINE = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
GO
SET ANSI_PADDING ON
GO
/****** Object:  Index [uq_vinculo_vigente]    Script Date: 11/15/2026 11:20:03 AM ******/
CREATE UNIQUE NONCLUSTERED INDEX [uq_vinculo_vigente] ON [dbo].[vinculos]
(
	[elemento_id] ASC,
	[tipo] ASC,
	[registro_id] ASC
)
WHERE ([eliminado_at] IS NULL)
WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, SORT_IN_TEMPDB = OFF, IGNORE_DUP_KEY = OFF, DROP_EXISTING = OFF, ONLINE = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
GO
ALTER TABLE [dbo].[accesos] ADD  CONSTRAINT [df_acceso_creado]  DEFAULT (sysdatetime()) FOR [creado_at]
GO
ALTER TABLE [dbo].[actividad] ADD  CONSTRAINT [df_actividad_creado]  DEFAULT (sysdatetime()) FOR [creado_at]
GO
ALTER TABLE [dbo].[archivos] ADD  CONSTRAINT [df_archivo_creado]  DEFAULT (sysdatetime()) FOR [creado_at]
GO
ALTER TABLE [dbo].[carpetas] ADD  CONSTRAINT [df_carpeta_uuid]  DEFAULT (newid()) FOR [uuid]
GO
ALTER TABLE [dbo].[carpetas] ADD  CONSTRAINT [df_carpeta_creado]  DEFAULT (sysdatetime()) FOR [creado_at]
GO
ALTER TABLE [dbo].[cuotas] ADD  CONSTRAINT [df_cuota_modo]  DEFAULT ('bloqueo') FOR [modo]
GO
ALTER TABLE [dbo].[cuotas] ADD  CONSTRAINT [df_cuota_actualizado]  DEFAULT (sysdatetime()) FOR [actualizado_at]
GO
ALTER TABLE [dbo].[elementos] ADD  CONSTRAINT [df_elemento_uuid]  DEFAULT (newid()) FOR [uuid]
GO
ALTER TABLE [dbo].[elementos] ADD  CONSTRAINT [df_elemento_version]  DEFAULT ((1)) FOR [version]
GO
ALTER TABLE [dbo].[elementos] ADD  CONSTRAINT [df_elemento_creado]  DEFAULT (sysdatetime()) FOR [creado_at]
GO
ALTER TABLE [dbo].[permisos] ADD  CONSTRAINT [df_permiso_creado]  DEFAULT (sysdatetime()) FOR [creado_at]
GO
ALTER TABLE [dbo].[versiones] ADD  CONSTRAINT [df_version_creado]  DEFAULT (sysdatetime()) FOR [creado_at]
GO
ALTER TABLE [dbo].[vinculos] ADD  CONSTRAINT [df_vinculo_creado]  DEFAULT (sysdatetime()) FOR [creado_at]
GO
ALTER TABLE [dbo].[accesos]  WITH CHECK ADD  CONSTRAINT [fk_acceso_archivo] FOREIGN KEY([archivo_id])
REFERENCES [dbo].[archivos] ([id])
GO
ALTER TABLE [dbo].[accesos] CHECK CONSTRAINT [fk_acceso_archivo]
GO
ALTER TABLE [dbo].[archivos]  WITH CHECK ADD  CONSTRAINT [fk_archivo_miniatura] FOREIGN KEY([miniatura_id])
REFERENCES [dbo].[archivos] ([id])
GO
ALTER TABLE [dbo].[archivos] CHECK CONSTRAINT [fk_archivo_miniatura]
GO
ALTER TABLE [dbo].[carpetas]  WITH CHECK ADD  CONSTRAINT [fk_carpeta_padre] FOREIGN KEY([padre_id])
REFERENCES [dbo].[carpetas] ([id])
GO
ALTER TABLE [dbo].[carpetas] CHECK CONSTRAINT [fk_carpeta_padre]
GO
ALTER TABLE [dbo].[contenidos]  WITH CHECK ADD  CONSTRAINT [fk_contenido_archivo] FOREIGN KEY([archivo_id])
REFERENCES [dbo].[archivos] ([id])
GO
ALTER TABLE [dbo].[contenidos] CHECK CONSTRAINT [fk_contenido_archivo]
GO
ALTER TABLE [dbo].[elementos]  WITH CHECK ADD  CONSTRAINT [fk_elemento_archivo] FOREIGN KEY([archivo_id])
REFERENCES [dbo].[archivos] ([id])
GO
ALTER TABLE [dbo].[elementos] CHECK CONSTRAINT [fk_elemento_archivo]
GO
ALTER TABLE [dbo].[elementos]  WITH CHECK ADD  CONSTRAINT [fk_elemento_carpeta] FOREIGN KEY([carpeta_id])
REFERENCES [dbo].[carpetas] ([id])
GO
ALTER TABLE [dbo].[elementos] CHECK CONSTRAINT [fk_elemento_carpeta]
GO
ALTER TABLE [dbo].[permisos]  WITH CHECK ADD  CONSTRAINT [fk_permiso_carpeta] FOREIGN KEY([carpeta_id])
REFERENCES [dbo].[carpetas] ([id])
GO
ALTER TABLE [dbo].[permisos] CHECK CONSTRAINT [fk_permiso_carpeta]
GO
ALTER TABLE [dbo].[permisos]  WITH CHECK ADD  CONSTRAINT [fk_permiso_elemento] FOREIGN KEY([elemento_id])
REFERENCES [dbo].[elementos] ([id])
GO
ALTER TABLE [dbo].[permisos] CHECK CONSTRAINT [fk_permiso_elemento]
GO
ALTER TABLE [dbo].[versiones]  WITH CHECK ADD  CONSTRAINT [fk_version_archivo] FOREIGN KEY([archivo_id])
REFERENCES [dbo].[archivos] ([id])
GO
ALTER TABLE [dbo].[versiones] CHECK CONSTRAINT [fk_version_archivo]
GO
ALTER TABLE [dbo].[versiones]  WITH CHECK ADD  CONSTRAINT [fk_version_elemento] FOREIGN KEY([elemento_id])
REFERENCES [dbo].[elementos] ([id])
GO
ALTER TABLE [dbo].[versiones] CHECK CONSTRAINT [fk_version_elemento]
GO
ALTER TABLE [dbo].[vinculos]  WITH CHECK ADD  CONSTRAINT [fk_vinculo_elemento] FOREIGN KEY([elemento_id])
REFERENCES [dbo].[elementos] ([id])
GO
ALTER TABLE [dbo].[vinculos] CHECK CONSTRAINT [fk_vinculo_elemento]
GO
ALTER TABLE [dbo].[actividad]  WITH CHECK ADD  CONSTRAINT [ck_actividad_accion] CHECK  (([accion]='crear_carpeta' OR [accion]='version' OR [accion]='restaurar' OR [accion]='borrar' OR [accion]='dejar_compartir' OR [accion]='compartir' OR [accion]='mover' OR [accion]='renombrar' OR [accion]='subir' OR [accion]='descargar' OR [accion]='ver'))
GO
ALTER TABLE [dbo].[actividad] CHECK CONSTRAINT [ck_actividad_accion]
GO
ALTER TABLE [dbo].[archivos]  WITH CHECK ADD  CONSTRAINT [ck_archivo_tamano] CHECK  (([tamano]>=(0)))
GO
ALTER TABLE [dbo].[archivos] CHECK CONSTRAINT [ck_archivo_tamano]
GO
ALTER TABLE [dbo].[contenidos]  WITH CHECK ADD  CONSTRAINT [ck_contenido_numero] CHECK  (([numero]>=(1)))
GO
ALTER TABLE [dbo].[contenidos] CHECK CONSTRAINT [ck_contenido_numero]
GO
ALTER TABLE [dbo].[cuotas]  WITH CHECK ADD  CONSTRAINT [ck_cuota_ambito] CHECK  (([ambito]='modulo' OR [ambito]='usuario' OR [ambito]='rol' OR [ambito]='general'))
GO
ALTER TABLE [dbo].[cuotas] CHECK CONSTRAINT [ck_cuota_ambito]
GO
ALTER TABLE [dbo].[cuotas]  WITH CHECK ADD  CONSTRAINT [ck_cuota_ambito_id] CHECK  (([ambito]='general' AND [ambito_id] IS NULL OR [ambito]<>'general' AND [ambito_id] IS NOT NULL))
GO
ALTER TABLE [dbo].[cuotas] CHECK CONSTRAINT [ck_cuota_ambito_id]
GO
ALTER TABLE [dbo].[cuotas]  WITH CHECK ADD  CONSTRAINT [ck_cuota_limite] CHECK  (([limite_bytes] IS NULL OR [limite_bytes]>=(0)))
GO
ALTER TABLE [dbo].[cuotas] CHECK CONSTRAINT [ck_cuota_limite]
GO
ALTER TABLE [dbo].[cuotas]  WITH CHECK ADD  CONSTRAINT [ck_cuota_modo] CHECK  (([modo]='aviso' OR [modo]='bloqueo'))
GO
ALTER TABLE [dbo].[cuotas] CHECK CONSTRAINT [ck_cuota_modo]
GO
ALTER TABLE [dbo].[elementos]  WITH CHECK ADD  CONSTRAINT [ck_elemento_modulo_sin_carpeta] CHECK  (([modulo] IS NULL OR [carpeta_id] IS NULL))
GO
ALTER TABLE [dbo].[elementos] CHECK CONSTRAINT [ck_elemento_modulo_sin_carpeta]
GO
ALTER TABLE [dbo].[elementos]  WITH CHECK ADD  CONSTRAINT [ck_elemento_version] CHECK  (([version]>=(1)))
GO
ALTER TABLE [dbo].[elementos] CHECK CONSTRAINT [ck_elemento_version]
GO
ALTER TABLE [dbo].[permisos]  WITH CHECK ADD  CONSTRAINT [ck_permiso_nivel] CHECK  (([nivel]='administrar' OR [nivel]='editar' OR [nivel]='ver'))
GO
ALTER TABLE [dbo].[permisos] CHECK CONSTRAINT [ck_permiso_nivel]
GO
ALTER TABLE [dbo].[permisos]  WITH CHECK ADD  CONSTRAINT [ck_permiso_objeto] CHECK  (([elemento_id] IS NOT NULL AND [carpeta_id] IS NULL OR [elemento_id] IS NULL AND [carpeta_id] IS NOT NULL))
GO
ALTER TABLE [dbo].[permisos] CHECK CONSTRAINT [ck_permiso_objeto]
GO
ALTER TABLE [dbo].[permisos]  WITH CHECK ADD  CONSTRAINT [ck_permiso_quien] CHECK  (([usuario_id] IS NOT NULL AND [rol_id] IS NULL OR [usuario_id] IS NULL AND [rol_id] IS NOT NULL))
GO
ALTER TABLE [dbo].[permisos] CHECK CONSTRAINT [ck_permiso_quien]
GO
USE [master]
GO
ALTER DATABASE [MTISS_ARCHIVOS] SET  READ_WRITE 
GO
SET NOEXEC OFF
GO
