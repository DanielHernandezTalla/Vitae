/*
  Módulo "Herramientas": agrupa en el home Chat, Archivos y Notas (y más adelante otras utilerías).

  - Crea el módulo Herramientas (/herramientas) con una categoría "Apps".
  - Mueve ahí las pantallas GSK Chat, GSK Archivos y GSK Notas (por route_name, no por id).
  - Desactiva (activo = 0) los módulos Chat, Archivos y Notas: no se borra nada.
    Los permisos y roles no cambian: cuelgan de las pantallas, que son las mismas.

  Se puede correr más de una vez. Base: GSK.
  Para regresar: ver el bloque comentado al final.
*/
SET XACT_ABORT ON;
BEGIN TRAN;

DECLARE @modulo INT = (SELECT id FROM dbo.modulos WHERE LOWER(name) = 'herramientas');

IF @modulo IS NULL
BEGIN
    INSERT INTO dbo.modulos (name, icono, color, route_name, orden, activo, codigo, created_at, updated_at)
    VALUES ('Herramientas', 'bi bi-tools', '#334155', 'herramientas.index', 155, 1, 'HR', GETDATE(), GETDATE());
    SET @modulo = SCOPE_IDENTITY();
END

DECLARE @categoria INT = (SELECT id FROM dbo.category_type_permissions WHERE route_name = 'herramientas.apps');

IF @categoria IS NULL
BEGIN
    INSERT INTO dbo.category_type_permissions (name, route_name, orden, modulo_id, icono, color)
    VALUES ('Apps', 'herramientas.apps', 1, @modulo, 'bi bi-grid-3x3-gap', '#334155');
    SET @categoria = SCOPE_IDENTITY();
END

UPDATE dbo.type_permissions
SET category_type_permissions_id = @categoria,
    orden = CASE route_name WHEN 'chat.index' THEN 1 WHEN 'archivos.index' THEN 2 WHEN 'notas.index' THEN 3 END
WHERE route_name IN ('chat.index', 'archivos.index', 'notas.index');

UPDATE dbo.modulos
SET activo = 0, updated_at = GETDATE()
WHERE LOWER(name) IN ('chat', 'archivos', 'notas');

COMMIT;

-- Revisión
SELECT m.name AS modulo, m.activo, c.name AS categoria, t.name AS pantalla, t.route_name, t.orden
FROM dbo.type_permissions t
JOIN dbo.category_type_permissions c ON c.id = t.category_type_permissions_id
JOIN dbo.modulos m ON m.id = c.modulo_id
WHERE t.route_name IN ('chat.index', 'archivos.index', 'notas.index');

/* Para regresar a como estaba:
UPDATE t SET category_type_permissions_id = c.id, orden = 1
FROM dbo.type_permissions t
JOIN dbo.category_type_permissions c ON c.route_name = CASE t.route_name
    WHEN 'chat.index' THEN 'chat.mensajeria' WHEN 'archivos.index' THEN 'archivos.documentos' WHEN 'notas.index' THEN 'notas.notas' END
WHERE t.route_name IN ('chat.index', 'archivos.index', 'notas.index');
UPDATE dbo.modulos SET activo = 1, updated_at = GETDATE() WHERE LOWER(name) IN ('chat', 'archivos', 'notas');
UPDATE dbo.modulos SET activo = 0, updated_at = GETDATE() WHERE LOWER(name) = 'herramientas';
*/
