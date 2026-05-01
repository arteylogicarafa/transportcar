<?php
/**
 * Script para enviar email de calificación
 * Se llama cuando una reserva cambia a estado "completada"
 */

require_once 'config/database.php';
require_once 'EmailService.php';

function enviarEmailCalificacion($reserva_id) {
    global $conn;
    
    // Obtener datos del cliente y reserva
    $sql = "SELECT r.id, r.cliente_id, r.conductor_id, r.fecha_servicio,
            u.email, CONCAT(u.nombre, ' ', u.apellido) as nombre_completo
            FROM reservas r
            INNER JOIN clientes c ON r.cliente_id = c.id
            INNER JOIN usuarios u ON c.usuario_id = u.id
            WHERE r.id = $reserva_id
            AND r.estado = 'completada'
            AND r.conductor_id IS NOT NULL";
    
    $result = $conn->query($sql);
    
    if (!$result || $result->num_rows == 0) {
        error_log("No se puede enviar email de calificación para reserva $reserva_id");
        return false;
    }
    
    $data = $result->fetch_assoc();
    
    // Generar token único
    $token = md5($data['id'] . '-' . $data['cliente_id'] . '-' . $data['fecha_servicio']);
    
    // Enviar email
    try {
        $emailService = new EmailService();
        $enviado = $emailService->enviarCalificacionServicio(
            $data['id'],
            $data['email'],
            $data['nombre_completo'],
            $token
        );
        
        if ($enviado) {
            error_log("✅ Email de calificación enviado para reserva $reserva_id a {$data['email']}");
            return true;
        } else {
            error_log("❌ Error enviando email de calificación para reserva $reserva_id");
            return false;
        }
    } catch (Exception $e) {
        error_log("❌ Excepción enviando email: " . $e->getMessage());
        return false;
    }
}
?>
