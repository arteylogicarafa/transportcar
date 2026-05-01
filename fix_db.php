<?php
require_once 'config/database.php';

echo "<h2>Reparación de la tabla reservas</h2>";

// 1. Asignar IDs únicos a las filas que tienen id = 0
$sql_update = "SET @row_number = 0";
$conn->query($sql_update);

$sql_update2 = "UPDATE reservas SET id = (@row_number:=@row_number + 1) WHERE id = 0 ORDER BY fecha_servicio ASC";
if ($conn->query($sql_update2)) {
    echo "<p>✅ Filas actualizadas con IDs únicos. Filas afectadas: " . $conn->affected_rows . "</p>";
} else {
    echo "<p>⚠️ Error al actualizar filas o no había filas con id=0: " . $conn->error . "</p>";
}

// 2. Verificar si id es PRIMARY KEY
$resultado = $conn->query("SHOW KEYS FROM reservas WHERE Key_name = 'PRIMARY'");
if ($resultado && $resultado->num_rows == 0) {
    // Si no es primary key, la agregamos
    $sql_pk = "ALTER TABLE reservas ADD PRIMARY KEY (id)";
    if ($conn->query($sql_pk)) {
        echo "<p>✅ Primary Key agregada a la columna id.</p>";
    } else {
        echo "<p>❌ Error al agregar Primary Key: " . $conn->error . "</p>";
    }
} else {
    echo "<p>✅ La columna id ya es Primary Key.</p>";
}

// 3. Verificar si id es AUTO_INCREMENT
$resultado = $conn->query("SHOW COLUMNS FROM reservas LIKE 'id'");
if ($resultado && $resultado->num_rows > 0) {
    $row = $resultado->fetch_assoc();
    if (strpos($row['Extra'], 'auto_increment') === false) {
        $sql_ai = "ALTER TABLE reservas MODIFY id INT(11) NOT NULL AUTO_INCREMENT";
        if ($conn->query($sql_ai)) {
            echo "<p>✅ AUTO_INCREMENT agregado a la columna id.</p>";
        } else {
            echo "<p>❌ Error al agregar AUTO_INCREMENT: " . $conn->error . "</p>";
        }
    } else {
         echo "<p>✅ La columna id ya tiene AUTO_INCREMENT.</p>";
    }
}

echo "<h3>¡Proceso terminado! Ya puedes probar crear y editar reservas.</h3>";
echo "<a href='reservas.php'>Volver a reservas</a>";
?>
