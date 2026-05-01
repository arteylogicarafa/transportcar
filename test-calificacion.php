<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "1. PHP funciona ✓<br>";

session_start();
echo "2. Session OK ✓<br>";

require_once 'config/database.php';
echo "3. Database OK ✓<br>";

// Simular login (ajusta estos valores)
$_SESSION['usuario_id'] = 1;
$_SESSION['usuario_rol'] = 'administrador';
echo "4. Session vars OK ✓<br>";

// Verificar PHPMailer
if (file_exists('PHPMailer/src/PHPMailer.php')) {
    echo "5. PHPMailer existe ✓<br>";
    require_once 'PHPMailer/src/Exception.php';
    require_once 'PHPMailer/src/PHPMailer.php';
    require_once 'PHPMailer/src/SMTP.php';
    echo "6. PHPMailer cargado ✓<br>";
} else {
    echo "5. PHPMailer NO existe ✗<br>";
}

// Verificar email_config
if (file_exists('email_config.php')) {
    echo "7. email_config existe ✓<br>";
    $config = require 'email_config.php';
    echo "8. email_config cargado ✓<br>";
} else {
    echo "7. email_config NO existe ✗<br>";
}

echo "<br><strong>TODO OK - El problema debe ser otra cosa</strong>";
?>