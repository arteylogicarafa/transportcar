<?php
session_start();
require_once 'config/database.php';

verificar_sesion();
verificar_rol(['administrador', 'secretaria']);

$mensaje = isset($_SESSION['mensaje']) ? $_SESSION['mensaje'] : '';
unset($_SESSION['mensaje']);
$error = '';

// ELIMINACIÓN MASIVA
if (isset($_POST['eliminar_masivo']) && isset($_POST['clientes_seleccionados'])) {
    $ids = $_POST['clientes_seleccionados'];
    $eliminados = 0;
    
    foreach ($ids as $id) {
        $id = (int)$id;
        
        $sql = "SELECT usuario_id FROM clientes WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->bind_result($usuario_id);
        
        if ($stmt->fetch()) {
            $stmt->close();
            
            // Eliminar reservas primero
            $sql_reservas = "DELETE FROM reservas WHERE cliente_id = ?";
            $stmt_reservas = $conn->prepare($sql_reservas);
            $stmt_reservas->bind_param("i", $id);
            $stmt_reservas->execute();
            $stmt_reservas->close();
            
            // Eliminar usuario (cascade eliminará cliente)
            $sql_delete = "DELETE FROM usuarios WHERE id = ?";
            $stmt_delete = $conn->prepare($sql_delete);
            $stmt_delete->bind_param("i", $usuario_id);
            
            if ($stmt_delete->execute()) {
                $eliminados++;
            }
            $stmt_delete->close();
        } else {
            $stmt->close();
        }
    }
    
    $_SESSION['mensaje'] = "$eliminados cliente(s) eliminado(s) correctamente";
    header("Location: clientes.php");
    exit();
}

// Eliminar cliente individual
if (isset($_GET['eliminar']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    $sql = "SELECT usuario_id FROM clientes WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->bind_result($usuario_id);
    
    if ($stmt->fetch()) {
        $stmt->close();
        
        // Eliminar reservas primero
        $sql_reservas = "DELETE FROM reservas WHERE cliente_id = ?";
        $stmt_reservas = $conn->prepare($sql_reservas);
        $stmt_reservas->bind_param("i", $id);
        $stmt_reservas->execute();
        $stmt_reservas->close();
        
        // Eliminar usuario
        $sql_delete = "DELETE FROM usuarios WHERE id = ?";
        $stmt_delete = $conn->prepare($sql_delete);
        $stmt_delete->bind_param("i", $usuario_id);
        
        if ($stmt_delete->execute()) {
            $_SESSION['mensaje'] = "Cliente eliminado correctamente";
        } else {
            $error = "Error al eliminar: " . $stmt_delete->error;
        }
        $stmt_delete->close();
        header("Location: clientes.php");
        exit();
    }
}

// Obtener filtros
$buscar = isset($_GET['buscar']) ? limpiar_dato($_GET['buscar']) : '';
$tipo_filtro = isset($_GET['tipo']) ? limpiar_dato($_GET['tipo']) : '';

// Consulta de clientes
$sql = "SELECT c.*, u.nombre, u.apellido, u.email, u.telefono, u.estado,
        COUNT(DISTINCT r.id) as total_reservas,
        SUM(CASE WHEN r.estado = 'completada' THEN r.valor_total ELSE 0 END) as total_gastado
        FROM clientes c
        INNER JOIN usuarios u ON c.usuario_id = u.id
        LEFT JOIN reservas r ON c.id = r.cliente_id
        WHERE 1=1";

if ($buscar != '') {
    $sql .= " AND (u.nombre LIKE '%$buscar%' OR u.apellido LIKE '%$buscar%' OR u.email LIKE '%$buscar%' OR c.empresa LIKE '%$buscar%')";
}

if ($tipo_filtro != '') {
    $sql .= " AND c.tipo_cliente = '$tipo_filtro'";
}

$sql .= " GROUP BY c.id ORDER BY u.nombre ASC";
$resultado = $conn->query($sql);

// Estadísticas
$sql_stats = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN tipo_cliente = 'personal' THEN 1 ELSE 0 END) as personales,
    SUM(CASE WHEN tipo_cliente = 'corporativo' THEN 1 ELSE 0 END) as corporativos,
    SUM(saldo_pendiente) as saldo_total
    FROM clientes";
$stats = $conn->query($sql_stats)->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Clientes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/styles.css">
    <style>
        /* Estilos para selección múltiple */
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
            <button class="btn-toggle-sidebar" id="toggleSidebar">
                <i class="bi bi-list"></i>
            </button>
            <div class="navbar-title">
                <h4>Gestión de Clientes</h4>
            </div>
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
            
            <!-- Estadísticas -->
            <div class="row g-3 mb-4">
                <div class="col-xl-3 col-md-6">
                    <div class="stat-card stat-primary">
                        <div class="stat-icon"><i class="bi bi-people"></i></div>
                        <div class="stat-content">
                            <h3><?php echo $stats['total']; ?></h3>
                            <p>Total Clientes</p>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="stat-card stat-success">
                        <div class="stat-icon"><i class="bi bi-person"></i></div>
                        <div class="stat-content">
                            <h3><?php echo $stats['personales']; ?></h3>
                            <p>Personales</p>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="stat-card stat-info">
                        <div class="stat-icon"><i class="bi bi-building"></i></div>
                        <div class="stat-content">
                            <h3><?php echo $stats['corporativos']; ?></h3>
                            <p>Corporativos</p>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="stat-card stat-danger">
                        <div class="stat-icon"><i class="bi bi-currency-dollar"></i></div>
                        <div class="stat-content">
                            <h3>$<?php echo number_format($stats['saldo_total'], 0); ?></h3>
                            <p>Saldo Pendiente</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-people-fill me-2"></i>Lista de Clientes</h5>
                    <div>
                        <!-- ⭐ Botón eliminar masivo -->
                        <button type="button" class="btn btn-danger btn-eliminar-masivo me-2" id="btnEliminarMasivo">
                            <i class="bi bi-trash me-2"></i>Eliminar Seleccionados (<span id="contadorSeleccionados">0</span>)
                        </button>
                        <a href="cliente_form.php" class="btn btn-primary">
                            <i class="bi bi-plus-circle me-2"></i>Nuevo Cliente
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Filtros -->
                    <form method="GET" class="row g-3 mb-4">
                        <div class="col-md-6">
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-search"></i></span>
                                <input type="text" class="form-control" name="buscar" 
                                       placeholder="Buscar por nombre o empresa..." value="<?php echo $buscar; ?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <select class="form-select" name="tipo">
                                <option value="">Todos los tipos</option>
                                <option value="personal" <?php echo $tipo_filtro == 'personal' ? 'selected' : ''; ?>>Personal</option>
                                <option value="corporativo" <?php echo $tipo_filtro == 'corporativo' ? 'selected' : ''; ?>>Corporativo</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-funnel me-1"></i>Filtrar
                            </button>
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
                                        <th>Cliente</th>
                                        <th>Tipo</th>
                                        <th>Contacto</th>
                                        <th>Reservas</th>
                                        <th>Total Gastado</th>
                                        <th>Saldo Pendiente</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($resultado->num_rows > 0): ?>
                                        <?php while ($cliente = $resultado->fetch_assoc()): ?>
                                        <tr>
                                            <!-- ⭐ Checkbox individual -->
                                            <td class="checkbox-cell">
                                                <input type="checkbox" class="form-check-input cliente-checkbox" 
                                                       name="clientes_seleccionados[]" value="<?php echo $cliente['id']; ?>">
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="avatar-sm bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3" 
                                                         style="width: 40px; height: 40px;">
                                                        <i class="bi bi-person"></i>
                                                    </div>
                                                    <div>
                                                        <strong><?php echo $cliente['nombre'] . ' ' . $cliente['apellido']; ?></strong>
                                                        <?php if ($cliente['empresa']): ?>
                                                            <br><small class="text-muted"><?php echo $cliente['empresa']; ?></small>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge <?php echo $cliente['tipo_cliente'] == 'corporativo' ? 'bg-info' : 'bg-success'; ?>">
                                                    <?php echo ucfirst($cliente['tipo_cliente']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <small>
                                                    <i class="bi bi-envelope me-1"></i><?php echo $cliente['email']; ?><br>
                                                    <i class="bi bi-telephone me-1"></i><?php echo $cliente['telefono'] ?: 'N/A'; ?>
                                                </small>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-secondary"><?php echo $cliente['total_reservas']; ?></span>
                                            </td>
                                            <td><strong>$<?php echo number_format($cliente['total_gastado'], 0); ?></strong></td>
                                            <td>
                                                <span class="badge <?php echo $cliente['saldo_pendiente'] > 0 ? 'bg-danger' : 'bg-success'; ?>">
                                                    $<?php echo number_format($cliente['saldo_pendiente'], 0); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="cliente_form.php?id=<?php echo $cliente['id']; ?>" 
                                                       class="btn btn-outline-primary" title="Editar">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    <a href="?eliminar=1&id=<?php echo $cliente['id']; ?>" 
                                                       class="btn btn-outline-danger" title="Eliminar"
                                                       onclick="return confirm('¿Está seguro de eliminar este cliente?')">
                                                        <i class="bi bi-trash"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="8" class="text-center py-5">
                                                <i class="bi bi-inbox" style="font-size: 64px; color: #ccc;"></i>
                                                <p class="text-muted mt-3">No se encontraron clientes</p>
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
    const checkboxes = document.querySelectorAll('.cliente-checkbox');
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
            // Si se desmarca uno, desmarcar "seleccionar todos"
            if (!this.checked) {
                selectAll.checked = false;
            }
            // Si todos están marcados, marcar "seleccionar todos"
            if (document.querySelectorAll('.cliente-checkbox:checked').length === checkboxes.length) {
                selectAll.checked = true;
            }
            actualizarContador();
        });
    });
    
    // Actualizar contador y mostrar/ocultar botón
    function actualizarContador() {
        const seleccionados = document.querySelectorAll('.cliente-checkbox:checked').length;
        contadorSeleccionados.textContent = seleccionados;
        
        if (seleccionados > 0) {
            btnEliminarMasivo.classList.add('show');
        } else {
            btnEliminarMasivo.classList.remove('show');
        }
    }
    
    // Confirmar eliminación masiva
    btnEliminarMasivo.addEventListener('click', function() {
        const seleccionados = document.querySelectorAll('.cliente-checkbox:checked').length;
        
        if (seleccionados === 0) {
            alert('Por favor selecciona al menos un cliente');
            return;
        }
        
        if (confirm(`¿Estás seguro de eliminar ${seleccionados} cliente(s)?`)) {
            formEliminarMasivo.submit();
        }
    });
    </script>
</body>
</html>