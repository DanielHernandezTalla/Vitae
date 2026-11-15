/*
    Archivos · Registro en GSK (base GSK)
    Navegación, permisos y roles de la app GSK Archivos (subdominio ARCHIVOS_DOMAIN):
        Módulo     Archivos (route_name archivos.index; abre el subdominio de Archivos)
        └─ Categoría  Documentos
           └─ Pantalla   GSK Archivos (target _blank)
                 ├─ archivos.index   Usar GSK Archivos
                 └─ archivos.admin   Administrar Archivos (cuotas y registro de actividad, fase 3)
    Roles:
        Archivos                    → archivos.index
        Archivos - Administrador    → archivos.index, archivos.admin
    No asigna los roles a usuarios (abajo hay un bloque opcional para dar "Archivos" a todos los activos).
    Mientras un servidor no tenga el código de Archivos, la pantalla no aparece ahí (GSK oculta las pantallas cuya
    ruta no existe).

    Se puede correr varias veces: solo agrega lo que falte.
    Después de correrlo: php artisan permission:cache-reset
    Todo o nada: si algo falla no se aplica ningún cambio.
*/
SET XACT_ABORT ON;
BEGIN TRAN;

DECLARE @modulo BIGINT, @categoria BIGINT, @pantalla BIGINT;

-- ===================== Navegación =====================

SELECT @modulo = id FROM GSK.dbo.modulos WHERE name = 'Archivos';
IF @modulo IS NULL
BEGIN
    INSERT INTO GSK.dbo.modulos (name, icono, color, route_name, orden, activo, created_at, updated_at)
    VALUES ('Archivos', 'bi bi-folder2-open', '#57534E', 'archivos.index', 170, 1, SYSDATETIME(), SYSDATETIME());
    SET @modulo = SCOPE_IDENTITY();
END

SELECT @categoria = id FROM GSK.dbo.category_type_permissions WHERE route_name = 'archivos.documentos';
IF @categoria IS NULL
BEGIN
    INSERT INTO GSK.dbo.category_type_permissions (name, route_name, orden, modulo_id, icono, color)
    VALUES (N'Documentos', 'archivos.documentos', 1, @modulo, 'bi bi-folder2-open', '#57534E');
    SET @categoria = SCOPE_IDENTITY();
END

SELECT @pantalla = id FROM GSK.dbo.type_permissions WHERE route_name = 'archivos.index';
IF @pantalla IS NULL
BEGIN
    INSERT INTO GSK.dbo.type_permissions (category_type_permissions_id, name, route_name, description, target, orden, color, icon)
    VALUES (@categoria, N'GSK Archivos', 'archivos.index',
            N'Documentos del equipo: sube, comparte y encuentra archivos, incluidos los de los módulos donde tienes acceso. Se abre en su propia ventana.',
            '_blank', 1, '#57534E', 'bi bi-folder2-open');
    SET @pantalla = SCOPE_IDENTITY();
END

-- ===================== Permisos =====================

INSERT INTO GSK.dbo.permissions (type_permissions_id, name, guard_name, route_name, orden, created_at, updated_at)
SELECT @pantalla, p.name, 'web', p.descripcion, p.orden, SYSDATETIME(), SYSDATETIME()
FROM (VALUES
    ('archivos.index', N'Usar GSK Archivos', 1),
    ('archivos.admin', N'Administrar Archivos', 2)
) p (name, descripcion, orden)
WHERE NOT EXISTS (SELECT 1 FROM GSK.dbo.permissions x WHERE x.name = p.name AND x.guard_name = 'web');

-- ===================== Roles =====================

INSERT INTO GSK.dbo.roles (name, guard_name, created_at, updated_at)
SELECT r.name, 'web', SYSDATETIME(), SYSDATETIME()
FROM (VALUES (N'Archivos'), (N'Archivos - Administrador')) r (name)
WHERE NOT EXISTS (SELECT 1 FROM GSK.dbo.roles x WHERE x.name = r.name AND x.guard_name = 'web');

INSERT INTO GSK.dbo.role_has_permissions (permission_id, role_id)
SELECT p.id, r.id
FROM (VALUES
    (N'Archivos',                 'archivos.index'),
    (N'Archivos - Administrador', 'archivos.index'),
    (N'Archivos - Administrador', 'archivos.admin')
) m (rol, permiso)
JOIN GSK.dbo.roles r ON r.name = m.rol AND r.guard_name = 'web'
JOIN GSK.dbo.permissions p ON p.name = m.permiso AND p.guard_name = 'web'
WHERE NOT EXISTS (SELECT 1 FROM GSK.dbo.role_has_permissions x WHERE x.permission_id = p.id AND x.role_id = r.id);

COMMIT;

-- Revisión
SELECT r.name AS rol, p.name AS permiso, p.route_name AS descripcion
FROM GSK.dbo.roles r
JOIN GSK.dbo.role_has_permissions rp ON rp.role_id = r.id
JOIN GSK.dbo.permissions p ON p.id = rp.permission_id
WHERE r.name LIKE N'Archivos%'
ORDER BY r.name, p.orden;

/*
    Opcional: dar el rol "Archivos" a todos los usuarios activos que aún no lo tengan
    (los nuevos se asignan desde el Core, como cualquier otro rol).

INSERT INTO GSK.dbo.model_has_roles (role_id, model_type, model_id)
SELECT r.id, 'App\Models\User', u.id
FROM GSK.dbo.users u
CROSS JOIN GSK.dbo.roles r
WHERE r.name = N'Archivos' AND r.guard_name = 'web' AND u.activo = 1
  AND NOT EXISTS (SELECT 1 FROM GSK.dbo.model_has_roles x WHERE x.role_id = r.id AND x.model_id = u.id AND x.model_type = 'App\Models\User');
*/
