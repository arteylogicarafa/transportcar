<?php
session_start();
require_once 'config/database.php';

verificar_sesion();

$mensaje = isset($_SESSION['mensaje']) ? $_SESSION['mensaje'] : '';
unset($_SESSION['mensaje']);
$error = '';

// Registrar valoración
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['registrar_valoracion'])) {
    $reserva_id = (int)$_POST['reserva_id'];
    $conductor_id = (int)$_POST['conductor_id'];
    $cliente_id = $_SESSION['usuario_rol'] == 'cliente' ? (int)$_SESSION['cliente_id'] : (int)$_POST['cliente_id'];
    $puntuacion = (int)$_POST['puntuacion'];
    $puntualidad = (int)$_POST['puntualidad'];
    $amabilidad = (int)$_POST['amabilidad'];
    $conduccion = (int)$_POST['conduccion'];
    $limpieza = (int)$_POST['limpieza_vehiculo'];
    $comentario = limpiar_dato($_POST['comentario']);
    
    if ($puntuacion < 1 || $puntuacion > 5) {
        $error = "La puntuación debe estar entre 1 y 5";
    } else {
        $sql = "INSERT INTO valoraciones (reserva_id, conductor_id, cliente_id, puntuacion, puntualidad, amabilidad, conduccion, limpieza_vehiculo, comentario) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iiiiiiis", $reserva_id, $conductor_id, $cliente_id, $puntuacion, $puntualidad, $amabilidad, $conduccion, $limpieza, $comentario);
        
        if ($stmt->execute()) {
            $_SESSION['mensaje'] = "Valoración registrada correctamente";
            header("Location: valoraciones.php");
            exit();
        } else {
            $error = "Error al registrar valoración. Posiblemente ya existe una valoración para esta reserva.";
        }
        $stmt->close();
    }
}

// Filtros
$conductor_filtro = isset($_GET['conductor']) ? (int)$_GET['conductor'] : 0;
$valoracion_min = isset($_GET['valoracion_min']) ? (int)$_GET['valoracion_min'] : 0;

// Obtener valoraciones
$where = "1=1";
if ($conductor_filtro > 0) {
    $where .= " AND v.conductor_id = $conductor_filtro";
}
if ($valoracion_min > 0) {
    $where .= " AND v.puntuacion >= $valoracion_min";
}

$sql = "SELECT v.*, 
        CONCAT(uc.nombre, ' ', uc.apellido) as conductor_nombre,
        CONCAT(ucl.nombre, ' ', ucl.apellido) as cliente_nombre,
        r.fecha_servicio, r.origen, r.destino
        FROM valoraciones v
        INNER JOIN conductores c ON v.conductor_id = c.id
        INNER JOIN usuarios uc ON c.usuario_id = uc.id
        INNER JOIN clientes cl ON v.cliente_id = cl.id
        INNER JOIN usuarios ucl ON cl.usuario_id = ucl.id
        LEFT JOIN reservas r ON v.reserva_id = r.id
        WHERE $where
        ORDER BY v.fecha_valoracion DESC
        LIMIT 50";
$valoraciones = $conn->query($sql);

// Promedios generales
$sql = "SELECT * FROM v_promedios_conductores ORDER BY promedio_general DESC";
$promedios = $conn->query($sql);

// Conductores para filtro
$conductores = $conn->query("SELECT c.id, u.nombre, u.apellido FROM conductores c INNER JOIN usuarios u ON c.usuario_id = u.id WHERE u.estado = 'activo' ORDER BY u.nombre ASC");

// Reservas completadas sin valoración (para el usuario actual si es cliente)
$reservas_sin_valorar = [];
if ($_SESSION['usuario_rol'] == 'cliente') {
    $cliente_id = $_SESSION['cliente_id'];
    $sql = "SELECT r.id, r.fecha_servicio, r.origen, r.destino, 
            CONCAT(u.nombre, ' ', u.apellido) as conductor_nombre, c.id as conductor_id
            FROM reservas r
            INNER JOIN conductores c ON r.conductor_id = c.id
            INNER JOIN usuarios u ON c.usuario_id = u.id
            WHERE r.cliente_id = $cliente_id 
            AND r.estado = 'completada'
            AND r.id NOT IN (SELECT reserva_id FROM valoraciones)
            ORDER BY r.fecha_servicio DESC
            LIMIT 10";
    $reservas_sin_valorar = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Valoraciones de Conductores - Sistema VIP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/styles.css">
    <style>
        .stars-rating {
            color: #ffc107;
            font-size: 1.5rem;
        }
        .stars-small {
            color: #ffc107;
            font-size: 1rem;
        }
        .rating-detail {
            margin-bottom: 10px;
        }
        .rating-bar {
            height: 8px;
            background: #e9ecef;
            border-radius: 4px;
            overflow: hidden;
        }
        .rating-bar-fill {
            height: 100%;
            background: linear-gradient(90deg, #ffc107, #ff6b6b);
            transition: width 0.3s;
        }
        .valoracion-card {
            border-left: 4px solid #ffc107;
            transition: all 0.3s;
        }
        .valoracion-card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <?php include 'includes/menu.php'; ?>
    
    <div class="main-content">
        <div class="top-navbar">
            <button class="btn-toggle-sidebar" id="toggleSidebar"><i class="bi bi-list"></i></button>
            <div class="navbar-title"><h4>⭐ Valoraciones de Conductores</h4></div>
            <div class="navbar-actions">
                <?php if ($_SESSION['usuario_rol'] == 'cliente' && count($reservas_sin_valorar) > 0): ?>
                <button class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#modalValorar">
                    <i class="bi bi-star me-2"></i>Valorar Servicio
                </button>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="content-wrapper">
            <?php if ($mensaje): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="bi bi-check-circle me-2"></i><?php echo $mensaje; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="bi bi-exclamation-triangle me-2"></i><?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <!-- PROMEDIOS DE CONDUCTORES -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-trophy me-2"></i>Ranking de Conductores por Valoración</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Conductor</th>
                                    <th>Promedio General</th>
                                    <th>Puntualidad</th>
                                    <th>Amabilidad</th>
                                    <th>Conducción</th>
                                    <th>Limpieza</th>
                                    <th>Total Servicios</th>
                                    <th>Valoraciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $posicion = 1;
                                while($prom = $promedios->fetch_assoc()): 
                                    if ($prom['total_valoraciones'] == 0) continue;
                                ?>
                                <tr>
                                    <td>
                                        <span class="badge <?php echo $posicion <= 3 ? 'bg-warning' : 'bg-secondary'; ?>">
                                            #<?php echo $posicion++; ?>
                                        </span>
                                    </td>
                                    <td><strong><?php echo $prom['nombre'] . ' ' . $prom['apellido']; ?></strong></td>
                                    <td>
                                        <div class="stars-small">
                                            <?php 
                                            $rating = round($prom['promedio_general']);
                                            for($i = 1; $i <= 5; $i++) {
                                                echo $i <= $rating ? '★' : '☆';
                                            }
                                            ?>
                                        </div>
                                        <small><?php echo number_format($prom['promedio_general'], 2); ?></small>
                                    </td>
                                    <td><?php echo number_format($prom['promedio_puntualidad'], 1); ?>/5</td>
                                    <td><?php echo number_format($prom['promedio_amabilidad'], 1); ?>/5</td>
                                    <td><?php echo number_format($prom['promedio_conduccion'], 1); ?>/5</td>
                                    <td><?php echo number_format($prom['promedio_limpieza'], 1); ?>/5</td>
                                    <td><span class="badge bg-info"><?php echo $prom['total_servicios']; ?></span></td>
                                    <td><span class="badge bg-secondary"><?php echo $prom['total_valoraciones']; ?></span></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- FILTROS -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-5">
                            <label class="form-label">Conductor</label>
                            <select class="form-select" name="conductor">
                                <option value="0">Todos los conductores</option>
                                <?php while($c = $conductores->fetch_assoc()): ?>
                                    <option value="<?php echo $c['id']; ?>" <?php echo $conductor_filtro == $c['id'] ? 'selected' : ''; ?>>
                                        <?php echo $c['nombre'] . ' ' . $c['apellido']; ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label">Valoración Mínima</label>
                            <select class="form-select" name="valoracion_min">
                                <option value="0">Todas</option>
                                <option value="5" <?php echo $valoracion_min == 5 ? 'selected' : ''; ?>>★★★★★ (5 estrellas)</option>
                                <option value="4" <?php echo $valoracion_min == 4 ? 'selected' : ''; ?>>★★★★ (4+ estrellas)</option>
                                <option value="3" <?php echo $valoracion_min == 3 ? 'selected' : ''; ?>>★★★ (3+ estrellas)</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-filter"></i> Filtrar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- VALORACIONES -->
            <div class="row">
                <?php if ($valoraciones->num_rows > 0): ?>
                    <?php while($val = $valoraciones->fetch_assoc()): ?>
                    <div class="col-md-6 mb-4">
                        <div class="card valoracion-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div>
                                        <h5 class="mb-1"><?php echo $val['conductor_nombre']; ?></h5>
                                        <small class="text-muted">
                                            Por <?php echo $val['cliente_nombre']; ?> • 
                                            <?php echo date('d/m/Y', strtotime($val['fecha_valoracion'])); ?>
                                        </small>
                                    </div>
                                    <div class="stars-rating">
                                        <?php 
                                        for($i = 1; $i <= 5; $i++) {
                                            echo $i <= $val['puntuacion'] ? '★' : '☆';
                                        }
                                        ?>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <small class="text-muted">
                                        <i class="bi bi-geo-alt me-1"></i>
                                        <?php echo substr($val['origen'], 0, 30); ?>... → <?php echo substr($val['destino'], 0, 30); ?>...
                                    </small>
                                </div>
                                
                                <div class="row g-2 mb-3">
                                    <div class="col-6">
                                        <div class="rating-detail">
                                            <small class="text-muted">Puntualidad</small>
                                            <div class="rating-bar">
                                                <div class="rating-bar-fill" style="width: <?php echo ($val['puntualidad']/5)*100; ?>%"></div>
                                            </div>
                                            <small><?php echo $val['puntualidad']; ?>/5</small>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="rating-detail">
                                            <small class="text-muted">Amabilidad</small>
                                            <div class="rating-bar">
                                                <div class="rating-bar-fill" style="width: <?php echo ($val['amabilidad']/5)*100; ?>%"></div>
                                            </div>
                                            <small><?php echo $val['amabilidad']; ?>/5</small>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="rating-detail">
                                            <small class="text-muted">Conducción</small>
                                            <div class="rating-bar">
                                                <div class="rating-bar-fill" style="width: <?php echo ($val['conduccion']/5)*100; ?>%"></div>
                                            </div>
                                            <small><?php echo $val['conduccion']; ?>/5</small>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="rating-detail">
                                            <small class="text-muted">Limpieza</small>
                                            <div class="rating-bar">
                                                <div class="rating-bar-fill" style="width: <?php echo ($val['limpieza_vehiculo']/5)*100; ?>%"></div>
                                            </div>
                                            <small><?php echo $val['limpieza_vehiculo']; ?>/5</small>
                                        </div>
                                    </div>
                                </div>
                                
                                <?php if ($val['comentario']): ?>
                                <div class="alert alert-light mb-0">
                                    <i class="bi bi-chat-quote me-2"></i>
                                    <em>"<?php echo $val['comentario']; ?>"</em>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="alert alert-info text-center">
                            <i class="bi bi-info-circle me-2"></i>
                            No hay valoraciones disponibles con los filtros seleccionados
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Modal Valorar Servicio (Solo para clientes) -->
    <?php if ($_SESSION['usuario_rol'] == 'cliente' && count($reservas_sin_valorar) > 0): ?>
    <div class="modal fade" id="modalValorar" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-star me-2"></i>Valorar Servicio</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Selecciona el Servicio a Valorar</label>
                            <select class="form-select" name="reserva_id" id="reserva_select" required onchange="loadConductor(this)">
                                <option value="">Selecciona...</option>
                                <?php foreach($reservas_sin_valorar as $rsv): ?>
                                    <option value="<?php echo $rsv['id']; ?>" data-conductor="<?php echo $rsv['conductor_id']; ?>">
                                        <?php echo date('d/m/Y', strtotime($rsv['fecha_servicio'])); ?> - 
                                        <?php echo $rsv['conductor_nombre']; ?> - 
                                        <?php echo substr($rsv['origen'], 0, 20); ?>...
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <input type="hidden" name="conductor_id" id="conductor_id">
                            <input type="hidden" name="cliente_id" value="<?php echo $_SESSION['cliente_id']; ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Puntuación General *</label>
                            <div class="rating-stars" id="rating-general">
                                <?php for($i = 1; $i <= 5; $i++): ?>
                                    <span class="star" data-value="<?php echo $i; ?>" onclick="setRating('puntuacion', <?php echo $i; ?>)">☆</span>
                                <?php endfor; ?>
                            </div>
                            <input type="hidden" name="puntuacion" id="puntuacion" required>
                        </div>
                        
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Puntualidad</label>
                                <select class="form-select" name="puntualidad" required>
                                    <option value="5">★★★★★ Excelente</option>
                                    <option value="4">★★★★ Muy Bueno</option>
                                    <option value="3">★★★ Bueno</option>
                                    <option value="2">★★ Regular</option>
                                    <option value="1">★ Malo</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Amabilidad</label>
                                <select class="form-select" name="amabilidad" required>
                                    <option value="5">★★★★★ Excelente</option>
                                    <option value="4">★★★★ Muy Bueno</option>
                                    <option value="3">★★★ Bueno</option>
                                    <option value="2">★★ Regular</option>
                                    <option value="1">★ Malo</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Conducción</label>
                                <select class="form-select" name="conduccion" required>
                                    <option value="5">★★★★★ Excelente</option>
                                    <option value="4">★★★★ Muy Bueno</option>
                                    <option value="3">★★★ Bueno</option>
                                    <option value="2">★★ Regular</option>
                                    <option value="1">★ Malo</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Limpieza del Vehículo</label>
                                <select class="form-select" name="limpieza_vehiculo" required>
                                    <option value="5">★★★★★ Excelente</option>
                                    <option value="4">★★★★ Muy Bueno</option>
                                    <option value="3">★★★ Bueno</option>
                                    <option value="2">★★ Regular</option>
                                    <option value="1">★ Malo</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mt-3">
                            <label class="form-label">Comentarios (opcional)</label>
                            <textarea class="form-control" name="comentario" rows="3" placeholder="Cuéntanos sobre tu experiencia..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" name="registrar_valoracion" class="btn btn-warning">
                            <i class="bi bi-star me-2"></i>Enviar Valoración
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/scripts.js"></script>
    <script>
        function loadConductor(select) {
            const option = select.options[select.selectedIndex];
            const conductorId = option.getAttribute('data-conductor');
            document.getElementById('conductor_id').value = conductorId;
        }
        
        function setRating(field, value) {
            document.getElementById(field).value = value;
            const stars = document.getElementById('rating-general').children;
            for(let i = 0; i < stars.length; i++) {
                stars[i].textContent = i < value ? '★' : '☆';
                stars[i].style.color = i < value ? '#ffc107' : '#ccc';
            }
        }
        
        // Estilo inicial de estrellas
        document.querySelectorAll('.star').forEach(star => {
            star.style.fontSize = '2rem';
            star.style.cursor = 'pointer';
            star.style.color = '#ccc';
            star.style.marginRight = '5px';
        });
    </script>
</body>
</html>
