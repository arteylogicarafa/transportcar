<?php
session_start();
require_once 'config/database.php';

echo "<h2>Diagnóstico: Relación Conductor-Vehículo</h2>";

// 1. Ver estructura de tabla vehiculos
echo "<h3>1. Estructura tabla VEHICULOS:</h3>";
$result = $conn->query("DESCRIBE vehiculos");
echo "<table border='1' style='border-collapse:collapse'>";
echo "<tr><th>Campo</th><th>Tipo</th><th>Null</th><th>Key</th></tr>";
while($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>{$row['Field']}</td>";
    echo "<td>{$row['Type']}</td>";
    echo "<td>{$row['Null']}</td>";
    echo "<td>{$row['Key']}</td>";
    echo "</tr>";
}
echo "</table>";

// 2. Ver si hay tabla asignacion_vehiculos
echo "<h3>2. ¿Existe tabla asignacion_vehiculos?</h3>";
$result = $conn->query("SHOW TABLES LIKE 'asignacion_vehiculos'");
if ($result->num_rows > 0) {
    echo "✅ SÍ existe<br>";
    
    $result2 = $conn->query("DESCRIBE asignacion_vehiculos");
    echo "<table border='1' style='border-collapse:collapse'>";
    echo "<tr><th>Campo</th><th>Tipo</th></tr>";
    while($row = $result2->fetch_assoc()) {
        echo "<tr><td>{$row['Field']}</td><td>{$row['Type']}</td></tr>";
    }
    echo "</table>";
    
    // Ver datos
    echo "<h4>Datos en asignacion_vehiculos:</h4>";
    $result3 = $conn->query("SELECT * FROM asignacion_vehiculos LIMIT 10");
    echo "<table border='1' style='border-collapse:collapse'>";
    echo "<tr><th>ID</th><th>Conductor ID</th><th>Vehículo ID</th></tr>";
    while($row = $result3->fetch_assoc()) {
        echo "<tr><td>{$row['id']}</td><td>{$row['conductor_id']}</td><td>{$row['vehiculo_id']}</td></tr>";
    }
    echo "</table>";
} else {
    echo "❌ NO existe<br>";
}

// 3. Ver vehículos y sus conductores asignados
echo "<h3>3. Vehículos actuales:</h3>";
$result = $conn->query("SELECT * FROM vehiculos LIMIT 10");
echo "<pre>";
while($row = $result->fetch_assoc()) {
    print_r($row);
}
echo "</pre>";

// 4. Ver conductores
echo "<h3>4. Conductores disponibles:</h3>";
$result = $conn->query("SELECT c.id, CONCAT(u.nombre, ' ', u.apellido) as nombre 
                        FROM conductores c 
                        INNER JOIN usuarios u ON c.usuario_id = u.id 
                        LIMIT 10");
echo "<table border='1' style='border-collapse:collapse'>";
echo "<tr><th>ID Conductor</th><th>Nombre</th></tr>";
while($row = $result->fetch_assoc()) {
    echo "<tr><td>{$row['id']}</td><td>{$row['nombre']}</td></tr>";
}
echo "</table>";
?>
