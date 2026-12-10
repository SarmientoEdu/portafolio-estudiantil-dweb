# INVENTRA · Sistema de Gestión de Inventario para Pequeños Negocios de Comida

**Equipo 06** · Proyecto Semestral de Desarrollo Web (Hito #3)  
**Stack Tecnológico:** PHP 8.2, MySQL / MariaDB (PDO), HTML5, CSS3, Apache 

## Integrantes

- Marlon Medina
- Carlos Coba
- Edison Centella
- Wai Chung

## 1. Descripción General del Sistema

**INVENTRA** es una aplicación web orientada a objetos desarrollada en PHP y MySQL para administrar el inventario operativo de pequeños negocios de alimentos. Permite controlar existencias en tiempo real por ubicación física, registrar recepciones de mercancía (entradas) y despachos por consumo o merma (salidas), gestionar proveedores, emitir alertas preventivas de stock mínimo y fecha de vencimiento, y auditar todas las operaciones críticas bajo control de acceso basado en roles (RBAC).

### Características Principales Implementadas (Hito #3)
* **Persistencia Relacional (3FN):** Base de datos `inventra_db` en motor `InnoDB` (`utf8mb4_unicode_ci`) compuesta por 7 tablas (`usuarios`, `categorias`, `proveedores`, `productos`, `producto_proveedor`, `movimientos` y `auditoria`).
* **Seguridad Aplicativa (OWASP Top 10):**
  * Prevención de **Inyección SQL** mediante consultas preparadas nativas (`PDO::prepare` con `EMULATE_PREPARES => false`) y listas blancas para columnas de ordenamiento (`ORDER BY`).
  * Prevención de **XSS** mediante escape sistemático en salida HTML (`htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`) a través de la función auxiliar `e()`.
  * **Control de Acceso en Servidor (RBAC):** Verificación de sesión activa y permisos por rol (`administrador`, `encargado`, `recepcionista`) en cada vista y controlador mediante `verificarAcceso()`.
  * **Gestión Segura de Sesiones:** Verificación de contraseñas con `password_verify()`, regeneración de identificador tras el login (`session_regenerate_id(true)`), cookies con `SameSite=Lax` y cabeceras `Cache-Control: no-store` al cerrar sesión.
  * **Protección contra CSRF / Acciones Destructivas por GET:** Toda creación, edición, cambio de estado y eliminación se procesa exclusivamente mediante solicitudes `POST`.
  * **Principio de Mínimo Privilegio en BD:** Conexión mediante usuario dedicado (`inventra_user`) restringido únicamente a `SELECT, INSERT, UPDATE, DELETE, EXECUTE` sobre `inventra_db` (sin uso de `root`), con credenciales reales excluidas en `.gitignore`.
* **Lógica Transaccional y Reportes en Base de Datos:**
  * `sp_registrar_movimiento`: Procedimiento almacenado con `START TRANSACTION`, bloqueo `FOR UPDATE`, validación de caducidad y stock suficiente, actualización atómica de existencias y registro en `auditoria` con `ROLLBACK` automático ante errores.
  * `sp_reporte_stock_bajo_ubicacion`: Procedimiento almacenado que lista los productos con `stock < minimo` ordenados por ubicación física en bodega.

---

## 2. Requisitos del Entorno

* **Servidor Web:** Apache 2.4+ (XAMPP, Laragon o LAMP)
* **PHP:** Versión 8.1 o superior (probado en PHP 8.2.12) con extensión `pdo_mysql` habilitada
* **Base de Datos:** MySQL 8.0+ o MariaDB 10.4+ con soporte para `InnoDB`, `utf8mb4` y rutinas almacenadas
* **Navegador Web:** Google Chrome, Microsoft Edge, Mozilla Firefox o Safari actualizado

---

## 3. Manual de Instalación Paso a Paso (Desde Cero)

### Paso 1: Clonar el repositorio en el directorio raíz del servidor web
```bash
cd C:\xampp\htdocs
git clone https://github.com/waixchung/proyecto-semestral-equipo06.git proyecto-semestral-equipo06
cd proyecto-semestral-equipo06
```

### Paso 2: Crear la base de datos e importar los scripts SQL
Inicia **Apache** y **MySQL** en XAMPP. Abre **phpMyAdmin** (`http://localhost/phpmyadmin`) o el cliente de línea de comandos `mysql` y ejecuta los scripts en el siguiente orden exacto:

1. **Crear la base de datos `inventra_db`:**
   ```sql
   CREATE DATABASE IF NOT EXISTS inventra_db
     CHARACTER SET utf8mb4
     COLLATE utf8mb4_unicode_ci;
   USE inventra_db;
   ```
2. **Importar `sql/schema.sql`:** Crea las 7 tablas normalizadas en 3FN con claves primarias, foráneas, restricciones `CHECK` y la columna `ubicacion` en `productos`.
3. **Importar `sql/seed.sql`:** Carga los usuarios iniciales con hash seguro, categorías, proveedores, relaciones N:M (`producto_proveedor`), movimientos de ejemplo y los 5 registros base (`PR-0511` a `PR-0515`).
4. **Importar `sql/procedimientos.sql`:** Crea los procedimientos almacenados `sp_registrar_movimiento` y `sp_reporte_stock_bajo_ubicacion`.
5. **Importar `sql/usuario.sql`:** Crea el usuario dedicado `inventra_user`@`localhost` con privilegios mínimos (`SELECT, INSERT, UPDATE, DELETE, EXECUTE`) sobre `inventra_db`.

*(Alternativa desde terminal Windows / XAMPP):*
```bash
C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE IF NOT EXISTS inventra_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
C:\xampp\mysql\bin\mysql.exe -u root inventra_db < sql\schema.sql
C:\xampp\mysql\bin\mysql.exe -u root inventra_db < sql\seed.sql
C:\xampp\mysql\bin\mysql.exe -u root inventra_db < sql\procedimientos.sql
C:\xampp\mysql\bin\mysql.exe -u root < sql\usuario.sql
```

### Paso 3: Configurar credenciales de conexión (`config/config.php`)
El archivo real `config/config.php` está excluido del control de versiones mediante `.gitignore` para no exponer credenciales. Para habilitar la conexión en el entorno local:

1. Copia la plantilla `config/config.example.php` como **`config/config.php`**:
   ```bash
   copy config\config.example.php config\config.php
   ```
2. Abre `config/config.php` y coloca las credenciales del usuario dedicado definido en `sql/usuario.sql`:
   ```php
   <?php
   defined('APP_ACCESO') or exit('Acceso denegado');

   return [
       'host'    => 'localhost',
       'bd'      => 'inventra_db',
       'usuario' => 'inventra_user',
       'clave'   => 'Inventra2026!Segura'
   ];
   ```

### Paso 4: Ejecutar y verificar la aplicación
Abre tu navegador e ingresa a:
```text
http://localhost/proyecto-semestral-equipo06/inicio-sesion.php
```

---

## 4. Credenciales de Prueba por Rol

Todas las cuentas semilla utilizan la contraseña de prueba: **`P4$$w0rd2026.`**

| Rol | Usuario | Correo Electrónico | Alcance y Permisos en el Sistema |
| :--- | :--- | :--- | :--- |
| **Administrador** | Waix | `wai.chung@utp.ac.pa` | Acceso total: dashboards, inventario, CRUD de productos y proveedores, recepciones, salidas, historial CSV, reporte por ubicación y bitácora de auditoría. |
| **Encargado** | Luis Pérez | `encargado@ejemplo.com` | Gestión de productos y proveedores, registro de salidas (con bloqueo de vencidos), historial de movimientos y reporte de stock bajo por ubicación. |
| **Recepcionista** | Ana Gómez | `recepcionista@ejemplo.com` | Registro de recepción de mercancía (entradas multi-línea), consulta de catálogo de productos, consulta de proveedores e historial de movimientos. |

---

## 5. Procedimiento de Respaldo y Restauración (`mysqldump`)

Para asegurar la continuidad operativa y el resguardo íntegro de los datos, la estructura y los procedimientos almacenados, se emplean las herramientas nativas de MySQL desde la consola:

### Generación del respaldo completo
```bash
C:\xampp\mysql\bin\mysqldump.exe -u root --routines --triggers --default-character-set=utf8mb4 inventra_db > C:\xampp\htdocs\proyecto-semestral-equipo06\sql\inventra_db_backup.sql
```
* `--routines`: Asegura que las definiciones de `sp_registrar_movimiento` y `sp_reporte_stock_bajo_ubicacion` queden incluidas en el archivo `.sql`.
* `--default-character-set=utf8mb4`: Conserva intactos acentos, letras `ñ` y caracteres especiales.

### Restauración desde cero y verificación
```bash
C:\xampp\mysql\bin\mysql.exe -u root -e "DROP DATABASE IF EXISTS inventra_db; CREATE DATABASE inventra_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 inventra_db < C:\xampp\htdocs\proyecto-semestral-equipo06\sql\inventra_db_backup.sql
C:\xampp\mysql\bin\mysql.exe -u root -e "USE inventra_db; SHOW TABLES; SHOW PROCEDURE STATUS WHERE Db = 'inventra_db';"
```

---

## 6. Estructura del Repositorio

```text
proyecto-semestral-equipo06/
├── clases/
│   ├── Auditoria.php               # Registro de eventos de seguridad y CRUD en BD
│   ├── Conexion.php                # Conexión singleton PDO con manejo seguro de excepciones
│   ├── Producto.php                # Modelo POO de productos, filtros, paginación y SP de ubicación
│   ├── Proveedor.php               # Modelo POO de proveedores y control de integridad referencial
│   └── Validador.php               # Validaciones de entrada en servidor
├── config/
│   └── config.example.php          # Plantilla de configuración de conexión (config.php ignorado)
├── css/
│   └── estilos.css                 # Hoja de estilos institucional del proyecto
├── docs/
│   ├── diagrama_er.png             # Diagrama Entidad-Relación exportado desde MySQL Workbench
│   ├── informe_final.pdf           # Informe técnico consolidado del Hito #3
│   ├── matriz_responsabilidades.pdf# Matriz de trazabilidad y revisión cruzada
│   ├── pruebas_seguridad.pdf       # Evidencias de los 12 casos de prueba de seguridad
│   └── respaldo.md                 # Procedimiento documentado de mysqldump y restauración
├── includes/
│   ├── encabezado.php              # Cabecera común y metadatos HTML
│   ├── funciones.php               # Helpers de seguridad: e(), limpiarEntrada(), verificarAcceso()
│   ├── menu.php                    # Navegación lateral dinámica según rol autenticado
│   └── pie.php                     # Pie de página institucional
├── sql/
│   ├── schema.sql                  # Estructura DDL de las 7 tablas en 3FN
│   ├── seed.sql                    # Datos semilla y registros PR-0511 a PR-0515
│   ├── procedimientos.sql          # SP transaccional sp_registrar_movimiento y reporte por ubicación
│   └── usuario.sql                 # Creación de usuario dedicado inventra_user con privilegios mínimos
├── dashboard-administrador.php     # Panel de supervisión, alertas y auditoría reciente
├── dashboard-encargado.php         # Panel operativo de indicadores diarios, salidas y alertas
├── dashboard-recepcionista.php     # Panel de recepciones y consulta rápida de catálogo
├── gestion-productos.php           # Listado, búsqueda, paginación y vista de stock bajo por ubicación
├── formulario-producto.php         # Formulario de creación y edición de productos
├── detalle-producto.php            # Ficha técnica con JOIN de proveedores (N:M) y movimientos
├── listado-inventario.php          # Consulta general de existencias y estados de vencimiento
├── gestion-proveedores.php         # Listado y control de estado activo/inactivo de proveedores
├── formulario-proveedor.php        # Formulario de alta, edición y consulta de proveedores
├── recepcion-mercancia.php         # Formulario dinámico multi-línea para entradas de mercancía
├── registro-salida.php             # Formulario de salida con validación de stock y caducidad
├── historial-movimientos.php       # Historial filtrable de entradas/salidas y exportación CSV
├── inicio-sesion.php               # Pantalla de autenticación
├── cerrar-sesion.php               # Destrucción segura de sesión y registro en auditoría
├── acceso-denegado.php             # Página de respuesta HTTP 403 ante accesos no autorizados
├── procesar_inicio_sesion.php      # Validación de credenciales con password_verify()
├── procesar_producto.php           # Controlador POST CRUD de productos
├── procesar_proveedor.php          # Controlador POST CRUD de proveedores
├── procesar_recepcion.php          # Controlador POST de entradas (CALL sp_registrar_movimiento)
├── procesar_salida.php             # Controlador POST de salidas (CALL sp_registrar_movimiento)
├── bitacora.md                     # Bitácora cronológica de sesiones de desarrollo
├── .gitignore                      # Exclusión de config/config.php, logs y respaldos temporales
└── README.md                       # Documentación principal e instrucciones de despliegue
```

---

## 7. Distribución del Equipo y Flujo Git (Hito #3)

| Integrante | Rol Asignado | Rama de Trabajo | Revisor de PR |
| :--- | :--- | :--- | :--- |
| **Wai Chung** | Líder de Proyecto y Repositorio | `int1/repo-config-seguridad` | Integrante 1 |
| **Edison Centella** | Desarrollo: BD y Entidad Principal (`productos`) | `int2/bd-productos` | Integrante 2 |
| **Marlon Medina** | Diseño, UX y Segunda Entidad (`proveedores`) | `int3/crud-secundario-ui` | Integrante 3 |
| **Carlos Coba** | Calidad, Seguridad, Auditoría y Documentación | `int4/auditoria-sp-docs` | Integrante 4 |

---

## 8. Declaración Formal de Uso de Herramientas de Inteligencia Artificial

En cumplimiento con los lineamientos éticos y académicos de la Universidad Tecnológica de Panamá (UTP), el Equipo 06 declara de manera transparente el uso de inteligencia artificial generativa (**Google Gemini**) como herramienta de asistencia técnica durante el desarrollo del Hito #3, bajo supervisión, revisión crítica y validación directa de todos los integrantes:

1. **Propósito y Alcance del Uso:**
   * Apoyo en la refactorización de consultas hacia sentencias preparadas nativas con **PDO** (`clases/Conexion.php`, `clases/Producto.php`, `clases/Proveedor.php`) y estructuración de procedimientos almacenados transaccionales (`sp_registrar_movimiento` y `sp_reporte_stock_bajo_ubicacion`).
   * Verificación de controles defensivos alineados a **OWASP Top 10** (escape de salida contra XSS mediante `htmlspecialchars`, listas blancas en cláusulas `ORDER BY`, regeneración de ID de sesión y validación de roles en servidor).
   * Asistencia en la redacción y estructuración de documentación técnica (`README.md`, `bitacora.md`).
2. **Validación y Autoría del Equipo:**
   * Ningún fragmento generado fue integrado sin antes ser comprendido, adaptado a las reglas de negocio del proyecto INVENTRA y probado localmente en entorno XAMPP/MySQL por los miembros del equipo.
   * Ningún fragmento generado fue integrado de manera directa. Cada consulta realizada a la herramienta fue utilizada como base y adaptada a las necesidades y requerimientos del proyecto.
   * Todos los integrantes del equipo conocen la arquitectura de la base de datos, las consultas SQL, los procedimientos almacenados y los controles de seguridad implementados, asumiendo plena responsabilidad técnica sobre el producto entregado.
