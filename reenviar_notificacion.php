<?php
/**
 * Reenviar notificación WhatsApp
 * Genera el enlace de WhatsApp para una reserva específica
 */

session_start();
require_once 'config/database.php';
require_once 'includes/notificaciones.php';

// Verificar sesión
if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['success' => false, 'error' => 'No autorizado']);
    exit;
}

// Verificar que se envió el ID
if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'error' => 'ID de reserva no proporcionado']);
    exit;
}

$reserva_id = (int)$_GET['id'];

try {
    // Obtener datos de la reserva
    $sql = "SELECT r.*, 
            c.usuario_id as cliente_usuario_id,
            CONCAT(uc.nombre, ' ', uc.apellido) as cliente_nombre
            FROM reservas r
            INNER JOIN clientes c ON r.cliente_id = c.id
            INNER JOIN usuarios uc ON c.usuario_id = uc.id
            WHERE r.id = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $reserva_id);
    $stmt->execute();
    
    // Usar bind_result para compatibilidad
    $stmt->bind_result(
        $id, $cliente_id, $conductor_id, $vehiculo_id, $fecha_reserva, $fecha_servicio,
        $fecha_fin, $origen, $destino, $distancia, $tipo_servicio, $duracion, $num_pasajeros,
        $valor_base, $valor_adicional, $valor_total, $estado, $metodo_pago, $estado_pago,
        $observaciones, $notas_conductor, $cliente_usuario_id, $cliente_nombre
    );
    
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'error' => 'Reserva no encontrada']);
        exit;
    }
    
    $stmt->close();
    
    // Verificar que tiene conductor asignado
    if (!$conductor_id) {
        echo json_encode(['success' => false, 'error' => 'Esta reserva no tiene conductor asignado']);
        exit;
    }
    
    // Preparar datos de la reserva
    $reserva_datos = [
        'id' => $id,
        'cliente_id' => $cliente_id,
        'fecha_servicio' => $fecha_servicio,
        'origen' => $origen,
        'destino' => $destino,
        'tipo_servicio' => $tipo_servicio,
        'numero_pasajeros' => $num_pasajeros,
        'valor_total' => $valor_total,
        'observaciones' => $observaciones
    ];
    
    // Obtener datos del conductor
    $conductor = obtenerDatosConductor($conductor_id, $conn);
    
    if (!$conductor) {
        echo json_encode(['success' => false, 'error' => 'No se encontraron datos del conductor']);
        exit;
    }
    
    // Verificar que el conductor tiene teléfono
    if (empty($conductor['telefono'])) {
        echo json_encode(['success' => false, 'error' => 'El conductor no tiene teléfono registrado']);
        exit;
    }
    
    // Generar enlace de WhatsApp
    $enlace_whatsapp = generarEnlaceWhatsApp($conductor, $reserva_datos);
    
    if (!$enlace_whatsapp) {
        echo json_encode(['success' => false, 'error' => 'No se pudo generar el enlace de WhatsApp']);
        exit;
    }
    
    // Respuesta exitosa
    echo json_encode([
        'success' => true,
        'conductor_nombre' => $conductor['nombre'] . ' ' . $conductor['apellido'],
        'whatsapp_enlace' => $enlace_whatsapp
    ]);
    
} catch (Exception $e) {
    error_log("Error en reenviar_notificacion.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Error interno del servidor']);
}
?>
