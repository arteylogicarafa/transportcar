<?php
session_start();
require_once 'config/database.php';

verificar_sesion();
verificar_rol(['administrador', 'secretaria']);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    $cliente_id = (int)$_POST['cliente_id'];
    $monto = (float)$_POST['monto'];
    $metodo_cobro = limpiar_dato($_POST['metodo_cobro']);
    $fecha_cobro = $_POST['fecha_cobro'];
    $observaciones = limpiar_dato($_POST['observaciones'] ?? '');
    $registrado_por = $_SESSION['usuario_id'];
    
    if ($monto <= 0) {
        $_SESSION['mensaje'] = "El monto debe ser mayor a cero";
        header("Location: cobros-clientes.php");
        exit();
    }
    
    try {
        $conn->begin_transaction();
        
        // Obtener saldo actual
        $sql = "SELECT COALESCE(saldo_pendiente, 0) as saldo FROM saldos_clientes WHERE cliente_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $cliente_id);
        $stmt->execute();
        $stmt->bind_result($saldo_anterior);
        if (!$stmt->fetch()) {
            $saldo_anterior = 0;
        }
        $stmt->close();
        
        if ($monto > $saldo_anterior) {
            throw new Exception("El monto a cobrar ($".number_format($monto, 0).") es mayor al saldo pendiente ($".number_format($saldo_anterior, 0).")");
        }
        
        $saldo_nuevo = $saldo_anterior - $monto;
        
        // Crear concepto
        $concepto = sprintf(
            "Cobro %s - %s | %s",
            strtoupper($metodo_cobro),
            date('d/m/Y', strtotime($fecha_cobro)),
            $observaciones ?: 'Pago de servicios'
        );
        
        // Registrar movimiento de cobro
        $sql = "INSERT INTO cuentas_por_cobrar_cliente (
                cliente_id, servicio_id, reserva_id, tipo_movimiento, concepto,
                debe, haber, saldo_anterior, saldo_nuevo, fecha_movimiento, registrado_por, observaciones
                ) VALUES (?, NULL, NULL, 'pago', ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        $debe = 0;
        $stmt->bind_param("isddddsis",
            $cliente_id,
            $concepto,
            $debe,
            $monto,
            $saldo_anterior,
            $saldo_nuevo,
            $fecha_cobro,
            $registrado_por,
            $observaciones
        );
        $stmt->execute();
        $stmt->close();
        
        $conn->commit();
        
        $_SESSION['mensaje'] = "Cobro de $".number_format($monto, 0)." registrado correctamente. Nuevo saldo: $".number_format($saldo_nuevo, 0);
        
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['mensaje'] = "Error: " . $e->getMessage();
    }
    
    header("Location: cobros-clientes.php");
    exit();
}
?>
