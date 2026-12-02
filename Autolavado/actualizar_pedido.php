<?php
require_once __DIR__ . '/conexion.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
header('Allow: POST');
http_response_code(405);
exit('Usa el botón Cambiar horario desde el detalle.');
}
$folio = filter_input(INPUT_POST, 'folio', FILTER_VALIDATE_INT);
$horario = $_POST['horario'] ?? '';
if (!$folio || $folio < 1 || $folio > 4294967295) {
http_response_code(400);
exit('El folio no es válido.');
}
if (!in_array($horario, ['10:00', '12:00', '16:00'], true)) {
http_response_code(400);
exit('El horario no es válido.');
}
$bd = conectarBaseDatos();
$consulta = $bd->prepare('UPDATE pedidos SET horario = ? WHERE id = ?');
$consulta->bind_param('si', $horario, $folio);
$consulta->execute();
header('Location: detalle_pedido.php?folio=' . $folio, true, 303);
exit;