<?php
session_start();
require_once 'config/database.php';

$mensaje = '';
$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre = limpiar_dato($_POST['nombre']);
    $apellido = limpiar_dato($_POST['apellido']);
    $email = limpiar_dato($_POST['email']);
    $telefono = limpiar_dato($_POST['telefono']);
    $empresa = isset($_POST['empresa']) ? limpiar_dato($_POST['empresa']) : '';
    $fecha_servicio = $_POST['fecha_servicio'];
    $hora_servicio = $_POST['hora_servicio'];
    $origen = limpiar_dato($_POST['origen']);
    $destino = limpiar_dato($_POST['destino']);
    $tipo_servicio = limpiar_dato($_POST['tipo_servicio']);
    $num_pasajeros = (int)$_POST['numero_pasajeros'];
    $observaciones = isset($_POST['observaciones']) ? limpiar_dato($_POST['observaciones']) : '';
    
    if (empty($nombre) || empty($email) || empty($telefono)) {
        $error = "Complete los campos obligatorios";
    } else {
        // Verificar si cliente existe
        $sql = "SELECT c.id FROM clientes c INNER JOIN usuarios u ON c.usuario_id = u.id WHERE u.email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->bind_result($cliente_id);
        $existe = $stmt->fetch();
        $stmt->close();
        
        if (!$existe) {
            // Crear usuario
            $username = strtolower(substr($nombre,0,1) . str_replace(' ','',$apellido) . rand(100,999));
            $password_hash = password_hash('vip'.rand(10000,99999), PASSWORD_DEFAULT);
            
            $conn->query("INSERT INTO usuarios (nombre, apellido, email, telefono, username, password, rol, estado) 
                         VALUES ('$nombre', '$apellido', '$email', '$telefono', '$username', '$password_hash', 'cliente', 'activo')");
            $usuario_id = $conn->insert_id;
            
            // Crear cliente
            $tipo_cli = empty($empresa) ? 'personal' : 'corporativo';
            $conn->query("INSERT INTO clientes (usuario_id, tipo_cliente, empresa) 
                         VALUES ($usuario_id, '$tipo_cli', '$empresa')");
            $cliente_id = $conn->insert_id;
        }
        
        // Crear reserva con TODOS los campos obligatorios
        $fecha_hora = $fecha_servicio . ' ' . $hora_servicio . ':00';
        $valor_base = 0.00;
        $valor_total = 0.00;
        
        $sql = "INSERT INTO reservas (cliente_id, fecha_servicio, origen, destino, tipo_servicio, 
                numero_pasajeros, valor_base, valor_total, estado, estado_pago, metodo_pago, observaciones) 
                VALUES ($cliente_id, '$fecha_hora', '$origen', '$destino', '$tipo_servicio', 
                $num_pasajeros, $valor_base, $valor_total, 'pendiente', 'pendiente', 'efectivo', '$observaciones')";
        
        if ($conn->query($sql)) {
            $reserva_id = $conn->insert_id;
            $success = true;
            $mensaje = "Reserva #" . str_pad($reserva_id,6,'0',STR_PAD_LEFT) . " creada exitosamente";
            $_POST = array();
        } else {
            $error = "Error: " . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reserva - Transporte VIP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            background: #1E2A44;
            min-height: 100vh;
            padding: 15px 0;
        }
        
        .hero {
            background: #1E2A44;
            padding: 30px 20px;
            color: white;
            text-align: center;
            margin-bottom: 25px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .hero h1 {
            font-size: 1.8rem;
            margin-bottom: 10px;
        }
        
        .hero p {
            font-size: 0.95rem;
            opacity: 0.9;
        }
        
        .card-form {
            background: white;
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            margin-bottom: 20px;
        }
        
        .card-form h3 {
            font-size: 1.5rem;
            color: #2c3e50;
            margin-bottom: 25px;
        }
        
        .form-label {
            font-weight: 600;
            color: #495057;
            margin-bottom: 8px;
            font-size: 0.9rem;
        }
        
        .form-control, .form-select {
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 12px 15px;
            font-size: 0.95rem;
            transition: all 0.3s;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: #2c3e50;
            box-shadow: 0 0 0 0.2rem rgba(44, 62, 80, 0.15);
        }
        
        .btn-primary {
            background: #D4AF37 ;
            border: none;
            padding: 14px;
            font-weight: bold;
            border-radius: 10px;
            font-size: 1rem;
            transition: transform 0.2s;
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, #34495e, #2c3e50);
            transform: translateY(-2px);
        }
        
        .success-box {
            background: linear-gradient(135deg, #27ae60, #2ecc71);
            color: white;
            padding: 40px 25px;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 5px 20px rgba(39, 174, 96, 0.3);
        }
        
        .success-box i {
            font-size: 3.5rem;
        }
        
        .success-box h3 {
            color: white;
            font-size: 1.4rem;
            margin-top: 20px;
        }
        
        .btn-light {
            background: white;
            color: #27ae60;
            border: none;
            padding: 12px 30px;
            border-radius: 10px;
            font-weight: bold;
        }
        
        .alert {
            border-radius: 10px;
            border: none;
        }
        
        /* Responsive optimizations */
        @media (max-width: 768px) {
            body {
                padding: 10px 0;
            }
            
            .hero {
                padding: 25px 15px;
                margin-bottom: 20px;
            }
            
            .hero h1 {
                font-size: 1.5rem;
            }
            
            .hero h1 i {
                display: block;
                margin-bottom: 10px;
                font-size: 2rem;
            }
            
            .card-form {
                padding: 20px 15px;
                border-radius: 15px;
            }
            
            .card-form h3 {
                font-size: 1.3rem;
                margin-bottom: 20px;
            }
            
            .form-control, .form-select {
                padding: 10px 12px;
                font-size: 0.9rem;
            }
            
            .form-label {
                font-size: 0.85rem;
                margin-bottom: 6px;
            }
            
            .row.g-3 {
                --bs-gutter-y: 1rem;
            }
            
            .btn-primary {
                padding: 12px;
                font-size: 0.95rem;
            }
            
            .success-box {
                padding: 30px 20px;
            }
            
            .success-box i {
                font-size: 3rem;
            }
            
            .success-box h3 {
                font-size: 1.2rem;
            }
            
            .success-box p {
                font-size: 0.9rem;
            }
        }
        
        @media (max-width: 576px) {
            .container {
                padding: 0 10px;
            }
            
            .hero h1 {
                font-size: 1.3rem;
            }
            
            .card-form {
                padding: 15px;
            }
            
            .form-control, .form-select {
                padding: 9px 10px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="hero">
            <h1><i class="bi bi-car-front-fill me-2"></i>Transporte VIP</h1>
            <p class="mb-0">Reserva tu servicio ejecutivo</p>
        </div>
        
        <div class="row justify-content-center">
            <div class="col-lg-8 col-md-10 col-12">
                <div class="card-form">
                    <?php if($success): ?>
                        <div class="success-box">
                            <i class="bi bi-check-circle-fill"></i>
                            <h3><?php echo $mensaje; ?></h3>
                            <p class="mb-0">Nos contactaremos contigo pronto</p>
                            <button onclick="location.reload()" class="btn btn-light mt-3">
                                <i class="bi bi-plus-circle me-2"></i>Nueva Reserva
                            </button>
                        </div>
                    <?php else: ?>
                        <h3 class="text-center">Solicitar Servicio</h3>
                        <?php if($error): ?>
                            <div class="alert alert-danger">
                                <i class="bi bi-exclamation-triangle me-2"></i><?php echo $error; ?>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <div class="row g-3">
                                <div class="col-md-6 col-12">
                                    <label class="form-label">Nombre *</label>
                                    <input type="text" class="form-control" name="nombre" required>
                                </div>
                                <div class="col-md-6 col-12">
                                    <label class="form-label">Apellido *</label>
                                    <input type="text" class="form-control" name="apellido" required>
                                </div>
                                <div class="col-md-6 col-12">
                                    <label class="form-label">Email *</label>
                                    <input type="email" class="form-control" name="email" required>
                                </div>
                                <div class="col-md-6 col-12">
                                    <label class="form-label">Teléfono *</label>
                                    <input type="tel" class="form-control" name="telefono" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Empresa (opcional)</label>
                                    <input type="text" class="form-control" name="empresa" placeholder="Dejar en blanco si es personal">
                                </div>
                                <div class="col-md-6 col-12">
                                    <label class="form-label">Fecha *</label>
                                    <input type="date" class="form-control" name="fecha_servicio" min="<?php echo date('Y-m-d'); ?>" required>
                                </div>
                                <div class="col-md-6 col-12">
                                    <label class="form-label">Hora *</label>
                                    <input type="time" class="form-control" name="hora_servicio" value="08:00" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Tipo de Servicio *</label>
                                    <select class="form-select" name="tipo_servicio" required>
                                        <option value="">Selecciona una opción...</option>
                                        <option value="punto_a_punto">Punto a Punto</option>
                                        <option value="por_horas">Por Horas</option>
                                        <option value="tour">Tour</option>
                                        <option value="aeropuerto">Aeropuerto</option>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Origen *</label>
                                    <input type="text" class="form-control" name="origen" placeholder="Dirección de recogida" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Destino *</label>
                                    <input type="text" class="form-control" name="destino" placeholder="Dirección de destino" required>
                                </div>
                                <div class="col-md-6 col-12">
                                    <label class="form-label">Número de Pasajeros *</label>
                                    <select class="form-select" name="numero_pasajeros" required>
                                        <?php for($i=1;$i<=8;$i++): ?>
                                            <option value="<?php echo $i; ?>"><?php echo $i; ?> pasajero<?php echo $i>1?'s':''; ?></option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Observaciones</label>
                                    <textarea class="form-control" name="observaciones" rows="3" placeholder="Información adicional sobre tu servicio (opcional)"></textarea>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary w-100 mt-4">
                                <i class="bi bi-send me-2"></i>Solicitar Reserva
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>