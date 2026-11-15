/*
    Notas · Pantalla de origen (base NOTAS)
    Una nota puede ir ligada a una pantalla de GSK; aparece en el botón de notas de esa pantalla.
    - notas.ruta: nombre de la ruta de Laravel (datos.users.show). Identifica la PANTALLA, no el registro: la nota
      aparece en el detalle de cualquier usuario.
    - notas.url: URL exacta donde se creó o se ligó (para el enlace "ir a la pantalla").
    - notas.etiqueta: nombre para mostrar (Core · Usuarios).
    Todo NULL = nota normal, sin pantalla.

    Se puede correr varias veces: solo agrega lo que falte. No usa GO.
*/
USE NOTAS;

IF COL_LENGTH('dbo.notas', 'ruta') IS NULL
    ALTER TABLE dbo.notas ADD ruta VARCHAR(150) NULL;

IF COL_LENGTH('dbo.notas', 'url') IS NULL
    ALTER TABLE dbo.notas ADD url NVARCHAR(1000) NULL;

IF COL_LENGTH('dbo.notas', 'etiqueta') IS NULL
    ALTER TABLE dbo.notas ADD etiqueta NVARCHAR(200) NULL;

IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name = 'ix_nota_ruta' AND object_id = OBJECT_ID('dbo.notas'))
    EXEC('CREATE INDEX ix_nota_ruta ON dbo.notas (ruta) WHERE ruta IS NOT NULL');

-- Revisión
SELECT COL_LENGTH('dbo.notas', 'ruta') AS ruta, COL_LENGTH('dbo.notas', 'url') AS url, COL_LENGTH('dbo.notas', 'etiqueta') AS etiqueta;   -- 150, 2000, 400
