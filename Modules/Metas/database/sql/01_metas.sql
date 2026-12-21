/*
    Vitae · Metas (rediseño móvil, fase R5)
    goals       Una meta. kind dice cómo se mide el avance:
                  count   a mano: progress de target (p. ej. 2 de 6 libros)
                  steps   por sus pasos: hechos de todos
                  pocket  con un apartado de Finanzas: amount_cents del apartado de target_cents
                  habit   con un paso de la rutina: días marcados desde starts_on de target
                pocket_id y habit_id sin llave foránea: son de otros módulos; si el apartado o el paso ya no existe,
                la pantalla lo dice. due_on = para cuándo (opcional, se muestra el mes).
    goal_steps  Pasos de cualquier meta (en las de tipo steps, también son su avance).
    Más el registro del módulo (modulos, categoría, pantalla y permiso "metas").
    Repetible: solo crea lo que falte. Todo o nada.
*/
:setvar BD VITAE
USE [$(BD)];
SET NOCOUNT ON;
SET XACT_ABORT ON;

BEGIN TRAN;

IF OBJECT_ID(N'dbo.goals', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.goals (
        id            BIGINT IDENTITY(1,1) NOT NULL CONSTRAINT PK_goals PRIMARY KEY,
        user_id       BIGINT         NOT NULL CONSTRAINT FK_goals_users REFERENCES dbo.users (id) ON DELETE CASCADE,
        name          NVARCHAR(80)   NOT NULL,
        icon          NVARCHAR(16)   NOT NULL,
        kind          NVARCHAR(10)   NOT NULL CONSTRAINT CK_goals_kind CHECK (kind IN (N'count', N'steps', N'pocket', N'habit')),
        target        INT            NULL CONSTRAINT CK_goals_target CHECK (target > 0),
        progress      INT            NOT NULL CONSTRAINT DF_goals_progress DEFAULT 0 CONSTRAINT CK_goals_progress CHECK (progress >= 0),
        target_cents  BIGINT         NULL CONSTRAINT CK_goals_target_cents CHECK (target_cents > 0),
        pocket_id     BIGINT         NULL,
        habit_id      BIGINT         NULL,
        starts_on     DATE           NOT NULL,
        due_on        DATE           NULL,
        position      INT            NOT NULL CONSTRAINT DF_goals_position DEFAULT 0,
        created_at    DATETIME2(3)   NULL,
        updated_at    DATETIME2(3)   NULL
    );
    CREATE INDEX IX_goals_user ON dbo.goals (user_id, position);
END

IF OBJECT_ID(N'dbo.goal_steps', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.goal_steps (
        id            BIGINT IDENTITY(1,1) NOT NULL CONSTRAINT PK_goal_steps PRIMARY KEY,
        goal_id       BIGINT         NOT NULL CONSTRAINT FK_goal_steps_goals REFERENCES dbo.goals (id) ON DELETE CASCADE,
        title         NVARCHAR(200)  NOT NULL,
        done_at       DATETIME2(3)   NULL,
        position      INT            NOT NULL CONSTRAINT DF_goal_steps_position DEFAULT 0,
        created_at    DATETIME2(3)   NULL,
        updated_at    DATETIME2(3)   NULL
    );
    CREATE INDEX IX_goal_steps_goal ON dbo.goal_steps (goal_id, position);
END

-- ===================== Registro del módulo =====================
-- Módulo > categoría > pantalla > permiso, para que el Core (Roles y permisos) lo pueda asignar.
-- Roles: Administrador (lo usa él mismo) y Personal (todos los módulos de Vitae).
DECLARE @Modulo NVARCHAR(50) = N'Metas', @Codigo NVARCHAR(5) = N'MT', @Orden INT = 35,
        @Icono NVARCHAR(50) = N'bi bi-bullseye', @Ruta NVARCHAR(100) = N'metas.index', @Permiso NVARCHAR(100) = N'metas',
        @Descripcion NVARCHAR(255) = N'Lo que quieres lograr: pasos y avance, a mano, con un apartado o con tu rutina.', @Color NVARCHAR(20) = N'#E5A93B';

INSERT INTO dbo.modulos (name, icono, color, route_name, orden, activo, codigo, created_at, updated_at)
SELECT @Modulo, @Icono, @Color, @Ruta, @Orden, 1, @Codigo, SYSDATETIME(), SYSDATETIME()
WHERE NOT EXISTS (SELECT 1 FROM dbo.modulos WHERE LOWER(name) = LOWER(@Modulo));

INSERT INTO dbo.category_type_permissions (name, route_name, orden, modulo_id, icono, color)
SELECT @Modulo, @Permiso + '.categoria', 1, mo.id, @Icono, @Color
FROM dbo.modulos mo
WHERE mo.name = @Modulo
  AND NOT EXISTS (SELECT 1 FROM dbo.category_type_permissions WHERE route_name = @Permiso + '.categoria');

INSERT INTO dbo.type_permissions (category_type_permissions_id, name, route_name, description, target, orden, color, icon)
SELECT ca.id, @Modulo, @Ruta, @Descripcion, '_self', 1, N'indigo', REPLACE(@Icono, N'bi ', N'')
FROM dbo.category_type_permissions ca
WHERE ca.route_name = @Permiso + '.categoria'
  AND NOT EXISTS (SELECT 1 FROM dbo.type_permissions WHERE route_name = @Ruta);

INSERT INTO dbo.permissions (type_permissions_id, name, guard_name, route_name, orden, created_at, updated_at)
SELECT tp.id, @Permiso, 'web', N'Usar ' + @Modulo, 1, SYSDATETIME(), SYSDATETIME()
FROM dbo.type_permissions tp
WHERE tp.route_name = @Ruta
  AND NOT EXISTS (SELECT 1 FROM dbo.permissions WHERE name = @Permiso AND guard_name = 'web');

INSERT INTO dbo.roles (name, guard_name, modulo_id, created_at, updated_at)
SELECT N'Personal', 'web', NULL, SYSDATETIME(), SYSDATETIME()
WHERE NOT EXISTS (SELECT 1 FROM dbo.roles WHERE name = N'Personal' AND guard_name = 'web');

INSERT INTO dbo.role_has_permissions (permission_id, role_id)
SELECT p.id, r.id
FROM dbo.permissions p
JOIN dbo.roles r ON r.name IN (N'Administrador', N'Personal') AND r.guard_name = 'web'
WHERE p.name = @Permiso AND p.guard_name = 'web'
  AND NOT EXISTS (SELECT 1 FROM dbo.role_has_permissions x WHERE x.permission_id = p.id AND x.role_id = r.id);

COMMIT;
