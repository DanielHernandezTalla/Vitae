/*
    Notas · Estilo de hoja y checklist (base NOTAS)
    - notas.hoja: fondo de la nota, como hoja de cuaderno: lisa, rayada, cuadricula, puntos.
    - notas.lista: checklist de la nota en JSON: [{"id":"a1b2","texto":"Comprar material","hecho":false}, ...].
      NULL o [] si la nota no tiene lista. Va dentro de la nota (no en otra tabla) porque se guarda junto con el texto.

    Se puede correr varias veces: solo agrega lo que falte. No usa GO.
*/
USE NOTAS;

IF COL_LENGTH('dbo.notas', 'hoja') IS NULL
    ALTER TABLE dbo.notas ADD hoja VARCHAR(20) NOT NULL CONSTRAINT df_nota_hoja DEFAULT 'lisa';

IF COL_LENGTH('dbo.notas', 'lista') IS NULL
    ALTER TABLE dbo.notas ADD lista NVARCHAR(MAX) NULL;

-- Revisión
SELECT COL_LENGTH('dbo.notas', 'hoja') AS hoja, COL_LENGTH('dbo.notas', 'lista') AS lista;   -- 20 y -1
