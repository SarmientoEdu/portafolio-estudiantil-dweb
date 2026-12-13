<?php
define('APP_ACCESO', true);
require_once 'includes/funciones.php';

// Solo recepción y administración pueden reprogramar (igual que cancelar; se verifica en el servidor)
exigir_rol(['recepcion', 'admin']);

// $citas, $horarios, $feriados, $ausencias, $estados y $pdo, leídos de la base
require_once 'includes/datos_bd.php';
require_once 'clases/Validador.php';

// Solo se acepta POST: un cambio de datos nunca se hace con un enlace (GET)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('principal_listado.php');
}

// Token CSRF: confirma que el formulario salió de nuestra página
if (!verificar_token_csrf($_POST['token_csrf'] ?? '')) {
    redirigir('error.php?codigo=403');
}

// Datos del formulario: el id como entero; fecha y hora se validan abajo
$id_cita = (int) ($_POST['id_cita'] ?? 0);
$fecha   = trim($_POST['fecha'] ?? '');
$hora    = trim($_POST['hora'] ?? '');

// La cita debe existir: $citas usa como clave el código CIT-000N (lista blanca)
$codigo = 'CIT-' . str_pad($id_cita, 4, '0', STR_PAD_LEFT);
if (!isset($citas[$codigo])) {
    redirigir('error.php?codigo=404');
}
$actual      = $citas[$codigo];
$medico      = $actual['medico'];   // el médico sale de la base, no del formulario
$url_detalle = 'principal_detalle.php?id=' . $id_cita;

// Misma regla que en el detalle: solo citas activas y con el paciente todavía fuera de sala
if (!$estados[$actual['estado']]['activa'] || $actual['estado'] === 'sala') {
    redirigir($url_detalle);
}

// ---------- Validación de cada campo ----------
$validador = new Validador();

$validador->requerido('fecha', $fecha, 'Nueva fecha');
$validador->fecha('fecha', $fecha, 'Nueva fecha', '2026-11-01', '2027-04-02');

$validador->requerido('hora', $hora, 'Nueva hora');
$validador->hora('hora', $hora, 'Nueva hora');

// ---------- Reglas de la agenda (solo si fecha y hora están bien escritas) ----------
if (!$validador->hayErrores()) {
    // Tiene que cambiar algo
    $validador->regla('fecha', $fecha !== $actual['fecha'] || $hora !== $actual['hora'],
                      'La nueva fecha y hora son iguales a las actuales.');

    // Al menos 24 horas de anticipación (24 h × 60 min × 60 s), igual que al reservar
    $validador->regla('fecha', strtotime("$fecha $hora") - time() >= 24 * 60 * 60,
                      'Las citas se reprograman con al menos 24 horas de anticipación.');

    // El día: no feriado, médico no ausente y que el médico atienda ese día
    $claves_dia  = ['dom', 'lun', 'mar', 'mie', 'jue', 'vie', 'sab'];
    $clave_dia   = $claves_dia[date('w', strtotime($fecha))];
    $horario_dia = $horarios[$medico]['dias'][$clave_dia] ?? null;

    $ausente = false;
    foreach ($ausencias as $ausencia) {
        if ($ausencia['medico'] === $medico && $fecha >= $ausencia['desde'] && $fecha <= $ausencia['hasta']) {
            $ausente = true;
        }
    }
    $validador->regla('fecha', !in_array($fecha, $feriados, true), 'Ese día es feriado: la clínica no atiende.');
    $validador->regla('fecha', !$ausente, 'El médico estará ausente ese día.');
    $validador->regla('fecha', $horario_dia !== null, 'El médico no atiende ese día.');

    if ($horario_dia !== null) {
        // La hora debe estar dentro del horario del médico ese día
        $validador->regla('hora', $hora >= $horario_dia['desde'] && $hora < $horario_dia['hasta'],
                          'Esa hora está fuera del horario del médico (' . $horario_dia['desde'] . ' a ' . $horario_dia['hasta'] . ').');

        // La hora debe caer en un turno: cada "duracion" minutos desde que empieza el horario
        // (al reservar, el formulario solo ofrece esos turnos; aquí la hora se escribe a mano)
        $duracion = $horarios[$medico]['duracion'];
        $minutos  = (int) ((strtotime($hora) - strtotime($horario_dia['desde'])) / 60);
        $validador->regla('hora', $minutos % $duracion === 0,
                          "Elija una hora de turno: cada $duracion minutos desde las " . $horario_dia['desde'] . '.');
    }

    // R1 y R2: citas activas del mismo médico ese día.
    // Se salta la propia cita ($clave === $codigo): sigue activa en la base y chocaría consigo misma.
    $activas_dia  = 0;
    $hora_ocupada = false;
    foreach ($citas as $clave => $datos) {
        if ($clave === $codigo) {
            continue;
        }
        if ($datos['medico'] === $medico && $datos['fecha'] === $fecha && $estados[$datos['estado']]['activa']) {
            $activas_dia++;
            if ($datos['hora'] === $hora) {
                $hora_ocupada = true;
            }
        }
    }
    $validador->regla('hora', !$hora_ocupada, 'El médico ya tiene una cita a esa hora. Elija otra.');                  // R1
    $validador->regla('fecha', $activas_dia < MAX_CITAS_DIA, 'El médico no tiene más cupo ese día. Elija otra fecha.'); // R2

    // R3 (una cita activa por especialidad) no se revisa: la especialidad no cambia al reprogramar
}

// ---------- Con errores: se vuelve al detalle con los mensajes y lo escrito ----------
if ($validador->hayErrores()) {
    $_SESSION['errores_reprogramar'] = $validador->getErrores();
    $_SESSION['datos_reprogramar']   = ['fecha' => $fecha, 'hora' => $hora];
    redirigir($url_detalle);
}

// ---------- Datos válidos: UPDATE y auditoría en una transacción ----------
// O se guardan los dos cambios o ninguno (igual que sp_cancelar_cita)
try {
    $pdo->beginTransaction();

    $sql = "UPDATE citas
               SET fecha = ?, hora = ?,
                   id_estado = (SELECT id_estado FROM estado_cita WHERE clave = 'reagendada')
             WHERE id_cita = ?";
    $pdo->prepare($sql)->execute([$fecha, $hora, $id_cita]);

    $aud = $pdo->prepare('INSERT INTO auditoria (id_usuario, rol, accion, tabla_afectada, id_registro, ruta)
                          VALUES (?, ?, ?, ?, ?, ?)');
    $aud->execute([$_SESSION['id_usuario'], $_SESSION['rol'], 'update', 'citas', $id_cita, 'procesar_reprogramar.php']);

    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($e->getMessage());
    redirigir('error.php?codigo=500');
}

$_SESSION['mensaje_exito'] = "La cita $codigo se reprogramó para el " . formatear_fecha($fecha) . " a las $hora.";
redirigir($url_detalle);
