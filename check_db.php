<?php
require 'config/database.php';
$res = $conn->query("SHOW COLUMNS FROM reservas LIKE 'metodo_pago'");
$row = $res->fetch_assoc();
echo "metodo_pago type is: " . $row['Type'] . "\n";

if (strpos($row['Type'], 'enum') !== false) {
    if (strpos($row['Type'], "'pagado'") === false) {
        $new_enum = str_replace(")", ",'pagado')", $row['Type']);
        $conn->query("ALTER TABLE reservas MODIFY metodo_pago " . $new_enum . " DEFAULT 'efectivo'");
        echo "Altered ENUM to include pagado.\n";
    }
}
?>
