<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once 'config/database.php';

$error = '';
$exito = '';

// Tipos de vehículos
$tipos_vehiculos = [];
$result = $conn->query("SELECT nombre, capacidad_pasajeros FROM tipos_vehiculos WHERE activo = 1 ORDER BY orden");
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $tipos_vehiculos[] = $row;
    }
} else {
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

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    $identificacion = limpiar_dato($_POST['identificacion']);
    $tipo_identificacion = $_POST['tipo_identificacion'];
    $nombre = limpiar_dato($_POST['nombre']);
    $apellido = limpiar_dato($_POST['apellido']);
    $telefono_completo = limpiar_dato($_POST['telefono_completo']);
    $email = limpiar_dato($_POST['email']);
    $ciudad = limpiar_dato($_POST['ciudad']);
    $direccion = limpiar_dato($_POST['direccion'] ?? '');
    
    $codigo_pais = '+57';
    if (preg_match('/^(\+\d{1,4})/', $telefono_completo, $matches)) {
        $codigo_pais = $matches[1];
    }
    
    $vehiculos = [];
    if (isset($_POST['vehiculo']) && is_array($_POST['vehiculo'])) {
        foreach ($_POST['vehiculo'] as $vehiculo) {
            if (!empty($vehiculo['placa'])) {
                $vehiculos[] = [
                    'placa' => strtoupper(limpiar_dato($vehiculo['placa'])),
                    'marca' => limpiar_dato($vehiculo['marca'] ?? ''),
                    'modelo' => limpiar_dato($vehiculo['modelo'] ?? ''),
                    'anio' => (int)($vehiculo['anio'] ?? 0),
                    'color' => limpiar_dato($vehiculo['color'] ?? ''),
                    'tipo_vehiculo' => $vehiculo['tipo_vehiculo'] ?? 'SEDAN 3',
                    'capacidad_pasajeros' => (int)($vehiculo['capacidad_pasajeros'] ?? 3)
                ];
            }
        }
    }
    
    if (empty($identificacion) || empty($nombre) || empty($apellido) || empty($telefono_completo) || 
        empty($email) || empty($ciudad)) {
        $error = "Complete todos los campos obligatorios (*)";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "El formato del email no es válido";
    } elseif (count($vehiculos) == 0) {
        $error = "Debe registrar al menos un vehículo";
    } else {
        $sql = "SELECT id FROM conductores WHERE identificacion = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $identificacion);
        $stmt->execute();
        $stmt->bind_result($existe_id);
        $existe = $stmt->fetch();
        $stmt->close();
        
        if ($existe) {
            $error = "Esta identificación ya está registrada";
        } else {
            $sql = "SELECT id FROM usuarios WHERE email = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $stmt->bind_result($existe_email_id);
            $existe_email = $stmt->fetch();
            $stmt->close();
            
            if ($existe_email) {
                $error = "Este email ya está registrado";
            } else {
                $conn->begin_transaction();
                
                try {
                    $username = $email;
                    $password_hash = password_hash($identificacion, PASSWORD_DEFAULT);
                    $rol = 'conductor';
                    $estado = 'activo';
                    $estado_conductor = 'disponible';
                    $fecha_ingreso = date('Y-m-d');
                    $numero_licencia = $identificacion;
                    $tipo_licencia = '';
                    $fecha_vencimiento = null;
                    $auto_registro = 1;
                    
                    $sql = "INSERT INTO usuarios (nombre, apellido, email, telefono, username, password, rol, estado) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("ssssssss", $nombre, $apellido, $email, $telefono_completo, $username, $password_hash, $rol, $estado);
                    $stmt->execute();
                    $usuario_id = $conn->insert_id;
                    $stmt->close();
                    
                    $sql = "INSERT INTO conductores (
                            usuario_id, identificacion, tipo_identificacion, codigo_pais, ciudad, direccion,
                            numero_licencia, tipo_licencia, fecha_vencimiento_licencia, 
                            estado_conductor, fecha_ingreso, auto_registro
                            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("issssssssssi", $usuario_id, $identificacion, $tipo_identificacion, $codigo_pais, 
                                     $ciudad, $direccion, $numero_licencia, $tipo_licencia, $fecha_vencimiento, 
                                     $estado_conductor, $fecha_ingreso, $auto_registro);
                    $stmt->execute();
                    $conductor_id = $conn->insert_id;
                    $stmt->close();
                    
                    foreach ($vehiculos as $v) {
                        $sql = "INSERT INTO vehiculos (
                                conductor_id, placa, marca, modelo, anio, color, tipo_vehiculo, capacidad_pasajeros, estado_vehiculo
                                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'activo')";
                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("isssissi", $conductor_id, $v['placa'], $v['marca'], $v['modelo'], 
                                         $v['anio'], $v['color'], $v['tipo_vehiculo'], $v['capacidad_pasajeros']);
                        $stmt->execute();
                        $stmt->close();
                    }
                    
                    $conn->commit();
                    
                    $exito = "¡Registro exitoso! <br><br>
                              <strong>Tus datos de acceso son:</strong><br>
                              Usuario: <strong>$email</strong><br>
                              Contraseña: <strong>$identificacion</strong><br><br>
                              <small>Puedes cambiar tu contraseña después de iniciar sesión</small>";
                    
                } catch (Exception $e) {
                    $conn->rollback();
                    $error = "Error al registrar: " . $e->getMessage();
                }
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
    <title>Registro de Conductor - Transporte VIP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/intl-tel-input@19.5.6/build/css/intlTelInput.css">
    <style>
        :root {
            --primary-color: #4e73df;
            --secondary-color: #858796;
            --success-color: #1cc88a;
            --danger-color: #e74a3b;
        }
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Nunito', sans-serif;
        }
        .register-container {
            max-width: 900px;
            margin: 50px auto;
            padding: 0 15px;
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .card-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, #224abe 100%);
            color: white;
            border-radius: 15px 15px 0 0 !important;
            padding: 30px;
            text-align: center;
        }
        .card-header h3 {
            margin: 0;
            font-weight: 700;
        }
        .card-body {
            padding: 30px;
        }
        .form-label {
            font-weight: 600;
            color: #5a5c69;
            margin-bottom: 8px;
        }
        .required::after { 
            content: " *"; 
            color: var(--danger-color); 
        }
        .form-control, .form-select {
            border-radius: 8px;
            border: 2px solid #e3e6f0;
            padding: 10px 15px;
        }
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(78, 115, 223, 0.25);
        }
        .btn-primary {
            background: var(--primary-color);
            border: none;
            border-radius: 8px;
            padding: 12px 30px;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-primary:hover {
            background: #224abe;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(78, 115, 223, 0.4);
        }
        .alert {
            border-radius: 8px;
            border: none;
        }
        .vehiculo-item { 
            background: #f8f9fc; 
            border: 2px dashed #e3e6f0; 
            padding: 20px; 
            margin-bottom: 15px; 
            border-radius: 10px; 
            position: relative;
        }
        .vehiculo-item:hover {
            border-color: var(--primary-color);
            background: #f0f3ff;
        }
        .btn-remove-vehiculo { 
            position: absolute;
            top: 15px;
            right: 15px;
        }
        .section-title {
            color: var(--primary-color);
            font-weight: 700;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 3px solid var(--primary-color);
        }
        .iti { width: 100%; }
        .iti__flag-container { z-index: 10; }
        .login-link {
            text-align: center;
            margin-top: 20px;
        }
        .login-link a {
            color: white;
            font-weight: 600;
            text-decoration: none;
        }
        .login-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="register-container">
        
        <div class="card">
            <div class="card-header">
                <h3><i class="bi bi-person-plus-fill me-2"></i>Registro de Conductor</h3>
                <p class="mb-0 mt-2">Completa tus datos para unirte a nuestro equipo</p>
            </div>
            
            <div class="card-body">
                
                <?php if($exito): ?>
                    <div class="alert alert-success">
                        <i class="bi bi-check-circle-fill me-2"></i>
                        <?php echo $exito; ?>
                        <hr>
                        <a href="index.php" class="btn btn-success mt-2">
                            <i class="bi bi-box-arrow-in-right me-2"></i>Ir a Iniciar Sesión
                        </a>
                    </div>
                <?php else: ?>
                
                <?php if($error): ?>
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST">
                    
                    <h5 class="section-title">
                        <i class="bi bi-person-circle me-2"></i>Datos Personales
                    </h5>
                    <div class="row g-3 mb-4">
                        <div class="col-md-3">
                            <label class="form-label required">Tipo ID</label>
                            <select class="form-select" name="tipo_identificacion" required>
                                <option value="cedula">Cédula</option>
                                <option value="pasaporte">Pasaporte</option>
                                <option value="dni">DNI</option>
                                <option value="otro">Otro</option>
                            </select>
                        </div>
                        
                        <div class="col-md-3">
                            <label class="form-label required">Número ID</label>
                            <input type="text" class="form-control" name="identificacion" required>
                            <small class="text-muted">Será tu contraseña inicial</small>
                        </div>
                        
                        <div class="col-md-3">
                            <label class="form-label required">Nombre</label>
                            <input type="text" class="form-control" name="nombre" required>
                        </div>
                        
                        <div class="col-md-3">
                            <label class="form-label required">Apellido</label>
                            <input type="text" class="form-control" name="apellido" required>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label required">Email</label>
                            <input type="email" class="form-control" name="email" required>
                            <small class="text-muted">Será tu nombre de usuario</small>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label required">Teléfono</label>
                            <input type="tel" class="form-control" id="telefono" name="telefono_visual" 
                                   placeholder="+57 300 123 4567" required>
                            <input type="hidden" name="telefono_completo" id="telefono_completo">

                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label required">Ciudad</label>
                            <input type="text" class="form-control" name="ciudad" required>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">Dirección</label>
                            <input type="text" class="form-control" name="direccion">
                        </div>
                    </div>
                    
                    <h5 class="section-title">
                        <i class="bi bi-car-front-fill me-2"></i>Vehículos
                    </h5>
                    <p class="text-muted mb-3">Registra al menos un vehículo</p>
                    
                    <div id="vehiculosContainer">
                        <div class="vehiculo-item">
                            <input type="hidden" name="vehiculo[0][id]" value="0">
                            <input type="hidden" name="vehiculo[0][capacidad_pasajeros]" value="3">
                            <div class="row g-2">
                                <div class="col-md-2">
                                    <input type="text" class="form-control" name="vehiculo[0][placa]" placeholder="Placa *" required>
                                </div>
                                <div class="col-md-2">
                                    <input type="text" class="form-control" name="vehiculo[0][marca]" placeholder="Marca">
                                </div>
                                <div class="col-md-2">
                                    <input type="text" class="form-control" name="vehiculo[0][modelo]" placeholder="Modelo">
                                </div>
                                <div class="col-md-1">
                                    <input type="number" class="form-control" name="vehiculo[0][anio]" placeholder="Año">
                                </div>
                                <div class="col-md-2">
                                    <input type="text" class="form-control" name="vehiculo[0][color]" placeholder="Color">
                                </div>
                                <div class="col-md-3">
                                    <select class="form-select" name="vehiculo[0][tipo_vehiculo]" onchange="updateCapacidad(this, 0)">
                                        <?php foreach($tipos_vehiculos as $tv): ?>
                                        <option value="<?php echo $tv['nombre']; ?>" data-capacidad="<?php echo $tv['capacidad_pasajeros']; ?>">
                                            <?php echo $tv['nombre']; ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <button type="button" class="btn btn-outline-primary btn-sm mb-4" onclick="addVehiculo()">
                        <i class="bi bi-plus-circle me-2"></i>Agregar Otro Vehículo
                    </button>
                    
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="bi bi-check-circle me-2"></i>Registrarme
                        </button>
                    </div>
                </form>
                
                <?php endif; ?>
            </div>
        </div>
        
        <div class="login-link">
            <p>¿Ya tienes cuenta? <a href="index.php">Iniciar Sesión</a></p>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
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
    
    let vehiculoIndex = 1;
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
                <div class="row g-2">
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
        if (document.querySelectorAll('.vehiculo-item').length > 1) {
            btn.closest('.vehiculo-item').remove();
        } else {
            alert('Debes tener al menos un vehículo registrado');
        }
    }
    </script>
</body>
</html>