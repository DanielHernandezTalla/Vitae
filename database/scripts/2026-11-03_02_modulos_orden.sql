/*
    Orden de los módulos por familia (manual de identidad, sección 03), para que el carrusel y el inicio
    se lean siguiendo la cadena: plataforma → granjas → planta → calidad → logística → comercial → personas → colaboración.
    Va de 10 en 10 para poder meter un módulo nuevo en su familia sin reordenar los demás.
    Los módulos que aún no existen en la tabla (GCS, Archivos, Tablero, Notas) simplemente no se actualizan.
    Todo o nada: si algo falla no se aplica ningún cambio.
*/
SET XACT_ABORT ON;
BEGIN TRAN;

UPDATE m SET m.orden = v.orden
FROM GSK.dbo.modulos m
JOIN (VALUES
    ('Core',          10),   -- Plataforma
    ('InventarioTI',  20),
    ('PorciKowi',     30),   -- Granjas
    ('Sacrificio',    40),   -- Planta
    ('Corte',         50),
    ('Produccion',    60),
    ('Pistolas',      70),
    ('Alimentos',     80),
    ('Kofanor',       90),
    ('Calidad',      100),   -- Calidad
    ('GCS',          110),
    ('Embarques',    120),   -- Logística
    ('Rutas',        130),
    ('Posweb2',      140),   -- Comercial
    ('Nominas',      150),   -- Personas
    ('Chat',         160),   -- Colaboración
    ('Archivos',     170),
    ('Tablero',      180),
    ('Notas',        190)
) v (name, orden) ON v.name = m.name;

COMMIT;

-- Revisión
SELECT orden, name, color, codigo FROM GSK.dbo.modulos ORDER BY orden;

/*
    Para regresar (valores que había en la base de desarrollo el 2026-11-03):
    UPDATE m SET orden = v.orden FROM GSK.dbo.modulos m JOIN (VALUES
        ('Core',1),('Nominas',2),('Calidad',3),('Sacrificio',4),('Alimentos',5),('PorciKowi',6),('Rutas',7),
        ('Produccion',8),('Embarques',9),('Pistolas',15),('Kofanor',20),('Posweb2',25),('InventarioTI',26),
        ('Corte',27),('Chat',28)
    ) v (name, orden) ON v.name = m.name;
*/
