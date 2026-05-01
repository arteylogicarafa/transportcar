<?php
/**
 * CONFIGURACIÓN SMTP ALTERNATIVA
 * Usa este archivo si prefieres enviar emails via SMTP (Gmail, Outlook, etc.)
 * en lugar de la función mail() de PHP
 * 
 * INSTALACIÓN:
 * 1. Instalar PHPMailer: composer require phpmailer/phpmailer
 * 2. Reemplazar la función enviarEmailConductor() en notificaciones.php con esta versión
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/**
 * Configuración SMTP
 * Modifica estos valores según tu proveedor de email
 */
define('SMTP_HOST', 'smtp.gmail.com');          // Gmail
define('SMTP_PORT', 587);                        // Puerto TLS
define('SMTP_USERNAME', 'tu-email@gmail.com');  // Tu email
define('SMTP_PASSWORD', 'tu-app-password');     // Contraseña de aplicación
define('SMTP_FROM_EMAIL', 'noreply@tuempresa.com');
define('SMTP_FROM_NAME', 'VIP Transport');

/**
 * Enviar email al conductor usando SMTP
 */
function enviarEmailConductorSMTP($conductor, $reserva, $conn) {
    if (empty($conductor['email'])) {
        return false;
    }
    
    // Obtener datos del cliente
    $sql_cliente = "SELECT u.nombre, u.apellido, u.telefono, c.empresa
                    FROM clientes c
                    INNER JOIN usuarios u ON c.usuario_id = u.id
                    WHERE c.id = ?";
    $stmt = $conn->prepare($sql_cliente);
    $stmt->bind_param("i", $reserva['cliente_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $cliente = $result->fetch_assoc();
    $stmt->close();
    
    // Formatear fecha
    $fecha_servicio = new DateTime($reserva['fecha_servicio']);
    $fecha_formateada = $fecha_servicio->format('d/m/Y H:i');
    
    // Crear el cuerpo del email en HTML (mismo que antes)
    $subject = "Nueva Carrera Asignada - " . $fecha_formateada;
    $message = "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #007bff; color: white; padding: 20px; text-align: center; border-radius: 5px 5px 0 0; }
            .content { background: #f8f9fa; padding: 20px; border: 1px solid #dee2e6; }
            .info-box { background: white; padding: 15px; margin: 10px 0; border-left: 4px solid #007bff; }
            .label { font-weight: bold; color: #007bff; }
            .value { color: #333; margin-left: 10px; }
            .footer { background: #343a40; color: white; padding: 15px; text-align: center; border-radius: 0 0 5px 5px; font-size: 12px; }
            .alert { background: #fff3cd; border: 1px solid #ffc107; padding: 15px; margin: 10px 0; border-radius: 5px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>🚗 Nueva Carrera Asignada</h2>
            </div>
            
            <div class='content'>
                <p>Hola <strong>{$conductor['nombre']} {$conductor['apellido']}</strong>,</p>
                <p>Se te ha asignado una nueva carrera. A continuación los detalles:</p>
                
                <div class='alert'>
                    <strong>⏰ Fecha y Hora:</strong> {$fecha_formateada}
                </div>
                
                <div class='info-box'>
                    <p><span class='label'>📍 Origen:</span><span class='value'>{$reserva['origen']}</span></p>
                    <p><span class='label'>🎯 Destino:</span><span class='value'>{$reserva['destino']}</span></p>
                </div>
                
                <div class='info-box'>
                    <p><span class='label'>👤 Cliente:</span><span class='value'>{$cliente['nombre']} {$cliente['apellido']}</span></p>";
    
    if (!empty($cliente['empresa'])) {
        $message .= "<p><span class='label'>🏢 Empresa:</span><span class='value'>{$cliente['empresa']}</span></p>";
    }
    
    if (!empty($cliente['telefono'])) {
        $message .= "<p><span class='label'>📞 Teléfono:</span><span class='value'>{$cliente['telefono']}</span></p>";
    }
    
    $message .= "
                </div>
                
                <div class='info-box'>
                    <p><span class='label'>🚙 Tipo de Servicio:</span><span class='value'>" . ucfirst(str_replace('_', ' ', $reserva['tipo_servicio'])) . "</span></p>
                    <p><span class='label'>👥 Pasajeros:</span><span class='value'>{$reserva['numero_pasajeros']}</span></p>
                    <p><span class='label'>💵 Valor Total:</span><span class='value'>$" . number_format($reserva['valor_total'], 2) . "</span></p>
                </div>";
    
    if (!empty($reserva['observaciones'])) {
        $message .= "
                <div class='info-box'>
                    <p><span class='label'>📝 Observaciones:</span></p>
                    <p>{$reserva['observaciones']}</p>
                </div>";
    }
    
    $message .= "
                <p style='margin-top: 20px;'><strong>Por favor confirma tu disponibilidad lo antes posible.</strong></p>
            </div>
            
            <div class='footer'>
                <p>Sistema de Gestión de Transporte VIP</p>
                <p>Este es un mensaje automático, por favor no responder a este correo.</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    // Crear instancia de PHPMailer
    $mail = new PHPMailer(true);
    
    try {
        // Configuración del servidor SMTP
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;
        
        // Configuración del charset
        $mail->CharSet = 'UTF-8';
        
        // Remitente y destinatario
        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($conductor['email'], $conductor['nombre'] . ' ' . $conductor['apellido']);
        
        // Contenido del email
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $message;
        
        // Texto alternativo para clientes que no soportan HTML
        $mail->AltBody = strip_tags($message);
        
        // Enviar
        $mail->send();
        return true;
        
    } catch (Exception $e) {
        // Registrar error en log
        error_log("Error enviando email con PHPMailer: {$mail->ErrorInfo}");
        return false;
    }
}

// ============================================
// CONFIGURACIONES ESPECÍFICAS POR PROVEEDOR
// ============================================

/**
 * GMAIL
 * 1. Habilitar autenticación de 2 pasos
 * 2. Crear contraseña de aplicación: https://myaccount.google.com/apppasswords
 * 3. Usar esa contraseña en SMTP_PASSWORD
 */
/*
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'tu-email@gmail.com');
define('SMTP_PASSWORD', 'xxxx xxxx xxxx xxxx');  // 16 caracteres de app password
*/

/**
 * OUTLOOK / HOTMAIL
 */
/*
define('SMTP_HOST', 'smtp-mail.outlook.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'tu-email@outlook.com');
define('SMTP_PASSWORD', 'tu-contraseña');
*/

/**
 * OFFICE 365
 */
/*
define('SMTP_HOST', 'smtp.office365.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'tu-email@tudominio.com');
define('SMTP_PASSWORD', 'tu-contraseña');
*/

/**
 * ZOHO MAIL
 */
/*
define('SMTP_HOST', 'smtp.zoho.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'tu-email@zoho.com');
define('SMTP_PASSWORD', 'tu-contraseña');
*/

/**
 * MAILGUN
 */
/*
define('SMTP_HOST', 'smtp.mailgun.org');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'postmaster@tudominio.mailgun.org');
define('SMTP_PASSWORD', 'tu-api-key');
*/

/**
 * SENDGRID
 */
/*
define('SMTP_HOST', 'smtp.sendgrid.net');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'apikey');  // Literalmente "apikey"
define('SMTP_PASSWORD', 'tu-sendgrid-api-key');
*/

/**
 * SMTP GENÉRICO (cPanel, etc.)
 */
/*
define('SMTP_HOST', 'mail.tudominio.com');
define('SMTP_PORT', 587);  // o 465 para SSL
define('SMTP_USERNAME', 'noreply@tudominio.com');
define('SMTP_PASSWORD', 'tu-contraseña');
// Si usas puerto 465:
// $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
*/

// ============================================
// INSTALACIÓN DE PHPMAILER
// ============================================

/*
Opción 1: Con Composer (recomendado)
--------------------------------------
composer require phpmailer/phpmailer

Opción 2: Descarga manual
--------------------------
1. Descargar de: https://github.com/PHPMailer/PHPMailer
2. Extraer en: /includes/PHPMailer/
3. Incluir:
   require 'includes/PHPMailer/src/Exception.php';
   require 'includes/PHPMailer/src/PHPMailer.php';
   require 'includes/PHPMailer/src/SMTP.php';
*/

// ============================================
// DEBUGGING
// ============================================

/**
 * Para ver mensajes de debug durante desarrollo:
 */
/*
$mail->SMTPDebug = 2;  // 0=off, 1=client, 2=client+server
$mail->Debugoutput = function($str, $level) {
    error_log("PHPMailer Debug [$level]: $str");
};
*/

// ============================================
// PRUEBA RÁPIDA
// ============================================

/**
 * Script de prueba (crear como test_smtp.php):
 */
/*
<?php
require 'vendor/autoload.php';
require 'config_smtp.php';

$conductor = [
    'email' => 'destinatario@ejemplo.com',
    'nombre' => 'Juan',
    'apellido' => 'Pérez'
];

$reserva = [
    'cliente_id' => 1,
    'fecha_servicio' => '2026-02-15 14:30:00',
    'origen' => 'Calle 50 #20-30',
    'destino' => 'Aeropuerto',
    'tipo_servicio' => 'aeropuerto',
    'numero_pasajeros' => 3,
    'valor_total' => 150000,
    'observaciones' => 'Test'
];

if (enviarEmailConductorSMTP($conductor, $reserva, $conn)) {
    echo "✅ Email enviado correctamente";
} else {
    echo "❌ Error al enviar email";
}
?>
*/

?>
