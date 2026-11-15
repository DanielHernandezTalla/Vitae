/*
    Identidad por módulo (manual de identidad GSK, secciones 03 y 05)
    - modulos.codigo: código de dos letras que va dentro del sello hexagonal del módulo.
    - modulos.color: pasa de nombre de Tailwind ("indigo", "red"…) al color del manual en hex (#RRGGBB).
    Aplicarlo junto con el código que lee el color en hex (sello, barra superior, inicio de Core, catálogo de Módulos);
    con el código anterior el inicio de Core y el catálogo mostrarían los módulos sin color.
    Todo o nada: si algo falla no se aplica ningún cambio.
*/
SET XACT_ABORT ON;
BEGIN TRAN;

ALTER TABLE GSK.dbo.modulos ADD codigo NVARCHAR(2) NULL;

-- EXEC: la columna nueva no existe todavía cuando SQL Server compila este lote
EXEC('
    UPDATE m SET m.color = v.color, m.codigo = v.codigo
    FROM GSK.dbo.modulos m
    JOIN (VALUES
        (''Core'',         ''#4338CA'', ''CR''),   -- Plataforma
        (''InventarioTI'', ''#475569'', ''TI''),
        (''PorciKowi'',    ''#15803D'', ''PK''),   -- Granjas
        (''Sacrificio'',   ''#B91C1C'', ''SA''),   -- Planta
        (''Corte'',        ''#C2410C'', ''CT''),
        (''Produccion'',   ''#B45309'', ''PR''),
        (''Pistolas'',     ''#E11D48'', ''PI''),
        (''Alimentos'',    ''#A16207'', ''AL''),
        (''Kofanor'',      ''#7C2D12'', ''KF''),
        (''Calidad'',      ''#0F766E'', ''CA''),   -- Calidad
        (''GCS'',          ''#0E7490'', ''GC''),
        (''Embarques'',    ''#1D4ED8'', ''EM''),   -- Logística
        (''Rutas'',        ''#0369A1'', ''RT''),
        (''Posweb2'',      ''#BE185D'', ''PV''),   -- Comercial
        (''Nominas'',      ''#7C3AED'', ''NM''),   -- Personas
        (''Chat'',         ''#047857'', ''CH''),   -- Colaboración
        (''Archivos'',     ''#57534E'', ''AR''),
        (''Tablero'',      ''#A21CAF'', ''TB''),
        (''Notas'',        ''#4D7C0F'', ''NT'')
    ) v (name, color, codigo) ON v.name = m.name;
');

COMMIT;

-- Revisión: todos los módulos deben tener color en hex y código
SELECT id, name, color, codigo FROM GSK.dbo.modulos ORDER BY orden;

/*
    Para regresar (valores que había en la base de desarrollo el 2026-11-03):
    UPDATE m SET color = v.color FROM GSK.dbo.modulos m JOIN (VALUES
        ('Core','indigo'),('Nominas','purple'),('Calidad','orange'),('Sacrificio','pink'),('Alimentos','blue'),
        ('PorciKowi','red'),('Rutas','emerald'),('Produccion','amber'),('Embarques','orange'),('Pistolas','slate'),
        ('Kofanor','red'),('Posweb2','blue'),('InventarioTI','blue'),('Corte','red'),('Chat','green')
    ) v (name, color) ON v.name = m.name;
    ALTER TABLE GSK.dbo.modulos DROP COLUMN codigo;
*/
