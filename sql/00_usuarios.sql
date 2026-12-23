-- Ejecutar como administrador de MySQL. Las contraseñas son de ejemplo para el taller.
CREATE DATABASE IF NOT EXISTS mantenimiento CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci;

CREATE USER IF NOT EXISTS 'app_mant'@'localhost' IDENTIFIED BY 'app_mant_demo';
GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE ON mantenimiento.* TO 'app_mant'@'localhost';

-- Cuenta de solo lectura para la consulta de verificación con MySQLi.
CREATE USER IF NOT EXISTS 'lector_mant'@'localhost' IDENTIFIED BY 'lector_demo';
GRANT SELECT ON mantenimiento.* TO 'lector_mant'@'localhost';

-- Base aparte para las pruebas automáticas.
CREATE DATABASE IF NOT EXISTS mantenimiento_pruebas CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci;
GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE ON mantenimiento_pruebas.* TO 'app_mant'@'localhost';
GRANT SELECT ON mantenimiento_pruebas.* TO 'lector_mant'@'localhost';
