<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once 'PHPMailer/src/Exception.php';
require_once 'PHPMailer/src/PHPMailer.php';
require_once 'PHPMailer/src/SMTP.php';

class EmailService {
    private $config;
    private $mail;
    
    public function __construct() {
        $this->config = require 'email_config.php';
        $this->mail = new PHPMailer(true);
        $this->configurarSMTP();
    }
    
    private function configurarSMTP() {
        $this->mail->isSMTP();
        $this->mail->Host = $this->config['host'];
        $this->mail->SMTPAuth = true;
        $this->mail->Username = $this->config['username'];
        $this->mail->Password = $this->config['password'];
        $this->mail->SMTPSecure = $this->config['encryption'];
        $this->mail->Port = $this->config['port'];
        $this->mail->CharSet = 'UTF-8';
        $this->mail->SMTPDebug = 0;
    }
    
    public function enviarCalificacionServicio($reserva_id, $email_cliente, $nombre_cliente, $token) {
        try {
            global $conn;
            
            // Obtener datos de la reserva
            $sql = "SELECT r.*, 
                    CONCAT(uc.nombre, ' ', uc.apellido) as conductor_nombre,
                    v.placa, v.marca, v.modelo
                    FROM reservas r
                    LEFT JOIN conductores cond ON r.conductor_id = cond.id
                    LEFT JOIN usuarios uc ON cond.usuario_id = uc.id
                    LEFT JOIN vehiculos v ON r.vehiculo_id = v.id
                    WHERE r.id = $reserva_id";
            
            $result = $conn->query($sql);
            $reserva = $result->fetch_assoc();
            
            $link_calificacion = "https://" . $_SERVER['HTTP_HOST'] . "/calificar-servicio.php?token=$token";
            
            $html = $this->templateCalificacion($nombre_cliente, $reserva, $link_calificacion);
            
            $this->mail->setFrom($this->config['from_email'], $this->config['from_name']);
            $this->mail->addAddress($email_cliente, $nombre_cliente);
            $this->mail->isHTML(true);
            $this->mail->Subject = "¡Califica tu experiencia con Transporte VIP!";
            $this->mail->Body = $html;
            
            return $this->mail->send();
            
        } catch (Exception $e) {
            error_log("Error enviando email calificación: " . $this->mail->ErrorInfo);
            return false;
        }
    }
    
    private function templateCalificacion($nombre_cliente, $reserva, $link) {
        return '<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 0; background: #f5f5f5; }
        .container { max-width: 600px; margin: 20px auto; background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 40px 20px; text-align: center; }
        .header h1 { margin: 0 0 10px 0; font-size: 28px; }
        .content { padding: 40px 30px; }
        .service-box { background: #f8f9fa; padding: 20px; border-radius: 8px; margin: 25px 0; }
        .service-row { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #e0e0e0; }
        .service-row:last-child { border-bottom: none; }
        .cta-button { display: inline-block; background: linear-gradient(135deg, #667eea, #764ba2); color: white; padding: 15px 40px; text-decoration: none; border-radius: 30px; font-weight: bold; margin: 30px 0; text-align: center; }
        .cta-button:hover { opacity: 0.9; }
        .stars { font-size: 32px; text-align: center; margin: 20px 0; }
        .footer { background: #f8f9fa; padding: 20px; text-align: center; color: #666; font-size: 13px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>⭐ ¿Cómo fue tu experiencia?</h1>
            <p>Tu opinión nos ayuda a mejorar</p>
        </div>
        
        <div class="content">
            <p>Hola <strong>' . htmlspecialchars($nombre_cliente) . '</strong>,</p>
            
            <p>Esperamos que hayas tenido un excelente servicio. Nos encantaría conocer tu opinión sobre tu reciente viaje.</p>
            
            <div class="service-box">
                <h3 style="margin-top:0;">📋 Detalles del Servicio</h3>
                <div class="service-row">
                    <span>📅 Fecha:</span>
                    <strong>' . date('d/m/Y H:i', strtotime($reserva['fecha_servicio'])) . '</strong>
                </div>
                <div class="service-row">
                    <span>👤 Conductor:</span>
                    <strong>' . htmlspecialchars($reserva['conductor_nombre'] ?: 'No asignado') . '</strong>
                </div>
                <div class="service-row">
                    <span>🚗 Vehículo:</span>
                    <strong>' . htmlspecialchars($reserva['placa'] ? $reserva['placa'] . ' - ' . $reserva['marca'] : 'No asignado') . '</strong>
                </div>
                <div class="service-row">
                    <span>📍 Ruta:</span>
                    <strong>' . htmlspecialchars($reserva['origen']) . ' → ' . htmlspecialchars($reserva['destino']) . '</strong>
                </div>
            </div>
            
            <div class="stars">⭐ ⭐ ⭐ ⭐ ⭐</div>
            
            <div style="text-align: center;">
                <p><strong>Califica tu experiencia en 3 aspectos:</strong></p>
                <p>✅ Puntualidad del conductor<br>
                   ✅ Trato y amabilidad<br>
                   ✅ Estado del vehículo</p>
                
                <a href="' . $link . '" class="cta-button">
                    Calificar Ahora
                </a>
                
                <p style="color: #666; font-size: 13px; margin-top: 30px;">
                    Este enlace es único y solo puede usarse una vez.<br>
                    Estará disponible durante 30 días.
                </p>
            </div>
        </div>
        
        <div class="footer">
            <p><strong>Transporte VIP</strong></p>
            <p>Gracias por confiar en nosotros</p>
        </div>
    </div>
</body>
</html>';
    }
}
?>
