<?php
session_start();
require_once 'config/database.php';
require_once 'funciones_trazabilidad.php';

verificar_sesion();
verificar_rol(['administrador', 'secretaria']);

$mensaje = $_SESSION['mensaje'] ?? '';
unset($_SESSION['mensaje']);

// Obtener todos los conductores con sus saldos
$sql = "SELECT c.id as conductor_id, 
        CONCAT(u.nombre, ' ', u.apellido) as conductor_nombre,
        u.telefono, u.email,
        COALESCE(sc.total_servicios, 0) as total_servicios,
        COALESCE(sc.total_comisiones, 0) as total_comisiones,
        COALESCE(sc.total_pagado, 0) as total_pagado,
        COALESCE(sc.saldo_pendiente, 0) as saldo_pendiente
        FROM conductores c
        INNER JOIN usuarios u ON c.usuario_id = u.id
        LEFT JOIN saldos_conductores sc ON c.id = sc.conductor_id
        WHERE u.estado = 'activo'
        ORDER BY sc.saldo_pendiente DESC";

$result = $conn->query($sql);
$conductores = [];
$total_general_servicios = 0;
$total_general_comisiones = 0;
$total_general_pagado = 0;
$total_general_pendiente = 0;

while ($row = $result->fetch_assoc()) {
    $conductores[] = $row;
    $total_general_servicios += $row['total_servicios'];
    $total_general_comisiones += $row['total_comisiones'];
    $total_general_pagado += $row['total_pagado'];
    $total_general_pendiente += $row['saldo_pendiente'];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Pagos a Conductores</title>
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
                <h4>Cuentas por Pagar - Conductores</h4>
            </div>
        </div>
        
        <div class="content-wrapper">
            
            <?php if($mensaje): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="bi bi-check-circle me-2"></i><?php echo $mensaje; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <!-- Resumen General -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card border-left-primary">
                        <div class="card-body">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Servicios</div>
                            <div class="h5 mb-0 font-weight-bold">$<?php echo number_format($total_general_servicios, 0); ?></div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card border-left-warning">
                        <div class="card-body">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Total Comisiones</div>
                            <div class="h5 mb-0 font-weight-bold">$<?php echo number_format($total_general_comisiones, 0); ?></div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card border-left-success">
                        <div class="card-body">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Total Pagado</div>
                            <div class="h5 mb-0 font-weight-bold">$<?php echo number_format($total_general_pagado, 0); ?></div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card border-left-danger">
                        <div class="card-body">
                            <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">Saldo Pendiente</div>
                            <div class="h5 mb-0 font-weight-bold text-danger">$<?php echo number_format($total_general_pendiente, 0); ?></div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Tabla de Conductores -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Saldos por Conductor</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Conductor</th>
                                    <th>Contacto</th>
                                    <th class="text-end">Total Servicios</th>
                                    <th class="text-end">Comisiones</th>
                                    <th class="text-end">Pagado</th>
                                    <th class="text-end">Saldo Pendiente</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($conductores as $c): ?>
                                <tr>
                                    <td><strong><?php echo $c['conductor_nombre']; ?></strong></td>
                                    <td>
                                        <small><?php echo $c['telefono']; ?></small><br>
                                        <small class="text-muted"><?php echo $c['email']; ?></small>
                                    </td>
                                    <td class="text-end">$<?php echo number_format($c['total_servicios'], 0); ?></td>
                                    <td class="text-end text-warning">-$<?php echo number_format($c['total_comisiones'], 0); ?></td>
                                    <td class="text-end text-success">$<?php echo number_format($c['total_pagado'], 0); ?></td>
                                    <td class="text-end">
                                        <strong class="<?php echo $c['saldo_pendiente'] > 0 ? 'text-danger' : 'text-success'; ?>">
                                            $<?php echo number_format($c['saldo_pendiente'], 0); ?>
                                        </strong>
                                    </td>
                                    <td>
                                        <a href="detalle-cuenta-conductor.php?id=<?php echo $c['conductor_id']; ?>" 
                                           class="btn btn-sm btn-info" title="Ver detalle">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <?php if($c['saldo_pendiente'] > 0): ?>
                                        <button class="btn btn-sm btn-success" 
                                                onclick="registrarPago(<?php echo $c['conductor_id']; ?>, '<?php echo $c['conductor_nombre']; ?>', <?php echo $c['saldo_pendiente']; ?>)"
                                                title="Registrar pago">
                                            <i class="bi bi-cash"></i>
                                        </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal Registrar Pago -->
    <div class="modal fade" id="modalPago" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Registrar Pago a Conductor</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="registrar-pago-conductor.php">
                    <div class="modal-body">
                        <input type="hidden" name="conductor_id" id="pago_conductor_id">
                        
                        <div class="mb-3">
                            <label class="form-label">Conductor:</label>
                            <input type="text" class="form-control" id="pago_conductor_nombre" readonly>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Saldo Pendiente:</label>
                            <input type="text" class="form-control" id="pago_saldo_pendiente" readonly>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Monto a Pagar:</label>
                            <input type="number" class="form-control" name="monto" id="pago_monto" 
                                   step="0.01" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Método de Pago:</label>
                            <select class="form-select" name="metodo_pago" required>
                                <option value="efectivo">Efectivo</option>
                                <option value="transferencia">Transferencia</option>
                                <option value="cheque">Cheque</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Fecha del Pago:</label>
                            <input type="date" class="form-control" name="fecha_pago" 
                                   value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Observaciones:</label>
                            <textarea class="form-control" name="observaciones" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-success">
                            <i class="bi bi-check-circle me-2"></i>Registrar Pago
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/scripts.js"></script>
    <script>
    function registrarPago(conductor_id, conductor_nombre, saldo_pendiente) {
        document.getElementById('pago_conductor_id').value = conductor_id;
        document.getElementById('pago_conductor_nombre').value = conductor_nombre;
        document.getElementById('pago_saldo_pendiente').value = '$' + saldo_pendiente.toLocaleString();
        document.getElementById('pago_monto').value = saldo_pendiente;
        document.getElementById('pago_monto').max = saldo_pendiente;
        
        var modal = new bootstrap.Modal(document.getElementById('modalPago'));
        modal.show();
    }
    </script>
</body>
</html>