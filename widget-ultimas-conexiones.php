<?php
/**
 * Widget para mostrar en dashboard
 * Copiar este código en tu dashboard.php
 */

// Obtener últimas 5 conexiones del usuario actual
$usuario_id = $_SESSION['usuario_id'];
$sql = "SELECT * FROM historial_conexiones 
        WHERE usuario_id = $usuario_id 
        ORDER BY fecha_conexion DESC 
        LIMIT 5";
$conexiones = [];
$result = $conn->query($sql);
if ($result) {
    while($row = $result->fetch_assoc()) {
        $conexiones[] = $row;
    }
}
?>

<!-- Widget de Últimas Conexiones -->
<div class="card">
    <div class="card-header bg-light d-flex justify-content-between align-items-center">
        <h6 class="mb-0"><i class="bi bi-clock-history me-2"></i>Mis Últimas Conexiones</h6>
        <?php if ($rol == 'administrador'): ?>
        <a href="historial-completo.php" class="btn btn-sm btn-outline-primary">Ver Todo</a>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <?php if (count($conexiones) > 0): ?>
            <div class="list-group list-group-flush">
                <?php foreach($conexiones as $c): ?>
                <div class="list-group-item px-0">
                    <div class="row align-items-center">
                        <div class="col-auto">
                            <?php
                            $icono = $c['tipo_dispositivo'] == 'mobile' ? 'phone' : 
                                    ($c['tipo_dispositivo'] == 'tablet' ? 'tablet' : 'laptop');
                            ?>
                            <i class="bi bi-<?php echo $icono; ?> fs-4 text-<?php echo $c['sesion_activa'] ? 'success' : 'muted'; ?>"></i>
                        </div>
                        <div class="col">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <strong><?php echo $c['navegador']; ?></strong> en <?php echo $c['sistema_operativo']; ?>
                                    <?php if ($c['sesion_activa']): ?>
                                        <span class="badge bg-success ms-2">Activa</span>
                                    <?php endif; ?>
                                </div>
                                <small class="text-muted"><?php echo date('d/m/Y H:i', strtotime($c['fecha_conexion'])); ?></small>
                            </div>
                            <small class="text-muted">IP: <?php echo $c['ip_address']; ?></small>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="text-muted text-center mb-0">No hay conexiones registradas</p>
        <?php endif; ?>
    </div>
</div>
