<?php
session_start();
require_once 'config/database.php';

verificar_sesion();
verificar_rol(['administrador', 'secretaria']);

$error = '';
$editar = false;
$cliente = null;

if (isset($_GET['id'])) {
    $editar = true;
    $id = (int)$_GET['id'];
    
    $sql = "SELECT c.*, u.nombre, u.apellido, u.email, u.telefono, u.username, u.estado
            FROM clientes c
            INNER JOIN usuarios u ON c.usuario_id = u.id
            WHERE c.id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->bind_result($cid, $uid, $tipo, $empresa, $nit, $direccion, $ciudad, $credito_disp, 
                       $limite_cred, $saldo_pend, $calif, $notas, $nombre, $apellido, $email, $telefono, $username, $estado);
    
    if ($stmt->fetch()) {
        $cliente = compact('cid', 'uid', 'tipo', 'empresa', 'nit', 'direccion', 'ciudad', 
                          'credito_disp', 'limite_cred', 'saldo_pend', 'calif', 'notas',
                          'nombre', 'apellido', 'email', 'telefono', 'username', 'estado');
    }
    $stmt->close();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre = limpiar_dato($_POST['nombre']);
    $apellido = limpiar_dato($_POST['apellido']);
    $email = limpiar_dato($_POST['email']);
    $telefono = limpiar_dato($_POST['telefono']);
    $tipo_cliente = limpiar_dato($_POST['tipo_cliente']);
    $empresa = limpiar_dato($_POST['empresa']);
    $nit = limpiar_dato($_POST['nit']);
    $direccion = limpiar_dato($_POST['direccion']);
    $ciudad = limpiar_dato($_POST['ciudad']);
    $limite_credito = (float)$_POST['limite_credito'];
    $notas = limpiar_dato($_POST['notas']);
    $estado = limpiar_dato($_POST['estado']);
    
    // ⭐ AUTOMÁTICOS (igual que conductores)
    $username = $email; // Username = Email
    $password = $nit;   // Password = NIT/Cédula
    
    if (empty($nombre) || empty($apellido) || empty($email) || empty($nit)) {
        $error = "Complete los campos obligatorios (*)";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Email inválido";
    } else {
        // Validar email único
        if ($editar) {
            $sql = "SELECT id FROM usuarios WHERE username = ? AND id != ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("si", $username, $cliente['uid']);
        } else {
            $sql = "SELECT id FROM usuarios WHERE username = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $username);
        }
        $stmt->execute();
        $stmt->bind_result($existe_id);
        if ($stmt->fetch()) {
            $error = "El email ya está registrado";
        }
        $stmt->close();
        
        if (!$error) {
            $conn->begin_transaction();
            try {
                if ($editar) {
                    // Actualizar usuario (siempre actualiza password con NIT actual)
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $sql = "UPDATE usuarios SET nombre=?, apellido=?, email=?, telefono=?, username=?, password=?, estado=? WHERE id=?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("sssssssi", $nombre, $apellido, $email, $telefono, $username, $hash, $estado, $cliente['uid']);
                    $stmt->execute();
                    
                    // Actualizar cliente
                    $sql = "UPDATE clientes SET tipo_cliente=?, empresa=?, nit=?, direccion=?, ciudad=?, limite_credito=?, notas=? WHERE id=?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("sssssdsi", $tipo_cliente, $empresa, $nit, $direccion, $ciudad, $limite_credito, $notas, $cliente['cid']);
                    $stmt->execute();
                    
                    $mensaje = "Cliente actualizado";
                } else {
                    // Crear usuario
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $rol = 'cliente';
                    $sql = "INSERT INTO usuarios (nombre, apellido, email, telefono, username, password, rol, estado) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("ssssssss", $nombre, $apellido, $email, $telefono, $username, $hash, $rol, $estado);
                    $stmt->execute();
                    $uid = $conn->insert_id;
                    
                    // Crear cliente
                    $sql = "INSERT INTO clientes (usuario_id, tipo_cliente, empresa, nit, direccion, ciudad, limite_credito, notas) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("isssssds", $uid, $tipo_cliente, $empresa, $nit, $direccion, $ciudad, $limite_credito, $notas);
                    $stmt->execute();
                    
                    $mensaje = "Cliente creado";
                }
                
                $conn->commit();
                $_SESSION['mensaje'] = $mensaje . " correctamente";
                header("Location: clientes.php");
                exit();
            } catch (Exception $e) {
                $conn->rollback();
                $error = "Error: " . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $editar ? 'Editar' : 'Nuevo'; ?> Cliente</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/styles.css">
    
    <!-- ⭐ intl-tel-input -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/intl-tel-input@19.5.6/build/css/intlTelInput.css">
    
    <style>
        .required::after { content: " *"; color: red; }
        .iti { width: 100%; }
        .iti__flag-container { z-index: 10; }
    </style>
</head>
<body>
    <?php include 'includes/menu.php'; ?>
    
    <div class="main-content">
        <div class="top-navbar">
            <button class="btn-toggle-sidebar" id="toggleSidebar"><i class="bi bi-list"></i></button>
            <div class="navbar-title"><h4><?php echo $editar ? 'Editar' : 'Nuevo'; ?> Cliente</h4></div>
            <div class="navbar-actions">
                <a href="clientes.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-2"></i>Volver</a>
            </div>
        </div>
        
        <div class="content-wrapper">
            <?php if ($error): ?>
                <div class="alert alert-danger"><i class="bi bi-exclamation-triangle me-2"></i><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="row g-4">
                    <div class="col-lg-8">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="bi bi-person me-2"></i>Información Personal</h5>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label required">Nombre</label>
                                        <input type="text" class="form-control" name="nombre" 
                                               value="<?php echo $cliente['nombre'] ?? ''; ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label required">Apellido</label>
                                        <input type="text" class="form-control" name="apellido" 
                                               value="<?php echo $cliente['apellido'] ?? ''; ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label required">Email</label>
                                        <input type="email" class="form-control" name="email" 
                                               value="<?php echo $cliente['email'] ?? ''; ?>" required>
                                        <small class="text-muted">Será el username</small>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Teléfono</label>
                                        <input type="tel" class="form-control" id="telefono" name="telefono_visual" 
                                               value="<?php echo $cliente['telefono'] ?? ''; ?>" 
                                               placeholder="+57 300 123 4567">
                                        <input type="hidden" name="telefono" id="telefono_completo">
                        
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="card mt-4">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="bi bi-building me-2"></i>Información del Cliente</h5>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label">Tipo de Cliente</label>
                                        <select class="form-select" name="tipo_cliente">
                                            <option value="personal" <?php echo ($cliente['tipo'] ?? 'personal') == 'personal' ? 'selected' : ''; ?>>Personal</option>
                                            <option value="corporativo" <?php echo ($cliente['tipo'] ?? '') == 'corporativo' ? 'selected' : ''; ?>>Corporativo</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Empresa</label>
                                        <input type="text" class="form-control" name="empresa" 
                                               value="<?php echo $cliente['empresa'] ?? ''; ?>">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label required">NIT / Cédula</label>
                                        <input type="text" class="form-control" name="nit" 
                                               value="<?php echo $cliente['nit'] ?? ''; ?>" required>
                                        <small class="text-muted">Será la contraseña</small>
                                    </div>
                                    <div class="col-md-8">
                                        <label class="form-label">Dirección</label>
                                        <input type="text" class="form-control" name="direccion" 
                                               value="<?php echo $cliente['direccion'] ?? ''; ?>">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Ciudad</label>
                                        <input type="text" class="form-control" name="ciudad" 
                                               value="<?php echo $cliente['ciudad'] ?? ''; ?>">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Notas</label>
                                        <textarea class="form-control" name="notas" rows="3"><?php echo $cliente['notas'] ?? ''; ?></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="bi bi-gear me-2"></i>Configuración</h5>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <label class="form-label">Estado</label>
                                    <select class="form-select" name="estado">
                                        <option value="activo" <?php echo ($cliente['estado'] ?? 'activo') == 'activo' ? 'selected' : ''; ?>>Activo</option>
                                        <option value="inactivo" <?php echo ($cliente['estado'] ?? '') == 'inactivo' ? 'selected' : ''; ?>>Inactivo</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Límite de Crédito</label>
                                    <div class="input-group">
                                        <span class="input-group-text">$</span>
                                        <input type="number" step="0.01" class="form-control" name="limite_credito" 
                                               value="<?php echo $cliente['limite_cred'] ?? 0; ?>">
                                    </div>
                                </div>
                                
                                <?php if ($editar): ?>
                                <div class="border-top pt-3">
                                    <h6>Información Financiera</h6>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Crédito Disponible:</span>
                                        <strong class="text-success">$<?php echo number_format($cliente['credito_disp'], 2); ?></strong>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Saldo Pendiente:</span>
                                        <strong class="text-danger">$<?php echo number_format($cliente['saldo_pend'], 2); ?></strong>
                                    </div>
                                    <div class="d-flex justify-content-between">
                                        <span>Calificación:</span>
                                        <strong><?php echo $cliente['calif'] ?? 'N/A'; ?></strong>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="card mt-3 bg-light">
                            <div class="card-body">
                                <h6 class="card-title"><i class="bi bi-info-circle me-2"></i>Información de Acceso</h6>
                                <p class="small mb-2">
                                    <strong>Usuario:</strong> Se genera automáticamente con el email<br>
                                    <strong>Contraseña:</strong> Se genera automáticamente con el NIT/Cédula
                                </p>
                                <p class="small text-muted mb-0">
                                    El cliente podrá cambiar su contraseña después de iniciar sesión
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card mt-4">
                    <div class="card-body text-end">
                        <a href="clientes.php" class="btn btn-secondary">
                            <i class="bi bi-x-circle me-2"></i>Cancelar
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-circle me-2"></i><?php echo $editar ? 'Actualizar' : 'Crear'; ?> Cliente
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/scripts.js"></script>
    
    <!-- ⭐ intl-tel-input JS -->
    <script src="https://cdn.jsdelivr.net/npm/intl-tel-input@19.5.6/build/js/intlTelInput.min.js"></script>
    
    <script>
    // ⭐ INICIALIZAR TELÉFONO CON BANDERAS
    const input = document.querySelector("#telefono");
    const iti = window.intlTelInput(input, {
        initialCountry: "co",
        preferredCountries: ["co", "ve", "us", "es"],
        separateDialCode: true,
        autoPlaceholder: "aggressive",
        formatOnDisplay: true,
        nationalMode: false,
        utilsScript: "https://cdn.jsdelivr.net/npm/intl-tel-input@19.5.6/build/js/utils.js"
    });
    
    // ⭐ AGREGAR + AUTOMÁTICAMENTE
    input.addEventListener('input', function(e) {
        let value = this.value.replace(/\D/g, ''); // Solo números
        if (value && !this.value.startsWith('+')) {
            this.value = '+' + value;
        }
    });
    
    // ⭐ AGREGAR + AL HACER FOCUS (campo vacío)
    input.addEventListener('focus', function() {
        if (!this.value) {
            this.value = '+';
        }
    });
    
    // Al enviar el formulario, guardar el teléfono completo
    document.querySelector('form').addEventListener('submit', function(e) {
        const fullNumber = iti.getNumber();
        document.getElementById('telefono_completo').value = fullNumber;
    });
    </script>
</body>
</html>