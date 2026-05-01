<?php
session_start();
require_once 'config/database.php';

verificar_sesion();
verificar_rol(['administrador']);

$mensaje = '';
$error = '';

// Eliminar usuario
if (isset($_GET['eliminar']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    if ($id == $_SESSION['usuario_id']) {
        $error = "No puede eliminar su propio usuario";
    } else {
        $sql = "DELETE FROM usuarios WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            $mensaje = "Usuario eliminado correctamente";
        } else {
            $error = "Error al eliminar el usuario";
        }
        $stmt->close();
    }
}

// Cambiar estado
if (isset($_GET['cambiar_estado']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $nuevo_estado = $_GET['estado'] == 'activo' ? 'inactivo' : 'activo';
    
    $sql = "UPDATE usuarios SET estado = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $nuevo_estado, $id);
    
    if ($stmt->execute()) {
        $mensaje = "Estado actualizado correctamente";
    }
    $stmt->close();
}

// Obtener lista de usuarios
$buscar = isset($_GET['buscar']) ? limpiar_dato($_GET['buscar']) : '';
$rol_filtro = isset($_GET['rol']) ? limpiar_dato($_GET['rol']) : '';

$sql = "SELECT u.id, u.nombre, u.apellido, u.email, u.telefono, u.username, u.rol, u.estado, u.fecha_registro,
        CASE 
            WHEN u.rol = 'conductor' THEN c.estado_conductor
            ELSE NULL
        END as estado_conductor
        FROM usuarios u
        LEFT JOIN conductores c ON u.id = c.usuario_id
        WHERE 1=1";

if ($buscar != '') {
    $sql .= " AND (u.nombre LIKE '%$buscar%' OR u.apellido LIKE '%$buscar%' OR u.email LIKE '%$buscar%' OR u.username LIKE '%$buscar%')";
}

if ($rol_filtro != '') {
    $sql .= " AND u.rol = '$rol_filtro'";
}

$sql .= " ORDER BY u.fecha_registro DESC";
$resultado = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Usuarios - Sistema de Transporte</title>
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
                <h4>Gestión de Usuarios</h4>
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
            
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-people-fill me-2"></i>Lista de Usuarios</h5>
                    <a href="usuario-form.php" class="btn btn-primary">
                        <i class="bi bi-plus-circle me-2"></i>Nuevo Usuario
                    </a>
                </div>
                <div class="card-body">
                    <!-- Filtros -->
                    <form method="GET" class="row g-3 mb-4">
                        <div class="col-md-6">
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-search"></i></span>
                                <input type="text" class="form-control" name="buscar" 
                                       placeholder="Buscar por nombre, email o usuario..." 
                                       value="<?php echo $buscar; ?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <select class="form-select" name="rol">
                                <option value="">Todos los roles</option>
                                <option value="administrador" <?php echo $rol_filtro == 'administrador' ? 'selected' : ''; ?>>Administrador</option>
                                <option value="secretaria" <?php echo $rol_filtro == 'secretaria' ? 'selected' : ''; ?>>Secretaria</option>
                                <option value="conductor" <?php echo $rol_filtro == 'conductor' ? 'selected' : ''; ?>>Conductor</option>
                                <option value="cliente" <?php echo $rol_filtro == 'cliente' ? 'selected' : ''; ?>>Cliente</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-funnel me-1"></i>Filtrar
                            </button>
                        </div>
                    </form>
                    
                    <!-- Tabla -->
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Usuario</th>
                                    <th>Nombre Completo</th>
                                    <th>Email</th>
                                    <th>Teléfono</th>
                                    <th>Rol</th>
                                    <th>Estado</th>
                                    <th>Registro</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($resultado->num_rows > 0): ?>
                                    <?php while ($usuario = $resultado->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $usuario['id']; ?></td>
                                        <td>
                                            <strong><?php echo $usuario['username']; ?></strong>
                                        </td>
                                        <td><?php echo $usuario['nombre'] . ' ' . $usuario['apellido']; ?></td>
                                        <td>
                                            <i class="bi bi-envelope me-1"></i>
                                            <?php echo $usuario['email']; ?>
                                        </td>
                                        <td>
                                            <?php if ($usuario['telefono']): ?>
                                                <i class="bi bi-telephone me-1"></i>
                                                <?php echo $usuario['telefono']; ?>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php
                                            switch($usuario['rol']) {
                                                case 'administrador': $badge_class = 'bg-danger'; break;
                                                case 'secretaria': $badge_class = 'bg-info'; break;
                                                case 'conductor': $badge_class = 'bg-warning'; break;
                                                case 'cliente': $badge_class = 'bg-success'; break;
                                                default: $badge_class = 'bg-secondary';
                                            }
                                            ?>
                                            <span class="badge <?php echo $badge_class; ?>">
                                                <?php echo ucfirst($usuario['rol']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($usuario['estado'] == 'activo'): ?>
                                                <span class="badge bg-success">
                                                    <i class="bi bi-check-circle me-1"></i>Activo
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">
                                                    <i class="bi bi-x-circle me-1"></i>Inactivo
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <small><?php echo date('d/m/Y', strtotime($usuario['fecha_registro'])); ?></small>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="usuario-form.php?id=<?php echo $usuario['id']; ?>" 
                                                   class="btn btn-outline-primary" title="Editar">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                
                                                <a href="?cambiar_estado=1&id=<?php echo $usuario['id']; ?>&estado=<?php echo $usuario['estado']; ?>" 
                                                   class="btn btn-outline-warning" 
                                                   title="<?php echo $usuario['estado'] == 'activo' ? 'Desactivar' : 'Activar'; ?>"
                                                   onclick="return confirm('¿Cambiar el estado de este usuario?')">
                                                    <i class="bi bi-power"></i>
                                                </a>
                                                
                                                <?php if ($usuario['id'] != $_SESSION['usuario_id']): ?>
                                                <a href="?eliminar=1&id=<?php echo $usuario['id']; ?>" 
                                                   class="btn btn-outline-danger" title="Eliminar"
                                                   onclick="return confirm('¿Está seguro de eliminar este usuario?')">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="9" class="text-center py-4">
                                            <i class="bi bi-inbox" style="font-size: 48px; color: #ccc;"></i>
                                            <p class="text-muted mt-2">No se encontraron usuarios</p>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/scripts.js"></script>
</body>
</html>