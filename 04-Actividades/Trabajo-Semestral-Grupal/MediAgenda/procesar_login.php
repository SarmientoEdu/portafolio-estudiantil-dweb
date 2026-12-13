<?php
define('APP_ACCESO', true);
require_once 'includes/funciones.php'; // Ya incluye session_start()
//require_once 'config/datos_demo.php';
require_once 'clases/Conexion.php';
require_once 'clases/Validador.php';
require_once 'clases/Usuario.php';

// Este script solo acepta el envío del formulario (POST)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('login.php');
}

// El correo se lee con trim(); la contraseña tal cual (un espacio puede ser parte de ella)
$correo = trim($_POST['correo'] ?? '');
$clave  = $_POST['clave'] ?? '';

// Validación de los campos
$validador = new Validador();
$validador->requerido('correo', $correo, 'Correo electrónico');
$validador->correo('correo', $correo, 'Correo electrónico');
$validador->requerido('clave', $clave, 'Contraseña');

// Verificación de la cuenta contra la base de datos (consulta preparada)
if (!$validador->hayErrores()) {
    $acceso_valido = false;
    $pdo = Conexion::obtener();

    $sql = 'SELECT u.id_usuario, u.nombre, u.apellido, u.clave_hash, r.descripcion AS rol
            FROM usuario u
            JOIN rol r ON r.id_rol = u.id_rol
            WHERE u.correo = ? AND u.activo = 1';
    $consulta = $pdo->prepare($sql);
    $consulta->execute([$correo]);
    $datos = $consulta->fetch(PDO::FETCH_ASSOC);

    if ($datos !== false) {
        $usuario = new Usuario($correo, $datos['nombre'] . ' ' . $datos['apellido'], $datos['rol'], $datos['clave_hash']);
        $acceso_valido = $usuario->verificarClave($clave);
    }
    // Mensaje genérico: no se dice si lo que falló fue el correo o la contraseña
    $validador->regla('clave', $acceso_valido, 'Correo o contraseña incorrectos.');
}

// Con errores: se vuelve al login con los mensajes y el correo (la contraseña NUNCA se guarda)
if ($validador->hayErrores()) {
    $_SESSION['errores_login'] = $validador->getErrores();
    $_SESSION['correo_login'] = $correo;
    redirigir('login.php');
}

// Acceso correcto: se crea un id de sesión nuevo (evita la fijación de sesión)
session_regenerate_id(true);
$_SESSION['id_usuario'] = $datos['id_usuario'];

// Acceso correcto: se guardan en la sesión los datos que usa menu.php
$_SESSION['rol'] = $usuario->getRol();
$_SESSION['nombre'] = $usuario->getNombre();
$_SESSION['correo'] = $usuario->getCorreo();

// El médico ve "Mi agenda" y el paciente "Mis citas": se guarda quién es cada uno
$_SESSION['medico'] = $datos['medico'] ?? '';
$_SESSION['expediente'] = $datos['expediente'] ?? '';

// Auditoría: queda registrado quién entró y cuándo
$aud = $pdo->prepare('INSERT INTO auditoria (id_usuario, rol, accion, tabla_afectada, id_registro, ruta)
                      VALUES (?, ?, ?, ?, ?, ?)');
$aud->execute([$datos['id_usuario'], $usuario->getRol(), 'login', 'usuario', $datos['id_usuario'], 'procesar_login.php']);

// Cada rol va a su página de inicio: el admin al panel, el paciente a su perfil,
// y recepción y médico a la agenda (Citas)
if ($usuario->getRol() === 'admin') {
    redirigir('panel.php');
}
if ($usuario->getRol() === 'paciente') {
    redirigir('perfil.php');
}
redirigir('principal_listado.php');