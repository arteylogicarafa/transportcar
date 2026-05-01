<?php
session_start();
require_once 'config/database.php';
verificar_sesion();

$mensaje = $_SESSION['mensaje'] ?? '';
unset($_SESSION['mensaje']);
$error = '';

// Registrar pago
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['registrar_pago'])) {
    $cliente_id = (int)$_POST['cliente_id'];
    $reserva_id = !empty($_POST['reserva_id']) ? (int)$_POST['reserva_id'] : 'NULL';
    $monto = (float)$_POST['monto'];
    $metodo_pago = limpiar_dato($_POST['metodo_pago']);
    $referencia = limpiar_dato($_POST['referencia'] ?? '');
    $concepto = limpiar_dato($_POST['concepto'] ?? '');
    $observaciones = limpiar_dato($_POST['observaciones'] ?? '');
    $recibo_numero = limpiar_dato($_POST['recibo_numero'] ?? '');
    $registrado_por = $_SESSION['usuario_id'];
    
    if (empty($cliente_id) || $monto <= 0) {
        $error = "Complete los campos obligatorios";
    } else {
        // Generar número de recibo automático si está vacío
        if (empty($recibo_numero)) {
            // Obtener el último número de recibo
            $r = $conn->query("SELECT MAX(CAST(SUBSTRING(recibo_numero, 5) AS UNSIGNED)) as ultimo FROM pagos_clientes WHERE recibo_numero LIKE 'REC-%'");
            $row = $r->fetch_assoc();
            $siguiente = ($row['ultimo'] ?? 0) + 1;
            $recibo_numero = 'REC-' . str_pad($siguiente, 6, '0', STR_PAD_LEFT);
        } else {
            // Verificar que no exista el número de recibo
            $r = $conn->query("SELECT id FROM pagos_clientes WHERE recibo_numero = '$recibo_numero'");
            if ($r && $r->num_rows > 0) {
                $error = "El número de recibo '$recibo_numero' ya está en uso. Se generará uno automático.";
                // Generar automáticamente
                $r = $conn->query("SELECT MAX(CAST(SUBSTRING(recibo_numero, 5) AS UNSIGNED)) as ultimo FROM pagos_clientes WHERE recibo_numero LIKE 'REC-%'");
                $row = $r->fetch_assoc();
                $siguiente = ($row['ultimo'] ?? 0) + 1;
                $recibo_numero = 'REC-' . str_pad($siguiente, 6, '0', STR_PAD_LEFT);
            }
        }
        
        if (!$error) {
            $sql = "INSERT INTO pagos_clientes (cliente_id, reserva_id, monto, metodo_pago, referencia, concepto, recibo_numero, registrado_por, observaciones) 
                    VALUES ($cliente_id, $reserva_id, $monto, '$metodo_pago', '$referencia', '$concepto', '$recibo_numero', $registrado_por, '$observaciones')";
            
            if ($conn->query($sql)) {
                // Actualizar estado de reserva si aplica
                if ($reserva_id != 'NULL') {
                    $r = $conn->query("SELECT valor_total FROM reservas WHERE id = $reserva_id");
                    $res = $r->fetch_assoc();
                    $valor_total = $res['valor_total'];
                    
                    $r = $conn->query("SELECT COALESCE(SUM(monto),0) as total FROM pagos_clientes WHERE reserva_id = $reserva_id");
                    $res = $r->fetch_assoc();
                    $total_pagado = $res['total'];
                    
                    $estado = $total_pagado >= $valor_total ? 'pagado' : ($total_pagado > 0 ? 'parcial' : 'pendiente');
                    $conn->query("UPDATE reservas SET estado_pago = '$estado' WHERE id = $reserva_id");
                }
                
                $_SESSION['mensaje'] = "Pago registrado correctamente. Recibo: $recibo_numero";
                header("Location: pagos-clientes.php");
                exit();
            } else {
                $error = "Error: " . $conn->error;
            }
        }
    }
}

// Filtros
$cliente_filtro = isset($_GET['cliente']) ? (int)$_GET['cliente'] : 0;
$fecha_inicio = $_GET['fecha_inicio'] ?? date('Y-m-01');
$fecha_fin = $_GET['fecha_fin'] ?? date('Y-m-d');

// Obtener pagos
$sql = "SELECT p.*, c.empresa, CONCAT(u.nombre, ' ', u.apellido) as cliente_nombre, r.id as reserva_numero
        FROM pagos_clientes p
        INNER JOIN clientes c ON p.cliente_id = c.id
        INNER JOIN usuarios u ON c.usuario_id = u.id
        LEFT JOIN reservas r ON p.reserva_id = r.id
        WHERE DATE(p.fecha_pago) BETWEEN '$fecha_inicio' AND '$fecha_fin'";

if ($cliente_filtro > 0) {
    $sql .= " AND p.cliente_id = $cliente_filtro";
}

$sql .= " ORDER BY p.fecha_pago DESC";

$pagos = [];
$result = $conn->query($sql);
if ($result) {
    while($row = $result->fetch_assoc()) {
        $pagos[] = $row;
    }
}

// Clientes
$clientes = [];
$r = $conn->query("SELECT c.id, CONCAT(u.nombre, ' ', u.apellido) as nombre, c.empresa 
                   FROM clientes c 
                   INNER JOIN usuarios u ON c.usuario_id = u.id 
                   WHERE u.estado = 'activo' 
                   ORDER BY u.nombre");
if ($r) {
    while($row = $r->fetch_assoc()) {
        $clientes[] = $row;
    }
}

// Generar sugerencia de número de recibo
$r = $conn->query("SELECT MAX(CAST(SUBSTRING(recibo_numero, 5) AS UNSIGNED)) as ultimo FROM pagos_clientes WHERE recibo_numero LIKE 'REC-%'");
$row = $r->fetch_assoc();
$siguiente_recibo = 'REC-' . str_pad(($row['ultimo'] ?? 0) + 1, 6, '0', STR_PAD_LEFT);

// Stats
$total = 0;
foreach($pagos as $p) $total += $p['monto'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Pagos Clientes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <?php include 'includes/menu.php'; ?>
    
    <div class="main-content">
        <div class="top-navbar">
            <button class="btn-toggle-sidebar" id="toggleSidebar"><i class="bi bi-list"></i></button>
            <div class="navbar-title"><h4>Pagos de Clientes</h4></div>
            <div class="navbar-actions">
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalPago">
                    <i class="bi bi-plus-circle me-2"></i>Registrar Pago
                </button>
            </div>
        </div>
        
        <div class="content-wrapper">
            <?php if($mensaje): ?><div class="alert alert-success alert-dismissible fade show"><?php echo $mensaje; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
            <?php if($error): ?><div class="alert alert-danger alert-dismissible fade show"><?php echo $error; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
            
            <!-- Filtros -->
            <div class="card mb-3">
                <div class="card-body">
                    <form method="GET" class="row g-2">
                        <div class="col-md-4">
                            <select name="cliente" class="form-select form-select-sm">
                                <option value="0">Todos los clientes</option>
                                <?php foreach($clientes as $c): ?>
                                <option value="<?php echo $c['id']; ?>" <?php echo $cliente_filtro==$c['id']?'selected':''; ?>>
                                    <?php echo $c['nombre']; ?> <?php echo $c['empresa']?' - '.$c['empresa']:''; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <input type="date" name="fecha_inicio" class="form-control form-control-sm" value="<?php echo $fecha_inicio; ?>">
                        </div>
                        <div class="col-md-3">
                            <input type="date" name="fecha_fin" class="form-control form-control-sm" value="<?php echo $fecha_fin; ?>">
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary btn-sm w-100"><i class="bi bi-search"></i> Buscar</button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Total -->
            <div class="alert alert-success mb-3">
                <h4 class="mb-0">Total Recaudado: $<?php echo number_format($total, 0); ?></h4>
                <small><?php echo count($pagos); ?> pagos</small>
            </div>
            
            <!-- Tabla -->
            <div class="card">
                <div class="card-body">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Cliente</th>
                                <th>Reserva</th>
                                <th>Concepto</th>
                                <th>Método</th>
                                <th>Monto</th>
                                <th>Recibo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($pagos as $p): ?>
                            <tr>
                                <td><?php echo date('d/m/Y', strtotime($p['fecha_pago'])); ?></td>
                                <td>
                                    <?php echo $p['cliente_nombre']; ?>
                                    <?php if($p['empresa']): ?><br><small class="text-muted"><?php echo $p['empresa']; ?></small><?php endif; ?>
                                </td>
                                <td>
                                    <?php if($p['reserva_id']): ?>
                                        #<?php echo str_pad($p['reserva_id'], 6, '0', STR_PAD_LEFT); ?>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $p['concepto'] ?: '-'; ?></td>
                                <td><?php echo ucfirst($p['metodo_pago']); ?></td>
                                <td><strong class="text-success">$<?php echo number_format($p['monto'], 0); ?></strong></td>
                                <td><span class="badge bg-secondary"><?php echo $p['recibo_numero']; ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal Pago -->
    <div class="modal fade" id="modalPago" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Registrar Pago</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label>Cliente *</label>
                                <select class="form-select" name="cliente_id" id="cliente_id" required>
                                    <option value="">Seleccione...</option>
                                    <?php foreach($clientes as $c): ?>
                                    <option value="<?php echo $c['id']; ?>">
                                        <?php echo $c['nombre']; ?> <?php echo $c['empresa']?' - '.$c['empresa']:''; ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label>Reserva (opcional)</label>
                                <select class="form-select" name="reserva_id" id="reserva_id">
                                    <option value="">Sin reserva</option>
                                </select>
                                <small id="info_reserva" class="text-muted"></small>
                            </div>
                            <div class="col-md-6">
                                <label>Monto *</label>
                                <input type="number" class="form-control" name="monto" id="monto" step="0.01" required>
                                <small class="text-muted">Se autocompletará con el saldo pendiente</small>
                            </div>
                            <div class="col-md-6">
                                <label>Método Pago *</label>
                                <select class="form-select" name="metodo_pago" required>
                                    <option value="efectivo">Efectivo</option>
                                    <option value="transferencia">Transferencia</option>
                                    <option value="tarjeta">Tarjeta</option>
                                    <option value="cheque">Cheque</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label>Referencia</label>
                                <input type="text" class="form-control" name="referencia">
                            </div>
                            <div class="col-md-6">
                                <label>Número Recibo</label>
                                <input type="text" class="form-control" name="recibo_numero" id="recibo_numero" 
                                       placeholder="Dejar vacío para generar automático">
                                <small class="text-muted">Sugerido: <?php echo $siguiente_recibo; ?></small>
                            </div>
                            <div class="col-12">
                                <label>Concepto</label>
                                <input type="text" class="form-control" name="concepto" id="concepto">
                            </div>
                            <div class="col-12">
                                <label>Observaciones</label>
                                <textarea class="form-control" name="observaciones" rows="2"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" name="registrar_pago" class="btn btn-primary">Registrar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/scripts.js"></script>
    <script>
    let reservasData = [];
    
    document.getElementById('cliente_id').addEventListener('change', function() {
        const clienteId = this.value;
        const reservaSelect = document.getElementById('reserva_id');
        const montoInput = document.getElementById('monto');
        const infoDiv = document.getElementById('info_reserva');
        
        if (!clienteId) {
            reservaSelect.innerHTML = '<option value="">Sin reserva</option>';
            montoInput.value = '';
            infoDiv.textContent = '';
            return;
        }
        
        reservaSelect.innerHTML = '<option value="">Cargando...</option>';
        
        fetch('ajax/get-reservas-cliente.php?cliente_id=' + clienteId)
            .then(r => r.json())
            .then(data => {
                reservasData = data;
                reservaSelect.innerHTML = '<option value="">Sin reserva</option>';
                
                data.forEach(r => {
                    const opt = document.createElement('option');
                    opt.value = r.id;
                    opt.setAttribute('data-pendiente', r.pendiente);
                    opt.setAttribute('data-total', r.valor_total);
                    opt.setAttribute('data-pagado', r.pagado);
                    opt.textContent = '#' + String(r.id).padStart(6,'0') + ' - ' + r.fecha + 
                                     ' - Total: $' + parseFloat(r.valor_total).toFixed(0) + 
                                     ' - Pendiente: $' + parseFloat(r.pendiente).toFixed(0);
                    reservaSelect.appendChild(opt);
                });
            })
            .catch(e => {
                console.error('Error:', e);
                reservaSelect.innerHTML = '<option value="">Error al cargar</option>';
            });
    });
    
    document.getElementById('reserva_id').addEventListener('change', function() {
        const selectedOption = this.options[this.selectedIndex];
        const montoInput = document.getElementById('monto');
        const conceptoInput = document.getElementById('concepto');
        const infoDiv = document.getElementById('info_reserva');
        
        if (selectedOption.value) {
            const pendiente = parseFloat(selectedOption.getAttribute('data-pendiente'));
            const total = parseFloat(selectedOption.getAttribute('data-total'));
            const pagado = parseFloat(selectedOption.getAttribute('data-pagado'));
            
            montoInput.value = pendiente.toFixed(2);
            conceptoInput.value = 'Pago reserva #' + String(selectedOption.value).padStart(6,'0');
            infoDiv.innerHTML = '<i class="bi bi-info-circle"></i> Total: $' + total.toFixed(0) + 
                               ' | Ya pagado: $' + pagado.toFixed(0) + 
                               ' | <strong>Pendiente: $' + pendiente.toFixed(0) + '</strong>';
        } else {
            montoInput.value = '';
            conceptoInput.value = '';
            infoDiv.textContent = '';
        }
    });
    </script>
</body>
</html>