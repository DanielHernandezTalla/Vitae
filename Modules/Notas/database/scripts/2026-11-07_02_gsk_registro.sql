/*
    Notas · Registro en GSK (base GSK)
    Navegación, permisos y roles de la app GSK Notas (subdominio NOTAS_DOMAIN):
        Módulo     Notas (route_name notas.index; abre el subdominio de Notas)
        └─ Categoría  Notas
           └─ Pantalla   GSK Notas (target _blank)
                 └─ notas.index   Usar GSK Notas
    Rol:
        Notas → notas.index
    No asigna el rol a usuarios (abajo hay un bloque opcional para dar "Notas" a todos los activos).
    Mientras un servidor no tenga el código de Notas, la pantalla no aparece ahí (GSK oculta las pantallas cuya
    ruta no existe).

    Se puede correr varias veces: solo agrega lo que falte.
    Después de correrlo: php artisan permission:cache-reset
    Todo o nada: si algo falla no se aplica ningún cambio.
*/
SET XACT_ABORT ON;
BEGIN TRAN;

DECLARE @modulo BIGINT, @categoria BIGINT, @pantalla BIGINT;

-- ===================== Navegación =====================

SELECT @modulo = id FROM GSK.dbo.modulos WHERE name = 'Notas';
IF @modulo IS NULL
BEGIN
    INSERT INTO GSK.dbo.modulos (name, icono, color, route_name, orden, activo, created_at, updated_at)
    VALUES ('Notas', 'bi bi-sticky', '#4D7C0F', 'notas.index', 180, 1, SYSDATETIME(), SYSDATETIME());
    SET @modulo = SCOPE_IDENTITY();
END

SELECT @categoria = id FROM GSK.dbo.category_type_permissions WHERE route_name = 'notas.notas';
IF @categoria IS NULL
BEGIN
    INSERT INTO GSK.dbo.category_type_permissions (name, route_name, orden, modulo_id, icono, color)
    VALUES (N'Notas', 'notas.notas', 1, @modulo, 'bi bi-sticky', '#4D7C0F');
    SET @categoria = SCOPE_IDENTITY();
END

SELECT @pantalla = id FROM GSK.dbo.type_permissions WHERE route_name = 'notas.index';
IF @pantalla IS NULL
BEGIN
    INSERT INTO GSK.dbo.type_permissions (category_type_permissions_id, name, route_name, description, target, orden, color, icon)
    VALUES (@categoria, N'GSK Notas', 'notas.index',
            N'Notas rápidas tipo post-it: escribe, fija, archiva y comparte notas con tus compañeros. Se abre en su propia ventana.',
            '_blank', 1, '#4D7C0F', 'bi bi-sticky');
    SET @pantalla = SCOPE_IDENTITY();
END

-- ===================== Permisos =====================

INSERT INTO GSK.dbo.permissions (type_permissions_id, name, guard_name, route_name, orden, created_at, updated_at)
SELECT @pantalla, p.name, 'web', p.descripcion, p.orden, SYSDATETIME(), SYSDATETIME()
FROM (VALUES
    ('notas.index', N'Usar GSK Notas', 1)
) p (name, descripcion, orden)
WHERE NOT EXISTS (SELECT 1 FROM GSK.dbo.permissions x WHERE x.name = p.name AND x.guard_name = 'web');

-- ===================== Roles =====================

INSERT INTO GSK.dbo.roles (name, guard_name, created_at, updated_at)
SELECT r.name, 'web', SYSDATETIME(), SYSDATETIME()
FROM (VALUES (N'Notas')) r (name)
WHERE NOT EXISTS (SELECT 1 FROM GSK.dbo.roles x WHERE x.name = r.name AND x.guard_name = 'web');

INSERT INTO GSK.dbo.role_has_permissions (permission_id, role_id)
SELECT p.id, r.id
FROM (VALUES
    (N'Notas', 'notas.index')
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
WHERE r.name = N'Notas'
ORDER BY p.orden;

/*
    Opcional: dar el rol "Notas" a todos los usuarios activos que aún no lo tengan
    (los nuevos se asignan desde el Core, como cualquier otro rol).

INSERT INTO GSK.dbo.model_has_roles (role_id, model_type, model_id)
SELECT r.id, 'App\Models\User', u.id
FROM GSK.dbo.users u
CROSS JOIN GSK.dbo.roles r
WHERE r.name = N'Notas' AND r.guard_name = 'web' AND u.activo = 1
  AND NOT EXISTS (SELECT 1 FROM GSK.dbo.model_has_roles x WHERE x.role_id = r.id AND x.model_id = u.id AND x.model_type = 'App\Models\User');
*/
