<?php
session_start();
require_once 'config/database.php';
verificar_sesion();

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $sql = "DELETE FROM gastos WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $_SESSION['mensaje'] = "Gasto eliminado correctamente";
    }
    $stmt->close();
}

header("Location: gastos.php");
exit();
?>
