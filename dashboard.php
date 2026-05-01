<?php
header('Content-Type: text/html; charset=UTF-8');

session_start();
require_once 'config/database.php';

verificar_sesion();

// Obtener rango de fechas
$fecha_inicio = isset($_GET['fecha_inicio']) ? $_GET['fecha_inicio'] : date('Y-m-01');
$fecha_fin = isset($_GET['fecha_fin']) ? $_GET['fecha_fin'] : date('Y-m-d');

// ESTADÍSTICAS GENERALES
$stats = [];

// Total de reservas por estado  
$sql = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN estado = 'completada' THEN 1 ELSE 0 END) as completadas,
    SUM(CASE WHEN estado = 'pendiente' THEN 1 ELSE 0 END) as pendientes,
    SUM(CASE WHEN estado = 'confirmada' THEN 1 ELSE 0 END) as confirmadas,
    SUM(CASE WHEN estado = 'cancelada' THEN 1 ELSE 0 END) as canceladas,
    SUM(CASE WHEN estado = 'en_curso' THEN 1 ELSE 0 END) as en_curso
    FROM reservas 
    WHERE DATE(fecha_servicio) BETWEEN '$fecha_inicio' AND '$fecha_fin'";
$stats['reservas'] = $conn->query($sql)->fetch_assoc();

// Ingresos totales
$sql = "SELECT 
    SUM(valor_total) as total_ingresos,
    SUM(CASE WHEN estado_pago = 'pagado' THEN valor_total ELSE 0 END) as ingresos_pagados,
    SUM(CASE WHEN estado_pago = 'pendiente' THEN valor_total ELSE 0 END) as ingresos_pendientes
    FROM reservas 
    WHERE DATE(fecha_servicio) BETWEEN '$fecha_inicio' AND '$fecha_fin' AND estado != 'cancelada'";
$stats['ingresos'] = $conn->query($sql)->fetch_assoc();

// Gastos totales
$sql = "SELECT SUM(monto) as total_gastos FROM gastos WHERE fecha_gasto BETWEEN '$fecha_inicio' AND '$fecha_fin'";
$stats['gastos'] = $conn->query($sql)->fetch_assoc();

// Recursos
$stats['conductores'] = $conn->query("SELECT COUNT(*) as total FROM conductores c INNER JOIN usuarios u ON c.usuario_id = u.id WHERE u.estado = 'activo'")->fetch_assoc();
$stats['clientes'] = $conn->query("SELECT COUNT(*) as total FROM clientes c INNER JOIN usuarios u ON c.usuario_id = u.id WHERE u.estado = 'activo'")->fetch_assoc();
$stats['vehiculos'] = $conn->query("SELECT COUNT(*) as total, SUM(CASE WHEN estado_vehiculo = 'activo' THEN 1 ELSE 0 END) as activos FROM vehiculos")->fetch_assoc();

// Utilidad
$utilidad_bruta = ($stats['ingresos']['ingresos_pagados'] ?? 0) - ($stats['gastos']['total_gastos'] ?? 0);
$margen_utilidad = $stats['ingresos']['total_ingresos'] > 0 ? (($utilidad_bruta / $stats['ingresos']['total_ingresos']) * 100) : 0;

// Top clientes - CORREGIDO
$sql = "SELECT c.id, u.nombre, u.apellido, c.empresa,
    COUNT(r.id) as total_servicios, SUM(r.valor_total) as total_gastado
    FROM clientes c
    INNER JOIN usuarios u ON c.usuario_id = u.id
    LEFT JOIN reservas r ON c.id = r.cliente_id AND DATE(r.fecha_servicio) BETWEEN '$fecha_inicio' AND '$fecha_fin'
    GROUP BY c.id ORDER BY total_gastado DESC LIMIT 5";
$resultado = $conn->query($sql);
$top_clientes = [];
while($row = $resultado->fetch_assoc()) {
    $top_clientes[] = $row;
}

// Top conductores - CORREGIDO
$sql = "SELECT c.id, u.nombre, u.apellido, COUNT(r.id) as total_servicios, SUM(r.valor_total) as total_generado
    FROM conductores c
    INNER JOIN usuarios u ON c.usuario_id = u.id
    LEFT JOIN reservas r ON c.id = r.conductor_id AND DATE(r.fecha_servicio) BETWEEN '$fecha_inicio' AND '$fecha_fin' AND r.estado = 'completada'
    GROUP BY c.id ORDER BY total_servicios DESC LIMIT 5";
$resultado = $conn->query($sql);
$top_conductores = [];
while($row = $resultado->fetch_assoc()) {
    $top_conductores[] = $row;
}

// Reservas recientes - CORREGIDO
$sql = "SELECT r.*, CONCAT(uc.nombre, ' ', uc.apellido) as cliente_nombre,
    CONCAT(ucond.nombre, ' ', ucond.apellido) as conductor_nombre
    FROM reservas r
    INNER JOIN clientes c ON r.cliente_id = c.id
    INNER JOIN usuarios uc ON c.usuario_id = uc.id
    LEFT JOIN conductores cond ON r.conductor_id = cond.id
    LEFT JOIN usuarios ucond ON cond.usuario_id = ucond.id
    ORDER BY r.fecha_reserva DESC LIMIT 10";
$resultado = $conn->query($sql);
$reservas_recientes = [];
while($row = $resultado->fetch_assoc()) {
    $reservas_recientes[] = $row;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Estadisticas y Reportes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/styles.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <?php include 'includes/menu.php'; ?>
    
    <div class="main-content">
        <div class="top-navbar">
            <button class="btn-toggle-sidebar" id="toggleSidebar"><i class="bi bi-list"></i></button>
            <div class="navbar-title"><h4>Dashboard - Estadisticas</h4></div>
            <div class="navbar-actions">
                <a href="reportes.php" class="btn btn-primary btn-sm">
                    <i class="bi bi-file-earmark-pdf me-2"></i>Generar Reporte
                </a>
            </div>
        </div>
        
        <div class="content-wrapper">
            <!-- Filtro de Fechas -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label"><i class="bi bi-calendar me-2"></i>Fecha Inicio</label>
                            <input type="date" class="form-control" name="fecha_inicio" value="<?php echo $fecha_inicio; ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label"><i class="bi bi-calendar me-2"></i>Fecha Fin</label>
                            <input type="date" class="form-control" name="fecha_fin" value="<?php echo $fecha_fin; ?>">
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-filter me-2"></i>Filtrar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Estadísticas Principales -->
            <div class="row g-3 mb-4">
                <div class="col-xl-3 col-md-6">
                    <div class="stat-card stat-success">
                        <div class="stat-icon"><i class="bi bi-cash-stack"></i></div>
                        <div class="stat-content">
                            <h3>$<?php echo number_format($stats['ingresos']['total_ingresos'] ?? 0, 0); ?></h3>
                            <p>Ingresos Totales</p>
                            <small class="text-success">
                                <i class="bi bi-check-circle me-1"></i>
                                $<?php echo number_format($stats['ingresos']['ingresos_pagados'] ?? 0, 0); ?> pagados
                            </small>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6">
                    <div class="stat-card stat-danger">
                        <div class="stat-icon"><i class="bi bi-wallet2"></i></div>
                        <div class="stat-content">
                            <h3>$<?php echo number_format($stats['gastos']['total_gastos'] ?? 0, 0); ?></h3>
                            <p>Gastos Totales</p>
                            <small class="text-muted">Período seleccionado</small>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6">
                    <div class="stat-card stat-primary">
                        <div class="stat-icon"><i class="bi bi-graph-up-arrow"></i></div>
                        <div class="stat-content">
                            <h3>$<?php echo number_format($utilidad_bruta, 0); ?></h3>
                            <p>Utilidad Bruta</p>
                            <small class="<?php echo $margen_utilidad > 0 ? 'text-success' : 'text-danger'; ?>">
                                Margen: <?php echo number_format($margen_utilidad, 1); ?>%
                            </small>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6">
                    <div class="stat-card stat-warning">
                        <div class="stat-icon"><i class="bi bi-calendar-check"></i></div>
                        <div class="stat-content">
                            <h3><?php echo $stats['reservas']['total'] ?? 0; ?></h3>
                            <p>Reservas Totales</p>
                            <small class="text-success">
                                <i class="bi bi-check-circle me-1"></i>
                                <?php echo $stats['reservas']['completadas'] ?? 0; ?> completadas
                            </small>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Gráficos -->
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="bi bi-pie-chart me-2"></i>Estado de Reservas</h5>
                        </div>
                        <div class="card-body">
                            <canvas id="chartReservas" height="200"></canvas>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="bi bi-currency-dollar me-2"></i>Estado de Pagos</h5>
                        </div>
                        <div class="card-body">
                            <canvas id="chartPagos" height="200"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Recursos -->
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="bi bi-people display-4 text-primary"></i>
                            <h3 class="mt-3"><?php echo $stats['clientes']['total']; ?></h3>
                            <p class="text-muted">Clientes Activos</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="bi bi-person-badge display-4 text-warning"></i>
                            <h3 class="mt-3"><?php echo $stats['conductores']['total']; ?></h3>
                            <p class="text-muted">Conductores Activos</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="bi bi-truck display-4 text-success"></i>
                            <h3 class="mt-3"><?php echo $stats['vehiculos']['activos']; ?>/<?php echo $stats['vehiculos']['total']; ?></h3>
                            <p class="text-muted">Vehículos Disponibles</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Top 5 -->
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="bi bi-trophy me-2"></i>Top 5 Clientes</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Cliente</th>
                                            <th>Servicios</th>
                                            <th>Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($top_clientes as $index => $cliente): ?>
                                        <tr>
                                            <td><span class="badge bg-primary"><?php echo $index + 1; ?></span></td>
                                            <td>
                                                <strong><?php echo $cliente['nombre'] . ' ' . $cliente['apellido']; ?></strong>
                                                <?php if($cliente['empresa']): ?>
                                                    <br><small class="text-muted"><?php echo $cliente['empresa']; ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo $cliente['total_servicios']; ?></td>
                                            <td><strong>$<?php echo number_format($cliente['total_gastado'], 0); ?></strong></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="bi bi-star me-2"></i>Top 5 Conductores</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Conductor</th>
                                            <th>Servicios</th>
                                            <th>Generado</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($top_conductores as $index => $conductor): ?>
                                        <tr>
                                            <td><span class="badge bg-warning"><?php echo $index + 1; ?></span></td>
                                            <td><strong><?php echo $conductor['nombre'] . ' ' . $conductor['apellido']; ?></strong></td>
                                            <td><?php echo $conductor['total_servicios']; ?></td>
                                            <td><strong>$<?php echo number_format($conductor['total_generado'], 0); ?></strong></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/scripts.js"></script>
    <script>
        new Chart(document.getElementById('chartReservas'), {
            type: 'doughnut',
            data: {
                labels: ['Completadas', 'Pendientes', 'Confirmadas', 'En Curso', 'Canceladas'],
                datasets: [{
                    data: [<?php echo implode(',', [
                        $stats['reservas']['completadas'] ?? 0,
                        $stats['reservas']['pendientes'] ?? 0,
                        $stats['reservas']['confirmadas'] ?? 0,
                        $stats['reservas']['en_curso'] ?? 0,
                        $stats['reservas']['canceladas'] ?? 0
                    ]); ?>],
                    backgroundColor: ['#28a745', '#ffc107', '#17a2b8', '#007bff', '#dc3545']
                }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' }}}
        });
        
        new Chart(document.getElementById('chartPagos'), {
            type: 'pie',
            data: {
                labels: ['Pagados', 'Pendientes'],
                datasets: [{
                    data: [
                        <?php echo $stats['ingresos']['ingresos_pagados'] ?? 0; ?>,
                        <?php echo $stats['ingresos']['ingresos_pendientes'] ?? 0; ?>
                    ],
                    backgroundColor: ['#28a745', '#dc3545']
                }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' }}}
        });
    </script>
</body>
</html>