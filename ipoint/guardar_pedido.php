<?php
declare(strict_types=1);
require_once __DIR__ . '/conexion.php';

function guardarPedido(
    string $cliente,
    string $direccion,
    string $fecha,
    string $hora,
    float $subtotal,
    float $descuento,
    float $total,
    array $detalle
): int {
    $conexion = conectarBaseDatos();
    $conexion->begin_transaction();

    try {
        $stmtPedido = $conexion->prepare(
            'INSERT INTO pedidos (cliente, direccion, fecha, hora, subtotal, descuento, total)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmtPedido->bind_param(
            'ssssddd',
            $cliente,
            $direccion,
            $fecha,
            $hora,
            $subtotal,
            $descuento,
            $total
        );
        $stmtPedido->execute();
        $folio = (int) $conexion->insert_id;
        $stmtPedido->close();

        $stmtItem = $conexion->prepare(
            'INSERT INTO detalle_pedido (pedido_id, producto, cantidad, precio_unitario)
             VALUES (?, ?, ?, ?)'
        );
        foreach ($detalle as $linea) {
            $producto = (string) $linea['producto'];
            $cantidad = (int) $linea['cantidad'];
            $precio = (float) $linea['precio_unitario'];
            $stmtItem->bind_param('isid', $folio, $producto, $cantidad, $precio);
            $stmtItem->execute();
        }
        $stmtItem->close();

        $conexion->commit();
        return $folio;
    } catch (Throwable $error) {
        $conexion->rollback();
        throw $error;
    }
}
