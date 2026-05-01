<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once 'config/database.php';
require_once 'funciones_trazabilidad.php';

verificar_sesion();
verificar_rol(['administrador', 'secretaria']);

// ⭐ FUNCIÓN ENVIAR WHATSAPP WHAPIFY
function enviarWhatsAppWhapify($telefono, $nombre, $fecha, $hora, $origen, $destino, $pasajeros, $valor) {
    $api_token = "1780738.1h4xrRENw4pLZTLUWgCu1mMZWgmIetkdBq";
    $base_url = "https://ap.whapify.ai/api";
    
    // DEBUG
    error_log("=== WHATSAPP DEBUG ===");
    error_log("Teléfono recibido: $telefono");
    
    // Limpiar teléfono
    $telefono = preg_replace('/[^0-9+]/', '', $telefono);
    if (substr($telefono, 0, 1) !== '+') {
        $telefono = '+' . $telefono;
    }
    
    error_log("Teléfono limpio: $telefono");
    
    // PASO 1: Crear/buscar contacto
    $ch = curl_init("$base_url/contacts");
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_HTTPHEADER => [
            "X-ACCESS-TOKEN: $api_token",
            "Content-Type: application/json"
        ],
        CURLOPT_POSTFIELDS => json_encode([
            "phone" => $telefono,
            "first_name" => $nombre
        ])
    ]);
    
    $res = json_decode(curl_exec($ch), true);
    curl_close($ch);
    
    $contact_id = $res['data']['id'] ?? null;
    
    if (!$contact_id) {
        error_log("❌ No se obtuvo contact_id");
        return false;
    }
    
    error_log("✅ Contact ID: $contact_id");
    
    // PASO 2: Enviar mensaje
    $ch = curl_init("$base_url/contacts/$contact_id/send_content");
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_HTTPHEADER => [
            "X-ACCESS-TOKEN: $api_token",
            "Content-Type: application/json"
        ],
        CURLOPT_POSTFIELDS => json_encode([
            "type" => "whatsapp_template",
            "template" => "bienvenida_transportcars",
            "lang" => "es_CO"
        ])
    ]);
    
    $response = curl_exec($ch);
    $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    error_log("HTTP: $http - Response: $response");
    
    if ($http == 200) {
        error_log("✅ WhatsApp enviado correctamente");
        return true;
    }
    
    error_log("❌ Error enviando WhatsApp");
    return false;
}

// ⭐ FUNCIONES AUXILIARES
function obtenerTelefonoCliente($cliente_id, $conn) {
    $sql = "SELECT u.telefono FROM clientes c 
            INNER JOIN usuarios u ON c.usuario_id = u.id 
            WHERE c.id = $cliente_id";
    $result = $conn->query($sql);
    return $result ? $result->fetch_assoc()['telefono'] : null;
}

function obtenerNombreCliente($cliente_id, $conn) {
    $sql = "SELECT CONCAT(u.nombre, ' ', u.apellido) as nombre 
            FROM clientes c 
            INNER JOIN usuarios u ON c.usuario_id = u.id 
            WHERE c.id = $cliente_id";
    $result = $conn->query($sql);
    return $result ? $result->fetch_assoc()['nombre'] : '';
}

$error = '';
$editar = false;
$reserva = null;

$reserva_id = null;
if (isset($_POST['reserva_id']) && !empty($_POST['reserva_id'])) {
    $reserva_id = (int)$_POST['reserva_id'];
    $editar = ($reserva_id > 0);
} elseif (isset($_GET['id'])) {
    $reserva_id = (int)$_GET['id'];
    $editar = ($reserva_id > 0);
}

if ($reserva_id > 0) {
    $sql = "SELECT * FROM reservas WHERE id = $reserva_id";
    $result = $conn->query($sql);
    if ($result && $result->num_rows > 0) {
        $reserva = $result->fetch_assoc();
    } else {
        $editar = false;
    }
} else {
    $editar = false;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $cliente_id = (int)$_POST['cliente_id'];
        $conductor_id = !empty($_POST['conductor_id']) ? (int)$_POST['conductor_id'] : null;
        $vehiculo_id = !empty($_POST['vehiculo_id']) ? (int)$_POST['vehiculo_id'] : null;
        
        $fecha_servicio = limpiar_dato($_POST['fecha_servicio']);
        $origen = limpiar_dato($_POST['origen']);
        $destino = limpiar_dato($_POST['destino']);
        $tipo_servicio = limpiar_dato($_POST['tipo_servicio']);
        $ciudad = limpiar_dato($_POST['ciudad']);
        $vehiculo_requerido = limpiar_dato($_POST['vehiculo_requerido']);
        $nombre_pasajero = limpiar_dato($_POST['nombre_pasajero'] ?? '');
        
        $identificacion = limpiar_dato($_POST['identificacion'] ?? '');
        $telefono_cliente = limpiar_dato($_POST['telefono_cliente'] ?? '');
        $telefono_conductor = limpiar_dato($_POST['telefono_conductor'] ?? '');
        
        // Campos opcionales solo para aeropuerto
        $numero_vuelo = ($tipo_servicio === 'aeropuerto') ? limpiar_dato($_POST['numero_vuelo'] ?? '') : '';
        
        $valor_cliente = (float)str_replace('.', '', $_POST['valor_cliente'] ?? '0');
        $recargo = (float)str_replace('.', '', $_POST['recargo'] ?? '0');
        $valor_conductor = (float)str_replace('.', '', $_POST['valor_conductor'] ?? '0');
        $comision = (float)str_replace('.', '', $_POST['comision'] ?? '0');
        $ganancia = ($valor_cliente + $recargo) - $valor_conductor;
        $valor_total = $valor_cliente + $recargo;
        
        $num_pasajeros = (int)($_POST['numero_pasajeros'] ?? 1);
        $observaciones = limpiar_dato($_POST['observaciones'] ?? '');
        $metodo_pago = limpiar_dato($_POST['metodo_pago'] ?? 'efectivo');
        
        if (empty($cliente_id) || empty($identificacion) || empty($fecha_servicio) || empty($origen) || empty($destino) || 
            empty($ciudad) || empty($vehiculo_requerido) || $valor_cliente <= 0) {
            $error = "Complete todos los campos obligatorios marcados con *";
        } else {
            $estado_inicial = is_null($conductor_id) ? 'sin_asignar' : 'asignado';
            
            if ($editar) {
                $estado_guardar = $estado_inicial;
                if (in_array($reserva['estado'], ['completado', 'cancelado'])) {
                    $estado_guardar = $reserva['estado'];
                }

                $cond_null = is_null($conductor_id) ? 'NULL' : $conductor_id;
                $vehi_null = is_null($vehiculo_id) ? 'NULL' : $vehiculo_id;
                
                $sql = "UPDATE reservas SET cliente_id=$cliente_id, conductor_id=$cond_null, vehiculo_id=$vehi_null,
                        fecha_servicio='$fecha_servicio', origen='$origen', destino='$destino', tipo_servicio='$tipo_servicio',
                        ciudad='$ciudad', vehiculo_requerido='$vehiculo_requerido',
                        nombre_pasajero='$nombre_pasajero', identificacion='$identificacion', numero_vuelo='$numero_vuelo',
                        telefono_cliente='$telefono_cliente', telefono_conductor='$telefono_conductor',
                        numero_pasajeros=$num_pasajeros, valor_cliente=$valor_cliente, recargo=$recargo,
                        valor_conductor=$valor_conductor, comision=$comision, ganancia=$ganancia, valor_total=$valor_total,
                        metodo_pago='$metodo_pago', observaciones='$observaciones', estado='$estado_guardar'
                        WHERE id={$reserva['id']}";
                
                if ($conn->query($sql)) {
                    registrar_trazabilidad_servicio($reserva['id'], $conn);
                    $_SESSION['mensaje'] = "Reserva actualizada correctamente";
                    header("Location: reservas.php");
                    exit();
                } else {
                    $error = "Error: " . $conn->error;
                }
            } else {
                $cond_null = is_null($conductor_id) ? 'NULL' : $conductor_id;
                $vehi_null = is_null($vehiculo_id) ? 'NULL' : $vehiculo_id;
                
                $sql = "INSERT INTO reservas (cliente_id,conductor_id,vehiculo_id,fecha_servicio,origen,destino,tipo_servicio,
                        ciudad,vehiculo_requerido,nombre_pasajero,identificacion,numero_vuelo,
                        telefono_cliente,telefono_conductor,
                        numero_pasajeros,valor_cliente,recargo,valor_conductor,comision,ganancia,valor_total,
                        observaciones,estado,metodo_pago) VALUES (
                        $cliente_id,$cond_null,$vehi_null,'$fecha_servicio','$origen','$destino','$tipo_servicio',
                        '$ciudad','$vehiculo_requerido','$nombre_pasajero','$identificacion','$numero_vuelo',
                        '$telefono_cliente','$telefono_conductor',
                        $num_pasajeros,$valor_cliente,$recargo,$valor_conductor,$comision,$ganancia,$valor_total,
                        '$observaciones','$estado_inicial','$metodo_pago')";
                
                if ($conn->query($sql)) {
                    $nueva_reserva_id = $conn->insert_id;
                    $mensaje = "Reserva creada correctamente";
                    
                    // ⭐ ENVIAR WHATSAPP AUTOMÁTICO
                    $tel_whatsapp = !empty($telefono_cliente) ? $telefono_cliente : obtenerTelefonoCliente($cliente_id, $conn);
                    if ($tel_whatsapp) {
                        $whatsapp_enviado = enviarWhatsAppWhapify(
                            $tel_whatsapp,
                            obtenerNombreCliente($cliente_id, $conn),
                            date('d/m/Y', strtotime($fecha_servicio)),
                            date('H:i', strtotime($fecha_servicio)),
                            $origen,
                            $destino,
                            $num_pasajeros,
                            number_format($valor_total, 0)
                        );
                        
                        if ($whatsapp_enviado) {
                            $mensaje .= " - WhatsApp enviado ✓";
                        } else {
                            $mensaje .= " - ⚠️ WhatsApp NO enviado"; // ← AGREGA ESTO
                        }
                    }
                    
                    $trazabilidad_ok = registrar_trazabilidad_servicio($nueva_reserva_id, $conn);
                    if ($trazabilidad_ok) {
                        $mensaje .= " - Trazabilidad registrada";
                    }
                    
                    if (file_exists('enviar_emails_reserva.php')) {
                        include_once 'enviar_emails_reserva.php';
                        if (function_exists('enviar_emails_reserva')) {
                            $resultado_emails = enviar_emails_reserva($nueva_reserva_id, !is_null($conductor_id), $conn);
                        
                        $enviados = [];
                        if ($resultado_emails['cliente']) $enviados[] = "cliente";
                        if ($resultado_emails['conductor']) $enviados[] = "conductor";
                        
                        if (count($enviados) > 0) {
                            $mensaje .= " - Emails: " . implode(", ", $enviados);
                        }
                        }
                    }
                    
                    $_SESSION['mensaje'] = $mensaje;
                    header("Location: reservas.php");
                    exit();
                } else {
                    $error = "Error: " . $conn->error;
                }
            }
        }
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Obtener clientes
$clientes = [];
$cond_cliente = ($editar && !empty($reserva['cliente_id'])) ? " OR cl.id = {$reserva['cliente_id']} " : "";
$result = $conn->query("SELECT cl.id, CONCAT(u.nombre, ' ', u.apellido) as nombre, u.email, u.telefono, cl.empresa
                        FROM clientes cl 
                        INNER JOIN usuarios u ON cl.usuario_id = u.id 
                        WHERE u.estado='activo' $cond_cliente ORDER BY u.nombre");
if ($result) while($row = $result->fetch_assoc()) {
    $row['id'] = (int)$row['id'];
    $clientes[] = $row;
}

// Obtener conductores
$conductores = [];
$cond_conductor = ($editar && !empty($reserva['conductor_id'])) ? " OR c.id = {$reserva['conductor_id']} " : "";
$result = $conn->query("SELECT c.id, CONCAT(u.nombre, ' ', u.apellido) as nombre 
                        FROM conductores c 
                        INNER JOIN usuarios u ON c.usuario_id = u.id 
                        WHERE u.estado='activo' $cond_conductor ORDER BY u.nombre");
if ($result) while($row = $result->fetch_assoc()) {
    $row['id'] = (int)$row['id'];
    $conductores[] = $row;
}

// Obtener vehículos de AMBAS tablas (principal + secundarios)
$vehiculos = [];

// Primero los vehículos principales
$cond_vehiculo = ($editar && !empty($reserva['vehiculo_id'])) ? " OR id = {$reserva['vehiculo_id']} " : "";
$result = $conn->query("SELECT id, placa, marca, modelo, conductor_id FROM vehiculos WHERE estado_vehiculo = 'activo' $cond_vehiculo ORDER BY placa");
if ($result) {
    while($row = $result->fetch_assoc()) {
        $vehiculos[] = [
            'id' => (int)$row['id'],
            'placa' => $row['placa'],
            'marca' => $row['marca'],
            'modelo' => $row['modelo'],
            'conductor_id' => $row['conductor_id'] ? (int)$row['conductor_id'] : null,
            'fuente' => 'principal'
        ];
    }
}

// Luego los secundarios (si la tabla existe)
$check = $conn->query("SHOW TABLES LIKE 'vehiculos_secundarios'");
if ($check && $check->num_rows > 0) {
    $result = $conn->query("SELECT id, placa, marca, modelo, conductor_id FROM vehiculos_secundarios WHERE activo = 1 $cond_vehiculo ORDER BY placa");
    if ($result) {
        while($row = $result->fetch_assoc()) {
            $vehiculos[] = [
                'id' => (int)$row['id'],
                'placa' => $row['placa'],
                'marca' => $row['marca'],
                'modelo' => $row['modelo'],
                'conductor_id' => $row['conductor_id'] ? (int)$row['conductor_id'] : null,
                'fuente' => 'secundario'
            ];
        }
    }
}

// Obtener tipos de vehículos
$tipos_vehiculos = [];
$result = $conn->query("SELECT nombre, capacidad_pasajeros FROM tipos_vehiculos WHERE activo = 1 ORDER BY orden, nombre");
if ($result) {
    while($row = $result->fetch_assoc()) {
        $tipos_vehiculos[] = $row;
    }
} else {
    $tipos_vehiculos = [
        ['nombre' => 'SEDAN', 'capacidad_pasajeros' => 4],
        ['nombre' => 'SUV', 'capacidad_pasajeros' => 6],
        ['nombre' => 'VAN', 'capacidad_pasajeros' => 8]
    ];
}

$vehiculos_json = json_encode($vehiculos);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title><?php echo $editar ? 'Editar' : 'Nueva'; ?> Reserva</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/intl-tel-input@19.5.6/build/css/intlTelInput.css">
    <style>
        .cliente-badge,
            .conductor-badge {
                display: none !important;
            }
        .required-field::after { content: " *"; color: red; }
        
        .iti { width: 100%; }
        .iti__flag-container { z-index: 10; }
        
        .autocomplete-container { position: relative; }
        
        .autocomplete-dropdown {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border: 1px solid #ced4da;
            border-top: none;
            max-height: 250px;
            overflow-y: auto;
            z-index: 1000;
            display: none;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        .autocomplete-dropdown.show { display: block; }
        
        .autocomplete-item {
            padding: 10px;
            cursor: pointer;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .autocomplete-item:hover {
            background-color: #e9ecef;
        }
        
        .autocomplete-item .name {
            font-weight: 600;
            color: #212529;
        }
        
        .autocomplete-item .details {
            font-size: 0.85rem;
            color: #6c757d;
        }
        
        .cliente-badge {
            background: #e7f3ff;
            border: 1px solid #4e73df;
            padding: 8px 12px;
            border-radius: 4px;
            margin-top: 8px;
            display: none;
        }
        
        .cliente-badge.show { display: block; }
        
        .conductor-badge {
            background: #fff3e0;
            border: 1px solid #e67e22;
            padding: 8px 12px;
            border-radius: 4px;
            margin-top: 8px;
            display: none;
        }
        
        .conductor-badge.show { display: block; }
        
        /* ⭐ HIGHLIGHT para vehículos del conductor */
        .vehiculo-asignado {
            background-color: #d4edda !important;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <?php include 'includes/menu.php'; ?>
    
    <div class="main-content">
        <div class="top-navbar">
            <button class="btn-toggle-sidebar" id="toggleSidebar"><i class="bi bi-list"></i></button>
            <div class="navbar-title">
                <h4><?php echo $editar ? 'Editar' : 'Nueva'; ?> Reserva</h4>
            </div>
        </div>
        
        <div class="content-wrapper">
            <?php if($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-body">
                    <form method="POST">
                        <?php if ($editar && $reserva): ?>
                            <input type="hidden" name="reserva_id" value="<?php echo $reserva['id']; ?>">
                        <?php endif; ?>
                        <div class="row g-3">
                            
                            <!-- BUSCADOR DE CLIENTES -->
                            <div class="col-md-6">
                                <label class="form-label required-field">Cliente</label>
                                
                                <div class="autocomplete-container">
                                    <input type="text" 
                                           class="form-control" 
                                           id="buscarCliente" 
                                           placeholder="Escribe el nombre del cliente..."
                                           autocomplete="off">
                                    
                                    <div id="autocompleteDropdown" class="autocomplete-dropdown"></div>
                                </div>
                                
                                <input type="hidden" name="cliente_id" id="clienteId" value="<?php echo $editar ? ($reserva['cliente_id'] ?? '') : ''; ?>" required>
                                
                                <div id="clienteBadge" class="cliente-badge">
                                    <strong id="clienteNombre"></strong><br>
                                    <small id="clienteDetalles"></small>
                                    <button type="button" class="btn btn-sm btn-link float-end" onclick="limpiarCliente()">
                                        <i class="bi bi-x-circle"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">Nombre Pasajero (opcional)</label>
                                <input type="text" class="form-control" name="nombre_pasajero" 
                                       value="<?php echo $reserva['nombre_pasajero'] ?? ''; ?>">
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label required-field">Identificación Pasajero</label>
                                <input type="text" class="form-control" name="identificacion" id="identificacion"
                                       value="<?php echo $reserva['identificacion'] ?? ''; ?>" placeholder="Documento de identidad" required>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">Celular del Cliente</label>
                                <input type="tel" class="form-control" id="telefono_cliente_visual" 
                                       value="<?php echo $reserva['telefono_cliente'] ?? ''; ?>" placeholder="+57 300 123 4567">
                                <input type="hidden" name="telefono_cliente" id="telefono_cliente">
                            </div>
                            
                            <div class="col-md-4">
                                <label class="form-label required-field">Fecha y Hora</label>
                                <input type="datetime-local" class="form-control" name="fecha_servicio" 
                                       value="<?php echo $reserva ? date('Y-m-d\TH:i', strtotime($reserva['fecha_servicio'])) : ''; ?>" required>
                            </div>
                            
                            <div class="col-md-12">
                                <label class="form-label required-field">Tipo Servicio</label>
                                <div class="d-flex gap-3 flex-wrap">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="tipo_servicio" id="tipo_urbano" 
                                               value="urbano" <?php echo ($reserva['tipo_servicio']??'urbano')==='urbano'?'checked':''; ?> required>
                                        <label class="form-check-label" for="tipo_urbano">Urbano</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="tipo_servicio" id="tipo_aeropuerto" 
                                               value="aeropuerto" <?php echo ($reserva['tipo_servicio']??'')==='aeropuerto'?'checked':''; ?>>
                                        <label class="form-check-label" for="tipo_aeropuerto">Aeropuerto</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="tipo_servicio" id="tipo_horas" 
                                               value="por_horas" <?php echo ($reserva['tipo_servicio']??'')==='por_horas'?'checked':''; ?>>
                                        <label class="form-check-label" for="tipo_horas">Por Horas</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="tipo_servicio" id="tipo_larga_distancia" 
                                               value="larga_distancia" <?php echo ($reserva['tipo_servicio']??'')==='larga_distancia'?'checked':''; ?>>
                                        <label class="form-check-label" for="tipo_larga_distancia">Larga Distancia</label>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Campos condicionales para AEROPUERTO -->
                            <div class="col-md-6" id="campo_numero_vuelo" style="display: <?php echo ($reserva['tipo_servicio']??'')==='aeropuerto'?'block':'none'; ?>;">
                                <label class="form-label">Número de Vuelo</label>
                                <input type="text" class="form-control" name="numero_vuelo" id="numero_vuelo"
                                       value="<?php echo $reserva['numero_vuelo'] ?? ''; ?>" placeholder="Ej: AA1234">
                            </div>
                            

                            
                            <div class="col-md-6">
                                <label class="form-label">Pasajeros</label>
                                <input type="number" class="form-control" name="numero_pasajeros" min="1" 
                                       value="<?php echo $reserva['numero_pasajeros'] ?? 1; ?>">
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label required-field">Origen</label>
                                <input type="text" class="form-control" name="origen" 
                                       value="<?php echo $reserva['origen'] ?? ''; ?>" required>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label required-field">Destino</label>
                                <input type="text" class="form-control" name="destino" 
                                       value="<?php echo $reserva['destino'] ?? ''; ?>" required>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label required-field">Ciudad</label>
                                <input type="text" class="form-control" name="ciudad" 
                                       value="<?php echo $reserva['ciudad'] ?? ''; ?>" required>
                            </div>
                            
                            <div class="col-md-4">
                                <label class="form-label required-field">Vehículo Requerido</label>
                                <select class="form-select" name="vehiculo_requerido" required>
                                    <option value="">Seleccione</option>
                                    <?php foreach($tipos_vehiculos as $tv): ?>
                                        <option value="<?php echo $tv['nombre']; ?>" 
                                                <?php echo (($reserva['vehiculo_requerido']??'')===$tv['nombre'])?'selected':''; ?>>
                                            <?php echo $tv['nombre']; ?> 
                                            (<?php echo $tv['capacidad_pasajeros']; ?> pax)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <!-- ⭐ ESTADO DE ASIGNACIÓN -->
                            <div class="col-md-12 mt-3 mb-3">
                                <div class="card bg-light border-0">
                                    <div class="card-body">
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">Asignación de Conductor y Vehículo</label>
                                            <div>
                                                <div class="form-check form-check-inline">
                                                    <input class="form-check-input" type="radio" name="estado_asignacion" id="asignado" value="asignado" <?php echo ($editar && !empty($reserva['conductor_id']) ? 'checked' : ''); ?>>
                                                    <label class="form-check-label" for="asignado">Asignado</label>
                                                </div>
                                                <div class="form-check form-check-inline">
                                                    <input class="form-check-input" type="radio" name="estado_asignacion" id="no_asignado" value="no_asignado" <?php echo (!$editar || empty($reserva['conductor_id']) ? 'checked' : ''); ?>>
                                                    <label class="form-check-label" for="no_asignado">No asignado</label>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="row g-3" id="contenedor_asignacion" style="<?php echo (!$editar || empty($reserva['conductor_id']) ? 'display: none;' : ''); ?>">
                                            <!-- ⭐ CONDUCTOR con buscador -->
                                            <div class="col-md-4">
                                                <label class="form-label">Conductor</label>
                                                
                                                <div class="autocomplete-container">
                                                    <input type="text" 
                                                           class="form-control" 
                                                           id="buscarConductor" 
                                                           placeholder="Escribe el nombre del conductor..."
                                                           autocomplete="off">
                                                    
                                                    <div id="autocompleteConductorDropdown" class="autocomplete-dropdown"></div>
                                                </div>
                                                
                                                <input type="hidden" name="conductor_id" id="conductor_id">
                                                
                                                <div id="conductorBadge" class="conductor-badge">
                                                    <strong id="conductorNombre"></strong>
                                                    <button type="button" class="btn btn-sm btn-link float-end" onclick="limpiarConductor()">
                                                        <i class="bi bi-x-circle"></i>
                                                    </button>
                                                </div>
                                                <small class="text-muted">Selecciona conductor para ver sus vehículos</small>
                                            </div>
                                            
                                            <!-- ⭐ VEHÍCULO (se filtra por conductor) -->
                                            <div class="col-md-8">
                                                <label class="form-label">Vehículo</label>
                                                <select class="form-select" name="vehiculo_id" id="vehiculo_id">
                                                    <option value="">Sin asignar</option>
                                                </select>
                                                <small class="text-muted" id="info_vehiculos">Selecciona un conductor primero</small>
                                            </div>
                                            
                                            <!-- ⭐ CELULAR CONDUCTOR -->
                                            <div class="col-md-12 mt-2">
                                                <label class="form-label">Celular del Conductor (opcional)</label>
                                                <input type="tel" class="form-control" id="telefono_conductor_visual" 
                                                       value="<?php echo $reserva['telefono_conductor'] ?? ''; ?>" placeholder="+57 300 123 4567">
                                                <input type="hidden" name="telefono_conductor" id="telefono_conductor">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">Método de Pago</label>
                                <select class="form-select" name="metodo_pago">
                                    <option value="efectivo" <?php echo ($reserva['metodo_pago']??'')==='efectivo'?'selected':''; ?>>Efectivo</option>
                                    <option value="transferencia" <?php echo ($reserva['metodo_pago']??'')==='transferencia'?'selected':''; ?>>Transferencia</option>
                                    <option value="tarjeta" <?php echo ($reserva['metodo_pago']??'')==='tarjeta'?'selected':''; ?>>Tarjeta</option>
                                    <option value="credito" <?php echo ($reserva['metodo_pago']??'')==='credito'?'selected':''; ?>>Crédito</option>
                                    <option value="pagado" <?php echo ($reserva['metodo_pago']??'')==='pagado'?'selected':''; ?>>Pagado</option>
                                </select>
                            </div>
                            
                            <div class="col-md-3">
                                <label class="form-label required-field">Valor Cliente</label>
                                <input type="text" class="form-control" name="valor_cliente" id="valor_cliente" 
                                       value="<?php echo isset($reserva['valor_cliente']) ? (int)$reserva['valor_cliente'] : ''; ?>" placeholder="0" required>
                            </div>
                            
                            <div class="col-md-3">
                                <label class="form-label">Recargo</label>
                                <input type="text" class="form-control" name="recargo" id="recargo" 
                                       value="<?php echo isset($reserva['recargo']) ? (int)$reserva['recargo'] : ''; ?>" placeholder="0">
                            </div>
                            
                            <div class="col-md-3">
                                <label class="form-label">Valor Conductor</label>
                                <input type="text" class="form-control" name="valor_conductor" id="valor_conductor" 
                                       value="<?php echo isset($reserva['valor_conductor']) ? (int)$reserva['valor_conductor'] : ''; ?>" placeholder="0">
                            </div>
                            
                            <div class="col-md-3">
                                <label class="form-label">Comisión</label>
                                <input type="text" class="form-control" name="comision" id="comision" 
                                       value="<?php echo isset($reserva['comision']) ? (int)$reserva['comision'] : ''; ?>" placeholder="0">
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">Ganancia (auto)</label>
                                <input type="text" class="form-control bg-light" id="ganancia" readonly>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">Total (auto)</label>
                                <input type="text" class="form-control bg-light" id="valor_total" readonly>
                            </div>
                            
                            <div class="col-md-12">
                                <label class="form-label">Observaciones</label>
                                <textarea class="form-control" name="observaciones" rows="2"><?php echo $reserva['observaciones'] ?? ''; ?></textarea>
                            </div>
                            
                            <div class="col-md-12">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-check-circle me-2"></i><?php echo $editar ? 'Actualizar' : 'Crear'; ?>
                                </button>
                                <a href="reservas.php" class="btn btn-secondary">Cancelar</a>
                            </div>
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
    // Configuración compartida de intlTelInput
    const itiConfig = {
        initialCountry: "co",
        preferredCountries: ["co", "ve", "us", "es"],
        separateDialCode: true,
        autoPlaceholder: "aggressive",
        formatOnDisplay: true,
        nationalMode: false,
        utilsScript: "https://cdn.jsdelivr.net/npm/intl-tel-input@19.5.6/build/js/utils.js"
    };

    // Inicializar para Cliente
    const inputClientPhone = document.querySelector("#telefono_cliente_visual");
    const itiClient = window.intlTelInput(inputClientPhone, itiConfig);
    
    // Inicializar para Conductor
    const inputDriverPhone = document.querySelector("#telefono_conductor_visual");
    const itiDriver = window.intlTelInput(inputDriverPhone, itiConfig);
    
    function setPhoneMask(input) {
        input.addEventListener('input', function(e) {
            let value = this.value.replace(/\D/g, ''); // Solo números
            if (value && !this.value.startsWith('+')) {
                this.value = '+' + value;
            }
        });
        
        input.addEventListener('focus', function() {
            if (!this.value) {
                this.value = '+';
            }
        });
    }
    
    setPhoneMask(inputClientPhone);
    setPhoneMask(inputDriverPhone);
    
    document.querySelector('form').addEventListener('submit', function(e) {
        document.getElementById('telefono_cliente').value = itiClient.getNumber();
        document.getElementById('telefono_conductor').value = itiDriver.getNumber();
        
        // Evitar doble envío
        const btn = this.querySelector('button[type="submit"]');
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="bi bi-hourglass-split me-2"></i>Guardando...';
        }
    });

   // 1. Agrupamos los IDs de todos los inputs que necesitan la máscara
    const inputsMoneda = [
        document.getElementById('valor_cliente'),
        document.getElementById('recargo'),
        document.getElementById('valor_conductor'),
        document.getElementById('comision')
    ];

    // 2. Creamos la función que hace la magia de formatear
    function aplicarMascaraMoneda(e) {
        // Obtenemos el valor actual y eliminamos todo lo que no sea un número
        let valor = e.target.value.replace(/\D/g, '');

        // Si el input está vacío, lo dejamos vacío
        if (valor === '') {
            e.target.value = '';
            return;
        }

        // Convertimos a entero para no tener decimales
        let numero = parseInt(valor, 10);

        // Formateamos el número al estilo español (puntos para miles)
        e.target.value = numero.toLocaleString('es-ES');
    }

    // 3. Recorremos nuestro grupo de inputs y les aplicamos el evento a cada uno
    inputsMoneda.forEach(function(input) {
        // Verificamos que el input exista en la página para evitar errores
        if (input) {
            input.addEventListener('input', aplicarMascaraMoneda);
        }
    });
    // ============================================================================
    // DATOS Y FUNCIÓN DE VEHÍCULOS (primero, porque los usan clientes y conductores)
    // ============================================================================
    const vehiculos = <?php echo $vehiculos_json; ?>;
    
    function filtrarVehiculos(conductorIdSeleccionado) {
        const sel = document.getElementById('vehiculo_id');
        const info = document.getElementById('info_vehiculos');
        
        sel.innerHTML = '<option value="">Sin asignar</option>';
        
        if (!conductorIdSeleccionado) {
            info.textContent = 'Selecciona un conductor primero';
            info.className = 'text-muted';
            return;
        }
        
        const conductorInt = Number(conductorIdSeleccionado);
        
        // Debug - puedes quitar estos console.log después
        console.log('--- DEBUG VEHÍCULOS ---');
        console.log('Conductor seleccionado (raw):', conductorIdSeleccionado, typeof conductorIdSeleccionado);
        console.log('Conductor seleccionado (Number):', conductorInt);
        console.log('Total vehículos cargados:', vehiculos.length);
        console.log('Vehículos:', JSON.stringify(vehiculos));
        
        const filtrados = vehiculos.filter(v => {
            const vCond = Number(v.conductor_id);
            console.log(`  Vehículo ${v.placa}: conductor_id=${v.conductor_id} (${typeof v.conductor_id}) vs ${conductorInt} => ${vCond === conductorInt}`);
            return vCond === conductorInt;
        });
        
        if (filtrados.length === 0) {
            info.textContent = '⚠️ Este conductor no tiene vehículos asignados';
            info.className = 'text-warning';
        } else {
            info.textContent = `✅ ${filtrados.length} vehículo(s) del conductor`;
            info.className = 'text-success';
            
            filtrados.forEach(v => {
                const opt = document.createElement('option');
                opt.value = v.id;
                const label = v.fuente === 'secundario' ? ' (Secundario)' : '';
                opt.textContent = `${v.placa} - ${v.marca} ${v.modelo}${label}`;
                opt.className = 'vehiculo-asignado';
                <?php if($reserva && $reserva['vehiculo_id']): ?>
                if(v.id == <?php echo $reserva['vehiculo_id']; ?>) opt.selected = true;
                <?php endif; ?>
                sel.appendChild(opt);
            });
        }
    }
    
    // ============================================================================
    // CLIENTES - Buscador por inicio de nombre (letra a letra)
    // ============================================================================
    const clientes = <?php echo json_encode($clientes); ?>;
    const buscarInput = document.getElementById('buscarCliente');
    const dropdown = document.getElementById('autocompleteDropdown');
    const clienteId = document.getElementById('clienteId');
    const badge = document.getElementById('clienteBadge');
    
    buscarInput.addEventListener('input', function() {
        const texto = this.value.toLowerCase().trim();
        
        if (texto.length < 1) {
            dropdown.classList.remove('show');
            return;
        }
        
        const filtrados = clientes.filter(c => {
            const nombreLower = c.nombre.toLowerCase();
            return nombreLower.startsWith(texto);
        });
        
        if (filtrados.length === 0) {
            dropdown.innerHTML = `<div class="autocomplete-item text-muted">
                No se encontraron clientes con "${this.value}" 
                <br><small>Total clientes activos: ${clientes.length}</small>
            </div>`;
        } else {
            dropdown.innerHTML = filtrados.slice(0, 10).map(c => `
                <div class="autocomplete-item" onclick='seleccionar(${JSON.stringify(c).replace(/'/g, "&apos;")})'>
                    <div class="name">${c.nombre}</div>
                    <div class="details">
                        📧 ${c.email} | 📱 ${c.telefono}
                        ${c.empresa ? ' | 🏢 ' + c.empresa : ''}
                    </div>
                </div>
            `).join('');
            
            if (filtrados.length > 10) {
                dropdown.innerHTML += `<div class="autocomplete-item text-muted text-center">
                    <small>Mostrando 10 de ${filtrados.length} resultados. Sigue escribiendo para filtrar más.</small>
                </div>`;
            }
        }
        
        dropdown.classList.add('show');
    });
    
    function seleccionar(cliente) {
        clienteId.value = cliente.id;
        buscarInput.value = cliente.nombre;
        document.getElementById('clienteNombre').textContent = cliente.nombre;
        document.getElementById('clienteDetalles').innerHTML = 
            `📧 ${cliente.email} | 📱 ${cliente.telefono}${cliente.empresa ? ' | 🏢 '+cliente.empresa : ''}`;
        badge.classList.add('show');
        dropdown.classList.remove('show');
    }
    
    function limpiarCliente() {
        clienteId.value = '';
        buscarInput.value = '';
        badge.classList.remove('show');
        buscarInput.focus();
    }
    
    <?php if($editar && $reserva): ?>
    const c = clientes.find(x => x.id == <?php echo $reserva['cliente_id']; ?>);
    if(c) seleccionar(c);
    <?php endif; ?>
    
    // ============================================================================
    // CONDUCTORES - Buscador por inicio de nombre (letra a letra)
    // ============================================================================
    const conductores = <?php echo json_encode($conductores); ?>;
    const buscarConductorInput = document.getElementById('buscarConductor');
    const dropdownConductor = document.getElementById('autocompleteConductorDropdown');
    const conductorId = document.getElementById('conductor_id');
    const badgeConductor = document.getElementById('conductorBadge');
    
    buscarConductorInput.addEventListener('input', function() {
        const texto = this.value.toLowerCase().trim();
        
        if (texto.length < 1) {
            dropdownConductor.classList.remove('show');
            return;
        }
        
        const filtrados = conductores.filter(c => {
            const nombreLower = c.nombre.toLowerCase();
            return nombreLower.startsWith(texto);
        });
        
        if (filtrados.length === 0) {
            dropdownConductor.innerHTML = `<div class="autocomplete-item text-muted">
                No se encontraron conductores con "${this.value}"
                <br><small>Total conductores activos: ${conductores.length}</small>
            </div>`;
        } else {
            dropdownConductor.innerHTML = filtrados.map(c => `
                <div class="autocomplete-item" onclick='seleccionarConductor(${JSON.stringify(c).replace(/'/g, "&apos;")})'>
                    <div class="name">${c.nombre}</div>
                </div>
            `).join('');
        }
        
        dropdownConductor.classList.add('show');
    });
    
    function seleccionarConductor(conductor) {
        conductorId.value = conductor.id;
        buscarConductorInput.value = conductor.nombre;
        document.getElementById('conductorNombre').textContent = conductor.nombre;
        badgeConductor.classList.add('show');
        dropdownConductor.classList.remove('show');
        
        filtrarVehiculos(conductor.id);
    }
    
    function limpiarConductor() {
        conductorId.value = '';
        buscarConductorInput.value = '';
        badgeConductor.classList.remove('show');
        buscarConductorInput.focus();
        
        filtrarVehiculos(null);
    }
    
    // Cerrar dropdowns al hacer click fuera
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.autocomplete-container')) {
            dropdown.classList.remove('show');
            dropdownConductor.classList.remove('show');
        }
    });
    
    // Si estamos editando, precargar conductor y sus vehículos
    <?php if($editar && $reserva && $reserva['conductor_id']): ?>
    const cond = conductores.find(x => x.id == <?php echo $reserva['conductor_id']; ?>);
    if(cond) seleccionarConductor(cond);
    <?php endif; ?>
    
    // Cálculos
// Función auxiliar para convertir el texto "1.500" a un número real de JavaScript (1500)
function limpiarNumero(valorString) {
    if (!valorString) return 0;
    // 1. Quitamos todos los puntos (separador de miles)
    let sinPuntos = valorString.replace(/\./g, '');
    // 2. Lo convertimos a número
    return parseInt(sinPuntos, 10) || 0;
}

// Cálculos
function calc() {
    // Usamos nuestra función auxiliar para limpiar los valores antes de calcular
    const vc = limpiarNumero(document.getElementById('valor_cliente').value);
    const rec = limpiarNumero(document.getElementById('recargo').value);
    const vcon = limpiarNumero(document.getElementById('valor_conductor').value);
    
    // Hacemos las operaciones matemáticas
    const total = vc + rec;
    const gananciaTotal = total - vcon;

    // Asignamos el valor formateado al estilo español a los inputs de resultado
    document.getElementById('valor_total').value = total.toLocaleString('es-ES');
    document.getElementById('ganancia').value = gananciaTotal.toLocaleString('es-ES');
}

// Asignamos el evento a los campos para que calculen en tiempo real
['valor_cliente', 'recargo', 'valor_conductor'].forEach(id => {
    const elemento = document.getElementById(id);
    if (elemento) {
        elemento.addEventListener('input', calc);
    }
});

// Ejecutar al inicio por si ya hay valores cargados
calc();

    // ⭐ Mostrar/ocultar campos según tipo de servicio
    document.querySelectorAll('input[name="tipo_servicio"]').forEach(radio => {
        radio.addEventListener('change', function() {
            const campoVuelo = document.getElementById('campo_numero_vuelo');
            const inputVuelo = document.getElementById('numero_vuelo');
            
            if (this.value === 'aeropuerto') {
                campoVuelo.style.display = 'block';
            } else {
                campoVuelo.style.display = 'none';
                inputVuelo.value = '';
            }
        });
    });

    // ⭐ Selector de estado de asignación
    document.querySelectorAll('input[name="estado_asignacion"]').forEach(radio => {
        radio.addEventListener('change', function() {
            const contenedor = document.getElementById('contenedor_asignacion');
            if (this.value === 'asignado') {
                contenedor.style.display = 'flex';
            } else {
                contenedor.style.display = 'none';
                limpiarConductor(); // Limpia campos de conductor y vehículo
            }
        });
    });
    </script>
</body>
</html>