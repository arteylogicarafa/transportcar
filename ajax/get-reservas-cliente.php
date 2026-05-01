<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_GET['cliente_id'])) {
    echo json_encode(['error' => 'Cliente no especificado']);
    exit();
}

$cliente_id = (int)$_GET['cliente_id'];

$sql = "SELECT r.id, DATE(r.fecha_servicio) as fecha, r.valor_total, r.estado_pago,
        COALESCE(SUM(p.monto), 0) as pagado
        FROM reservas r
        LEFT JOIN pagos_clientes p ON p.reserva_id = r.id
        WHERE r.cliente_id = $cliente_id 
        AND r.estado_pago IN ('pendiente', 'parcial')
        GROUP BY r.id
        ORDER BY r.fecha_servicio DESC 
        LIMIT 20";

$result = $conn->query($sql);
$reservas = [];

if ($result) {
    while($row = $result->fetch_assoc()) {
        $row['pendiente'] = $row['valor_total'] - $row['pagado'];
        $reservas[] = $row;
    }
}

echo json_encode($reservas);
?>