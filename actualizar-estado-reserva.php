<?php
/**
 * Endpoint para cambiar estado de reserva
 * Incluye envío automático de email de calificación
 */
session_start();
require_once 'config/database.php';
require_once 'enviar-calificacion.php';

verificar_sesion();
verificar_rol(['administrador', 'secretaria']);

if (isset($_GET['id']) && isset($_GET['estado'])) {
    $id = (int)$_GET['id'];
    $nuevo_estado = limpiar_dato($_GET['estado']);
    
    $sql = "UPDATE reservas SET estado = '$nuevo_estado' WHERE id = $id";
    
    if ($conn->query($sql)) {
        // Si el nuevo estado es "completada", enviar email de calificación
        if ($nuevo_estado == 'completada') {
            enviarEmailCalificacion($id);
        }
        
        $_SESSION['mensaje'] = "Estado actualizado correctamente";
    } else {
        $_SESSION['mensaje'] = "Error al actualizar estado";
    }
    
    header("Location: reservas.php");
    exit();
}
?>
