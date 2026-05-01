<?php
session_start();
require_once 'config/database.php';
require_once 'funciones_trazabilidad.php';

verificar_sesion();
verificar_rol(['conductor']);

// Obtener ID del conductor desde sesión
$usuario_id = $_SESSION['usuario_id'];
$sql = "SELECT id FROM conductores WHERE usuario_id = $usuario_id";
$result = $conn->query($sql);
$conductor = $result->fetch_assoc();
$conductor_id = $conductor['id'];

// Filtros
$mes = $_GET['mes'] ?? date('Y-m');
$fecha_inicio = $mes . '-01';
$fecha_fin = date('Y-m-t', strtotime($fecha_inicio));

// Obtener servicios
$servicios = obtener_servicios_conductor($conductor_id, $conn, $fecha_inicio, $fecha_fin);

// Obtener saldo
$saldo = obtener_saldo_conductor($conductor_id, $conn);

// Calcular totales del período
$total_servicios_periodo = 0;
$total_comisiones_periodo = 0;
$total_neto_periodo = 0;

foreach ($servicios as $s) {
    $total_servicios_periodo += $s['valor_conductor'];
    $total_comisiones_periodo += $s['comision'];
    $total_neto_periodo += $s['neto_conductor'];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Mis Servicios</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <?php include 'includes/menu.php'; ?>
    
    <div class="main-content">
        <div class="top-navbar">
            <button class="btn-toggle-sidebar" id="toggleSidebar"><i class="bi bi-list"></i></button>
            <div class="navbar-title">
                <h4>Mis Servicios</h4>
            </div>
        </div>
        
        <div class="content-wrapper">
            
            <!-- Resumen de Saldo -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card border-left-primary">
                        <div class="card-body">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Servicios</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                $<?php echo number_format($saldo['total_servicios'], 0); ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="card border-left-warning">
                        <div class="card-body">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Total Comisiones</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                $<?php echo number_format($saldo['total_comisiones'], 0); ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="card border-left-success">
                        <div class="card-body">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Total Pagado</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                $<?php echo number_format($saldo['total_pagado'], 0); ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="card border-left-info">
                        <div class="card-body">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Saldo Pendiente</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                $<?php echo number_format($saldo['saldo_pendiente'], 0); ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Filtro por mes -->
            <div class="card mb-3">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-auto">
                            <label class="form-label">Mes:</label>
                            <input type="month" class="form-control" name="mes" value="<?php echo $mes; ?>">
                        </div>
                        <div class="col-auto">
                            <label class="form-label">&nbsp;</label>
                            <button type="submit" class="btn btn-primary d-block">
                                <i class="bi bi-search me-2"></i>Consultar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Tabla de servicios -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Servicios de <?php echo date('F Y', strtotime($fecha_inicio)); ?></h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Servicio</th>
                                    <th>Origen → Destino</th>
                                    <th>Vehículo</th>
                                    <th>Valor</th>
                                    <th>Comisión</th>
                                    <th>Neto</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(count($servicios) > 0): ?>
                                    <?php foreach($servicios as $s): ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y H:i', strtotime($s['fecha_servicio'])); ?></td>
                                        <td>
                                            <span class="badge bg-primary"><?php echo strtoupper($s['tipo_servicio']); ?></span>
                                        </td>
                                        <td>
                                            <small><?php echo $s['origen']; ?></small><br>
                                            <i class="bi bi-arrow-down"></i><br>
                                            <small><?php echo $s['destino']; ?></small>
                                        </td>
                                        <td><?php echo strtoupper($s['vehiculo_tipo']); ?></td>
                                        <td><strong>$<?php echo number_format($s['valor_conductor'], 0); ?></strong></td>
                                        <td class="text-danger">-$<?php echo number_format($s['comision'], 0); ?></td>
                                        <td class="text-success"><strong>$<?php echo number_format($s['neto_conductor'], 0); ?></strong></td>
                                        <td>
                                            <?php
                                            $badge_class = $s['estado_pago_conductor'] === 'pagado' ? 'success' : 'warning';
                                            ?>
                                            <span class="badge bg-<?php echo $badge_class; ?>">
                                                <?php echo ucfirst($s['estado_pago_conductor']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    
                                    <tr class="table-secondary">
                                        <th colspan="4" class="text-end">TOTALES DEL PERÍODO:</th>
                                        <th>$<?php echo number_format($total_servicios_periodo, 0); ?></th>
                                        <th class="text-danger">-$<?php echo number_format($total_comisiones_periodo, 0); ?></th>
                                        <th class="text-success">$<?php echo number_format($total_neto_periodo, 0); ?></th>
                                        <th></th>
                                    </tr>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="8" class="text-center py-4">
                                            <i class="bi bi-inbox" style="font-size: 3rem; color: #ccc;"></i>
                                            <p class="text-muted mt-2">No hay servicios en este período</p>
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
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/scripts.js"></script>
</body>
</html>
