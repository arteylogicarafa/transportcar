<?php
session_start();
require_once 'config/database.php';
verificar_sesion();
verificar_rol(['administrador']);

// Filtros
$usuario_filtro = isset($_GET['usuario']) ? (int)$_GET['usuario'] : 0;
$fecha_inicio = $_GET['fecha_inicio'] ?? date('Y-m-d', strtotime('-30 days'));
$fecha_fin = $_GET['fecha_fin'] ?? date('Y-m-d');
$tipo = $_GET['tipo'] ?? '';

// Construir query
$where = ["DATE(h.fecha_conexion) BETWEEN '$fecha_inicio' AND '$fecha_fin'"];
if ($usuario_filtro > 0) $where[] = "h.usuario_id = $usuario_filtro";
if ($tipo) $where[] = "h.tipo_dispositivo = '$tipo'";

$sql = "SELECT h.*, CONCAT(u.nombre, ' ', u.apellido) as nombre_usuario, u.username, u.rol
        FROM historial_conexiones h
        INNER JOIN usuarios u ON h.usuario_id = u.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY h.fecha_conexion DESC
        LIMIT 100";

$conexiones = [];
$result = $conn->query($sql);
if ($result) {
    while($row = $result->fetch_assoc()) {
        $conexiones[] = $row;
    }
}

// Lista de usuarios
$usuarios = [];
$r = $conn->query("SELECT id, CONCAT(nombre, ' ', apellido) as nombre FROM usuarios WHERE estado='activo' ORDER BY nombre");
if ($r) {
    while($row = $r->fetch_assoc()) $usuarios[] = $row;
}

// Estadísticas
$stats = $conn->query("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN sesion_activa=1 THEN 1 ELSE 0 END) as activas,
    SUM(CASE WHEN tipo_dispositivo='mobile' THEN 1 ELSE 0 END) as mobile,
    SUM(CASE WHEN tipo_dispositivo='desktop' THEN 1 ELSE 0 END) as desktop
    FROM historial_conexiones h
    WHERE " . implode(' AND ', $where))->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Historial de Conexiones</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <?php include 'includes/menu.php'; ?>
    
    <div class="main-content">
        <div class="top-navbar">
            <button class="btn-toggle-sidebar" id="toggleSidebar"><i class="bi bi-list"></i></button>
            <div class="navbar-title"><h4><i class="bi bi-clock-history me-2"></i>Historial de Conexiones</h4></div>
        </div>
        
        <div class="content-wrapper">
            <!-- Filtros -->
            <div class="card mb-3">
                <div class="card-body">
                    <form method="GET" class="row g-2">
                        <div class="col-md-3">
                            <select name="usuario" class="form-select form-select-sm">
                                <option value="0">Todos los usuarios</option>
                                <?php foreach($usuarios as $u): ?>
                                <option value="<?php echo $u['id']; ?>" <?php echo $usuario_filtro==$u['id']?'selected':''; ?>><?php echo $u['nombre']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select name="tipo" class="form-select form-select-sm">
                                <option value="">Todos dispositivos</option>
                                <option value="desktop" <?php echo $tipo=='desktop'?'selected':''; ?>>Desktop</option>
                                <option value="mobile" <?php echo $tipo=='mobile'?'selected':''; ?>>Mobile</option>
                                <option value="tablet" <?php echo $tipo=='tablet'?'selected':''; ?>>Tablet</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <input type="date" name="fecha_inicio" class="form-control form-control-sm" value="<?php echo $fecha_inicio; ?>">
                        </div>
                        <div class="col-md-2">
                            <input type="date" name="fecha_fin" class="form-control form-control-sm" value="<?php echo $fecha_fin; ?>">
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary btn-sm w-100"><i class="bi bi-search"></i> Filtrar</button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Stats -->
            <div class="row mb-3">
                <div class="col-md-3">
                    <div class="card bg-primary text-white">
                        <div class="card-body">
                            <h6>Total Conexiones</h6>
                            <h3><?php echo $stats['total']; ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <h6>Sesiones Activas</h6>
                            <h3><?php echo $stats['activas']; ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-info text-white">
                        <div class="card-body">
                            <h6>Desde Desktop</h6>
                            <h3><?php echo $stats['desktop']; ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-warning text-dark">
                        <div class="card-body">
                            <h6>Desde Mobile</h6>
                            <h3><?php echo $stats['mobile']; ?></h3>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Tabla -->
            <div class="card">
                <div class="card-body">
                    <table class="table table-sm table-hover">
                        <thead>
                            <tr>
                                <th>Usuario</th>
                                <th>Fecha/Hora</th>
                                <th>Dispositivo</th>
                                <th>Navegador</th>
                                <th>SO</th>
                                <th>IP</th>
                                <th>Estado</th>
                                <th>Duración</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($conexiones as $c): ?>
                            <tr>
                                <td>
                                    <strong><?php echo $c['nombre_usuario']; ?></strong><br>
                                    <small class="text-muted"><?php echo $c['username']; ?> · <?php echo ucfirst($c['rol']); ?></small>
                                </td>
                                <td><?php echo date('d/m/Y H:i:s', strtotime($c['fecha_conexion'])); ?></td>
                                <td>
                                    <i class="bi bi-<?php echo $c['tipo_dispositivo']=='mobile'?'phone':($c['tipo_dispositivo']=='tablet'?'tablet':'laptop'); ?>"></i>
                                    <?php echo ucfirst($c['tipo_dispositivo']); ?>
                                </td>
                                <td><?php echo $c['navegador']; ?></td>
                                <td><?php echo $c['sistema_operativo']; ?></td>
                                <td><code><?php echo $c['ip_address']; ?></code></td>
                                <td>
                                    <?php if ($c['sesion_activa']): ?>
                                        <span class="badge bg-success">Activa</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Cerrada</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    if ($c['fecha_desconexion']) {
                                        $diff = strtotime($c['fecha_desconexion']) - strtotime($c['fecha_conexion']);
                                        $horas = floor($diff / 3600);
                                        $minutos = floor(($diff % 3600) / 60);
                                        echo $horas > 0 ? "{$horas}h " : "";
                                        echo "{$minutos}min";
                                    } else {
                                        $diff = time() - strtotime($c['fecha_conexion']);
                                        $horas = floor($diff / 3600);
                                        $minutos = floor(($diff % 3600) / 60);
                                        echo "<small class='text-success'>";
                                        echo $horas > 0 ? "{$horas}h " : "";
                                        echo "{$minutos}min</small>";
                                    }
                                    ?>
                                </td>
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
