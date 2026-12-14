<?php
defined('APP_ACCESO') or exit('Acceso denegado');
require_once __DIR__ . '/../clases/Conexion.php';

/*
 * Catálogos y agenda leídos de MySQL con la MISMA forma que tenían los arreglos
 * de config/datos_demo.php (Hito 2). Así las páginas del Hito 2 siguen funcionando
 * cambiando solo el require. Las claves son los id de la base.
 * Estas consultas no reciben datos del usuario, por eso se usa query() sin parámetros.
 */
$pdo = Conexion::obtener();

// Regla R2: máximo de citas activas por médico y día
if (!defined('MAX_CITAS_DIA')) {
    define('MAX_CITAS_DIA', 8);
}

$especialidades = [];
foreach ($pdo->query('SELECT id_especialidad, nombre FROM especialidad WHERE activa = 1 ORDER BY nombre') as $f) {
    $especialidades[$f['id_especialidad']] = $f['nombre'];
}

$servicios = [];
foreach ($pdo->query('SELECT id_servicio, nombre, minutos FROM servicios WHERE activa = 1 ORDER BY id_servicio') as $f) {
    $servicios[$f['id_servicio']] = ['nombre' => $f['nombre'], 'minutos' => (int) $f['minutos']];
}

$estados = [];
foreach ($pdo->query('SELECT clave, descripcion, activa FROM estado_cita ORDER BY id_estado') as $f) {
    $estados[$f['clave']] = ['texto' => $f['descripcion'], 'activa' => (bool) $f['activa']];
}

// Médicos con su especialidad (tabla intermedia medico_especialidad)
$medicos = [];
$sql = "SELECT m.id_medico, CONCAT(m.titulo, ' ', u.nombre, ' ', u.apellido) AS nombre, MIN(me.id_especialidad) AS especialidad
        FROM medico m
        JOIN usuario u ON u.id_usuario = m.id_usuario
        JOIN medico_especialidad me ON me.id_medico = m.id_medico
        GROUP BY m.id_medico, nombre
        ORDER BY u.apellido";
foreach ($pdo->query($sql) as $f) {
    $medicos[$f['id_medico']] = ['nombre' => $f['nombre'], 'especialidad' => (string) $f['especialidad']];
}

// Horario de cada médico y sus días (horas como 'HH:MM', igual que en el formulario)
$horarios = [];
$sql = 'SELECT h.id_medico, h.duracion, h.vigente_desde, hd.dia, hd.desde, hd.hasta, hd.consultorio
        FROM horario h JOIN horario_dias hd ON hd.id_horario = h.id_horario';
foreach ($pdo->query($sql) as $f) {
    $horarios[$f['id_medico']]['duracion'] = (int) $f['duracion'];
    $horarios[$f['id_medico']]['vigente_desde'] = $f['vigente_desde'];
    $horarios[$f['id_medico']]['dias'][$f['dia']] = [
        'desde' => substr($f['desde'], 0, 5),
        'hasta' => substr($f['hasta'], 0, 5),
        'consultorio' => $f['consultorio'],
    ];
}

$feriados = $pdo->query('SELECT fecha FROM feriados ORDER BY fecha')->fetchAll(PDO::FETCH_COLUMN);

$ausencias = [];
foreach ($pdo->query('SELECT id_medico, desde, hasta, motivo, nota FROM ausencias') as $f) {
    $ausencias[] = ['medico' => (string) $f['id_medico'], 'desde' => $f['desde'], 'hasta' => $f['hasta'],
                    'motivo' => $f['motivo'], 'nota' => $f['nota'] ?? ''];
}

$pacientes = [];
foreach ($pdo->query('SELECT id_paciente, numero_expediente, nombre, apellido, documento, fecha_nacimiento, telefono FROM paciente') as $f) {
    $pacientes[$f['numero_expediente']] = ['id' => (int) $f['id_paciente'], 'nombre' => $f['nombre'] . ' ' . $f['apellido'],
                                           'documento' => $f['documento'], 'nacimiento' => $f['fecha_nacimiento'],
                                           'telefono' => $f['telefono']];
}

// Citas con las claves que usaba el Hito 2 (código CIT-0001 calculado desde el id)
$citas = [];
$sql = 'SELECT c.id_cita, p.numero_expediente, c.id_especialidad, c.id_servicio, c.id_medico,
               c.fecha, c.hora, ec.clave AS estado, c.motivo
        FROM citas c
        JOIN paciente p     ON p.id_paciente = c.id_paciente
        JOIN estado_cita ec ON ec.id_estado = c.id_estado';
foreach ($pdo->query($sql) as $f) {
    $citas['CIT-' . str_pad($f['id_cita'], 4, '0', STR_PAD_LEFT)] = [
        'id' => (int) $f['id_cita'], 'expediente' => $f['numero_expediente'],
        'especialidad' => (string) $f['id_especialidad'], 'servicio' => (string) $f['id_servicio'],
        'medico' => (string) $f['id_medico'], 'fecha' => $f['fecha'], 'hora' => substr($f['hora'], 0, 5),
        'estado' => $f['estado'], 'motivo' => $f['motivo'] ?? '',
    ];
}
