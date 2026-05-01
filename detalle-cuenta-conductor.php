<?php
session_start();
require_once 'config/database.php';
require_once 'funciones_trazabilidad.php';

verificar_sesion();
verificar_rol(['administrador', 'secretaria']);

$conductor_id = (int)$_GET['id'];

// Obtener datos del conductor
$sql = "SELECT CONCAT(u.nombre, ' ', u.apellido) as nombre, u.telefono, u.email
        FROM conductores c INNER JOIN usuarios u ON c.usuario_id = u.id WHERE c.id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $conductor_id);
$stmt->execute();
$stmt->bind_result($nombre, $telefono, $email);
$stmt->fetch();
$stmt->close();

// Obtener saldo
$saldo = obtener_saldo_conductor($conductor_id, $conn);

// Filtros de fecha
$fecha_inicio = $_GET['fecha_inicio'] ?? '';
$fecha_fin = $_GET['fecha_fin'] ?? '';

// Obtener movimientos (libro mayor)
$sql = "SELECT * FROM cuentas_por_pagar_conductor WHERE conductor_id = ?";
if ($fecha_inicio && $fecha_fin) {
    $fecha_inicio_safe = $conn->real_escape_string($fecha_inicio);
    $fecha_fin_safe = $conn->real_escape_string($fecha_fin);
    $sql .= " AND DATE(fecha_movimiento) BETWEEN '$fecha_inicio_safe' AND '$fecha_fin_safe'";
}
$sql .= " ORDER BY fecha_movimiento DESC, id DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $conductor_id);
$stmt->execute();
$stmt->bind_result($id, $cond_id, $serv_id, $res_id, $tipo, $concepto, $debe, $haber, 
                   $saldo_ant, $saldo_nvo, $fecha_mov, $fecha_reg, $reg_por, $obs);

$movimientos = [];
while ($stmt->fetch()) {
    $movimientos[] = [
        'id' => $id,
        'tipo_movimiento' => $tipo,
        'concepto' => $concepto,
        'debe' => $debe,
        'haber' => $haber,
        'saldo_anterior' => $saldo_ant,
        'saldo_nuevo' => $saldo_nvo,
        'fecha_movimiento' => $fecha_mov
    ];
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Detalle Cuenta - <?php echo $nombre; ?></title>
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
                <h4>Cuenta Corriente - <?php echo $nombre; ?></h4>
            </div>
        </div>
        
        <div class="content-wrapper">
            
            <!-- Resumen -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card">
                        <div class="card-body">
                            <h6 class="text-muted">Total Servicios</h6>
                            <h4>$<?php echo number_format($saldo['total_servicios'], 0); ?></h4>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card">
                        <div class="card-body">
                            <h6 class="text-muted">Comisiones Descontadas</h6>
                            <h4 class="text-warning">-$<?php echo number_format($saldo['total_comisiones'], 0); ?></h4>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card">
                        <div class="card-body">
                            <h6 class="text-muted">Total Pagado</h6>
                            <h4 class="text-success">$<?php echo number_format($saldo['total_pagado'], 0); ?></h4>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card">
                        <div class="card-body">
                            <h6 class="text-muted">Saldo Pendiente</h6>
                            <h4 class="text-danger">$<?php echo number_format($saldo['saldo_pendiente'], 0); ?></h4>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Libro Mayor -->
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Libro Mayor - Movimientos de Cuenta</h5>
                    <a href="pagos-conductores.php" class="btn btn-sm btn-secondary">
                        <i class="bi bi-arrow-left me-2"></i>Volver
                    </a>
                </div>
                <div class="card-body">
                    <!-- Filtros -->
                    <form method="GET" class="row g-2 mb-4 align-items-end">
                        <input type="hidden" name="id" value="<?php echo $conductor_id; ?>">
                        <div class="col-md-3">
                            <label class="form-label small text-muted mb-1">Fecha Inicio</label>
                            <input type="date" class="form-control form-control-sm" name="fecha_inicio" id="fecha_inicio" value="<?php echo $fecha_inicio; ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small text-muted mb-1">Fecha Fin</label>
                            <input type="date" class="form-control form-control-sm" name="fecha_fin" id="fecha_fin" value="<?php echo $fecha_fin; ?>">
                        </div>
                        <div class="col-md-6 d-flex gap-2">
                            <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-funnel"></i> Filtrar</button>
                            <a href="?id=<?php echo $conductor_id; ?>" class="btn btn-outline-secondary btn-sm">Limpiar</a>
                            <button type="button" class="btn btn-success btn-sm ms-auto" onclick="setEstaSemana()"><i class="bi bi-calendar-week"></i> Esta Semana</button>
                        </div>
                    </form>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Tipo</th>
                                    <th>Concepto</th>
                                    <th class="text-end">Debe</th>
                                    <th class="text-end">Haber</th>
                                    <th class="text-end">Saldo</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($movimientos as $m): ?>
                                <tr>
                                    <td><?php echo date('d/m/Y H:i', strtotime($m['fecha_movimiento'])); ?></td>
                                    <td>
                                        <?php
                                        $badges = [
                                            'servicio' => 'primary',
                                            'comision' => 'warning',
                                            'pago' => 'success',
                                            'ajuste' => 'info'
                                        ];
                                        $badge_class = $badges[$m['tipo_movimiento']] ?? 'secondary';
                                        ?>
                                        <span class="badge bg-<?php echo $badge_class; ?>">
                                            <?php echo ucfirst($m['tipo_movimiento']); ?>
                                        </span>
                                    </td>
                                    <td><small><?php echo $m['concepto']; ?></small></td>
                                    <td class="text-end"><?php echo $m['debe'] > 0 ? '$'.number_format($m['debe'], 0) : '-'; ?></td>
                                    <td class="text-end"><?php echo $m['haber'] > 0 ? '$'.number_format($m['haber'], 0) : '-'; ?></td>
                                    <td class="text-end">
                                        <strong class="<?php echo $m['saldo_nuevo'] > 0 ? 'text-danger' : 'text-success'; ?>">
                                            $<?php echo number_format($m['saldo_nuevo'], 0); ?>
                                        </strong>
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
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/scripts.js"></script>
    <script>
    function setEstaSemana() {
        const hoy = new Date();
        const diaSemana = hoy.getDay() || 7; // Lunes = 1, Domingo = 7
        
        const fechaInicio = new Date(hoy);
        fechaInicio.setDate(hoy.getDate() - diaSemana + 1);
        
        const fechaFin = new Date(fechaInicio);
        fechaFin.setDate(fechaInicio.getDate() + 6);
        
        document.getElementById('fecha_inicio').value = fechaInicio.toISOString().split('T')[0];
        document.getElementById('fecha_fin').value = fechaFin.toISOString().split('T')[0];
        
        document.querySelector('form').submit();
    }
    </script>
</body>
</html>
