<?php
// acceso-denegado.php
define('APP_ACCESO', true);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
http_response_code(403);

require_once __DIR__ . '/includes/funciones.php';

$titulo_pagina       = 'Acceso denegado · Inventario';
$pagina_actual       = '';
$usuario_autenticado = isset($_SESSION['id_usuario'], $_SESSION['rol_usuario']);
$rol_usuario         = $usuario_autenticado ? strtolower(trim((string)$_SESSION['rol_usuario'])) : 'invitado';
$nombre_usuario      = $_SESSION['usuario_nombre'] ?? '';

$dashboards = [
    'administrador' => 'dashboard-administrador.php',
    'encargado'     => 'dashboard-encargado.php',
    'recepcionista' => 'dashboard-recepcionista.php'
];
$url_retorno   = $dashboards[$rol_usuario] ?? 'inicio-sesion.php';
$texto_retorno = $usuario_autenticado ? 'Volver al dashboard' : 'Iniciar sesión';

require_once __DIR__ . '/includes/encabezado.php';
require_once __DIR__ . '/includes/menu.php';
?>

<main id="eq06-principal" class="eq06-main">
  <section class="eq06-seccion" style="max-width: 540px; margin: 40px auto; padding: 28px; background: #fff; border: 1px solid #ddd; border-top: 4px solid #A61E4D; border-radius: 6px;">
    <h1 style="margin-top: 0; color: #1f2937;">Acceso denegado</h1>
    <p style="color: #4b5563; line-height: 1.5;">
      Tu cuenta (<strong><?php echo e(ucfirst($rol_usuario)); ?></strong>) no tiene permisos para acceder a esta función o pantalla.
    </p>
    <div style="margin-top: 20px;">
      <a class="eq06-btn" href="<?php echo e($url_retorno); ?>" style="display: inline-block; background-color: #A61E4D; color: #fff; padding: 10px 18px; text-decoration: none; border-radius: 4px; font-weight: bold;">
        <?php echo e($texto_retorno); ?>
      </a>
    </div>
  </section>

  <?php if (!$usuario_autenticado): ?>
    <p style="max-width: 540px; margin: 12px auto;">Si no has iniciado sesión, <a href="inicio-sesion.php">volver al inicio</a>.</p>
  <?php endif; ?>
</main>

<?php require_once __DIR__ . '/includes/pie.php'; ?>