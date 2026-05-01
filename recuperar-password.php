<?php
session_start();
require_once 'config/database.php';

$mensaje = '';
$error = '';
$paso = 1; // 1: solicitar email, 2: verificar código, 3: nueva contraseña

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['solicitar_codigo'])) {
        $email = limpiar_dato($_POST['email']);
        
        // Verificar si el email existe
        $sql = "SELECT id, nombre, apellido, username FROM usuarios WHERE email = ? AND estado = 'activo'";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $resultado = $stmt->get_result();
        
        if ($resultado->num_rows == 1) {
            $usuario = $resultado->fetch_assoc();
            
            // Generar código de 6 dígitos
            $codigo = rand(100000, 999999);
            
            // Guardar en sesión (en producción, enviar por email y guardar en BD)
            $_SESSION['recuperacion_codigo'] = $codigo;
            $_SESSION['recuperacion_email'] = $email;
            $_SESSION['recuperacion_usuario_id'] = $usuario['id'];
            $_SESSION['recuperacion_expira'] = time() + 600; // 10 minutos
            
            $mensaje = "Código de recuperación: <strong>$codigo</strong><br><small>(En producción se enviará por email)</small>";
            $paso = 2;
        } else {
            $error = "El correo electrónico no está registrado o la cuenta está inactiva";
        }
        $stmt->close();
    }
    
    if (isset($_POST['verificar_codigo'])) {
        $codigo_ingresado = limpiar_dato($_POST['codigo']);
        
        if (!isset($_SESSION['recuperacion_codigo'])) {
            $error = "Sesión expirada. Por favor, solicite un nuevo código";
            $paso = 1;
        } elseif (time() > $_SESSION['recuperacion_expira']) {
            $error = "El código ha expirado. Por favor, solicite uno nuevo";
            unset($_SESSION['recuperacion_codigo'], $_SESSION['recuperacion_email'], $_SESSION['recuperacion_usuario_id'], $_SESSION['recuperacion_expira']);
            $paso = 1;
        } elseif ($codigo_ingresado == $_SESSION['recuperacion_codigo']) {
            $mensaje = "Código verificado correctamente. Ingrese su nueva contraseña";
            $paso = 3;
        } else {
            $error = "El código ingresado es incorrecto";
            $paso = 2;
        }
    }
    
    if (isset($_POST['cambiar_password'])) {
        $nueva_password = $_POST['nueva_password'];
        $confirmar_password = $_POST['confirmar_password'];
        
        if (empty($nueva_password) || empty($confirmar_password)) {
            $error = "Por favor complete todos los campos";
            $paso = 3;
        } elseif (strlen($nueva_password) < 6) {
            $error = "La contraseña debe tener al menos 6 caracteres";
            $paso = 3;
        } elseif ($nueva_password !== $confirmar_password) {
            $error = "Las contraseñas no coinciden";
            $paso = 3;
        } else {
            $password_hash = password_hash($nueva_password, PASSWORD_DEFAULT);
            $usuario_id = $_SESSION['recuperacion_usuario_id'];
            
            $sql = "UPDATE usuarios SET password = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("si", $password_hash, $usuario_id);
            
            if ($stmt->execute()) {
                // Limpiar sesión de recuperación
                unset($_SESSION['recuperacion_codigo'], $_SESSION['recuperacion_email'], $_SESSION['recuperacion_usuario_id'], $_SESSION['recuperacion_expira']);
                
                $mensaje = "Contraseña actualizada correctamente. Redirigiendo al login...";
                header("refresh:3;url=login.php");
            } else {
                $error = "Error al actualizar la contraseña";
                $paso = 3;
            }
            $stmt->close();
        }
    }
} else {
    // Verificar si hay una sesión de recuperación activa
    if (isset($_SESSION['recuperacion_codigo'])) {
        if (time() > $_SESSION['recuperacion_expira']) {
            unset($_SESSION['recuperacion_codigo'], $_SESSION['recuperacion_email'], $_SESSION['recuperacion_usuario_id'], $_SESSION['recuperacion_expira']);
            $error = "La sesión ha expirado";
            $paso = 1;
        } else {
            $paso = 2;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Contraseña - Sistema de Transporte</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/styles.css">
</head>
<body class="login-body">
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <div class="login-icon">
                    <i class="bi bi-shield-lock-fill"></i>
                </div>
                <h2>Recuperar Contraseña</h2>
                <p class="text-muted">
                    <?php 
                    if ($paso == 1) echo "Ingrese su correo electrónico";
                    elseif ($paso == 2) echo "Ingrese el código de verificación";
                    else echo "Ingrese su nueva contraseña";
                    ?>
                </p>
            </div>
            
            <!-- Indicador de pasos -->
            <div class="steps-indicator mb-4">
                <div class="step <?php echo $paso >= 1 ? 'active' : ''; ?>">
                    <div class="step-number">1</div>
                    <small>Email</small>
                </div>
                <div class="step-line <?php echo $paso >= 2 ? 'active' : ''; ?>"></div>
                <div class="step <?php echo $paso >= 2 ? 'active' : ''; ?>">
                    <div class="step-number">2</div>
                    <small>Código</small>
                </div>
                <div class="step-line <?php echo $paso >= 3 ? 'active' : ''; ?>"></div>
                <div class="step <?php echo $paso >= 3 ? 'active' : ''; ?>">
                    <div class="step-number">3</div>
                    <small>Nueva Contraseña</small>
                </div>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if ($mensaje): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    <?php echo $mensaje; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if ($paso == 1): ?>
            <!-- PASO 1: Solicitar email -->
            <form method="POST" action="">
                <div class="mb-3">
                    <label for="email" class="form-label">
                        <i class="bi bi-envelope-fill me-2"></i>Correo Electrónico
                    </label>
                    <input type="email" class="form-control" id="email" name="email" 
                           placeholder="correo@ejemplo.com" required autofocus>
                </div>
                
                <button type="submit" name="solicitar_codigo" class="btn btn-primary w-100 btn-login">
                    <i class="bi bi-send me-2"></i>Enviar Código
                </button>
            </form>
            <?php elseif ($paso == 2): ?>
            <!-- PASO 2: Verificar código -->
            <form method="POST" action="">
                <div class="mb-3">
                    <label for="codigo" class="form-label">
                        <i class="bi bi-key-fill me-2"></i>Código de Verificación
                    </label>
                    <input type="text" class="form-control text-center" id="codigo" name="codigo" 
                           placeholder="000000" maxlength="6" required autofocus 
                           style="font-size: 24px; letter-spacing: 10px;">
                    <small class="text-muted">Ingrese el código de 6 dígitos</small>
                </div>
                
                <button type="submit" name="verificar_codigo" class="btn btn-primary w-100 btn-login">
                    <i class="bi bi-check-circle me-2"></i>Verificar Código
                </button>
            </form>
            <?php else: ?>
            <!-- PASO 3: Nueva contraseña -->
            <form method="POST" action="">
                <div class="mb-3">
                    <label for="nueva_password" class="form-label">
                        <i class="bi bi-lock-fill me-2"></i>Nueva Contraseña
                    </label>
                    <div class="input-group">
                        <input type="password" class="form-control" id="nueva_password" name="nueva_password" 
                               placeholder="Mínimo 6 caracteres" required>
                        <button class="btn btn-outline-secondary" type="button" id="toggleNuevaPassword">
                            <i class="bi bi-eye-fill"></i>
                        </button>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="confirmar_password" class="form-label">
                        <i class="bi bi-lock-fill me-2"></i>Confirmar Contraseña
                    </label>
                    <div class="input-group">
                        <input type="password" class="form-control" id="confirmar_password" name="confirmar_password" 
                               placeholder="Repita la contraseña" required>
                        <button class="btn btn-outline-secondary" type="button" id="toggleConfirmarPassword">
                            <i class="bi bi-eye-fill"></i>
                        </button>
                    </div>
                </div>
                
                <button type="submit" name="cambiar_password" class="btn btn-primary w-100 btn-login">
                    <i class="bi bi-check-circle me-2"></i>Cambiar Contraseña
                </button>
            </form>
            <?php endif; ?>
            
            <div class="login-footer">
                <a href="login.php" class="text-decoration-none">
                    <i class="bi bi-arrow-left me-1"></i>Volver al Login
                </a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle password visibility
        ['toggleNuevaPassword', 'toggleConfirmarPassword'].forEach(id => {
            const button = document.getElementById(id);
            if (button) {
                button.addEventListener('click', function() {
                    const inputId = id === 'toggleNuevaPassword' ? 'nueva_password' : 'confirmar_password';
                    const input = document.getElementById(inputId);
                    const icon = this.querySelector('i');
                    
                    if (input.type === 'password') {
                        input.type = 'text';
                        icon.classList.remove('bi-eye-fill');
                        icon.classList.add('bi-eye-slash-fill');
                    } else {
                        input.type = 'password';
                        icon.classList.remove('bi-eye-slash-fill');
                        icon.classList.add('bi-eye-fill');
                    }
                });
            }
        });
        
        // Auto-focus en código y validar solo números
        const codigoInput = document.getElementById('codigo');
        if (codigoInput) {
            codigoInput.addEventListener('input', function() {
                this.value = this.value.replace(/[^0-9]/g, '');
            });
        }
    </script>
    
    <style>
        .steps-indicator {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 20px;
        }
        
        .step {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 5px;
        }
        
        .step-number {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #e5e7eb;
            color: #6b7280;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .step.active .step-number {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
        }
        
        .step small {
            font-size: 11px;
            color: #6b7280;
        }
        
        .step-line {
            flex: 1;
            height: 2px;
            background: #e5e7eb;
            margin: 0 10px;
            margin-bottom: 20px;
            transition: all 0.3s;
        }
        
        .step-line.active {
            background: var(--primary-color);
        }
    </style>
</body>
</html>