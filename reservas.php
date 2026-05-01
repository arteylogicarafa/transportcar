<?php
session_start();
require_once 'config/database.php';

verificar_sesion();
verificar_rol(['administrador', 'secretaria']);

$mensaje = isset($_SESSION['mensaje']) ? $_SESSION['mensaje'] : '';
unset($_SESSION['mensaje']);

// ⭐ ELIMINACIÓN MASIVA
if (isset($_POST['eliminar_masivo']) && isset($_POST['reservas_seleccionadas'])) {
    $ids = $_POST['reservas_seleccionadas'];
    $eliminados = 0;
    
    foreach ($ids as $id) {
        $id = (int)$id;
        
        $sql = "DELETE FROM reservas WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            $eliminados++;
        }
        $stmt->close();
    }
    
    $_SESSION['mensaje'] = "$eliminados reserva(s) eliminada(s) correctamente";
    header("Location: reservas.php");
    exit();
}

// Cambiar estado
if (isset($_GET['cambiar_estado']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $estado = $_GET['estado'];
    
    $sql = "UPDATE reservas SET estado = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $estado, $id);
    $stmt->execute();
    $mensaje = "Estado actualizado";
    $stmt->close();
    
    // Enviar email de calificación si se completó
    if ($estado == 'completado') {
        if (file_exists('enviar-calificacion.php')) {
            require_once 'enviar-calificacion.php';
            enviarEmailCalificacion($id);
        }
    }
}

// Filtros
$buscar = isset($_GET['buscar']) ? limpiar_dato($_GET['buscar']) : '';
$estado_filtro = isset($_GET['estado']) ? limpiar_dato($_GET['estado']) : '';
$fecha_filtro = isset($_GET['fecha']) ? $_GET['fecha'] : '';

$sql = "SELECT r.*, 
        CONCAT(uc.nombre, ' ', uc.apellido) as cliente_nombre,
        uc.telefono as cliente_telefono,
        CONCAT(ucond.nombre, ' ', ucond.apellido) as conductor_nombre,
        v.placa
        FROM reservas r
        INNER JOIN clientes c ON r.cliente_id = c.id
        INNER JOIN usuarios uc ON c.usuario_id = uc.id
        LEFT JOIN conductores cond ON r.conductor_id = cond.id
        LEFT JOIN usuarios ucond ON cond.usuario_id = ucond.id
        LEFT JOIN vehiculos v ON r.vehiculo_id = v.id
        WHERE 1=1";

if ($buscar != '') {
    $sql .= " AND (uc.nombre LIKE '%$buscar%' OR r.origen LIKE '%$buscar%' OR r.destino LIKE '%$buscar%')";
}
if ($estado_filtro != '') {
    $sql .= " AND r.estado = '$estado_filtro'";
}
if ($fecha_filtro != '') {
    $sql .= " AND DATE(r.fecha_servicio) = '$fecha_filtro'";
}

$sql .= " ORDER BY 
          CASE WHEN DATE(r.fecha_servicio) >= CURDATE() THEN 0 ELSE 1 END ASC,
          CASE WHEN DATE(r.fecha_servicio) >= CURDATE() THEN r.fecha_servicio END ASC,
          r.fecha_servicio DESC";
$resultado = $conn->query($sql);

// Stats
$sql_stats = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN estado = 'sin_asignar' THEN 1 ELSE 0 END) as pendientes,
    SUM(CASE WHEN estado = 'asignado' THEN 1 ELSE 0 END) as confirmadas,
    SUM(CASE WHEN estado = 'completado' THEN 1 ELSE 0 END) as completadas,
    SUM(CASE WHEN estado = 'cancelado' THEN 1 ELSE 0 END) as canceladas,
    SUM(CASE WHEN estado = 'completado' THEN valor_total ELSE 0 END) as ingresos_total
    FROM reservas";
$stats = $conn->query($sql_stats)->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Reservas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/styles.css">
    <style>
        .checkbox-cell {
            width: 40px;
            text-align: center;
        }
        .btn-eliminar-masivo {
            display: none;
        }
        .btn-eliminar-masivo.show {
            display: inline-block;
        }
    </style>
</head>
<body>
    <?php include 'includes/menu.php'; ?>
    
    <div class="main-content">
        <div class="top-navbar">
            <button class="btn-toggle-sidebar" id="toggleSidebar"><i class="bi bi-list"></i></button>
            <div class="navbar-title"><h4>Gestión de Reservas</h4></div>
            <div class="navbar-actions">
                <button class="btn btn-icon"><i class="bi bi-bell"></i></button>
                <div class="dropdown">
                    <button class="btn btn-icon dropdown-toggle" type="button" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Cerrar Sesión</a></li>
                    </ul>
                </div>
            </div>
        </div>
        
        <div class="content-wrapper">
            <?php if ($mensaje): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="bi bi-check-circle-fill me-2"></i><?php echo $mensaje; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <!-- Stats -->
            <div class="row g-3 mb-4">
                <div class="col-lg-4 col-md-4">
                    <div class="stat-card stat-warning">
                        <div class="stat-icon"><i class="bi bi-clock"></i></div>
                        <div class="stat-content">
                            <h3><?php echo $stats['pendientes']; ?></h3>
                            <p>Sin Asignar</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4 col-md-4">
                    <div class="stat-card stat-info">
                        <div class="stat-icon"><i class="bi bi-person-check"></i></div>
                        <div class="stat-content">
                            <h3><?php echo $stats['confirmadas']; ?></h3>
                            <p>Asignado</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4 col-md-4">
                    <div class="stat-card stat-success">
                        <div class="stat-icon"><i class="bi bi-check-circle-fill"></i></div>
                        <div class="stat-content">
                            <h3><?php echo $stats['completadas']; ?></h3>
                            <p>Completado</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-calendar-event-fill me-2"></i>Lista de Reservas</h5>
                    <div>
                        <!-- ⭐ Botón eliminar masivo -->
                        <button type="button" class="btn btn-danger btn-eliminar-masivo me-2" id="btnEliminarMasivo">
                            <i class="bi bi-trash me-2"></i>Eliminar Seleccionadas (<span id="contadorSeleccionados">0</span>)
                        </button>
                        <a href="reserva_form.php" class="btn btn-primary">
                            <i class="bi bi-plus-circle me-2"></i>Nueva Reserva
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Filtros -->
                    <form method="GET" class="row g-3 mb-4">
                        <div class="col-md-4">
                            <input type="text" class="form-control" name="buscar" placeholder="Buscar..." value="<?php echo $buscar; ?>">
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" name="estado">
                                <option value="">Todos los estados</option>
                                <option value="sin_asignar" <?php echo $estado_filtro == 'sin_asignar' ? 'selected' : ''; ?>>Sin asignar</option>
                                <option value="asignado" <?php echo $estado_filtro == 'asignado' ? 'selected' : ''; ?>>Asignado</option>
                                <option value="completado" <?php echo $estado_filtro == 'completado' ? 'selected' : ''; ?>>Completado</option>
                                <option value="cancelado" <?php echo $estado_filtro == 'cancelado' ? 'selected' : ''; ?>>Cancelado</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <input type="date" class="form-control" name="fecha" value="<?php echo $fecha_filtro; ?>">
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100"><i class="bi bi-funnel"></i> Filtrar</button>
                        </div>
                    </form>
                    
                    <!-- ⭐ Formulario para eliminación masiva -->
                    <form method="POST" id="formEliminarMasivo">
                        <input type="hidden" name="eliminar_masivo" value="1">
                        
                        <!-- Tabla -->
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <!-- ⭐ Checkbox seleccionar todos -->
                                        <th class="checkbox-cell">
                                            <input type="checkbox" class="form-check-input" id="selectAll">
                                        </th>
                                        <th>ID</th>
                                        <th>Cliente</th>
                                        <th>Ruta</th>
                                        <th>Fecha/Hora</th>
                                        <th>Conductor</th>
                                        <th>Estado</th>
                                        <th>Valor</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($resultado->num_rows > 0): ?>
                                        <?php while ($r = $resultado->fetch_assoc()): ?>
                                        <tr>
                                            <!-- ⭐ Checkbox individual -->
                                            <td class="checkbox-cell">
                                                <input type="checkbox" class="form-check-input reserva-checkbox" 
                                                       name="reservas_seleccionadas[]" value="<?php echo $r['id']; ?>">
                                            </td>
                                            <td><span class="badge bg-secondary">#<?php echo $r['id']; ?></span></td>
                                            <td>
                                                <strong><?php echo $r['cliente_nombre']; ?></strong>
                                                <?php if (!empty($r['nombre_pasajero'])): ?>
                                                    <br><small class="text-muted"><i class="bi bi-person-badge"></i> Pasajero: <?php echo $r['nombre_pasajero']; ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <small>
                                                    <i class="bi bi-geo-alt-fill text-primary"></i> <?php echo $r['origen']; ?><br>
                                                    <i class="bi bi-geo-fill text-danger"></i> <?php echo $r['destino']; ?>
                                                </small>
                                            </td>
                                            <td>
                                                <small>
                                                    <?php echo date('d/m/Y', strtotime($r['fecha_servicio'])); ?><br>
                                                    <?php echo date('H:i', strtotime($r['fecha_servicio'])); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <?php if ($r['conductor_nombre']): ?>
                                                    <small><?php echo $r['conductor_nombre']; ?><br>
                                                    <span class="text-muted"><?php echo $r['placa'] ?? 'N/A'; ?></span></small>
                                                <?php else: ?>
                                                    <span class="badge bg-warning">Sin asignar</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php
                                                $estado_real = !empty($r['estado']) ? $r['estado'] : 'sin estado';
                                                $badge = match($estado_real) {
                                                    'sin_asignar' => 'bg-warning',
                                                    'asignado' => 'bg-info',
                                                    'completado' => 'bg-success',
                                                    'cancelado' => 'bg-danger',
                                                    default => 'bg-secondary'
                                                };
                                                ?>
                                                <span class="badge <?php echo $badge; ?>"><?php echo ucfirst(str_replace('_', ' ', $estado_real)); ?></span>
                                            </td>
                                            <td><strong>$<?php echo number_format($r['valor_total'], 0, ',', '.'); ?> COP</strong></td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <!-- Botón WhatsApp -->
                                                    <a href="javascript:void(0)" 
                                                       onclick="enviarWhatsApp('<?php echo $r['cliente_telefono']; ?>', '<?php echo addslashes($r['cliente_nombre']); ?>', '<?php echo date('d/m/Y', strtotime($r['fecha_servicio'])); ?>', '<?php echo date('H:i', strtotime($r['fecha_servicio'])); ?>', '<?php echo addslashes($r['origen']); ?>', '<?php echo addslashes($r['destino']); ?>', '<?php echo $r['numero_pasajeros'] ?? $r['num_pasajeros'] ?? 1; ?>', '<?php echo number_format($r['valor_total'], 0); ?>', '<?php echo addslashes($r['telefono_cliente'] ?? ''); ?>', '<?php echo addslashes($r['metodo_pago'] ?? ''); ?>')"
                                                       class="btn btn-success" 
                                                       title="Enviar WhatsApp">
                                                        <i class="bi bi-whatsapp"></i>
                                                    </a>
                                                    
                                                    <!-- Botón Editar -->
                                                    <a href="reserva_form.php?id=<?php echo $r['id']; ?>" class="btn btn-outline-primary" title="Editar">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    
                                                    <!-- Dropdown Estados -->
                                                    <div class="dropdown">
                                                        <button class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
                                                            <i class="bi bi-three-dots-vertical"></i>
                                                        </button>
                                                        <ul class="dropdown-menu">
                                                            <li><a class="dropdown-item" href="?cambiar_estado=1&id=<?php echo $r['id']; ?>&estado=sin_asignar">
                                                                <i class="bi bi-clock me-2"></i>Marcar Sin Asignar
                                                            </a></li>
                                                            <li><a class="dropdown-item" href="?cambiar_estado=1&id=<?php echo $r['id']; ?>&estado=asignado">
                                                                <i class="bi bi-person-check me-2"></i>Marcar Asignado
                                                            </a></li>
                                                            <li><a class="dropdown-item" href="?cambiar_estado=1&id=<?php echo $r['id']; ?>&estado=completado">
                                                                <i class="bi bi-check-circle-fill me-2"></i>Completar
                                                            </a></li>
                                                            <li><hr class="dropdown-divider"></li>
                                                            <li><a class="dropdown-item text-danger" href="?cambiar_estado=1&id=<?php echo $r['id']; ?>&estado=cancelado">
                                                                <i class="bi bi-x-circle me-2"></i>Cancelar
                                                            </a></li>
                                                        </ul>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="9" class="text-center py-5">
                                                <i class="bi bi-inbox" style="font-size: 64px; color: #ccc;"></i>
                                                <p class="text-muted mt-3">No se encontraron reservas</p>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/scripts.js"></script>
    
    <script>
    // ⭐ SELECCIÓN MÚLTIPLE Y ELIMINACIÓN MASIVA
    const selectAll = document.getElementById('selectAll');
    const checkboxes = document.querySelectorAll('.reserva-checkbox');
    const btnEliminarMasivo = document.getElementById('btnEliminarMasivo');
    const contadorSeleccionados = document.getElementById('contadorSeleccionados');
    const formEliminarMasivo = document.getElementById('formEliminarMasivo');
    
    // Seleccionar/deseleccionar todos
    selectAll.addEventListener('change', function() {
        checkboxes.forEach(checkbox => {
            checkbox.checked = this.checked;
        });
        actualizarContador();
    });
    
    // Actualizar al seleccionar individual
    checkboxes.forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            if (!this.checked) {
                selectAll.checked = false;
            }
            if (document.querySelectorAll('.reserva-checkbox:checked').length === checkboxes.length) {
                selectAll.checked = true;
            }
            actualizarContador();
        });
    });
    
    // Actualizar contador y mostrar/ocultar botón
    function actualizarContador() {
        const seleccionados = document.querySelectorAll('.reserva-checkbox:checked').length;
        contadorSeleccionados.textContent = seleccionados;
        
        if (seleccionados > 0) {
            btnEliminarMasivo.classList.add('show');
        } else {
            btnEliminarMasivo.classList.remove('show');
        }
    }
    
    // Confirmar eliminación masiva
    btnEliminarMasivo.addEventListener('click', function() {
        const seleccionados = document.querySelectorAll('.reserva-checkbox:checked').length;
        
        if (seleccionados === 0) {
            alert('Por favor selecciona al menos una reserva');
            return;
        }
        
        if (confirm(`¿Estás seguro de eliminar ${seleccionados} reserva(s)?\n\nEsta acción no se puede deshacer.`)) {
            formEliminarMasivo.submit();
        }
    });
    
    // ⭐ FUNCIÓN ENVIAR WHATSAPP
    function enviarWhatsApp(telefono, nombre, fecha, hora, origen, destino, pasajeros, valor, telefono_pasajero, metodo_pago) {
        // Limpiar número (quitar espacios, guiones)
        telefono = telefono.replace(/\s+/g, '').replace(/-/g, '');
        
        // Asegurar que empiece con +
        if (!telefono.startsWith('+')) {
            telefono = '+' + telefono;
        }
        
        let formaPago = metodo_pago ? metodo_pago.charAt(0).toUpperCase() + metodo_pago.slice(1) : 'No especificado';
        let telPasajero = telefono_pasajero || 'No especificado';

        // Mensaje
        const mensaje = `🚗 *Transport Cars - Confirmación de Reserva*

Hola ${nombre},

Tu reserva ha sido confirmada:

📅 Fecha: ${fecha}
🕒 Hora: ${hora}
👥 Pasajeros: ${pasajeros}
📱 Celular Pasajero: ${telPasajero}
📍 Origen: ${origen}
📍 Destino: ${destino}
💰 Valor: $${valor} COP
💳 Forma de Pago: ${formaPago}

¡Gracias por confiar en nosotros!`;
        
        // Codificar mensaje
        const mensajeCodificado = encodeURIComponent(mensaje);
        
        // Abrir WhatsApp
        window.open(`https://wa.me/${telefono}?text=${mensajeCodificado}`, '_blank');
    }
    </script>
</body>
</html>