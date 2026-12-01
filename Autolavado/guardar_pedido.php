<?php
require_once __DIR__ . '/conexion.php';

function guardarPedido($cliente, $horario, $subtotal, $descuento, $total, $detalle): int
{
    $conexion = conectarBaseDatos();
    $conexion->begin_transaction();

    try {
        $pedido = $conexion->prepare(
            'INSERT INTO pedidos (cliente, horario, subtotal, descuento, total) VALUES (?, ?, ?, ?, ?)'
        );
        $pedido->bind_param('ssddd', $cliente, $horario, $subtotal, $descuento, $total);
        $pedido->execute();
        
        $folio = (int) $conexion->insert_id;

        $item = $conexion->prepare(
            'INSERT INTO detalle_pedido (pedido_id, producto, cantidad, precio_unitario) VALUES (?, ?, ?, ?)'
        );

        foreach ($detalle as $linea) {
            $producto = $linea['producto'];
            $cantidad = (int) $linea['cantidad'];
            $precio = (float) $linea['precio_unitario'];
            
            $item->bind_param('isid', $folio, $producto, $cantidad, $precio);
            $item->execute();
        }

        $conexion->commit();
        return $folio;

    } catch (Throwable $error) {
        $conexion->rollback();
        throw $error;
    }
}