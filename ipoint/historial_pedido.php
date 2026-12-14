<?php
declare(strict_types=1);
require_once __DIR__ . '/conexion.php';

$error = '';
$pedidos = [];
$detallesPorPedido = [];
$busqueda = trim((string) ($_GET['q'] ?? ''));

try {
    $conexion = conectarBaseDatos();

    if ($busqueda !== '') {
        if (ctype_digit($busqueda)) {
            $folioBuscado = (int) $busqueda;
            $stmt = $conexion->prepare(
                'SELECT id, cliente, direccion, fecha, hora, subtotal, descuento, total, creado_en
                 FROM pedidos
                 WHERE id = ?
                 ORDER BY id DESC'
            );
            $stmt->bind_param('i', $folioBuscado);
        } else {
            $like = '%' . $busqueda . '%';
            $stmt = $conexion->prepare(
                'SELECT id, cliente, direccion, fecha, hora, subtotal, descuento, total, creado_en
                 FROM pedidos
                 WHERE cliente LIKE ?
                 ORDER BY id DESC'
            );
            $stmt->bind_param('s', $like);
        }
        $stmt->execute();
        $pedidos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    } else {
        $resultado = $conexion->query(
            'SELECT id, cliente, direccion, fecha, hora, subtotal, descuento, total, creado_en
             FROM pedidos
             ORDER BY id DESC'
        );
        $pedidos = $resultado->fetch_all(MYSQLI_ASSOC);
    }

    if ($pedidos !== []) {
        $stmtDetalle = $conexion->prepare(
            'SELECT id, pedido_id, producto, cantidad, precio_unitario
             FROM detalle_pedido
             WHERE pedido_id = ?
             ORDER BY id ASC'
        );
        foreach ($pedidos as $pedido) {
            $idPedido = (int) $pedido['id'];
            $stmtDetalle->bind_param('i', $idPedido);
            $stmtDetalle->execute();
            $detallesPorPedido[$idPedido] = $stmtDetalle->get_result()->fetch_all(MYSQLI_ASSOC);
        }
        $stmtDetalle->close();
    }
} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
    $error = 'No se pudo cargar el historial de pedidos.';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>iPoint Store | Historial de pedidos</title>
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
    <h1>Historial de pedidos iPoint Store</h1>
    <form method="get" action="historial_pedido.php">
      <label for="buscar-historial">Buscar por folio o cliente</label>
      <input
        id="buscar-historial"
        name="q"
        type="text"
        maxlength="60"
        placeholder="Ej. 12 o Ana"
        value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>"
      >
      <button type="submit">Buscar</button>
      <?php if ($busqueda !== ''): ?>
        <a href="historial_pedido.php">Ver todos</a>
      <?php endif; ?>
    </form>

    <?php if ($error !== ''): ?>
      <p class="pedido-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php elseif ($pedidos === []): ?>
      <p>No hay pedidos registrados<?= $busqueda !== '' ? ' para esa búsqueda' : '' ?>.</p>
    <?php else: ?>
      <?php foreach ($pedidos as $pedido): ?>
        <?php $idPedido = (int) $pedido['id']; ?>
        <section>
          <h2>Pedido #<?= $idPedido ?></h2>
          <p><strong>Cliente:</strong> <?= htmlspecialchars((string) $pedido['cliente'], ENT_QUOTES, 'UTF-8') ?></p>
          <p><strong>Dirección:</strong> <?= htmlspecialchars((string) $pedido['direccion'], ENT_QUOTES, 'UTF-8') ?></p>
          <p><strong>Fecha:</strong> <?= htmlspecialchars((string) $pedido['fecha'], ENT_QUOTES, 'UTF-8') ?></p>
          <p><strong>Hora:</strong> <?= htmlspecialchars((string) $pedido['hora'], ENT_QUOTES, 'UTF-8') ?></p>
          <p><strong>Registrado:</strong> <?= htmlspecialchars((string) $pedido['creado_en'], ENT_QUOTES, 'UTF-8') ?></p>

          <?php if (!empty($detallesPorPedido[$idPedido])): ?>
            <ul>
              <?php foreach ($detallesPorPedido[$idPedido] as $linea): ?>
                <li>
                  <?= (int) $linea['cantidad'] ?> x
                  <?= htmlspecialchars((string) $linea['producto'], ENT_QUOTES, 'UTF-8') ?>
                  ($<?= number_format((float) $linea['precio_unitario'], 2) ?> MXN c/u)
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>

          <p>Subtotal: $<?= number_format((float) $pedido['subtotal'], 2) ?> MXN</p>
          <p>Descuento: $<?= number_format((float) $pedido['descuento'], 2) ?> MXN</p>
          <p><strong>Total:</strong> $<?= number_format((float) $pedido['total'], 2) ?> MXN</p>
          <p>
            <a href="detalle_pedido.php?folio=<?= $idPedido ?>">Ver detalle</a>
            <a href="actualizar_pedido.php?folio=<?= $idPedido ?>">Editar</a>
            <a href="eliminar_pedido.php?folio=<?= $idPedido ?>">Eliminar</a>
          </p>
        </section>
      <?php endforeach; ?>
    <?php endif; ?>
  </main>

  <footer>
    <p>iPoint Store</p>
  </footer>
</body>
</html>
