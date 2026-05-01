<?php
session_start();
require_once 'config/database.php';

verificar_sesion();
verificar_rol(['administrador', 'secretaria']);

$mensaje = '';
$error = '';
$editar = false;
$vehiculo = null;

// Verificar si es edición
if (isset($_GET['id'])) {
    $editar = true;
    $id = (int)$_GET['id'];
    
    $sql = "SELECT id, conductor_id, placa, marca, modelo, anio, color, tipo_vehiculo, capacidad_pasajeros, 
                   numero_motor, numero_chasis, fecha_adquisicion, estado_vehiculo, proximo_mantenimiento, 
                   kilometraje_actual, observaciones 
            FROM vehiculos WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->bind_result($vid, $conductor_id, $placa, $marca, $modelo, $anio, $color, $tipo, $capacidad, 
                       $motor, $chasis, $fecha_adq, $estado, $prox_mant, $km, $obs);
    
    if ($stmt->fetch()) {
        $vehiculo = [
            'id' => $vid, 'conductor_id' => $conductor_id, 'placa' => $placa, 'marca' => $marca,
            'modelo' => $modelo, 'anio' => $anio, 'color' => $color, 'tipo_vehiculo' => $tipo,
            'capacidad_pasajeros' => $capacidad, 'numero_motor' => $motor, 'numero_chasis' => $chasis,
            'fecha_adquisicion' => $fecha_adq, 'estado_vehiculo' => $estado,
            'proximo_mantenimiento' => $prox_mant, 'kilometraje_actual' => $km, 'observaciones' => $obs
        ];
    } else {
        header("Location: vehiculos.php");
        exit();
    }
    $stmt->close();
}

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if ($editar) {
        // MODO EDICIÓN - UN SOLO VEHÍCULO
        $conductor_id = $_POST['conductor_id'] != '' ? (int)$_POST['conductor_id'] : null;
        $placa = limpiar_dato($_POST['placa']);
        $marca = limpiar_dato($_POST['marca']);
        $modelo = limpiar_dato($_POST['modelo']);
        $anio = (int)$_POST['anio'];
        $color = limpiar_dato($_POST['color']);
        $tipo_vehiculo = limpiar_dato($_POST['tipo_vehiculo']);
        $capacidad_pasajeros = (int)$_POST['capacidad_pasajeros'];
        $numero_motor = limpiar_dato($_POST['numero_motor']);
        $numero_chasis = limpiar_dato($_POST['numero_chasis']);
        $fecha_adquisicion = $_POST['fecha_adquisicion'];
        $estado_vehiculo = limpiar_dato($_POST['estado_vehiculo']);
        $proximo_mantenimiento = $_POST['proximo_mantenimiento'] ?: null;
        $kilometraje_actual = (int)$_POST['kilometraje_actual'];
        $observaciones = limpiar_dato($_POST['observaciones']);
        
        if (empty($placa) || empty($marca) || empty($modelo) || empty($tipo_vehiculo)) {
            $error = "Por favor complete todos los campos obligatorios";
        } else {
            // UPDATE
            if ($conductor_id !== null) {
                $sql = "UPDATE vehiculos SET conductor_id=?, placa=?, marca=?, modelo=?, anio=?, color=?, 
                        tipo_vehiculo=?, capacidad_pasajeros=?, numero_motor=?, numero_chasis=?, 
                        fecha_adquisicion=?, estado_vehiculo=?, proximo_mantenimiento=?, 
                        kilometraje_actual=?, observaciones=? WHERE id=?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("isssississsssisi", $conductor_id, $placa, $marca, $modelo, $anio, $color,
                                $tipo_vehiculo, $capacidad_pasajeros, $numero_motor, $numero_chasis,
                                $fecha_adquisicion, $estado_vehiculo, $proximo_mantenimiento,
                                $kilometraje_actual, $observaciones, $id);
            } else {
                $sql = "UPDATE vehiculos SET conductor_id=NULL, placa=?, marca=?, modelo=?, anio=?, color=?, 
                        tipo_vehiculo=?, capacidad_pasajeros=?, numero_motor=?, numero_chasis=?, 
                        fecha_adquisicion=?, estado_vehiculo=?, proximo_mantenimiento=?, 
                        kilometraje_actual=?, observaciones=? WHERE id=?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sssississsssisi", $placa, $marca, $modelo, $anio, $color,
                                $tipo_vehiculo, $capacidad_pasajeros, $numero_motor, $numero_chasis,
                                $fecha_adquisicion, $estado_vehiculo, $proximo_mantenimiento,
                                $kilometraje_actual, $observaciones, $id);
            }
            
            if ($stmt->execute()) {
                $_SESSION['mensaje'] = "Vehículo actualizado correctamente";
                header("Location: vehiculos.php");
                exit();
            } else {
                $error = "Error al actualizar el vehículo";
            }
            $stmt->close();
        }
    } else {
        // MODO CREACIÓN - PUEDE SER MÚLTIPLE
        $total_vehiculos = isset($_POST['total_vehiculos']) ? (int)$_POST['total_vehiculos'] : 1;
        $vehiculos_creados = 0;
        $errores = [];
        
        // Procesar cada vehículo
        for ($i = 0; $i < $total_vehiculos; $i++) {
            $conductor_id = $_POST['conductor_id'][$i] != '' ? (int)$_POST['conductor_id'][$i] : null;
            $placa = limpiar_dato($_POST['placa'][$i]);
            $marca = limpiar_dato($_POST['marca'][$i]);
            $modelo = limpiar_dato($_POST['modelo'][$i]);
            $anio = (int)$_POST['anio'][$i];
            $color = limpiar_dato($_POST['color'][$i]);
            $tipo_vehiculo = limpiar_dato($_POST['tipo_vehiculo'][$i]);
            $capacidad_pasajeros = (int)$_POST['capacidad_pasajeros'][$i];
            $numero_motor = limpiar_dato($_POST['numero_motor'][$i]);
            $numero_chasis = limpiar_dato($_POST['numero_chasis'][$i]);
            $fecha_adquisicion = $_POST['fecha_adquisicion'][$i];
            $estado_vehiculo = limpiar_dato($_POST['estado_vehiculo'][$i]);
            $proximo_mantenimiento = $_POST['proximo_mantenimiento'][$i] ?: null;
            $kilometraje_actual = (int)$_POST['kilometraje_actual'][$i];
            $observaciones = limpiar_dato($_POST['observaciones'][$i]);
            
            // Validar campos obligatorios
            if (empty($placa) || empty($marca) || empty($modelo) || empty($tipo_vehiculo)) {
                $errores[] = "Vehículo " . ($i + 1) . ": Complete todos los campos obligatorios";
                continue;
            }
            
            // INSERT
            if ($conductor_id !== null) {
                $sql = "INSERT INTO vehiculos (conductor_id, placa, marca, modelo, anio, color, tipo_vehiculo, 
                        capacidad_pasajeros, numero_motor, numero_chasis, fecha_adquisicion, estado_vehiculo, 
                        proximo_mantenimiento, kilometraje_actual, observaciones) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("isssississsssis", $conductor_id, $placa, $marca, $modelo, $anio, $color,
                                $tipo_vehiculo, $capacidad_pasajeros, $numero_motor, $numero_chasis,
                                $fecha_adquisicion, $estado_vehiculo, $proximo_mantenimiento,
                                $kilometraje_actual, $observaciones);
            } else {
                $sql = "INSERT INTO vehiculos (conductor_id, placa, marca, modelo, anio, color, tipo_vehiculo, 
                        capacidad_pasajeros, numero_motor, numero_chasis, fecha_adquisicion, estado_vehiculo, 
                        proximo_mantenimiento, kilometraje_actual, observaciones) 
                        VALUES (NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sssississsssis", $placa, $marca, $modelo, $anio, $color,
                                $tipo_vehiculo, $capacidad_pasajeros, $numero_motor, $numero_chasis,
                                $fecha_adquisicion, $estado_vehiculo, $proximo_mantenimiento,
                                $kilometraje_actual, $observaciones);
            }
            
            if ($stmt->execute()) {
                $vehiculos_creados++;
            } else {
                $errores[] = "Vehículo " . ($i + 1) . " (Placa: $placa): " . $stmt->error;
            }
            $stmt->close();
        }
        
        // Mostrar resultado
        if ($vehiculos_creados > 0) {
            $_SESSION['mensaje'] = "$vehiculos_creados vehículo(s) creado(s) correctamente";
            if (count($errores) > 0) {
                $_SESSION['mensaje'] .= ". Algunos vehículos no se pudieron crear.";
            }
            header("Location: vehiculos.php");
            exit();
        } else {
            $error = "No se pudo crear ningún vehículo. " . implode(". ", $errores);
        }
    }
}

// Obtener lista de conductores disponibles
$sql_conductores = "SELECT c.id, u.nombre, u.apellido 
                    FROM conductores c 
                    INNER JOIN usuarios u ON c.usuario_id = u.id 
                    WHERE u.estado = 'activo' 
                    ORDER BY u.nombre ASC";
$conductores = $conn->query($sql_conductores);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $editar ? 'Editar' : 'Nuevo'; ?> Vehículo - Sistema de Transporte</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/styles.css">
    <style>
        .vehiculo-adicional {
            border-top: 3px solid #dee2e6;
            margin-top: 2rem;
            padding-top: 2rem;
        }
        .vehiculo-adicional .card-header {
            background-color: #f8f9fa;
        }
        .btn-eliminar-vehiculo {
            position: absolute;
            top: 10px;
            right: 10px;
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
                <h4><?php echo $editar ? 'Editar' : 'Nuevo'; ?> Vehículo</h4>
            </div>
            
            <div class="navbar-actions">
                <a href="vehiculos.php" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left me-2"></i>Volver
                </a>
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
            
            <form method="POST" action="" id="formVehiculos">
                <input type="hidden" name="total_vehiculos" id="total_vehiculos" value="1">
                
                <!-- Contenedor de vehículos -->
                <div id="vehiculosContainer">
                    <!-- Vehículo Principal -->
                    <div class="vehiculo-item" data-index="0">
                        <div class="row g-4">
                            <div class="col-lg-8">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="mb-0">
                                            <i class="bi bi-car-front me-2"></i>
                                            <?php echo $editar ? 'Información del Vehículo' : 'Vehículo Principal'; ?>
                                        </h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label class="form-label">Conductor Asignado</label>
                                                <select class="form-select" name="<?php echo $editar ? 'conductor_id' : 'conductor_id[]'; ?>">
                                                    <option value="">Sin asignar</option>
                                                    <?php 
                                                    $conductores->data_seek(0);
                                                    while($conductor = $conductores->fetch_assoc()): 
                                                    ?>
                                                        <option value="<?php echo $conductor['id']; ?>" 
                                                            <?php echo ($vehiculo['conductor_id'] ?? '') == $conductor['id'] ? 'selected' : ''; ?>>
                                                            <?php echo $conductor['nombre'] . ' ' . $conductor['apellido']; ?>
                                                        </option>
                                                    <?php endwhile; ?>
                                                </select>
                                            </div>
                                            
                                            <div class="col-md-6">
                                                <label class="form-label">Placa *</label>
                                                <input type="text" class="form-control text-uppercase placa-input" 
                                                       name="<?php echo $editar ? 'placa' : 'placa[]'; ?>" 
                                                       value="<?php echo $vehiculo['placa'] ?? ''; ?>" required>
                                            </div>
                                            
                                            <div class="col-md-4">
                                                <label class="form-label">Marca *</label>
                                                <input type="text" class="form-control" 
                                                       name="<?php echo $editar ? 'marca' : 'marca[]'; ?>" 
                                                       value="<?php echo $vehiculo['marca'] ?? ''; ?>" required>
                                            </div>
                                            
                                            <div class="col-md-4">
                                                <label class="form-label">Modelo *</label>
                                                <input type="text" class="form-control" 
                                                       name="<?php echo $editar ? 'modelo' : 'modelo[]'; ?>" 
                                                       value="<?php echo $vehiculo['modelo'] ?? ''; ?>" required>
                                            </div>
                                            
                                            <div class="col-md-4">
                                                <label class="form-label">Año</label>
                                                <input type="number" class="form-control" 
                                                       name="<?php echo $editar ? 'anio' : 'anio[]'; ?>" 
                                                       value="<?php echo $vehiculo['anio'] ?? date('Y'); ?>" 
                                                       min="1900" max="<?php echo date('Y') + 1; ?>">
                                            </div>
                                            
                                            <div class="col-md-6">
                                                <label class="form-label">Color</label>
                                                <input type="text" class="form-control" 
                                                       name="<?php echo $editar ? 'color' : 'color[]'; ?>" 
                                                       value="<?php echo $vehiculo['color'] ?? ''; ?>">
                                            </div>
                                            
                                            <div class="col-md-6">
                                                <label class="form-label">Tipo de Vehículo *</label>
                                                <select class="form-select" 
                                                        name="<?php echo $editar ? 'tipo_vehiculo' : 'tipo_vehiculo[]'; ?>" required>
                                                    <option value="">Seleccione...</option>
                                                    <option value="sedan" <?php echo ($vehiculo['tipo_vehiculo'] ?? '') == 'sedan' ? 'selected' : ''; ?>>Sedán</option>
                                                    <option value="suv" <?php echo ($vehiculo['tipo_vehiculo'] ?? '') == 'suv' ? 'selected' : ''; ?>>SUV</option>
                                                    <option value="van" <?php echo ($vehiculo['tipo_vehiculo'] ?? '') == 'van' ? 'selected' : ''; ?>>Van</option>
                                                    <option value="camioneta" <?php echo ($vehiculo['tipo_vehiculo'] ?? '') == 'camioneta' ? 'selected' : ''; ?>>Camioneta</option>
                                                    <option value="bus" <?php echo ($vehiculo['tipo_vehiculo'] ?? '') == 'bus' ? 'selected' : ''; ?>>Bus</option>
                                                </select>
                                            </div>
                                            
                                            <div class="col-md-6">
                                                <label class="form-label">Capacidad de Pasajeros</label>
                                                <input type="number" class="form-control" 
                                                       name="<?php echo $editar ? 'capacidad_pasajeros' : 'capacidad_pasajeros[]'; ?>" 
                                                       value="<?php echo $vehiculo['capacidad_pasajeros'] ?? 4; ?>" min="1" max="50">
                                            </div>
                                            
                                            <div class="col-md-6">
                                                <label class="form-label">Número de Motor</label>
                                                <input type="text" class="form-control" 
                                                       name="<?php echo $editar ? 'numero_motor' : 'numero_motor[]'; ?>" 
                                                       value="<?php echo $vehiculo['numero_motor'] ?? ''; ?>">
                                            </div>
                                            
                                            <div class="col-md-6">
                                                <label class="form-label">Número de Chasis</label>
                                                <input type="text" class="form-control" 
                                                       name="<?php echo $editar ? 'numero_chasis' : 'numero_chasis[]'; ?>" 
                                                       value="<?php echo $vehiculo['numero_chasis'] ?? ''; ?>">
                                            </div>
                                            
                                            <div class="col-md-6">
                                                <label class="form-label">Fecha de Adquisición</label>
                                                <input type="date" class="form-control" 
                                                       name="<?php echo $editar ? 'fecha_adquisicion' : 'fecha_adquisicion[]'; ?>" 
                                                       value="<?php echo $vehiculo['fecha_adquisicion'] ?? ''; ?>">
                                            </div>
                                            
                                            <div class="col-12">
                                                <label class="form-label">Observaciones</label>
                                                <textarea class="form-control" 
                                                          name="<?php echo $editar ? 'observaciones' : 'observaciones[]'; ?>" 
                                                          rows="3"><?php echo $vehiculo['observaciones'] ?? ''; ?></textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-lg-4">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="mb-0">
                                            <i class="bi bi-wrench me-2"></i>Estado y Mantenimiento
                                        </h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="mb-3">
                                            <label class="form-label">Estado del Vehículo</label>
                                            <select class="form-select" 
                                                    name="<?php echo $editar ? 'estado_vehiculo' : 'estado_vehiculo[]'; ?>">
                                                <option value="activo" <?php echo ($vehiculo['estado_vehiculo'] ?? 'activo') == 'activo' ? 'selected' : ''; ?>>Activo</option>
                                                <option value="mantenimiento" <?php echo ($vehiculo['estado_vehiculo'] ?? '') == 'mantenimiento' ? 'selected' : ''; ?>>En Mantenimiento</option>
                                                <option value="inactivo" <?php echo ($vehiculo['estado_vehiculo'] ?? '') == 'inactivo' ? 'selected' : ''; ?>>Inactivo</option>
                                            </select>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Kilometraje Actual</label>
                                            <input type="number" class="form-control" 
                                                   name="<?php echo $editar ? 'kilometraje_actual' : 'kilometraje_actual[]'; ?>" 
                                                   value="<?php echo $vehiculo['kilometraje_actual'] ?? 0; ?>" min="0">
                                            <small class="text-muted">En kilómetros</small>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Próximo Mantenimiento</label>
                                            <input type="date" class="form-control" 
                                                   name="<?php echo $editar ? 'proximo_mantenimiento' : 'proximo_mantenimiento[]'; ?>" 
                                                   value="<?php echo $vehiculo['proximo_mantenimiento'] ?? ''; ?>">
                                        </div>
                                    </div>
                                </div>
                                
                                <?php if (!$editar): ?>
                                <div class="card mt-3">
                                    <div class="card-body">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="agregarMasVehiculos">
                                            <label class="form-check-label" for="agregarMasVehiculos">
                                                <i class="bi bi-plus-circle me-1"></i>
                                                Agregar otro vehículo
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <?php endif; ?>
                                
                                <div class="card mt-3">
                                    <div class="card-body d-grid gap-2">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="bi bi-check-circle me-2"></i>
                                            <?php echo $editar ? 'Actualizar' : 'Crear'; ?> Vehículo<?php echo !$editar ? '(s)' : ''; ?>
                                        </button>
                                        <a href="vehiculos.php" class="btn btn-secondary">
                                            <i class="bi bi-x-circle me-2"></i>Cancelar
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/scripts.js"></script>
    <script>
        let vehiculoCount = 1;
        const conductoresHTML = `<?php 
            $conductores->data_seek(0);
            $html = '<option value="">Sin asignar</option>';
            while($conductor = $conductores->fetch_assoc()): 
                $html .= '<option value="' . $conductor['id'] . '">' . 
                         htmlspecialchars($conductor['nombre'] . ' ' . $conductor['apellido']) . 
                         '</option>';
            endwhile;
            echo $html;
        ?>`;
        
        // Convertir placas a mayúsculas
        document.addEventListener('input', function(e) {
            if (e.target.classList.contains('placa-input')) {
                e.target.value = e.target.value.toUpperCase();
            }
        });
        
        <?php if (!$editar): ?>
        // Agregar más vehículos
        document.getElementById('agregarMasVehiculos').addEventListener('change', function() {
            if (this.checked) {
                agregarNuevoVehiculo();
            }
        });
        
        function agregarNuevoVehiculo() {
            vehiculoCount++;
            const index = vehiculoCount - 1;
            
            const nuevoVehiculo = document.createElement('div');
            nuevoVehiculo.className = 'vehiculo-item vehiculo-adicional';
            nuevoVehiculo.dataset.index = index;
            nuevoVehiculo.innerHTML = `
                <div class="row g-4">
                    <div class="col-lg-8">
                        <div class="card position-relative">
                            <button type="button" class="btn btn-danger btn-sm btn-eliminar-vehiculo" onclick="eliminarVehiculo(${index})">
                                <i class="bi bi-trash"></i>
                            </button>
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <i class="bi bi-car-front me-2"></i>Vehículo Adicional #${index + 1}
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Conductor Asignado</label>
                                        <select class="form-select" name="conductor_id[]">
                                            ${conductoresHTML}
                                        </select>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="form-label">Placa *</label>
                                        <input type="text" class="form-control text-uppercase placa-input" name="placa[]" required>
                                    </div>
                                    
                                    <div class="col-md-4">
                                        <label class="form-label">Marca *</label>
                                        <input type="text" class="form-control" name="marca[]" required>
                                    </div>
                                    
                                    <div class="col-md-4">
                                        <label class="form-label">Modelo *</label>
                                        <input type="text" class="form-control" name="modelo[]" required>
                                    </div>
                                    
                                    <div class="col-md-4">
                                        <label class="form-label">Año</label>
                                        <input type="number" class="form-control" name="anio[]" value="<?php echo date('Y'); ?>" min="1900" max="<?php echo date('Y') + 1; ?>">
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="form-label">Color</label>
                                        <input type="text" class="form-control" name="color[]">
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="form-label">Tipo de Vehículo *</label>
                                        <select class="form-select" name="tipo_vehiculo[]" required>
                                            <option value="">Seleccione...</option>
                                            <option value="sedan">Sedán</option>
                                            <option value="suv">SUV</option>
                                            <option value="van">Van</option>
                                            <option value="camioneta">Camioneta</option>
                                            <option value="bus">Bus</option>
                                        </select>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="form-label">Capacidad de Pasajeros</label>
                                        <input type="number" class="form-control" name="capacidad_pasajeros[]" value="4" min="1" max="50">
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="form-label">Número de Motor</label>
                                        <input type="text" class="form-control" name="numero_motor[]">
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="form-label">Número de Chasis</label>
                                        <input type="text" class="form-control" name="numero_chasis[]">
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="form-label">Fecha de Adquisición</label>
                                        <input type="date" class="form-control" name="fecha_adquisicion[]">
                                    </div>
                                    
                                    <div class="col-12">
                                        <label class="form-label">Observaciones</label>
                                        <textarea class="form-control" name="observaciones[]" rows="3"></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <i class="bi bi-wrench me-2"></i>Estado y Mantenimiento
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <label class="form-label">Estado del Vehículo</label>
                                    <select class="form-select" name="estado_vehiculo[]">
                                        <option value="activo" selected>Activo</option>
                                        <option value="mantenimiento">En Mantenimiento</option>
                                        <option value="inactivo">Inactivo</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Kilometraje Actual</label>
                                    <input type="number" class="form-control" name="kilometraje_actual[]" value="0" min="0">
                                    <small class="text-muted">En kilómetros</small>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Próximo Mantenimiento</label>
                                    <input type="date" class="form-control" name="proximo_mantenimiento[]">
                                </div>
                            </div>
                        </div>
                        
                        <div class="card mt-3">
                            <div class="card-body">
                                <div class="form-check">
                                    <input class="form-check-input agregar-otro-check" type="checkbox" id="agregarOtro${index}">
                                    <label class="form-check-label" for="agregarOtro${index}">
                                        <i class="bi bi-plus-circle me-1"></i>
                                        Agregar otro más
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            document.getElementById('vehiculosContainer').appendChild(nuevoVehiculo);
            document.getElementById('total_vehiculos').value = vehiculoCount;
            
            // Agregar evento al nuevo checkbox
            nuevoVehiculo.querySelector('.agregar-otro-check').addEventListener('change', function() {
                if (this.checked) {
                    // Desmarcar todos los demás checkboxes
                    document.querySelectorAll('.agregar-otro-check').forEach(cb => {
                        if (cb !== this) cb.checked = false;
                    });
                    agregarNuevoVehiculo();
                }
            });
            
            // Scroll hacia el nuevo vehículo
            nuevoVehiculo.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
        
        function eliminarVehiculo(index) {
            if (confirm('¿Está seguro de eliminar este vehículo del formulario?')) {
                const vehiculoItem = document.querySelector(`.vehiculo-item[data-index="${index}"]`);
                vehiculoItem.remove();
                vehiculoCount--;
                document.getElementById('total_vehiculos').value = vehiculoCount;
                
                // Renumerar los vehículos adicionales
                const vehiculos = document.querySelectorAll('.vehiculo-adicional');
                vehiculos.forEach((v, i) => {
                    const titulo = v.querySelector('.card-header h5');
                    titulo.innerHTML = `<i class="bi bi-car-front me-2"></i>Vehículo Adicional #${i + 1}`;
                });
            }
        }
        <?php endif; ?>
    </script>
</body>
</html>