/*
    ERP MTISS · Colores de la identidad MTISS en los módulos (base MTISS)
    El script 04 daba de alta Core con el índigo de GSK (#4338CA) y Herramientas con #334155.
    Con la identidad MTISS: Core en el rojo de acento (#c93c1e) y Herramientas en grafito (#4a4a4a).
    Solo cambia esos dos colores, y solo si siguen con el valor anterior. Se puede correr más de una vez.
*/
USE [MTISS];

UPDATE dbo.modulos SET color = N'#c93c1e', updated_at = SYSDATETIME()
WHERE name = N'Core' AND color = N'#4338CA';

UPDATE dbo.modulos SET color = N'#4a4a4a', updated_at = SYSDATETIME()
WHERE name = N'Herramientas' AND color = N'#334155';

UPDATE dbo.category_type_permissions SET color = m.color
FROM dbo.category_type_permissions c
JOIN dbo.modulos m ON m.id = c.modulo_id
WHERE m.name IN (N'Core', N'Herramientas') AND c.color IN (N'#4338CA', N'#334155');

-- Revisión
SELECT m.name, m.color, c.name AS categoria, c.color AS color_categoria
FROM dbo.modulos m
LEFT JOIN dbo.category_type_permissions c ON c.modulo_id = m.id
ORDER BY m.orden, c.orden;
