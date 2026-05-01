<?php
session_start();
require_once 'config/database.php';

verificar_sesion();
verificar_rol(['administrador']);

$mensaje = $_SESSION['mensaje'] ?? '';
unset($_SESSION['mensaje']);

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $accion = $_POST['accion'] ?? '';
    
    if ($accion == 'crear') {
        $nombre = strtoupper(limpiar_dato($_POST['nombre']));
        $capacidad = (int)$_POST['capacidad_pasajeros'];
        $descripcion = limpiar_dato($_POST['descripcion']);
        
        $sql = "INSERT INTO tipos_vehiculos (nombre, capacidad_pasajeros, descripcion) 
                VALUES ('$nombre', $capacidad, '$descripcion')";
        
        if ($conn->query($sql)) {
            $_SESSION['mensaje'] = "Tipo de vehículo creado correctamente";
        } else {
            $_SESSION['mensaje'] = "Error: " . $conn->error;
        }
        header("Location: tipos-vehiculos.php");
        exit();
    }
    
    if ($accion == 'editar') {
        $id = (int)$_POST['id'];
        $nombre = strtoupper(limpiar_dato($_POST['nombre']));
        $capacidad = (int)$_POST['capacidad_pasajeros'];
        $descripcion = limpiar_dato($_POST['descripcion']);
        $activo = isset($_POST['activo']) ? 1 : 0;
        
        $sql = "UPDATE tipos_vehiculos SET 
                nombre = '$nombre', 
                capacidad_pasajeros = $capacidad,
                descripcion = '$descripcion',
                activo = $activo
                WHERE id = $id";
        
        if ($conn->query($sql)) {
            $_SESSION['mensaje'] = "Tipo de vehículo actualizado correctamente";
        } else {
            $_SESSION['mensaje'] = "Error: " . $conn->error;
        }
        header("Location: tipos-vehiculos.php");
        exit();
    }
    
    if ($accion == 'eliminar') {
        $id = (int)$_POST['id'];
        $sql = "DELETE FROM tipos_vehiculos WHERE id = $id";
        
        if ($conn->query($sql)) {
            $_SESSION['mensaje'] = "Tipo de vehículo eliminado";
        }
        header("Location: tipos-vehiculos.php");
        exit();
    }
}

// Obtener todos los tipos
$sql = "SELECT * FROM tipos_vehiculos ORDER BY orden, nombre";
$result = $conn->query($sql);
$tipos = [];
while ($row = $result->fetch_assoc()) {
    $tipos[] = $row;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Tipos de Vehículos</title>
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
                <h4>Tipos de Vehículos</h4>
            </div>
        </div>
        
        <div class="content-wrapper">
            
            <?php if($mensaje): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <?php echo $mensaje; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <div class="row mb-3">
                <div class="col-md-12">
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalNuevo">
                        <i class="bi bi-plus-circle me-2"></i>Nuevo Tipo de Vehículo
                    </button>
                </div>
            </div>
            
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Nombre</th>
                                    <th>Capacidad</th>
                                    <th>Descripción</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($tipos as $t): ?>
                                <tr>
                                    <td><strong><?php echo $t['nombre']; ?></strong></td>
                                    <td><?php echo $t['capacidad_pasajeros']; ?> pasajeros</td>
                                    <td><?php echo $t['descripcion']; ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo $t['activo'] ? 'success' : 'secondary'; ?>">
                                            <?php echo $t['activo'] ? 'Activo' : 'Inactivo'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-info" onclick="editarTipo(<?php echo htmlspecialchars(json_encode($t)); ?>)">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <button class="btn btn-sm btn-danger" onclick="eliminarTipo(<?php echo $t['id']; ?>, '<?php echo $t['nombre']; ?>')">
                                            <i class="bi bi-trash"></i>
                                        </button>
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
    
    <!-- Modal Nuevo -->
    <div class="modal fade" id="modalNuevo" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Nuevo Tipo de Vehículo</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="accion" value="crear">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Nombre:</label>
                            <input type="text" class="form-control" name="nombre" required>
                            <small class="text-muted">Ej: SEDAN, SUV, VAN</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Capacidad de Pasajeros:</label>
                            <input type="number" class="form-control" name="capacidad_pasajeros" min="1" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Descripción:</label>
                            <textarea class="form-control" name="descripcion" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Crear</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Modal Editar -->
    <div class="modal fade" id="modalEditar" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Editar Tipo de Vehículo</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="accion" value="editar">
                    <input type="hidden" name="id" id="edit_id">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Nombre:</label>
                            <input type="text" class="form-control" name="nombre" id="edit_nombre" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Capacidad de Pasajeros:</label>
                            <input type="number" class="form-control" name="capacidad_pasajeros" id="edit_capacidad" min="1" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Descripción:</label>
                            <textarea class="form-control" name="descripcion" id="edit_descripcion" rows="2"></textarea>
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="activo" id="edit_activo">
                                <label class="form-check-label">Activo</label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Actualizar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Form Eliminar -->
    <form method="POST" id="formEliminar">
        <input type="hidden" name="accion" value="eliminar">
        <input type="hidden" name="id" id="delete_id">
    </form>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/scripts.js"></script>
    <script>
    function editarTipo(tipo) {
        document.getElementById('edit_id').value = tipo.id;
        document.getElementById('edit_nombre').value = tipo.nombre;
        document.getElementById('edit_capacidad').value = tipo.capacidad_pasajeros;
        document.getElementById('edit_descripcion').value = tipo.descripcion;
        document.getElementById('edit_activo').checked = tipo.activo == 1;
        
        new bootstrap.Modal(document.getElementById('modalEditar')).show();
    }
    
    function eliminarTipo(id, nombre) {
        if (confirm('¿Eliminar tipo de vehículo: ' + nombre + '?')) {
            document.getElementById('delete_id').value = id;
            document.getElementById('formEliminar').submit();
        }
    }
    </script>
</body>
</html>
