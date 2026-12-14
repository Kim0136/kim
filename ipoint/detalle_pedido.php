<?php
declare(strict_types=1);
require_once __DIR__ . '/conexion.php';

$error = '';
$pedido = null;
$detalle = [];

$folioRaw = $_GET['folio'] ?? '';
$folio = filter_var($folioRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if ($folio === false || $folio === null) {
    $error = 'Indica un folio válido para ver el detalle.';
} else {
    try {
        $conexion = conectarBaseDatos();
        $idBuscar = (int) $folio;

        $stmtPedido = $conexion->prepare(
            'SELECT id, cliente, direccion, fecha, hora, subtotal, descuento, total, creado_en
             FROM pedidos
             WHERE id = ?'
        );
        $stmtPedido->bind_param('i', $idBuscar);
        $stmtPedido->execute();
        $pedido = $stmtPedido->get_result()->fetch_assoc();
        $stmtPedido->close();

        if (!$pedido) {
            $error = 'No se encontró ningún pedido con el folio #' . $idBuscar . '.';
        } else {
            $stmtDetalle = $conexion->prepare(
                'SELECT id, pedido_id, producto, cantidad, precio_unitario
                 FROM detalle_pedido
                 WHERE pedido_id = ?
                 ORDER BY id ASC'
            );
            $stmtDetalle->bind_param('i', $idBuscar);
            $stmtDetalle->execute();
            $detalle = $stmtDetalle->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmtDetalle->close();
        }
    } catch (Throwable $e) {
        error_log($e->getMessage());
        http_response_code(500);
        $error = 'No se pudo cargar el detalle del pedido.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>iPoint Store | Detalle del pedido</title>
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
    <h1>Detalle del pedido iPoint Store</h1>
    <?php if ($error !== ''): ?>
      <p class="pedido-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php elseif ($pedido): ?>
      <?php $idPedido = (int) $pedido['id']; ?>
      <section>
        <h2>Pedido #<?= $idPedido ?></h2>
        <p><strong>Cliente:</strong> <?= htmlspecialchars((string) $pedido['cliente'], ENT_QUOTES, 'UTF-8') ?></p>
        <p><strong>Dirección:</strong> <?= htmlspecialchars((string) $pedido['direccion'], ENT_QUOTES, 'UTF-8') ?></p>
        <p><strong>Fecha:</strong> <?= htmlspecialchars((string) $pedido['fecha'], ENT_QUOTES, 'UTF-8') ?></p>
        <p><strong>Hora:</strong> <?= htmlspecialchars((string) $pedido['hora'], ENT_QUOTES, 'UTF-8') ?></p>
        <p><strong>Registrado:</strong> <?= htmlspecialchars((string) $pedido['creado_en'], ENT_QUOTES, 'UTF-8') ?></p>

        <?php if ($detalle === []): ?>
          <p>Este pedido no tiene productos registrados.</p>
        <?php else: ?>
          <table>
            <thead>
              <tr>
                <th>Producto</th>
                <th>Cantidad</th>
                <th>Precio unitario</th>
                <th>Importe</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($detalle as $linea): ?>
                <?php
                $cantidad = (int) $linea['cantidad'];
                $precioUnitario = (float) $linea['precio_unitario'];
                $importe = round($cantidad * $precioUnitario, 2);
                ?>
                <tr>
                  <td><?= htmlspecialchars((string) $linea['producto'], ENT_QUOTES, 'UTF-8') ?></td>
                  <td><?= $cantidad ?></td>
                  <td>$<?= number_format($precioUnitario, 2) ?> MXN</td>
                  <td>$<?= number_format($importe, 2) ?> MXN</td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>

        <p>Subtotal: $<?= number_format((float) $pedido['subtotal'], 2) ?> MXN</p>
        <p>Descuento: $<?= number_format((float) $pedido['descuento'], 2) ?> MXN</p>
        <p><strong>Total:</strong> $<?= number_format((float) $pedido['total'], 2) ?> MXN</p>
        <p>
          <a href="actualizar_pedido.php?folio=<?= $idPedido ?>">Editar</a>
          <a href="eliminar_pedido.php?folio=<?= $idPedido ?>">Eliminar</a>
          <a href="historial_pedido.php">Volver al historial</a>
        </p>
      </section>
    <?php endif; ?>
  </main>

  <footer>
    <p>iPoint Store</p>
  </footer>
</body>
</html>
