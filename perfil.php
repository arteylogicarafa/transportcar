<?php
session_start();
require_once 'config/database.php';
verificar_sesion();

$usuario_id = $_SESSION['usuario_id'];
$mensaje = $_SESSION['mensaje'] ?? '';
unset($_SESSION['mensaje']);
$error = '';

// Cargar datos del usuario
$sql = "SELECT u.*, 
        CASE 
            WHEN u.rol = 'cliente' THEN c.empresa
            WHEN u.rol = 'conductor' THEN cond.numero_licencia
            ELSE NULL
        END as info_adicional
        FROM usuarios u
        LEFT JOIN clientes c ON u.id = c.usuario_id AND u.rol = 'cliente'
        LEFT JOIN conductores cond ON u.id = cond.usuario_id AND u.rol = 'conductor'
        WHERE u.id = $usuario_id";

$result = $conn->query($sql);
$usuario = $result->fetch_assoc();

// Procesar actualización de perfil
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['actualizar_perfil'])) {
    $nombre = limpiar_dato($_POST['nombre']);
    $apellido = limpiar_dato($_POST['apellido']);
    $email = limpiar_dato($_POST['email']);
    $telefono = limpiar_dato($_POST['telefono']);
    
    if (empty($nombre) || empty($email)) {
        $error = "Nombre y email son obligatorios";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Email no válido";
    } else {
        // Verificar email único
        $sql = "SELECT id FROM usuarios WHERE email = '$email' AND id != $usuario_id";
        $r = $conn->query($sql);
        
        if ($r && $r->num_rows > 0) {
            $error = "El email ya está en uso";
        } else {
            $sql = "UPDATE usuarios SET nombre='$nombre', apellido='$apellido', email='$email', telefono='$telefono' WHERE id=$usuario_id";
            
            if ($conn->query($sql)) {
                $_SESSION['mensaje'] = "Perfil actualizado correctamente";
                header("Location: perfil.php");
                exit();
            } else {
                $error = "Error al actualizar: " . $conn->error;
            }
        }
    }
}

// Procesar cambio de contraseña
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['cambiar_password'])) {
    $password_actual = $_POST['password_actual'];
    $password_nueva = $_POST['password_nueva'];
    $password_confirmar = $_POST['password_confirmar'];
    
    if (empty($password_actual) || empty($password_nueva) || empty($password_confirmar)) {
        $error = "Complete todos los campos de contraseña";
    } elseif ($password_nueva !== $password_confirmar) {
        $error = "Las contraseñas nuevas no coinciden";
    } elseif (strlen($password_nueva) < 6) {
        $error = "La contraseña debe tener al menos 6 caracteres";
    } else {
        // Verificar contraseña actual
        if (password_verify($password_actual, $usuario['password'])) {
            $password_hash = password_hash($password_nueva, PASSWORD_DEFAULT);
            $sql = "UPDATE usuarios SET password='$password_hash' WHERE id=$usuario_id";
            
            if ($conn->query($sql)) {
                $_SESSION['mensaje'] = "Contraseña actualizada correctamente";
                header("Location: perfil.php");
                exit();
            } else {
                $error = "Error al actualizar contraseña";
            }
        } else {
            $error = "La contraseña actual es incorrecta";
        }
    }
}

// Estadísticas según rol
$stats = [];
if ($usuario['rol'] == 'conductor') {
    $sql = "SELECT 
            COUNT(*) as total_servicios,
            COALESCE(SUM(valor_total), 0) as total_generado,
            COALESCE(AVG(calificacion), 0) as calificacion_promedio
            FROM reservas 
            WHERE conductor_id IN (SELECT id FROM conductores WHERE usuario_id = $usuario_id)
            AND estado = 'completada'";
    $r = $conn->query($sql);
    $stats = $r->fetch_assoc();
} elseif ($usuario['rol'] == 'cliente') {
    $sql = "SELECT 
            COUNT(*) as total_reservas,
            COALESCE(SUM(valor_total), 0) as total_gastado,
            COALESCE(SUM(CASE WHEN estado_pago='pendiente' THEN valor_total ELSE 0 END), 0) as saldo_pendiente
            FROM reservas 
            WHERE cliente_id IN (SELECT id FROM clientes WHERE usuario_id = $usuario_id)";
    $r = $conn->query($sql);
    $stats = $r->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Mi Perfil</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/styles.css">
    <style>
        .profile-header {
            background: #D4AF37;
            color: white;
            padding: 40px 0;
            border-radius: 10px;
            margin-bottom: 30px;
        }
        i.bi.bi-person-fill {
            color: #D4AF37;
        }
        .avatar {
            width: 120px;
            height: 120px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            color: #667eea;
            margin: 0 auto 20px;
        }
        .stat-card {
            border-left: 4px solid #667eea;
        }
    </style>
</head>
<body>
    <?php include 'includes/menu.php'; ?>
    
    <div class="main-content">
        <div class="top-navbar">
            <button class="btn-toggle-sidebar" id="toggleSidebar"><i class="bi bi-list"></i></button>
            <div class="navbar-title"><h4><i class="bi bi-person-circle me-2"></i>Mi Perfil</h4></div>
        </div>
        
        <div class="content-wrapper">
            <?php if($mensaje): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <?php echo $mensaje; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <!-- Header del Perfil -->
            <div class="profile-header text-center">
                <div class="avatar">
                    <i class="bi bi-person-fill"></i>
                </div>
                <h2><?php echo $usuario['nombre'] . ' ' . $usuario['apellido']; ?></h2>
                <p class="mb-0">
                    <span class="badge bg-light text-dark">
                        <?php echo ucfirst($usuario['rol']); ?>
                    </span>
                    <?php if($usuario['info_adicional']): ?>
                        <span class="badge bg-light text-dark ms-2">
                            <?php echo $usuario['info_adicional']; ?>
                        </span>
                    <?php endif; ?>
                </p>
            </div>
            
            <!-- Estadísticas -->
            <?php if(!empty($stats)): ?>
            <div class="row mb-4">
                <?php if($usuario['rol'] == 'conductor'): ?>
                    <div class="col-md-4">
                        <div class="card stat-card">
                            <div class="card-body">
                                <h6 class="text-muted">Servicios Completados</h6>
                                <h3 class="mb-0"><?php echo $stats['total_servicios']; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card stat-card">
                            <div class="card-body">
                                <h6 class="text-muted">Total Generado</h6>
                                <h3 class="mb-0">$<?php echo number_format($stats['total_generado'], 0); ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card stat-card">
                            <div class="card-body">
                                <h6 class="text-muted">Calificación</h6>
                                <h3 class="mb-0">
                                    <?php echo number_format($stats['calificacion_promedio'], 1); ?> 
                                    <i class="bi bi-star-fill text-warning"></i>
                                </h3>
                            </div>
                        </div>
                    </div>
                <?php elseif($usuario['rol'] == 'cliente'): ?>
                    <div class="col-md-4">
                        <div class="card stat-card">
                            <div class="card-body">
                                <h6 class="text-muted">Total Reservas</h6>
                                <h3 class="mb-0"><?php echo $stats['total_reservas']; ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card stat-card">
                            <div class="card-body">
                                <h6 class="text-muted">Total Gastado</h6>
                                <h3 class="mb-0">$<?php echo number_format($stats['total_gastado'], 0); ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card stat-card">
                            <div class="card-body">
                                <h6 class="text-muted">Saldo Pendiente</h6>
                                <h3 class="mb-0">$<?php echo number_format($stats['saldo_pendiente'], 0); ?></h3>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            
            <div class="row">
                <!-- Datos del Perfil -->
                <div class="col-md-6">
                    <div class="card mb-3">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="bi bi-person me-2"></i>Información Personal</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="mb-3">
                                    <label class="form-label">Nombre *</label>
                                    <input type="text" class="form-control" name="nombre" 
                                           value="<?php echo htmlspecialchars($usuario['nombre']); ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Apellido *</label>
                                    <input type="text" class="form-control" name="apellido" 
                                           value="<?php echo htmlspecialchars($usuario['apellido']); ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Email *</label>
                                    <input type="email" class="form-control" name="email" 
                                           value="<?php echo htmlspecialchars($usuario['email']); ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Teléfono</label>
                                    <input type="tel" class="form-control" name="telefono" 
                                           value="<?php echo htmlspecialchars($usuario['telefono']); ?>">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Usuario</label>
                                    <input type="text" class="form-control" 
                                           value="<?php echo htmlspecialchars($usuario['username']); ?>" disabled>
                                    <small class="text-muted">El usuario no se puede modificar</small>
                                </div>
                                <button type="submit" name="actualizar_perfil" class="btn btn-primary">
                                    <i class="bi bi-save me-2"></i>Guardar Cambios
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- Cambiar Contraseña -->
                <div class="col-md-6">
                    <div class="card mb-3">
                        <div class="card-header bg-warning">
                            <h5 class="mb-0"><i class="bi bi-shield-lock me-2"></i>Cambiar Contraseña</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="mb-3">
                                    <label class="form-label">Contraseña Actual *</label>
                                    <input type="password" class="form-control" name="password_actual" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Nueva Contraseña *</label>
                                    <input type="password" class="form-control" name="password_nueva" 
                                           minlength="6" required>
                                    <small class="text-muted">Mínimo 6 caracteres</small>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Confirmar Nueva Contraseña *</label>
                                    <input type="password" class="form-control" name="password_confirmar" 
                                           minlength="6" required>
                                </div>
                                <button type="submit" name="cambiar_password" class="btn btn-warning">
                                    <i class="bi bi-key me-2"></i>Cambiar Contraseña
                                </button>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Información de Cuenta -->
                    <div class="card">
                        <div class="card-header bg-secondary text-white">
                            <h5 class="mb-0"><i class="bi bi-info-circle me-2"></i>Información de Cuenta</h5>
                        </div>
                        <div class="card-body">
                            <table class="table table-sm mb-0">
                                <tr>
                                    <td>Estado</td>
                                    <td>
                                        <span class="badge bg-<?php echo $usuario['estado']=='activo'?'success':'danger'; ?>">
                                            <?php echo ucfirst($usuario['estado']); ?>
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td>Rol</td>
                                    <td><strong><?php echo ucfirst($usuario['rol']); ?></strong></td>
                                </tr>
                                <tr>
                                    <td>Fecha Registro</td>
                                    <td><?php echo date('d/m/Y', strtotime($usuario['fecha_registro'])); ?></td>
                                </tr>
                                <?php if($usuario['ultimo_acceso']): ?>
                                <tr>
                                    <td>Último Acceso</td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($usuario['ultimo_acceso'])); ?></td>
                                </tr>
                                <?php endif; ?>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/scripts.js"></script>
</body>
</html>
