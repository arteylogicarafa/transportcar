<?php
session_start();

echo "<!DOCTYPE html>";
echo "<html><head><meta charset='UTF-8'><title>Verificación de Sesión</title>";
echo "<link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>";
echo "</head><body>";
echo "<div class='container mt-5'>";

echo "<h1>🔍 Verificación de Sesión Actual</h1>";
echo "<hr>";

echo "<h2>Datos en $_SESSION:</h2>";
echo "<div class='alert alert-info'>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";
echo "</div>";

if (isset($_SESSION['usuario_rol'])) {
    $rol = $_SESSION['usuario_rol'];
    echo "<div class='alert alert-";
    echo ($rol == 'administrador') ? 'success' : 'warning';
    echo "'>";
    echo "<h3>Tu rol actual: <strong>" . $rol . "</strong></h3>";
    echo "</div>";
    
    echo "<h3>Permisos según tu rol:</h3>";
    echo "<table class='table table-bordered'>";
    echo "<tr><th>Página</th><th>Acceso</th></tr>";
    
    $paginas = [
        'clientes.php' => ['administrador', 'secretaria'],
        'conductores.php' => ['administrador', 'secretaria'],
        'vehiculos.php' => ['administrador', 'secretaria'],
        'reservas.php' => ['administrador', 'secretaria'],
        'pagos-clientes.php' => ['administrador'],
        'pagos-conductores.php' => ['administrador'],
        'estadisticas.php' => ['administrador', 'secretaria'],
        'reportes.php' => ['administrador', 'secretaria'],
    ];
    
    foreach ($paginas as $pagina => $roles_permitidos) {
        $tiene_acceso = in_array($rol, $roles_permitidos);
        $color = $tiene_acceso ? 'success' : 'danger';
        $texto = $tiene_acceso ? '✅ SÍ' : '❌ NO';
        
        echo "<tr>";
        echo "<td>$pagina</td>";
        echo "<td class='bg-$color text-white'><strong>$texto</strong></td>";
        echo "</tr>";
    }
    echo "</table>";
    
    if ($rol != 'administrador' && $rol != 'secretaria') {
        echo "<div class='alert alert-warning'>";
        echo "<h3>⚠️ PROBLEMA DETECTADO</h3>";
        echo "<p>Tu rol es '<strong>$rol</strong>' pero necesitas ser '<strong>administrador</strong>' o '<strong>secretaria</strong>' para acceder a la mayoría de páginas.</p>";
        echo "<hr>";
        echo "<h4>SOLUCIÓN:</h4>";
        echo "<ol>";
        echo "<li>Ve a phpMyAdmin</li>";
        echo "<li>Ejecuta este SQL:</li>";
        echo "</ol>";
        echo "<pre style='background: #f0f0f0; padding: 10px;'>";
        echo "UPDATE usuarios SET rol = 'administrador' WHERE id = " . $_SESSION['usuario_id'] . ";";
        echo "</pre>";
        echo "<p>Luego cierra sesión y vuelve a entrar.</p>";
        echo "</div>";
    }
    
} else {
    echo "<div class='alert alert-danger'>";
    echo "<h3>❌ ERROR: No hay rol en la sesión</h3>";
    echo "<p><a href='login.php' class='btn btn-primary'>Ir al Login</a></p>";
    echo "</div>";
}

echo "<hr>";
echo "<div class='btn-group'>";
echo "<a href='dashboard.php' class='btn btn-primary'>Dashboard</a>";
echo "<a href='logout.php' class='btn btn-danger'>Cerrar Sesión</a>";
echo "</div>";

echo "</div>";
echo "</body></html>";
?>