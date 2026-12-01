<?php
require_once __DIR__ . '/guardar_pedido.php';

// A. Catálogo con las claves exactas que envía el formulario HTML
$catalogo = [
    'Aromatizante Little Trees' => ['nombre' => 'Aromatizante Little Trees', 'precio' => 50.00],
    'Toalla de microfibra' => ['nombre' => 'Toalla de microfibra', 'precio' => 80.00],
    'Brillo para llantas en spray' => ['nombre' => 'Brillo para llantas en spray', 'precio' => 110.00],
    'Parasol delantero' => ['nombre' => 'Parasol delantero', 'precio' => 150.00],
    'Funda para volante' => ['nombre' => 'Funda para volante', 'precio' => 140.00],
    'Funda para automovil' => ['nombre' => 'Funda para automovil', 'precio' => 380.00],
];

$error = '';
$detalle = [];
$subtotal = 0;

$nombre = $_POST['cliente'] ?? '';
$cliente = is_string($nombre) ? trim($nombre) : '';
$direccion = $_POST['direccion'] ?? '';
$fecha = $_POST['fecha'] ?? '';
$horario = $_POST['horario'] ?? '';
$cantidades = $_POST['cantidades'] ?? []; // <-- Corregido: se lee $cantidades correctamente

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $error = 'Confirma el pedido desde Productos.';
} elseif ($cliente === '' || !preg_match('/^.{1,60}$/us', $cliente)) {
    $error = 'Escribe un nombre de hasta 60 caracteres.';
} elseif ($horario === '') {
    $error = 'Selecciona un horario válido.';
} elseif (!is_array($cantidades)) {
    $error = 'Revisa las cantidades del pedido.';
}

// B. Valida las cantidades y arma el detalle
if ($error === '') {
    foreach ($cantidades as $clave => $valor) {
        $cantidad = is_string($valor) && $valor === '' ? 0
            : filter_var($valor, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 0, 'max_range' => 9999],
            ]);

        if (!isset($catalogo[$clave]) || $cantidad === false) {
            $error = 'Revisa los productos y las cantidades.';
            break;
        }

        if ($cantidad === 0) {
            continue;
        }

        $producto = $catalogo[$clave];
        $importe = round($cantidad * $producto['precio'], 2);
        $subtotal += $importe;

        $detalle[] = [
            'producto' => $producto['nombre'],
            'cantidad' => $cantidad,
            'importe' => $importe,
            'precio_unitario' => $producto['precio'],
        ];
    }

    if ($error === '' && $detalle === []) {
        $error = 'Agrega al menos un producto.';
    }
}

// C. Calcula totales y guarda en la base de datos
$subtotal = round($subtotal, 2);
$descuento = $subtotal >= 1000 ? round($subtotal * 0.10, 2) : 0;
$total = round($subtotal - $descuento, 2);

$folio = null;
if ($error === '') {
    try {
        $folio = guardarPedido($cliente, $horario, $subtotal, $descuento, $total, $detalle);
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
    <meta charset="utf-8">
    <title>Car Wash-FF | Pedido</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>
    <main style="padding: 20px;">
        <h1>Resumen del pedido</h1>
        <?php if ($error !== ''): ?>
            <p style="color: red;"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php else: ?>
            <p><strong>Pedido guardado con éxito. Folio #<?= (int) $folio ?></strong></p>
            <p>Cliente: <?= htmlspecialchars($cliente, ENT_QUOTES, 'UTF-8') ?></p>
            <p>Dirección: <?= htmlspecialchars($direccion, ENT_QUOTES, 'UTF-8') ?></p>
            <p>Fecha de entrega: <?= htmlspecialchars($fecha, ENT_QUOTES, 'UTF-8') ?></p>
            <p>Recolección: <?= htmlspecialchars($horario, ENT_QUOTES, 'UTF-8') ?></p>
            <ul>
                <?php foreach ($detalle as $linea): ?>
                    <li><?= (int) $linea['cantidad'] ?> × 
                        <?= htmlspecialchars($linea['producto'], ENT_QUOTES, 'UTF-8') ?> 
                        - $<?= number_format($linea['importe'], 2) ?></li>
                <?php endforeach; ?>
            </ul>
            <p>Subtotal: $<?= number_format($subtotal, 2) ?></p>
            <p>Descuento: $<?= number_format($descuento, 2) ?></p>
            <p><strong>Total: $<?= number_format($total, 2) ?></strong></p>
        <?php endif; ?>
        <br>
        <a href="accesorios.html">Volver a Productos</a>
    </main>
</body>
</html>