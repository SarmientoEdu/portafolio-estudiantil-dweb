# Manual de instalación · MediAgenda (Hito 3)

Este manual instala MediAgenda **desde cero** en una computadora con Windows, usando solo los archivos del repositorio: `schema.sql`, `seed.sql`, `cambio_requerimiento.sql`, `procedimientos.sql`, `usuario.sql` y `config.example.php`.

Tiempo estimado: 15 minutos.

---

## 1. Requisitos

| Programa | Versión | Para qué |
|---|---|---|
| XAMPP | 8.2 (PHP 8.2.12 y MariaDB 10.4) | Servidor web Apache, PHP y base de datos |
| Git | cualquiera reciente | Descargar el repositorio |
| Navegador | Chrome, Edge o Firefox | Usar el sistema |

- XAMPP se descarga de <https://www.apachefriends.org>. Se instala con las opciones por defecto en `C:\xampp`.
- Git se descarga de <https://git-scm.com>. Si no se quiere instalar Git, en GitHub se puede usar **Code → Download ZIP** con la rama `benjamin/hito3`.

---

## 2. Descargar el proyecto

Abrir PowerShell y ejecutar:

```powershell
cd C:\xampp\htdocs
git clone https://github.com/bconcepcion1376/proyecto-semestral-eq05.git
cd proyecto-semestral-eq05
git switch benjamin/hito3
```

Al terminar debe existir la carpeta `C:\xampp\htdocs\proyecto-semestral-eq05` con las carpetas `sql`, `config`, `clases`, `includes`, `css` e `img`.

---

## 3. Encender Apache y MySQL

1. Abrir **XAMPP Control Panel** (`C:\xampp\xampp-control.exe`).
2. Pulsar **Start** en **Apache** y en **MySQL**.
3. Los dos nombres deben quedar con fondo **verde**.

---

## 4. Crear la base de datos

Los archivos se importan **en este orden**. Cada uno depende del anterior.

| Orden | Archivo | Qué hace |
|---|---|---|
| 1 | `sql/schema.sql` | Crea la base `mediaagenda` (utf8mb4) y sus tablas con claves primarias, foráneas, UNIQUE y CHECK. **Si la base ya existía, la borra y la crea de nuevo.** |
| 2 | `sql/seed.sql` | Carga catálogos, usuarios de prueba, médicos, horarios, pacientes y las 5 citas dictadas en clase. |
| 3 | `sql/cambio_requerimiento.sql` | Agrega la columna `motivo_cancelacion` (cambio de requerimiento de la semana 15) y muestra el reporte por motivo. |
| 4 | `sql/procedimientos.sql` | Crea los procedimientos `sp_cancelar_cita` y `sp_reporte_cancelaciones`. |
| 5 | `sql/usuario.sql` | Crea el usuario MySQL `bcc` con privilegios mínimos sobre `mediaagenda`. |

### Opción A · phpMyAdmin

1. Abrir <http://localhost/phpmyadmin>.
2. Pulsar la pestaña **Importar** (arriba, sin elegir ninguna base).
3. **Seleccionar archivo** → `sql/schema.sql` → **Importar** (botón al final de la página).
4. Repetir el paso 3 con `seed.sql`, `cambio_requerimiento.sql`, `procedimientos.sql` y `usuario.sql`, en ese orden.
5. A la izquierda debe aparecer la base **mediaagenda**.

### Opción B · Consola

Desde la carpeta del proyecto, en PowerShell:

```powershell
cd C:\xampp\htdocs\proyecto-semestral-eq05
C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 -e "source sql/schema.sql"
C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 -e "source sql/seed.sql"
C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 -e "source sql/cambio_requerimiento.sql"
C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 -e "source sql/procedimientos.sql"
C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 -e "source sql/usuario.sql"
```

### Comprobar

```powershell
C:\xampp\mysql\bin\mysql.exe -u root -e "SELECT COUNT(*) AS citas FROM mediaagenda.citas; SELECT COUNT(*) AS usuarios FROM mediaagenda.usuario; SHOW PROCEDURE STATUS WHERE Db = 'mediaagenda';"
```

Debe mostrar **5 citas**, **10 usuarios** y los **2 procedimientos**.

---

## 5. Configurar la conexión

1. En la carpeta `config`, copiar `config.example.php` y nombrar la copia **`config.php`**:

   ```powershell
   Copy-Item config\config.example.php config\config.php
   ```

2. `config.php` ya trae el usuario `bcc` y la contraseña ficticia de `usuario.sql`, así que funciona sin cambios.
3. **Recomendado:** usar una contraseña propia. Cambiarla en los dos lugares con el mismo valor:
   - en MySQL (phpMyAdmin → pestaña **SQL**):

     ```sql
     ALTER USER 'bcc'@'localhost' IDENTIFIED BY 'mi_clave_nueva';
     ```

   - en `config/config.php`, en la línea `'clave' => '...'`.

`config/config.php` está en `.gitignore`: nunca se sube al repositorio.

---

## 6. Abrir el sistema

Abrir <http://localhost/proyecto-semestral-eq05/index.php>.

Debe verse la página de inicio con el buscador y las especialidades (Cardiología, Dermatología, Ginecología & Obstetricia, Medicina general, Ortopedia y Pediatría).

### Usuarios de prueba

Todos tienen la contraseña **`Medi2026`** (con M mayúscula).

| Rol | Correo | Al entrar llega a |
|---|---|---|
| Paciente | `ana.perez@mediagenda.test` | Mi perfil |
| Recepción | `luisa.gomez@mediagenda.test` | Listado de citas |
| Médico | `ignacio.valdelomar@mediagenda.test` | Mi agenda |
| Administrador | `admin@mediagenda.test` | Panel administrativo |

También se puede crear una cuenta de paciente con el botón **Registrarse**.

### Prueba rápida

1. Entrar como **Recepción**: el listado muestra **5 citas**.
2. Abrir **Reporte de cancelaciones** con el mes 2026-12: aparece 1 cancelación por *paciente* en *Pediatría*.
3. Entrar como **Administrador** → menú **Horarios**: se ve el horario de cada médico.

---

## 7. Problemas frecuentes

| Problema | Causa | Solución |
|---|---|---|
| Apache no enciende (queda en rojo) | Otro programa usa el puerto 80 (IIS, Skype, otro servidor) | Cerrar ese programa, o en XAMPP **Config → httpd.conf** cambiar `Listen 80` por `Listen 8080` y abrir `http://localhost:8080/proyecto-semestral-eq05/` |
| MySQL no enciende | Otro MySQL ya usa el puerto 3306 | Detener el otro servicio MySQL en *Servicios* de Windows, o cambiar el puerto en **Config → my.ini** |
| Sale "No fue posible conectar con el sistema." | La contraseña de `config.php` no coincide con la de `bcc`, o MySQL está apagado | Revisar que MySQL esté en verde y repetir el paso 5: la clave de `config.php` debe ser la misma de `usuario.sql` o del `ALTER USER` |
| Página en blanco o error 500 | Falta el archivo `config/config.php` | Repetir el paso 5 (copiar `config.example.php` como `config.php`) |
| `ERROR 1007: database exists` | Se intentó crear una base que ya existía | `schema.sql` ya la borra; si se usa otra base, borrarla antes en phpMyAdmin |
| Tildes y ñ se ven como `Ã­` | Se importó sin utf8mb4 | Volver a importar con la opción B, que incluye `--default-character-set=utf8mb4` |
| `Correo o contraseña incorrectos` con un usuario de prueba | Contraseña mal escrita | Es `Medi2026`, con M mayúscula |
| La página no existe (404) | La carpeta no está en `htdocs` o tiene otro nombre | Debe ser `C:\xampp\htdocs\proyecto-semestral-eq05` |

---

## 8. Registro de prueba del manual

El enunciado pide que este manual lo pruebe alguien ajeno al equipo.

| Campo | Valor |
|---|---|
| Nombre de quien probó | |
| Fecha | |
| Sistema operativo | |
| ¿Se instaló siguiendo solo este manual? (sí / no) | |
| Pasos donde tuvo dudas o errores | |
| Observaciones | |
