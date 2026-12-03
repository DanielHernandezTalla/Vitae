/*
    Vitae · Diseño híbrido (2026-12-02)
    El riel del menú lateral pinta el módulo elegido con su color: los módulos de Vitae y el Core pasan al dorado
    de Vitae (#E5A93B), con el ícono en ink. Antes eran marino (#1E2A44), que no se veía sobre el riel marino.
    Repetible.
*/
:setvar BD VITAE
USE [$(BD)];
SET NOCOUNT ON;
SET XACT_ABORT ON;

BEGIN TRAN;

UPDATE dbo.modulos
SET color = N'#E5A93B', updated_at = SYSDATETIME()
WHERE name IN (N'Core', N'Tareas', N'Rutina', N'Semana', N'Diario', N'Finanzas')
  AND color <> N'#E5A93B';

UPDATE ca
SET color = N'#E5A93B'
FROM dbo.category_type_permissions ca
JOIN dbo.modulos mo ON mo.id = ca.modulo_id
WHERE mo.name IN (N'Tareas', N'Rutina', N'Semana', N'Diario', N'Finanzas')
  AND (ca.color IS NULL OR ca.color <> N'#E5A93B');

COMMIT;
