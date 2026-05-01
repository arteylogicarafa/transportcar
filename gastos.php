<?php
session_start();
require_once 'config/database.php';
verificar_sesion();

$mensaje = $_SESSION['mensaje'] ?? '';
unset($_SESSION['mensaje']);

// Filtros
$tipo = $_GET['tipo'] ?? '';
$vehiculo = isset($_GET['vehiculo']) ? intval($_GET['vehiculo']) : 0;
$conductor = isset($_GET['conductor']) ? intval($_GET['conductor']) : 0;
$fecha_inicio = $_GET['fecha_inicio'] ?? date('Y-m-01');
$fecha_fin = $_GET['fecha_fin'] ?? date('Y-m-d');

// Query con filtros
$where = ["DATE(g.fecha_gasto) BETWEEN '$fecha_inicio' AND '$fecha_fin'"];
if (!empty($tipo)) $where[] = "g.tipo_gasto = '$tipo'";
if ($vehiculo > 0) $where[] = "g.vehiculo_id = $vehiculo";
if ($conductor > 0) $where[] = "g.conductor_id = $conductor";

$sql = "SELECT g.*, v.placa, v.marca, v.modelo, CONCAT(uc.nombre, ' ', uc.apellido) as conductor_nombre
        FROM gastos g
        LEFT JOIN vehiculos v ON g.vehiculo_id = v.id
        LEFT JOIN conductores cond ON g.conductor_id = cond.id
        LEFT JOIN usuarios uc ON cond.usuario_id = uc.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY g.fecha_gasto DESC";

$gastos = [];
$result = $conn->query($sql);
if ($result) {
    while($row = $result->fetch_assoc()) {
        $gastos[] = $row;
    }
}

// Listas para filtros
$vehiculos = [];
$r = $conn->query("SELECT id, placa FROM vehiculos WHERE estado='activo' ORDER BY placa");
if ($r) {
    while($row = $r->fetch_assoc()) $vehiculos[] = $row;
}

$conductores = [];
$r = $conn->query("SELECT c.id, CONCAT(u.nombre, ' ', u.apellido) as nombre FROM conductores c INNER JOIN usuarios u ON c.usuario_id = u.id WHERE u.estado='activo' ORDER BY u.nombre");
if ($r) {
    while($row = $r->fetch_assoc()) $conductores[] = $row;
}

// Total
$total = 0;
foreach($gastos as $g) $total += $g['monto'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gastos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <?php include 'includes/menu.php'; ?>
    
    <div class="main-content">
        <div class="top-navbar">
            <button class="btn-toggle-sidebar" id="toggleSidebar"><i class="bi bi-list"></i></button>
            <div class="navbar-title"><h4><i class="bi bi-cash-coin me-2"></i>Gastos</h4></div>
            <div class="navbar-actions">
                <a href="gasto-form.php" class="btn btn-primary">
                    <i class="bi bi-plus-circle me-2"></i>Nuevo Gasto
                </a>
            </div>
        </div>
        
        <div class="content-wrapper">
            <?php if($mensaje): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <?php echo $mensaje; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <!-- Filtros -->
            <div class="card mb-3">
                <div class="card-body">
                    <form method="GET" class="row g-2">
                        <div class="col-md-2">
                            <label class="form-label small">Tipo</label>
                            <select name="tipo" class="form-select form-select-sm">
                                <option value="">Todos</option>
                                <option value="combustible" <?php echo $tipo=='combustible'?'selected':''; ?>>Combustible</option>
                                <option value="mantenimiento" <?php echo $tipo=='mantenimiento'?'selected':''; ?>>Mantenimiento</option>
                                <option value="reparacion" <?php echo $tipo=='reparacion'?'selected':''; ?>>Reparación</option>
                                <option value="seguro" <?php echo $tipo=='seguro'?'selected':''; ?>>Seguro</option>
                                <option value="impuesto" <?php echo $tipo=='impuesto'?'selected':''; ?>>Impuesto</option>
                                <option value="nomina" <?php echo $tipo=='nomina'?'selected':''; ?>>Nómina</option>
                                <option value="administrativo" <?php echo $tipo=='administrativo'?'selected':''; ?>>Administrativo</option>
                                <option value="otro" <?php echo $tipo=='otro'?'selected':''; ?>>Otro</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small">Vehículo</label>
                            <select name="vehiculo" class="form-select form-select-sm">
                                <option value="0">Todos</option>
                                <?php foreach($vehiculos as $v): ?>
                                <option value="<?php echo $v['id']; ?>" <?php echo $vehiculo==$v['id']?'selected':''; ?>>
                                    <?php echo $v['placa']; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small">Conductor</label>
                            <select name="conductor" class="form-select form-select-sm">
                                <option value="0">Todos</option>
                                <?php foreach($conductores as $c): ?>
                                <option value="<?php echo $c['id']; ?>" <?php echo $conductor==$c['id']?'selected':''; ?>>
                                    <?php echo $c['nombre']; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small">Desde</label>
                            <input type="date" name="fecha_inicio" class="form-control form-control-sm" value="<?php echo $fecha_inicio; ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small">Hasta</label>
                            <input type="date" name="fecha_fin" class="form-control form-control-sm" value="<?php echo $fecha_fin; ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small">&nbsp;</label>
                            <button type="submit" class="btn btn-primary btn-sm w-100">
                                <i class="bi bi-search"></i> Buscar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Total -->
            <div class="row mb-3">
                <div class="col-md-4">
                    <div class="card bg-danger text-white">
                        <div class="card-body">
                            <h3 class="mb-0">$<?php echo number_format($total, 0); ?></h3>
                            <small>Total Gastos (<?php echo count($gastos); ?>)</small>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Tabla -->
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-sm">
                            <thead class="table-light">
                                <tr>
                                    <th>Fecha</th>
                                    <th>Tipo</th>
                                    <th>Concepto</th>
                                    <th>Vehículo</th>
                                    <th>Conductor</th>
                                    <th>Monto</th>
                                    <th>Pago</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(count($gastos) > 0): ?>
                                    <?php foreach($gastos as $g): ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y', strtotime($g['fecha_gasto'])); ?></td>
                                        <td>
                                            <span class="badge bg-secondary">
                                                <?php echo ucfirst($g['tipo_gasto']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($g['concepto']); ?></td>
                                        <td>
                                            <?php if($g['placa']): ?>
                                                <?php echo $g['placa']; ?>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo $g['conductor_nombre'] ?: '-'; ?></td>
                                        <td><strong>$<?php echo number_format($g['monto'], 0); ?></strong></td>
                                        <td><?php echo ucfirst($g['metodo_pago']); ?></td>
                                        <td>
                                            <a href="gasto-form.php?id=<?php echo $g['id']; ?>" 
                                               class="btn btn-sm btn-outline-primary" title="Editar">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <a href="gasto-eliminar.php?id=<?php echo $g['id']; ?>" 
                                               class="btn btn-sm btn-outline-danger" 
                                               onclick="return confirm('¿Eliminar este gasto?')" title="Eliminar">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="8" class="text-center py-4">
                                            <i class="bi bi-inbox display-4 text-muted"></i>
                                            <p class="text-muted mt-2">No hay gastos registrados</p>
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