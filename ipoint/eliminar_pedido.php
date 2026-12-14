<?php
declare(strict_types=1);
require_once __DIR__ . '/conexion.php';

$mensaje = '';
$error = '';
$pedido = null;
$detalle = [];

$folioRaw = $_POST['folio'] ?? ($_GET['folio'] ?? '');
$folio = filter_var($folioRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

try {
    $conexion = conectarBaseDatos();

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'eliminar') {
        if ($folio === false || $folio === null) {
            $error = 'Folio de pedido no válido.';
        } else {
            $idEliminar = (int) $folio;
            $conexion->begin_transaction();
            try {
                $stmtDetalle = $conexion->prepare('DELETE FROM detalle_pedido WHERE pedido_id = ?');
                $stmtDetalle->bind_param('i', $idEliminar);
                $stmtDetalle->execute();
                $stmtDetalle->close();

                $stmtPedido = $conexion->prepare('DELETE FROM pedidos WHERE id = ?');
                $stmtPedido->bind_param('i', $idEliminar);
                $stmtPedido->execute();
                $borrados = $stmtPedido->affected_rows;
                $stmtPedido->close();

                $conexion->commit();

                if ($borrados > 0) {
                    $mensaje = 'Pedido #' . $idEliminar . ' y su detalle fueron eliminados de iPoint Store.';
                    $folio = false;
                } else {
                    $error = 'No existía ningún pedido con el folio #' . $idEliminar . '.';
                }
            } catch (Throwable $txError) {
                $conexion->rollback();
                throw $txError;
            }
        }
    }

    if ($folio !== false && $folio !== null) {
        $idBuscar = (int) $folio;
        $stmtConsulta = $conexion->prepare(
            'SELECT id, cliente, fecha, hora, subtotal, descuento, total, creado_en
             FROM pedidos
             WHERE id = ?'
        );
        $stmtConsulta->bind_param('i', $idBuscar);
        $stmtConsulta->execute();
        $pedido = $stmtConsulta->get_result()->fetch_assoc();
        $stmtConsulta->close();

        if ($pedido) {
            $stmtItems = $conexion->prepare(
                'SELECT producto, cantidad, precio_unitario
                 FROM detalle_pedido
                 WHERE pedido_id = ?
                 ORDER BY id ASC'
            );
            $stmtItems->bind_param('i', $idBuscar);
            $stmtItems->execute();
            $detalle = $stmtItems->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmtItems->close();
        } elseif ($error === '') {
            $error = 'No se encontró ningún pedido con el folio #' . $idBuscar . '.';
        }
    }
} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
    $error = 'No se pudo eliminar el pedido.';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>iPoint Store | Eliminar pedido</title>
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
    <h1>Eliminar pedido iPoint Store</h1>
    <form method="get" action="eliminar_pedido.php">
      <label for="folio-eliminar">Folio del pedido a eliminar</label>
      <input
        id="folio-eliminar"
        name="folio"
        type="number"
        min="1"
        step="1"
        required
        value="<?= ($folio !== false && $folio !== null) ? (int) $folio : '' ?>"
      >
      <button type="submit">Buscar pedido</button>
    </form>

    <?php if ($mensaje !== ''): ?>
      <p><?= htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
      <p class="pedido-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <?php if ($pedido): ?>
      <section>
        <h2>Detalle del pedido #<?= (int) $pedido['id'] ?></h2>
        <p><strong>Cliente:</strong> <?= htmlspecialchars((string) $pedido['cliente'], ENT_QUOTES, 'UTF-8') ?></p>
        <p><strong>Fecha y hora:</strong> <?= htmlspecialchars((string) $pedido['fecha'] . ' ' . (string) $pedido['hora'], ENT_QUOTES, 'UTF-8') ?></p>
        <p><strong>Total:</strong> $<?= number_format((float) $pedido['total'], 2) ?> MXN</p>

        <?php if ($detalle !== []): ?>
          <ul>
            <?php foreach ($detalle as $linea): ?>
              <li>
                <?= (int) $linea['cantidad'] ?> x
                <?= htmlspecialchars((string) $linea['producto'], ENT_QUOTES, 'UTF-8') ?>
                ($<?= number_format((float) $linea['precio_unitario'], 2) ?> MXN c/u)
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>

        <form method="post" action="eliminar_pedido.php">
          <input type="hidden" name="accion" value="eliminar">
          <input type="hidden" name="folio" value="<?= (int) $pedido['id'] ?>">
          <button type="submit" id="vaciar-pedido">Confirmar eliminación del pedido</button>
        </form>
      </section>
    <?php endif; ?>
  </main>

  <footer>
    <p>iPoint Store</p>
  </footer>
</body>
</html>


