<?php
session_start();
require_once 'config/database.php';

$error = '';
$success = false;
$reserva_info = null;

// Validar token
if (!isset($_GET['token'])) {
    die('Token no válido');
}

$token = limpiar_dato($_GET['token']);

// Buscar reserva por token
$sql = "SELECT r.*, c.id as cliente_id,
        CONCAT(u.nombre, ' ', u.apellido) as cliente_nombre,
        CONCAT(uc.nombre, ' ', uc.apellido) as conductor_nombre,
        v.placa, v.marca, v.modelo,
        cal.id as ya_calificada
        FROM reservas r
        INNER JOIN clientes c ON r.cliente_id = c.id
        INNER JOIN usuarios u ON c.usuario_id = u.id
        LEFT JOIN conductores cond ON r.conductor_id = cond.id
        LEFT JOIN usuarios uc ON cond.usuario_id = uc.id
        LEFT JOIN vehiculos v ON r.vehiculo_id = v.id
        LEFT JOIN calificaciones cal ON cal.reserva_id = r.id
        WHERE MD5(CONCAT(r.id, '-', r.cliente_id, '-', r.fecha_servicio)) = '$token'
        AND r.estado = 'completada'";

$result = $conn->query($sql);

if (!$result || $result->num_rows == 0) {
    die('Reserva no encontrada o token inválido');
}

$reserva_info = $result->fetch_assoc();

// Verificar si ya fue calificada
if ($reserva_info['ya_calificada']) {
    $success = true;
    $error = 'Este servicio ya fue calificado. ¡Gracias por tu opinión!';
}

// Procesar calificación
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !$reserva_info['ya_calificada']) {
    $puntualidad = (int)$_POST['puntualidad'];
    $trato = (int)$_POST['trato'];
    $vehiculo = (int)$_POST['vehiculo'];
    $comentarios = limpiar_dato($_POST['comentarios'] ?? '');
    
    if ($puntualidad < 1 || $puntualidad > 5 || $trato < 1 || $trato > 5 || $vehiculo < 1 || $vehiculo > 5) {
        $error = 'Por favor califica todos los aspectos';
    } else {
        $promedio = ($puntualidad + $trato + $vehiculo) / 3;
        $ip = $_SERVER['REMOTE_ADDR'];
        
        $sql = "INSERT INTO calificaciones (reserva_id, cliente_id, conductor_id, vehiculo_id, 
                puntualidad, trato_conductor, estado_vehiculo, calificacion_general, 
                comentarios, token, ip_calificacion)
                VALUES ({$reserva_info['id']}, {$reserva_info['cliente_id']}, {$reserva_info['conductor_id']}, 
                {$reserva_info['vehiculo_id']}, $puntualidad, $trato, $vehiculo, $promedio, 
                '$comentarios', '$token', '$ip')";
        
        if ($conn->query($sql)) {
            // Actualizar calificación promedio del conductor
            $conn->query("UPDATE conductores SET 
                         calificacion = (SELECT AVG(calificacion_general) FROM calificaciones WHERE conductor_id = {$reserva_info['conductor_id']}),
                         total_servicios = (SELECT COUNT(*) FROM calificaciones WHERE conductor_id = {$reserva_info['conductor_id']})
                         WHERE id = {$reserva_info['conductor_id']}");
            
            $success = true;
        } else {
            $error = 'Error al guardar calificación';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Calificar Servicio</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        
        .card{border-radius:20px;box-shadow:0 10px 40px rgba(0,0,0,0.2)}
        .star-rating{font-size:2rem;cursor:pointer}
        .star-rating i{color:#ddd;transition:color 0.2s}
        .star-rating i.active{color:#ffc107}
        .star-rating i:hover,.star-rating i:hover~i{color:#ffc107}
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-body p-5">
                        <?php if($success): ?>
                            <div class="text-center">
                                <i class="bi bi-check-circle-fill text-success" style="font-size:80px"></i>
                                <h2 class="mt-4">¡Gracias por tu calificación!</h2>
                                <p class="text-muted">Tu opinión nos ayuda a mejorar nuestro servicio</p>
                            </div>
                        <?php else: ?>
                            <h2 class="text-center mb-4">⭐ Califica tu Experiencia</h2>
                            
                            <div class="alert alert-info mb-4">
                                <strong>Servicio del <?php echo date('d/m/Y', strtotime($reserva_info['fecha_servicio'])); ?></strong><br>
                                Conductor: <?php echo $reserva_info['conductor_nombre']; ?><br>
                                Vehículo: <?php echo $reserva_info['placa']; ?>
                            </div>
                            
                            <?php if($error): ?>
                                <div class="alert alert-warning"><?php echo $error; ?></div>
                            <?php endif; ?>
                            
                            <form method="POST" id="formCalificacion">
                                <div class="mb-4">
                                    <label class="form-label fw-bold">🕐 Puntualidad</label>
                                    <div class="star-rating" data-rating="puntualidad">
                                        <i class="bi bi-star-fill" data-value="1"></i>
                                        <i class="bi bi-star-fill" data-value="2"></i>
                                        <i class="bi bi-star-fill" data-value="3"></i>
                                        <i class="bi bi-star-fill" data-value="4"></i>
                                        <i class="bi bi-star-fill" data-value="5"></i>
                                    </div>
                                    <input type="hidden" name="puntualidad" required>
                                </div>
                                
                                <div class="mb-4">
                                    <label class="form-label fw-bold">😊 Trato y Amabilidad</label>
                                    <div class="star-rating" data-rating="trato">
                                        <i class="bi bi-star-fill" data-value="1"></i>
                                        <i class="bi bi-star-fill" data-value="2"></i>
                                        <i class="bi bi-star-fill" data-value="3"></i>
                                        <i class="bi bi-star-fill" data-value="4"></i>
                                        <i class="bi bi-star-fill" data-value="5"></i>
                                    </div>
                                    <input type="hidden" name="trato" required>
                                </div>
                                
                                <div class="mb-4">
                                    <label class="form-label fw-bold">🚗 Estado del Vehículo</label>
                                    <div class="star-rating" data-rating="vehiculo">
                                        <i class="bi bi-star-fill" data-value="1"></i>
                                        <i class="bi bi-star-fill" data-value="2"></i>
                                        <i class="bi bi-star-fill" data-value="3"></i>
                                        <i class="bi bi-star-fill" data-value="4"></i>
                                        <i class="bi bi-star-fill" data-value="5"></i>
                                    </div>
                                    <input type="hidden" name="vehiculo" required>
                                </div>
                                
                                <div class="mb-4">
                                    <label class="form-label fw-bold">💬 Comentarios (opcional)</label>
                                    <textarea class="form-control" name="comentarios" rows="4" placeholder="Cuéntanos más sobre tu experiencia..."></textarea>
                                </div>
                                
                                <button type="submit" class="btn btn-primary btn-lg w-100">
                                    Enviar Calificación
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.querySelectorAll('.star-rating').forEach(rating => {
        const field = rating.dataset.rating;
        const input = document.querySelector(`input[name="${field}"]`);
        const stars = rating.querySelectorAll('i');
        
        stars.forEach(star => {
            star.addEventListener('click', () => {
                const value = star.dataset.value;
                input.value = value;
                
                stars.forEach((s, i) => {
                    s.classList.toggle('active', i < value);
                });
            });
        });
    });
    
    document.getElementById('formCalificacion').addEventListener('submit', (e) => {
        const required = ['puntualidad', 'trato', 'vehiculo'];
        for(let field of required) {
            if(!document.querySelector(`input[name="${field}"]`).value) {
                e.preventDefault();
                alert('Por favor califica todos los aspectos');
                return false;
            }
        }
    });
    </script>
</body>
</html>
