<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_GET['cliente_id'])) {
    echo json_encode(['error' => 'Cliente ID requerido']);
    exit;
}

$cliente_id = (int)$_GET['cliente_id'];

$sql = "SELECT id, fecha_servicio, valor_total, estado_pago 
        FROM reservas 
        WHERE cliente_id = ? AND estado_pago != 'pagado'
        ORDER BY fecha_servicio DESC";
        
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $cliente_id);
$stmt->execute();
$result = $stmt->get_result();

$reservas = [];
while($row = $result->fetch_assoc()) {
    $reservas[] = [
        'id' => $row['id'],
        'fecha' => date('d/m/Y', strtotime($row['fecha_servicio'])),
        'valor_total' => number_format($row['valor_total'], 2),
        'estado_pago' => ucfirst($row['estado_pago'])
    ];
}

echo json_encode($reservas);
