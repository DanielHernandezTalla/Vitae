/*
    Vitae · Tareas que se repiten (rediseño móvil, fase R4)
    tasks.repeat         Cada cuánto se repite: daily (cada día), weekdays (lunes a viernes), weekly, biweekly
                         (cada 2 semanas), monthly, yearly. NULL = no se repite.
    tasks.next_task_id   Al completar una que se repite se crea la siguiente y aquí queda su id: así no se duplica
                         si se reabre y se vuelve a completar (al reabrirla se quita la siguiente si sigue sin tocar).
                         Sin llave foránea: es solo una referencia dentro de las tareas del mismo usuario.
    Repetible: solo agrega lo que falte.
*/
:setvar BD VITAE
USE [$(BD)];
SET NOCOUNT ON;
SET XACT_ABORT ON;

IF COL_LENGTH('dbo.tasks', 'repeat') IS NULL
    ALTER TABLE dbo.tasks ADD [repeat] NVARCHAR(10) NULL
        CONSTRAINT CK_tasks_repeat CHECK ([repeat] IN (N'daily', N'weekdays', N'weekly', N'biweekly', N'monthly', N'yearly'));

IF COL_LENGTH('dbo.tasks', 'next_task_id') IS NULL
    ALTER TABLE dbo.tasks ADD next_task_id BIGINT NULL;

PRINT N'tareas que se repiten listo';
