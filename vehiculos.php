<?php
session_start();
require_once 'config/database.php';

verificar_sesion();
verificar_rol(['administrador', 'secretaria']);

$mensaje = '';
$error = '';

// Cambiar estado del vehículo
if (isset($_GET['cambiar_estado']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $nuevo_estado = $_GET['estado'];
    
    $estados_validos = ['activo', 'mantenimiento', 'inactivo'];
    if (in_array($nuevo_estado, $estados_validos)) {
        $sql = "UPDATE vehiculos SET estado_vehiculo = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $nuevo_estado, $id);
        
        if ($stmt->execute()) {
            $mensaje = "Estado actualizado correctamente";
        }
        $stmt->close();
    }
}

// Eliminar vehículo
if (isset($_GET['eliminar']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    $sql = "DELETE FROM vehiculos WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $mensaje = "Vehículo eliminado correctamente";
    } else {
        $error = "Error al eliminar el vehículo";
    }
    $stmt->close();
}

// Obtener filtros
$buscar = isset($_GET['buscar']) ? limpiar_dato($_GET['buscar']) : '';
$estado_filtro = isset($_GET['estado']) ? limpiar_dato($_GET['estado']) : '';
$tipo_filtro = isset($_GET['tipo']) ? limpiar_dato($_GET['tipo']) : '';

// Consulta de vehículos
$sql = "SELECT v.*, 
        c.id as conductor_id,
        u.nombre, u.apellido
        FROM vehiculos v
        LEFT JOIN conductores c ON v.conductor_id = c.id
        LEFT JOIN usuarios u ON c.usuario_id = u.id
        WHERE 1=1";

if ($buscar != '') {
    $sql .= " AND (v.placa LIKE '%$buscar%' OR v.marca LIKE '%$buscar%' OR v.modelo LIKE '%$buscar%')";
}

if ($estado_filtro != '') {
    $sql .= " AND v.estado_vehiculo = '$estado_filtro'";
}

if ($tipo_filtro != '') {
    $sql .= " AND v.tipo_vehiculo = '$tipo_filtro'";
}

$sql .= " ORDER BY v.fecha_adquisicion DESC";
$resultado = $conn->query($sql);

// Estadísticas
$sql_stats = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN estado_vehiculo = 'activo' THEN 1 ELSE 0 END) as activos,
    SUM(CASE WHEN estado_vehiculo = 'mantenimiento' THEN 1 ELSE 0 END) as mantenimiento,
    SUM(CASE WHEN estado_vehiculo = 'inactivo' THEN 1 ELSE 0 END) as inactivos,
    SUM(CASE WHEN conductor_id IS NULL THEN 1 ELSE 0 END) as sin_asignar
    FROM vehiculos";
$stats = $conn->query($sql_stats)->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Vehículos - Sistema de Transporte</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <?php include 'includes/menu.php'; ?>
    
    <div class="main-content">
        <div class="top-navbar">
            <button class="btn-toggle-sidebar" id="toggleSidebar">
                <i class="bi bi-list"></i>
            </button>
            
            <div class="navbar-title">
                <h4>Gestión de Vehículos</h4>
            </div>
            
            <div class="navbar-actions">
                <button class="btn btn-icon" title="Notificaciones">
                    <i class="bi bi-bell"></i>
                </button>
                
                <div class="dropdown">
                    <button class="btn btn-icon dropdown-toggle" type="button" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="perfil.php"><i class="bi bi-person me-2"></i>Mi Perfil</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Cerrar Sesión</a></li>
                    </ul>
                </div>
            </div>
        </div>
        
        <div class="content-wrapper">
            <?php if ($mensaje): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    <?php echo $mensaje; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <!-- Estadísticas -->
            <div class="row g-3 mb-4">
                <div class="col-xl-3 col-md-6">
                    <div class="stat-card stat-primary">
                        <div class="stat-icon">
                            <i class="bi bi-truck"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo $stats['total']; ?></h3>
                            <p>Total Vehículos</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6">
                    <div class="stat-card stat-success">
                        <div class="stat-icon">
                            <i class="bi bi-check-circle"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo $stats['activos']; ?></h3>
                            <p>Activos</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6">
                    <div class="stat-card stat-warning">
                        <div class="stat-icon">
                            <i class="bi bi-tools"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo $stats['mantenimiento']; ?></h3>
                            <p>En Mantenimiento</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6">
                    <div class="stat-card stat-info">
                        <div class="stat-icon">
                            <i class="bi bi-person-x"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo $stats['sin_asignar']; ?></h3>
                            <p>Sin Asignar</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-truck-front-fill me-2"></i>Lista de Vehículos</h5>
                    <a href="vehiculo_form.php" class="btn btn-primary">
                        <i class="bi bi-plus-circle me-2"></i>Nuevo Vehículo
                    </a>
                </div>
                <div class="card-body">
                    <!-- Filtros -->
                    <form method="GET" class="row g-3 mb-4">
                        <div class="col-md-4">
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-search"></i></span>
                                <input type="text" class="form-control" name="buscar" 
                                       placeholder="Buscar por placa, marca o modelo..." 
                                       value="<?php echo $buscar; ?>">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" name="tipo">
                                <option value="">Todos los tipos</option>
                                <option value="sedan" <?php echo $tipo_filtro == 'sedan' ? 'selected' : ''; ?>>Sedán</option>
                                <option value="suv" <?php echo $tipo_filtro == 'suv' ? 'selected' : ''; ?>>SUV</option>
                                <option value="van" <?php echo $tipo_filtro == 'van' ? 'selected' : ''; ?>>Van</option>
                                <option value="bus" <?php echo $tipo_filtro == 'bus' ? 'selected' : ''; ?>>Bus</option>
                                <option value="otro" <?php echo $tipo_filtro == 'otro' ? 'selected' : ''; ?>>Otro</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" name="estado">
                                <option value="">Todos los estados</option>
                                <option value="activo" <?php echo $estado_filtro == 'activo' ? 'selected' : ''; ?>>Activo</option>
                                <option value="mantenimiento" <?php echo $estado_filtro == 'mantenimiento' ? 'selected' : ''; ?>>Mantenimiento</option>
                                <option value="inactivo" <?php echo $estado_filtro == 'inactivo' ? 'selected' : ''; ?>>Inactivo</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-funnel me-1"></i>Filtrar
                            </button>
                        </div>
                    </form>
                    
                    <!-- Grid de Vehículos -->
                    <div class="row g-4">
                        <?php if ($resultado->num_rows > 0): ?>
                            <?php while ($vehiculo = $resultado->fetch_assoc()): ?>
                            <div class="col-lg-4 col-md-6">
                                <div class="card h-100">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <div>
                                                <h5 class="mb-1"><?php echo $vehiculo['marca'] . ' ' . $vehiculo['modelo']; ?></h5>
                                                <p class="text-muted mb-0"><?php echo $vehiculo['anio']; ?></p>
                                            </div>
                                            <?php
                                            $badge_estado = '';
                                            switch($vehiculo['estado_vehiculo']) {
                                                case 'activo': $badge_estado = 'bg-success'; break;
                                                case 'mantenimiento': $badge_estado = 'bg-warning'; break;
                                                case 'inactivo': $badge_estado = 'bg-secondary'; break;
                                            }
                                            ?>
                                            <span class="badge <?php echo $badge_estado; ?>">
                                                <?php echo ucfirst($vehiculo['estado_vehiculo']); ?>
                                            </span>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <div class="d-flex align-items-center mb-2">
                                                <i class="bi bi-card-text text-primary me-2"></i>
                                                <strong>Placa:</strong>
                                                <span class="ms-2"><?php echo $vehiculo['placa']; ?></span>
                                            </div>
                                            <div class="d-flex align-items-center mb-2">
                                                <i class="bi bi-palette text-primary me-2"></i>
                                                <strong>Color:</strong>
                                                <span class="ms-2"><?php echo $vehiculo['color'] ?: 'N/A'; ?></span>
                                            </div>
                                            <div class="d-flex align-items-center mb-2">
                                                <i class="bi bi-people text-primary me-2"></i>
                                                <strong>Capacidad:</strong>
                                                <span class="ms-2"><?php echo $vehiculo['capacidad_pasajeros'] ?: 'N/A'; ?> pasajeros</span>
                                            </div>
                                            <div class="d-flex align-items-center">
                                                <i class="bi bi-speedometer2 text-primary me-2"></i>
                                                <strong>Kilometraje:</strong>
                                                <span class="ms-2"><?php echo number_format($vehiculo['kilometraje_actual']); ?> km</span>
                                            </div>
                                        </div>
                                        
                                        <?php if ($vehiculo['conductor_id']): ?>
                                            <div class="alert alert-info mb-3 py-2">
                                                <i class="bi bi-person-badge me-2"></i>
                                                <small><strong>Conductor:</strong> <?php echo $vehiculo['nombre'] . ' ' . $vehiculo['apellido']; ?></small>
                                            </div>
                                        <?php else: ?>
                                            <div class="alert alert-warning mb-3 py-2">
                                                <i class="bi bi-exclamation-circle me-2"></i>
                                                <small>Sin conductor asignado</small>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <div class="d-flex gap-2">
                                            <a href="vehiculo_form.php?id=<?php echo $vehiculo['id']; ?>" 
                                               class="btn btn-sm btn-outline-primary flex-fill">
                                                <i class="bi bi-pencil"></i> Editar
                                            </a>
                                            <div class="dropdown flex-fill">
                                                <button class="btn btn-sm btn-outline-secondary w-100 dropdown-toggle" 
                                                        type="button" data-bs-toggle="dropdown">
                                                    <i class="bi bi-three-dots"></i>
                                                </button>
                                                <ul class="dropdown-menu">
                                                    <li><a class="dropdown-item" href="?cambiar_estado=1&id=<?php echo $vehiculo['id']; ?>&estado=activo">
                                                        <i class="bi bi-check-circle text-success me-2"></i>Marcar Activo
                                                    </a></li>
                                                    <li><a class="dropdown-item" href="?cambiar_estado=1&id=<?php echo $vehiculo['id']; ?>&estado=mantenimiento">
                                                        <i class="bi bi-tools text-warning me-2"></i>En Mantenimiento
                                                    </a></li>
                                                    <li><a class="dropdown-item" href="?cambiar_estado=1&id=<?php echo $vehiculo['id']; ?>&estado=inactivo">
                                                        <i class="bi bi-x-circle text-secondary me-2"></i>Desactivar
                                                    </a></li>
                                                    <li><hr class="dropdown-divider"></li>
                                                    <li><a class="dropdown-item text-danger" href="?eliminar=1&id=<?php echo $vehiculo['id']; ?>"
                                                           onclick="return confirm('¿Está seguro de eliminar este vehículo?')">
                                                        <i class="bi bi-trash me-2"></i>Eliminar
                                                    </a></li>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="col-12">
                                <div class="text-center py-5">
                                    <i class="bi bi-inbox" style="font-size: 64px; color: #ccc;"></i>
                                    <p class="text-muted mt-3">No se encontraron vehículos</p>
                                    <a href="vehiculo_form.php" class="btn btn-primary mt-2">
                                        <i class="bi bi-plus-circle me-2"></i>Agregar Primer Vehículo
                                    </a>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/scripts.js"></script>
</body>
</html>