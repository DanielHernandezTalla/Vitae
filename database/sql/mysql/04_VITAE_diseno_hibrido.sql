-- Nombre de la base: cámbialo solo aquí (USE). instalar-mysql.ps1 lo reescribe.
USE VITAE;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
/*
    Vitae · Diseño híbrido (2026-12-02) · MySQL 8 / MariaDB
    El riel del menú lateral pinta el módulo elegido con su color: los módulos de Vitae y el Core pasan al dorado
    de Vitae (#E5A93B), con el ícono en ink. Antes eran marino (#1E2A44), que no se veía sobre el riel marino.
    Repetible.
*/

START TRANSACTION;

UPDATE modulos
SET color = '#E5A93B', updated_at = NOW(3)
WHERE name IN ('Core', 'Tareas', 'Rutina', 'Semana', 'Diario', 'Finanzas')
  AND color <> '#E5A93B';

UPDATE category_type_permissions ca
JOIN modulos mo ON mo.id = ca.modulo_id
SET ca.color = '#E5A93B'
WHERE mo.name IN ('Tareas', 'Rutina', 'Semana', 'Diario', 'Finanzas')
  AND (ca.color IS NULL OR ca.color <> '#E5A93B');

COMMIT;
