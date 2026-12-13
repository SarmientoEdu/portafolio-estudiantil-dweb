<?php
//uso funciones y encabezados para todos los archivos incluyendo la pagina principal_listado.php
define('APP_ACCESO', true);

require_once __DIR__ . '/includes/funciones.php';
//require_once __DIR__ . '/config/datos_demo.php';
require_once __DIR__ . '/clases/Conexion.php';

// Citas es solo para usuarios con sesión (tabla de roles de los wireframes)
$rol_usuario = $_SESSION['rol'] ?? 'invitado';
if ($rol_usuario === 'invitado') {
    redirigir('login.php');
    }
$pdo = Conexion::obtener();

// ---------- Catálogos para los filtros (se leen de la base) ----------
$medicos = [];
$sql = "SELECT m.id_medico, CONCAT(m.titulo, ' ', u.nombre, ' ', u.apellido) AS nombre
            FROM medico m JOIN usuario u ON u.id_usuario = m.id_usuario
            ORDER BY u.apellido";
    foreach ($pdo->query($sql) as $fila) {
        $medicos[$fila['id_medico']] = ['nombre' => $fila['nombre']];
    }

    $especialidades = [];
    foreach ($pdo->query('SELECT id_especialidad, nombre FROM especialidad WHERE activa = 1 ORDER BY nombre') as $fila) {
        $especialidades[$fila['id_especialidad']] = $fila['nombre'];
    }

    $estados = [];
    foreach ($pdo->query('SELECT clave, descripcion, activa FROM estado_cita ORDER BY id_estado') as $fila) {
        $estados[$fila['clave']] = ['texto' => $fila['descripcion'], 'activa' => (int) $fila['activa']];
    }

// Título de la página según el rol
if ($rol_usuario === 'medico') {
    $titulo_lista = 'Mi agenda';
} elseif ($rol_usuario === 'paciente') {
    $titulo_lista = 'Mis citas';
} else {
    $titulo_lista = 'Citas';
}

// Filtro de médico que llega por la URL (vacío = todos)
$filtro_medico = $_GET['medico'] ?? '';
// Si el médico no existe en la lista, se ignora el filtro
if (!isset($medicos[$filtro_medico])) {
    $filtro_medico = '';
}

// Filtro de especialidad (vacío = todas)
$filtro_especialidad = $_GET['especialidad'] ?? '';
if (!isset($especialidades[$filtro_especialidad])) {
    $filtro_especialidad = '';
}
// Filtro de estado (vacío = todos)
$filtro_estado = $_GET['estado'] ?? '';
if (!isset($estados[$filtro_estado])) {
    $filtro_estado = '';
}

// Filtro de fecha (vacío = todas las fechas)
$filtro_fecha = $_GET['fecha'] ?? '';
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $filtro_fecha)) {
    $filtro_fecha = '';
}

// Búsqueda por texto: paciente, cédula o N.º de cita (vacío = sin búsqueda)
$filtro_q = trim($_GET['q'] ?? '');
// Texto de la fecha para el subtítulo y el título de la tabla
$dias  = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
$meses = [1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio',
          'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

if ($filtro_fecha !== '') {
    $marca = strtotime($filtro_fecha);
    $texto_fecha = 'del ' . $dias[date('w', $marca)] . ' ' . date('j', $marca)
                 . ' de ' . $meses[date('n', $marca)] . ' de ' . date('Y', $marca);
} else {
    $texto_fecha = 'de todas las fechas';
}

// ---------- Consulta de citas con JOIN, filtros y paginación ----------
// Tablas unidas: se escriben una vez y se usan en las 3 consultas
$desde = 'FROM citas c
          JOIN paciente p     ON p.id_paciente = c.id_paciente
          JOIN medico m       ON m.id_medico = c.id_medico
          JOIN usuario u      ON u.id_usuario = m.id_usuario
          JOIN especialidad e ON e.id_especialidad = c.id_especialidad
          JOIN estado_cita ec ON ec.id_estado = c.id_estado';

$condiciones = [];   // partes del WHERE, con ?
$parametros  = [];   // valores de cada ?, en el mismo orden

// Qué citas ve cada rol: se decide en el servidor con el id de la sesión
if ($rol_usuario === 'medico') {
    $condiciones[] = 'm.id_usuario = ?';
    $parametros[]  = $_SESSION['id_usuario'];
} elseif ($rol_usuario === 'paciente') {
    $condiciones[] = 'p.id_usuario = ?';
    $parametros[]  = $_SESSION['id_usuario'];
}

// Resumen por estado (solo con el filtro del rol): GROUP BY
$where_rol = $condiciones ? 'WHERE ' . implode(' AND ', $condiciones) : '';
$consulta = $pdo->prepare("SELECT ec.clave, COUNT(*) AS total $desde $where_rol GROUP BY ec.clave");
$consulta->execute($parametros);
$conteo_estados = $consulta->fetchAll(PDO::FETCH_KEY_PAIR);
$total_visibles = array_sum($conteo_estados);

// Filtros: cada uno agrega su condición con ? y su valor
if ($filtro_medico !== '') {
    $condiciones[] = 'c.id_medico = ?';
    $parametros[]  = $filtro_medico;
}
if ($filtro_especialidad !== '') {
    $condiciones[] = 'c.id_especialidad = ?';
    $parametros[]  = $filtro_especialidad;
}
if ($filtro_estado !== '') {
    $condiciones[] = 'ec.clave = ?';
    $parametros[]  = $filtro_estado;
}
if ($filtro_fecha !== '') {
    $condiciones[] = 'c.fecha = ?';
    $parametros[]  = $filtro_fecha;
}
if ($filtro_q !== '') {
    $condiciones[] = "(CONCAT(p.nombre, ' ', p.apellido) LIKE ? OR p.documento LIKE ? OR p.numero_expediente LIKE ?)";
    $like = '%' . $filtro_q . '%';
    array_push($parametros, $like, $like, $like);
}
$where = $condiciones ? 'WHERE ' . implode(' AND ', $condiciones) : '';

// ORDER BY con lista blanca: el texto de la URL nunca entra directo al SQL
$ordenes_permitidos = [
    'fecha'    => 'c.fecha, c.hora',
    'paciente' => 'p.apellido, p.nombre',
    'medico'   => 'u.apellido, c.fecha, c.hora',
];
$orden = $_GET['orden'] ?? 'fecha';
if (!isset($ordenes_permitidos[$orden])) {
    $orden = 'fecha';
}

// Total con filtros (para la paginación)
$consulta = $pdo->prepare("SELECT COUNT(*) $desde $where");
$consulta->execute($parametros);
$total_filtradas = (int) $consulta->fetchColumn();

// ---------- Paginación: 5 citas por página ----------
$por_pagina = 5;
$total_paginas = max(1, (int) ceil($total_filtradas / $por_pagina));
$pagina = (int) ($_GET['pagina'] ?? 1);
$pagina = max(1, min($pagina, $total_paginas));
$inicio = ($pagina - 1) * $por_pagina;

// Citas de esta página: LIMIT y OFFSET son enteros calculados aquí, no texto del usuario
$sql = "SELECT c.id_cita, c.fecha, c.hora, p.nombre, p.apellido, p.documento,
               CONCAT(m.titulo, ' ', u.nombre, ' ', u.apellido) AS medico,
               e.nombre AS especialidad, ec.clave AS estado, ec.descripcion AS estado_texto, ec.activa
        $desde $where
        ORDER BY {$ordenes_permitidos[$orden]}
        LIMIT " . (int) $por_pagina . " OFFSET " . (int) $inicio;
$consulta = $pdo->prepare($sql);
$consulta->execute($parametros);
$citas_pagina = $consulta->fetchAll(PDO::FETCH_ASSOC);

// Filtros actuales para que los enlaces de página no los pierdan
$filtros_url = array_filter(['q' => $filtro_q, 'fecha' => $filtro_fecha, 'medico' => $filtro_medico,
                             'especialidad' => $filtro_especialidad, 'estado' => $filtro_estado,
                             'orden' => $orden === 'fecha' ? '' : $orden]);

$titulo = $titulo_lista;
$descripcion = 'Agenda del día con búsqueda y filtros por fecha, médico, especialidad y estado de cada cita.';
$pagina_activa = 'citas';
require_once __DIR__ . '/includes/encabezado.php';
?>

  <main id="eq05-principal" class="eq05-contenedor">
    <div class="eq05-titulo-fila">
      <div>
        <h1><?php echo limpiar($titulo_lista); ?></h1>
        <p class="eq05-texto-secundario">Agenda <?php echo limpiar($texto_fecha); ?></p>
      </div>
      <div class="eq05-acciones">
        <?php if ($rol_usuario === 'recepcion' || $rol_usuario === 'admin'): ?>
        <a class="eq05-boton" href="secundaria_formulario.php#eq05-ausencia">Registrar ausencia de médico</a>
        <a class="eq05-boton" href="reporte_cancelaciones.php">Reporte de cancelaciones</a>
        <?php endif; ?>
        <?php if ($rol_usuario === 'recepcion' || $rol_usuario === 'paciente'): ?>
        <a class="eq05-boton eq05-boton--primario" href="principal_formulario.php">+ Nueva cita</a>
        <?php endif; ?>
      </div>
    </div>

    
    <form class="eq05-form eq05-filtros" id="eq05-form-filtros" action="principal_listado.php" method="get" role="search">
      <fieldset class="eq05-conjunto-campos">
        <legend class="eq05-sr">Filtros de búsqueda de citas</legend>
        
        <div class="eq05-campo eq05-campo--busqueda">
          <label for="eq05-filtro-buscar">Buscar</label>
          <input type="search" id="eq05-filtro-buscar" name="q" placeholder="Paciente, cédula o N.º de cita" maxlength="60" value="<?php echo limpiar($filtro_q); ?>">
        </div>
        <div class="eq05-campo">
          <label for="eq05-filtro-fecha">Fecha</label>
          <input type="date" id="eq05-filtro-fecha" name="fecha" value="<?php echo limpiar($filtro_fecha); ?>"> 
        </div>
        <?php // El médico solo ve su agenda: no necesita el filtro de médico ?>
        <?php if ($rol_usuario !== 'medico'): ?>
        <div class="eq05-campo">
          <label for="eq05-filtro-medico">Médico</label>
          <?php //cambio realizado para extraer los medicos del arreglo de datos_demo.php y
          //   mostrarlos en el select de la pagina principal_listado.php ?>
          <select id="eq05-filtro-medico" name="medico">
             <option value="">Todos</option>
             <?php foreach ($medicos as $clave => $medico): ?>
             <option value="<?php echo limpiar($clave); ?>" <?php echo (string) $clave === $filtro_medico ? 'selected' : ''; ?>><?php echo limpiar($medico['nombre']); ?></option>
             <?php endforeach; ?>
          </select>
          
        </div>
        <?php endif; ?>
        <div class="eq05-campo">
          <label for="eq05-filtro-especialidad">Especialidad</label>
          <?php //cambio realizado para extraer las especialidades del arreglo de datos_demo.php y
          //   mostrarlos en el select de la pagina principal_listado.php ?>
          <select id="eq05-filtro-especialidad" name="especialidad">
             <option value="">Todas</option>
             <?php foreach ($especialidades as $clave => $nombre): ?>
             <option value="<?php echo limpiar($clave); ?>" <?php echo (string) $clave === $filtro_especialidad ? 'selected' : ''; ?>><?php echo limpiar($nombre); ?></option>
             <?php endforeach; ?>
          </select>
        </div>

        <div class="eq05-campo">
          <label for="eq05-filtro-estado">Estado</label>
          <?php //cambio realizado para extraer los estados del arreglo de datos_demo.php y
          //   mostrarlos en el select de la pagina principal_listado.php ?>
          <select id="eq05-filtro-estado" name="estado">
             <option value="">Todos</option>
             <?php foreach ($estados as $clave => $estado): ?>
             <option value="<?php echo limpiar($clave); ?>" <?php echo $clave === $filtro_estado ? 'selected' : ''; ?>><?php echo limpiar($estado['texto']); ?></option>
             <?php endforeach; ?>
          </select>
        </div>
        <div class="eq05-acciones">
          <button class="eq05-boton eq05-boton--primario" type="submit">Filtrar</button>
          <a class="eq05-boton" href="principal_listado.php">Limpiar</a>
        </div>
      </fieldset>
    </form>
    
    <ul class="eq05-resumen-estados" aria-label="Resumen por estado">
        <li><a href="principal_listado.php" <?php echo $filtro_estado === '' ? 'aria-current="true"' : ''; ?>>Todas <span class="eq05-numero"><?php echo $total_visibles; ?></span></a></li>
        <?php foreach ($estados as $clave => $estado): ?>
        <li><a href="principal_listado.php?estado=<?php echo urlencode($clave); ?>" <?php echo $filtro_estado === $clave ? 'aria-current="true"' : ''; ?>><?php echo limpiar($estado['texto']); ?> <span class="eq05-numero"><?php echo $conteo_estados[$clave] ?? 0; ?></span></a></li>
        <?php endforeach; ?>
    </ul>

    <div class="eq05-tabla-envoltura">
      <table class="eq05-tabla eq05-tabla--apilada">
        <caption>Citas <?php echo limpiar($texto_fecha); ?> (<?php echo $total_filtradas; ?> de <?php echo $total_visibles; ?>)</caption>
        <thead>
          <tr>
            <th scope="col">Hora</th>
            <th scope="col">N.º</th>
            <th scope="col">Paciente</th>
            <th scope="col">Documento</th>
            <th scope="col">Médico</th>
            <th scope="col">Especialidad</th>
            <th scope="col">Estado</th>
            <th scope="col">Acciones</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($citas_pagina as $cita): ?>
          <?php $codigo = 'CIT-' . str_pad($cita['id_cita'], 4, '0', STR_PAD_LEFT); ?>
          <tr>
             <td data-etiqueta="Hora"><time datetime="<?php echo limpiar($cita['fecha'] . 'T' . $cita['hora']); ?>"><?php echo limpiar(substr($cita['hora'], 0, 5)); ?></time></td>
             <th scope="row" data-etiqueta="N.º"><?php echo limpiar($codigo); ?></th>
             <td data-etiqueta="Paciente"><?php echo limpiar($cita['nombre'] . ' ' . $cita['apellido']); ?></td>
             <td data-etiqueta="Documento"><?php echo limpiar($cita['documento']); ?></td>
             <td data-etiqueta="Médico"><?php echo limpiar($cita['medico']); ?></td>
             <td data-etiqueta="Especialidad"><?php echo limpiar($cita['especialidad']); ?></td>
             <td data-etiqueta="Estado"><span class="eq05-estado eq05-estado--<?php echo limpiar($cita['estado']); ?>"><?php echo limpiar($cita['estado_texto']); ?></span></td>
             <td data-etiqueta="Acciones">
                  <?php if (($rol_usuario === 'recepcion' || $rol_usuario === 'admin') && $cita['activa']): ?>
                  <form action="procesar_cancelar.php" method="post" onsubmit="return confirm('¿Cancelar la cita <?php echo limpiar($codigo); ?>?');">
                    <input type="hidden" name="token_csrf" value="<?php echo limpiar(generar_token_csrf()); ?>">
                    <input type="hidden" name="id_cita" value="<?php echo (int) $cita['id_cita']; ?>">
                    <select name="motivo" aria-label="Motivo de cancelación" required>
                      <option value="paciente">Paciente</option>
                      <option value="medico">Médico</option>
                      <option value="clinica">Clínica</option>
                    </select>
                    <button class="eq05-boton eq05-boton--pequeno" type="submit">Cancelar</button>
                  </form>
                  <?php endif; ?>
                  <a href="principal_detalle.php?id=<?php echo (int) $cita['id_cita']; ?>">Ver<span class="eq05-sr"> la cita <?php echo limpiar($codigo); ?></span></a>
             </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
     <nav class="eq05-paginacion" aria-label="Paginación">
      <p class="eq05-texto-secundario">
        <?php if ($total_filtradas > 0): ?>
        Mostrando <?php echo $inicio + 1; ?>–<?php echo $inicio + count($citas_pagina); ?> de <?php echo $total_filtradas; ?> citas · Página <?php echo $pagina; ?> de <?php echo $total_paginas; ?>
        <?php else: ?>
        Mostrando 0 de <?php echo $total_visibles; ?> citas.
        <?php endif; ?>
      </p>
      <?php if ($total_paginas > 1): ?>
      <ul>
        <?php if ($pagina > 1): ?>
        <li><a href="principal_listado.php?<?php echo limpiar(http_build_query(array_merge($filtros_url, ['pagina' => $pagina - 1]))); ?>"><span aria-hidden="true">‹</span><span class="eq05-sr">Página anterior</span></a></li>
        <?php endif; ?>
        <?php for ($p = 1; $p <= $total_paginas; $p++): ?>
        <li><a href="principal_listado.php?<?php echo limpiar(http_build_query(array_merge($filtros_url, ['pagina' => $p]))); ?>" <?php echo $p === $pagina ? 'aria-current="page"' : ''; ?>><?php echo $p; ?></a></li>
        <?php endfor; ?>
        <?php if ($pagina < $total_paginas): ?>
        <li><a href="principal_listado.php?<?php echo limpiar(http_build_query(array_merge($filtros_url, ['pagina' => $pagina + 1]))); ?>"><span aria-hidden="true">›</span><span class="eq05-sr">Página siguiente</span></a></li>
        <?php endif; ?>
      </ul>
      <?php endif; ?>
    </nav>
    <?php if ($total_filtradas === 0): ?>
       <p>No hay citas que coincidan con los filtros. <a href="principal_listado.php">Ver todas</a></p>
    <?php endif; ?>
  </main>

  <?php // se anexa la parte de pie de pagina para que se muestre en la pagina de principal_listado con pie.php 
     require_once __DIR__ . '/includes/pie.php';
      ?>