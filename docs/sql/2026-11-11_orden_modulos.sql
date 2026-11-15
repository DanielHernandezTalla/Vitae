/*
  Orden de los módulos según el flujo de la empresa (base GSK, tabla modulos).

  Operación:  PorciKowi (granja) → [GenetiKowi, futuro: 20] → Alimentos (pesaje en la entrada de planta)
              → Sacrificio → Corte → Producción → Calidad → Kofanor (residuo de planta, otra empresa)
              → Embarques → Rutas → Posweb2 (venta en tiendas) → Crédito (cobranza)
  Soporte:    Nóminas → InventarioTI → Core
  Utilerías:  Herramientas (Chat, Archivos, Notas…) al final; si más adelante absorbe Core, no hay que mover nada

  De 10 en 10 para poder meter módulos nuevos en medio. Pistolas no se toca (se quitará aparte).
  Solo cambia la columna orden. Se puede correr más de una vez.
*/
UPDATE m
SET orden = o.orden,
    updated_at = GETDATE()
FROM dbo.modulos m
JOIN (VALUES
    ('porcikowi',     10),
    -- ('genetikowi', 20),  reservado
    ('alimentos',     30),
    ('sacrificio',    40),
    ('corte',         50),
    ('produccion',    60),
    ('calidad',       70),
    ('kofanor',       80),
    ('embarques',     90),
    ('rutas',        100),
    ('posweb2',      110),
    ('credito',      120),
    ('nominas',      130),
    ('inventarioti', 140),
    ('core',         150),
    ('herramientas', 160)
) AS o(nombre, orden) ON LOWER(m.name) = o.nombre;

-- Revisión
SELECT orden, name, activo FROM dbo.modulos ORDER BY orden;
