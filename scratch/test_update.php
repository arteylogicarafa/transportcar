<?php
require_once '../config/database.php';
$id = 1; // Assuming reserva 1 exists
$sql = "SELECT * FROM reservas LIMIT 1";
$reserva = $conn->query($sql)->fetch_assoc();
if (!$reserva) {
    die("No reserva found");
}

$id = $reserva['id'];
$cliente_id = 1;
$cond_null = 'NULL';
$vehi_null = 'NULL';
$fecha_servicio = '2026-04-25 10:00:00';
$origen = 'A';
$destino = 'B';
$tipo_servicio = 'urbano';
$ciudad = 'Cali';
$vehiculo_requerido = 'SEDAN';
$nombre_pasajero = 'Test';
$identificacion = '123';
$numero_vuelo = '';
$telefono_cliente = '123';
$telefono_conductor = '123';
$num_pasajeros = 1;
$valor_cliente = 15000;
$recargo = 0;
$valor_conductor = 10000;
$comision = 5000;
$ganancia = 5000;
$valor_total = 15000;
$metodo_pago = 'efectivo';
$observaciones = 'Test';
$estado_inicial = 'asignado';

$sql = "UPDATE reservas SET cliente_id=$cliente_id, conductor_id=$cond_null, vehiculo_id=$vehi_null,
        fecha_servicio='$fecha_servicio', origen='$origen', destino='$destino', tipo_servicio='$tipo_servicio',
        ciudad='$ciudad', vehiculo_requerido='$vehiculo_requerido',
        nombre_pasajero='$nombre_pasajero', identificacion='$identificacion', numero_vuelo='$numero_vuelo',
        telefono_cliente='$telefono_cliente', telefono_conductor='$telefono_conductor',
        numero_pasajeros=$num_pasajeros, valor_cliente=$valor_cliente, recargo=$recargo,
        valor_conductor=$valor_conductor, comision=$comision, ganancia=$ganancia, valor_total=$valor_total,
        metodo_pago='$metodo_pago', observaciones='$observaciones', estado='$estado_inicial'
        WHERE id=$id";

if ($conn->query($sql)) {
    echo "Success!";
} else {
    echo "Error: " . $conn->error;
}
?>
