<?php
session_start();
require_once 'config/database.php';

verificar_sesion();
verificar_rol(['administrador', 'secretaria']);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    $conductor_id = (int)$_POST['conductor_id'];
    $monto = (float)$_POST['monto'];
    $metodo_pago = limpiar_dato($_POST['metodo_pago']);
    $fecha_pago = $_POST['fecha_pago'];
    $observaciones = limpiar_dato($_POST['observaciones'] ?? '');
    $registrado_por = $_SESSION['usuario_id'];
    
    if ($monto <= 0) {
        $_SESSION['mensaje'] = "El monto debe ser mayor a cero";
        header("Location: pagos-conductores.php");
        exit();
    }
    
    try {
        $conn->begin_transaction();
        
        // Obtener saldo actual
        $sql = "SELECT COALESCE(saldo_pendiente, 0) as saldo FROM saldos_conductores WHERE conductor_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $conductor_id);
        $stmt->execute();
        $stmt->bind_result($saldo_anterior);
        if (!$stmt->fetch()) {
            $saldo_anterior = 0;
        }
        $stmt->close();
        
        if ($monto > $saldo_anterior) {
            throw new Exception("El monto a pagar ($".number_format($monto, 0).") es mayor al saldo pendiente ($".number_format($saldo_anterior, 0).")");
        }
        
        $saldo_nuevo = $saldo_anterior - $monto;
        
        // Crear concepto
        $concepto = sprintf(
            "Pago %s - %s | %s",
            strtoupper($metodo_pago),
            date('d/m/Y', strtotime($fecha_pago)),
            $observaciones ?: 'Pago de servicios'
        );
        
        // Registrar movimiento de pago
        $sql = "INSERT INTO cuentas_por_pagar_conductor (
                conductor_id, servicio_id, reserva_id, tipo_movimiento, concepto,
                debe, haber, saldo_anterior, saldo_nuevo, fecha_movimiento, registrado_por, observaciones
                ) VALUES (?, NULL, NULL, 'pago', ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        $debe = 0;
        $stmt->bind_param("isddddsis",
            $conductor_id,
            $concepto,
            $debe,
            $monto,
            $saldo_anterior,
            $saldo_nuevo,
            $fecha_pago,
            $registrado_por,
            $observaciones
        );
        $stmt->execute();
        $stmt->close();
        
        $conn->commit();
        
        $_SESSION['mensaje'] = "Pago de $".number_format($monto, 0)." registrado correctamente. Nuevo saldo: $".number_format($saldo_nuevo, 0);
        
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['mensaje'] = "Error: " . $e->getMessage();
    }
    
    header("Location: pagos-conductores.php");
    exit();
}
?>
