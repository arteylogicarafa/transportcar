<?php
// ============================================================================
// FUNCIONES DE TRAZABILIDAD FINANCIERA - VERSIÓN CORREGIDA SIN MYSQLND
// ============================================================================

/**
 * Registra un servicio y genera todos los movimientos financieros
 */
function registrar_trazabilidad_servicio($reserva_id, $conn) {
    
    // Obtener datos de la reserva - SELECT ESPECÍFICO de campos que necesitamos
    $sql = "SELECT r.id, r.cliente_id, r.conductor_id, r.vehiculo_id, r.fecha_servicio,
            r.origen, r.destino, r.tipo_servicio, r.ciudad, r.telefono_contacto,
            r.vehiculo_requerido, r.nombre_pasajero, r.identificacion, r.numero_vuelo,
            r.numero_pasajeros, r.valor_cliente, r.recargo, r.valor_conductor,
            r.comision, r.ganancia, r.valor_total, r.observaciones, r.estado,
            r.estado_pago, r.metodo_pago
            FROM reservas r
            WHERE r.id = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $reserva_id);
    $stmt->execute();
    
    // 25 campos
    $stmt->bind_result(
        $r_id, $r_cliente_id, $r_conductor_id, $r_vehiculo_id, $r_fecha_servicio,
        $r_origen, $r_destino, $r_tipo_servicio, $r_ciudad, $r_telefono_contacto,
        $r_vehiculo_requerido, $r_nombre_pasajero, $r_identificacion, $r_numero_vuelo,
        $r_numero_pasajeros, $r_valor_cliente, $r_recargo, $r_valor_conductor,
        $r_comision, $r_ganancia, $r_valor_total, $r_observaciones, $r_estado,
        $r_estado_pago, $r_metodo_pago
    );
    
    if (!$stmt->fetch()) {
        error_log("Trazabilidad: Reserva $reserva_id no encontrada");
        $stmt->close();
        return false;
    }
    
    // Guardar datos en array
    $reserva = [
        'id' => $r_id,
        'cliente_id' => $r_cliente_id,
        'conductor_id' => $r_conductor_id,
        'vehiculo_id' => $r_vehiculo_id,
        'fecha_servicio' => $r_fecha_servicio,
        'origen' => $r_origen,
        'destino' => $r_destino,
        'tipo_servicio' => $r_tipo_servicio,
        'ciudad' => $r_ciudad,
        'telefono_contacto' => $r_telefono_contacto,
        'vehiculo_requerido' => $r_vehiculo_requerido,
        'nombre_pasajero' => $r_nombre_pasajero,
        'identificacion' => $r_identificacion,
        'numero_vuelo' => $r_numero_vuelo,
        'numero_pasajeros' => $r_numero_pasajeros,
        'valor_cliente' => $r_valor_cliente,
        'recargo' => $r_recargo,
        'valor_conductor' => $r_valor_conductor,
        'comision' => $r_comision,
        'ganancia' => $r_ganancia,
        'valor_total' => $r_valor_total,
        'observaciones' => $r_observaciones,
        'estado' => $r_estado,
        'estado_pago' => $r_estado_pago,
        'metodo_pago' => $r_metodo_pago
    ];
    
    $stmt->close();
    
    try {
        $conn->begin_transaction();
        
        // ========================================================================
        // 1. REGISTRAR SERVICIO REALIZADO
        // ========================================================================
        
        $total_cliente = $reserva['valor_cliente'] + $reserva['recargo'];
        $neto_conductor = $reserva['valor_conductor'] - $reserva['comision'];
        
        // Verificar si ya existe el servicio
        $sql = "SELECT id FROM servicios_realizados WHERE reserva_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $reserva_id);
        $stmt->execute();
        $stmt->bind_result($servicio_existente_id);
        $servicio_existe = $stmt->fetch();
        $stmt->close();
        
        if ($servicio_existe) {
            // Actualizar servicio existente
            $sql = "UPDATE servicios_realizados SET
                    conductor_id = ?,
                    cliente_id = ?,
                    fecha_servicio = ?,
                    tipo_servicio = ?,
                    origen = ?,
                    destino = ?,
                    vehiculo_tipo = ?,
                    valor_conductor = ?,
                    valor_cliente = ?,
                    recargo = ?,
                    comision = ?,
                    total_cliente = ?,
                    neto_conductor = ?,
                    estado_pago_conductor = ?,
                    estado_pago_cliente = ?
                    WHERE reserva_id = ?";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iisssssddddddssi", 
                $reserva['conductor_id'],
                $reserva['cliente_id'],
                $reserva['fecha_servicio'],
                $reserva['tipo_servicio'],
                $reserva['origen'],
                $reserva['destino'],
                $reserva['vehiculo_requerido'],
                $reserva['valor_conductor'],
                $reserva['valor_cliente'],
                $reserva['recargo'],
                $reserva['comision'],
                $total_cliente,
                $neto_conductor,
                $reserva['estado_pago'],
                $reserva['estado_pago'],
                $reserva_id
            );
            $stmt->execute();
            $stmt->close();
            
            $servicio_id = $servicio_existente_id;
            
        } else {
            // Insertar nuevo servicio
            $sql = "INSERT INTO servicios_realizados (
                    reserva_id, conductor_id, cliente_id, fecha_servicio, tipo_servicio,
                    origen, destino, vehiculo_tipo, valor_conductor, valor_cliente,
                    recargo, comision, total_cliente, neto_conductor,
                    estado_pago_conductor, estado_pago_cliente
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iiissssdddddddss",
                $reserva_id,
                $reserva['conductor_id'],
                $reserva['cliente_id'],
                $reserva['fecha_servicio'],
                $reserva['tipo_servicio'],
                $reserva['origen'],
                $reserva['destino'],
                $reserva['vehiculo_requerido'],
                $reserva['valor_conductor'],
                $reserva['valor_cliente'],
                $reserva['recargo'],
                $reserva['comision'],
                $total_cliente,
                $neto_conductor,
                $reserva['estado_pago'],
                $reserva['estado_pago']
            );
            $stmt->execute();
            $servicio_id = $conn->insert_id;
            $stmt->close();
        }
        
        // ========================================================================
        // 2. REGISTRAR CUENTA POR COBRAR AL CLIENTE
        // ========================================================================
        
        // Obtener saldo anterior del cliente
        $sql = "SELECT COALESCE(saldo_pendiente, 0) as saldo FROM saldos_clientes WHERE cliente_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $reserva['cliente_id']);
        $stmt->execute();
        $stmt->bind_result($saldo_anterior_cliente);
        if (!$stmt->fetch()) {
            $saldo_anterior_cliente = 0;
        }
        $stmt->close();
        
        $saldo_nuevo_cliente = $saldo_anterior_cliente + $total_cliente;
        
        $concepto_cliente = sprintf(
            "%s - %s | %s → %s | %s",
            date('d/m/Y H:i', strtotime($reserva['fecha_servicio'])),
            strtoupper($reserva['tipo_servicio']),
            $reserva['origen'],
            $reserva['destino'],
            strtoupper($reserva['vehiculo_requerido'])
        );
        
        $sql = "INSERT INTO cuentas_por_cobrar_cliente (
                cliente_id, servicio_id, reserva_id, tipo_movimiento, concepto,
                debe, haber, saldo_anterior, saldo_nuevo, fecha_movimiento
                ) VALUES (?, ?, ?, 'servicio', ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        $haber_cliente = 0;
        $stmt->bind_param("iiisdddds",
            $reserva['cliente_id'],      // i
            $servicio_id,                 // i
            $reserva_id,                  // i
            $concepto_cliente,            // s
            $total_cliente,               // d
            $haber_cliente,               // d
            $saldo_anterior_cliente,      // d
            $saldo_nuevo_cliente,         // d
            $reserva['fecha_servicio']    // s
        );
        $stmt->execute();
        $stmt->close();
        
        // ========================================================================
        // 3. REGISTRAR CUENTA POR PAGAR AL CONDUCTOR (solo si tiene conductor)
        // ========================================================================
        
        if ($reserva['conductor_id']) {
            
            // Obtener saldo anterior del conductor
            $sql = "SELECT COALESCE(saldo_pendiente, 0) as saldo FROM saldos_conductores WHERE conductor_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $reserva['conductor_id']);
            $stmt->execute();
            $stmt->bind_result($saldo_anterior_conductor);
            if (!$stmt->fetch()) {
                $saldo_anterior_conductor = 0;
            }
            $stmt->close();
            
            // 3.1 Registrar SERVICIO (DEBE - lo que le debemos)
            $saldo_nuevo = $saldo_anterior_conductor + $reserva['valor_conductor'];
            
            $concepto_servicio = sprintf(
                "%s - %s | %s → %s | Valor: $%s",
                date('d/m/Y H:i', strtotime($reserva['fecha_servicio'])),
                strtoupper($reserva['tipo_servicio']),
                $reserva['origen'],
                $reserva['destino'],
                number_format($reserva['valor_conductor'], 0)
            );
            
            $sql = "INSERT INTO cuentas_por_pagar_conductor (
                    conductor_id, servicio_id, reserva_id, tipo_movimiento, concepto,
                    debe, haber, saldo_anterior, saldo_nuevo, fecha_movimiento
                    ) VALUES (?, ?, ?, 'servicio', ?, ?, ?, ?, ?, ?)";
            
            $stmt = $conn->prepare($sql);
            $haber_servicio = 0;
            $stmt->bind_param("iiisdddds",
                $reserva['conductor_id'],     // i
                $servicio_id,                  // i
                $reserva_id,                   // i
                $concepto_servicio,            // s
                $reserva['valor_conductor'],   // d
                $haber_servicio,               // d
                $saldo_anterior_conductor,     // d
                $saldo_nuevo,                  // d
                $reserva['fecha_servicio']     // s
            );
            $stmt->execute();
            $stmt->close();
            
            // 3.2 Registrar COMISIÓN (HABER - lo que nos debe / descontamos)
            if ($reserva['comision'] > 0) {
                $saldo_anterior_comision = $saldo_nuevo;
                $saldo_nuevo = $saldo_nuevo - $reserva['comision'];
                
                $concepto_comision = sprintf(
                    "Comisión - %s | %s → %s",
                    date('d/m/Y H:i', strtotime($reserva['fecha_servicio'])),
                    $reserva['origen'],
                    $reserva['destino']
                );
                
                $sql = "INSERT INTO cuentas_por_pagar_conductor (
                        conductor_id, servicio_id, reserva_id, tipo_movimiento, concepto,
                        debe, haber, saldo_anterior, saldo_nuevo, fecha_movimiento
                        ) VALUES (?, ?, ?, 'comision', ?, ?, ?, ?, ?, ?)";
                
                $stmt = $conn->prepare($sql);
                $debe_comision = 0;
                $stmt->bind_param("iiisdddds",
                    $reserva['conductor_id'],    // i
                    $servicio_id,                 // i
                    $reserva_id,                  // i
                    $concepto_comision,           // s
                    $debe_comision,               // d
                    $reserva['comision'],         // d
                    $saldo_anterior_comision,     // d
                    $saldo_nuevo,                 // d
                    $reserva['fecha_servicio']    // s
                );
                $stmt->execute();
                $stmt->close();
            }
        }
        
        $conn->commit();
        
        error_log("Trazabilidad registrada OK - Reserva: $reserva_id, Servicio: $servicio_id");
        return true;
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Error en trazabilidad - Reserva $reserva_id: " . $e->getMessage());
        return false;
    }
}

/**
 * Elimina la trazabilidad cuando se elimina una reserva
 */
function eliminar_trazabilidad_servicio($reserva_id, $conn) {
    try {
        $conn->begin_transaction();
        
        // Obtener ID del servicio
        $sql = "SELECT id FROM servicios_realizados WHERE reserva_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $reserva_id);
        $stmt->execute();
        $stmt->bind_result($servicio_id);
        
        if ($stmt->fetch()) {
            $stmt->close();
            
            // Las FK en CASCADE eliminarán automáticamente los registros relacionados
            $sql = "DELETE FROM servicios_realizados WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $servicio_id);
            $stmt->execute();
            $stmt->close();
        } else {
            $stmt->close();
        }
        
        $conn->commit();
        return true;
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Error al eliminar trazabilidad - Reserva $reserva_id: " . $e->getMessage());
        return false;
    }
}

/**
 * Obtiene el resumen de servicios de un conductor
 */
function obtener_servicios_conductor($conductor_id, $conn, $fecha_inicio = null, $fecha_fin = null) {
    $where = "WHERE conductor_id = ?";
    $params = [$conductor_id];
    $types = "i";
    
    if ($fecha_inicio && $fecha_fin) {
        $where .= " AND fecha_servicio BETWEEN ? AND ?";
        $params[] = $fecha_inicio;
        $params[] = $fecha_fin;
        $types .= "ss";
    }
    
    $sql = "SELECT id, reserva_id, conductor_id, cliente_id, fecha_servicio, tipo_servicio, 
            origen, destino, vehiculo_tipo, valor_conductor, valor_cliente, recargo, comision, 
            total_cliente, neto_conductor, estado_pago_conductor, estado_pago_cliente 
            FROM servicios_realizados $where ORDER BY fecha_servicio DESC";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $stmt->bind_result($id, $reserva_id, $cond_id, $cli_id, $fecha, $tipo, $origen, $destino, 
                       $vehiculo, $val_cond, $val_cli, $rec, $com, $tot_cli, $neto, $est_cond, $est_cli);
    
    $servicios = [];
    while ($stmt->fetch()) {
        $servicios[] = [
            'id' => $id,
            'reserva_id' => $reserva_id,
            'conductor_id' => $cond_id,
            'cliente_id' => $cli_id,
            'fecha_servicio' => $fecha,
            'tipo_servicio' => $tipo,
            'origen' => $origen,
            'destino' => $destino,
            'vehiculo_tipo' => $vehiculo,
            'valor_conductor' => $val_cond,
            'valor_cliente' => $val_cli,
            'recargo' => $rec,
            'comision' => $com,
            'total_cliente' => $tot_cli,
            'neto_conductor' => $neto,
            'estado_pago_conductor' => $est_cond,
            'estado_pago_cliente' => $est_cli
        ];
    }
    $stmt->close();
    
    return $servicios;
}

/**
 * Obtiene el resumen de servicios de un cliente
 */
function obtener_servicios_cliente($cliente_id, $conn, $fecha_inicio = null, $fecha_fin = null) {
    $where = "WHERE cliente_id = ?";
    $params = [$cliente_id];
    $types = "i";
    
    if ($fecha_inicio && $fecha_fin) {
        $where .= " AND fecha_servicio BETWEEN ? AND ?";
        $params[] = $fecha_inicio;
        $params[] = $fecha_fin;
        $types .= "ss";
    }
    
    $sql = "SELECT id, reserva_id, conductor_id, cliente_id, fecha_servicio, tipo_servicio, 
            origen, destino, vehiculo_tipo, valor_conductor, valor_cliente, recargo, comision, 
            total_cliente, neto_conductor, estado_pago_conductor, estado_pago_cliente 
            FROM servicios_realizados $where ORDER BY fecha_servicio DESC";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $stmt->bind_result($id, $reserva_id, $cond_id, $cli_id, $fecha, $tipo, $origen, $destino, 
                       $vehiculo, $val_cond, $val_cli, $rec, $com, $tot_cli, $neto, $est_cond, $est_cli);
    
    $servicios = [];
    while ($stmt->fetch()) {
        $servicios[] = [
            'id' => $id,
            'reserva_id' => $reserva_id,
            'conductor_id' => $cond_id,
            'cliente_id' => $cli_id,
            'fecha_servicio' => $fecha,
            'tipo_servicio' => $tipo,
            'origen' => $origen,
            'destino' => $destino,
            'vehiculo_tipo' => $vehiculo,
            'valor_conductor' => $val_cond,
            'valor_cliente' => $val_cli,
            'recargo' => $rec,
            'comision' => $com,
            'total_cliente' => $tot_cli,
            'neto_conductor' => $neto,
            'estado_pago_conductor' => $est_cond,
            'estado_pago_cliente' => $est_cli
        ];
    }
    $stmt->close();
    
    return $servicios;
}

/**
 * Obtiene el saldo actual de un conductor
 */
function obtener_saldo_conductor($conductor_id, $conn) {
    $sql = "SELECT total_servicios, total_comisiones, total_pagado, saldo_pendiente 
            FROM saldos_conductores WHERE conductor_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $conductor_id);
    $stmt->execute();
    $stmt->bind_result($total_servicios, $total_comisiones, $total_pagado, $saldo_pendiente);
    
    if ($stmt->fetch()) {
        $stmt->close();
        return [
            'total_servicios' => $total_servicios,
            'total_comisiones' => $total_comisiones,
            'total_pagado' => $total_pagado,
            'saldo_pendiente' => $saldo_pendiente
        ];
    }
    $stmt->close();
    
    return [
        'total_servicios' => 0,
        'total_comisiones' => 0,
        'total_pagado' => 0,
        'saldo_pendiente' => 0
    ];
}

/**
 * Obtiene el saldo actual de un cliente
 */
function obtener_saldo_cliente($cliente_id, $conn) {
    $sql = "SELECT total_servicios, total_pagado, saldo_pendiente 
            FROM saldos_clientes WHERE cliente_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $cliente_id);
    $stmt->execute();
    $stmt->bind_result($total_servicios, $total_pagado, $saldo_pendiente);
    
    if ($stmt->fetch()) {
        $stmt->close();
        return [
            'total_servicios' => $total_servicios,
            'total_pagado' => $total_pagado,
            'saldo_pendiente' => $saldo_pendiente
        ];
    }
    $stmt->close();
    
    return [
        'total_servicios' => 0,
        'total_pagado' => 0,
        'saldo_pendiente' => 0
    ];
}
?>