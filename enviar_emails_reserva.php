<?php
// ============================================================================
// SISTEMA DE EMAILS PARA RESERVAS - VERSIÓN CORREGIDA
// ============================================================================

function enviar_emails_reserva($reserva_id, $tiene_conductor, $conn) {
    
    // Verificar requisitos
    if (!file_exists('PHPMailer/src/PHPMailer.php') || !file_exists('email_config.php')) {
        error_log("Emails: PHPMailer o email_config no disponible");
        return ['cliente' => false, 'conductor' => false];
    }
    
    // Cargar PHPMailer
    require_once 'PHPMailer/src/Exception.php';
    require_once 'PHPMailer/src/PHPMailer.php';
    require_once 'PHPMailer/src/SMTP.php';
    
    $resultados = ['cliente' => false, 'conductor' => false];
    
    // ========================================================================
    // EMAIL AL CLIENTE
    // ========================================================================
    try {
        $sql = "SELECT r.*, 
                CONCAT(ucl.nombre, ' ', ucl.apellido) as cliente_nombre,
                ucl.email as cliente_email,
                cl.empresa as contratante
                FROM reservas r
                INNER JOIN clientes cl ON r.cliente_id = cl.id
                INNER JOIN usuarios ucl ON cl.usuario_id = ucl.id
                WHERE r.id = $reserva_id";
        
        $result = $conn->query($sql);
        if ($result && $result->num_rows > 0) {
            $r = $result->fetch_assoc();
            
            $config = require 'email_config.php';
            $mail = new PHPMailer\PHPMailer\PHPMailer(true);
            
            $mail->isSMTP();
            $mail->Host = $config['host'];
            $mail->SMTPAuth = true;
            $mail->Username = $config['username'];
            $mail->Password = $config['password'];
            $mail->SMTPSecure = $config['encryption'];
            $mail->Port = $config['port'];
            $mail->CharSet = 'UTF-8';
            
            $mail->setFrom($config['from_email'], $config['from_name']);
            $mail->addAddress($r['cliente_email'], $r['cliente_nombre']);
            
            $fecha = date('d/m/Y g:i A', strtotime($r['fecha_servicio']));
            $info_pago = $r['estado_pago'] == 'pagado' ? 
                         'PAGADO $' . number_format($r['valor_total'], 0) :
                         'Pendiente $' . number_format($r['valor_total'], 0);
            
            $nombre_pasajero = $r['nombre_pasajero'] ?: $r['cliente_nombre'];
            
            $html = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body style="font-family:Arial;background:#f5f5f5;padding:20px">
<div style="max-width:600px;margin:0 auto;background:white;border-radius:8px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.1)">
<div style="background:linear-gradient(135deg,#059669,#10B981);color:white;padding:25px;text-align:center">
<h1 style="margin:0;font-size:24px">✅ RESERVA CONFIRMADA</h1>
</div>
<div style="padding:25px">
<p>Estimado/a cliente, su reserva ha sido confirmada.</p>
<div style="margin:15px 0;padding:15px;background:#f9f9f9;border-left:3px solid #10B981">
<div style="color:#666;font-size:13px">Fecha y hora</div>
<div style="color:#000;font-weight:600;font-size:15px">' . $fecha . '</div>
</div>
<div style="margin:15px 0;padding:15px;background:#f9f9f9;border-left:3px solid #10B981">
<div style="color:#666;font-size:13px">Pasajero</div>
<div style="color:#000;font-weight:600;font-size:15px">' . htmlspecialchars($nombre_pasajero) . '</div>
</div>
<div style="margin:15px 0;padding:15px;background:#f9f9f9;border-left:3px solid #10B981">
<div style="color:#666;font-size:13px">Teléfono</div>
<div style="color:#000;font-weight:600;font-size:15px">' . $r['telefono_contacto'] . '</div>
</div>
<div style="background:#e3f2fd;padding:12px;margin:10px 0;border-left:3px solid #2196f3">
<strong>📍 ORIGEN:</strong><br>' . htmlspecialchars($r['origen']) . '</div>
<div style="background:#e3f2fd;padding:12px;margin:10px 0;border-left:3px solid #2196f3">
<strong>🎯 DESTINO:</strong><br>' . htmlspecialchars($r['destino']) . '</div>
<div style="background:#d1fae5;padding:20px;text-align:center;margin:20px 0;border-radius:6px">
<div style="color:#666;font-size:13px">Método de pago</div>
<div style="font-size:28px;color:#059669;font-weight:bold">' . $info_pago . '</div>
</div>
</div>
<div style="background:#f5f5f5;padding:15px;text-align:center;color:#666;font-size:12px">
<strong>Gracias por su preferencia</strong><br>Sistema de Transporte VIP
</div>
</div></body></html>';
            
            $mail->isHTML(true);
            $mail->Subject = "Confirmación Reserva - " . date('d/m/Y', strtotime($r['fecha_servicio']));
            $mail->Body = $html;
            
            $resultados['cliente'] = $mail->send();
            error_log("Email cliente enviado a: " . $r['cliente_email']);
            
        }
    } catch (Exception $e) {
        error_log("Error email cliente: " . $e->getMessage());
    }
    
    // ========================================================================
    // EMAIL AL CONDUCTOR
    // ========================================================================
    if ($tiene_conductor) {
        try {
            $sql = "SELECT r.*, 
                    CONCAT(uc.nombre, ' ', uc.apellido) as conductor_nombre,
                    uc.email as conductor_email,
                    CONCAT(ucl.nombre, ' ', ucl.apellido) as cliente_nombre,
                    cl.empresa as contratante
                    FROM reservas r
                    INNER JOIN conductores cond ON r.conductor_id = cond.id
                    INNER JOIN usuarios uc ON cond.usuario_id = uc.id
                    INNER JOIN clientes cl ON r.cliente_id = cl.id
                    INNER JOIN usuarios ucl ON cl.usuario_id = ucl.id
                    WHERE r.id = $reserva_id";
            
            $result = $conn->query($sql);
            if ($result && $result->num_rows > 0) {
                $r = $result->fetch_assoc();
                
                $config = require 'email_config.php';
                $mail = new PHPMailer\PHPMailer\PHPMailer(true);
                
                $mail->isSMTP();
                $mail->Host = $config['host'];
                $mail->SMTPAuth = true;
                $mail->Username = $config['username'];
                $mail->Password = $config['password'];
                $mail->SMTPSecure = $config['encryption'];
                $mail->Port = $config['port'];
                $mail->CharSet = 'UTF-8';
                
                $mail->setFrom($config['from_email'], $config['from_name']);
                $mail->addAddress($r['conductor_email'], $r['conductor_nombre']);
                
                $fecha = date('d/m/Y g:i A', strtotime($r['fecha_servicio']));
                $info_pago = strtoupper($r['metodo_pago']);
                if (strtoupper($r['metodo_pago']) == 'EFECTIVO') {
                    $info_pago = 'EFECTIVO - Cobrar: $' . number_format($r['valor_conductor'], 0);
                }
                
                $nombre_pasajero = $r['nombre_pasajero'] ?: $r['cliente_nombre'];
                
                $html = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body style="font-family:Arial;background:#f5f5f5;padding:20px">
<div style="max-width:600px;margin:0 auto;background:white;border-radius:8px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.1)">
<div style="background:linear-gradient(135deg,#1E3A8A,#3B82F6);color:white;padding:25px;text-align:center">
<h1 style="margin:0;font-size:24px">🚗 NUEVA CARRERA ASIGNADA</h1>
</div>
<div style="padding:25px">
<div style="margin:15px 0;padding:15px;background:#f9f9f9;border-left:3px solid #3B82F6">
<div style="color:#666;font-size:13px">Fecha y hora</div>
<div style="color:#000;font-weight:600;font-size:15px">' . $fecha . '</div>
</div>
<div style="margin:15px 0;padding:15px;background:#f9f9f9;border-left:3px solid #3B82F6">
<div style="color:#666;font-size:13px">Cliente / Contratante</div>
<div style="color:#000;font-weight:600;font-size:15px">' . ($r['contratante'] ?: 'Cliente Directo') . '</div>
</div>
<div style="margin:15px 0;padding:15px;background:#f9f9f9;border-left:3px solid #3B82F6">
<div style="color:#666;font-size:13px">Pasajero</div>
<div style="color:#000;font-weight:600;font-size:15px">' . htmlspecialchars($nombre_pasajero) . '</div>
</div>
<div style="margin:15px 0;padding:15px;background:#f9f9f9;border-left:3px solid #3B82F6">
<div style="color:#666;font-size:13px">Teléfono contacto</div>
<div style="color:#000;font-weight:600;font-size:15px">' . $r['telefono_contacto'] . '</div>
</div>
' . ($r['numero_vuelo'] ? '<div style="margin:15px 0;padding:15px;background:#f9f9f9;border-left:3px solid #3B82F6"><div style="color:#666;font-size:13px">Vuelo</div><div style="color:#000;font-weight:600;font-size:15px">' . htmlspecialchars($r['numero_vuelo']) . '</div></div>' : '') . '
<div style="background:#fef3c7;padding:12px;margin:10px 0;border-left:3px solid #f59e0b">
<strong>📍 ORIGEN:</strong><br>' . htmlspecialchars($r['origen']) . '</div>
<div style="background:#fef3c7;padding:12px;margin:10px 0;border-left:3px solid #f59e0b">
<strong>🎯 DESTINO:</strong><br>' . htmlspecialchars($r['destino']) . '</div>
<div style="background:#d1fae5;padding:20px;text-align:center;margin:20px 0;border-radius:6px">
<div style="color:#666;font-size:13px">Método de pago</div>
<div style="font-size:24px;color:#059669;font-weight:bold">' . $info_pago . '</div>
</div>
' . ($r['observaciones'] ? '<div style="background:#fee2e2;padding:15px;margin:15px 0;border-left:3px solid #ef4444"><strong>⚠️ OBSERVACIONES:</strong><br>' . nl2br(htmlspecialchars($r['observaciones'])) . '</div>' : '') . '
</div>
<div style="background:#f5f5f5;padding:15px;text-align:center;color:#666;font-size:12px">
<strong>Sistema de Transporte VIP</strong><br>Confirma recepción de este correo
</div>
</div></body></html>';
                
                $mail->isHTML(true);
                $mail->Subject = "Nueva Carrera - " . date('d/m/Y', strtotime($r['fecha_servicio']));
                $mail->Body = $html;
                
                $resultados['conductor'] = $mail->send();
                error_log("Email conductor enviado a: " . $r['conductor_email']);
            }
        } catch (Exception $e) {
            error_log("Error email conductor: " . $e->getMessage());
        }
    }
    
    return $resultados;
}
?>
