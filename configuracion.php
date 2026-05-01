<?php
session_start();
require_once 'config/database.php';
verificar_sesion();
verificar_rol(['administrador']);

$mensaje = $_SESSION['mensaje'] ?? '';
unset($_SESSION['mensaje']);
$error = '';

// Cargar configuración actual
$config = [];
$result = $conn->query("SELECT * FROM configuracion");
if ($result) {
    while($row = $result->fetch_assoc()) {
        $config[$row['clave']] = $row['valor'];
    }
}

// Procesar actualización
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $updates = [
        'empresa_nombre' => limpiar_dato($_POST['empresa_nombre'] ?? ''),
        'empresa_rif' => limpiar_dato($_POST['empresa_rif'] ?? ''),
        'empresa_telefono' => limpiar_dato($_POST['empresa_telefono'] ?? ''),
        'empresa_email' => limpiar_dato($_POST['empresa_email'] ?? ''),
        'empresa_direccion' => limpiar_dato($_POST['empresa_direccion'] ?? ''),
        'empresa_ciudad' => limpiar_dato($_POST['empresa_ciudad'] ?? ''),
        'empresa_pais' => limpiar_dato($_POST['empresa_pais'] ?? ''),
        'moneda' => limpiar_dato($_POST['moneda'] ?? 'USD'),
        'comision_conductor' => floatval($_POST['comision_conductor'] ?? 20),
        'iva_porcentaje' => floatval($_POST['iva_porcentaje'] ?? 0),
        'tiempo_espera_minutos' => intval($_POST['tiempo_espera_minutos'] ?? 15),
        'km_adicional_precio' => floatval($_POST['km_adicional_precio'] ?? 0),
        'notificaciones_email' => isset($_POST['notificaciones_email']) ? '1' : '0',
        'notificaciones_sms' => isset($_POST['notificaciones_sms']) ? '1' : '0',
        'mantenimiento_km' => intval($_POST['mantenimiento_km'] ?? 5000),
        'backup_automatico' => isset($_POST['backup_automatico']) ? '1' : '0'
    ];
    
    foreach($updates as $clave => $valor) {
        // Verificar si existe
        $sql = "SELECT id FROM configuracion WHERE clave = '$clave'";
        $r = $conn->query($sql);
        
        if ($r && $r->num_rows > 0) {
            // Actualizar
            $conn->query("UPDATE configuracion SET valor = '$valor' WHERE clave = '$clave'");
        } else {
            // Insertar
            $conn->query("INSERT INTO configuracion (clave, valor) VALUES ('$clave', '$valor')");
        }
    }
    
    $_SESSION['mensaje'] = "Configuración actualizada correctamente";
    header("Location: configuracion.php");
    exit();
}

// Valores por defecto si no existen
$defaults = [
    'empresa_nombre' => 'Transporte VIP',
    'empresa_rif' => '',
    'empresa_telefono' => '',
    'empresa_email' => '',
    'empresa_direccion' => '',
    'empresa_ciudad' => '',
    'empresa_pais' => 'España',
    'moneda' => 'EUR',
    'comision_conductor' => '20',
    'iva_porcentaje' => '0',
    'tiempo_espera_minutos' => '15',
    'km_adicional_precio' => '0',
    'notificaciones_email' => '1',
    'notificaciones_sms' => '0',
    'mantenimiento_km' => '5000',
    'backup_automatico' => '0'
];

foreach($defaults as $k => $v) {
    if (!isset($config[$k])) {
        $config[$k] = $v;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Configuración</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <?php include 'includes/menu.php'; ?>
    
    <div class="main-content">
        <div class="top-navbar">
            <button class="btn-toggle-sidebar" id="toggleSidebar"><i class="bi bi-list"></i></button>
            <div class="navbar-title"><h4><i class="bi bi-gear me-2"></i>Configuración del Sistema</h4></div>
        </div>
        
        <div class="content-wrapper">
            <?php if($mensaje): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <?php echo $mensaje; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <form method="POST">
                <!-- Información de la Empresa -->
                <div class="card mb-3">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-building me-2"></i>Información de la Empresa</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Nombre de la Empresa *</label>
                                <input type="text" class="form-control" name="empresa_nombre" 
                                       value="<?php echo htmlspecialchars($config['empresa_nombre']); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">RIF/NIT</label>
                                <input type="text" class="form-control" name="empresa_rif" 
                                       value="<?php echo htmlspecialchars($config['empresa_rif']); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Teléfono</label>
                                <input type="tel" class="form-control" name="empresa_telefono" 
                                       value="<?php echo htmlspecialchars($config['empresa_telefono']); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" name="empresa_email" 
                                       value="<?php echo htmlspecialchars($config['empresa_email']); ?>">
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Dirección</label>
                                <input type="text" class="form-control" name="empresa_direccion" 
                                       value="<?php echo htmlspecialchars($config['empresa_direccion']); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Ciudad</label>
                                <input type="text" class="form-control" name="empresa_ciudad" 
                                       value="<?php echo htmlspecialchars($config['empresa_ciudad']); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">País</label>
                                <input type="text" class="form-control" name="empresa_pais" 
                                       value="<?php echo htmlspecialchars($config['empresa_pais']); ?>">
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Configuración Financiera -->
                <div class="card mb-3">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="bi bi-cash-coin me-2"></i>Configuración Financiera</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Moneda</label>
                                <select class="form-select" name="moneda">
                                    <option value="EUR" <?php echo $config['moneda']=='EUR'?'selected':''; ?>>EUR (€)</option>
                                    <option value="USD" <?php echo $config['moneda']=='USD'?'selected':''; ?>>USD ($)</option>
                                    <option value="MXN" <?php echo $config['moneda']=='MXN'?'selected':''; ?>>MXN ($)</option>
                                    <option value="COP" <?php echo $config['moneda']=='COP'?'selected':''; ?>>COP ($)</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Comisión Conductor (%)</label>
                                <input type="number" step="0.01" class="form-control" name="comision_conductor" 
                                       value="<?php echo $config['comision_conductor']; ?>">
                                <small class="text-muted">Porcentaje que se queda la empresa</small>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">IVA (%)</label>
                                <input type="number" step="0.01" class="form-control" name="iva_porcentaje" 
                                       value="<?php echo $config['iva_porcentaje']; ?>">
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Configuración de Servicios -->
                <div class="card mb-3">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="bi bi-car-front me-2"></i>Configuración de Servicios</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Tiempo de Espera Incluido (minutos)</label>
                                <input type="number" class="form-control" name="tiempo_espera_minutos" 
                                       value="<?php echo $config['tiempo_espera_minutos']; ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Precio KM Adicional</label>
                                <input type="number" step="0.01" class="form-control" name="km_adicional_precio" 
                                       value="<?php echo $config['km_adicional_precio']; ?>">
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Notificaciones -->
                <div class="card mb-3">
                    <div class="card-header bg-warning">
                        <h5 class="mb-0"><i class="bi bi-bell me-2"></i>Notificaciones</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="notificaciones_email" 
                                           id="notif_email" <?php echo $config['notificaciones_email']=='1'?'checked':''; ?>>
                                    <label class="form-check-label" for="notif_email">
                                        Notificaciones por Email
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="notificaciones_sms" 
                                           id="notif_sms" <?php echo $config['notificaciones_sms']=='1'?'checked':''; ?>>
                                    <label class="form-check-label" for="notif_sms">
                                        Notificaciones por SMS
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Mantenimiento -->
                <div class="card mb-3">
                    <div class="card-header bg-secondary text-white">
                        <h5 class="mb-0"><i class="bi bi-wrench me-2"></i>Mantenimiento</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Alerta Mantenimiento (cada X km)</label>
                                <input type="number" class="form-control" name="mantenimiento_km" 
                                       value="<?php echo $config['mantenimiento_km']; ?>">
                            </div>
                            <div class="col-md-6">
                                <div class="form-check form-switch mt-4">
                                    <input class="form-check-input" type="checkbox" name="backup_automatico" 
                                           id="backup" <?php echo $config['backup_automatico']=='1'?'checked':''; ?>>
                                    <label class="form-check-label" for="backup">
                                        Backup Automático Diario
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Botones -->
                <div class="card">
                    <div class="card-body">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="bi bi-save me-2"></i>Guardar Configuración
                        </button>
                        <a href="dashboard.php" class="btn btn-secondary btn-lg">Cancelar</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/scripts.js"></script>
</body>
</html>
