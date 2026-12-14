<?php
declare(strict_types=1);
require_once __DIR__ . '/conexion.php';
$catalogo = require __DIR__ . '/catalogo.php';

$mensaje = '';
$error = '';
$pedido = null;
$itemsPedido = [];

$folioRaw = $_POST['folio'] ?? ($_GET['folio'] ?? '');
$folio = filter_var($folioRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

function esFechaValida(string $fecha): bool
{
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $fecha);
    return $dt !== false && $dt->format('Y-m-d') === $fecha;
}

function cargarPedidoCompleto(mysqli $conexion, int $idPedido): array
{
    $stmtPedido = $conexion->prepare(
        'SELECT id, cliente, direccion, fecha, hora, subtotal, descuento, total, creado_en
         FROM pedidos
         WHERE id = ?'
    );
    $stmtPedido->bind_param('i', $idPedido);
    $stmtPedido->execute();
    $pedidoFila = $stmtPedido->get_result()->fetch_assoc();
    $stmtPedido->close();

    if (!$pedidoFila) {
        return [null, []];
    }

    $stmtDetalle = $conexion->prepare(
        'SELECT id, pedido_id, producto, cantidad, precio_unitario
         FROM detalle_pedido
         WHERE pedido_id = ?
         ORDER BY id ASC'
    );
    $stmtDetalle->bind_param('i', $idPedido);
    $stmtDetalle->execute();
    $detalleFilas = $stmtDetalle->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmtDetalle->close();

    return [$pedidoFila, $detalleFilas];
}

try {
    $conexion = conectarBaseDatos();

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'guardar_cambios') {
        if ($folio === false || $folio === null) {
            $error = 'Folio de pedido no válido.';
        } else {
            $idFolio = (int) $folio;
            $cliente = trim((string) ($_POST['cliente'] ?? ''));
            $direccion = trim((string) ($_POST['direccion'] ?? ''));
            $fecha = trim((string) ($_POST['fecha'] ?? ''));
            $hora = substr(trim((string) ($_POST['hora'] ?? '')), 0, 5);
            $cantidades = $_POST['cantidades'] ?? [];

            if ($cliente === '' || !preg_match('/^.{1,60}$/us', $cliente)) {
                $error = 'Escribe un nombre de cliente de hasta 60 caracteres.';
            } elseif ($direccion === '' || !preg_match('/^.{1,200}$/us', $direccion)) {
                $error = 'Escribe una dirección de hasta 200 caracteres.';
            } elseif (!esFechaValida($fecha)) {
                $error = 'Selecciona una fecha válida.';
            } elseif ($hora === '' || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $hora)) {
                $error = 'Selecciona una hora válida.';
            } elseif (!is_array($cantidades)) {
                $error = 'Revisa las cantidades de los productos.';
            } else {
                $nuevoDetalle = [];
                $subtotal = 0.0;

                foreach ($cantidades as $clave => $valor) {
                    if (!is_string($clave) || !isset($catalogo[$clave])) {
                        $error = 'Producto no reconocido en el catálogo de iPoint Store.';
                        break;
                    }

                    $cantidad = (is_string($valor) && $valor === '')
                        ? 0
                        : filter_var($valor, FILTER_VALIDATE_INT, [
                            'options' => ['min_range' => 0, 'max_range' => 9999],
                        ]);

                    if ($cantidad === false) {
                        $error = 'Cantidad no válida en uno de los productos.';
                        break;
                    }

                    $cantEntera = (int) $cantidad;
                    if ($cantEntera === 0) {
                        continue;
                    }

                    $prod = $catalogo[$clave];
                    $precioUnitario = (float) $prod['precio'];
                    $importe = round($cantEntera * $precioUnitario, 2);
                    $subtotal = round($subtotal + $importe, 2);

                    $nuevoDetalle[] = [
                        'producto'        => $prod['nombre'],
                        'cantidad'        => $cantEntera,
                        'precio_unitario' => $precioUnitario,
                    ];
                }

                if ($error === '' && $nuevoDetalle === []) {
                    $error = 'El pedido debe tener al menos 1 producto con cantidad mayor a 0.';
                }

                if ($error === '') {
                    $subtotal = round($subtotal, 2);
                    $descuento = $subtotal >= 300 ? round($subtotal * 0.10, 2) : 0.0;
                    $total = round($subtotal - $descuento, 2);

                    $conexion->begin_transaction();
                    try {
                        $stmtUpd = $conexion->prepare(
                            'UPDATE pedidos
                             SET cliente = ?, direccion = ?, fecha = ?, hora = ?, subtotal = ?, descuento = ?, total = ?
                             WHERE id = ?'
                        );
                        $stmtUpd->bind_param(
                            'ssssdddi',
                            $cliente,
                            $direccion,
                            $fecha,
                            $hora,
                            $subtotal,
                            $descuento,
                            $total,
                            $idFolio
                        );
                        $stmtUpd->execute();
                        $stmtUpd->close();

                        [$existe] = cargarPedidoCompleto($conexion, $idFolio);
                        if (!$existe) {
                            throw new RuntimeException('El folio indicado no existe.');
                        }

                        $stmtDel = $conexion->prepare('DELETE FROM detalle_pedido WHERE pedido_id = ?');
                        $stmtDel->bind_param('i', $idFolio);
                        $stmtDel->execute();
                        $stmtDel->close();

                        $stmtIns = $conexion->prepare(
                            'INSERT INTO detalle_pedido (pedido_id, producto, cantidad, precio_unitario)
                             VALUES (?, ?, ?, ?)'
                        );
                        foreach ($nuevoDetalle as $linea) {
                            $nomProd = (string) $linea['producto'];
                            $cantProd = (int) $linea['cantidad'];
                            $precProd = (float) $linea['precio_unitario'];
                            $stmtIns->bind_param('isid', $idFolio, $nomProd, $cantProd, $precProd);
                            $stmtIns->execute();
                        }
                        $stmtIns->close();

                        $conexion->commit();
                        $mensaje = 'Pedido #' . $idFolio . ' actualizado correctamente en iPoint Store.';
                    } catch (Throwable $txError) {
                        $conexion->rollback();
                        throw $txError;
                    }
                }
            }
        }
    }

    if ($folio !== false && $folio !== null) {
        [$pedido, $itemsPedido] = cargarPedidoCompleto($conexion, (int) $folio);
        if (!$pedido && $error === '') {
            $error = 'No se encontró ningún pedido con el folio #' . (int) $folio . '.';
        }
    }
} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
    $error = 'Ocurrió un error al procesar la actualización del pedido.';
}

$cantidadesActuales = [];
foreach ($itemsPedido as $filaItem) {
    foreach ($catalogo as $claveCat => $infoCat) {
        if ($infoCat['nombre'] === $filaItem['producto']) {
            $cantidadesActuales[$claveCat] = (int) $filaItem['cantidad'];
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>iPoint Store | Actualizar pedido</title>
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
    <h1>Actualizar pedido iPoint Store</h1>
    <form method="get" action="actualizar_pedido.php">
      <label for="buscar-folio">Folio del pedido</label>
      <input
        id="buscar-folio"
        name="folio"
        type="number"
        min="1"
        step="1"
        required
        value="<?= ($folio !== false && $folio !== null) ? (int) $folio : '' ?>"
      >
      <button type="submit">Buscar folio</button>
    </form>

    <?php if ($mensaje !== ''): ?>
      <p><?= htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
      <p class="pedido-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <?php if ($pedido): ?>
      <?php $horaActual = substr((string) $pedido['hora'], 0, 5); ?>
      <form method="post" action="actualizar_pedido.php">
        <input type="hidden" name="accion" value="guardar_cambios">
        <input type="hidden" name="folio" value="<?= (int) $pedido['id'] ?>">

        <p><strong>Folio actual:</strong> #<?= (int) $pedido['id'] ?></p>

        <label for="cliente">Nombre del cliente</label>
        <input
          id="cliente"
          name="cliente"
          type="text"
          maxlength="60"
          required
          value="<?= htmlspecialchars((string) $pedido['cliente'], ENT_QUOTES, 'UTF-8') ?>"
        >

        <label for="direccion">Dirección de entrega</label>
        <input
          id="direccion"
          name="direccion"
          type="text"
          maxlength="200"
          required
          value="<?= htmlspecialchars((string) $pedido['direccion'], ENT_QUOTES, 'UTF-8') ?>"
        >

        <label for="fecha">Fecha</label>
        <input
          id="fecha"
          name="fecha"
          type="date"
          required
          value="<?= htmlspecialchars((string) $pedido['fecha'], ENT_QUOTES, 'UTF-8') ?>"
        >

        <label for="hora">Hora</label>
        <input
          id="hora"
          name="hora"
          type="time"
          required
          value="<?= htmlspecialchars($horaActual, ENT_QUOTES, 'UTF-8') ?>"
        >

        <h2>Productos</h2>
        <?php foreach ($catalogo as $claveProd => $prod): ?>
          <?php $cantActual = $cantidadesActuales[$claveProd] ?? 0; ?>
          <div>
            <label for="cant-<?= htmlspecialchars($claveProd, ENT_QUOTES, 'UTF-8') ?>">
              <?= htmlspecialchars((string) $prod['nombre'], ENT_QUOTES, 'UTF-8') ?>
              ($<?= number_format((float) $prod['precio'], 2) ?> MXN)
            </label>
            <input
              id="cant-<?= htmlspecialchars($claveProd, ENT_QUOTES, 'UTF-8') ?>"
              name="cantidades[<?= htmlspecialchars($claveProd, ENT_QUOTES, 'UTF-8') ?>]"
              type="number"
              min="0"
              max="9999"
              step="1"
              value="<?= $cantActual ?>"
            >
          </div>
        <?php endforeach; ?>

        <button type="submit">Guardar cambios</button>
      </form>
    <?php endif; ?>
  </main>

  <footer>
    <p>iPoint Store</p>
  </footer>
</body>
</html>

