<?php
// Script para crear el usuario administrador inicial
require_once 'config/database.php';

echo "<!DOCTYPE html>
<html lang='es'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Crear Administrador</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; background: #f5f5f5; }
        .container { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #667eea; }
        .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .info { background: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .warning { background: #fff3cd; color: #856404; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .btn { display: inline-block; background: #667eea; color: white; padding: 12px 25px; 
               text-decoration: none; border-radius: 5px; margin-top: 20px; }
        .btn:hover { background: #5568d3; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        table th, table td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        table th { background: #667eea; color: white; }
        code { background: #f4f4f4; padding: 2px 6px; border-radius: 3px; color: #e83e8c; }
    </style>
</head>
<body>
<div class='container'>";

echo "<h1>🔧 Instalación del Sistema de Transporte</h1>";
echo "<hr>";

// Paso 1: Verificar conexión
echo "<h3>Paso 1: Verificar Conexión a Base de Datos</h3>";
if ($conn->connect_error) {
    echo "<div class='error'>❌ Error de conexión: " . $conn->connect_error . "</div>";
    echo "</div></body></html>";
    exit();
}
echo "<div class='success'>✅ Conexión exitosa a la base de datos 'vip'</div>";

// Paso 2: Verificar si las tablas existen
echo "<h3>Paso 2: Verificar Tablas</h3>";
$tables_check = $conn->query("SHOW TABLES LIKE 'usuarios'");

if ($tables_check->num_rows == 0) {
    echo "<div class='warning'>⚠️ La tabla 'usuarios' no existe. Creando estructura de base de datos...</div>";
    
    // Crear todas las tablas
    $sql_file = file_get_contents('sistema_transporte.sql');
    
    if ($sql_file === false) {
        echo "<div class='error'>❌ No se encuentra el archivo 'sistema_transporte.sql'. 
              Por favor, sube este archivo a la raíz del proyecto y recarga esta página.</div>";
        echo "</div></body></html>";
        exit();
    }
    
    // Ejecutar SQL
    $queries = explode(';', $sql_file);
    $success_count = 0;
    $error_count = 0;
    
    foreach ($queries as $query) {
        $query = trim($query);
        if (!empty($query)) {
            if ($conn->query($query)) {
                $success_count++;
            } else {
                $error_count++;
            }
        }
    }
    
    echo "<div class='info'>📊 Queries ejecutados: $success_count exitosos, $error_count errores</div>";
    
    if ($error_count > 0) {
        echo "<div class='warning'>⚠️ Algunos queries fallaron. Esto es normal si la base de datos ya existe.</div>";
    }
} else {
    echo "<div class='success'>✅ Tabla 'usuarios' existe</div>";
}

// Paso 3: Verificar/Crear usuario admin
echo "<h3>Paso 3: Usuario Administrador</h3>";

$check = $conn->query("SELECT COUNT(*) as total FROM usuarios WHERE username = 'admin'");
$row = $check->fetch_assoc();

if ($row['total'] > 0) {
    echo "<div class='warning'>⚠️ Ya existe un usuario 'admin'. Actualizando contraseña...</div>";
    
    // Actualizar contraseña del admin existente
    $password_hash = password_hash('admin123', PASSWORD_DEFAULT);
    $sql = "UPDATE usuarios SET password = ? WHERE username = 'admin'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $password_hash);
    
    if ($stmt->execute()) {
        echo "<div class='success'>✅ Contraseña del usuario 'admin' actualizada correctamente</div>";
    } else {
        echo "<div class='error'>❌ Error al actualizar contraseña</div>";
    }
    $stmt->close();
} else {
    echo "<div class='info'>📝 Creando usuario administrador...</div>";
    
    // Crear usuario admin
    $password_hash = password_hash('admin123', PASSWORD_DEFAULT);
    $sql = "INSERT INTO usuarios (nombre, apellido, email, username, password, rol, estado) 
            VALUES (?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    $nombre = 'Administrador';
    $apellido = 'Sistema';
    $email = 'admin@sistema.com';
    $username = 'admin';
    $rol = 'administrador';
    $estado = 'activo';
    
    $stmt->bind_param("sssssss", $nombre, $apellido, $email, $username, $password_hash, $rol, $estado);
    
    if ($stmt->execute()) {
        echo "<div class='success'>✅ Usuario administrador creado correctamente</div>";
    } else {
        echo "<div class='error'>❌ Error al crear usuario: " . $stmt->error . "</div>";
    }
    $stmt->close();
}

// Paso 4: Crear usuarios de prueba
echo "<h3>Paso 4: Usuarios de Prueba</h3>";

$usuarios_prueba = [
    ['secretaria', 'María', 'González', 'secretaria@sistema.com', 'secretaria'],
    ['conductor1', 'Carlos', 'Ramírez', 'conductor1@sistema.com', 'conductor'],
    ['cliente1', 'Ana', 'López', 'cliente1@sistema.com', 'cliente']
];

foreach ($usuarios_prueba as $user_data) {
    list($username, $nombre, $apellido, $email, $rol) = $user_data;
    
    $check = $conn->query("SELECT id FROM usuarios WHERE username = '$username'");
    if ($check->num_rows == 0) {
        $password_hash = password_hash('admin123', PASSWORD_DEFAULT);
        $telefono = '300' . rand(1000000, 9999999);
        $estado = 'activo';
        
        $sql = "INSERT INTO usuarios (nombre, apellido, email, telefono, username, password, rol, estado) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssssss", $nombre, $apellido, $email, $telefono, $username, $password_hash, $rol, $estado);
        
        if ($stmt->execute()) {
            $user_id = $conn->insert_id;
            
            // Crear registro relacionado según el rol
            if ($rol == 'conductor') {
                $lic = 'LIC' . rand(100000, 999999);
                $conn->query("INSERT INTO conductores (usuario_id, numero_licencia) VALUES ($user_id, '$lic')");
            } elseif ($rol == 'cliente') {
                $conn->query("INSERT INTO clientes (usuario_id) VALUES ($user_id)");
            }
            
            echo "<div class='success'>✅ Usuario '$username' creado</div>";
        }
        $stmt->close();
    } else {
        echo "<div class='info'>ℹ️ Usuario '$username' ya existe</div>";
    }
}

// Paso 5: Resumen final
echo "<h3>✅ Instalación Completada</h3>";
echo "<div class='success'>";
echo "<h4>🎉 ¡Sistema listo para usar!</h4>";
echo "<p>Los siguientes usuarios están disponibles:</p>";
echo "<table>";
echo "<tr><th>Rol</th><th>Usuario</th><th>Contraseña</th></tr>";
echo "<tr><td>Administrador</td><td><code>admin</code></td><td><code>admin123</code></td></tr>";
echo "<tr><td>Secretaria</td><td><code>secretaria</code></td><td><code>admin123</code></td></tr>";
echo "<tr><td>Conductor</td><td><code>conductor1</code></td><td><code>admin123</code></td></tr>";
echo "<tr><td>Cliente</td><td><code>cliente1</code></td><td><code>admin123</code></td></tr>";
echo "</table>";
echo "</div>";

echo "<a href='login.php' class='btn'>🚀 Ir al Login</a>";
echo "<a href='test-conexion.php' class='btn' style='background: #28a745; margin-left: 10px;'>🔍 Ver Diagnóstico</a>";

echo "</div></body></html>";

$conn->close();
?>