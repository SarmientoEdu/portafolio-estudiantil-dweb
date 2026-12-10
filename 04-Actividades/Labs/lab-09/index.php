<?php
/*
 * LABORATORIO #9 · Estructuras de control en PHP
 * Sigue el documento del estudiante. Escribe tu código SOLO en las zonas marcadas con TODO.
 * Recuerda: un commit por ejercicio (ej0, ej1, ... css, final).
 */

// ---------- PARTE 0 · TUS DATOS ----------
// TODO 0.1: define las constantes SEMILLA (últimos 3 dígitos de tu cédula, como número),
//           NOMBRE y APELLIDO.

const SEMILLA = 511;
const NOMBRE = "Wai";
const APELLIDO = "Chung";

// TODO 0.2: crea $nombreCompleto, $edad, $dia, $mes, $nota1, $nota2, $nota3, $monto,
//           $esMiembro, $hora, $huella, $descuento y $vacio (fórmulas en el documento).

$nombreCompleto = NOMBRE . " " . APELLIDO;
$edad = 8 + (SEMILLA % 70);
$dia = (SEMILLA % 7) + 1;
$mes = (SEMILLA % 12) + 1;
$nota1 = 40 + (SEMILLA % 61);
$nota2 = 40 + ((SEMILLA * 3) % 61);
$nota3 = 40 + ((SEMILLA * 7) % 61);
$monto = 20 + (SEMILLA % 181);
$esMiembro = (SEMILLA % 2) == 0;
$hora = SEMILLA % 24;
$huella = (SEMILLA * 13 + 91) % 1000;
$descuento = SEMILLA * 0.001;
$vacio = null;

// Contantes ejercicio 1
const PRECIO_NINO = 3.00;
const PRECIO_JOVEN = 4.50;
const PRECIO_ADULTO = 7.00;
const PRECIO_JUBILADO = 3.50;

// Constantes ejercicio 5
const ITBMS = 0.07;

// ---------- EJERCICIO 1 · Boleto de cine (if / elseif / else) ----------
// TODO 1

if ($edad < 12) {
    $categoria = "Niño";
    $precio = PRECIO_NINO;

} elseif ($edad <= 17) {
    $categoria = "Joven";
    $precio = PRECIO_JOVEN;

} elseif ($edad <= 59) {
    $categoria = "Adulto";
    $precio = PRECIO_ADULTO;

} else {
    $categoria = "Jubilado";
    $precio = PRECIO_JUBILADO;
}

// Descuento del 50 % los miércoles
$miercoles = ($dia == 3);

if ($miercoles) {
    $precio = $precio * 0.50;
} 
// ---------- EJERCICIO 2 · Notas (elseif, ternario, &&) ----------
// TODO 2
// Calcular promedio
$promedio = ($nota1 + $nota2 + $nota3) / 3;

// Determinar letra según el promedio
if ($promedio >= 90) {
    $letra = "A";

} elseif ($promedio >= 80) {
    $letra = "B";

} elseif ($promedio >= 70) {
    $letra = "C";

} elseif ($promedio >= 60) {
    $letra = "D";

} else {
    $letra = "F";
}

// Determinar estado con operador ternario
$estado = ($promedio >= 70) ? "Aprobado" : "Reprobado";

// Determinar cuadro de honor usando &&
$cuadroHonor = (
    $promedio >= 90 &&
    $nota1 >= 80 &&
    $nota2 >= 80 &&
    $nota3 >= 80
) ? "Sí" : "No";  

// ---------- EJERCICIO 3 · Día de la semana (switch) ----------
// TODO 3

// Switch1: nombre del día
switch ($dia) {
    case 1:
        $nombreDia = "Lunes";
        break;

    case 2:
        $nombreDia = "Martes";
        break;

    case 3:
        $nombreDia = "Miércoles";
        break;

    case 4:
        $nombreDia = "Jueves";
        break;

    case 5:
        $nombreDia = "Viernes";
        break;

    case 6:
        $nombreDia = "Sábado";
        break;

    case 7:
        $nombreDia = "Domingo";
        break;

    default:
        $nombreDia = "Día inválido";
        break;
}

// Switch2: tipo de día
switch ($dia) {
    case 1:
    case 2:
    case 3:
    case 4:
    case 5:
        $tipoDia = "Laboral";
        break;

    case 6:
    case 7:
        $tipoDia = "Fin de semana";
        break;

    default:
        $tipoDia = "Desconocido";
        break;
}

// ---------- EJERCICIO 4 · Mes y estación (match) ----------
// TODO 4

// match1: nombre del mes
$nombreMes = match ($mes) {
    1 => "Enero",
    2 => "Febrero",
    3 => "Marzo",
    4 => "Abril",
    5 => "Mayo",
    6 => "Junio",
    7 => "Julio",
    8 => "Agosto",
    9 => "Septiembre",
    10 => "Octubre",
    11 => "Noviembre",
    12 => "Diciembre",
    default => "Mes inválido"
};

// match2: estación en Panamá
$estacion = match ($mes) {
    12, 1, 2, 3, 4 => "Seca",
    5, 6, 7, 8, 9, 10, 11 => "Lluviosa",
    default => "Desconocida"
};

// ---------- EJERCICIO 5 · Caja de la tienda (reto integrador) ----------
// TODO 5
// Paso 1: Determinar descuento según el monto
if ($monto >= 150) {
    $pct = 15;

} elseif ($monto >= 100) {
    $pct = 10;

} elseif ($monto >= 50) {
    $pct = 5;

} else {
    $pct = 0;
}

// Paso 2: Descuento adicional por membresía
if ($esMiembro) {
    $pct += 5;
}

// Paso 3: Calcular monto después del descuento
$base = $monto - ($monto * $pct / 100);

// Paso 4: Aplicar recargo nocturno
$recargoNocturno = ($hora >= 22 || $hora < 6);

if ($recargoNocturno) {
    $base = $base * 1.03;
}

// Paso 5: Aplicar ITBMS del 7%
$total = $base + ($base * ITBMS);

?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <!-- TODO 0.3: <meta name="lab9-huella" content="..."> con el valor de $huella -->
  <meta name="lab9-huella" content="<?= $huella ?>">
  <title>Lab 9 · Estructuras de control</title>
  <!-- TODO CSS-1: enlaza css/estilos.css (CSS externo) -->
  <link rel="stylesheet" href="css/estilos.css">
  <!-- TODO CSS-2: agrega un <style> interno con al menos 2 reglas -->
  <style>
    body {
        font-family: Arial, sans-serif;
        margin: 20px;
    }

    h2 {
        color: #333333;
    }
  </style>
</head>
<body>
  <header>
    <!-- TODO CSS-3: agrega un atributo style (CSS en línea) a este h1 -->
    <h1 style="color: #FFFFFF;">
    Laboratorio #9 · Estructuras de control
    </h1>
    <p id="autor"><Autor: Wai Chung</p>
  </header>

  <!-- TODO 0.5: el id de <main> es "lab9-" + tu apellido en minúsculas, sin tildes (ver documento) -->
  <main id="lab9-chung">

    <section id="ej0">
      <h2>Ejercicio 0 · Tipos de datos</h2>
      <table id="ej0-tipos">
        <thead>
          <tr><th>Variable</th><th>Tipo</th></tr>
        </thead>
        <tbody>
          <!-- TODO 0.6: 5 filas <tr> con el nombre de la variable y su gettype() -->
          <tr>
            <td>$nombreCompleto</td>
            <td><?= gettype($nombreCompleto) ?></td>
          </tr>
          <tr>
            <td>$edad</td>
            <td><?= gettype($edad) ?></td>
          </tr>
          <tr>
            <td>$esMiembro</td>
                <td><?= gettype($esMiembro) ?></td>
          </tr>
          <tr>
            <td>$descuento</td>
            <td><?= gettype($descuento) ?></td>
          </tr>
          <tr>
            <td>$vacio</td>
            <td><?= gettype($vacio) ?></td>
          </tr>
        </tbody>
      </table>
    </section>

    <section id="ej1">
      <h2>Ejercicio 1 · Boleto de cine</h2>

      <p id="ej1-res">
        Categoría: <?= $categoria ?> |
        Precio final: B/. <?= number_format($precio, 2) ?> |
        Miércoles 50%: <?= $miercoles ? "Sí" : "No" ?>
      </p>
    </section>

    <section id="ej2">
      <h2>Ejercicio 2 · Notas</h2>
      <!-- TODO CSS-4: agrega la clase "ok" o "error" con PHP según el estado -->
      <p id="ej2-res" class="resultado <?= $estado == 'Aprobado' ? 'ok' : 'error' ?>">
        Promedio: <?= number_format($promedio, 2) ?> |
        Letra: <?= $letra ?> |
        Estado: <?= $estado ?> |
        Cuadro de honor: <?= $cuadroHonor ?>
    </p>
    </section>

    <section id="ej3">
      <h2>Ejercicio 3 · Día de la semana</h2>
      <p id="ej3-res">
        Día: <?= $nombreDia ?> | Tipo: <?= $tipoDia ?>
      </p>
    </section>

    <section id="ej4">
      <h2>Ejercicio 4 · Mes y estación</h2>
      <p id="ej4-res">
        Mes: <?= $nombreMes ?> | Estación: <?= $estacion ?>
      </p>
    </section>

    <section id="ej5">
      <h2>Ejercicio 5 · Caja de la tienda</h2>

      <p id="ej5-monto">
          Monto de compra: B/. <?= number_format($monto, 2) ?>
      </p>

      <p id="ej5-descuento">
          Descuento aplicado: <?= $pct ?>%
      </p>

      <p id="ej5-recargo">
          Recargo nocturno: <?= $recargoNocturno ? "Sí" : "No" ?>
      </p>

      <p id="ej5-total">
          Total a pagar: B/. <?= number_format($total, 2) ?>
      </p>
    </section>

  </main>

  <footer id="firma"><Lab 9 · <?= $nombreCompleto ?> · Semilla <?= SEMILLA ?>></footer>
</body>
</html>
