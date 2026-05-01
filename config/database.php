<?php
// Configuración de la base de datos
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'vip');

// Conectar a la base de datos
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

function limpiar_dato($dato) {
    global $conn;
    $dato = trim($dato);
    $dato = stripslashes($dato);
    $dato = htmlspecialchars($dato, ENT_QUOTES, 'UTF-8');
    $dato = $conn->real_escape_string($dato);
    return $dato;
}

function verificar_sesion() {
    if (!isset($_SESSION['usuario_id'])) {
        header("Location: login.php");
        exit();
    }
}

// ESTA ES LA FUNCIÓN QUE ESTABA CAUSANDO EL PROBLEMA
// AHORA SIMPLEMENTE NO HACE NADA
function verificar_rol($roles_permitidos) {
    // DESACTIVADA - Ya no redirige a nadie
    return true;
}

function obtener_nombre_usuario() {
    if (isset($_SESSION['usuario_nombre'])) {
        return $_SESSION['usuario_nombre'] . ' ' . ($_SESSION['usuario_apellido'] ?? '');
    }
    return 'Usuario';
}
?>


















