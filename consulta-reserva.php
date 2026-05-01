<?php
session_start();
require_once 'config/database.php';

$reservas = [];
$cliente_info = null;
$error = '';
$busqueda_realizada = false;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $busqueda = limpiar_dato($_POST['busqueda']);
    
    if (empty($busqueda)) {
        $error = "Ingresa tu cédula, email o teléfono";
    } else {
        $busqueda_realizada = true;
        
        // Buscar cliente por email, teléfono o cédula
        $sql = "SELECT c.id, CONCAT(u.nombre, ' ', u.apellido) as nombre_completo, u.email, u.telefono, c.empresa
                FROM clientes c
                INNER JOIN usuarios u ON c.usuario_id = u.id
                WHERE u.email LIKE '%$busqueda%' 
                OR u.telefono LIKE '%$busqueda%'
                OR u.nombre LIKE '%$busqueda%'
                OR u.apellido LIKE '%$busqueda%'
                LIMIT 1";
        
        $result = $conn->query($sql);
        
        if ($result && $result->num_rows > 0) {
            $cliente_info = $result->fetch_assoc();
            
            // Obtener todas las reservas del cliente
            $sql = "SELECT r.*, 
                    CONCAT(uc.nombre, ' ', uc.apellido) as conductor_nombre,
                    v.placa, v.marca, v.modelo,
                    (SELECT COALESCE(SUM(monto), 0) FROM pagos_clientes WHERE reserva_id = r.id) as pagado
                    FROM reservas r
                    LEFT JOIN conductores cond ON r.conductor_id = cond.id
                    LEFT JOIN usuarios uc ON cond.usuario_id = uc.id
                    LEFT JOIN vehiculos v ON r.vehiculo_id = v.id
                    WHERE r.cliente_id = {$cliente_info['id']}
                    ORDER BY r.fecha_servicio DESC";
            
            $result = $conn->query($sql);
            
            if ($result) {
                while($row = $result->fetch_assoc()) {
                    $reservas[] = $row;
                }
            }
        } else {
            $error = "No se encontraron reservas con esa información";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consulta tu Reserva - Transporte VIP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            background: #1E2A44;
            min-height: 100vh;
            padding: 40px 0;
        }
        .hero {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            padding: 40px 0;
            color: white;
            text-align: center;
            margin-bottom: 30px;
            border-radius: 15px;
        }
        button.btn.btn-primary.btn-lg.w-100 {
            background: #D4AF37;
            border: 0;
        }
        a.btn.btn-success.btn-lg {
            background: #D4AF37;
            border: 0;
        }
        .search-card {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            margin-bottom: 30px;
        }
        .reserva-card {
            border-left: 4px solid #667eea;
            margin-bottom: 20px;
            transition: transform 0.2s;
        }
        .reserva-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        .badge-estado {
            padding: 8px 15px;
            border-radius: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="hero">
            <h1><i class="bi bi-car-front-fill me-3"></i>Transporte VIP</h1>
            <p class="lead mb-0">Consulta el estado de tus reservas</p>
        </div>
        
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <!-- Formulario de Búsqueda -->
                <div class="search-card">
                    <h3 class="text-center mb-4">
                        <i class="bi bi-search me-2"></i>Buscar Mis Reservas
                    </h3>
                    
                    <form method="POST">
                        <div class="row g-3">
                            <div class="col-md-9">
                                <label class="form-label">Ingresa tu Cédula, Email o Teléfono</label>
                                <input type="text" 
                                       class="form-control form-control-lg" 
                                       name="busqueda" 
                                       placeholder="Ejemplo: 12345678, correo@ejemplo.com, +34 600000000"
                                       value="<?php echo isset($_POST['busqueda']) ? htmlspecialchars($_POST['busqueda']) : ''; ?>"
                                       required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">&nbsp;</label>
                                <button type="submit" class="btn btn-primary btn-lg w-100">
                                    <i class="bi bi-search me-2"></i>Buscar
                                </button>
                            </div>
                        </div>
                    </form>
                    
                    <?php if($error): ?>
                        <div class="alert alert-warning mt-3">
                            <i class="bi bi-exclamation-triangle me-2"></i><?php echo $error; ?>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Información del Cliente -->
                <?php if($cliente_info): ?>
                <div class="card mb-3">
                    <div class="card-body bg-light">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h5 class="mb-1">
                                    <i class="bi bi-person-circle me-2"></i>
                                    <?php echo $cliente_info['nombre_completo']; ?>
                                </h5>
                                <p class="mb-0 text-muted">
                                    <i class="bi bi-envelope me-2"></i><?php echo $cliente_info['email']; ?>
                                    <?php if($cliente_info['telefono']): ?>
                                        <span class="ms-3"><i class="bi bi-telephone me-2"></i><?php echo $cliente_info['telefono']; ?></span>
                                    <?php endif; ?>
                                    <?php if($cliente_info['empresa']): ?>
                                        <span class="ms-3"><i class="bi bi-building me-2"></i><?php echo $cliente_info['empresa']; ?></span>
                                    <?php endif; ?>
                                </p>
                            </div>
                            <div class="col-md-4 text-end">
                                <h4 class="mb-0"><?php echo count($reservas); ?> Reservas</h4>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Listado de Reservas -->
                <?php if(count($reservas) > 0): ?>
                    <?php foreach($reservas as $r): ?>
                    <div class="card reserva-card">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-8">
                                    <h5>
                                        Reserva #<?php echo str_pad($r['id'], 6, '0', STR_PAD_LEFT); ?>
                                        <span class="badge bg-<?php 
                                            echo $r['estado']=='completada'?'success':
                                                ($r['estado']=='confirmada'?'info':
                                                ($r['estado']=='cancelada'?'danger':'warning')); 
                                        ?> badge-estado ms-2">
                                            <?php echo ucfirst($r['estado']); ?>
                                        </span>
                                    </h5>
                                    
                                    <div class="row mt-3">
                                        <div class="col-md-6">
                                            <p class="mb-2">
                                                <i class="bi bi-calendar-event text-primary me-2"></i>
                                                <strong>Fecha:</strong> 
                                                <?php echo date('d/m/Y H:i', strtotime($r['fecha_servicio'])); ?>
                                            </p>
                                            <p class="mb-2">
                                                <i class="bi bi-geo-alt text-danger me-2"></i>
                                                <strong>Origen:</strong> <?php echo $r['origen']; ?>
                                            </p>
                                            <p class="mb-2">
                                                <i class="bi bi-geo-alt-fill text-success me-2"></i>
                                                <strong>Destino:</strong> <?php echo $r['destino']; ?>
                                            </p>
                                        </div>
                                        <div class="col-md-6">
                                            <p class="mb-2">
                                                <i class="bi bi-car-front text-info me-2"></i>
                                                <strong>Tipo:</strong> <?php echo ucfirst(str_replace('_', ' ', $r['tipo_servicio'])); ?>
                                            </p>
                                            <?php if($r['conductor_nombre']): ?>
                                            <p class="mb-2">
                                                <i class="bi bi-person-badge text-secondary me-2"></i>
                                                <strong>Conductor:</strong> <?php echo $r['conductor_nombre']; ?>
                                            </p>
                                            <?php endif; ?>
                                            <?php if($r['placa']): ?>
                                            <p class="mb-2">
                                                <i class="bi bi-car-front-fill text-dark me-2"></i>
                                                <strong>Vehículo:</strong> <?php echo $r['placa'] . ' - ' . $r['marca'] . ' ' . $r['modelo']; ?>
                                            </p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <?php if($r['observaciones']): ?>
                                    <div class="alert alert-info mt-2 mb-0">
                                        <small><i class="bi bi-info-circle me-2"></i><?php echo $r['observaciones']; ?></small>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="col-md-4 border-start">
                                    <h6 class="text-muted mb-3">Información de Pago</h6>
                                    
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between">
                                            <span>Valor Total:</span>
                                            <strong class="text-primary">$<?php echo number_format($r['valor_total'], 0); ?></strong>
                                        </div>
                                        <div class="d-flex justify-content-between">
                                            <span>Pagado:</span>
                                            <strong class="text-success">$<?php echo number_format($r['pagado'], 0); ?></strong>
                                        </div>
                                        <div class="d-flex justify-content-between border-top pt-2">
                                            <span>Pendiente:</span>
                                            <strong class="text-danger">$<?php echo number_format($r['valor_total'] - $r['pagado'], 0); ?></strong>
                                        </div>
                                    </div>
                                    
                                    <span class="badge bg-<?php 
                                        echo $r['estado_pago']=='pagado'?'success':
                                            ($r['estado_pago']=='parcial'?'warning':'danger'); 
                                    ?> w-100 py-2">
                                        <?php echo ucfirst($r['estado_pago']); ?>
                                    </span>
                                    
                                    <?php if($r['metodo_pago'] != 'pendiente'): ?>
                                    <small class="text-muted d-block mt-2">
                                        Método: <?php echo ucfirst($r['metodo_pago']); ?>
                                    </small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php elseif($busqueda_realizada && !$error): ?>
                    <div class="card">
                        <div class="card-body text-center py-5">
                            <i class="bi bi-inbox display-1 text-muted"></i>
                            <p class="text-muted mt-3">No tienes reservas registradas</p>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- Botón para hacer nueva reserva -->
                <?php if($busqueda_realizada): ?>
                <div class="text-center mt-4">
                    <a href="reserva-publica.php" class="btn btn-success btn-lg">
                        <i class="bi bi-plus-circle me-2"></i>Hacer Nueva Reserva
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>