<?php
declare(strict_types=1);
require_once __DIR__ . '/conexion.php';

try {
    $conexion = conectarBaseDatos();
    $resultado = $conexion->query('SELECT DATABASE()');
    [$base] = $resultado->fetch_row();
    echo 'Conexión correcta a: ' . htmlspecialchars((string) $base, ENT_QUOTES, 'UTF-8');
} catch (mysqli_sql_exception $error) {
    http_response_code(500);
    error_log($error->getMessage());
    echo 'Error de conexión: ' . htmlspecialchars($error->getMessage(), ENT_QUOTES, 'UTF-8');
}
