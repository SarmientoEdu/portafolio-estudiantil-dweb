<?php
/**
 * Lab 12 - Ejercicio 2: Llamar procedimientos almacenados desde PHP
 */
require_once '../ejercicio1/config_db.php';
require_once '../ejercicio1/config_semilla.php';

$conn = conectar();
$datos = generar_datos(SEMILLA);

$nota_minima = 60.00;

// Llamar a sp_insertar_estudiante usando sentencia preparada
$stmt = $conn->prepare("CALL sp_insertar_estudiante(?, ?)");
$stmt->bind_param('sd', $datos['nombre'], $datos['nota']);
$stmt->execute();
$stmt->close();

$mensaje_insert = "Procedimiento ejecutado: sp_insertar_estudiante('{$datos['nombre']}', " . number_format($datos['nota'], 2) . ")";

// Llamar a sp_reporte_aprobados
$stmt2 = $conn->prepare("CALL sp_reporte_aprobados(?)");
$stmt2->bind_param('d', $nota_minima);
$stmt2->execute();
$resultado = $stmt2->get_result();

$filas = [];
if ($resultado) {
    while ($f = $resultado->fetch_assoc()) {
        $filas[] = $f;
    }
}
$stmt2->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Lab 12 - Ejercicio 2</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .tabla-reporte { border-collapse: collapse; width: 100%; margin-top: 15px; }
        .tabla-reporte th, .tabla-reporte td { border: 1px solid #ccc; padding: 8px; }
        .tabla-reporte th { background-color: #4a90d9; color: white; }
        .fila-aprobado { background-color: #d4edda; }
        .fila-minimo   { background-color: #fff3cd; }
        .mensaje { padding: 10px; background: #e7f3fe; border-left: 4px solid #4a90d9; margin-bottom: 15px; }
    </style>
</head>
<body>
    <h1>Lab 12 - Ejercicio 2: Procedimientos Almacenados</h1>
    <div class="mensaje"><?= htmlspecialchars($mensaje_insert) ?></div>

    <h2>Reporte de estudiantes con nota &gt;= <?= number_format($nota_minima, 2) ?></h2>
    <table class="tabla-reporte">
        <thead>
            <tr><th>ID</th><th>Nombre</th><th>Nota</th></tr>
        </thead>
        <tbody>
        <?php foreach ($filas as $f): ?>
            <tr class="<?= ((float)$f['nota'] >= 70) ? 'fila-aprobado' : 'fila-minimo' ?>">
                <td><?= (int)$f['id'] ?></td>
                <td><?= htmlspecialchars($f['nombre']) ?></td>
                <td><?= number_format((float)$f['nota'], 2) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>
