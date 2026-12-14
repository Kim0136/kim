<?php
declare(strict_types=1);
require_once __DIR__ . '/guardar_pedido.php';
$catalogo = require __DIR__ . '/catalogo.php';

function esFechaValida(string $fecha): bool
{
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $fecha);
    return $dt !== false && $dt->format('Y-m-d') === $fecha;
}

$error = '';
$detalle = [];
$subtotal = 0.0;
$folio = null;

$cliente = is_string($_POST['cliente'] ?? null) ? trim((string) $_POST['cliente']) : '';
$direccion = is_string($_POST['direccion'] ?? null) ? trim((string) $_POST['direccion']) : '';
$fecha = is_string($_POST['fecha'] ?? null) ? trim((string) $_POST['fecha']) : '';
$horaRaw = $_POST['hora'] ?? ($_POST['horario'] ?? null);
$hora = is_string($horaRaw) ? substr(trim($horaRaw), 0, 5) : '';
$cantidades = $_POST['cantidades'] ?? [];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $error = 'Confirma el pedido desde Shopping.';
} elseif ($cliente === '' || !preg_match('/^.{1,60}$/us', $cliente)) {
    $error = 'Escribe un nombre de hasta 60 caracteres.';
} elseif ($direccion === '' || !preg_match('/^.{1,150}$/us', $direccion)) {
    $error = 'Escribe una dirección de hasta 150 caracteres.';
} elseif (!esFechaValida($fecha)) {
    $error = 'Selecciona una fecha válida.';
} elseif (!in_array($hora, ['10:00', '12:00', '16:00'], true)) {
    $error = 'Selecciona una hora válida.';
} elseif (!is_array($cantidades)) {
    $error = 'Revisa las cantidades del pedido.';
}

if ($error === '') {
    foreach ($cantidades as $clave => $valor) {
        if (!is_string($clave) || !isset($catalogo[$clave])) {
            $error = 'Revisa los productos y las cantidades.';
            break;
        }

        $cantidad = (is_string($valor) && $valor === '')
            ? 0
            : filter_var($valor, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 0, 'max_range' => 9999],
            ]);

        if ($cantidad === false) {
            $error = 'Revisa los productos y las cantidades.';
            break;
        }

        $cantEntera = (int) $cantidad;
        if ($cantEntera === 0) {
            continue;
        }

        $productoInfo = $catalogo[$clave];
        $precioUnitario = (float) $productoInfo['precio'];
        $importe = round($cantEntera * $precioUnitario, 2);
        $subtotal = round($subtotal + $importe, 2);

        $detalle[] = [
            'producto'        => $productoInfo['nombre'],
            'cantidad'        => $cantEntera,
            'importe'         => $importe,
            'precio_unitario' => $precioUnitario,
        ];
    }

    if ($error === '' && $detalle === []) {
        $error = 'Agrega al menos un producto.';
    }
}

$descuento = 0.0;
$total = 0.0;

if ($error === '') {
    $subtotal = round($subtotal, 2);
    $descuento = $subtotal >= 300 ? round($subtotal * 0.10, 2) : 0.0;
    $total = round($subtotal - $descuento, 2);

    try {
        $folio = guardarPedido(
            $cliente,
            $direccion,
            $fecha,
            $hora,
            $subtotal,
            $descuento,
            $total,
            $detalle
        );
    } catch (Throwable $fallo) {
        error_log($fallo->getMessage());
        http_response_code(500);
        $error = 'El pedido no se pudo guardar.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>iPoint Store | Pedido</title>
  <link rel="stylesheet" href="estilos.css">
</head>
<body>
  <header>
    <nav class="menu">
      <h2>iPoint Store</h2>
      <a href="dispositivos.html">Inicio</a>
      <a href="dispositivos.html#phone">Cell Phone</a>
      <a href="dispositivos.html#tablet">Tablet</a>
      <a href="dispositivos.html#laptop">Laptop</a>
      <a href="dispositivos.html#otros">Otros</a>
      <a href="dispositivos.html#shopping">Shopping</a>
      <a href="historial_pedido.php">Historial</a>
      <a href="actualizar_pedido.php">Actualizar pedido</a>
      <a href="eliminar_pedido.php">Eliminar pedido</a>
    </nav>
  </header>

  <main>
    <h1>Resumen del pedido</h1>
    <?php if ($error !== ''): ?>
      <p class="pedido-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php else: ?>
      <p>Pedido guardado. Folio #<?= (int) $folio ?></p>
      <p>Cliente: <?= htmlspecialchars($cliente, ENT_QUOTES, 'UTF-8') ?></p>
      <p>Dirección: <?= htmlspecialchars($direccion, ENT_QUOTES, 'UTF-8') ?></p>
      <p>Fecha: <?= htmlspecialchars($fecha, ENT_QUOTES, 'UTF-8') ?></p>
      <p>Hora: <?= htmlspecialchars($hora, ENT_QUOTES, 'UTF-8') ?></p>
      <ul>
        <?php foreach ($detalle as $linea): ?>
          <li>
            <?= (int) $linea['cantidad'] ?> x
            <?= htmlspecialchars((string) $linea['producto'], ENT_QUOTES, 'UTF-8') ?>
            ($<?= number_format((float) $linea['importe'], 2) ?> MXN)
          </li>
        <?php endforeach; ?>
      </ul>
      <p>Subtotal: $<?= number_format($subtotal, 2) ?> MXN</p>
      <p>Descuento: $<?= number_format($descuento, 2) ?> MXN</p>
      <p>Total: $<?= number_format($total, 2) ?> MXN</p>
    <?php endif; ?>
    <a href="dispositivos.html#shopping">Volver a Shopping</a>
  </main>

  <footer>
    <p>iPoint Store</p>
  </footer>
</body>
</html>
