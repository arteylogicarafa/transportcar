<?php
session_start();
require_once 'config/database.php';
verificar_sesion();

$error = '';
$editar = false;
$gasto = null;

if (isset($_GET['id'])) {
    $editar = true;
    $id = (int)$_GET['id'];
    $sql = "SELECT * FROM gastos WHERE id = $id";
    $result = $conn->query($sql);
    if ($result && $result->num_rows > 0) {
        $gasto = $result->fetch_assoc();
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $fecha_gasto = $_POST['fecha_gasto'];
    $tipo_gasto = $_POST['tipo_gasto'];
    $vehiculo_id = intval($_POST['vehiculo_id'] ?? 0);
    $conductor_id = intval($_POST['conductor_id'] ?? 0);
    $concepto = limpiar_dato($_POST['concepto']);
    $monto = floatval($_POST['monto']);
    $metodo_pago = $_POST['metodo_pago'];
    $proveedor = limpiar_dato($_POST['proveedor'] ?? '');
    $factura_numero = limpiar_dato($_POST['factura_numero'] ?? '');
    $observaciones = limpiar_dato($_POST['observaciones'] ?? '');
    $registrado_por = $_SESSION['usuario_id'];
    
    if (empty($fecha_gasto) || empty($tipo_gasto) || empty($concepto) || $monto <= 0) {
        $error = "Complete los campos obligatorios";
    } else {
        $vid = $vehiculo_id > 0 ? $vehiculo_id : 'NULL';
        $cid = $conductor_id > 0 ? $conductor_id : 'NULL';
        
        if ($editar) {
            $sql = "UPDATE gastos SET 
                    fecha_gasto='$fecha_gasto', 
                    tipo_gasto='$tipo_gasto', 
                    vehiculo_id=$vid, 
                    conductor_id=$cid, 
                    concepto='$concepto', 
                    monto=$monto, 
                    metodo_pago='$metodo_pago', 
                    proveedor='$proveedor', 
                    factura_numero='$factura_numero', 
                    observaciones='$observaciones' 
                    WHERE id={$gasto['id']}";
            
            if ($conn->query($sql)) {
                $_SESSION['mensaje'] = "Gasto actualizado correctamente";
                header("Location: gastos.php");
                exit();
            } else {
                $error = "Error: " . $conn->error;
            }
        } else {
            $sql = "INSERT INTO gastos (fecha_gasto, tipo_gasto, vehiculo_id, conductor_id, concepto, monto, metodo_pago, proveedor, factura_numero, observaciones, registrado_por) 
                    VALUES ('$fecha_gasto', '$tipo_gasto', $vid, $cid, '$concepto', $monto, '$metodo_pago', '$proveedor', '$factura_numero', '$observaciones', $registrado_por)";
            
            if ($conn->query($sql)) {
                $_SESSION['mensaje'] = "Gasto registrado correctamente";
                header("Location: gastos.php");
                exit();
            } else {
                $error = "Error: " . $conn->error;
            }
        }
    }
}

// Listas
$vehiculos = [];
$r = $conn->query("SELECT id, placa, marca FROM vehiculos  ORDER BY placa");
if ($r) {
    while($row = $r->fetch_assoc()) $vehiculos[] = $row;
}

$conductores = [];
$r = $conn->query("SELECT c.id, CONCAT(u.nombre, ' ', u.apellido) as nombre FROM conductores c INNER JOIN usuarios u ON c.usuario_id = u.id WHERE u.estado='activo' ORDER BY u.nombre");
if ($r) {
    while($row = $r->fetch_assoc()) $conductores[] = $row;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $editar ? 'Editar' : 'Nuevo'; ?> Gasto</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/styles.css">
</head>
<body>
    <?php include 'includes/menu.php'; ?>
    
    <div class="main-content">
        <div class="top-navbar">
            <button class="btn-toggle-sidebar" id="toggleSidebar"><i class="bi bi-list"></i></button>
            <div class="navbar-title">
                <h4><?php echo $editar ? 'Editar' : 'Nuevo'; ?> Gasto</h4>
            </div>
            <div class="navbar-actions">
                <a href="gastos.php" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left me-2"></i>Volver
                </a>
            </div>
        </div>
        
        <div class="content-wrapper">
            <?php if($error): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-body">
                    <form method="POST">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Fecha Gasto *</label>
                                <input type="date" class="form-control" name="fecha_gasto" required 
                                       value="<?php echo $gasto['fecha_gasto'] ?? date('Y-m-d'); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Tipo Gasto *</label>
                                <select class="form-select" name="tipo_gasto" required>
                                    <option value="">Selecciona...</option>
                                    <option value="combustible" <?php echo ($gasto['tipo_gasto']??'')=='combustible'?'selected':''; ?>>Combustible</option>
                                    <option value="mantenimiento" <?php echo ($gasto['tipo_gasto']??'')=='mantenimiento'?'selected':''; ?>>Mantenimiento</option>
                                    <option value="reparacion" <?php echo ($gasto['tipo_gasto']??'')=='reparacion'?'selected':''; ?>>Reparación</option>
                                    <option value="seguro" <?php echo ($gasto['tipo_gasto']??'')=='seguro'?'selected':''; ?>>Seguro</option>
                                    <option value="impuesto" <?php echo ($gasto['tipo_gasto']??'')=='impuesto'?'selected':''; ?>>Impuesto</option>
                                    <option value="nomina" <?php echo ($gasto['tipo_gasto']??'')=='nomina'?'selected':''; ?>>Nómina</option>
                                    <option value="administrativo" <?php echo ($gasto['tipo_gasto']??'')=='administrativo'?'selected':''; ?>>Administrativo</option>
                                    <option value="otro" <?php echo ($gasto['tipo_gasto']??'')=='otro'?'selected':''; ?>>Otro</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Vehículo</label>
                                <select class="form-select" name="vehiculo_id">
                                    <option value="0">Ninguno</option>
                                    <?php foreach($vehiculos as $v): ?>
                                    <option value="<?php echo $v['id']; ?>" <?php echo ($gasto['vehiculo_id']??0)==$v['id']?'selected':''; ?>>
                                        <?php echo $v['placa'] . ' - ' . $v['marca']; ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Conductor</label>
                                <select class="form-select" name="conductor_id">
                                    <option value="0">Ninguno</option>
                                    <?php foreach($conductores as $c): ?>
                                    <option value="<?php echo $c['id']; ?>" <?php echo ($gasto['conductor_id']??0)==$c['id']?'selected':''; ?>>
                                        <?php echo $c['nombre']; ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Concepto *</label>
                                <input type="text" class="form-control" name="concepto" required 
                                       value="<?php echo htmlspecialchars($gasto['concepto'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Monto *</label>
                                <input type="number" step="0.01" class="form-control" name="monto" required 
                                       value="<?php echo $gasto['monto'] ?? ''; ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Método Pago *</label>
                                <select class="form-select" name="metodo_pago" required>
                                    <option value="efectivo" <?php echo ($gasto['metodo_pago']??'efectivo')=='efectivo'?'selected':''; ?>>Efectivo</option>
                                    <option value="transferencia" <?php echo ($gasto['metodo_pago']??'')=='transferencia'?'selected':''; ?>>Transferencia</option>
                                    <option value="tarjeta" <?php echo ($gasto['metodo_pago']??'')=='tarjeta'?'selected':''; ?>>Tarjeta</option>
                                    <option value="cheque" <?php echo ($gasto['metodo_pago']??'')=='cheque'?'selected':''; ?>>Cheque</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Proveedor</label>
                                <input type="text" class="form-control" name="proveedor" 
                                       value="<?php echo htmlspecialchars($gasto['proveedor'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Número Factura</label>
                                <input type="text" class="form-control" name="factura_numero" 
                                       value="<?php echo htmlspecialchars($gasto['factura_numero'] ?? ''); ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Observaciones</label>
                                <textarea class="form-control" name="observaciones" rows="3"><?php echo htmlspecialchars($gasto['observaciones'] ?? ''); ?></textarea>
                            </div>
                        </div>
                        
                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save me-2"></i>Guardar Gasto
                            </button>
                            <a href="gastos.php" class="btn btn-secondary">Cancelar</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/scripts.js"></script>
</body>
</html>