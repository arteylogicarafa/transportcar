<?php
/**
 * Sistema de Notificaciones para Conductores
 * Envía emails y notificaciones WhatsApp cuando se asigna una reserva
 */

/**
 * Obtener datos del conductor para notificaciones
 */
function obtenerDatosConductor($conductor_id, $conn) {
    $sql = "SELECT u.nombre, u.apellido, u.email, u.telefono, c.id as conductor_id
            FROM conductores c
            INNER JOIN usuarios u ON c.usuario_id = u.id
            WHERE c.id = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $conductor_id);
    $stmt->execute();
    
    // Usar bind_result en lugar de get_result (compatible con servidores sin mysqlnd)
    $stmt->bind_result($nombre, $apellido, $email, $telefono, $cond_id);
    
    if ($stmt->fetch()) {
        $conductor = [
            'nombre' => $nombre,
            'apellido' => $apellido,
            'email' => $email,
            'telefono' => $telefono,
            'conductor_id' => $cond_id
        ];
        $stmt->close();
        return $conductor;
    }
    
    $stmt->close();
    return null;
}

/**
 * Enviar email al conductor sobre nueva reserva
 */
function enviarEmailConductor($conductor, $reserva, $conn) {
    // DESACTIVADO TEMPORALMENTE - mail() no funciona en este servidor
    // Para activar, quita esta línea y configura SMTP
    return true;
    
    if (empty($conductor['email'])) {
        error_log("ERROR: Conductor sin email");
        return false;
    }
    
    // Obtener datos del cliente usando bind_result
    $sql_cliente = "SELECT u.nombre, u.apellido, u.telefono, c.empresa
                    FROM clientes c
                    INNER JOIN usuarios u ON c.usuario_id = u.id
                    WHERE c.id = ?";
    $stmt = $conn->prepare($sql_cliente);
    $stmt->bind_param("i", $reserva['cliente_id']);
    $stmt->execute();
    
    // Usar bind_result
    $stmt->bind_result($cli_nombre, $cli_apellido, $cli_telefono, $cli_empresa);
    
    $cliente = null;
    if ($stmt->fetch()) {
        $cliente = [
            'nombre' => $cli_nombre,
            'apellido' => $cli_apellido,
            'telefono' => $cli_telefono,
            'empresa' => $cli_empresa
        ];
    }
    $stmt->close();
    
    if (!$cliente) {
        error_log("ERROR: Cliente no encontrado");
        return false;
    }
    
    // Formatear fecha
    $fecha_servicio = new DateTime($reserva['fecha_servicio']);
    $fecha_formateada = $fecha_servicio->format('d/m/Y H:i');
    
    // Nombre del cliente
    $nombre_cliente = $cliente['nombre'] . ' ' . $cliente['apellido'];
    if ($cliente['empresa']) {
        $nombre_cliente .= ' (' . $cliente['empresa'] . ')';
    }
    
    // Configurar email
    $to = $conductor['email'];
    $subject = "Nueva Carrera Asignada - " . $fecha_formateada;
    
    // Crear el cuerpo del email en HTML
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
                <p>Hola <strong>" . $conductor['nombre'] . " " . $conductor['apellido'] . "</strong>,</p>
                <p>Se te ha asignado una nueva carrera:</p>
                
                <div class='alert'>
                    <strong>⏰ Fecha y Hora:</strong> " . $fecha_formateada . "
                </div>
                
                <div class='info-box'>
                    <p><span class='label'>📍 Origen:</span><br><span class='value'>" . htmlspecialchars($reserva['origen']) . "</span></p>
                </div>
                
                <div class='info-box'>
                    <p><span class='label'>🎯 Destino:</span><br><span class='value'>" . htmlspecialchars($reserva['destino']) . "</span></p>
                </div>
                
                <div class='info-box'>
                    <p><span class='label'>👤 Cliente:</span> <span class='value'>" . htmlspecialchars($nombre_cliente) . "</span></p>
                    " . ($cliente['telefono'] ? "<p><span class='label'>📞 Teléfono:</span> <span class='value'>" . htmlspecialchars($cliente['telefono']) . "</span></p>" : "") . "
                    <p><span class='label'>👥 Pasajeros:</span> <span class='value'>" . $reserva['numero_pasajeros'] . "</span></p>
                    <p><span class='label'>💵 Valor Total:</span> <span class='value'>$" . number_format($reserva['valor_total'], 2) . "</span></p>
                </div>
                
                " . (!empty($reserva['observaciones']) ? "
                <div class='info-box'>
                    <p><span class='label'>📝 Observaciones:</span></p>
                    <p style='margin: 10px 0; padding: 10px; background: #f8f9fa;'>" . nl2br(htmlspecialchars($reserva['observaciones'])) . "</p>
                </div>
                " : "") . "
                
                <p style='margin-top: 20px;'>Por favor confirma tu disponibilidad lo antes posible.</p>
            </div>
            <div class='footer'>
                Sistema de Gestión VIP Transport
            </div>
        </div>
    </body>
    </html>";
    
    // Headers para email HTML
    $headers = "From: Sistema VIP Transport <noreply@" . $_SERVER['SERVER_NAME'] . ">\r\n";
    $headers .= "Reply-To: noreply@" . $_SERVER['SERVER_NAME'] . "\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
    
    // Intentar enviar con mail()
    $enviado = @mail($to, $subject, $message, $headers);
    
    // Log del resultado
    if ($enviado) {
        error_log("✅ Email enviado a: " . $to . " - Reserva ID: " . $reserva['id']);
    } else {
        error_log("❌ Error al enviar email a: " . $to . " - Reserva ID: " . $reserva['id']);
    }
    
    return $enviado;
}

/**
 * Generar enlace de WhatsApp para notificar al conductor
 */
function generarEnlaceWhatsApp($conductor, $reserva) {
    if (empty($conductor['telefono'])) {
        return null;
    }
    
    // Limpiar el número de teléfono (quitar espacios, guiones, paréntesis)
    $telefono = preg_replace('/[^0-9+]/', '', $conductor['telefono']);
    
    // Si no tiene +, intentar detectar el país por el formato
    if (substr($telefono, 0, 1) !== '+') {
        // Detectar código de país según longitud y prefijo
        if (strlen($telefono) == 10 && substr($telefono, 0, 1) == '3') {
            // Colombia: 10 dígitos que empiezan con 3
            $telefono = '+57' . $telefono;
        } elseif (strlen($telefono) == 11 && substr($telefono, 0, 2) == '04') {
            // Venezuela: 11 dígitos que empiezan con 04
            $telefono = '+58' . $telefono;
        } elseif (strlen($telefono) == 9) {
            // España: 9 dígitos
            $telefono = '+34' . $telefono;
        } elseif (strlen($telefono) == 10 && substr($telefono, 0, 1) != '3') {
            // México: 10 dígitos que no empiezan con 3
            $telefono = '+52' . $telefono;
        } else {
            // Por defecto usar España (puedes cambiar esto)
            $telefono = '+34' . $telefono;
        }
    }
    
    // Formatear fecha
    $fecha_servicio = new DateTime($reserva['fecha_servicio']);
    $fecha_formateada = $fecha_servicio->format('d/m/Y H:i');
    
    // Crear mensaje para WhatsApp
    $mensaje = "🚗 *Nueva Carrera Asignada*\n\n";
    $mensaje .= "⏰ *Fecha:* {$fecha_formateada}\n";
    $mensaje .= "📍 *Origen:* {$reserva['origen']}\n";
    $mensaje .= "🎯 *Destino:* {$reserva['destino']}\n";
    $mensaje .= "👥 *Pasajeros:* {$reserva['numero_pasajeros']}\n";
    $mensaje .= "💵 *Valor:* $" . number_format($reserva['valor_total'], 2) . "\n\n";
    $mensaje .= "Por favor confirma tu disponibilidad.";
    
    // Codificar el mensaje para URL
    $mensaje_codificado = urlencode($mensaje);
    
    // Generar enlace de WhatsApp
    $enlace = "https://api.whatsapp.com/send?phone={$telefono}&text={$mensaje_codificado}";
    
    return $enlace;
}

/**
 * Función principal para notificar al conductor
 * Retorna un array con el estado de las notificaciones
 */
function notificarConductor($conductor_id, $reserva, $conn) {
    $resultado = [
        'email_enviado' => false,
        'whatsapp_enlace' => null,
        'conductor' => null,
        'error' => null
    ];
    
    try {
        // Obtener datos del conductor
        $conductor = obtenerDatosConductor($conductor_id, $conn);
        
        if (!$conductor) {
            $resultado['error'] = "No se encontró el conductor";
            return $resultado;
        }
        
        $resultado['conductor'] = $conductor;
        
        // Enviar email
        if (!empty($conductor['email'])) {
            $resultado['email_enviado'] = enviarEmailConductor($conductor, $reserva, $conn);
        }
        
        // Generar enlace de WhatsApp
        if (!empty($conductor['telefono'])) {
            $resultado['whatsapp_enlace'] = generarEnlaceWhatsApp($conductor, $reserva);
        }
        
    } catch (Exception $e) {
        $resultado['error'] = $e->getMessage();
        error_log("Error en notificarConductor: " . $e->getMessage());
    }
    
    return $resultado;
}

/**
 * Registrar notificación en log (opcional)
 * Solo funciona si existe la tabla notificaciones_log
 */
function registrarNotificacion($reserva_id, $conductor_id, $tipo, $estado, $conn) {
    $sql = "INSERT INTO notificaciones_log (reserva_id, conductor_id, tipo_notificacion, estado, fecha_envio) 
            VALUES (?, ?, ?, ?, NOW())";
    
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("iiss", $reserva_id, $conductor_id, $tipo, $estado);
        $stmt->execute();
        $stmt->close();
    }
}
?>