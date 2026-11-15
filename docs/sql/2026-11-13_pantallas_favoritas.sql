/*
  Pantallas favoritas por usuario (menú lateral y home).

  - Una fila por usuario y pantalla (type_permissions). "orden" permite acomodarlas después.
  - Si se borra el usuario o la pantalla, su favorito se borra solo (ON DELETE CASCADE).
  - Reemplaza a los "accesos directos" que hoy se guardan en el navegador (localStorage
    gsk:accesos:{usuario}); la pantalla los pasará a la base la primera vez que se use.

  Se puede correr más de una vez. Base: GSK.

  Para regresar:
    DROP TABLE dbo.pantallas_favoritas;
*/
SET XACT_ABORT ON;
BEGIN TRAN;

IF OBJECT_ID('dbo.pantallas_favoritas', 'U') IS NULL
BEGIN
    CREATE TABLE dbo.pantallas_favoritas (
        id                 BIGINT IDENTITY(1, 1) NOT NULL CONSTRAINT PK_pantallas_favoritas PRIMARY KEY,
        user_id            BIGINT NOT NULL,
        type_permission_id BIGINT NOT NULL,
        orden              INT    NOT NULL CONSTRAINT DF_pantallas_favoritas_orden DEFAULT (0),
        created_at         DATETIME2 NULL,  -- DATETIME2: DATETIME con idioma español lee 2026-11-13 como año-día-mes
        updated_at         DATETIME2 NULL,
        CONSTRAINT FK_pantallas_favoritas_users
            FOREIGN KEY (user_id) REFERENCES dbo.users (id) ON DELETE CASCADE,
        CONSTRAINT FK_pantallas_favoritas_type_permissions
            FOREIGN KEY (type_permission_id) REFERENCES dbo.type_permissions (id) ON DELETE CASCADE,
        CONSTRAINT UQ_pantallas_favoritas_usuario_pantalla UNIQUE (user_id, type_permission_id)
    );
END

COMMIT;

-- Revisión
SELECT COUNT(*) AS favoritos FROM dbo.pantallas_favoritas;
