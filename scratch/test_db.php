<?php
require_once '../config/database.php';
$result = $conn->query("DESCRIBE reservas");
while ($row = $result->fetch_assoc()) {
    echo $row['Field'] . " - " . $row['Type'] . "\n";
}
?>
