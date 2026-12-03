-- Nombre de la base: cámbialo solo aquí (USE). instalar-mysql.ps1 lo reescribe.
USE VITAE;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
/*
    Vitae · Columnas de Vitae en users · MySQL 8 / MariaDB
    timezone  Zona horaria del usuario: "hoy" se calcula con ella (UserClock).
    currency  Moneda (MXN).
    locale    Idioma (es_MX).
    daily_tip Frase del día de la rutina ("Tip extra").
    theme     Apariencia: auto (sigue al sistema), light o dark.
    Repetible: solo agrega lo que falte. MySQL no tiene ADD COLUMN IF NOT EXISTS: cada columna se revisa en
    information_schema y el ALTER se arma con PREPARE ('DO 0' cuando ya existe). Cada ALTER confirma solo.
*/

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'timezone') = 0,
    'ALTER TABLE users ADD COLUMN timezone VARCHAR(64) NOT NULL DEFAULT ''America/Hermosillo''',
    'DO 0');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'currency') = 0,
    'ALTER TABLE users ADD COLUMN currency CHAR(3) NOT NULL DEFAULT ''MXN''',
    'DO 0');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'locale') = 0,
    'ALTER TABLE users ADD COLUMN locale VARCHAR(8) NOT NULL DEFAULT ''es_MX''',
    'DO 0');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'daily_tip') = 0,
    'ALTER TABLE users ADD COLUMN daily_tip VARCHAR(255) NULL',
    'DO 0');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'theme') = 0,
    'ALTER TABLE users ADD COLUMN theme VARCHAR(8) NOT NULL DEFAULT ''auto'', ADD CONSTRAINT CK_users_theme CHECK (theme IN (''auto'', ''light'', ''dark''))',
    'DO 0');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;
