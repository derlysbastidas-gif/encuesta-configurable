-- MariaDB ejecuta este archivo solo al crear el volumen por primera vez.
CREATE DATABASE IF NOT EXISTS encuesta_test
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON encuesta_test.* TO 'encuesta'@'%';
