USE [master]
GO
/****** Object:  Database [MTISS_NOTAS]    Script Date: 11/15/2026 11:21:47 AM ******/
IF DB_ID(N'MTISS_NOTAS') IS NOT NULL
BEGIN
    RAISERROR(N'La base MTISS_NOTAS ya existe: este script es solo para crearla desde cero. No se ejecutó nada.', 16, 1);
    SET NOEXEC ON;  -- lo que sigue ya no se ejecuta
END
GO
CREATE DATABASE [MTISS_NOTAS]
GO
ALTER DATABASE [MTISS_NOTAS] SET COMPATIBILITY_LEVEL = 150
GO
IF (1 = FULLTEXTSERVICEPROPERTY('IsFullTextInstalled'))
begin
EXEC [MTISS_NOTAS].[dbo].[sp_fulltext_database] @action = 'enable'
end
GO
ALTER DATABASE [MTISS_NOTAS] SET ANSI_NULL_DEFAULT OFF 
GO
ALTER DATABASE [MTISS_NOTAS] SET ANSI_NULLS OFF 
GO
ALTER DATABASE [MTISS_NOTAS] SET ANSI_PADDING OFF 
GO
ALTER DATABASE [MTISS_NOTAS] SET ANSI_WARNINGS OFF 
GO
ALTER DATABASE [MTISS_NOTAS] SET ARITHABORT OFF 
GO
ALTER DATABASE [MTISS_NOTAS] SET AUTO_CLOSE OFF 
GO
ALTER DATABASE [MTISS_NOTAS] SET AUTO_SHRINK OFF 
GO
ALTER DATABASE [MTISS_NOTAS] SET AUTO_UPDATE_STATISTICS ON 
GO
ALTER DATABASE [MTISS_NOTAS] SET CURSOR_CLOSE_ON_COMMIT OFF 
GO
ALTER DATABASE [MTISS_NOTAS] SET CURSOR_DEFAULT  GLOBAL 
GO
ALTER DATABASE [MTISS_NOTAS] SET CONCAT_NULL_YIELDS_NULL OFF 
GO
ALTER DATABASE [MTISS_NOTAS] SET NUMERIC_ROUNDABORT OFF 
GO
ALTER DATABASE [MTISS_NOTAS] SET QUOTED_IDENTIFIER OFF 
GO
ALTER DATABASE [MTISS_NOTAS] SET RECURSIVE_TRIGGERS OFF 
GO
ALTER DATABASE [MTISS_NOTAS] SET  ENABLE_BROKER 
GO
ALTER DATABASE [MTISS_NOTAS] SET AUTO_UPDATE_STATISTICS_ASYNC OFF 
GO
ALTER DATABASE [MTISS_NOTAS] SET DATE_CORRELATION_OPTIMIZATION OFF 
GO
ALTER DATABASE [MTISS_NOTAS] SET TRUSTWORTHY OFF 
GO
ALTER DATABASE [MTISS_NOTAS] SET ALLOW_SNAPSHOT_ISOLATION OFF 
GO
ALTER DATABASE [MTISS_NOTAS] SET PARAMETERIZATION SIMPLE 
GO
ALTER DATABASE [MTISS_NOTAS] SET READ_COMMITTED_SNAPSHOT ON 
GO
ALTER DATABASE [MTISS_NOTAS] SET HONOR_BROKER_PRIORITY OFF 
GO
ALTER DATABASE [MTISS_NOTAS] SET RECOVERY FULL 
GO
ALTER DATABASE [MTISS_NOTAS] SET  MULTI_USER 
GO
ALTER DATABASE [MTISS_NOTAS] SET PAGE_VERIFY CHECKSUM  
GO
ALTER DATABASE [MTISS_NOTAS] SET DB_CHAINING OFF 
GO
ALTER DATABASE [MTISS_NOTAS] SET FILESTREAM( NON_TRANSACTED_ACCESS = OFF ) 
GO
ALTER DATABASE [MTISS_NOTAS] SET TARGET_RECOVERY_TIME = 60 SECONDS 
GO
ALTER DATABASE [MTISS_NOTAS] SET DELAYED_DURABILITY = DISABLED 
GO
ALTER DATABASE [MTISS_NOTAS] SET ACCELERATED_DATABASE_RECOVERY = OFF  
GO
ALTER DATABASE [MTISS_NOTAS] SET QUERY_STORE = OFF
GO
USE [MTISS_NOTAS]
GO
/****** Object:  Table [dbo].[accesos]    Script Date: 11/15/2026 11:21:48 AM ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE TABLE [dbo].[accesos](
	[id] [bigint] IDENTITY(1,1) NOT NULL,
	[nota_id] [bigint] NOT NULL,
	[usuario_id] [bigint] NOT NULL,
	[nivel] [varchar](10) NOT NULL,
	[fijada] [bit] NOT NULL,
	[archivada] [bit] NOT NULL,
	[orden] [int] NOT NULL,
	[otorgado_por] [bigint] NULL,
	[creado_at] [datetime2](3) NOT NULL,
	[carpeta_id] [bigint] NULL,
 CONSTRAINT [pk_accesos] PRIMARY KEY CLUSTERED 
(
	[id] ASC
)WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, IGNORE_DUP_KEY = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY],
 CONSTRAINT [uq_acceso_nota_usuario] UNIQUE NONCLUSTERED 
(
	[nota_id] ASC,
	[usuario_id] ASC
)WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, IGNORE_DUP_KEY = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
) ON [PRIMARY]
GO
/****** Object:  Table [dbo].[carpeta_accesos]    Script Date: 11/15/2026 11:21:48 AM ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE TABLE [dbo].[carpeta_accesos](
	[id] [bigint] IDENTITY(1,1) NOT NULL,
	[carpeta_id] [bigint] NOT NULL,
	[usuario_id] [bigint] NOT NULL,
	[nivel] [varchar](10) NOT NULL,
	[otorgado_por] [bigint] NULL,
	[creado_at] [datetime2](3) NOT NULL,
 CONSTRAINT [pk_carpeta_accesos] PRIMARY KEY CLUSTERED 
(
	[id] ASC
)WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, IGNORE_DUP_KEY = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY],
 CONSTRAINT [uq_cacceso_carpeta_usuario] UNIQUE NONCLUSTERED 
(
	[carpeta_id] ASC,
	[usuario_id] ASC
)WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, IGNORE_DUP_KEY = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
) ON [PRIMARY]
GO
/****** Object:  Table [dbo].[carpetas]    Script Date: 11/15/2026 11:21:48 AM ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE TABLE [dbo].[carpetas](
	[id] [bigint] IDENTITY(1,1) NOT NULL,
	[dueno_id] [bigint] NOT NULL,
	[padre_id] [bigint] NULL,
	[nombre] [nvarchar](100) NOT NULL,
	[color] [varchar](20) NOT NULL,
	[ruta] [varchar](900) NOT NULL,
	[orden] [int] NOT NULL,
	[creado_por] [bigint] NULL,
	[creado_at] [datetime2](3) NOT NULL,
 CONSTRAINT [pk_carpetas] PRIMARY KEY CLUSTERED 
(
	[id] ASC
)WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, IGNORE_DUP_KEY = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
) ON [PRIMARY]
GO
/****** Object:  Table [dbo].[notas]    Script Date: 11/15/2026 11:21:48 AM ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE TABLE [dbo].[notas](
	[id] [bigint] IDENTITY(1,1) NOT NULL,
	[titulo] [nvarchar](200) NULL,
	[contenido] [nvarchar](max) NULL,
	[color] [varchar](20) NOT NULL,
	[creado_por] [bigint] NOT NULL,
	[creado_at] [datetime2](3) NOT NULL,
	[actualizado_por] [bigint] NULL,
	[actualizado_at] [datetime2](3) NOT NULL,
	[eliminado_at] [datetime2](3) NULL,
	[hoja] [varchar](20) NOT NULL,
	[lista] [nvarchar](max) NULL,
	[ruta] [varchar](150) NULL,
	[url] [nvarchar](1000) NULL,
	[etiqueta] [nvarchar](200) NULL,
 CONSTRAINT [pk_notas] PRIMARY KEY CLUSTERED 
(
	[id] ASC
)WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, IGNORE_DUP_KEY = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
) ON [PRIMARY] TEXTIMAGE_ON [PRIMARY]
GO
/****** Object:  Index [ix_acceso_carpeta]    Script Date: 11/15/2026 11:21:48 AM ******/
CREATE NONCLUSTERED INDEX [ix_acceso_carpeta] ON [dbo].[accesos]
(
	[carpeta_id] ASC,
	[usuario_id] ASC
)
WHERE ([carpeta_id] IS NOT NULL)
WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, SORT_IN_TEMPDB = OFF, DROP_EXISTING = OFF, ONLINE = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
GO
/****** Object:  Index [ix_acceso_usuario]    Script Date: 11/15/2026 11:21:48 AM ******/
CREATE NONCLUSTERED INDEX [ix_acceso_usuario] ON [dbo].[accesos]
(
	[usuario_id] ASC,
	[archivada] ASC,
	[fijada] ASC,
	[orden] ASC
)
INCLUDE([nota_id],[nivel]) WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, SORT_IN_TEMPDB = OFF, DROP_EXISTING = OFF, ONLINE = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
GO
/****** Object:  Index [ix_cacceso_usuario]    Script Date: 11/15/2026 11:21:48 AM ******/
CREATE NONCLUSTERED INDEX [ix_cacceso_usuario] ON [dbo].[carpeta_accesos]
(
	[usuario_id] ASC
)WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, SORT_IN_TEMPDB = OFF, DROP_EXISTING = OFF, ONLINE = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
GO
/****** Object:  Index [ix_carpeta_dueno]    Script Date: 11/15/2026 11:21:48 AM ******/
CREATE NONCLUSTERED INDEX [ix_carpeta_dueno] ON [dbo].[carpetas]
(
	[dueno_id] ASC,
	[padre_id] ASC
)WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, SORT_IN_TEMPDB = OFF, DROP_EXISTING = OFF, ONLINE = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
GO
SET ANSI_PADDING ON
GO
/****** Object:  Index [ix_carpeta_ruta]    Script Date: 11/15/2026 11:21:48 AM ******/
CREATE NONCLUSTERED INDEX [ix_carpeta_ruta] ON [dbo].[carpetas]
(
	[ruta] ASC
)WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, SORT_IN_TEMPDB = OFF, DROP_EXISTING = OFF, ONLINE = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
GO
SET ANSI_PADDING ON
GO
/****** Object:  Index [ix_nota_ruta]    Script Date: 11/15/2026 11:21:48 AM ******/
CREATE NONCLUSTERED INDEX [ix_nota_ruta] ON [dbo].[notas]
(
	[ruta] ASC
)
WHERE ([ruta] IS NOT NULL)
WITH (PAD_INDEX = OFF, STATISTICS_NORECOMPUTE = OFF, SORT_IN_TEMPDB = OFF, DROP_EXISTING = OFF, ONLINE = OFF, ALLOW_ROW_LOCKS = ON, ALLOW_PAGE_LOCKS = ON, OPTIMIZE_FOR_SEQUENTIAL_KEY = OFF) ON [PRIMARY]
GO
ALTER TABLE [dbo].[accesos] ADD  CONSTRAINT [df_acceso_fijada]  DEFAULT ((0)) FOR [fijada]
GO
ALTER TABLE [dbo].[accesos] ADD  CONSTRAINT [df_acceso_archivada]  DEFAULT ((0)) FOR [archivada]
GO
ALTER TABLE [dbo].[accesos] ADD  CONSTRAINT [df_acceso_orden]  DEFAULT ((0)) FOR [orden]
GO
ALTER TABLE [dbo].[accesos] ADD  CONSTRAINT [df_acceso_creado]  DEFAULT (sysdatetime()) FOR [creado_at]
GO
ALTER TABLE [dbo].[carpeta_accesos] ADD  CONSTRAINT [df_cacceso_creado]  DEFAULT (sysdatetime()) FOR [creado_at]
GO
ALTER TABLE [dbo].[carpetas] ADD  CONSTRAINT [df_carpeta_color]  DEFAULT ('gris') FOR [color]
GO
ALTER TABLE [dbo].[carpetas] ADD  CONSTRAINT [df_carpeta_ruta]  DEFAULT ('') FOR [ruta]
GO
ALTER TABLE [dbo].[carpetas] ADD  CONSTRAINT [df_carpeta_orden]  DEFAULT ((0)) FOR [orden]
GO
ALTER TABLE [dbo].[carpetas] ADD  CONSTRAINT [df_carpeta_creado]  DEFAULT (sysdatetime()) FOR [creado_at]
GO
ALTER TABLE [dbo].[notas] ADD  CONSTRAINT [df_nota_color]  DEFAULT ('amarillo') FOR [color]
GO
ALTER TABLE [dbo].[notas] ADD  CONSTRAINT [df_nota_creado]  DEFAULT (sysdatetime()) FOR [creado_at]
GO
ALTER TABLE [dbo].[notas] ADD  CONSTRAINT [df_nota_actualizado]  DEFAULT (sysdatetime()) FOR [actualizado_at]
GO
ALTER TABLE [dbo].[notas] ADD  CONSTRAINT [df_nota_hoja]  DEFAULT ('lisa') FOR [hoja]
GO
ALTER TABLE [dbo].[accesos]  WITH CHECK ADD  CONSTRAINT [fk_acceso_carpeta] FOREIGN KEY([carpeta_id])
REFERENCES [dbo].[carpetas] ([id])
GO
ALTER TABLE [dbo].[accesos] CHECK CONSTRAINT [fk_acceso_carpeta]
GO
ALTER TABLE [dbo].[accesos]  WITH CHECK ADD  CONSTRAINT [fk_acceso_nota] FOREIGN KEY([nota_id])
REFERENCES [dbo].[notas] ([id])
GO
ALTER TABLE [dbo].[accesos] CHECK CONSTRAINT [fk_acceso_nota]
GO
ALTER TABLE [dbo].[carpeta_accesos]  WITH CHECK ADD  CONSTRAINT [fk_cacceso_carpeta] FOREIGN KEY([carpeta_id])
REFERENCES [dbo].[carpetas] ([id])
GO
ALTER TABLE [dbo].[carpeta_accesos] CHECK CONSTRAINT [fk_cacceso_carpeta]
GO
ALTER TABLE [dbo].[carpetas]  WITH CHECK ADD  CONSTRAINT [fk_carpeta_padre] FOREIGN KEY([padre_id])
REFERENCES [dbo].[carpetas] ([id])
GO
ALTER TABLE [dbo].[carpetas] CHECK CONSTRAINT [fk_carpeta_padre]
GO
ALTER TABLE [dbo].[accesos]  WITH CHECK ADD  CONSTRAINT [ck_acceso_nivel] CHECK  (([nivel]='ver' OR [nivel]='editar' OR [nivel]='dueno'))
GO
ALTER TABLE [dbo].[accesos] CHECK CONSTRAINT [ck_acceso_nivel]
GO
ALTER TABLE [dbo].[carpeta_accesos]  WITH CHECK ADD  CONSTRAINT [ck_cacceso_nivel] CHECK  (([nivel]='ver' OR [nivel]='editar'))
GO
ALTER TABLE [dbo].[carpeta_accesos] CHECK CONSTRAINT [ck_cacceso_nivel]
GO
USE [master]
GO
ALTER DATABASE [MTISS_NOTAS] SET  READ_WRITE 
GO
SET NOEXEC OFF
GO
