/*
    ERP MTISS · Quitar el catálogo de tipos de usuario (base MTISS)
    MTISS no usa tipos de usuario. Quita:
      - la pantalla "Tipos de usuario" (datos.typeusers.index) con sus 4 permisos, quién los tenía y los favoritos;
      - la columna users.type_user_id;
      - la tabla type_users.
    Se puede correr más de una vez. Todo o nada: si algo falla no se aplica ningún cambio.
    Después de correrlo: php artisan permission:cache-reset
*/
USE [MTISS];
SET XACT_ABORT ON;
BEGIN TRAN;

-- Permisos de la pantalla (los quita de roles y usuarios; ON DELETE CASCADE)
DELETE FROM dbo.permissions WHERE name LIKE N'datos.typeusers.%';

-- Pantalla (sus favoritos se borran solos: ON DELETE CASCADE)
DELETE FROM dbo.type_permissions WHERE route_name = N'datos.typeusers.index';

IF COL_LENGTH('dbo.users', 'type_user_id') IS NOT NULL
    ALTER TABLE dbo.users DROP COLUMN type_user_id;

IF OBJECT_ID('dbo.type_users', 'U') IS NOT NULL
    DROP TABLE dbo.type_users;

COMMIT;

-- Revisión: todo en 0 / NULL
SELECT
    (SELECT COUNT(*) FROM dbo.permissions WHERE name LIKE N'datos.typeusers.%') AS permisos,
    (SELECT COUNT(*) FROM dbo.type_permissions WHERE route_name = N'datos.typeusers.index') AS pantallas,
    COL_LENGTH('dbo.users', 'type_user_id') AS columna_users,
    OBJECT_ID('dbo.type_users', 'U') AS tabla;
