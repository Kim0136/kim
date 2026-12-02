<?php
require_once __DIR__ . '/conexion.php';
$bd = conectarBaseDatos();
$pedidos = $bd->query(
'SELECT id, cliente, horario, total FROM pedidos ORDER BY id DESC'
);
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Mi negocio | Historial</title>
<style>
body {font: 1rem system-ui; margin: 2rem; color: #17395c}
table {border-collapse: collapse; width: 100%; margin-top: 1rem;}
th, td {padding: .75rem; border: 1px solid #c2d1e0; text-align: left;}
th {background: #e8f1fa}
a {color: #0066cc; text-decoration: none;}
a:hover {text-decoration: underline;}
</style>
</head>
<body>
<h1>Historial de pedidos</h1>
<p><a href="accesorios.html">Volver a Accesorios</a></p>
<?php if ($pedidos->num_rows === 0): ?>
<p>Aún no hay pedidos registrados.</p>
<?php else: ?>
<table>
<thead><tr>
<th>Folio</th><th>Cliente</th><th>Horario</th>
<th>Total</th><th>Acción</th>
</tr></thead>
<tbody>
<?php foreach ($pedidos as $pedido): ?>
<tr>
<td><?= (int) $pedido['id'] ?></td>
<td><?= htmlspecialchars($pedido['cliente'], ENT_QUOTES, 'UTF-8') ?></td>
<td><?= htmlspecialchars($pedido['horario'], ENT_QUOTES, 'UTF-8') ?></td>
<td>$<?= number_format((float) $pedido['total'], 2) ?></td>
<td><a href="detalle_pedido.php?folio=<?= (int) $pedido['id'] ?>">
Ver detalle
</a></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<?php endif; ?>
</body>
</html>