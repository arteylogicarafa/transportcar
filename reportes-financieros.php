<?php
session_start();
require_once 'config/database.php';
verificar_sesion();

// Filtros
$fecha_inicio = $_GET['fecha_inicio'] ?? date('Y-m-01');
$fecha_fin = $_GET['fecha_fin'] ?? date('Y-m-d');
$tipo_reporte = $_GET['tipo'] ?? 'general';

// INGRESOS - Reservas completadas
$sql_ingresos = "SELECT 
    COUNT(*) as total_servicios,
    COALESCE(SUM(valor_total), 0) as total_ingresos,
    COALESCE(SUM(CASE WHEN estado_pago='pagado' THEN valor_total ELSE 0 END), 0) as ingresos_pagados,
    COALESCE(SUM(CASE WHEN estado_pago='pendiente' THEN valor_total ELSE 0 END), 0) as ingresos_pendientes,
    COALESCE(SUM(CASE WHEN estado_pago='parcial' THEN valor_total ELSE 0 END), 0) as ingresos_parciales
    FROM reservas 
    WHERE DATE(fecha_servicio) BETWEEN '$fecha_inicio' AND '$fecha_fin'
    AND estado = 'completada'";
$r = $conn->query($sql_ingresos);
$ingresos = $r->fetch_assoc();

// GASTOS
$sql_gastos = "SELECT 
    COUNT(*) as total_gastos,
    COALESCE(SUM(monto), 0) as total_gastos_monto,
    COALESCE(SUM(CASE WHEN tipo_gasto='combustible' THEN monto ELSE 0 END), 0) as combustible,
    COALESCE(SUM(CASE WHEN tipo_gasto='mantenimiento' THEN monto ELSE 0 END), 0) as mantenimiento,
    COALESCE(SUM(CASE WHEN tipo_gasto='reparacion' THEN monto ELSE 0 END), 0) as reparacion,
    COALESCE(SUM(CASE WHEN tipo_gasto='nomina' THEN monto ELSE 0 END), 0) as nomina,
    COALESCE(SUM(CASE WHEN tipo_gasto='administrativo' THEN monto ELSE 0 END), 0) as administrativo,
    COALESCE(SUM(CASE WHEN tipo_gasto='otro' THEN monto ELSE 0 END), 0) as otros
    FROM gastos 
    WHERE DATE(fecha_gasto) BETWEEN '$fecha_inicio' AND '$fecha_fin'";
$r = $conn->query($sql_gastos);
$gastos = $r->fetch_assoc();

// PAGOS RECIBIDOS
$sql_pagos_clientes = "SELECT 
    COUNT(*) as total_pagos,
    COALESCE(SUM(monto), 0) as total_recaudado,
    COALESCE(SUM(CASE WHEN metodo_pago='efectivo' THEN monto ELSE 0 END), 0) as efectivo,
    COALESCE(SUM(CASE WHEN metodo_pago='transferencia' THEN monto ELSE 0 END), 0) as transferencia,
    COALESCE(SUM(CASE WHEN metodo_pago='tarjeta' THEN monto ELSE 0 END), 0) as tarjeta
    FROM pagos_clientes 
    WHERE DATE(fecha_pago) BETWEEN '$fecha_inicio' AND '$fecha_fin'";
$r = $conn->query($sql_pagos_clientes);
$pagos_clientes = $r->fetch_assoc();

// PAGOS A CONDUCTORES
$sql_pagos_conductores = "SELECT 
    COUNT(*) as total_liquidaciones,
    COALESCE(SUM(total_a_pagar), 0) as total_pagado_conductores
    FROM pagos_conductores 
    WHERE DATE(fecha_pago) BETWEEN '$fecha_inicio' AND '$fecha_fin'";
$r = $conn->query($sql_pagos_conductores);
$pagos_conductores = $r->fetch_assoc();

// CÁLCULOS
$utilidad_bruta = $ingresos['ingresos_pagados'] - $gastos['total_gastos_monto'];
$utilidad_neta = $utilidad_bruta - $pagos_conductores['total_pagado_conductores'];
$margen_utilidad = $ingresos['ingresos_pagados'] > 0 ? ($utilidad_neta / $ingresos['ingresos_pagados']) * 100 : 0;

// TOP 5 CLIENTES
$top_clientes = [];
$sql = "SELECT c.id, CONCAT(u.nombre, ' ', u.apellido) as nombre, c.empresa,
        COUNT(r.id) as servicios, COALESCE(SUM(r.valor_total), 0) as total_gastado
        FROM clientes c
        INNER JOIN usuarios u ON c.usuario_id = u.id
        LEFT JOIN reservas r ON r.cliente_id = c.id AND DATE(r.fecha_servicio) BETWEEN '$fecha_inicio' AND '$fecha_fin'
        GROUP BY c.id
        HAVING servicios > 0
        ORDER BY total_gastado DESC
        LIMIT 5";
$result = $conn->query($sql);
while($row = $result->fetch_assoc()) {
    $top_clientes[] = $row;
}

// TOP 5 CONDUCTORES
$top_conductores = [];
$sql = "SELECT cond.id, CONCAT(u.nombre, ' ', u.apellido) as nombre,
        COUNT(r.id) as servicios, COALESCE(SUM(r.valor_total), 0) as total_generado
        FROM conductores cond
        INNER JOIN usuarios u ON cond.usuario_id = u.id
        LEFT JOIN reservas r ON r.conductor_id = cond.id AND DATE(r.fecha_servicio) BETWEEN '$fecha_inicio' AND '$fecha_fin'
        GROUP BY cond.id
        HAVING servicios > 0
        ORDER BY total_generado DESC
        LIMIT 5";
$result = $conn->query($sql);
while($row = $result->fetch_assoc()) {
    $top_conductores[] = $row;
}

// SERVICIOS POR TIPO
$servicios_tipo = [];
$sql = "SELECT tipo_servicio, COUNT(*) as cantidad, COALESCE(SUM(valor_total), 0) as total
        FROM reservas
        WHERE DATE(fecha_servicio) BETWEEN '$fecha_inicio' AND '$fecha_fin'
        AND estado = 'completada'
        GROUP BY tipo_servicio
        ORDER BY cantidad DESC";
$result = $conn->query($sql);
while($row = $result->fetch_assoc()) {
    $servicios_tipo[] = $row;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte Financiero</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/styles.css">
    <style>
        .stat-card { border-left: 4px solid; }
        .stat-card.income { border-color: #28a745; }
        .stat-card.expense { border-color: #dc3545; }
        .stat-card.profit { border-color: #007bff; }
        @media print {
            .no-print { display: none; }
            .card { break-inside: avoid; }
        }
    </style>
</head>
<body>
    <?php include 'includes/menu.php'; ?>
    
    <div class="main-content">
        <div class="top-navbar no-print">
            <button class="btn-toggle-sidebar" id="toggleSidebar"><i class="bi bi-list"></i></button>
            <div class="navbar-title"><h4>Reporte Financiero</h4></div>
            <div class="navbar-actions">
                <button onclick="window.print()" class="btn btn-primary">
                    <i class="bi bi-printer me-2"></i>Imprimir
                </button>
            </div>
        </div>
        
        <div class="content-wrapper">
            <!-- Filtros -->
            <div class="card mb-3 no-print">
                <div class="card-body">
                    <form method="GET" class="row g-2">
                        <div class="col-md-3">
                            <label class="form-label small">Fecha Inicio</label>
                            <input type="date" name="fecha_inicio" class="form-control form-control-sm" value="<?php echo $fecha_inicio; ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">Fecha Fin</label>
                            <input type="date" name="fecha_fin" class="form-control form-control-sm" value="<?php echo $fecha_fin; ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small">&nbsp;</label>
                            <button type="submit" class="btn btn-primary btn-sm w-100"><i class="bi bi-search"></i> Generar</button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Header del reporte -->
            <div class="text-center mb-4">
                <h2>Reporte Financiero</h2>
                <p class="text-muted">Período: <?php echo date('d/m/Y', strtotime($fecha_inicio)); ?> - <?php echo date('d/m/Y', strtotime($fecha_fin)); ?></p>
            </div>
            
            <!-- Resumen Principal -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card stat-card income">
                        <div class="card-body">
                            <h6 class="text-muted">Ingresos Totales</h6>
                            <h3 class="text-success mb-0">$<?php echo number_format($ingresos['total_ingresos'], 0); ?></h3>
                            <small><?php echo $ingresos['total_servicios']; ?> servicios</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stat-card expense">
                        <div class="card-body">
                            <h6 class="text-muted">Gastos Totales</h6>
                            <h3 class="text-danger mb-0">$<?php echo number_format($gastos['total_gastos_monto'], 0); ?></h3>
                            <small><?php echo $gastos['total_gastos']; ?> gastos</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stat-card profit">
                        <div class="card-body">
                            <h6 class="text-muted">Utilidad Neta</h6>
                            <h3 class="text-primary mb-0">$<?php echo number_format($utilidad_neta, 0); ?></h3>
                            <small>Margen: <?php echo number_format($margen_utilidad, 1); ?>%</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stat-card">
                        <div class="card-body">
                            <h6 class="text-muted">Recaudado</h6>
                            <h3 class="mb-0">$<?php echo number_format($pagos_clientes['total_recaudado'], 0); ?></h3>
                            <small><?php echo $pagos_clientes['total_pagos']; ?> pagos</small>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Estado de Pagos -->
            <div class="row mb-4">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header bg-light">
                            <h5 class="mb-0">Estado de Pagos</h5>
                        </div>
                        <div class="card-body">
                            <table class="table table-sm mb-0">
                                <tr>
                                    <td>Pagado</td>
                                    <td class="text-end"><strong class="text-success">$<?php echo number_format($ingresos['ingresos_pagados'], 0); ?></strong></td>
                                </tr>
                                <tr>
                                    <td>Pendiente</td>
                                    <td class="text-end"><strong class="text-warning">$<?php echo number_format($ingresos['ingresos_pendientes'], 0); ?></strong></td>
                                </tr>
                                <tr>
                                    <td>Parcial</td>
                                    <td class="text-end"><strong class="text-info">$<?php echo number_format($ingresos['ingresos_parciales'], 0); ?></strong></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header bg-light">
                            <h5 class="mb-0">Métodos de Pago Recibidos</h5>
                        </div>
                        <div class="card-body">
                            <table class="table table-sm mb-0">
                                <tr>
                                    <td>Efectivo</td>
                                    <td class="text-end"><strong>$<?php echo number_format($pagos_clientes['efectivo'], 0); ?></strong></td>
                                </tr>
                                <tr>
                                    <td>Transferencia</td>
                                    <td class="text-end"><strong>$<?php echo number_format($pagos_clientes['transferencia'], 0); ?></strong></td>
                                </tr>
                                <tr>
                                    <td>Tarjeta</td>
                                    <td class="text-end"><strong>$<?php echo number_format($pagos_clientes['tarjeta'], 0); ?></strong></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Desglose de Gastos -->
            <div class="row mb-4">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header bg-light">
                            <h5 class="mb-0">Desglose de Gastos</h5>
                        </div>
                        <div class="card-body">
                            <table class="table table-sm mb-0">
                                <tr><td>Combustible</td><td class="text-end">$<?php echo number_format($gastos['combustible'], 0); ?></td></tr>
                                <tr><td>Mantenimiento</td><td class="text-end">$<?php echo number_format($gastos['mantenimiento'], 0); ?></td></tr>
                                <tr><td>Reparación</td><td class="text-end">$<?php echo number_format($gastos['reparacion'], 0); ?></td></tr>
                                <tr><td>Nómina</td><td class="text-end">$<?php echo number_format($gastos['nomina'], 0); ?></td></tr>
                                <tr><td>Administrativo</td><td class="text-end">$<?php echo number_format($gastos['administrativo'], 0); ?></td></tr>
                                <tr><td>Otros</td><td class="text-end">$<?php echo number_format($gastos['otros'], 0); ?></td></tr>
                                <tr class="table-active"><td><strong>TOTAL</strong></td><td class="text-end"><strong>$<?php echo number_format($gastos['total_gastos_monto'], 0); ?></strong></td></tr>
                            </table>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header bg-light">
                            <h5 class="mb-0">Servicios por Tipo</h5>
                        </div>
                        <div class="card-body">
                            <table class="table table-sm mb-0">
                                <?php foreach($servicios_tipo as $st): ?>
                                <tr>
                                    <td><?php echo ucfirst(str_replace('_', ' ', $st['tipo_servicio'])); ?></td>
                                    <td class="text-center"><?php echo $st['cantidad']; ?></td>
                                    <td class="text-end">$<?php echo number_format($st['total'], 0); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Top Clientes y Conductores -->
            <div class="row mb-4">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header bg-light">
                            <h5 class="mb-0">Top 5 Clientes</h5>
                        </div>
                        <div class="card-body">
                            <table class="table table-sm mb-0">
                                <thead><tr><th>Cliente</th><th>Servicios</th><th>Total</th></tr></thead>
                                <tbody>
                                    <?php foreach($top_clientes as $tc): ?>
                                    <tr>
                                        <td><?php echo $tc['nombre']; ?><?php echo $tc['empresa']?' - '.$tc['empresa']:''; ?></td>
                                        <td><?php echo $tc['servicios']; ?></td>
                                        <td>$<?php echo number_format($tc['total_gastado'], 0); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header bg-light">
                            <h5 class="mb-0">Top 5 Conductores</h5>
                        </div>
                        <div class="card-body">
                            <table class="table table-sm mb-0">
                                <thead><tr><th>Conductor</th><th>Servicios</th><th>Generado</th></tr></thead>
                                <tbody>
                                    <?php foreach($top_conductores as $tc): ?>
                                    <tr>
                                        <td><?php echo $tc['nombre']; ?></td>
                                        <td><?php echo $tc['servicios']; ?></td>
                                        <td>$<?php echo number_format($tc['total_generado'], 0); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Resumen Final -->
            <div class="card">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0">Resumen Financiero</h5>
                </div>
                <div class="card-body">
                    <table class="table table-sm mb-0">
                        <tr><td>Ingresos por Servicios</td><td class="text-end text-success"><strong>+ $<?php echo number_format($ingresos['total_ingresos'], 0); ?></strong></td></tr>
                        <tr><td>Total Gastos Operativos</td><td class="text-end text-danger"><strong>- $<?php echo number_format($gastos['total_gastos_monto'], 0); ?></strong></td></tr>
                        <tr class="table-light"><td><strong>Utilidad Bruta</strong></td><td class="text-end"><strong>$<?php echo number_format($utilidad_bruta, 0); ?></strong></td></tr>
                        <tr><td>Pagos a Conductores</td><td class="text-end text-danger"><strong>- $<?php echo number_format($pagos_conductores['total_pagado_conductores'], 0); ?></strong></td></tr>
                        <tr class="table-success"><td><strong>UTILIDAD NETA</strong></td><td class="text-end"><h4 class="mb-0">$<?php echo number_format($utilidad_neta, 0); ?></h4></td></tr>
                    </table>
                </div>
            </div>
            
            <div class="text-center text-muted mt-4">
                <small>Generado el <?php echo date('d/m/Y H:i'); ?></small>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/scripts.js"></script>
</body>
</html>
