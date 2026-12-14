DROP USER IF EXISTS 'bcc'@'localhost';
CREATE USER 'bcc'@'localhost' IDENTIFIED BY 'Clave_Ficticia_2026';
GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE ON mediaagenda.* TO 'bcc'@'localhost';