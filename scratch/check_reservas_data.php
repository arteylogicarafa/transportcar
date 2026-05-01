<?php
require_once __DIR__ . '/../config/database.php';

$sql = "SELECT r.*, 
        CONCAT(uc.nombre, ' ', uc.apellido) as cliente_nombre,
        uc.telefono as cliente_telefono,
        CONCAT(ucond.nombre, ' ', ucond.apellido) as conductor_nombre,
        v.placa
        FROM reservas r
        INNER JOIN clientes c ON r.cliente_id = c.id
        INNER JOIN usuarios uc ON c.usuario_id = uc.id
        LEFT JOIN conductores cond ON r.conductor_id = cond.id
        LEFT JOIN usuarios ucond ON cond.usuario_id = ucond.id
        LEFT JOIN vehiculos v ON r.vehiculo_id = v.id
        WHERE 1=1 ORDER BY r.id DESC LIMIT 1";
$res = $conn->query($sql);
if ($res) {
    while($row = $res->fetch_assoc()) {
        print_r($row);
    }
} else {
    echo "Error: " . $conn->error;
}
