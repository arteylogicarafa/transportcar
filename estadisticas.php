<?php
session_start();
require_once 'config/database.php';

verificar_sesion();
verificar_rol(['administrador', 'secretaria']);

// Filtros
$periodo = isset($_GET['periodo']) ? $_GET['periodo'] : 'mes_actual';
$conductor_filtro = isset($_GET['conductor']) ? (int)$_GET['conductor'] : 0;
$tipo_servicio = isset($_GET['tipo_servicio']) ? $_GET['tipo_servicio'] : '';
$fecha_inicio = isset($_GET['fecha_inicio']) ? $_GET['fecha_inicio'] : '';
$fecha_fin = isset($_GET['fecha_fin']) ? $_GET['fecha_fin'] : '';

// Calcular fechas según período
switch($periodo) {
    case 'hoy':
        $fecha_inicio = date('Y-m-d');
        $fecha_fin = date('Y-m-d');
        break;
    case 'semana':
        $fecha_inicio = date('Y-m-d', strtotime('monday this week'));
        $fecha_fin = date('Y-m-d', strtotime('sunday this week'));
        break;
    case 'mes_actual':
        $fecha_inicio = date('Y-m-01');
        $fecha_fin = date('Y-m-t');
        break;
    case 'mes_anterior':
        $fecha_inicio = date('Y-m-01', strtotime('first day of last month'));
        $fecha_fin = date('Y-m-t', strtotime('last day of last month'));
        break;
    case 'trimestre':
        $fecha_inicio = date('Y-m-01', strtotime('-3 months'));
        $fecha_fin = date('Y-m-d');
        break;
    case 'anio':
        $fecha_inicio = date('Y-01-01');
        $fecha_fin = date('Y-12-31');
        break;
}

// Construcción de WHERE para filtros
$where = "DATE(r.fecha_servicio) BETWEEN '$fecha_inicio' AND '$fecha_fin'";
if ($conductor_filtro > 0) {
    $where .= " AND r.conductor_id = $conductor_filtro";
}
if ($tipo_servicio) {
    $where .= " AND r.tipo_servicio = '$tipo_servicio'";
}

// ============================================
// ESTADÍSTICAS GENERALES
// ============================================

$sql = "SELECT 
    COUNT(*) as total_reservas,
    SUM(CASE WHEN r.estado = 'completada' THEN 1 ELSE 0 END) as completadas,
    SUM(CASE WHEN r.estado = 'cancelada' THEN 1 ELSE 0 END) as canceladas,
    SUM(r.valor_total) as ingresos_totales,
    SUM(CASE WHEN r.estado_pago = 'pagado' THEN r.valor_total ELSE 0 END) as ingresos_pagados,
    SUM(CASE WHEN r.estado_pago = 'pendiente' THEN r.valor_total ELSE 0 END) as ingresos_pendientes,
    AVG(r.valor_total) as ticket_promedio,
    SUM(r.distancia_km) as distancia_total,
    AVG(r.distancia_km) as distancia_promedio
    FROM reservas r
    WHERE $where";
$stats = $conn->query($sql)->fetch_assoc();

// Gastos del período
$sql_gastos = "SELECT SUM(monto) as total_gastos FROM gastos 
               WHERE fecha_gasto BETWEEN '$fecha_inicio' AND '$fecha_fin'";
$stats_gastos = $conn->query($sql_gastos)->fetch_assoc();
$stats['gastos'] = $stats_gastos['total_gastos'] ?? 0;
$stats['utilidad'] = ($stats['ingresos_pagados'] ?? 0) - $stats['gastos'];

// ============================================
// RESERVAS POR DÍA (GRÁFICO)
// ============================================

$sql = "SELECT DATE(fecha_servicio) as fecha, COUNT(*) as cantidad
        FROM reservas r
        WHERE $where
        GROUP BY DATE(fecha_servicio)
        ORDER BY fecha ASC";
$reservas_dia = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);

// ============================================
// INGRESOS POR DÍA (GRÁFICO)
// ============================================

$sql = "SELECT DATE(fecha_servicio) as fecha, SUM(valor_total) as total
        FROM reservas r
        WHERE $where AND estado != 'cancelada'
        GROUP BY DATE(fecha_servicio)
        ORDER BY fecha ASC";
$ingresos_dia = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);

// ============================================
// DISTRIBUCIÓN POR TIPO DE SERVICIO
// ============================================

$sql = "SELECT 
    tipo_servicio,
    COUNT(*) as cantidad,
    SUM(valor_total) as total_ingresos
    FROM reservas r
    WHERE $where AND estado != 'cancelada'
    GROUP BY tipo_servicio
    ORDER BY cantidad DESC";
$por_tipo = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);

// ============================================
// RANKING DE CONDUCTORES
// ============================================

$sql = "SELECT 
    c.id,
    u.nombre,
    u.apellido,
    COUNT(r.id) as total_servicios,
    SUM(r.valor_total) as total_generado,
    AVG(r.valor_total) as ticket_promedio,
    c.calificacion,
    COALESCE(v.promedio_general, 0) as valoracion_promedio,
    COALESCE(v.total_valoraciones, 0) as total_valoraciones
    FROM conductores c
    INNER JOIN usuarios u ON c.usuario_id = u.id
    LEFT JOIN reservas r ON c.id = r.conductor_id 
        AND $where AND r.estado = 'completada'
    LEFT JOIN v_promedios_conductores v ON c.id = v.conductor_id
    GROUP BY c.id
    HAVING total_servicios > 0
    ORDER BY total_generado DESC
    LIMIT 10";
$ranking_conductores = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);

// ============================================
// TOP CLIENTES
// ============================================

$sql = "SELECT 
    cl.id,
    u.nombre,
    u.apellido,
    cl.empresa,
    COUNT(r.id) as total_servicios,
    SUM(r.valor_total) as total_gastado,
    AVG(r.valor_total) as ticket_promedio
    FROM clientes cl
    INNER JOIN usuarios u ON cl.usuario_id = u.id
    LEFT JOIN reservas r ON cl.id = r.cliente_id 
        AND $where AND r.estado != 'cancelada'
    GROUP BY cl.id
    HAVING total_servicios > 0
    ORDER BY total_gastado DESC
    LIMIT 10";
$top_clientes = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);

// ============================================
// MÉTRICAS DE RENDIMIENTO
// ============================================

$sql = "SELECT 
    COUNT(DISTINCT conductor_id) as conductores_activos,
    COUNT(DISTINCT cliente_id) as clientes_activos,
    COUNT(DISTINCT vehiculo_id) as vehiculos_usados,
    AVG(TIMESTAMPDIFF(HOUR, fecha_reserva, fecha_servicio)) as horas_anticipacion
    FROM reservas r
    WHERE $where";
$metricas = $conn->query($sql)->fetch_assoc();

// ============================================
// ESTADO DE PAGOS
// ============================================

$sql = "SELECT 
    estado_pago,
    COUNT(*) as cantidad,
    SUM(valor_total) as monto_total
    FROM reservas r
    WHERE $where AND estado != 'cancelada'
    GROUP BY estado_pago";
$estado_pagos = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);

// Conductores para filtro
$conductores = $conn->query("SELECT c.id, u.nombre, u.apellido 
    FROM conductores c 
    INNER JOIN usuarios u ON c.usuario_id = u.id 
    WHERE u.estado = 'activo' 
    ORDER BY u.nombre ASC");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Estadísticas Avanzadas - Sistema VIP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/styles.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .stat-metric {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 15px;
        }
        .stat-metric h3 {
            margin: 0;
            font-size: 2rem;
            font-weight: bold;
        }
        .stat-metric p {
            margin: 5px 0 0;
            opacity: 0.9;
        }
        .ranking-item {
            padding: 15px;
            border-left: 4px solid #667eea;
            margin-bottom: 10px;
            background: #f8f9fa;
            border-radius: 5px;
        }
        .ranking-item:hover {
            background: #e9ecef;
            transform: translateX(5px);
            transition: all 0.3s;
        }
        .badge-ranking {
            font-size: 1.2rem;
            padding: 8px 12px;
        }
        .stars {
            color: #ffc107;
        }
    </style>
</head>
<body>
    <?php include 'includes/menu.php'; ?>
    
    <div class="main-content">
        <div class="top-navbar">
            <button class="btn-toggle-sidebar" id="toggleSidebar"><i class="bi bi-list"></i></button>
            <div class="navbar-title"><h4>📊 Estadísticas Avanzadas</h4></div>
            <div class="navbar-actions">
                <a href="reportes.php" class="btn btn-primary">
                    <i class="bi bi-file-earmark-pdf me-2"></i>Generar Reporte
                </a>
            </div>
        </div>
        
        <div class="content-wrapper">
            <!-- FILTROS AVANZADOS -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-funnel me-2"></i>Filtros de Análisis</h5>
                </div>
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label">Período Rápido</label>
                            <select class="form-select" name="periodo" onchange="toggleFechas(this.value)">
                                <option value="hoy" <?php echo $periodo == 'hoy' ? 'selected' : ''; ?>>Hoy</option>
                                <option value="semana" <?php echo $periodo == 'semana' ? 'selected' : ''; ?>>Esta Semana</option>
                                <option value="mes_actual" <?php echo $periodo == 'mes_actual' ? 'selected' : ''; ?>>Mes Actual</option>
                                <option value="mes_anterior" <?php echo $periodo == 'mes_anterior' ? 'selected' : ''; ?>>Mes Anterior</option>
                                <option value="trimestre" <?php echo $periodo == 'trimestre' ? 'selected' : ''; ?>>Último Trimestre</option>
                                <option value="anio" <?php echo $periodo == 'anio' ? 'selected' : ''; ?>>Este Año</option>
                                <option value="personalizado" <?php echo $periodo == 'personalizado' ? 'selected' : ''; ?>>Personalizado</option>
                            </select>
                        </div>
                        
                        <div class="col-md-2" id="fecha_inicio_div">
                            <label class="form-label">Fecha Inicio</label>
                            <input type="date" class="form-control" name="fecha_inicio" value="<?php echo $fecha_inicio; ?>">
                        </div>
                        
                        <div class="col-md-2" id="fecha_fin_div">
                            <label class="form-label">Fecha Fin</label>
                            <input type="date" class="form-control" name="fecha_fin" value="<?php echo $fecha_fin; ?>">
                        </div>
                        
                        <div class="col-md-2">
                            <label class="form-label">Conductor</label>
                            <select class="form-select" name="conductor">
                                <option value="0">Todos</option>
                                <?php while($c = $conductores->fetch_assoc()): ?>
                                    <option value="<?php echo $c['id']; ?>" <?php echo $conductor_filtro == $c['id'] ? 'selected' : ''; ?>>
                                        <?php echo $c['nombre'] . ' ' . $c['apellido']; ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-2">
                            <label class="form-label">Tipo Servicio</label>
                            <select class="form-select" name="tipo_servicio">
                                <option value="">Todos</option>
                                <option value="punto_a_punto" <?php echo $tipo_servicio == 'punto_a_punto' ? 'selected' : ''; ?>>Punto a Punto</option>
                                <option value="por_horas" <?php echo $tipo_servicio == 'por_horas' ? 'selected' : ''; ?>>Por Horas</option>
                                <option value="tour" <?php echo $tipo_servicio == 'tour' ? 'selected' : ''; ?>>Tour</option>
                                <option value="aeropuerto" <?php echo $tipo_servicio == 'aeropuerto' ? 'selected' : ''; ?>>Aeropuerto</option>
                            </select>
                        </div>
                        
                        <div class="col-md-1">
                            <label class="form-label">&nbsp;</label>
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-search"></i>
                            </button>
                        </div>
                    </form>
                    
                    <div class="mt-2">
                        <small class="text-muted">
                            <i class="bi bi-calendar3 me-1"></i>
                            Analizando del <?php echo date('d/m/Y', strtotime($fecha_inicio)); ?> 
                            al <?php echo date('d/m/Y', strtotime($fecha_fin)); ?>
                        </small>
                    </div>
                </div>
            </div>
            
            <!-- MÉTRICAS PRINCIPALES -->
            <div class="row g-3 mb-4">
                <div class="col-lg-3 col-md-6">
                    <div class="stat-card stat-success">
                        <div class="stat-icon"><i class="bi bi-currency-dollar"></i></div>
                        <div class="stat-content">
                            <h3>$<?php echo number_format($stats['ingresos_totales'] ?? 0, 0); ?></h3>
                            <p>Ingresos Totales</p>
                            <small>Pagado: $<?php echo number_format($stats['ingresos_pagados'] ?? 0, 0); ?></small>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6">
                    <div class="stat-card stat-primary">
                        <div class="stat-icon"><i class="bi bi-calendar-check"></i></div>
                        <div class="stat-content">
                            <h3><?php echo $stats['total_reservas']; ?></h3>
                            <p>Total Reservas</p>
                            <small>Completadas: <?php echo $stats['completadas']; ?></small>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6">
                    <div class="stat-card stat-warning">
                        <div class="stat-icon"><i class="bi bi-cash-stack"></i></div>
                        <div class="stat-content">
                            <h3>$<?php echo number_format($stats['ticket_promedio'] ?? 0, 0); ?></h3>
                            <p>Ticket Promedio</p>
                            <small>Por servicio</small>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6">
                    <div class="stat-card stat-info">
                        <div class="stat-icon"><i class="bi bi-speedometer2"></i></div>
                        <div class="stat-content">
                            <h3><?php echo number_format($stats['distancia_total'] ?? 0, 0); ?> km</h3>
                            <p>Distancia Total</p>
                            <small>Promedio: <?php echo number_format($stats['distancia_promedio'] ?? 0, 1); ?> km</small>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- MÉTRICAS SECUNDARIAS -->
            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <div class="stat-metric">
                        <h3><?php echo $metricas['conductores_activos']; ?></h3>
                        <p><i class="bi bi-person-badge me-2"></i>Conductores Activos</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-metric">
                        <h3><?php echo $metricas['clientes_activos']; ?></h3>
                        <p><i class="bi bi-people me-2"></i>Clientes Activos</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-metric">
                        <h3><?php echo $metricas['vehiculos_usados']; ?></h3>
                        <p><i class="bi bi-truck me-2"></i>Vehículos en Uso</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-metric">
                        <h3>$<?php echo number_format($stats['utilidad'], 0); ?></h3>
                        <p><i class="bi bi-graph-up me-2"></i>Utilidad Neta</p>
                    </div>
                </div>
            </div>
            
            <!-- GRÁFICOS -->
            <div class="row g-3 mb-4">
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="bi bi-graph-up me-2"></i>Reservas por Día</h5>
                        </div>
                        <div class="card-body">
                            <canvas id="chartReservasDia" height="250"></canvas>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="bi bi-cash-coin me-2"></i>Ingresos por Día</h5>
                        </div>
                        <div class="card-body">
                            <canvas id="chartIngresosDia" height="250"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row g-3 mb-4">
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="bi bi-pie-chart me-2"></i>Distribución por Tipo de Servicio</h5>
                        </div>
                        <div class="card-body">
                            <canvas id="chartTipoServicio" height="250"></canvas>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="bi bi-wallet2 me-2"></i>Estado de Pagos</h5>
                        </div>
                        <div class="card-body">
                            <canvas id="chartEstadoPagos" height="250"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- RANKINGS -->
            <div class="row g-3 mb-4">
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="bi bi-trophy me-2"></i>Ranking de Conductores</h5>
                        </div>
                        <div class="card-body">
                            <?php foreach($ranking_conductores as $index => $conductor): ?>
                            <div class="ranking-item">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <span class="badge <?php echo $index < 3 ? 'bg-warning' : 'bg-secondary'; ?> badge-ranking me-2">
                                            #<?php echo $index + 1; ?>
                                        </span>
                                        <strong><?php echo $conductor['nombre'] . ' ' . $conductor['apellido']; ?></strong>
                                        <div class="mt-1">
                                            <span class="stars">
                                                <?php 
                                                $rating = round($conductor['valoracion_promedio']);
                                                for($i = 1; $i <= 5; $i++) {
                                                    echo $i <= $rating ? '★' : '☆';
                                                }
                                                ?>
                                            </span>
                                            <small class="text-muted ms-2">
                                                (<?php echo $conductor['total_valoraciones']; ?> valoraciones)
                                            </small>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <div><strong class="text-success">$<?php echo number_format($conductor['total_generado'], 0); ?></strong></div>
                                        <small class="text-muted"><?php echo $conductor['total_servicios']; ?> servicios</small>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="bi bi-star me-2"></i>Top Clientes</h5>
                        </div>
                        <div class="card-body">
                            <?php foreach($top_clientes as $index => $cliente): ?>
                            <div class="ranking-item">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <span class="badge <?php echo $index < 3 ? 'bg-info' : 'bg-secondary'; ?> badge-ranking me-2">
                                            #<?php echo $index + 1; ?>
                                        </span>
                                        <strong><?php echo $cliente['nombre'] . ' ' . $cliente['apellido']; ?></strong>
                                        <?php if($cliente['empresa']): ?>
                                            <div><small class="text-muted"><?php echo $cliente['empresa']; ?></small></div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="text-end">
                                        <div><strong class="text-primary">$<?php echo number_format($cliente['total_gastado'], 0); ?></strong></div>
                                        <small class="text-muted"><?php echo $cliente['total_servicios']; ?> servicios</small>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/scripts.js"></script>
    <script>
        function toggleFechas(periodo) {
            const mostrar = periodo === 'personalizado';
            document.getElementById('fecha_inicio_div').style.display = mostrar ? 'block' : 'none';
            document.getElementById('fecha_fin_div').style.display = mostrar ? 'block' : 'none';
        }
        
        // Inicializar
        toggleFechas('<?php echo $periodo; ?>');
        
        // Gráfico Reservas por Día
        new Chart(document.getElementById('chartReservasDia'), {
            type: 'line',
            data: {
                labels: <?php echo json_encode(array_column($reservas_dia, 'fecha')); ?>,
                datasets: [{
                    label: 'Reservas',
                    data: <?php echo json_encode(array_column($reservas_dia, 'cantidad')); ?>,
                    borderColor: '#667eea',
                    backgroundColor: 'rgba(102, 126, 234, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });
        
        // Gráfico Ingresos por Día
        new Chart(document.getElementById('chartIngresosDia'), {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_column($ingresos_dia, 'fecha')); ?>,
                datasets: [{
                    label: 'Ingresos ($)',
                    data: <?php echo json_encode(array_column($ingresos_dia, 'total')); ?>,
                    backgroundColor: '#28a745'
                }]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });
        
        // Gráfico Tipo de Servicio
        new Chart(document.getElementById('chartTipoServicio'), {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode(array_column($por_tipo, 'tipo_servicio')); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_column($por_tipo, 'cantidad')); ?>,
                    backgroundColor: ['#667eea', '#764ba2', '#f093fb', '#4facfe', '#43e97b']
                }]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });
        
        // Gráfico Estado de Pagos
        new Chart(document.getElementById('chartEstadoPagos'), {
            type: 'pie',
            data: {
                labels: <?php echo json_encode(array_column($estado_pagos, 'estado_pago')); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_column($estado_pagos, 'monto_total')); ?>,
                    backgroundColor: ['#28a745', '#ffc107', '#dc3545']
                }]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });
    </script>
</body>
</html>
