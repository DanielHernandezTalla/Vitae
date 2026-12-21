-- Nombre de la base: cámbialo solo aquí (USE). instalar-mysql.ps1 lo reescribe.
USE VITAE;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
/*
    Vitae · Tareas que se repiten (rediseño móvil, fase R4) · MySQL 8 / MariaDB
    tasks.repeat         Cada cuánto se repite: daily (cada día), weekdays (lunes a viernes), weekly, biweekly
                         (cada 2 semanas), monthly, yearly. NULL = no se repite.
    tasks.next_task_id   Al completar una que se repite se crea la siguiente y aquí queda su id: así no se duplica
                         si se reabre y se vuelve a completar (al reabrirla se quita la siguiente si sigue sin tocar).
                         Sin llave foránea: es solo una referencia dentro de las tareas del mismo usuario.
    Repetible: solo agrega lo que falte. Cada columna se revisa en information_schema y el ALTER se arma con PREPARE.
*/

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tasks' AND COLUMN_NAME = 'repeat') = 0,
    'ALTER TABLE tasks ADD COLUMN `repeat` VARCHAR(10) NULL, ADD CONSTRAINT CK_tasks_repeat CHECK (`repeat` IN (''daily'', ''weekdays'', ''weekly'', ''biweekly'', ''monthly'', ''yearly''))',
    'DO 0');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tasks' AND COLUMN_NAME = 'next_task_id') = 0,
    'ALTER TABLE tasks ADD COLUMN next_task_id BIGINT NULL',
    'DO 0');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SELECT 'tareas que se repiten listo' AS resultado;
