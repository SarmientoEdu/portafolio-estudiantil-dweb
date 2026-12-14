<?php
define('APP_ACCESO', true);
require_once 'includes/funciones.php';
require_once 'clases/Conexion.php';

// Solo recepción y administración pueden cancelar (se verifica en el servidor)
exigir_rol(['recepcion', 'admin']);

// Solo se acepta POST: una cancelación nunca se hace con un enlace (GET)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('principal_listado.php');
}

// Token CSRF: confirma que el formulario salió de nuestra página
if (!verificar_token_csrf($_POST['token_csrf'] ?? '')) {
    redirigir('error.php?codigo=403');
}

// Datos del formulario: el id como entero y el motivo solo si está en la lista
$id_cita = (int) ($_POST['id_cita'] ?? 0);
$motivo  = $_POST['motivo'] ?? '';
if ($id_cita <= 0 || !in_array($motivo, ['paciente', 'medico', 'clinica'], true)) {
    redirigir('principal_listado.php');
}

// Procedimiento con transacción, llamado con CALL y parámetros preparados
try {
    $pdo = Conexion::obtener();
    $consulta = $pdo->prepare('CALL sp_cancelar_cita(?, ?, ?, ?)');
    $consulta->execute([$id_cita, $motivo, $_SESSION['id_usuario'], $_SESSION['rol']]);
    $consulta->closeCursor();
} catch (PDOException $e) {
    error_log($e->getMessage());
    redirigir('error.php?codigo=500');
}

// Si el formulario vino del detalle, se regresa a esa cita con un mensaje; si no, al listado
if (($_POST['volver'] ?? '') === 'detalle') {
    $_SESSION['mensaje_exito'] = 'La cita CIT-' . str_pad($id_cita, 4, '0', STR_PAD_LEFT) . ' se canceló.';
    redirigir('principal_detalle.php?id=' . $id_cita);
}
redirigir('principal_listado.php');