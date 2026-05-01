<?php
session_start();
require_once 'config/database.php';
require_once 'registrar_conexion.php'; // ← AGREGADO

$error = '';

// Si ya está logueado, redirigir al dashboard
if (isset($_SESSION['usuario_id'])) {
    header("Location: dashboard.php");
    exit();
}

// Procesar login
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    // Buscar usuario por username O email
    $sql = "SELECT id, nombre, apellido, email, username, password, rol, estado 
            FROM usuarios 
            WHERE (username = ? OR email = ?) AND estado = 'activo'";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $username, $username);
    $stmt->execute();
    $stmt->bind_result($id, $nombre, $apellido, $email, $user, $hash, $rol, $estado);
    
    if ($stmt->fetch()) {
        $stmt->close();
        
        // Verificar contraseña
        if (password_verify($password, $hash)) {
            // Guardar en sesión
            $_SESSION['usuario_id'] = $id;
            $_SESSION['usuario_nombre'] = $nombre;
            $_SESSION['usuario_apellido'] = $apellido;
            $_SESSION['usuario_email'] = $email;
            $_SESSION['usuario_username'] = $user;
            $_SESSION['usuario_rol'] = $rol;
            
            // ← AGREGADO: Registrar conexión en historial
            registrarConexion($id, $conn);
            
            // Redirigir según rol
            switch($rol) {
                case 'administrador':
                case 'secretaria':
                    header("Location: dashboard.php");
                    break;
                case 'cliente':
                    header("Location: mis-reservas.php");
                    break;
                case 'conductor':
                    header("Location: mis-servicios.php");
                    break;
                default:
                    header("Location: dashboard.php");
            }
            exit();
        } else {
            $error = "Contraseña incorrecta";
        }
    } else {
        $stmt->close();
        $error = "Usuario no encontrado o inactivo";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistema VIP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            background: #1E2A44;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .login-container {
            max-width: 450px;
            width: 100%;
            padding: 20px;
        }
        .login-card {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        }
        .logo {
            text-align: center;
            margin-bottom: 30px;
        }
        .logo i {
            font-size: 4rem;
            color: #D4AF37;
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }
        .logo h2 {
            color: #333;
            margin-top: 15px;
            font-weight: 600;
        }
        .logo p {
            color: #666;
            font-size: 0.9rem;
        }
        .form-label {
            font-weight: 500;
            color: #555;
        }
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .btn-login {
            background: #D4AF37;
            border: none;
            padding: 12px;
            font-weight: 600;
            letter-spacing: 0.5px;
            transition: all 0.3s;
        }
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            background: #9d8021;
        }
        a.btn.btn-outline-primary {
          border-color: #D4AF37;
          color: #D4AF37;
        }
        a.btn.btn-outline-primary:hover {
            background: #9d8021;
            border-color: #fff;
          color: #fff;
        }
        .input-group-text {
            background: #f8f9fa;
            border-right: none;
            color: #D4AF37;
        }
        .form-control {
            border-left: none;
            padding-left: 0;
        }
        .alert {
            border-radius: 10px;
            border: none;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="logo">
                <i class="bi bi-shield-lock"></i>
                <h2>Sistema VIP</h2>
                <p class="text-muted">Gestión de Transportes</p>
            </div>
            
            <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <strong>Error:</strong> <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="mb-3">
                    <label class="form-label">
                        <i class="bi bi-person me-1"></i>
                        Usuario o Email
                    </label>
                    <div class="input-group">
                        <span class="input-group-text">
                            <i class="bi bi-person-circle"></i>
                        </span>
                        <input type="text" 
                               class="form-control" 
                               name="username" 
                               placeholder="admin o admin@sistema.com" 
                               required 
                               autofocus
                               autocomplete="username">
                    </div>
                    <small class="text-muted">Puedes usar tu usuario o email</small>
                </div>
                
                <div class="mb-4">
                    <label class="form-label">
                        <i class="bi bi-key me-1"></i>
                        Contraseña
                    </label>
                    <div class="input-group">
                        <span class="input-group-text">
                            <i class="bi bi-lock-fill"></i>
                        </span>
                        <input type="password" 
                               class="form-control" 
                               name="password" 
                               placeholder="Ingrese su contraseña" 
                               required
                               autocomplete="current-password"
                               id="password">
                        <span class="input-group-text" style="cursor: pointer;" onclick="togglePassword()">
                            <i class="bi bi-eye" id="toggleIcon"></i>
                        </span>
                    </div>
                </div>
                
                <div class="d-grid mb-3">
                    <button type="submit" class="btn btn-primary btn-lg btn-login">
                        <i class="bi bi-box-arrow-in-right me-2"></i>
                        Iniciar Sesión
                    </button>
                </div>
                
                <div class="text-center">
                    <small class="text-muted">
                        <i class="bi bi-shield-check me-1"></i>
                        Acceso para todos los roles
                    </small>
                </div>
            </form>
            
            <hr class="my-4">
            
            <div class="text-center">
                <a href="consulta-reserva.php" class="btn btn-outline-primary">
                    <i class="bi bi-search me-1"></i>
                    Consultar Reserva
                </a>
            </div>
        </div>
        
        <div class="text-center mt-4">
            <small class="text-white-50">
                © <?php echo date('Y'); ?> Sistema VIP - Transportes Ejecutivos
            </small>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.getElementById('toggleIcon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('bi-eye');
                toggleIcon.classList.add('bi-eye-slash');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('bi-eye-slash');
                toggleIcon.classList.add('bi-eye');
            }
        }
        
        document.querySelectorAll('.form-control').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.querySelectorAll('.input-group-text').forEach(icon => {
                    icon.style.borderColor = '#667eea';
                });
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.querySelectorAll('.input-group-text').forEach(icon => {
                    icon.style.borderColor = '#dee2e6';
                });
            });
        });
        
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
    </script>
</body>
</html>
