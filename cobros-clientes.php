<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once 'config/database.php';
require_once 'funciones_trazabilidad.php';

verificar_sesion();
verificar_rol(['administrador', 'secretaria']);

$mensaje = $_SESSION['mensaje'] ?? '';
unset($_SESSION['mensaje']);

// ELIMINACIÓN MASIVA
if (isset($_POST['eliminar_masivo']) && isset($_POST['clientes_seleccionados'])) {
    $ids = $_POST['clientes_seleccionados'];
    $eliminados = 0;
    
    foreach ($ids as $id) {
        $id = (int)$id;
        
        $sql = "SELECT usuario_id FROM clientes WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->bind_result($usuario_id);
        
        if ($stmt->fetch()) {
            $stmt->close();
            
            // Eliminar saldo
            $sql_saldo = "DELETE FROM saldos_clientes WHERE cliente_id = ?";
            $stmt_saldo = $conn->prepare($sql_saldo);
            $stmt_saldo->bind_param("i", $id);
            $stmt_saldo->execute();
            $stmt_saldo->close();
            
            // Eliminar reservas
            $sql_reservas = "DELETE FROM reservas WHERE cliente_id = ?";
            $stmt_reservas = $conn->prepare($sql_reservas);
            $stmt_reservas->bind_param("i", $id);
            $stmt_reservas->execute();
            $stmt_reservas->close();
            
            // Eliminar usuario
            $sql_delete = "DELETE FROM usuarios WHERE id = ?";
            $stmt_delete = $conn->prepare($sql_delete);
            $stmt_delete->bind_param("i", $usuario_id);
            
            if ($stmt_delete->execute()) {
                $eliminados++;
            }
            $stmt_delete->close();
        } else {
            $stmt->close();
        }
    }
    
    $_SESSION['mensaje'] = "$eliminados cliente(s) eliminado(s) correctamente";
    header("Location: cobros-clientes.php");
    exit();
}

// Obtener todos los clientes con sus saldos
$sql = "SELECT cl.id as cliente_id, 
        CONCAT(u.nombre, ' ', u.apellido) as cliente_nombre,
        cl.empresa,
        u.telefono, u.email,
        COALESCE(sc.total_servicios, 0) as total_servicios,
        COALESCE(sc.total_pagado, 0) as total_pagado,
        COALESCE(sc.saldo_pendiente, 0) as saldo_pendiente
        FROM clientes cl
        INNER JOIN usuarios u ON cl.usuario_id = u.id
        LEFT JOIN saldos_clientes sc ON cl.id = sc.cliente_id
        WHERE u.estado = 'activo'
        ORDER BY sc.saldo_pendiente DESC";

$result = $conn->query($sql);

if (!$result) {
    die("Error en consulta: " . $conn->error);
}

$clientes = [];
$total_general_servicios = 0;
$total_general_pagado = 0;
$total_general_pendiente = 0;

while ($row = $result->fetch_assoc()) {
    $clientes[] = $row;
    $total_general_servicios += $row['total_servicios'];
    $total_general_pagado += $row['total_pagado'];
    $total_general_pendiente += $row['saldo_pendiente'];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Cobros a Clientes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/styles.css">
    <style>
        .btn-eliminar-masivo {
            display: none;
        }
        .btn-eliminar-masivo.show {
            display: inline-block;
        }
    </style>
</head>
<body>
    <?php include 'includes/menu.php'; ?>
    
    <div class="main-content">
        <div class="top-navbar">
            <button class="btn-toggle-sidebar" id="toggleSidebar"><i class="bi bi-list"></i></button>
            <div class="navbar-title">
                <h4>Cuentas por Cobrar - Clientes</h4>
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
                <div class="col-md-4">
                    <div class="card border-left-primary">
                        <div class="card-body">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Servicios</div>
                            <div class="h5 mb-0 font-weight-bold">$<?php echo number_format($total_general_servicios, 0); ?></div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card border-left-success">
                        <div class="card-body">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Total Cobrado</div>
                            <div class="h5 mb-0 font-weight-bold">$<?php echo number_format($total_general_pagado, 0); ?></div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card border-left-warning">
                        <div class="card-body">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Saldo Pendiente</div>
                            <div class="h5 mb-0 font-weight-bold text-warning">$<?php echo number_format($total_general_pendiente, 0); ?></div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Tabla de Clientes -->
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Saldos por Cliente</h5>
                    <button type="button" class="btn btn-danger btn-eliminar-masivo" id="btnEliminarMasivo">
                        <i class="bi bi-trash me-2"></i>Eliminar Seleccionados (<span id="contadorSeleccionados">0</span>)
                    </button>
                </div>
                <div class="card-body">
                    <form method="POST" id="formEliminarMasivo">
                        <input type="hidden" name="eliminar_masivo" value="1">
                        
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th style="width: 40px;">
                                            <input type="checkbox" class="form-check-input" id="selectAll">
                                        </th>
                                        <th>Cliente / Empresa</th>
                                        <th>Contacto</th>
                                        <th class="text-end">Total Servicios</th>
                                        <th class="text-end">Pagado</th>
                                        <th class="text-end">Saldo Pendiente</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($clientes as $c): ?>
                                    <tr>
                                        <td>
                                            <input type="checkbox" class="form-check-input cliente-checkbox" 
                                                   name="clientes_seleccionados[]" value="<?php echo $c['cliente_id']; ?>">
                                        </td>
                                        <td>
                                            <strong><?php echo $c['cliente_nombre']; ?></strong>
                                            <?php if($c['empresa']): ?>
                                                <br><small class="text-muted"><?php echo $c['empresa']; ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <small><?php echo $c['telefono']; ?></small><br>
                                            <small class="text-muted"><?php echo $c['email']; ?></small>
                                        </td>
                                        <td class="text-end">$<?php echo number_format($c['total_servicios'], 0); ?></td>
                                        <td class="text-end text-success">$<?php echo number_format($c['total_pagado'], 0); ?></td>
                                        <td class="text-end">
                                            <strong class="<?php echo $c['saldo_pendiente'] > 0 ? 'text-warning' : 'text-success'; ?>">
                                                $<?php echo number_format($c['saldo_pendiente'], 0); ?>
                                            </strong>
                                        </td>
                                        <td>
                                            <a href="detalle-cuenta-cliente.php?id=<?php echo $c['cliente_id']; ?>" 
                                               class="btn btn-sm btn-info" title="Ver detalle">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <?php if($c['saldo_pendiente'] > 0): ?>
                                            <button type="button" class="btn btn-sm btn-success" 
                                                    onclick="registrarCobro(<?php echo $c['cliente_id']; ?>, '<?php echo addslashes($c['cliente_nombre']); ?>', <?php echo $c['saldo_pendiente']; ?>)"
                                                    title="Registrar cobro">
                                                <i class="bi bi-cash-coin"></i>
                                            </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal Registrar Cobro -->
    <div class="modal fade" id="modalCobro" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Registrar Cobro a Cliente</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="registrar-cobro-cliente.php">
                    <div class="modal-body">
                        <input type="hidden" name="cliente_id" id="cobro_cliente_id">
                        
                        <div class="mb-3">
                            <label class="form-label">Cliente:</label>
                            <input type="text" class="form-control" id="cobro_cliente_nombre" readonly>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Saldo Pendiente:</label>
                            <input type="text" class="form-control" id="cobro_saldo_pendiente" readonly>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Monto a Cobrar:</label>
                            <input type="number" class="form-control" name="monto" id="cobro_monto" 
                                   step="0.01" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Método de Cobro:</label>
                            <select class="form-select" name="metodo_cobro" required>
                                <option value="efectivo">Efectivo</option>
                                <option value="transferencia">Transferencia</option>
                                <option value="cheque">Cheque</option>
                                <option value="tarjeta">Tarjeta</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Fecha del Cobro:</label>
                            <input type="date" class="form-control" name="fecha_cobro" 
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
                            <i class="bi bi-check-circle me-2"></i>Registrar Cobro
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/scripts.js"></script>
    <script>
    // Selección múltiple
    const selectAll = document.getElementById('selectAll');
    const checkboxes = document.querySelectorAll('.cliente-checkbox');
    const btnEliminarMasivo = document.getElementById('btnEliminarMasivo');
    const contadorSeleccionados = document.getElementById('contadorSeleccionados');
    const formEliminarMasivo = document.getElementById('formEliminarMasivo');
    
    selectAll.addEventListener('change', function() {
        checkboxes.forEach(checkbox => {
            checkbox.checked = this.checked;
        });
        actualizarContador();
    });
    
    checkboxes.forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            if (!this.checked) {
                selectAll.checked = false;
            }
            if (document.querySelectorAll('.cliente-checkbox:checked').length === checkboxes.length) {
                selectAll.checked = true;
            }
            actualizarContador();
        });
    });
    
    function actualizarContador() {
        const seleccionados = document.querySelectorAll('.cliente-checkbox:checked').length;
        contadorSeleccionados.textContent = seleccionados;
        
        if (seleccionados > 0) {
            btnEliminarMasivo.classList.add('show');
        } else {
            btnEliminarMasivo.classList.remove('show');
        }
    }
    
    btnEliminarMasivo.addEventListener('click', function() {
        const seleccionados = document.querySelectorAll('.cliente-checkbox:checked').length;
        
        if (seleccionados === 0) {
            alert('Selecciona al menos un cliente');
            return;
        }
        
        if (confirm(`¿Eliminar ${seleccionados} cliente(s) y todos sus saldos/reservas?\n\nEsta acción no se puede deshacer.`)) {
            formEliminarMasivo.submit();
        }
    });
    
    function registrarCobro(cliente_id, cliente_nombre, saldo_pendiente) {
        document.getElementById('cobro_cliente_id').value = cliente_id;
        document.getElementById('cobro_cliente_nombre').value = cliente_nombre;
        document.getElementById('cobro_saldo_pendiente').value = '$' + saldo_pendiente.toLocaleString();
        document.getElementById('cobro_monto').value = saldo_pendiente;
        document.getElementById('cobro_monto').max = saldo_pendiente;
        
        var modal = new bootstrap.Modal(document.getElementById('modalCobro'));
        modal.show();
    }
    </script>
</body>
</html>