# Respaldo y restauración de la base de datos

## Requisitos

- XAMPP con MySQL encendido.
- Se usa el usuario `root` porque es una tarea de administración. El usuario `bcc` de la aplicación solo tiene SELECT, INSERT, UPDATE, DELETE y EXECUTE, y no le alcanza para exportar.
- Los respaldos se guardan en `C:\respaldos`, fuera del repositorio, porque tienen datos personales y hashes de contraseñas. La carpeta se crea una sola vez desde PowerShell:

```powershell
New-Item -ItemType Directory -Force C:\respaldos
```

## 1. Respaldo

```powershell
C:\xampp\mysql\bin\mysqldump.exe -u root --routines --triggers --default-character-set=utf8mb4 --result-file=C:\respaldos\mediaagenda_2026-12-02.sql mediaagenda
```

- `mysqldump`: genera un archivo .sql con la estructura y los datos.
- `--routines --triggers`: también guarda los procedimientos almacenados.
- `--default-character-set=utf8mb4`: conserva tildes, ñ y apóstrofos (ej. Núñez-O'Hara).
- `--result-file`: escribe el archivo directamente. En PowerShell no se usa `>` porque guarda en otra codificación.

## 2. Restauración

Se restaura en una base aparte para probar sin arriesgar la base real.

```powershell
C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE mediaagenda_restaurada CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 mediaagenda_restaurada -e "source C:/respaldos/mediaagenda_2026-12-02.sql"
```

- `source` ejecuta dentro de MySQL todas las instrucciones del archivo.
- En la captura aparece el error 1007 porque la base de prueba ya existía de un intento anterior. Estaba vacía, así que se usó igual.

## 3. Verificación

```powershell
C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 -e "SELECT COUNT(*) AS citas FROM mediaagenda_restaurada.citas; SELECT COUNT(*) AS pacientes FROM mediaagenda_restaurada.paciente;"
```

Resultado: **5 citas y 17 pacientes**, los mismos que tenía la base original al momento del respaldo.

## Evidencia

![Restauración exitosa](validacion/restauracion.png)
