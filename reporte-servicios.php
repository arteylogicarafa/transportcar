<?php
session_start();
require_once 'config/database.php';
require_once 'funciones_trazabilidad.php';

verificar_sesion();
verificar_rol(['administrador', 'secretaria']);

// Filtros
$fecha_inicio = $_GET['fecha_inicio'] ?? date('Y-m-01');
$fecha_fin = $_GET['fecha_fin'] ?? date('Y-m-t');
$conductor_id = $_GET['conductor_id'] ?? '';
$cliente_id = $_GET['cliente_id'] ?? '';
$estado_pago = $_GET['estado_pago'] ?? '';

// Construir query
$where = ["fecha_servicio BETWEEN '$fecha_inicio' AND '$fecha_fin'"];
if ($conductor_id) $where[] = "conductor_id = $conductor_id";
if ($cliente_id) $where[] = "cliente_id = $cliente_id";
if ($estado_pago) $where[] = "estado_pago_conductor = '$estado_pago'";

$where_clause = implode(' AND ', $where);

$sql = "SELECT sr.*, 
        CONCAT(uc.nombre, ' ', uc.apellido) as conductor_nombre,
        CONCAT(ucl.nombre, ' ', ucl.apellido) as cliente_nombre
        FROM servicios_realizados sr
        LEFT JOIN conductores c ON sr.conductor_id = c.id
        LEFT JOIN usuarios uc ON c.usuario_id = uc.id
        INNER JOIN clientes cl ON sr.cliente_id = cl.id
        INNER JOIN usuarios ucl ON cl.usuario_id = ucl.id
        WHERE $where_clause
        ORDER BY sr.fecha_servicio DESC";

$result = $conn->query($sql);
$servicios = [];
$total_valor_cliente = 0;
$total_recargo = 0;
$total_valor_conductor = 0;
$total_comision = 0;
$total_ganancia = 0;

while ($row = $result->fetch_assoc()) {
    $servicios[] = $row;
    $total_valor_cliente += $row['valor_cliente'];
    $total_recargo += $row['recargo'];
    $total_valor_conductor += $row['valor_conductor'];
    $total_comision += $row['comision'];
    $total_ganancia += ($row['valor_cliente'] + $row['recargo'] - $row['valor_conductor']);
}

// Obtener conductores para filtro
$conductores = [];
$result = $conn->query("SELECT c.id, CONCAT(u.nombre, ' ', u.apellido) as nombre 
                        FROM conductores c INNER JOIN usuarios u ON c.usuario_id = u.id 
                        WHERE u.estado='activo' ORDER BY u.nombre");
while ($row = $result->fetch_assoc()) $conductores[] = $row;

// Obtener clientes para filtro
$clientes = [];
$result = $conn->query("SELECT c.id, CONCAT(u.nombre, ' ', u.apellido) as nombre 
                        FROM clientes c INNER JOIN usuarios u ON c.usuario_id = u.id 
                        WHERE u.estado='activo' ORDER BY u.nombre");
while ($row = $result->fetch_assoc()) $clientes[] = $row;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte de Servicios</title>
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
                <h4>Reporte de Servicios</h4>
            </div>
        </div>
        
        <div class="content-wrapper">
            
            <!-- Resumen -->
            <div class="row mb-4">
                <div class="col-md-2">
                    <div class="card border-left-primary">
                        <div class="card-body p-2">
                            <small class="text-muted">Total Servicios</small>
                            <h6 class="mb-0"><?php echo count($servicios); ?></h6>
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card border-left-success">
                        <div class="card-body p-2">
                            <small class="text-muted">Valor Cliente</small>
                            <h6 class="mb-0">$<?php echo number_format($total_valor_cliente, 0); ?></h6>
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card border-left-info">
                        <div class="card-body p-2">
                            <small class="text-muted">Recargos</small>
                            <h6 class="mb-0">$<?php echo number_format($total_recargo, 0); ?></h6>
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card border-left-warning">
                        <div class="card-body p-2">
                            <small class="text-muted">A Conductores</small>
                            <h6 class="mb-0">$<?php echo number_format($total_valor_conductor, 0); ?></h6>
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card border-left-danger">
                        <div class="card-body p-2">
                            <small class="text-muted">Comisiones</small>
                            <h6 class="mb-0">$<?php echo number_format($total_comision, 0); ?></h6>
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card border-left-success">
                        <div class="card-body p-2">
                            <small class="text-muted">Ganancia</small>
                            <h6 class="mb-0 text-success">$<?php echo number_format($total_ganancia, 0); ?></h6>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Filtros -->
            <div class="card mb-3">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-2">
                            <label class="form-label">Desde:</label>
                            <input type="date" class="form-control" name="fecha_inicio" value="<?php echo $fecha_inicio; ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Hasta:</label>
                            <input type="date" class="form-control" name="fecha_fin" value="<?php echo $fecha_fin; ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Conductor:</label>
                            <select class="form-select" name="conductor_id">
                                <option value="">Todos</option>
                                <?php foreach($conductores as $c): ?>
                                    <option value="<?php echo $c['id']; ?>" <?php echo $conductor_id==$c['id']?'selected':''; ?>>
                                        <?php echo $c['nombre']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Cliente:</label>
                            <select class="form-select" name="cliente_id">
                                <option value="">Todos</option>
                                <?php foreach($clientes as $c): ?>
                                    <option value="<?php echo $c['id']; ?>" <?php echo $cliente_id==$c['id']?'selected':''; ?>>
                                        <?php echo $c['nombre']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <button type="submit" class="btn btn-primary d-block w-100">
                                <i class="bi bi-search me-2"></i>Filtrar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Tabla -->
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Cliente</th>
                                    <th>Conductor</th>
                                    <th>Servicio</th>
                                    <th>Ruta</th>
                                    <th class="text-end">Val. Cliente</th>
                                    <th class="text-end">Recargo</th>
                                    <th class="text-end">Val. Conductor</th>
                                    <th class="text-end">Comisión</th>
                                    <th class="text-end">Ganancia</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($servicios as $s): ?>
                                <tr>
                                    <td><?php echo date('d/m H:i', strtotime($s['fecha_servicio'])); ?></td>
                                    <td><small><?php echo $s['cliente_nombre']; ?></small></td>
                                    <td><small><?php echo $s['conductor_nombre'] ?? 'Sin asignar'; ?></small></td>
                                    <td><span class="badge bg-primary"><?php echo strtoupper($s['tipo_servicio']); ?></span></td>
                                    <td><small><?php echo substr($s['origen'], 0, 20); ?> → <?php echo substr($s['destino'], 0, 20); ?></small></td>
                                    <td class="text-end">$<?php echo number_format($s['valor_cliente'], 0); ?></td>
                                    <td class="text-end"><?php echo $s['recargo'] > 0 ? '+$'.number_format($s['recargo'], 0) : '-'; ?></td>
                                    <td class="text-end">$<?php echo number_format($s['valor_conductor'], 0); ?></td>
                                    <td class="text-end text-danger">$<?php echo number_format($s['comision'], 0); ?></td>
                                    <td class="text-end text-success"><strong>$<?php echo number_format($s['valor_cliente'] + $s['recargo'] - $s['valor_conductor'], 0); ?></strong></td>
                                </tr>
                                <?php endforeach; ?>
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
