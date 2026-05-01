<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_GET['conductor_id']) || !isset($_GET['fecha_inicio']) || !isset($_GET['fecha_fin'])) {
    echo json_encode(['error' => 'Parámetros incompletos']);
    exit;
}

$conductor_id = (int)$_GET['conductor_id'];
$fecha_inicio = $_GET['fecha_inicio'];
$fecha_fin = $_GET['fecha_fin'];

// Calcular servicios y totales
$sql = "SELECT 
        COUNT(*) as total_servicios, 
        SUM(valor_total) as total_ingresos,
        GROUP_CONCAT(CONCAT('#', id) SEPARATOR ', ') as reservas
        FROM reservas 
        WHERE conductor_id = ? 
        AND estado = 'completada'
        AND DATE(fecha_servicio) BETWEEN ? AND ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("iss", $conductor_id, $fecha_inicio, $fecha_fin);
$stmt->execute();
$result = $stmt->get_result();
$datos = $result->fetch_assoc();

if (!$datos['total_ingresos']) {
    $datos['total_ingresos'] = 0;
}

echo json_encode([
    'total_servicios' => $datos['total_servicios'],
    'total_ingresos' => number_format($datos['total_ingresos'], 2),
    'reservas' => $datos['reservas'] ?? 'Ninguna'
]);
