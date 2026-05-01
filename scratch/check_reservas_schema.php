<?php
require_once __DIR__ . '/../config/database.php';

$res = $conn->query("SHOW CREATE TABLE reservas");
if ($res) {
    $row = $res->fetch_assoc();
    echo $row['Create Table'];
} else {
    echo "Error: " . $conn->error;
}
