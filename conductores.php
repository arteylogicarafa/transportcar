<?php
session_start();
require_once 'config/database.php';

verificar_sesion();
verificar_rol(['administrador', 'secretaria']);

$mensaje = '';
$error = '';

// ELIMINACIÓN MASIVA
if (isset($_POST['eliminar_masivo']) && isset($_POST['conductores_seleccionados'])) {
    $ids = $_POST['conductores_seleccionados'];
    $eliminados = 0;
    
    foreach ($ids as $id) {
        $id = (int)$id;
        
        $sql = "SELECT usuario_id FROM conductores WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->bind_result($usuario_id);
        
        if ($stmt->fetch()) {
            $stmt->close();
            
            $sql_vehiculos = "DELETE FROM vehiculos WHERE conductor_id = ?";
            $stmt_vehiculos = $conn->prepare($sql_vehiculos);
            $stmt_vehiculos->bind_param("i", $id);
            $stmt_vehiculos->execute();
            $stmt_vehiculos->close();
            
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
    
    $_SESSION['mensaje'] = "$eliminados conductor(es) eliminado(s) correctamente";
    header("Location: conductores.php");
    exit();
}

// Cambiar estado
if (isset($_GET['cambiar_estado']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $nuevo_estado = $_GET['estado'];
    
    $estados_validos = ['disponible', 'ocupado', 'descanso', 'inactivo'];
    if (in_array($nuevo_estado, $estados_validos)) {
        $sql = "UPDATE conductores SET estado_conductor = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $nuevo_estado, $id);
        
        if ($stmt->execute()) {
            $mensaje = "Estado actualizado correctamente";
        }
        $stmt->close();
    }
}

// Eliminar individual
if (isset($_GET['eliminar']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    $sql = "SELECT usuario_id FROM conductores WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->bind_result($usuario_id);
    
    if ($stmt->fetch()) {
        $stmt->close();
        
        $sql_vehiculos = "DELETE FROM vehiculos WHERE conductor_id = ?";
        $stmt_vehiculos = $conn->prepare($sql_vehiculos);
        $stmt_vehiculos->bind_param("i", $id);
        $stmt_vehiculos->execute();
        $stmt_vehiculos->close();
        
        $sql_delete = "DELETE FROM usuarios WHERE id = ?";
        $stmt_delete = $conn->prepare($sql_delete);
        $stmt_delete->bind_param("i", $usuario_id);
        
        if ($stmt_delete->execute()) {
            $mensaje = "Conductor eliminado correctamente";
        } else {
            $error = "Error al eliminar el conductor";
        }
        $stmt_delete->close();
    } else {
        $stmt->close();
    }
}

// Filtros
$buscar = isset($_GET['buscar']) ? limpiar_dato($_GET['buscar']) : '';
$estado_filtro = isset($_GET['estado']) ? limpiar_dato($_GET['estado']) : '';

// Consulta
$sql = "SELECT c.id, c.codigo_pais, c.ciudad, c.identificacion, c.tipo_identificacion,
        c.numero_licencia, c.estado_conductor, c.calificacion, c.total_servicios, c.fecha_ingreso,
        u.nombre, u.apellido, u.email, u.telefono, u.estado as usuario_estado,
        v.placa, v.marca, v.modelo
        FROM conductores c
        INNER JOIN usuarios u ON c.usuario_id = u.id
        LEFT JOIN vehiculos v ON c.id = v.conductor_id AND v.estado_vehiculo = 'activo'
        WHERE 1=1";

if ($buscar != '') {
    $sql .= " AND (u.nombre LIKE '%$buscar%' OR u.apellido LIKE '%$buscar%' OR c.numero_licencia LIKE '%$buscar%')";
}

if ($estado_filtro != '') {
    $sql .= " AND c.estado_conductor = '$estado_filtro'";
}

$sql .= " GROUP BY c.id ORDER BY u.nombre ASC";
$resultado = $conn->query($sql);

$conductores = [];
if ($resultado) {
    while($row = $resultado->fetch_assoc()) {
        $conductores[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Conductores - Sistema VIP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/styles.css">
    <style>
        .checkbox-cell {
            width: 40px;
            text-align: center;
        }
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
            <button class="btn-toggle-sidebar" id="toggleSidebar">
                <i class="bi bi-list"></i>
            </button>
            <div class="navbar-title">
                <h4><i class="bi bi-person-badge me-2"></i>Gestión de Conductores</h4>
            </div>
        </div>
        
        <div class="content-wrapper">
            <?php if(isset($_SESSION['mensaje'])): ?>
                <div class="alert alert-success alert-dismissible">
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    <?php echo $_SESSION['mensaje']; unset($_SESSION['mensaje']); ?>
                </div>
            <?php endif; ?>
            
            <?php if($mensaje): ?>
                <div class="alert alert-success"><?php echo $mensaje; ?></div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <div class="card mb-3">
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <form method="GET" class="d-flex gap-2">
                                <input type="text" class="form-control" name="buscar" 
                                       placeholder="🔍 Buscar conductor..." 
                                       value="<?php echo $buscar; ?>">
                                <button type="submit" class="btn btn-primary">Buscar</button>
                            </form>
                        </div>
                        <div class="col-md-3">
                            <form method="GET">
                                <select class="form-select" name="estado" onchange="this.form.submit()">
                                    <option value="">Todos los estados</option>
                                    <option value="disponible" <?php echo $estado_filtro=='disponible'?'selected':''; ?>>Disponible</option>
                                    <option value="ocupado" <?php echo $estado_filtro=='ocupado'?'selected':''; ?>>Ocupado</option>
                                    <option value="descanso" <?php echo $estado_filtro=='descanso'?'selected':''; ?>>Descanso</option>
                                    <option value="inactivo" <?php echo $estado_filtro=='inactivo'?'selected':''; ?>>Inactivo</option>
                                </select>
                            </form>
                        </div>
                        <div class="col-md-5 text-end">
                            <button type="button" class="btn btn-danger btn-eliminar-masivo me-2" id="btnEliminarMasivo">
                                <i class="bi bi-trash me-2"></i>Eliminar Seleccionados (<span id="contadorSeleccionados">0</span>)
                            </button>
                            <a href="conductor-form.php" class="btn btn-success">
                                <i class="bi bi-plus-circle me-2"></i>Nuevo Conductor
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-body">
                    <form method="POST" id="formEliminarMasivo">
                        <input type="hidden" name="eliminar_masivo" value="1">
                        
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th class="checkbox-cell">
                                            <input type="checkbox" class="form-check-input" id="selectAll">
                                        </th>
                                        <th>ID</th>
                                        <th>Conductor</th>
                                        <th>Contacto</th>
                                        <th>Licencia</th>
                                        <th>Vehículo</th>
                                        <th>Estado</th>
                                        <th>Servicios</th>
                                        <th>Calificación</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(count($conductores) > 0): ?>
                                        <?php foreach($conductores as $c): ?>
                                        <tr>
                                            <td class="checkbox-cell">
                                                <input type="checkbox" class="form-check-input conductor-checkbox" 
                                                       name="conductores_seleccionados[]" value="<?php echo $c['id']; ?>">
                                            </td>
                                            <td><?php echo $c['id']; ?></td>
                                            <td>
                                                <strong><?php echo $c['nombre'] . ' ' . $c['apellido']; ?></strong><br>
                                                <small class="text-muted">
                                                    <?php echo ucfirst($c['tipo_identificacion']); ?>: <?php echo $c['identificacion']; ?>
                                                </small>
                                            </td>
                                            <td>
                                                <i class="bi bi-envelope"></i> <?php echo $c['email']; ?><br>
                                                <i class="bi bi-phone"></i> <?php echo $c['telefono']; ?>
                                            </td>
                                            <td><?php echo $c['numero_licencia']; ?></td>
                                            <td>
                                                <?php if(!empty($c['placa'])): ?>
                                                    <strong><?php echo $c['placa']; ?></strong><br>
                                                    <small><?php echo $c['marca'] . ' ' . $c['modelo']; ?></small>
                                                <?php else: ?>
                                                    <span class="text-muted">Sin vehículo</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php
                                                $badges = [
                                                    'disponible' => 'success',
                                                    'ocupado' => 'warning',
                                                    'descanso' => 'info',
                                                    'inactivo' => 'secondary'
                                                ];
                                                $badge = $badges[$c['estado_conductor']] ?? 'secondary';
                                                ?>
                                                <span class="badge bg-<?php echo $badge; ?>">
                                                    <?php echo ucfirst($c['estado_conductor']); ?>
                                                </span>
                                            </td>
                                            <td class="text-center"><?php echo $c['total_servicios']; ?></td>
                                            <td class="text-center">
                                                <i class="bi bi-star-fill text-warning"></i>
                                                <?php echo number_format($c['calificacion'], 2); ?>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="conductor-detalle.php?id=<?php echo $c['id']; ?>" 
                                                       class="btn btn-info" title="Ver detalle">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                    <a href="conductor-form.php?id=<?php echo $c['id']; ?>" 
                                                       class="btn btn-primary" title="Editar">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    <a href="?eliminar=1&id=<?php echo $c['id']; ?>" 
                                                       class="btn btn-danger" 
                                                       onclick="return confirm('¿Eliminar este conductor?')"
                                                       title="Eliminar">
                                                        <i class="bi bi-trash"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="10" class="text-center text-muted py-4">
                                                <i class="bi bi-inbox" style="font-size: 3rem;"></i>
                                                <p class="mt-2">No hay conductores registrados</p>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/scripts.js"></script>
    
    <script>
    const selectAll = document.getElementById('selectAll');
    const checkboxes = document.querySelectorAll('.conductor-checkbox');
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
            if (document.querySelectorAll('.conductor-checkbox:checked').length === checkboxes.length) {
                selectAll.checked = true;
            }
            actualizarContador();
        });
    });
    
    function actualizarContador() {
        const seleccionados = document.querySelectorAll('.conductor-checkbox:checked').length;
        contadorSeleccionados.textContent = seleccionados;
        
        if (seleccionados > 0) {
            btnEliminarMasivo.classList.add('show');
        } else {
            btnEliminarMasivo.classList.remove('show');
        }
    }
    
    btnEliminarMasivo.addEventListener('click', function() {
        const seleccionados = document.querySelectorAll('.conductor-checkbox:checked').length;
        
        if (seleccionados === 0) {
            alert('Por favor selecciona al menos un conductor');
            return;
        }
        
        if (confirm(`¿Estás seguro de eliminar ${seleccionados} conductor(es)?`)) {
            formEliminarMasivo.submit();
        }
    });
    </script>
</body>
</html>
