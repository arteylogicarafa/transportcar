<?php
session_start();
require_once 'config/database.php';
verificar_sesion();
verificar_rol(['administrador', 'secretaria']);

if (!isset($_GET['id'])) {
    header("Location: conductores.php");
    exit();
}

$id = (int)$_GET['id'];

// ============================================================================
// OBTENER DATOS DEL CONDUCTOR
// ============================================================================
$sql = "SELECT c.id, c.usuario_id, c.codigo_pais, c.ciudad, c.direccion, c.identificacion, c.tipo_identificacion,
        c.numero_licencia, c.tipo_licencia, c.fecha_vencimiento_licencia, c.estado_conductor,
        c.calificacion, c.total_servicios, c.fecha_ingreso, c.observaciones, c.foto_perfil, c.auto_registro,
        u.nombre, u.apellido, u.email, u.telefono, u.username, u.estado
        FROM conductores c 
        INNER JOIN usuarios u ON c.usuario_id = u.id 
        WHERE c.id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$stmt->bind_result(
    $c_id, $c_usuario_id, $c_codigo_pais, $c_ciudad, $c_direccion, $c_identificacion, $c_tipo_identificacion,
    $c_numero_licencia, $c_tipo_licencia, $c_fecha_vencimiento_licencia, $c_estado_conductor,
    $c_calificacion, $c_total_servicios, $c_fecha_ingreso, $c_observaciones, $c_foto_perfil, $c_auto_registro,
    $u_nombre, $u_apellido, $u_email, $u_telefono, $u_username, $u_estado
);

if (!$stmt->fetch()) {
    $stmt->close();
    header("Location: conductores.php");
    exit();
}

$conductor = [
    'id' => $c_id,
    'usuario_id' => $c_usuario_id,
    'codigo_pais' => $c_codigo_pais,
    'ciudad' => $c_ciudad,
    'direccion' => $c_direccion,
    'identificacion' => $c_identificacion,
    'tipo_identificacion' => $c_tipo_identificacion,
    'numero_licencia' => $c_numero_licencia,
    'tipo_licencia' => $c_tipo_licencia,
    'fecha_vencimiento_licencia' => $c_fecha_vencimiento_licencia,
    'estado_conductor' => $c_estado_conductor,
    'calificacion' => $c_calificacion,
    'total_servicios' => $c_total_servicios,
    'fecha_ingreso' => $c_fecha_ingreso,
    'observaciones' => $c_observaciones,
    'foto_perfil' => $c_foto_perfil,
    'auto_registro' => $c_auto_registro,
    'nombre' => $u_nombre,
    'apellido' => $u_apellido,
    'email' => $u_email,
    'telefono' => $u_telefono,
    'username' => $u_username,
    'estado' => $u_estado
];
$stmt->close();

// ============================================================================
// OBTENER VEHÍCULO PRINCIPAL (tabla vehiculos)
// ============================================================================
$vehiculo_principal = null;
$sql2 = "SELECT id, placa, marca, modelo, linea, anio, color, tipo_vehiculo, capacidad_pasajeros, 
         estado_vehiculo, kilometraje_actual, ciudad
         FROM vehiculos 
         WHERE conductor_id = ? AND estado_vehiculo = 'activo'
         LIMIT 1";
$stmt2 = $conn->prepare($sql2);
$stmt2->bind_param("i", $id);
$stmt2->execute();
$stmt2->bind_result($vp_id, $vp_placa, $vp_marca, $vp_modelo, $vp_linea, $vp_anio, $vp_color, 
                    $vp_tipo, $vp_capacidad, $vp_estado, $vp_km, $vp_ciudad);

if ($stmt2->fetch()) {
    $vehiculo_principal = [
        'id' => $vp_id,
        'placa' => $vp_placa,
        'marca' => $vp_marca,
        'modelo' => $vp_modelo,
        'linea' => $vp_linea,
        'anio' => $vp_anio,
        'color' => $vp_color,
        'tipo_vehiculo' => $vp_tipo,
        'capacidad_pasajeros' => $vp_capacidad,
        'estado_vehiculo' => $vp_estado,
        'kilometraje_actual' => $vp_km,
        'ciudad' => $vp_ciudad
    ];
}
$stmt2->close();

// ============================================================================
// OBTENER VEHÍCULOS SECUNDARIOS
// ============================================================================
$vehiculos_secundarios = [];
$sql3 = "SELECT id, placa, marca, linea, modelo, anio, color, tipo_vehiculo, ciudad 
         FROM vehiculos_secundarios 
         WHERE conductor_id = ? AND activo = 1 
         ORDER BY id";
$stmt3 = $conn->prepare($sql3);
$stmt3->bind_param("i", $id);
$stmt3->execute();
$stmt3->bind_result($vs_id, $vs_placa, $vs_marca, $vs_linea, $vs_modelo, $vs_anio, $vs_color, $vs_tipo, $vs_ciudad);

while ($stmt3->fetch()) {
    $vehiculos_secundarios[] = [
        'id' => $vs_id,
        'placa' => $vs_placa,
        'marca' => $vs_marca,
        'linea' => $vs_linea,
        'modelo' => $vs_modelo,
        'anio' => $vs_anio,
        'color' => $vs_color,
        'tipo_vehiculo' => $vs_tipo,
        'ciudad' => $vs_ciudad
    ];
}
$stmt3->close();

// ============================================================================
// OBTENER SERVICIOS RECIENTES
// ============================================================================
$servicios = [];
$sql4 = "SELECT r.id, r.fecha_servicio, r.origen, r.destino, r.valor_conductor, r.estado,
         cl.empresa, CONCAT(uc.nombre, ' ', uc.apellido) as cliente_nombre
         FROM reservas r
         LEFT JOIN clientes cl ON r.cliente_id = cl.id
         LEFT JOIN usuarios uc ON cl.usuario_id = uc.id
         WHERE r.conductor_id = ?
         ORDER BY r.fecha_servicio DESC
         LIMIT 10";
$stmt4 = $conn->prepare($sql4);
$stmt4->bind_param("i", $id);
$stmt4->execute();
$stmt4->bind_result($s_id, $s_fecha, $s_origen, $s_destino, $s_valor, $s_estado, $s_empresa, $s_cliente);

while ($stmt4->fetch()) {
    $servicios[] = [
        'id' => $s_id,
        'fecha_servicio' => $s_fecha,
        'origen' => $s_origen,
        'destino' => $s_destino,
        'valor_conductor' => $s_valor,
        'estado' => $s_estado,
        'empresa' => $s_empresa,
        'cliente_nombre' => $s_cliente
    ];
}
$stmt4->close();

// Badges
$badges_estado = [
    'disponible' => 'success',
    'ocupado' => 'warning',
    'descanso' => 'info',
    'inactivo' => 'secondary'
];
$badge_color = $badges_estado[$conductor['estado_conductor']] ?? 'secondary';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Detalle - <?php echo $conductor['nombre'] . ' ' . $conductor['apellido']; ?></title>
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
                <h4>Detalle del Conductor</h4>
            </div>
        </div>
        
        <div class="content-wrapper">
            
            <!-- ENCABEZADO -->
            <div class="card mb-3">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h3 class="mb-1">
                                <i class="bi bi-person-circle text-primary me-2"></i>
                                <?php echo $conductor['nombre'] . ' ' . $conductor['apellido']; ?>
                            </h3>
                            <p class="text-muted mb-2">
                                <i class="bi bi-envelope me-2"></i><?php echo $conductor['email']; ?>
                                <i class="bi bi-phone ms-3 me-2"></i><?php echo $conductor['telefono']; ?>
                            </p>
                            <span class="badge bg-<?php echo $badge_color; ?>">
                                <?php echo ucfirst($conductor['estado_conductor']); ?>
                            </span>
                        </div>
                        <div class="col-md-4 text-end">
                            <a href="conductor-form.php?id=<?php echo $conductor['id']; ?>" class="btn btn-primary">
                                <i class="bi bi-pencil me-2"></i>Editar
                            </a>
                            <a href="conductores.php" class="btn btn-secondary">
                                <i class="bi bi-arrow-left me-2"></i>Volver
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <!-- INFORMACIÓN GENERAL -->
                <div class="col-md-6 mb-3">
                    <div class="card h-100">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="bi bi-info-circle me-2"></i>Información General</h5>
                        </div>
                        <div class="card-body">
                            <table class="table table-sm table-borderless">
                                <tr>
                                    <td width="40%"><strong>Username:</strong></td>
                                    <td><?php echo $conductor['username']; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Identificación:</strong></td>
                                    <td>
                                        <?php echo ucfirst($conductor['tipo_identificacion']); ?>: 
                                        <?php echo $conductor['identificacion'] ?: '-'; ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Ciudad:</strong></td>
                                    <td><?php echo $conductor['ciudad'] ?: '-'; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Dirección:</strong></td>
                                    <td><?php echo $conductor['direccion'] ?: '-'; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Código País:</strong></td>
                                    <td><?php echo $conductor['codigo_pais']; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Número Licencia:</strong></td>
                                    <td><?php echo $conductor['numero_licencia']; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Tipo Licencia:</strong></td>
                                    <td><?php echo $conductor['tipo_licencia'] ?: '-'; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Vencimiento:</strong></td>
                                    <td>
                                        <?php echo $conductor['fecha_vencimiento_licencia'] ? 
                                              date('d/m/Y', strtotime($conductor['fecha_vencimiento_licencia'])) : '-'; ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Fecha Ingreso:</strong></td>
                                    <td>
                                        <?php echo $conductor['fecha_ingreso'] ? 
                                              date('d/m/Y', strtotime($conductor['fecha_ingreso'])) : '-'; ?>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- ESTADÍSTICAS -->
                <div class="col-md-6 mb-3">
                    <div class="card h-100">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="bi bi-graph-up me-2"></i>Estadísticas</h5>
                        </div>
                        <div class="card-body">
                            <div class="row text-center">
                                <div class="col-6 mb-3">
                                    <div class="border rounded p-3 bg-light">
                                        <h2 class="text-primary mb-0"><?php echo $conductor['total_servicios']; ?></h2>
                                        <small class="text-muted">Total Servicios</small>
                                    </div>
                                </div>
                                <div class="col-6 mb-3">
                                    <div class="border rounded p-3 bg-light">
                                        <h2 class="text-warning mb-0">
                                            <i class="bi bi-star-fill"></i>
                                            <?php echo number_format($conductor['calificacion'], 2); ?>
                                        </h2>
                                        <small class="text-muted">Calificación</small>
                                    </div>
                                </div>
                            </div>
                            
                            <?php if($conductor['observaciones']): ?>
                            <div class="mt-3">
                                <strong>Observaciones:</strong>
                                <p class="text-muted mb-0"><?php echo nl2br(htmlspecialchars($conductor['observaciones'])); ?></p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- VEHÍCULO PRINCIPAL -->
            <?php if($vehiculo_principal): ?>
            <div class="card mb-3">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-car-front-fill me-2"></i>Vehículo Principal</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="text-center p-3 bg-light rounded">
                                <i class="bi bi-car-front" style="font-size: 3rem; color: #0d6efd;"></i>
                                <h4 class="mt-2 mb-0"><?php echo $vehiculo_principal['placa']; ?></h4>
                                <small class="text-muted">Placa</small>
                            </div>
                        </div>
                        <div class="col-md-9">
                            <table class="table table-sm table-borderless">
                                <tr>
                                    <td width="30%"><strong>Marca:</strong></td>
                                    <td><?php echo $vehiculo_principal['marca']; ?></td>
                                    <td width="30%"><strong>Modelo:</strong></td>
                                    <td><?php echo $vehiculo_principal['modelo']; ?></td>
                                </tr>
                                <tr>
                                     <td><strong>Estado:</strong></td>
                                    <td>
                                        <span class="badge bg-success">
                                            <?php echo ucfirst($vehiculo_principal['estado_vehiculo']); ?>
                                        </span>
                                    </td>
                                    <td><strong>Año:</strong></td>
                                    <td><?php echo $vehiculo_principal['anio']; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Color:</strong></td>
                                    <td><?php echo $vehiculo_principal['color']; ?></td>
                                    <td><strong>Tipo:</strong></td>
                                    <td>
                                        <span class="badge bg-info"><?php echo strtoupper($vehiculo_principal['tipo_vehiculo']); ?></span>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Capacidad:</strong></td>
                                    <td><?php echo $vehiculo_principal['capacidad_pasajeros']; ?> pasajeros</td>
                                    <td><strong>Kilometraje:</strong></td>
                                    <td><?php echo number_format($vehiculo_principal['kilometraje_actual']); ?> km</td>
                                </tr>

                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- VEHÍCULOS SECUNDARIOS -->
            <?php if(count($vehiculos_secundarios) > 0): ?>
            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="bi bi-car-front me-2"></i>Vehículos Secundarios 
                        <span class="badge bg-secondary"><?php echo count($vehiculos_secundarios); ?></span>
                    </h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-sm">
                            <thead class="table-light">
                                <tr>
                                    <th>Placa</th>
                                    <th>Marca</th>
                                    <th>Línea</th>
                                    <th>Modelo</th>
                                    <th>Año</th>
                                    <th>Color</th>
                                    <th>Tipo</th>
                                    <th>Ciudad</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($vehiculos_secundarios as $vs): ?>
                                <tr>
                                    <td><strong><?php echo $vs['placa']; ?></strong></td>
                                    <td><?php echo $vs['marca']; ?></td>
                                    <td><?php echo $vs['linea']; ?></td>
                                    <td><?php echo $vs['modelo']; ?></td>
                                    <td><?php echo $vs['anio']; ?></td>
                                    <td><?php echo $vs['color']; ?></td>
                                    <td><span class="badge bg-info"><?php echo strtoupper($vs['tipo_vehiculo']); ?></span></td>
                                    <td><?php echo $vs['ciudad']; ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- SI NO TIENE VEHÍCULOS -->
            <?php if(!$vehiculo_principal && count($vehiculos_secundarios) == 0): ?>
            <div class="card mb-3">
                <div class="card-body text-center text-muted py-4">
                    <i class="bi bi-car-front" style="font-size: 3rem;"></i>
                    <p class="mt-2">Este conductor no tiene vehículos asignados</p>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- SERVICIOS RECIENTES -->
            <?php if(count($servicios) > 0): ?>
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-clock-history me-2"></i>Últimos 10 Servicios</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-sm">
                            <thead class="table-light">
                                <tr>
                                    <th>Fecha</th>
                                    <th>Cliente</th>
                                    <th>Origen</th>
                                    <th>Destino</th>
                                    <th>Valor</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($servicios as $s): ?>
                                <tr>
                                    <td><?php echo date('d/m/Y H:i', strtotime($s['fecha_servicio'])); ?></td>
                                    <td>
                                        <?php echo $s['cliente_nombre']; ?>
                                        <?php if($s['empresa']): ?>
                                        <br><small class="text-muted"><?php echo $s['empresa']; ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $s['origen']; ?></td>
                                    <td><?php echo $s['destino']; ?></td>
                                    <td>$<?php echo number_format($s['valor_conductor'], 0); ?></td>
                                    <td>
                                        <?php
                                        $estado_badges = [
                                            'pendiente' => 'warning',
                                            'confirmada' => 'info',
                                            'en_curso' => 'primary',
                                            'completada' => 'success',
                                            'cancelada' => 'danger'
                                        ];
                                        $badge = $estado_badges[$s['estado']] ?? 'secondary';
                                        ?>
                                        <span class="badge bg-<?php echo $badge; ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $s['estado'])); ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php else: ?>
            <div class="card">
                <div class="card-body text-center text-muted py-4">
                    <i class="bi bi-inbox" style="font-size: 3rem;"></i>
                    <p class="mt-2">No hay servicios registrados para este conductor</p>
                </div>
            </div>
            <?php endif; ?>
            
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/scripts.js"></script>
</body>
</html>