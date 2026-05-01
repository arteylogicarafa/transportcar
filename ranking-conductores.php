<?php
session_start();
require_once 'config/database.php';
verificar_sesion();

// Filtros
$periodo = $_GET['periodo'] ?? 'todo';
$fecha_inicio = $_GET['fecha_inicio'] ?? date('Y-m-01');
$fecha_fin = $_GET['fecha_fin'] ?? date('Y-m-d');

// Construir WHERE según periodo
$where_fecha = "";
if ($periodo == 'mes') {
    $where_fecha = "AND DATE(cal.fecha_calificacion) >= DATE_SUB(CURDATE(), INTERVAL 1 MONTH)";
} elseif ($periodo == 'semana') {
    $where_fecha = "AND DATE(cal.fecha_calificacion) >= DATE_SUB(CURDATE(), INTERVAL 1 WEEK)";
} elseif ($periodo == 'personalizado') {
    $where_fecha = "AND DATE(cal.fecha_calificacion) BETWEEN '$fecha_inicio' AND '$fecha_fin'";
}

// Ranking de conductores
$sql = "SELECT 
        cond.id,
        CONCAT(u.nombre, ' ', u.apellido) as nombre_conductor,
        u.foto_perfil,
        COUNT(cal.id) as total_calificaciones,
        ROUND(AVG(cal.calificacion_general), 2) as promedio_general,
        ROUND(AVG(cal.puntualidad), 2) as promedio_puntualidad,
        ROUND(AVG(cal.trato_conductor), 2) as promedio_trato,
        ROUND(AVG(cal.estado_vehiculo), 2) as promedio_vehiculo,
        cond.total_servicios as servicios_totales
        FROM conductores cond
        INNER JOIN usuarios u ON cond.usuario_id = u.id
        LEFT JOIN calificaciones cal ON cal.conductor_id = cond.id $where_fecha
        WHERE u.estado = 'activo'
        GROUP BY cond.id
        HAVING total_calificaciones > 0
        ORDER BY promedio_general DESC, total_calificaciones DESC";

$conductores = [];
$result = $conn->query($sql);
if ($result) {
    while($row = $result->fetch_assoc()) {
        $conductores[] = $row;
    }
}

// Últimas calificaciones
$sql_recientes = "SELECT cal.*, 
                  CONCAT(uc.nombre, ' ', uc.apellido) as cliente_nombre,
                  CONCAT(ucond.nombre, ' ', ucond.apellido) as conductor_nombre,
                  r.origen, r.destino
                  FROM calificaciones cal
                  INNER JOIN reservas r ON cal.reserva_id = r.id
                  INNER JOIN clientes c ON cal.cliente_id = c.id
                  INNER JOIN usuarios uc ON c.usuario_id = uc.id
                  INNER JOIN conductores cond ON cal.conductor_id = cond.id
                  INNER JOIN usuarios ucond ON cond.usuario_id = ucond.id
                  ORDER BY cal.fecha_calificacion DESC
                  LIMIT 10";

$calificaciones_recientes = [];
$result = $conn->query($sql_recientes);
if ($result) {
    while($row = $result->fetch_assoc()) {
        $calificaciones_recientes[] = $row;
    }
}

// Estadísticas generales
$stats = $conn->query("SELECT 
    COUNT(*) as total_calificaciones,
    ROUND(AVG(calificacion_general), 2) as promedio_sistema,
    ROUND(AVG(puntualidad), 2) as promedio_puntualidad,
    ROUND(AVG(trato_conductor), 2) as promedio_trato,
    ROUND(AVG(estado_vehiculo), 2) as promedio_vehiculo
    FROM calificaciones
    WHERE 1=1 $where_fecha")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Ranking de Conductores</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/styles.css">
    <style>
        .star-display{color:#ffc107;font-size:1.2rem}
        .rank-badge{width:50px;height:50px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:bold;font-size:1.2rem}
        .rank-1{background:linear-gradient(135deg,#FFD700,#FFA500)}
        .rank-2{background:linear-gradient(135deg,#C0C0C0,#808080)}
        .rank-3{background:linear-gradient(135deg,#CD7F32,#8B4513)}
        .rank-other{background:#e9ecef;color:#666}
        .conductor-card{transition:transform 0.2s;border-left:4px solid transparent}
        .conductor-card:hover{transform:translateY(-5px);box-shadow:0 5px 20px rgba(0,0,0,0.1)}
        .conductor-card.top-1{border-left-color:#FFD700}
        .conductor-card.top-2{border-left-color:#C0C0C0}
        .conductor-card.top-3{border-left-color:#CD7F32}
    </style>
</head>
<body>
    <?php include 'includes/menu.php'; ?>
    
    <div class="main-content">
        <div class="top-navbar">
            <button class="btn-toggle-sidebar" id="toggleSidebar"><i class="bi bi-list"></i></button>
            <div class="navbar-title"><h4><i class="bi bi-trophy me-2"></i>Ranking de Conductores</h4></div>
        </div>
        
        <div class="content-wrapper">
            <!-- Filtros -->
            <div class="card mb-3">
                <div class="card-body">
                    <form method="GET" class="row g-2">
                        <div class="col-md-3">
                            <select name="periodo" class="form-select form-select-sm" onchange="toggleFechas(this)">
                                <option value="todo" <?php echo $periodo=='todo'?'selected':''; ?>>Todo el tiempo</option>
                                <option value="mes" <?php echo $periodo=='mes'?'selected':''; ?>>Último mes</option>
                                <option value="semana" <?php echo $periodo=='semana'?'selected':''; ?>>Última semana</option>
                                <option value="personalizado" <?php echo $periodo=='personalizado'?'selected':''; ?>>Personalizado</option>
                            </select>
                        </div>
                        <div class="col-md-3" id="fecha_inicio_group" style="display:<?php echo $periodo=='personalizado'?'block':'none'; ?>">
                            <input type="date" name="fecha_inicio" class="form-control form-control-sm" value="<?php echo $fecha_inicio; ?>">
                        </div>
                        <div class="col-md-3" id="fecha_fin_group" style="display:<?php echo $periodo=='personalizado'?'block':'none'; ?>">
                            <input type="date" name="fecha_fin" class="form-control form-control-sm" value="<?php echo $fecha_fin; ?>">
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary btn-sm w-100"><i class="bi bi-search"></i> Filtrar</button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Estadísticas Generales -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card bg-primary text-white">
                        <div class="card-body">
                            <h6>Total Calificaciones</h6>
                            <h3><?php echo $stats['total_calificaciones']; ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <h6>Promedio General</h6>
                            <h3><?php echo $stats['promedio_sistema']; ?> <i class="bi bi-star-fill"></i></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card">
                        <div class="card-body text-center">
                            <small>Puntualidad</small>
                            <h4><?php echo $stats['promedio_puntualidad']; ?> ⭐</h4>
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card">
                        <div class="card-body text-center">
                            <small>Trato</small>
                            <h4><?php echo $stats['promedio_trato']; ?> ⭐</h4>
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card">
                        <div class="card-body text-center">
                            <small>Vehículo</small>
                            <h4><?php echo $stats['promedio_vehiculo']; ?> ⭐</h4>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Ranking -->
            <div class="card mb-4">
                <div class="card-header bg-light">
                    <h5 class="mb-0"><i class="bi bi-trophy-fill text-warning me-2"></i>Top Conductores</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <?php foreach($conductores as $i => $c): ?>
                        <div class="col-md-6 mb-3">
                            <div class="card conductor-card <?php echo $i<3?'top-'.($i+1):''; ?>">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-auto">
                                            <div class="rank-badge <?php echo $i<3?'rank-'.($i+1):'rank-other'; ?>">
                                                #<?php echo $i+1; ?>
                                            </div>
                                        </div>
                                        <div class="col">
                                            <h5 class="mb-1"><?php echo $c['nombre_conductor']; ?></h5>
                                            <div class="star-display mb-2">
                                                <?php
                                                $stars = round($c['promedio_general']);
                                                for($s=1; $s<=5; $s++) {
                                                    echo $s <= $stars ? '⭐' : '☆';
                                                }
                                                ?>
                                                <span class="ms-2 text-dark"><?php echo $c['promedio_general']; ?></span>
                                            </div>
                                            <div class="row text-center small">
                                                <div class="col-4">
                                                    <strong><?php echo $c['promedio_puntualidad']; ?></strong><br>
                                                    <small class="text-muted">Puntualidad</small>
                                                </div>
                                                <div class="col-4">
                                                    <strong><?php echo $c['promedio_trato']; ?></strong><br>
                                                    <small class="text-muted">Trato</small>
                                                </div>
                                                <div class="col-4">
                                                    <strong><?php echo $c['promedio_vehiculo']; ?></strong><br>
                                                    <small class="text-muted">Vehículo</small>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-auto text-end">
                                            <div class="badge bg-info"><?php echo $c['total_calificaciones']; ?> calificaciones</div><br>
                                            <small class="text-muted"><?php echo $c['servicios_totales']; ?> servicios</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        
                        <?php if(empty($conductores)): ?>
                        <div class="col-12 text-center py-5">
                            <i class="bi bi-inbox display-1 text-muted"></i>
                            <p class="text-muted mt-3">No hay calificaciones en este período</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Últimas Calificaciones -->
            <div class="card">
                <div class="card-header bg-light">
                    <h5 class="mb-0"><i class="bi bi-clock-history me-2"></i>Últimas Calificaciones</h5>
                </div>
                <div class="card-body">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Cliente</th>
                                <th>Conductor</th>
                                <th>Ruta</th>
                                <th>Calificación</th>
                                <th>Comentario</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($calificaciones_recientes as $cal): ?>
                            <tr>
                                <td><?php echo date('d/m/Y', strtotime($cal['fecha_calificacion'])); ?></td>
                                <td><?php echo $cal['cliente_nombre']; ?></td>
                                <td><?php echo $cal['conductor_nombre']; ?></td>
                                <td><small><?php echo substr($cal['origen'],0,20); ?>... → <?php echo substr($cal['destino'],0,20); ?>...</small></td>
                                <td>
                                    <span class="badge bg-warning text-dark">
                                        <?php echo $cal['calificacion_general']; ?> ⭐
                                    </span>
                                </td>
                                <td><small><?php echo $cal['comentarios'] ? substr($cal['comentarios'],0,50).'...' : '-'; ?></small></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/scripts.js"></script>
    <script>
    function toggleFechas(select) {
        const show = select.value === 'personalizado';
        document.getElementById('fecha_inicio_group').style.display = show ? 'block' : 'none';
        document.getElementById('fecha_fin_group').style.display = show ? 'block' : 'none';
    }
    </script>
</body>
</html>
