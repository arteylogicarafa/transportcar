<?php
session_start();
require_once 'config/database.php';
require_once 'registrar_conexion.php'; // ← AGREGADO

// ← AGREGADO: Cerrar sesión en historial
if (isset($_SESSION['usuario_id'])) {
    cerrarSesion($_SESSION['usuario_id'], $conn);
}

session_unset();
session_destroy();
header("Location: login.php");
exit();
?>
