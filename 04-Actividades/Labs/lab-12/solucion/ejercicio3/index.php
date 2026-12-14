<?php
/**
 * Lab 12 - Ejercicio 3: Listar estudiantes
 */
require_once '../ejercicio1/config_db.php';
require_once '../ejercicio1/config_semilla.php';
require_once 'seed_data.php';

$conn = conectar();

$check = $conn->query("SELECT COUNT(*) as total FROM estudiantes");
$total = $check->fetch_assoc()['total'];
if ($total == 0) {
    sembrar_datos($conn);
}

$stmt = $conn->prepare("SELECT id, nombre, nota FROM estudiantes ORDER BY id");
$stmt->execute();
$resultado = $stmt->get_result();

$estudiantes = [];
while ($row = $resultado->fetch_assoc()) {
    $estudiantes[] = $row;
}
$stmt->close();
$conn->close();

function clase_nota(float $nota): string {
    if ($nota >= 90)      return 'nota-alta';
    elseif ($nota >= 70)  return 'nota-media';
    else                  return 'nota-baja';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Lab 12 - Gestión de Estudiantes</title>
    <link rel="stylesheet" href="css/estilo.css">
</head>
<body>
    <nav>
        <a href="index.php">Lista de Estudiantes</a>
        <a href="agregar.php">Agregar Estudiante</a>
    </nav>

    <h1>Lista de Estudiantes</h1>

    <table>
        <thead>
            <tr><th>ID</th><th>Nombre</th><th>Nota</th><th>Acciones</th></tr>
        </thead>
        <tbody>
        <?php foreach ($estudiantes as $e): ?>
            <tr class="<?= clase_nota((float)$e['nota']) ?>">
                <td><?= (int)$e['id'] ?></td>
                <td><?= htmlspecialchars($e['nombre']) ?></td>
                <td><?= number_format((float)$e['nota'], 2) ?></td>
                <td>
                    <a href="editar.php?id=<?= (int)$e['id'] ?>">Editar</a>
                    |
                    <a href="eliminar.php?id=<?= (int)$e['id'] ?>">Eliminar</a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>
