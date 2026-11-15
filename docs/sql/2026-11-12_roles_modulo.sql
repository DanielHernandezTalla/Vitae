/*
  Roles por módulo: cada rol puede pertenecer a un módulo (roles.modulo_id).

  - Se asigna en el catálogo de Roles (alta y detalle del rol).
  - En Roles y permisos, al entrar a un módulo, el select de roles muestra solo los roles de ese
    módulo y los que no tienen módulo (roles generales).
  - NULL = sin módulo: el rol aparece en todos los módulos (así quedan todos los roles existentes).
  - Si se borra un módulo, sus roles quedan sin módulo (ON DELETE SET NULL).

  Se puede correr más de una vez. Base: GSK.
  Después de correrlo: php artisan permission:cache-reset

  Para regresar:
    ALTER TABLE dbo.roles DROP CONSTRAINT FK_roles_modulos;
    DROP INDEX IX_roles_modulo_id ON dbo.roles;
    ALTER TABLE dbo.roles DROP COLUMN modulo_id;
*/
SET XACT_ABORT ON;
BEGIN TRAN;

IF COL_LENGTH('dbo.roles', 'modulo_id') IS NULL
    ALTER TABLE dbo.roles ADD modulo_id BIGINT NULL;  -- mismo tipo que modulos.id

IF NOT EXISTS (SELECT 1 FROM sys.foreign_keys WHERE name = 'FK_roles_modulos')
    EXEC('ALTER TABLE dbo.roles ADD CONSTRAINT FK_roles_modulos
              FOREIGN KEY (modulo_id) REFERENCES dbo.modulos (id) ON DELETE SET NULL');

IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name = 'IX_roles_modulo_id' AND object_id = OBJECT_ID('dbo.roles'))
    EXEC('CREATE INDEX IX_roles_modulo_id ON dbo.roles (modulo_id)');

COMMIT;

-- Revisión
SELECT r.id, r.name, r.modulo_id, m.name AS modulo
FROM dbo.roles r
LEFT JOIN dbo.modulos m ON m.id = r.modulo_id
ORDER BY m.orden, r.name;
