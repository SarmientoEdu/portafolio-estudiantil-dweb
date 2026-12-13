<?php
define('APP_ACCESO', true);
require_once 'includes/funciones.php';
require_once 'clases/Conexion.php';

exigir_rol(['recepcion', 'admin']);

// Mes elegido (formato AAAA-MM); si no es válido, el mes actual
$mes_elegido = $_GET['mes'] ?? date('Y-m');
if (!preg_match('/^\d{4}-\d{2}$/', $mes_elegido)) {
    $mes_elegido = date('Y-m');
}
[$anio, $mes] = array_map('intval', explode('-', $mes_elegido));

// Procedimiento de reporte, con CALL y parámetros preparados
$pdo = Conexion::obtener();
$consulta = $pdo->prepare('CALL sp_reporte_cancelaciones(?, ?)');
$consulta->execute([$anio, $mes]);
$filas = $consulta->fetchAll(PDO::FETCH_ASSOC);
$consulta->closeCursor();

$titulo = 'Reporte de cancelaciones';
$descripcion = 'Citas canceladas por motivo y especialidad en un mes.';
$pagina_activa = 'citas';
require_once 'includes/encabezado.php';
?>
  <main id="eq05-principal" class="eq05-contenedor">
    <h1>Reporte de cancelaciones</h1>

    <form class="eq05-form" action="reporte_cancelaciones.php" method="get">
      <div class="eq05-campo">
        <label for="eq05-reporte-mes">Mes</label>
        <input type="month" id="eq05-reporte-mes" name="mes" value="<?php echo limpiar($mes_elegido); ?>">
      </div>
      <button class="eq05-boton eq05-boton--primario" type="submit">Ver reporte</button>
    </form>

    <table class="eq05-tabla">
      <caption>Citas canceladas en <?php echo limpiar($mes_elegido); ?></caption>
      <thead>
        <tr><th scope="col">Motivo</th><th scope="col">Especialidad</th><th scope="col">Canceladas</th></tr>
      </thead>
      <tbody>
        <?php foreach ($filas as $fila): ?>
        <tr>
          <td><?php echo limpiar($fila['motivo'] ?? 'sin motivo'); ?></td>
          <td><?php echo limpiar($fila['especialidad']); ?></td>
          <td><?php echo (int) $fila['canceladas']; ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php if (!$filas): ?>
    <p>No hay citas canceladas en ese mes.</p>
    <?php endif; ?>
  </main>
<?php require_once 'includes/pie.php'; ?>