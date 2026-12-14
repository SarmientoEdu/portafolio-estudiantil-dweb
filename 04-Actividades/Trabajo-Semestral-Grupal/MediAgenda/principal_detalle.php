<?php
//uso funciones y encabezados para todos los archivos incluyendo la pagina principal_detalle.php
define('APP_ACCESO', true);

require_once __DIR__ . '/includes/funciones.php';
require_once __DIR__ . '/clases/Conexion.php';
exigir_rol(['paciente', 'recepcion', 'medico', 'admin']);

// Id de la cita que llega por la URL (se convierte a entero)
$id_cita = (int) ($_GET['id'] ?? 0);

// Cita con sus datos relacionados: JOIN con paciente, médico, especialidad, servicio y estado
$pdo = Conexion::obtener();
$sql = "SELECT c.id_cita, c.fecha, c.hora, c.motivo, c.id_medico,
               p.nombre, p.apellido, p.documento, p.telefono, p.fecha_nacimiento,
               p.id_usuario AS usuario_paciente, m.id_usuario AS usuario_medico,
               CONCAT(m.titulo, ' ', u.nombre, ' ', u.apellido) AS medico,
               e.nombre AS especialidad, s.nombre AS servicio, s.minutos,
               ec.clave AS estado, ec.descripcion AS estado_texto, ec.activa
        FROM citas c
        JOIN paciente p     ON p.id_paciente = c.id_paciente
        JOIN medico m       ON m.id_medico = c.id_medico
        JOIN usuario u      ON u.id_usuario = m.id_usuario
        JOIN especialidad e ON e.id_especialidad = c.id_especialidad
        JOIN servicios s    ON s.id_servicio = c.id_servicio
        JOIN estado_cita ec ON ec.id_estado = c.id_estado
        WHERE c.id_cita = ?";
$consulta = $pdo->prepare($sql);
$consulta->execute([$id_cita]);
$cita = $consulta->fetch(PDO::FETCH_ASSOC);

// Si la cita no existe, se envía a la página de error ANTES de escribir HTML
if ($cita === false) {
    redirigir('error.php?codigo=404');
}

// El paciente solo ve sus citas y el médico solo las de su agenda (se compara con el id de la sesión)
if ($_SESSION['rol'] === 'paciente' && (int) $cita['usuario_paciente'] !== (int) $_SESSION['id_usuario']) {
    redirigir('error.php?codigo=403');
}
if ($_SESSION['rol'] === 'medico' && (int) $cita['usuario_medico'] !== (int) $_SESSION['id_usuario']) {
    redirigir('error.php?codigo=403');
}

// Mismas variables que usaba el Hito 2, ahora con datos de la base
$codigo   = 'CIT-' . str_pad($cita['id_cita'], 4, '0', STR_PAD_LEFT);
$cita['motivo'] = $cita['motivo'] ?? '';
$paciente = ['nombre' => $cita['nombre'] . ' ' . $cita['apellido'], 'documento' => $cita['documento'],
             'telefono' => $cita['telefono'], 'nacimiento' => $cita['fecha_nacimiento']];
$medico   = ['nombre' => $cita['medico']];
$servicio = ['nombre' => $cita['servicio'], 'minutos' => (int) $cita['minutos']];
// Si procesar_nota.php encontró errores, dejó en la sesión los mensajes y lo escrito
$errores_nota = $_SESSION['errores_nota'] ?? [];
$datos_nota = $_SESSION['datos_nota'] ?? [];
unset($_SESSION['errores_nota'], $_SESSION['datos_nota']);

// Si procesar_reprogramar.php encontró errores, dejó en la sesión los mensajes y la fecha/hora escritas
$errores_reprogramar = $_SESSION['errores_reprogramar'] ?? [];
$datos_reprogramar   = $_SESSION['datos_reprogramar'] ?? [];
// Mensaje de éxito que dejan procesar_cancelar.php o procesar_reprogramar.php (se muestra una sola vez)
$mensaje_exito = $_SESSION['mensaje_exito'] ?? '';
unset($_SESSION['errores_reprogramar'], $_SESSION['datos_reprogramar'], $_SESSION['mensaje_exito']);

// Fecha y hora en español para el subtítulo
$dias  = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
$meses = [1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio',
          'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

$marca = strtotime($cita['fecha'] . ' ' . $cita['hora']);
$texto_fecha = ucfirst($dias[date('w', $marca)]) . ' ' . date('j', $marca)
             . ' de ' . $meses[date('n', $marca)] . ' de ' . date('Y', $marca);
$texto_hora = date('g:i', $marca) . (date('a', $marca) === 'am' ? ' a. m.' : ' p. m.');

// Consultorio: depende del día de la semana en el horario del médico
$claves_dia  = ['dom', 'lun', 'mar', 'mie', 'jue', 'vie', 'sab'];
$clave_dia   = $claves_dia[date('w', $marca)];
$consulta = $pdo->prepare('SELECT hd.consultorio FROM horario h
                           JOIN horario_dias hd ON hd.id_horario = h.id_horario
                           WHERE h.id_medico = ? AND hd.dia = ?');
$consulta->execute([$cita['id_medico'], $clave_dia]);
$consultorio = (string) $consulta->fetchColumn();

// Edad del paciente: diferencia de años, menos 1 si todavía no cumplió este año
$nacimiento = strtotime($paciente['nacimiento']);
$edad = date('Y') - date('Y', $nacimiento);
if (date('md') < date('md', $nacimiento)) {
    $edad--;
}

// Se puede reprogramar o cancelar solo si la cita está activa y el paciente no ha llegado
$se_puede_modificar = $cita['activa'] && $cita['estado'] !== 'sala';

// Solo recepción y administración reprograman o cancelan (los procesar_*.php lo vuelven a verificar)
$puede_gestionar = in_array($_SESSION['rol'], ['recepcion', 'admin'], true);

$titulo = 'Cita ' . $codigo;
$descripcion = 'Detalle de la cita ' . $codigo . ': datos del paciente, datos de la cita, nota de consulta e historial.';
$pagina_activa = 'citas';
require_once __DIR__ . '/includes/encabezado.php';
?>

<main id="eq05-principal" class="eq05-contenedor">
    <nav class="eq05-migas" aria-label="Ruta de navegación">
      <ol>
        <li><a href="principal_listado.php">Citas</a></li>
        <li><span aria-current="page"><?php echo limpiar($codigo); ?></span></li>
      </ol>
    </nav>
    <div class="eq05-titulo-fila">
      <div>
        <h1>Cita <?php echo limpiar($codigo); ?> <span class="eq05-estado eq05-estado--<?php echo limpiar($cita['estado']); ?>"><?php echo limpiar($cita['estado_texto']); ?></span></h1>
        <p class="eq05-texto-secundario"><time datetime="<?php echo limpiar($cita['fecha'] . 'T' . $cita['hora']); ?>"><?php echo limpiar($texto_fecha . ' · ' . $texto_hora); ?></time> · <?php echo $servicio['minutos']; ?> min<?php if ($consultorio !== ''): ?> · Consultorio <?php echo limpiar($consultorio); ?><?php endif; ?></p>
      </div>
    </div>

    <div class="eq05-dos-columnas">
        <article aria-label="Datos de la cita <?php echo limpiar($codigo); ?>">
        <div class="eq05-fila-campos">
          <section class="eq05-tarjeta" aria-labelledby="eq05-titulo-paciente">
            <h2 id="eq05-titulo-paciente">Paciente</h2>
            <dl class="eq05-datos">
              <dt>Nombre</dt><dd><?php echo limpiar($paciente['nombre']); ?></dd>
              <dt>Documento</dt><dd><?php echo limpiar($paciente['documento']); ?></dd>
              <dt>Edad</dt><dd><?php echo $edad; ?> años</dd>
              <dt>Teléfono</dt><dd><?php echo limpiar($paciente['telefono']); ?></dd>
            </dl>
          </section>
          <section class="eq05-tarjeta" aria-labelledby="eq05-titulo-datos-cita">
            <h2 id="eq05-titulo-datos-cita">Cita</h2>
            <dl class="eq05-datos">
              <dt>Especialidad</dt><dd><?php echo limpiar($cita['especialidad']); ?></dd>
              <dt>Servicio</dt><dd><?php echo limpiar($servicio['nombre']); ?> (<?php echo $servicio['minutos']; ?> min)</dd>
              <dt>Médico</dt><dd><?php echo limpiar($medico['nombre']); ?></dd>
              <dt>Motivo</dt><dd><?php echo $cita['motivo'] !== '' ? limpiar($cita['motivo']) : 'Sin motivo indicado'; ?></dd>
            </dl>
          </section>
        </div>

        <?php // La nota solo la ve y la escribe el médico de la cita: los demás roles no ven este bloque ?>
        <?php if ($_SESSION['rol'] === 'medico'): ?>
        <section class="eq05-tarjeta" aria-labelledby="eq05-titulo-nota">
          <h2 id="eq05-titulo-nota">Nota de consulta</h2>
          <p class="eq05-texto-secundario"><small>Solo la ve y la edita el médico asignado. Se puede corregir durante 24 horas.</small></p>

          <?php if (!empty($errores_nota)): ?>
          <div class="eq05-aviso eq05-aviso--error" role="alert">
            <img src="img/iconos/advertencia.svg" alt="Icono de advertencia" width="22" height="22">
            <div>
              <?php mostrar_errores($errores_nota); ?>
            </div>
          </div>
          <?php endif; ?>

          <form class="eq05-form" id="eq05-form-nota" action="procesar_nota.php" method="post">
            <input type="hidden" name="codigo" value="<?php echo limpiar($codigo); ?>">
            <fieldset class="eq05-conjunto-campos">
              <legend class="eq05-sr">Formulario de nota de consulta</legend>

              <div class="eq05-campo">
                <label for="eq05-nota-observaciones">Observaciones y diagnóstico <span class="eq05-requerido">*</span></label>
                <textarea id="eq05-nota-observaciones" name="observaciones" rows="4" minlength="10" maxlength="2000" placeholder="Escriba la nota de la consulta…" required><?php echo limpiar($datos_nota['observaciones'] ?? ''); ?></textarea>
              </div>
              <div class="eq05-campo">
                <label for="eq05-nota-indicaciones">Indicaciones al paciente</label>
                <textarea id="eq05-nota-indicaciones" name="indicaciones" rows="3" maxlength="1000" placeholder="Medicamentos, exámenes, próxima cita…"><?php echo limpiar($datos_nota['indicaciones'] ?? ''); ?></textarea>
              </div>
              <div class="eq05-opcion">
                <input type="checkbox" id="eq05-nota-control" name="requiere_control" value="si" <?php echo ($datos_nota['requiere_control'] ?? '') === 'si' ? 'checked' : ''; ?>>
                <label for="eq05-nota-control">Requiere cita de control</label>
              </div>
              <div class="eq05-acciones">
                <button class="eq05-boton" type="submit" name="accion" value="borrador">Guardar borrador</button>
                <button class="eq05-boton eq05-boton--primario" type="submit" name="accion" value="atendida">Guardar y marcar atendida</button>
              </div>
            </fieldset>
          </form>
        </section>
        <?php endif; ?>
      </article>

      <aside>
        <section class="eq05-tarjeta" aria-labelledby="eq05-titulo-acciones">
          <h2 id="eq05-titulo-acciones">Acciones</h2>

          <?php if ($mensaje_exito !== ''): ?>
          <div class="eq05-aviso eq05-aviso--exito" role="status">
            <img src="img/iconos/exito.svg" alt="" width="22" height="22">
            <p><?php echo limpiar($mensaje_exito); ?></p>
          </div>
          <?php endif; ?>

          <?php if (!$puede_gestionar): ?>
          <?php // Paciente y médico ven la cita, pero los cambios los hace recepción ?>
          <p class="eq05-texto-secundario"><small>Para reprogramar o cancelar esta cita, comuníquese con recepción.</small></p>

          <?php elseif (!$se_puede_modificar): ?>
          <p><button class="eq05-boton eq05-boton--bloque" type="button" disabled>Reprogramar</button></p>
          <p><button class="eq05-boton eq05-boton--bloque" type="button" disabled>Cancelar cita</button></p>
          <p class="eq05-texto-secundario"><small>No disponibles: <?php echo $cita['estado'] === 'sala' ? 'el paciente ya llegó.' : 'la cita ya no está activa.'; ?></small></p>

          <?php else: ?>
          <?php // ---------- Reprogramar: nueva fecha y hora, mismo médico y servicio ---------- ?>
          <?php if (!empty($errores_reprogramar)): ?>
          <div class="eq05-aviso eq05-aviso--error" role="alert">
            <img src="img/iconos/advertencia.svg" alt="Icono de advertencia" width="22" height="22">
            <div>
              <?php mostrar_errores($errores_reprogramar); ?>
            </div>
          </div>
          <?php endif; ?>
          <form class="eq05-form" id="eq05-form-reprogramar" action="procesar_reprogramar.php" method="post">
            <input type="hidden" name="token_csrf" value="<?php echo limpiar(generar_token_csrf()); ?>">
            <input type="hidden" name="id_cita" value="<?php echo (int) $cita['id_cita']; ?>">
            <fieldset class="eq05-conjunto-campos">
              <legend>Reprogramar</legend>
              <div class="eq05-campo">
                <label for="eq05-reprogramar-fecha">Nueva fecha <span class="eq05-requerido">*</span></label>
                <input type="date" id="eq05-reprogramar-fecha" name="fecha" min="2026-11-01" max="2027-04-02" required
                       value="<?php echo limpiar($datos_reprogramar['fecha'] ?? $cita['fecha']); ?>">
              </div>
              <div class="eq05-campo">
                <label for="eq05-reprogramar-hora">Nueva hora <span class="eq05-requerido">*</span></label>
                <input type="time" id="eq05-reprogramar-hora" name="hora" required
                       value="<?php echo limpiar($datos_reprogramar['hora'] ?? substr($cita['hora'], 0, 5)); ?>">
              </div>
              <p><button class="eq05-boton eq05-boton--bloque" type="submit">Reprogramar</button></p>
            </fieldset>
          </form>

          <?php // ---------- Cancelar: usa el mismo procesar_cancelar.php que el listado ---------- ?>
          <form class="eq05-form" id="eq05-form-cancelar" action="procesar_cancelar.php" method="post"
                onsubmit="return confirm('¿Cancelar la cita <?php echo limpiar($codigo); ?>?');">
            <input type="hidden" name="token_csrf" value="<?php echo limpiar(generar_token_csrf()); ?>">
            <input type="hidden" name="id_cita" value="<?php echo (int) $cita['id_cita']; ?>">
            <?php // Le indica a procesar_cancelar.php que regrese a esta página y no al listado ?>
            <input type="hidden" name="volver" value="detalle">
            <fieldset class="eq05-conjunto-campos">
              <legend>Cancelar cita</legend>
              <div class="eq05-campo">
                <label for="eq05-cancelar-motivo">Motivo de cancelación <span class="eq05-requerido">*</span></label>
                <?php // Opción vacía primero: así nadie cancela con "Paciente" sin haberlo elegido ?>
                <select id="eq05-cancelar-motivo" name="motivo" required>
                  <option value="">Elija el motivo</option>
                  <option value="paciente">Paciente</option>
                  <option value="medico">Médico</option>
                  <option value="clinica">Clínica</option>
                </select>
              </div>
              <p><button class="eq05-boton eq05-boton--bloque" type="submit">Cancelar cita</button></p>
            </fieldset>
          </form>
          <?php endif; ?>
        </section>
        <section class="eq05-tarjeta" aria-labelledby="eq05-titulo-historial">
          <h2 id="eq05-titulo-historial">Historial</h2>

          <p class="eq05-texto-secundario">Estado actual: <strong><?php echo limpiar($cita['estado_texto']); ?></strong>.</p>
          <p class="eq05-texto-secundario"><small>El historial de cambios estará disponible cuando las citas se guarden en la base de datos.</small></p>
     
        </section>
      </aside>
    </div>
  </main>

  <?php // se anexa la parte de pie de pagina para que se muestre en la pagina de principal_detalle con pie.php 
     require_once __DIR__ . '/includes/pie.php';
      ?>