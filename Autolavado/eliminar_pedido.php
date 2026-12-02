<?php
require_once __DIR__ . '/conexion.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
header('Allow: POST');
http_response_code(405);
exit('Usa el botón Eliminar pedido desde el detalle.');
}
$folio = filter_input(INPUT_POST, 'folio', FILTER_VALIDATE_INT);
if (!$folio || $folio < 1 || $folio > 4294967295) {
http_response_code(400);
exit('El folio no es válido.');
}
$bd = conectarBaseDatos();
$bd->begin_transaction();
try {
$bloqueo = $bd->prepare('SELECT id FROM pedidos WHERE id = ? FOR UPDATE');
$bloqueo->bind_param('i', $folio);
$bloqueo->execute();
$existe = $bloqueo->get_result()->fetch_assoc();
if (!$existe) {
$bd->rollback();
http_response_code(404);
exit('El pedido ya no existe. Regresa al historial.');
}
$detalle = $bd->prepare('DELETE FROM detalle_pedido WHERE pedido_id = ?');
$detalle->bind_param('i', $folio);
$detalle->execute();
$pedido = $bd->prepare('DELETE FROM pedidos WHERE id = ?');
$pedido->bind_param('i', $folio);
$pedido->execute();
$bd->commit();
} catch (mysqli_sql_exception $error) {
$bd->rollback();
error_log($error->getMessage());
http_response_code(500);
exit('No se pudo eliminar el pedido.');
}
header('Location: historial_pedidos.php', true, 303);
exit;