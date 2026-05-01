<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once 'config/database.php';
verificar_sesion();

// Filtros
$filtro_conductor = isset($_GET['conductor']) ? intval($_GET['conductor']) : 0;
$filtro_cliente = isset($_GET['cliente']) ? intval($_GET['cliente']) : 0;
$filtro_estado = isset($_GET['estado']) ? $_GET['estado'] : '';
$filtro_fecha_inicio = isset($_GET['fecha_inicio']) ? $_GET['fecha_inicio'] : date('Y-m-01');
$filtro_fecha_fin = isset($_GET['fecha_fin']) ? $_GET['fecha_fin'] : date('Y-m-d');

// Query principal
$sql = "SELECT r.*, 
        CONCAT(uc.nombre, ' ', uc.apellido) as cliente_nombre, c.empresa,
        CONCAT(ucond.nombre, ' ', ucond.apellido) as conductor_nombre,
        v.placa, v.marca, v.modelo
        FROM reservas r
        INNER JOIN clientes c ON r.cliente_id = c.id
        INNER JOIN usuarios uc ON c.usuario_id = uc.id
        LEFT JOIN conductores cond ON r.conductor_id = cond.id
        LEFT JOIN usuarios ucond ON cond.usuario_id = ucond.id
        LEFT JOIN vehiculos v ON r.vehiculo_id = v.id
        WHERE DATE(r.fecha_servicio) BETWEEN '$filtro_fecha_inicio' AND '$filtro_fecha_fin'";

if ($filtro_conductor > 0) $sql .= " AND r.conductor_id = $filtro_conductor";
if ($filtro_cliente > 0) $sql .= " AND r.cliente_id = $filtro_cliente";
if (!empty($filtro_estado)) $sql .= " AND r.estado = '" . $conn->real_escape_string($filtro_estado) . "'";

$sql .= " ORDER BY r.fecha_servicio DESC";

$resultado = $conn->query($sql);
$reservas = [];
while($row = $resultado->fetch_assoc()) $reservas[] = $row;

// Listas para filtros
$conductores = [];
$r1 = $conn->query("SELECT c.id, CONCAT(u.nombre, ' ', u.apellido) as nombre FROM conductores c INNER JOIN usuarios u ON c.usuario_id = u.id WHERE u.estado = 'activo' ORDER BY u.nombre");
while($row = $r1->fetch_assoc()) $conductores[] = $row;

$clientes = [];
$r2 = $conn->query("SELECT c.id, CONCAT(u.nombre, ' ', u.apellido) as nombre FROM clientes c INNER JOIN usuarios u ON c.usuario_id = u.id WHERE u.estado = 'activo' ORDER BY u.nombre");
while($row = $r2->fetch_assoc()) $clientes[] = $row;

// Totales
$total = count($reservas);
$ingresos = 0;
$pagado = 0;
foreach($reservas as $r) {
    $ingresos += $r['valor_total'];
    if($r['estado_pago'] == 'pagado') $pagado += $r['valor_total'];
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Reporte Reservas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <?php include 'includes/menu.php'; ?>
    
    <div class="main-content">
        <div class="top-navbar">
            <button class="btn-toggle-sidebar" id="toggleSidebar"><i class="bi bi-list"></i></button>
            <div class="navbar-title"><h4>Reporte de Reservas</h4></div>
        </div>
        
        <div class="content-wrapper">
            <div class="card mb-3">
                <div class="card-body">
                    <form method="GET" class="row g-2">
                        <div class="col-md-2">
                            <select name="conductor" class="form-select form-select-sm">
                                <option value="0">Todos Conductores</option>
                                <?php foreach($conductores as $c): ?>
                                <option value="<?php echo $c['id']; ?>" <?php echo $filtro_conductor==$c['id']?'selected':''; ?>><?php echo $c['nombre']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select name="cliente" class="form-select form-select-sm">
                                <option value="0">Todos Clientes</option>
                                <?php foreach($clientes as $c): ?>
                                <option value="<?php echo $c['id']; ?>" <?php echo $filtro_cliente==$c['id']?'selected':''; ?>><?php echo $c['nombre']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select name="estado" class="form-select form-select-sm">
                                <option value="">Todos Estados</option>
                                <option value="pendiente" <?php echo $filtro_estado=='pendiente'?'selected':''; ?>>Pendiente</option>
                                <option value="confirmada" <?php echo $filtro_estado=='confirmada'?'selected':''; ?>>Confirmada</option>
                                <option value="en_curso" <?php echo $filtro_estado=='en_curso'?'selected':''; ?>>En Curso</option>
                                <option value="completada" <?php echo $filtro_estado=='completada'?'selected':''; ?>>Completada</option>
                                <option value="cancelada" <?php echo $filtro_estado=='cancelada'?'selected':''; ?>>Cancelada</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <input type="date" name="fecha_inicio" class="form-control form-control-sm" value="<?php echo $filtro_fecha_inicio; ?>">
                        </div>
                        <div class="col-md-2">
                            <input type="date" name="fecha_fin" class="form-control form-control-sm" value="<?php echo $filtro_fecha_fin; ?>">
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary btn-sm w-100"><i class="bi bi-search"></i> Buscar</button>
                        </div>
                    </form>
                </div>
            </div>
            
            <div class="row mb-3">
                <div class="col-md-3"><div class="alert alert-primary mb-0"><strong><?php echo $total; ?></strong> Reservas</div></div>
                <div class="col-md-3"><div class="alert alert-success mb-0"><strong>$<?php echo number_format($ingresos,0); ?></strong> Total</div></div>
                <div class="col-md-3"><div class="alert alert-info mb-0"><strong>$<?php echo number_format($pagado,0); ?></strong> Pagado</div></div>
                <div class="col-md-3"><div class="alert alert-warning mb-0"><strong>$<?php echo number_format($ingresos-$pagado,0); ?></strong> Pendiente</div></div>
            </div>
            
            <div class="card">
                <div class="card-body">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Fecha</th>
                                <th>Cliente</th>
                                <th>Conductor</th>
                                <th>Vehículo</th>
                                <th>Ruta</th>
                                <th>Valor</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($reservas as $r): ?>
                            <tr>
                                <td><?php echo $r['id']; ?></td>
                                <td><?php echo date('d/m/Y', strtotime($r['fecha_servicio'])); ?></td>
                                <td><?php echo $r['cliente_nombre']; ?></td>
                                <td><?php echo $r['conductor_nombre']?:'-'; ?></td>
                                <td><?php echo $r['placa']?:'-'; ?></td>
                                <td><small><?php echo substr($r['origen'],0,30); ?> → <?php echo substr($r['destino'],0,30); ?></small></td>
                                <td>$<?php echo number_format($r['valor_total'],0); ?></td>
                                <td><span class="badge bg-<?php echo $r['estado']=='completada'?'success':($r['estado']=='cancelada'?'danger':'warning'); ?>"><?php echo $r['estado']; ?></span></td>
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
</body>
</html>