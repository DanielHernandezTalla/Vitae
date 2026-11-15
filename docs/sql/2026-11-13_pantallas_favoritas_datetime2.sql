/*
  Corrección de 2026-11-13_pantallas_favoritas.sql: created_at / updated_at pasan de DATETIME a DATETIME2.

  Con el idioma del servidor en español, una fecha '2026-11-13 ...' en una columna DATETIME se lee como
  año-día-mes (mes 13) y el INSERT falla ("fuera de intervalo"). DATETIME2 siempre lee el formato ISO,
  igual que las tablas modulos y roles.

  Solo para la base donde ya se corrió el script original. Se puede correr más de una vez. Base: GSK.
*/
SET XACT_ABORT ON;
BEGIN TRAN;

IF EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
           WHERE TABLE_NAME = 'pantallas_favoritas' AND COLUMN_NAME = 'created_at' AND DATA_TYPE = 'datetime')
    ALTER TABLE dbo.pantallas_favoritas ALTER COLUMN created_at DATETIME2 NULL;

IF EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
           WHERE TABLE_NAME = 'pantallas_favoritas' AND COLUMN_NAME = 'updated_at' AND DATA_TYPE = 'datetime')
    ALTER TABLE dbo.pantallas_favoritas ALTER COLUMN updated_at DATETIME2 NULL;

COMMIT;

-- Revisión: las dos deben decir datetime2
SELECT COLUMN_NAME, DATA_TYPE
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_NAME = 'pantallas_favoritas' AND COLUMN_NAME IN ('created_at', 'updated_at');
