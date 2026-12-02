<?php
require_once __DIR__ . '/conexion.php';
$folio = filter_input(INPUT_GET, 'folio', FILTER_VALIDATE_INT);
if (!$folio || $folio < 1 || $folio > 4294967295) {
http_response_code(400);
exit('Abre un folio válido desde historial_pedidos.php.');
}
$bd = conectarBaseDatos();
$consulta = $bd->prepare(
'SELECT cliente, horario, subtotal, descuento, total
FROM pedidos WHERE id = ?'
);
$consulta->bind_param('i', $folio);
$consulta->execute();
$pedido = $consulta->get_result()->fetch_assoc();
if (!$pedido) {
http_response_code(404);
exit('El pedido no existe. Regresa al historial.');
}
$consulta = $bd->prepare(
'SELECT producto, cantidad, precio_unitario
FROM detalle_pedido WHERE pedido_id = ? ORDER BY id'
);
$consulta->bind_param('i', $folio);
$consulta->execute();
$detalle = $consulta->get_result();
function texto($valor): string
{
return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Mi negocio | Detalle</title>
<style>
body {font: 1rem system-ui; margin: 2rem; color: #17395c}
table {border-collapse: collapse; width: 100%; margin-top: 1rem;}
th, td {padding: .75rem; border: 1px solid #c2d1e0; text-align: left;}
th {background: #e8f1fa}
form {margin: 1rem 0}
button {padding: 0.5rem 1rem; cursor: pointer;}
</style>
</head>
<body>
<h1>Pedido #<?= $folio ?></h1>
<p><a href="historial_pedidos.php">Volver al historial</a></p>
<p>Cliente: <?= texto($pedido['cliente']) ?></p>
<p>Horario: <?= texto($pedido['horario']) ?></p>
<table>
<thead><tr>
<th>Producto</th><th>Cantidad</th><th>Precio unitario</th>
</tr></thead>
<tbody>
<?php foreach ($detalle as $linea): ?>
<tr>
<td><?= texto($linea['producto']) ?></td>
<td><?= (int) $linea['cantidad'] ?></td>
<td>$<?= number_format((float) $linea['precio_unitario'], 2) ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<p>Subtotal: $<?= number_format((float) $pedido['subtotal'], 2) ?></p>
<p>Descuento: $<?= number_format((float) $pedido['descuento'], 2) ?></p>
<p><strong>Total: $<?= number_format((float) $pedido['total'], 2) ?></strong></p>

<form action="actualizar_pedido.php" method="post">
<input type="hidden" name="folio" value="<?= $folio ?>">
<label for="horario">Horario de recolección</label>
<select id="horario" name="horario" required>
<?php foreach (['10:00', '12:00', '16:00'] as $hora): ?>
<option value="<?= $hora ?>"
<?= $hora === $pedido['horario'] ? 'selected' : '' ?>>
<?= $hora ?>
</option>
<?php endforeach; ?>
</select>
<button type="submit">Cambiar horario</button>
</form>

<form action="eliminar_pedido.php" method="post"
onsubmit="return confirm('¿Eliminar este pedido de prueba?')">
<input type="hidden" name="folio" value="<?= $folio ?>">
<button type="submit" style="background: #d9534f; color: white; border: none;">Eliminar pedido</button>
</form>
</body>
</html>