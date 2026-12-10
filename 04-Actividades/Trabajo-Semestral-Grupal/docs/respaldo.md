# Procedimiento de Respaldo y Restauración de Base de Datos · INVENTRA

**Base de datos:** `inventra_db`  
**Motor:** MySQL / MariaDB (XAMPP)  
**Herramientas:** `mysqldump` y cliente de línea de comandos `mysql`  

---

## 1. Generación de Respaldo (`mysqldump`)

Para obtener una copia completa de la base de datos `inventra_db` —incluyendo estructura de tablas, registros, codificación `utf8mb4` y los procedimientos almacenados (`sp_registrar_movimiento` y `sp_reporte_stock_bajo_ubicacion`)— se utiliza el parámetro `--routines` desde la terminal.

### Comando ejecutado (Windows / XAMPP)
```bash
C:\xampp\mysql\bin\mysqldump.exe -u root --routines --triggers --default-character-set=utf8mb4 inventra_db > C:\xampp\htdocs\proyecto-semestral-equipo06\sql\inventra_db_backup.sql