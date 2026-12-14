<?php
//uso funciones y encabezados para todos los archivos incluyendo la pagina recuperar.php
define('APP_ACCESO', true);

require_once __DIR__ . '/includes/funciones.php';
require_once __DIR__ . '/clases/Conexion.php';
require_once __DIR__ . '/clases/Validador.php';

// El código de recuperación vence a los 30 minutos y admite 5 intentos fallidos
const RECUPERACION_MINUTOS = 30;
const RECUPERACION_INTENTOS = 5;

// ---------- Envío de alguno de los dos formularios (POST) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Token CSRF: confirma que el formulario salió de nuestra página
    if (!verificar_token_csrf($_POST['token_csrf'] ?? '')) {
        redirigir('error.php?codigo=403');
    }

    $accion = $_POST['accion'] ?? '';
    $validador = new Validador();

    // ----- Paso 1: el usuario indica su correo y se genera el código -----
    if ($accion === 'pedir_codigo') {
        $correo = trim($_POST['correo'] ?? '');
        $validador->requerido('correo', $correo, 'Correo electrónico');
        $validador->correo('correo', $correo, 'Correo electrónico');

        if ($validador->hayErrores()) {
            $_SESSION['errores_recuperar'] = $validador->getErrores();
            $_SESSION['correo_recuperar'] = $correo;
            redirigir('recuperar.php');
        }

        // Consulta preparada: el correo viaja como parámetro
        $pdo = Conexion::obtener();
        $consulta = $pdo->prepare('SELECT id_usuario FROM usuario WHERE correo = ? AND activo = 1');
        $consulta->execute([$correo]);
        $id_usuario = $consulta->fetchColumn();

        // Código de 6 dígitos con un generador seguro. En la sesión se guarda su hash, nunca el código.
        $codigo = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $_SESSION['recuperacion'] = [
            'id_usuario'  => $id_usuario !== false ? (int) $id_usuario : null,
            'codigo_hash' => password_hash($codigo, PASSWORD_DEFAULT),
            'vence'       => time() + RECUPERACION_MINUTOS * 60,
            'intentos'    => 0,
        ];

        // XAMPP no tiene servidor de correo: el envío se simula escribiendo el código en el
        // registro de errores del servidor (en XAMPP: C:\xampp\apache\logs\error.log), que solo ve quien lo administra.
        // Si el correo no existe no se envía nada, pero la pantalla responde igual.
        if ($id_usuario !== false) {
            error_log("MediAgenda (simulación de correo) · código de recuperación para $correo: $codigo");
        }
        redirigir('recuperar.php');
    }

    // ----- Paso 3: el usuario escribe el código y su contraseña nueva -----
    if ($accion === 'nueva_clave') {
        $codigo       = trim($_POST['codigo'] ?? '');
        $clave        = $_POST['clave'] ?? '';
        $confirmacion = $_POST['clave_confirmacion'] ?? '';
        $rec          = $_SESSION['recuperacion'] ?? null;

        if ($rec === null) {
            $validador->regla('codigo', false, 'Primero indique su correo en el paso 1.');
        } elseif (time() > $rec['vence'] || $rec['intentos'] >= RECUPERACION_INTENTOS) {
            // Vencido o con demasiados intentos: el código deja de servir
            unset($_SESSION['recuperacion']);
            $validador->regla('codigo', false, 'El código venció o superó los intentos permitidos. Solicite uno nuevo.');
        } else {
            $validador->requerido('codigo', $codigo, 'Código del correo');
            $codigo_ok = $rec['id_usuario'] !== null
                      && preg_match('/^\d{6}$/', $codigo) === 1
                      && password_verify($codigo, $rec['codigo_hash']);
            if (!$codigo_ok) {
                $_SESSION['recuperacion']['intentos']++;
            }
            $validador->regla('codigo', $codigo_ok, 'El código no es correcto.');
        }

        // Mismas reglas de contraseña que en el registro
        $validador->requerido('clave', $clave, 'Contraseña nueva');
        $validador->regla('clave', $clave === '' || (mb_strlen($clave) >= 8 && mb_strlen($clave) <= 64
                          && preg_match('/[A-Z]/', $clave) === 1 && preg_match('/\d/', $clave) === 1),
                          'La contraseña debe tener de 8 a 64 caracteres, con al menos una mayúscula y un número.');
        $validador->requerido('clave_confirmacion', $confirmacion, 'Confirmar contraseña');
        $validador->regla('clave_confirmacion', $confirmacion === '' || $confirmacion === $clave,
                          'Las contraseñas no coinciden.');

        if ($validador->hayErrores()) {
            $_SESSION['errores_recuperar'] = $validador->getErrores();
            redirigir('recuperar.php');
        }

        // Contraseña nueva y auditoría en una transacción: se guardan las dos o ninguna
        $pdo = Conexion::obtener();
        try {
            $pdo->beginTransaction();

            $pdo->prepare('UPDATE usuario SET clave_hash = ? WHERE id_usuario = ?')
                ->execute([password_hash($clave, PASSWORD_DEFAULT), $rec['id_usuario']]);

            $aud = $pdo->prepare("INSERT INTO auditoria (id_usuario, rol, accion, tabla_afectada, id_registro, ruta)
                                  SELECT u.id_usuario, r.descripcion, 'update', 'usuario', u.id_usuario, 'recuperar.php'
                                  FROM usuario u JOIN rol r ON r.id_rol = u.id_rol
                                  WHERE u.id_usuario = ?");
            $aud->execute([$rec['id_usuario']]);

            $pdo->commit();
        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log($e->getMessage());
            $_SESSION['errores_recuperar'] = ['general' => 'No se pudo guardar la contraseña. Intente de nuevo.'];
            redirigir('recuperar.php');
        }

        // El código es de un solo uso: se borra y se crea un id de sesión nuevo
        unset($_SESSION['recuperacion']);
        session_regenerate_id(true);
        $_SESSION['aviso_login'] = 'Su contraseña se actualizó. Ya puede iniciar sesión con la contraseña nueva.';
        redirigir('login.php');
    }

    redirigir('recuperar.php');
}

// ---------- Mostrar la página (GET) ----------
$errores = $_SESSION['errores_recuperar'] ?? [];
$correo_escrito = $_SESSION['correo_recuperar'] ?? '';
unset($_SESSION['errores_recuperar'], $_SESSION['correo_recuperar']);

// Si hay un código vigente, el usuario ya está en el paso 3
$rec = $_SESSION['recuperacion'] ?? null;
$codigo_enviado = $rec !== null && time() <= $rec['vence'] && $rec['intentos'] < RECUPERACION_INTENTOS;
$paso_actual = $codigo_enviado ? 3 : 1;
$token = generar_token_csrf();

$titulo = 'Recuperar contraseña';
$descripcion = 'Recupere el acceso a su cuenta de MediAgenda: reciba un código y cree una contraseña nueva.';
$pagina_activa = '';
require_once __DIR__ . '/includes/encabezado.php';
?>


  <main id="eq05-principal" class="eq05-contenedor">
    <section aria-labelledby="eq05-titulo-recuperar">
      <h1 id="eq05-titulo-recuperar">Recuperar contraseña</h1>
      <p class="eq05-subtitulo">Le enviaremos un código para crear una contraseña nueva. El código vence a los <?php echo RECUPERACION_MINUTOS; ?> minutos.</p>

      <?php if (!empty($errores)): ?>
      <div class="eq05-aviso eq05-aviso--error" role="alert">
        <img src="img/iconos/advertencia.svg" alt="Icono de advertencia" width="22" height="22">
        <div>
          <?php mostrar_errores($errores); ?>
        </div>
      </div>
      <?php endif; ?>

      <ol class="eq05-pasos-linea" aria-label="Pasos para recuperar la contraseña">
        <li<?php echo $paso_actual === 1 ? ' aria-current="step"' : ''; ?>><span class="eq05-paso-num">1</span> Indique su correo</li>
        <li><span class="eq05-paso-num">2</span> Revise su bandeja</li>
        <li<?php echo $paso_actual === 3 ? ' aria-current="step"' : ''; ?>><span class="eq05-paso-num">3</span> Cree la nueva contraseña</li>
      </ol>
      <div class="eq05-tres-columnas">
        <section class="eq05-tarjeta" id="eq05-paso-1" aria-labelledby="eq05-titulo-paso-1">
          <h2 id="eq05-titulo-paso-1">1 · Indique su correo</h2>

          <form class="eq05-form" id="eq05-form-recuperar" action="recuperar.php" method="post">
            <input type="hidden" name="token_csrf" value="<?php echo limpiar($token); ?>">
            <input type="hidden" name="accion" value="pedir_codigo">
            <fieldset class="eq05-conjunto-campos">
              <legend class="eq05-sr">Formulario para solicitar el código de recuperación</legend>

              <div class="eq05-campo">
                <label for="eq05-rec-correo">Correo electrónico</label>
                <input type="email" id="eq05-rec-correo" name="correo" value="<?php echo limpiar($correo_escrito); ?>" placeholder="nombre@correo.com" autocomplete="email" maxlength="120" required>
              </div>
              <button class="eq05-boton eq05-boton--primario eq05-boton--bloque" type="submit"><?php echo $codigo_enviado ? 'Enviar otro código' : 'Enviar código'; ?></button>
            </fieldset>
          </form>
        </section>

        <section class="eq05-tarjeta eq05-tarjeta--suave" id="eq05-paso-2" aria-labelledby="eq05-titulo-paso-2">
          <h2 id="eq05-titulo-paso-2">2 · Revise su correo</h2>
          <?php if ($codigo_enviado): ?>
          <p role="status">Si el correo está registrado, le enviamos un código de 6 dígitos válido por <strong><?php echo RECUPERACION_MINUTOS; ?> minutos</strong>.</p>
          <?php else: ?>
          <p>Cuando indique su correo, recibirá un código de 6 dígitos válido por <strong><?php echo RECUPERACION_MINUTOS; ?> minutos</strong>.</p>
          <?php endif; ?>
          <p class="eq05-texto-secundario"><small>¿No llegó? Revise la carpeta de correo no deseado o pida otro código en el paso 1. Use este mismo navegador para el paso 3.</small></p>
        </section>

        <section class="eq05-tarjeta" id="eq05-paso-3" aria-labelledby="eq05-titulo-paso-3">
          <h2 id="eq05-titulo-paso-3">3 · Nueva contraseña</h2>

          <form class="eq05-form" id="eq05-form-nueva-clave" action="recuperar.php" method="post">
            <input type="hidden" name="token_csrf" value="<?php echo limpiar($token); ?>">
            <input type="hidden" name="accion" value="nueva_clave">
            <fieldset class="eq05-conjunto-campos">
              <legend class="eq05-sr">Formulario de creación de nueva contraseña</legend>

              <div class="eq05-campo">
                <label for="eq05-rec-codigo">Código del correo</label>
                <input type="text" id="eq05-rec-codigo" name="codigo" placeholder="6 dígitos" pattern="[0-9]{6}" minlength="6" maxlength="6" inputmode="numeric" autocomplete="one-time-code" required>
              </div>
              <div class="eq05-campo">
                <label for="eq05-rec-clave">Contraseña nueva</label>
                <input type="password" id="eq05-rec-clave" name="clave" autocomplete="new-password" minlength="8" maxlength="64" pattern="(?=.*[A-Z])(?=.*[0-9]).{8,}" title="Mínimo 8 caracteres, con una mayúscula y un número" required>
              </div>
              <div class="eq05-campo">
                <label for="eq05-rec-clave2">Confirmar contraseña</label>
                <input type="password" id="eq05-rec-clave2" name="clave_confirmacion" autocomplete="new-password" minlength="8" maxlength="64" required>
              </div>
              <button class="eq05-boton eq05-boton--primario eq05-boton--bloque" type="submit">Guardar contraseña</button>
            </fieldset>
          </form>
        </section>
      </div>
      <p><a href="login.php">← Volver a iniciar sesión</a></p>
    </section>
  </main>

  <?php // se anexa la parte de pie de pagina para que se muestre en la pagina de recuperar con pie.php
     require_once __DIR__ . '/includes/pie.php';
      ?>
