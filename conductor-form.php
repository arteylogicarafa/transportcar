<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once 'config/database.php';
verificar_sesion();
verificar_rol(['administrador', 'secretaria']);

$error = '';
$editar = false;
$conductor = null;
$vehiculos = [];

// Tipos de vehículos con capacidad
$tipos_vehiculos = [];
$result = $conn->query("SELECT nombre, capacidad_pasajeros FROM tipos_vehiculos WHERE activo = 1 ORDER BY orden");
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $tipos_vehiculos[] = $row;
    }
} else {
    // Fallback si no hay en BD
    $tipos_vehiculos = [
        ['nombre' => 'SEDAN 3', 'capacidad_pasajeros' => 3],
        ['nombre' => 'SUV 4', 'capacidad_pasajeros' => 4],
        ['nombre' => 'SUV 6', 'capacidad_pasajeros' => 6],
        ['nombre' => 'MINIVAN 6', 'capacidad_pasajeros' => 6],
        ['nombre' => 'VAN 8', 'capacidad_pasajeros' => 8],
        ['nombre' => 'VAN 10', 'capacidad_pasajeros' => 10],
        ['nombre' => 'VAN 15', 'capacidad_pasajeros' => 15],
        ['nombre' => 'VAN 19', 'capacidad_pasajeros' => 19],
        ['nombre' => 'BUS', 'capacidad_pasajeros' => 30],
        ['nombre' => 'LUXURY', 'capacidad_pasajeros' => 4]
    ];
}

if (isset($_GET['id'])) {
    $editar = true;
    $id = (int)$_GET['id'];
    
    $sql = "SELECT c.id, c.usuario_id, c.codigo_pais, c.ciudad, c.direccion, c.identificacion, c.tipo_identificacion,
            c.numero_licencia, c.tipo_licencia, c.fecha_vencimiento_licencia, c.estado_conductor,
            c.calificacion, c.total_servicios, c.fecha_ingreso, c.observaciones, c.foto_perfil, c.auto_registro,
            u.nombre, u.apellido, u.email, u.telefono, u.username, u.estado
            FROM conductores c 
            INNER JOIN usuarios u ON c.usuario_id = u.id 
            WHERE c.id = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->bind_result(
        $c_id, $c_usuario_id, $c_codigo_pais, $c_ciudad, $c_direccion, $c_identificacion, $c_tipo_identificacion,
        $c_numero_licencia, $c_tipo_licencia, $c_fecha_vencimiento_licencia, $c_estado_conductor,
        $c_calificacion, $c_total_servicios, $c_fecha_ingreso, $c_observaciones, $c_foto_perfil, $c_auto_registro,
        $u_nombre, $u_apellido, $u_email, $u_telefono, $u_username, $u_estado
    );
    
    if ($stmt->fetch()) {
        $conductor = [
            'id' => $c_id, 'usuario_id' => $c_usuario_id, 'codigo_pais' => $c_codigo_pais,
            'ciudad' => $c_ciudad, 'direccion' => $c_direccion, 'identificacion' => $c_identificacion,
            'tipo_identificacion' => $c_tipo_identificacion, 'numero_licencia' => $c_numero_licencia,
            'tipo_licencia' => $c_tipo_licencia, 'fecha_vencimiento_licencia' => $c_fecha_vencimiento_licencia,
            'estado_conductor' => $c_estado_conductor, 'calificacion' => $c_calificacion,
            'total_servicios' => $c_total_servicios, 'fecha_ingreso' => $c_fecha_ingreso,
            'observaciones' => $c_observaciones, 'foto_perfil' => $c_foto_perfil,
            'auto_registro' => $c_auto_registro, 'nombre' => $u_nombre, 'apellido' => $u_apellido,
            'email' => $u_email, 'telefono' => $u_telefono, 'username' => $u_username, 'estado' => $u_estado
        ];
        $stmt->close();
        
        // Vehículos
        $sql2 = "SELECT id, placa, marca, modelo, linea, anio, color, tipo_vehiculo, capacidad_pasajeros, ciudad
                 FROM vehiculos WHERE conductor_id = ? ORDER BY id";
        $stmt2 = $conn->prepare($sql2);
        $stmt2->bind_param("i", $id);
        $stmt2->execute();
        $stmt2->bind_result($v_id, $v_placa, $v_marca, $v_modelo, $v_linea, $v_anio, $v_color, $v_tipo, $v_capacidad, $v_ciudad);
        
        while ($stmt2->fetch()) {
            $vehiculos[] = [
                'id' => $v_id, 'placa' => $v_placa, 'marca' => $v_marca, 'modelo' => $v_modelo,
                'linea' => $v_linea, 'anio' => $v_anio, 'color' => $v_color,
                'tipo_vehiculo' => $v_tipo, 'capacidad_pasajeros' => $v_capacidad, 'ciudad' => $v_ciudad
            ];
        }
        $stmt2->close();
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre = limpiar_dato($_POST['nombre']);
    $apellido = limpiar_dato($_POST['apellido']);
    $email = limpiar_dato($_POST['email']);
    $telefono_completo = limpiar_dato($_POST['telefono_completo']);
    $identificacion = limpiar_dato($_POST['identificacion']);
    $tipo_identificacion = $_POST['tipo_identificacion'];
    $ciudad = limpiar_dato($_POST['ciudad'] ?? '');
    $direccion = limpiar_dato($_POST['direccion'] ?? '');
    $observaciones = limpiar_dato($_POST['observaciones'] ?? '');
    
    // Extraer código de país
    $codigo_pais = '+57';
    if (preg_match('/^(\+\d{1,4})/', $telefono_completo, $matches)) {
        $codigo_pais = $matches[1];
    }
    
    // AUTOMÁTICOS
    $username = $email;
    $password = $identificacion;
    $estado_conductor = 'disponible';
    $usuario_estado = 'activo';
    $fecha_ingreso = date('Y-m-d');
    $numero_licencia = $identificacion;
    $tipo_licencia = '';
    $fecha_vencimiento_licencia = null;
    
    // Vehículos
    $vehiculos_post = [];
    if (isset($_POST['vehiculo']) && is_array($_POST['vehiculo'])) {
        foreach ($_POST['vehiculo'] as $vehiculo) {
            if (!empty($vehiculo['placa'])) {
                $vehiculos_post[] = [
                    'id' => (int)($vehiculo['id'] ?? 0),
                    'placa' => strtoupper(limpiar_dato($vehiculo['placa'])),
                    'marca' => limpiar_dato($vehiculo['marca'] ?? ''),
                    'modelo' => limpiar_dato($vehiculo['modelo'] ?? ''),
                    'anio' => (int)($vehiculo['anio'] ?? 0),
                    'color' => limpiar_dato($vehiculo['color'] ?? ''),
                    'tipo_vehiculo' => $vehiculo['tipo_vehiculo'] ?? 'sedan',
                    'capacidad_pasajeros' => (int)($vehiculo['capacidad_pasajeros'] ?? 4)
                ];
            }
        }
    }
    
    if (empty($nombre) || empty($apellido) || empty($email) || empty($identificacion) || empty($telefono_completo)) {
        $error = "Complete los campos obligatorios (*)";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Email inválido";
    } else {
        // Validar username único
        if ($editar) {
            $sql = "SELECT id FROM usuarios WHERE username = ? AND id != ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("si", $username, $conductor['usuario_id']);
            $stmt->execute();
            $stmt->bind_result($existe_id);
            if ($stmt->fetch()) {
                $error = "El email ya está registrado";
            }
            $stmt->close();

            if (!$error) {
                // Validar identificacion única para conductores
                $sql = "SELECT id FROM conductores WHERE numero_licencia = ? AND id != ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("si", $identificacion, $conductor['id']);
                $stmt->execute();
                $stmt->bind_result($existe_id_lic);
                if ($stmt->fetch()) {
                    $error = "El Número ID (identificación/licencia) ya está registrado en otro conductor";
                }
                $stmt->close();
            }
        } else {
            $sql = "SELECT id FROM usuarios WHERE username = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $stmt->bind_result($existe_id);
            if ($stmt->fetch()) {
                $error = "El email ya está registrado";
            }
            $stmt->close();

            if (!$error) {
                // Validar identificacion única para conductores
                $sql = "SELECT id FROM conductores WHERE numero_licencia = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $identificacion);
                $stmt->execute();
                $stmt->bind_result($existe_id_lic);
                if ($stmt->fetch()) {
                    $error = "El Número ID (identificación/licencia) ya está registrado en otro conductor";
                }
                $stmt->close();
            }
        }
        
        if (!$error) {
            $conn->begin_transaction();
            
            try {
                if ($editar) {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $sql = "UPDATE usuarios SET nombre=?, apellido=?, email=?, telefono=?, username=?, password=?, estado=? WHERE id=?";
                    $stmt = $conn->prepare($sql);
                    if (!$stmt) throw new Exception("Error prepare usuarios: " . $conn->error);
                    $stmt->bind_param("sssssssi", $nombre, $apellido, $email, $telefono_completo, $username, $hash, $usuario_estado, $conductor['usuario_id']);
                    if (!$stmt->execute()) throw new Exception("Error al actualizar usuario: " . $stmt->error);
                    $stmt->close();
                    
                    $sql = "UPDATE conductores SET codigo_pais=?, ciudad=?, direccion=?, identificacion=?, tipo_identificacion=?,
                            numero_licencia=?, tipo_licencia=?, fecha_vencimiento_licencia=?, estado_conductor=?, 
                            fecha_ingreso=?, observaciones=? WHERE id=?";
                    $stmt = $conn->prepare($sql);
                    if (!$stmt) throw new Exception("Error prepare conductores: " . $conn->error);
                    $stmt->bind_param("sssssssssssi", $codigo_pais, $ciudad, $direccion, $identificacion, $tipo_identificacion,
                                     $numero_licencia, $tipo_licencia, $fecha_vencimiento_licencia, $estado_conductor,
                                     $fecha_ingreso, $observaciones, $conductor['id']);
                    if (!$stmt->execute()) throw new Exception("Error al actualizar conductor: " . $stmt->error);
                    $stmt->close();
                    
                    $sql = "UPDATE vehiculos SET estado_vehiculo = 'inactivo' WHERE conductor_id = ?";
                    $stmt = $conn->prepare($sql);
                    if (!$stmt) throw new Exception("Error prepare vehiculos inactivos: " . $conn->error);
                    $stmt->bind_param("i", $conductor['id']);
                    if (!$stmt->execute()) throw new Exception("Error al inactivar vehículos: " . $stmt->error);
                    $stmt->close();
                    
                    // GUARDAR VEHÍCULOS EN MODO EDITAR
                    foreach ($vehiculos_post as $v) {
                        $tipo_partes = explode(' ', $v['tipo_vehiculo']);
                        $tipo_limpio = strtolower($tipo_partes[0]);
                        
                        if ($tipo_limpio == 'luxury') {
                            $tipo_limpio = 'sedan';
                        } elseif ($tipo_limpio == 'minivan') {
                            $tipo_limpio = 'van';
                        }
                        
                        $tipos_validos = ['sedan', 'suv', 'van', 'bus', 'otro'];
                        if (!in_array($tipo_limpio, $tipos_validos)) {
                            $tipo_limpio = 'otro';
                        }
                        
                        $sql = "INSERT INTO vehiculos (conductor_id, placa, marca, modelo, anio, color, 
        capacidad_pasajeros, tipo_vehiculo, estado_vehiculo) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'activo')";
                        $stmt = $conn->prepare($sql);
                        
                        if (!$stmt) {
                            throw new Exception("Error prepare vehiculos insert: " . $conn->error);
                        }
                        
                        $stmt->bind_param("isssisis", $conductor['id'], $v['placa'], $v['marca'], $v['modelo'], 
                $v['anio'], $v['color'], $v['capacidad_pasajeros'], $tipo_limpio);
                        
                        if (!$stmt->execute()) {
                            throw new Exception("Error al guardar vehiculo: " . $stmt->error);
                        }
                        
                        $stmt->close();
                    }
                    
                    $mensaje = "Conductor actualizado";
                    
                } else {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $rol = 'conductor';
                    $sql = "INSERT INTO usuarios (nombre, apellido, email, telefono, username, password, rol, estado) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                    $stmt = $conn->prepare($sql);
                    if (!$stmt) throw new Exception("Error prepare usuarios insert: " . $conn->error);
                    $stmt->bind_param("ssssssss", $nombre, $apellido, $email, $telefono_completo, $username, $hash, $rol, $usuario_estado);
                    if (!$stmt->execute()) throw new Exception("Error al registrar usuario: " . $stmt->error);
                    $usuario_id = $conn->insert_id;
                    $stmt->close();
                    
                    $auto_registro = 0;
                    $sql = "INSERT INTO conductores (usuario_id, codigo_pais, ciudad, direccion, identificacion, tipo_identificacion,
                            numero_licencia, tipo_licencia, fecha_vencimiento_licencia, estado_conductor, fecha_ingreso, 
                            observaciones, auto_registro) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                    $stmt = $conn->prepare($sql);
                    if (!$stmt) throw new Exception("Error prepare conductores insert: " . $conn->error);
                    $stmt->bind_param("isssssssssssi", $usuario_id, $codigo_pais, $ciudad, $direccion, $identificacion, $tipo_identificacion,
                                     $numero_licencia, $tipo_licencia, $fecha_vencimiento_licencia, $estado_conductor,
                                     $fecha_ingreso, $observaciones, $auto_registro);
                    if (!$stmt->execute()) throw new Exception("Error al registrar conductor: " . $stmt->error);
                    $conductor_id = $conn->insert_id;
                    $stmt->close();
                    
                    // GUARDAR VEHÍCULOS EN MODO CREAR
                    foreach ($vehiculos_post as $v) {
                        $tipo_partes = explode(' ', $v['tipo_vehiculo']);
                        $tipo_limpio = strtolower($tipo_partes[0]);
                        
                        if ($tipo_limpio == 'luxury') {
                            $tipo_limpio = 'sedan';
                        } elseif ($tipo_limpio == 'minivan') {
                            $tipo_limpio = 'van';
                        }
                        
                        $tipos_validos = ['sedan', 'suv', 'van', 'bus', 'otro'];
                        if (!in_array($tipo_limpio, $tipos_validos)) {
                            $tipo_limpio = 'otro';
                        }
                        
                        $sql = "INSERT INTO vehiculos (conductor_id, placa, marca, modelo, anio, color, 
        capacidad_pasajeros, tipo_vehiculo, estado_vehiculo) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'activo')";
                        $stmt = $conn->prepare($sql);
                        
                        if (!$stmt) {
                            throw new Exception("Error prepare: " . $conn->error);
                        }
                        
                        $stmt->bind_param("isssisis", $conductor_id, $v['placa'], $v['marca'], $v['modelo'], 
                $v['anio'], $v['color'], $v['capacidad_pasajeros'], $tipo_limpio);
                        
                        if (!$stmt->execute()) {
                            throw new Exception("Error execute: " . $stmt->error);
                        }
                        
                        $stmt->close();
                    }
                    
                    $mensaje = "Conductor creado";
                }
                
                $conn->commit();
                
                $cant_vehiculos = count($vehiculos_post);
                $_SESSION['mensaje'] = $mensaje . " correctamente" . ($cant_vehiculos > 0 ? " con $cant_vehiculos vehículo(s)" : "");
                header("Location: conductores.php");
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
    <title><?php echo $editar ? 'Editar' : 'Nuevo'; ?> Conductor</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/intl-tel-input@19.5.6/build/css/intlTelInput.css">
    <style>
        .required::after { content: " *"; color: red; }
        .vehiculo-item { 
            background: #f8f9fa; 
            border: 1px solid #dee2e6; 
            padding: 15px; 
            margin-bottom: 15px; 
            border-radius: 5px; 
            position: relative;
        }
        .btn-remove-vehiculo { 
            position: absolute;
            top: 10px;
            right: 10px;
        }
        .iti { width: 100%; }
        .iti__flag-container { z-index: 10; }
    </style>
</head>
<body>
    <?php include 'includes/menu.php'; ?>
    
    <div class="main-content">
        <div class="top-navbar">
            <button class="btn-toggle-sidebar" id="toggleSidebar"><i class="bi bi-list"></i></button>
            <div class="navbar-title">
                <h4><?php echo $editar ? 'Editar' : 'Nuevo'; ?> Conductor</h4>
            </div>
        </div>
        
        <div class="content-wrapper">
            <?php if($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-body">
                    <form method="POST">
                        
                        <h5 class="border-bottom pb-2 mb-3">👤 Datos Personales</h5>
                        <div class="row g-3 mb-4">
                            <div class="col-md-3">
                                <label class="form-label required">Tipo ID</label>
                                <select class="form-select" name="tipo_identificacion" required>
                                    <option value="cedula" <?php echo ($conductor['tipo_identificacion']??'')==='cedula'?'selected':''; ?>>Cédula</option>
                                    <option value="pasaporte" <?php echo ($conductor['tipo_identificacion']??'')==='pasaporte'?'selected':''; ?>>Pasaporte</option>
                                    <option value="dni" <?php echo ($conductor['tipo_identificacion']??'')==='dni'?'selected':''; ?>>DNI</option>
                                    <option value="otro" <?php echo ($conductor['tipo_identificacion']??'')==='otro'?'selected':''; ?>>Otro</option>
                                </select>
                            </div>
                            
                            <div class="col-md-3">
                                <label class="form-label required">Número ID</label>
                                <input type="text" class="form-control" name="identificacion" 
                                       value="<?php echo $conductor['identificacion'] ?? ''; ?>" required>
                                <small class="text-muted">Será la contraseña</small>
                            </div>
                            
                            <div class="col-md-3">
                                <label class="form-label required">Nombre</label>
                                <input type="text" class="form-control" name="nombre" 
                                       value="<?php echo $conductor['nombre'] ?? ''; ?>" required>
                            </div>
                            
                            <div class="col-md-3">
                                <label class="form-label required">Apellido</label>
                                <input type="text" class="form-control" name="apellido" 
                                       value="<?php echo $conductor['apellido'] ?? ''; ?>" required>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label required">Email</label>
                                <input type="email" class="form-control" name="email" 
                                       value="<?php echo $conductor['email'] ?? ''; ?>" required>
                                <small class="text-muted">Será el username</small>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label required">Teléfono</label>
                                <input type="tel" class="form-control" id="telefono" name="telefono_visual" 
                                       value="<?php echo $conductor['telefono'] ?? ''; ?>" 
                                       placeholder="+57 300 123 4567" required>
                                <input type="hidden" name="telefono_completo" id="telefono_completo">

                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">Ciudad</label>
                                <input type="text" class="form-control" name="ciudad" 
                                       value="<?php echo $conductor['ciudad'] ?? ''; ?>">
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">Dirección</label>
                                <input type="text" class="form-control" name="direccion" 
                                       value="<?php echo $conductor['direccion'] ?? ''; ?>">
                            </div>
                            
                            <div class="col-md-12">
                                <label class="form-label">Observaciones</label>
                                <textarea class="form-control" name="observaciones" rows="2"><?php echo $conductor['observaciones'] ?? ''; ?></textarea>
                            </div>
                        </div>
                        
                        <h5 class="border-bottom pb-2 mb-3">🚙 Vehículos</h5>
                        <div id="vehiculosContainer">
                            <?php foreach($vehiculos as $index => $v): ?>
                            <div class="vehiculo-item">
                                <button type="button" class="btn btn-sm btn-danger btn-remove-vehiculo" onclick="removeVehiculo(this)">
                                    <i class="bi bi-trash"></i>
                                </button>
                                <input type="hidden" name="vehiculo[<?php echo $index; ?>][id]" value="<?php echo $v['id']; ?>">
                                <div class="row g-2">
                                    <div class="col-md-2">
                                        <input type="text" class="form-control" name="vehiculo[<?php echo $index; ?>][placa]" 
                                               value="<?php echo $v['placa']; ?>" placeholder="Placa *" required>
                                    </div>
                                    <div class="col-md-2">
                                        <input type="text" class="form-control" name="vehiculo[<?php echo $index; ?>][marca]" 
                                               value="<?php echo $v['marca']; ?>" placeholder="Marca">
                                    </div>
                                    <div class="col-md-2">
                                        <input type="text" class="form-control" name="vehiculo[<?php echo $index; ?>][modelo]" 
                                               value="<?php echo $v['modelo']; ?>" placeholder="Modelo">
                                    </div>
                                    <div class="col-md-1">
                                        <input type="number" class="form-control" name="vehiculo[<?php echo $index; ?>][anio]" 
                                               value="<?php echo $v['anio']; ?>" placeholder="Año">
                                    </div>
                                    <div class="col-md-2">
                                        <input type="text" class="form-control" name="vehiculo[<?php echo $index; ?>][color]" 
                                               value="<?php echo $v['color']; ?>" placeholder="Color">
                                    </div>
                                    <div class="col-md-3">
                                        <select class="form-select" name="vehiculo[<?php echo $index; ?>][tipo_vehiculo]" onchange="updateCapacidad(this, <?php echo $index; ?>)">
                                            <?php foreach($tipos_vehiculos as $tv): ?>
                                            <option value="<?php echo $tv['nombre']; ?>" 
                                                    data-capacidad="<?php echo $tv['capacidad_pasajeros']; ?>"
                                                    <?php echo $v['tipo_vehiculo']===$tv['nombre']?'selected':''; ?>>
                                                <?php echo $tv['nombre']; ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <button type="button" class="btn btn-sm btn-outline-primary mb-4" onclick="addVehiculo()">
                            <i class="bi bi-plus-circle"></i> Agregar Vehículo
                        </button>
                        
                        <div class="border-top pt-3">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-circle me-2"></i><?php echo $editar ? 'Actualizar' : 'Crear'; ?>
                            </button>
                            <a href="conductores.php" class="btn btn-secondary">Cancelar</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/scripts.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/intl-tel-input@19.5.6/build/js/intlTelInput.min.js"></script>
    
    <script>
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
    
    document.querySelector('form').addEventListener('submit', function(e) {
        const fullNumber = iti.getNumber();
        document.getElementById('telefono_completo').value = fullNumber;
        
        if (!iti.isValidNumber()) {
            e.preventDefault();
            alert('Por favor ingresa un número de teléfono válido');
            return false;
        }
    });
    
    let vehiculoIndex = <?php echo count($vehiculos); ?>;
    const tiposVehiculos = <?php echo json_encode($tipos_vehiculos); ?>;
    
    function updateCapacidad(select, index) {
        const capacidad = select.options[select.selectedIndex].dataset.capacidad;
        const input = document.querySelector(`input[name="vehiculo[${index}][capacidad_pasajeros]"]`);
        if (input) input.value = capacidad;
    }
    
    function addVehiculo() {
        const container = document.getElementById('vehiculosContainer');
        let tiposOptions = tiposVehiculos.map(t => 
            `<option value="${t.nombre}" data-capacidad="${t.capacidad_pasajeros}">${t.nombre}</option>`
        ).join('');
        
        const html = `
            <div class="vehiculo-item">
                <button type="button" class="btn btn-sm btn-danger btn-remove-vehiculo" onclick="removeVehiculo(this)">
                    <i class="bi bi-trash"></i>
                </button>
                <input type="hidden" name="vehiculo[${vehiculoIndex}][id]" value="0">
                <input type="hidden" name="vehiculo[${vehiculoIndex}][capacidad_pasajeros]" value="3">
                <div class="row g-2">Escribe 
                    <div class="col-md-2"><input type="text" class="form-control" name="vehiculo[${vehiculoIndex}][placa]" placeholder="Placa *" required></div>
                    <div class="col-md-2"><input type="text" class="form-control" name="vehiculo[${vehiculoIndex}][marca]" placeholder="Marca"></div>
                    <div class="col-md-2"><input type="text" class="form-control" name="vehiculo[${vehiculoIndex}][modelo]" placeholder="Modelo"></div>
                    <div class="col-md-1"><input type="number" class="form-control" name="vehiculo[${vehiculoIndex}][anio]" placeholder="Año"></div>
                    <div class="col-md-2"><input type="text" class="form-control" name="vehiculo[${vehiculoIndex}][color]" placeholder="Color"></div>
                    <div class="col-md-3"><select class="form-select" name="vehiculo[${vehiculoIndex}][tipo_vehiculo]" onchange="updateCapacidad(this, ${vehiculoIndex})">${tiposOptions}</select></div>
                </div>
            </div>
        `;
        container.insertAdjacentHTML('beforeend', html);
        vehiculoIndex++;
    }
    
    function removeVehiculo(btn) {
        btn.closest('.vehiculo-item').remove();
    }
    </script>
</body>
</html>