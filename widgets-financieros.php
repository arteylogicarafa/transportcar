<?php
// ============================================================================
// WIDGETS FINANCIEROS PARA DASHBOARD
// Incluir en dashboard.php o index.php
// ============================================================================

// Obtener mes actual
$mes_actual = date('Y-m-01');
$mes_fin = date('Y-m-t');

// ============================================================================
// WIDGET 1: SERVICIOS DEL MES
// ============================================================================
$sql = "SELECT COUNT(*) as total, 
        SUM(valor_cliente + recargo) as ingresos,
        SUM(valor_conductor) as pagos_conductores,
        SUM(comision) as comisiones
        FROM servicios_realizados 
        WHERE fecha_servicio BETWEEN '$mes_actual' AND '$mes_fin'";
$result = $conn->query($sql);
$servicios_mes = $result->fetch_assoc();

// ============================================================================
// WIDGET 2: CUENTAS POR PAGAR (CONDUCTORES)
// ============================================================================
$sql = "SELECT COUNT(*) as conductores,
        SUM(saldo_pendiente) as total_pendiente
        FROM saldos_conductores
        WHERE saldo_pendiente > 0";
$result = $conn->query($sql);
$cxp_conductores = $result->fetch_assoc();

// ============================================================================
// WIDGET 3: CUENTAS POR COBRAR (CLIENTES)
// ============================================================================
$sql = "SELECT COUNT(*) as clientes,
        SUM(saldo_pendiente) as total_pendiente
        FROM saldos_clientes
        WHERE saldo_pendiente > 0";
$result = $conn->query($sql);
$cxc_clientes = $result->fetch_assoc();

// ============================================================================
// WIDGET 4: GANANCIA DEL MES (COMISIONES)
// ============================================================================
$ganancia_mes = ($servicios_mes['ingresos'] ?? 0) - ($servicios_mes['pagos_conductores'] ?? 0);

// ============================================================================
// WIDGET 5: TOP 5 CLIENTES CON DEUDA
// ============================================================================
$sql = "SELECT CONCAT(u.nombre, ' ', u.apellido) as nombre,
        sc.saldo_pendiente
        FROM saldos_clientes sc
        INNER JOIN clientes c ON sc.cliente_id = c.id
        INNER JOIN usuarios u ON c.usuario_id = u.id
        WHERE sc.saldo_pendiente > 0
        ORDER BY sc.saldo_pendiente DESC
        LIMIT 5";
$result = $conn->query($sql);
$top_deudores = [];
while ($row = $result->fetch_assoc()) {
    $top_deudores[] = $row;
}

// ============================================================================
// WIDGET 6: TOP 5 CONDUCTORES A PAGAR
// ============================================================================
$sql = "SELECT CONCAT(u.nombre, ' ', u.apellido) as nombre,
        sc.saldo_pendiente
        FROM saldos_conductores sc
        INNER JOIN conductores c ON sc.conductor_id = c.id
        INNER JOIN usuarios u ON c.usuario_id = u.id
        WHERE sc.saldo_pendiente > 0
        ORDER BY sc.saldo_pendiente DESC
        LIMIT 5";
$result = $conn->query($sql);
$top_por_pagar = [];
while ($row = $result->fetch_assoc()) {
    $top_por_pagar[] = $row;
}
?>

<!-- HTML DE LOS WIDGETS -->

<!-- Fila 1: Resumen del Mes -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card border-left-primary shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                            Servicios del Mes
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            <?php echo $servicios_mes['total'] ?? 0; ?>
                        </div>
                        <small class="text-muted">
                            $<?php echo number_format($servicios_mes['ingresos'] ?? 0, 0); ?> ingresos
                        </small>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-calendar-check fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card border-left-success shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                            Ganancia del Mes
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            $<?php echo number_format($ganancia_mes, 0); ?>
                        </div>
                        <small class="text-muted">
                            Comisiones: $<?php echo number_format($servicios_mes['comisiones'] ?? 0, 0); ?>
                        </small>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-currency-dollar fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card border-left-warning shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                            Por Cobrar
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            $<?php echo number_format($cxc_clientes['total_pendiente'] ?? 0, 0); ?>
                        </div>
                        <small class="text-muted">
                            <?php echo $cxc_clientes['clientes'] ?? 0; ?> clientes
                        </small>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-arrow-down-circle fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card border-left-danger shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                            Por Pagar
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            $<?php echo number_format($cxp_conductores['total_pendiente'] ?? 0, 0); ?>
                        </div>
                        <small class="text-muted">
                            <?php echo $cxp_conductores['conductores'] ?? 0; ?> conductores
                        </small>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-arrow-up-circle fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Fila 2: Top Deudores y Por Pagar -->
<div class="row mb-4">
    <!-- Top Clientes con Deuda -->
    <div class="col-md-6">
        <div class="card shadow">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                <h6 class="m-0 font-weight-bold text-warning">Top Clientes - Por Cobrar</h6>
                <a href="cobros-clientes.php" class="btn btn-sm btn-warning">Ver todos</a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <tbody>
                            <?php if(count($top_deudores) > 0): ?>
                                <?php foreach($top_deudores as $d): ?>
                                <tr>
                                    <td><?php echo $d['nombre']; ?></td>
                                    <td class="text-end">
                                        <strong class="text-warning">
                                            $<?php echo number_format($d['saldo_pendiente'], 0); ?>
                                        </strong>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td class="text-center text-muted" colspan="2">
                                        <i class="bi bi-check-circle"></i> No hay cuentas pendientes
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Top Conductores Por Pagar -->
    <div class="col-md-6">
        <div class="card shadow">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                <h6 class="m-0 font-weight-bold text-danger">Top Conductores - Por Pagar</h6>
                <a href="pagos-conductores.php" class="btn btn-sm btn-danger">Ver todos</a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <tbody>
                            <?php if(count($top_por_pagar) > 0): ?>
                                <?php foreach($top_por_pagar as $p): ?>
                                <tr>
                                    <td><?php echo $p['nombre']; ?></td>
                                    <td class="text-end">
                                        <strong class="text-danger">
                                            $<?php echo number_format($p['saldo_pendiente'], 0); ?>
                                        </strong>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td class="text-center text-muted" colspan="2">
                                        <i class="bi bi-check-circle"></i> No hay pagos pendientes
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
