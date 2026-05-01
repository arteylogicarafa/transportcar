<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once 'config/database.php';

echo "<h2>Test de Sistema de Emails</h2>";

// 1. Verificar archivos
echo "<h3>1. Verificación de Archivos:</h3>";
echo "enviar_emails_reserva.php: " . (file_exists('enviar_emails_reserva.php') ? '✅ Existe' : '❌ NO existe') . "<br>";
echo "email_config.php: " . (file_exists('email_config.php') ? '✅ Existe' : '❌ NO existe') . "<br>";
echo "PHPMailer: " . (file_exists('PHPMailer/src/PHPMailer.php') ? '✅ Existe' : '❌ NO existe') . "<br>";

// 2. Cargar archivo de emails
if (file_exists('enviar_emails_reserva.php')) {
    echo "<h3>2. Cargando enviar_emails_reserva.php:</h3>";
    include_once 'enviar_emails_reserva.php';
    echo "Función enviar_emails_reserva: " . (function_exists('enviar_emails_reserva') ? '✅ Cargada' : '❌ NO cargada') . "<br>";
} else {
    die("❌ No se puede continuar sin enviar_emails_reserva.php");
}

// 3. Verificar email_config
if (file_exists('email_config.php')) {
    echo "<h3>3. Configuración de Email:</h3>";
    $config = require 'email_config.php';
    echo "Host: " . $config['host'] . "<br>";
    echo "Port: " . $config['port'] . "<br>";
    echo "Username: " . $config['username'] . "<br>";
    echo "From: " . $config['from_email'] . "<br>";
}

// 4. Obtener la última reserva
echo "<h3>4. Última Reserva:</h3>";
$sql = "SELECT r.id, r.conductor_id, 
        CONCAT(ucl.nombre, ' ', ucl.apellido) as cliente_nombre, ucl.email as cliente_email
        FROM reservas r
        INNER JOIN clientes cl ON r.cliente_id = cl.id
        INNER JOIN usuarios ucl ON cl.usuario_id = ucl.id
        ORDER BY r.id DESC LIMIT 1";

$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    $reserva = $result->fetch_assoc();
    echo "ID Reserva: " . $reserva['id'] . "<br>";
    echo "Cliente: " . $reserva['cliente_nombre'] . "<br>";
    echo "Email Cliente: " . $reserva['cliente_email'] . "<br>";
    echo "Tiene Conductor: " . ($reserva['conductor_id'] ? 'Sí (ID: '.$reserva['conductor_id'].')' : 'No') . "<br>";
    
    // 5. Probar envío
    echo "<h3>5. Intentando Enviar Emails:</h3>";
    echo "<pre>";
    
    $resultado = enviar_emails_reserva($reserva['id'], !is_null($reserva['conductor_id']), $conn);
    
    echo "Resultado Cliente: " . ($resultado['cliente'] ? '✅ ENVIADO' : '❌ FALLÓ') . "\n";
    echo "Resultado Conductor: " . ($resultado['conductor'] ? '✅ ENVIADO' : '❌ FALLÓ') . "\n";
    echo "</pre>";
    
    if (!$resultado['cliente'] && !$resultado['conductor']) {
        echo "<p style='color:red'>❌ <strong>Ningún email se envió. Revisa error_log del servidor.</strong></p>";
    }
    
} else {
    echo "❌ No hay reservas en la base de datos<br>";
}

echo "<h3>6. Revisar Log de Errores:</h3>";
echo "<p>Si los emails no se enviaron, revisa el archivo error_log de PHP en el servidor.</p>";
echo "<p>En cPanel: Archivos → error_log (en la raíz o en public_html)</p>";
?>