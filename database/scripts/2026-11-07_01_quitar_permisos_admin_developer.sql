/* =====================================================================
   Rol "Admin developer": quitarle todos los permisos (se deja de usar)
   Base: GSK

   - Borra solo sus filas de role_has_permissions. El rol se queda (vacío)
     y sigue asignado a quien lo tenga; no borra permisos ni usuarios.
   - Se puede correr varias veces.
   - Antes de quitarlos muestra, por usuario, qué permisos perdería porque
     NO los tiene por ningún otro rol (revisa esa lista primero).
     En la base local, al 2026-11-07, el único usuario era
     eric.rosas@kowi.com.mx y solo perdía los 29 de catálogos de PorciKowi
     (los tiene el rol "PorciKowi - Catálogos": bloque opcional abajo).

   DESPUÉS DE EJECUTARLO: php artisan permission:cache-reset
   ===================================================================== */

SET NOCOUNT ON;
SET XACT_ABORT ON;

DECLARE @RolId BIGINT = (SELECT id FROM GSK.dbo.roles WHERE name = N'Admin developer' AND guard_name = N'web');

IF @RolId IS NULL
    THROW 50001, 'No existe el rol "Admin developer".', 1;

/* Revisión previa: lo que cada usuario perdería ------------------------ */
SELECT u.email, p.name AS permiso_que_pierde
FROM GSK.dbo.model_has_roles m
JOIN GSK.dbo.users u ON u.id = m.model_id
JOIN GSK.dbo.role_has_permissions x ON x.role_id = m.role_id
JOIN GSK.dbo.permissions p ON p.id = x.permission_id
WHERE m.role_id = @RolId
  AND m.model_type LIKE N'%User'
  AND NOT EXISTS (
      SELECT 1
      FROM GSK.dbo.model_has_roles m2
      JOIN GSK.dbo.role_has_permissions y ON y.role_id = m2.role_id
      WHERE m2.model_id = m.model_id AND m2.model_type = m.model_type
        AND m2.role_id <> @RolId AND y.permission_id = p.id
  )
  AND NOT EXISTS (
      SELECT 1 FROM GSK.dbo.model_has_permissions d
      WHERE d.model_id = m.model_id AND d.model_type = m.model_type AND d.permission_id = p.id
  )
ORDER BY u.email, p.name;

/* Quitar permisos ------------------------------------------------------ */
BEGIN TRAN;

DELETE FROM GSK.dbo.role_has_permissions WHERE role_id = @RolId;
PRINT CONCAT(N'Permisos quitados a Admin developer: ', @@ROWCOUNT);

/* Opcional: que eric.rosas conserve los catálogos de PorciKowi con el rol nuevo.

INSERT INTO GSK.dbo.model_has_roles (role_id, model_type, model_id)
SELECT r.id, N'App\Models\User', u.id
FROM GSK.dbo.users u
JOIN GSK.dbo.roles r ON r.name = N'PorciKowi - Catálogos' AND r.guard_name = N'web'
WHERE u.email = N'eric.rosas@kowi.com.mx'
  AND NOT EXISTS (SELECT 1 FROM GSK.dbo.model_has_roles x
                  WHERE x.role_id = r.id AND x.model_id = u.id AND x.model_type = N'App\Models\User');
*/

/* Opcional: quitar también el rol a los usuarios que lo tienen.

DELETE FROM GSK.dbo.model_has_roles WHERE role_id = @RolId;
*/

COMMIT TRAN;

/* Verificación: debe dar 0 --------------------------------------------- */
SELECT COUNT(*) AS permisos_restantes FROM GSK.dbo.role_has_permissions WHERE role_id = @RolId;
