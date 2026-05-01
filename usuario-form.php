<?php
session_start();
require_once 'config/database.php';

verificar_sesion();
verificar_rol(['administrador']);

$mensaje = '';
$error = '';
$editar = false;
$usuario = null;

// EDITAR
if (isset($_GET['id'])) {
    $editar = true;
    $id = (int)$_GET['id'];
    
    // SELECT específico con 13 campos exactos
    $sql = "SELECT id, nombre, apellido, email, telefono, username, password, rol, estado, 
            foto_perfil, fecha_registro, ultimo_acceso, ip_ultimo_acceso
            FROM usuarios WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    
    // 13 variables para 13 campos
    $stmt->bind_result($uid, $nombre, $apellido, $email, $telefono, $username, $password, 
                       $rol, $estado, $foto_perfil, $fecha_registro, $ultimo_acceso, $ip_ultimo_acceso);
    
    if ($stmt->fetch()) {
        $usuario = [
            'id' => $uid,
            'nombre' => $nombre,
            'apellido' => $apellido,
            'email' => $email,
            'telefono' => $telefono,
            'username' => $username,
            'password' => $password,
            'rol' => $rol,
            'estado' => $estado,
            'foto_perfil' => $foto_perfil,
            'fecha_registro' => $fecha_registro,
            'ultimo_acceso' => $ultimo_acceso,
            'ip_ultimo_acceso' => $ip_ultimo_acceso
        ];
    } else {
        header("Location: usuarios.php");
        exit();
    }
    $stmt->close();
}

// PROCESAR FORMULARIO
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre = limpiar_dato($_POST['nombre']);
    $apellido = limpiar_dato($_POST['apellido']);
    $email = limpiar_dato($_POST['email']);
    $telefono = limpiar_dato($_POST['telefono']);
    $username = limpiar_dato($_POST['username']);
    $rol = limpiar_dato($_POST['rol']);
    $estado = limpiar_dato($_POST['estado']);
    $password = $_POST['password'] ?? '';
    
    // Validaciones
    if (empty($nombre) || empty($apellido) || empty($email) || empty($username) || empty($rol)) {
        $error = "Complete todos los campos obligatorios (*)";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Email inválido";
    } elseif (!$editar && empty($password)) {
        $error = "Password obligatorio para nuevos usuarios";
    } else {
        // Verificar username único
        $username_existe = false;
        
        if ($editar) {
            $sql_check = "SELECT COUNT(*) as total FROM usuarios WHERE username = ? AND id != ?";
            $stmt_check = $conn->prepare($sql_check);
            $stmt_check->bind_param("si", $username, $id);
        } else {
            $sql_check = "SELECT COUNT(*) as total FROM usuarios WHERE username = ?";
            $stmt_check = $conn->prepare($sql_check);
            $stmt_check->bind_param("s", $username);
        }
        
        $stmt_check->execute();
        $stmt_check->bind_result($total);
        $stmt_check->fetch();
        
        if ($total > 0) {
            $username_existe = true;
        }
        $stmt_check->close();
        
        if ($username_existe) {
            $error = "El username ya existe";
        } else {
            if ($editar) {
                // ACTUALIZAR
                if (!empty($password)) {
                    $password_hash = password_hash($password, PASSWORD_DEFAULT);
                    $sql = "UPDATE usuarios SET nombre=?, apellido=?, email=?, telefono=?, 
                            username=?, password=?, rol=?, estado=? WHERE id=?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("ssssssssi", $nombre, $apellido, $email, $telefono, 
                                     $username, $password_hash, $rol, $estado, $id);
                } else {
                    $sql = "UPDATE usuarios SET nombre=?, apellido=?, email=?, telefono=?, 
                            username=?, rol=?, estado=? WHERE id=?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("sssssssi", $nombre, $apellido, $email, $telefono, 
                                     $username, $rol, $estado, $id);
                }
                
                if ($stmt->execute()) {
                    $_SESSION['mensaje'] = "Usuario actualizado correctamente";
                    header("Location: usuarios.php");
                    exit();
                } else {
                    $error = "Error al actualizar: " . $stmt->error;
                }
                $stmt->close();
                
            } else {
                // CREAR
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $sql = "INSERT INTO usuarios (nombre, apellido, email, telefono, username, password, rol, estado) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssssssss", $nombre, $apellido, $email, $telefono, 
                                 $username, $password_hash, $rol, $estado);
                
                if ($stmt->execute()) {
                    $_SESSION['mensaje'] = "Usuario creado correctamente";
                    header("Location: usuarios.php");
                    exit();
                } else {
                    $error = "Error al crear: " . $stmt->error;
                }
                $stmt->close();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title><?php echo $editar ? 'Editar' : 'Nuevo'; ?> Usuario</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/styles.css">
    <style>
        .required::after { content: " *"; color: red; }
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
                <h4><?php echo $editar ? 'Editar' : 'Nuevo'; ?> Usuario</h4>
            </div>
        </div>
        
        <div class="content-wrapper">
            
            <?php if($error): ?>
                <div class="alert alert-danger alert-dismissible">
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-body">
                    <form method="POST" class="needs-validation" novalidate>
                        
                        <div class="row g-3">
                            
                            <div class="col-md-6">
                                <label class="form-label required">Nombre</label>
                                <input type="text" class="form-control" name="nombre" 
                                       value="<?php echo $usuario['nombre'] ?? ''; ?>" required>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label required">Apellido</label>
                                <input type="text" class="form-control" name="apellido" 
                                       value="<?php echo $usuario['apellido'] ?? ''; ?>" required>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label required">Email</label>
                                <input type="email" class="form-control" name="email" 
                                       value="<?php echo $usuario['email'] ?? ''; ?>" required>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">Teléfono</label>
                                <input type="text" class="form-control" name="telefono" 
                                       value="<?php echo $usuario['telefono'] ?? ''; ?>">
                            </div>
                            
                            <div class="col-md-4">
                                <label class="form-label required">Username</label>
                                <input type="text" class="form-control" name="username" 
                                       value="<?php echo $usuario['username'] ?? ''; ?>" required>
                            </div>
                            
                            <div class="col-md-4">
                                <label class="form-label <?php echo !$editar?'required':''; ?>">Password</label>
                                <input type="password" class="form-control" name="password" 
                                       <?php echo !$editar?'required':''; ?>>
                                <?php if($editar): ?>
                                    <small class="text-muted">Dejar vacío para no cambiar</small>
                                <?php endif; ?>
                            </div>
                            
                            <div class="col-md-4">
                                <label class="form-label required">Rol</label>
                                <select class="form-select" name="rol" required>
                                    <option value="">Seleccione</option>
                                    <option value="administrador" <?php echo ($usuario['rol']??'')==='administrador'?'selected':''; ?>>Administrador</option>
                                    <option value="secretaria" <?php echo ($usuario['rol']??'')==='secretaria'?'selected':''; ?>>Secretaria</option>
                                    <option value="conductor" <?php echo ($usuario['rol']??'')==='conductor'?'selected':''; ?>>Conductor</option>
                                    <option value="cliente" <?php echo ($usuario['rol']??'')==='cliente'?'selected':''; ?>>Cliente</option>
                                </select>
                            </div>
                            
                            <div class="col-md-12">
                                <label class="form-label required">Estado</label>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="estado" 
                                           id="estado_activo" value="activo" 
                                           <?php echo ($usuario['estado']??'activo')==='activo'?'checked':''; ?>>
                                    <label class="form-check-label" for="estado_activo">
                                        <i class="bi bi-check-circle text-success"></i> Activo
                                    </label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="estado" 
                                           id="estado_inactivo" value="inactivo" 
                                           <?php echo ($usuario['estado']??'')==='inactivo'?'checked':''; ?>>
                                    <label class="form-check-label" for="estado_inactivo">
                                        <i class="bi bi-x-circle text-danger"></i> Inactivo
                                    </label>
                                </div>
                            </div>
                            
                            <?php if($editar && $usuario['fecha_registro']): ?>
                            <div class="col-md-12">
                                <div class="alert alert-info">
                                    <i class="bi bi-info-circle me-2"></i>
                                    <strong>Fecha registro:</strong> 
                                    <?php echo date('d/m/Y H:i', strtotime($usuario['fecha_registro'])); ?>
                                    
                                    <?php if($usuario['ultimo_acceso']): ?>
                                    <br>
                                    <strong>Último acceso:</strong> 
                                    <?php echo date('d/m/Y H:i', strtotime($usuario['ultimo_acceso'])); ?>
                                    <?php if($usuario['ip_ultimo_acceso']): ?>
                                        desde IP: <?php echo $usuario['ip_ultimo_acceso']; ?>
                                    <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <div class="col-md-12">
                                <hr>
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-check-circle me-2"></i>
                                    <?php echo $editar ? 'Actualizar' : 'Crear'; ?> Usuario
                                </button>
                                <a href="usuarios.php" class="btn btn-secondary">
                                    <i class="bi bi-x-circle me-2"></i>Cancelar
                                </a>
                            </div>
                            
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/scripts.js"></script>
</body>
</html>