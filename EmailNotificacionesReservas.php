<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once 'PHPMailer/src/Exception.php';
require_once 'PHPMailer/src/PHPMailer.php';
require_once 'PHPMailer/src/SMTP.php';

class EmailNotificacionesReservas {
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
    
    /**
     * Enviar notificación al CONDUCTOR
     */
    public function notificarConductor($reserva_id, $conn) {
        global $conn;
        
        // Obtener datos completos de la reserva
        $sql = "SELECT r.*, 
                CONCAT(uc.nombre, ' ', uc.apellido) as conductor_nombre,
                uc.email as conductor_email,
                CONCAT(ucl.nombre, ' ', ucl.apellido) as cliente_nombre,
                ucl.telefono as cliente_telefono,
                c.empresa as contratante,
                v.marca, v.modelo, v.placa
                FROM reservas r
                INNER JOIN conductores cond ON r.conductor_id = cond.id
                INNER JOIN usuarios uc ON cond.usuario_id = uc.id
                INNER JOIN clientes cl ON r.cliente_id = cl.id
                INNER JOIN usuarios ucl ON cl.usuario_id = ucl.id
                LEFT JOIN vehiculos v ON r.vehiculo_id = v.id
                WHERE r.id = $reserva_id";
        
        $result = $conn->query($sql);
        if (!$result || $result->num_rows == 0) {
            error_log("No se encontró reserva $reserva_id para notificar conductor");
            return false;
        }
        
        $r = $result->fetch_assoc();
        
        $html = $this->templateConductor($r);
        
        try {
            $this->mail->clearAddresses();
            $this->mail->setFrom($this->config['from_email'], $this->config['from_name']);
            $this->mail->addAddress($r['conductor_email'], $r['conductor_nombre']);
            $this->mail->isHTML(true);
            $this->mail->Subject = "Nueva Carrera Asignada - " . date('d/m/Y', strtotime($r['fecha_servicio']));
            $this->mail->Body = $html;
            
            $enviado = $this->mail->send();
            
            if ($enviado) {
                error_log("✅ Email enviado al conductor: " . $r['conductor_email']);
            }
            
            return $enviado;
            
        } catch (Exception $e) {
            error_log("❌ Error enviando email a conductor: " . $this->mail->ErrorInfo);
            return false;
        }
    }
    
    /**
     * Enviar notificación al CLIENTE
     */
    public function notificarCliente($reserva_id, $conn) {
        global $conn;
        
        // Obtener datos completos
        $sql = "SELECT r.*, 
                CONCAT(ucl.nombre, ' ', ucl.apellido) as cliente_nombre,
                ucl.email as cliente_email,
                ucl.telefono as cliente_telefono,
                c.empresa as contratante,
                CONCAT(uc.nombre, ' ', uc.apellido) as conductor_nombre,
                v.marca, v.modelo
                FROM reservas r
                INNER JOIN clientes cl ON r.cliente_id = cl.id
                INNER JOIN usuarios ucl ON cl.usuario_id = ucl.id
                LEFT JOIN conductores cond ON r.conductor_id = cond.id
                LEFT JOIN usuarios uc ON cond.usuario_id = uc.id
                LEFT JOIN vehiculos v ON r.vehiculo_id = v.id
                WHERE r.id = $reserva_id";
        
        $result = $conn->query($sql);
        if (!$result || $result->num_rows == 0) {
            error_log("No se encontró reserva $reserva_id para notificar cliente");
            return false;
        }
        
        $r = $result->fetch_assoc();
        
        $html = $this->templateCliente($r);
        
        try {
            $this->mail->clearAddresses();
            $this->mail->setFrom($this->config['from_email'], $this->config['from_name']);
            $this->mail->addAddress($r['cliente_email'], $r['cliente_nombre']);
            $this->mail->isHTML(true);
            $this->mail->Subject = "Confirmación de Reserva - " . date('d/m/Y', strtotime($r['fecha_servicio']));
            $this->mail->Body = $html;
            
            $enviado = $this->mail->send();
            
            if ($enviado) {
                error_log("✅ Email enviado al cliente: " . $r['cliente_email']);
            }
            
            return $enviado;
            
        } catch (Exception $e) {
            error_log("❌ Error enviando email a cliente: " . $this->mail->ErrorInfo);
            return false;
        }
    }
    
    /**
     * Template para CONDUCTOR
     */
    private function templateConductor($r) {
        // Formatear fecha
        setlocale(LC_TIME, 'es_ES.UTF-8', 'es_ES', 'spanish');
        $fecha_formateada = strftime('%A %d de %B, %I:%M %p', strtotime($r['fecha_servicio']));
        $fecha_formateada = ucfirst($fecha_formateada);
        
        // Determinar qué mostrar según método de pago
        $info_pago = '';
        if (strtoupper($r['metodo_pago']) == 'EFECTIVO') {
            $info_pago = 'EFECTIVO - Cobrar al cliente: $' . number_format($r['valor_total'] ?? 0, 0) . '<br><span style="font-size: 14px; color: #6B7280; font-weight: normal;">Tu ganancia: $' . number_format($r['valor_conductor'] ?? 0, 0) . '</span>';
        } else {
            $info_pago = strtoupper($r['metodo_pago']) . '<br><span style="font-size: 14px; color: #6B7280; font-weight: normal;">Tu ganancia: $' . number_format($r['valor_conductor'] ?? 0, 0) . '</span>';
        }
        
        $nombre_pasajero = $r['nombre_pasajero'] ?: ($r['cliente_nombre'] ?? 'No especificado');
        
        return '<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; background: #f5f5f5; margin: 0; padding: 20px; }
        .container { max-width: 700px; margin: 0 auto; background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .header { background: linear-gradient(135deg, #1E3A8A 0%, #3B82F6 100%); color: white; padding: 30px; text-align: center; }
        .header h1 { margin: 0; font-size: 28px; }
        .badge { display: inline-block; background: #10B981; color: white; padding: 8px 20px; border-radius: 20px; font-weight: bold; margin-top: 10px; }
        .content { padding: 30px; }
        .section { margin-bottom: 25px; }
        .section-title { background: #F3F4F6; padding: 12px 15px; border-left: 4px solid #3B82F6; font-weight: bold; font-size: 16px; margin-bottom: 15px; }
        .info-grid { display: grid; grid-template-columns: 140px 1fr; gap: 12px; }
        .info-label { color: #6B7280; font-weight: 500; }
        .info-value { color: #1F2937; font-weight: 600; }
        .location-box { background: #FEF3C7; border-left: 4px solid #F59E0B; padding: 15px; margin: 10px 0; }
        .alert-box { background: #FEE2E2; border-left: 4px solid #EF4444; padding: 15px; margin: 20px 0; }
        .footer { background: #F9FAFB; padding: 20px; text-align: center; color: #6B7280; font-size: 13px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🚗 NUEVA CARRERA ASIGNADA</h1>
            <div class="badge">CONDUCTOR</div>
        </div>
        
        <div class="content">
            <div class="section">
                <div class="section-title">📅 INFORMACIÓN DEL SERVICIO</div>
                <div class="info-grid">
                    <div class="info-label">Fecha y hora:</div>
                    <div class="info-value">' . $fecha_formateada . '</div>
                    
                    <div class="info-label">Contratante:</div>
                    <div class="info-value">' . ($r['contratante'] ?: 'Cliente Directo') . '</div>
                    
                    <div class="info-label">Ciudad:</div>
                    <div class="info-value">' . ($r['ciudad'] ?: 'No especificada') . '</div>
                </div>
            </div>
            
            <div class="section">
                <div class="section-title">👤 DATOS DEL PASAJERO</div>
                <div class="info-grid">
                    <div class="info-label">Nombre:</div>
                    <div class="info-value">' . htmlspecialchars($nombre_pasajero) . '</div>
                    
                    <div class="info-label">Teléfono:</div>
                    <div class="info-value">' . ($r['cliente_telefono'] ?: 'No especificado') . '</div>
                    
                    <div class="info-label">Vehículo:</div>
                    <div class="info-value">' . ($r['marca'] ? strtoupper($r['marca'] . ' ' . $r['modelo'] . ' (' . $r['placa'] . ')') : strtoupper($r['vehiculo_requerido'] ?: 'NO ESPECIFICADO')) . ' - ' . $r['numero_pasajeros'] . ' pasajeros</div>
                    
                    <div class="info-label">Identificación:</div>
                    <div class="info-value">' . ($r['identificacion'] ?: 'No proporcionada') . '</div>
                    
                    ' . ($r['numero_vuelo'] ? '
                    <div class="info-label">Vuelo:</div>
                    <div class="info-value">' . htmlspecialchars($r['numero_vuelo']) . '</div>
                    ' : '') . '
                </div>
            </div>
            
            <div class="section">
                <div class="section-title">💰 MÉTODO DE PAGO</div>
                <div class="info-value" style="font-size: 18px; color: #059669;">' . $info_pago . '</div>
            </div>
            
            <div class="location-box">
                <strong>📍 ORIGEN:</strong><br>
                ' . htmlspecialchars($r['origen']) . '
            </div>
            
            <div class="location-box">
                <strong>🎯 DESTINO:</strong><br>
                ' . htmlspecialchars($r['destino']) . '
            </div>
            
            ' . ($r['observaciones'] ? '
            <div class="alert-box">
                <strong>⚠️ OBSERVACIONES IMPORTANTES:</strong><br>
                ' . nl2br(htmlspecialchars($r['observaciones'])) . '
            </div>
            ' : '') . '
        </div>
        
        <div class="footer">
            <p><strong>Sistema de Transporte VIP</strong></p>
            <p>Por favor confirma la recepción de este correo</p>
        </div>
    </div>
</body>
</html>';
    }
    
    /**
     * Template para CLIENTE
     */
    private function templateCliente($r) {
        setlocale(LC_TIME, 'es_ES.UTF-8', 'es_ES', 'spanish');
        $fecha_formateada = strftime('%A %d de %B, %I:%M %p', strtotime($r['fecha_servicio']));
        $fecha_formateada = ucfirst($fecha_formateada);
        
        // Calcular pendiente de pago
        $pendiente = $r['valor_total'];
        $info_pago = '';
        
        if ($r['estado_pago'] == 'pagado') {
            $info_pago = 'PAGADO - $' . number_format($r['valor_total'], 0);
        } else {
            $info_pago = 'Pendiente por pagar $' . number_format($pendiente, 0);
        }
        
        $nombre_pasajero = $r['nombre_pasajero'] ?: $r['cliente_nombre'];
        
        return '<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; background: #f5f5f5; margin: 0; padding: 20px; }
        .container { max-width: 700px; margin: 0 auto; background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .header { background: linear-gradient(135deg, #059669 0%, #10B981 100%); color: white; padding: 30px; text-align: center; }
        .header h1 { margin: 0; font-size: 28px; }
        .badge { display: inline-block; background: #3B82F6; color: white; padding: 8px 20px; border-radius: 20px; font-weight: bold; margin-top: 10px; }
        .content { padding: 30px; }
        .section { margin-bottom: 25px; }
        .section-title { background: #F3F4F6; padding: 12px 15px; border-left: 4px solid #10B981; font-weight: bold; font-size: 16px; margin-bottom: 15px; }
        .info-grid { display: grid; grid-template-columns: 140px 1fr; gap: 12px; }
        .info-label { color: #6B7280; font-weight: 500; }
        .info-value { color: #1F2937; font-weight: 600; }
        .location-box { background: #DBEAFE; border-left: 4px solid #3B82F6; padding: 15px; margin: 10px 0; }
        .price-box { background: #D1FAE5; border: 2px solid #10B981; padding: 20px; text-align: center; border-radius: 8px; margin: 20px 0; }
        .price-box .amount { font-size: 32px; color: #059669; font-weight: bold; }
        .footer { background: #F9FAFB; padding: 20px; text-align: center; color: #6B7280; font-size: 13px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>✅ RESERVA CONFIRMADA</h1>
            <div class="badge">CLIENTE</div>
        </div>
        
        <div class="content">
            <p style="font-size: 16px; color: #1F2937;">Estimado/a cliente, su reserva ha sido confirmada exitosamente.</p>
            
            <div class="section">
                <div class="section-title">📅 INFORMACIÓN DEL SERVICIO</div>
                <div class="info-grid">
                    <div class="info-label">Fecha y hora:</div>
                    <div class="info-value">' . $fecha_formateada . '</div>
                    
                    <div class="info-label">Contratante:</div>
                    <div class="info-value">' . ($r['contratante'] ?: 'Cliente Directo') . '</div>
                    
                    <div class="info-label">Ciudad:</div>
                    <div class="info-value">' . ($r['ciudad'] ?: 'No especificada') . '</div>
                </div>
            </div>
            
            <div class="section">
                <div class="section-title">👤 DATOS DEL PASAJERO</div>
                <div class="info-grid">
                    <div class="info-label">Nombre:</div>
                    <div class="info-value">' . htmlspecialchars($nombre_pasajero) . '</div>
                    
                    <div class="info-label">Teléfono:</div>
                    <div class="info-value">' . ($r['cliente_telefono'] ?: 'No especificado') . '</div>
                    
                    <div class="info-label">Vehículo:</div>
                    <div class="info-value">' . strtoupper($r['vehiculo_requerido'] ?: 'NO ESPECIFICADO') . ' - ' . $r['numero_pasajeros'] . ' pasajeros</div>
                    
                    <div class="info-label">Identificación:</div>
                    <div class="info-value">' . ($r['identificacion'] ?: 'No proporcionada') . '</div>
                    
                    ' . ($r['numero_vuelo'] ? '
                    <div class="info-label">Vuelo:</div>
                    <div class="info-value">' . htmlspecialchars($r['numero_vuelo']) . '</div>
                    ' : '') . '
                </div>
            </div>
            
            <div class="price-box">
                <div style="color: #6B7280; margin-bottom: 10px;">Método de pago</div>
                <div class="amount">' . $info_pago . '</div>
            </div>
            
            <div class="location-box">
                <strong>📍 ORIGEN:</strong><br>
                ' . htmlspecialchars($r['origen']) . '
            </div>
            
            <div class="location-box">
                <strong>🎯 DESTINO:</strong><br>
                ' . htmlspecialchars($r['destino']) . '
            </div>
        </div>
        
        <div class="footer">
            <p><strong>Gracias por su preferencia</strong></p>
            <p>Sistema de Transporte VIP</p>
            <p>Para cualquier consulta, contáctenos</p>
        </div>
    </div>
</body>
</html>';
    }
}

/**
 * Función auxiliar para enviar notificaciones
 */
function enviarNotificacionesReserva($reserva_id, $enviar_conductor = true, $enviar_cliente = true) {
    global $conn;
    
    try {
        $emailService = new EmailNotificacionesReservas();
        $resultados = ['conductor' => false, 'cliente' => false];
        
        if ($enviar_conductor) {
            $resultados['conductor'] = $emailService->notificarConductor($reserva_id, $conn);
        }
        
        if ($enviar_cliente) {
            $resultados['cliente'] = $emailService->notificarCliente($reserva_id, $conn);
        }
        
        return $resultados;
        
    } catch (Exception $e) {
        error_log("Error en enviarNotificacionesReserva: " . $e->getMessage());
        return ['conductor' => false, 'cliente' => false];
    }
}
?>
