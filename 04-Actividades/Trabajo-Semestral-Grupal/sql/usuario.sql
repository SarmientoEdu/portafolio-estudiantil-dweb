-- sql/usuario.sql
-- Creación de usuario dedicado con privilegios mínimos para INVENTRA (sin usar root)

CREATE USER IF NOT EXISTS 'inventra_user'@'localhost' IDENTIFIED BY 'Inventra2026!Segura';

-- Otorgar únicamente permisos de manipulación de datos y ejecución de procedimientos
GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE
ON inventra_db.*
TO 'inventra_user'@'localhost';

FLUSH PRIVILEGES;