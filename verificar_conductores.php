<?php
/**
 * VERIFICAR EMAILS DE CONDUCTORES
 * Script rápido para ver qué conductores tienen email y cuáles no
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/database.php';

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verificar Emails de Conductores</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 900px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .card {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #333;
            border-bottom: 3px solid #007bff;
            padding-bottom: 10px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background: #007bff;
            color: white;
            font-weight: bold;
        }
        tr:hover {
            background: #f8f9fa;
        }
        .ok {
            color: #28a745;
            font-weight: bold;
        }
        .error {
            color: #dc3545;
            font-weight: bold;
        }
        .warning {
            color: #ffc107;
            font-weight: bold;
        }
        .alert {
            padding: 15px;
            margin: 20px 0;
            border-radius: 5px;
        }
        .alert-success {
            background: #d4edda;
            border-left: 4px solid #28a745;
        }
        .alert-danger {
            background: #f8d7da;
            border-left: 4px solid #dc3545;
        }
        .alert-warning {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
        }
        code {
            background: #f4f4f4;
            padding: 2px 6px;
            border-radius: 3px;
            font-family: monospace;
        }
    </style>
</head>
<body>
    <div class="card">
        <h1>📧 Verificación de Emails de Conductores</h1>
        
        <?php
        // Consultar conductores
        $sql = "SELECT 
                    c.id as conductor_id,
                    u.id as usuario_id,
                    CONCAT(u.nombre, ' ', u.apellido) as nombre_completo,
                    u.email,
                    u.telefono,
                    c.estado_conductor,
                    u.estado as usuario_estado
                FROM conductores c
                INNER JOIN usuarios u ON c.usuario_id = u.id
                ORDER BY c.id";
        
        $result = $conn->query($sql);
        
        if ($result && $result->num_rows > 0) {
            $total = 0;
            $con_email = 0;
            $sin_email = 0;
            $email_invalido = 0;
            $con_telefono = 0;
            $sin_telefono = 0;
            
            echo "<table>";
            echo "<thead>";
            echo "<tr>";
            echo "<th>ID</th>";
            echo "<th>Conductor</th>";
            echo "<th>Email</th>";
            echo "<th>Teléfono</th>";
            echo "<th>Estado</th>";
            echo "</tr>";
            echo "</thead>";
            echo "<tbody>";
            
            while ($conductor = $result->fetch_assoc()) {
                $total++;
                
                // Verificar email
                $estado_email = '';
                if (empty($conductor['email'])) {
                    $estado_email = '<span class="error">❌ SIN EMAIL</span>';
                    $sin_email++;
                } elseif (!filter_var($conductor['email'], FILTER_VALIDATE_EMAIL)) {
                    $estado_email = '<span class="warning">⚠️ EMAIL INVÁLIDO</span>';
                    $email_invalido++;
                } else {
                    $estado_email = '<span class="ok">✅ OK</span>';
                    $con_email++;
                }
                
                // Verificar teléfono
                $estado_telefono = '';
                if (empty($conductor['telefono'])) {
                    $estado_telefono = '<span class="warning">⚠️ Sin teléfono</span>';
                    $sin_telefono++;
                } else {
                    $estado_telefono = '<span class="ok">✓</span>';
                    $con_telefono++;
                }
                
                echo "<tr>";
                echo "<td>" . $conductor['conductor_id'] . "</td>";
                echo "<td><strong>" . htmlspecialchars($conductor['nombre_completo']) . "</strong></td>";
                echo "<td>" . ($conductor['email'] ? htmlspecialchars($conductor['email']) : '<em>Sin email</em>') . " " . $estado_email . "</td>";
                echo "<td>" . ($conductor['telefono'] ? htmlspecialchars($conductor['telefono']) : '<em>Sin teléfono</em>') . " " . $estado_telefono . "</td>";
                echo "<td>" . ucfirst($conductor['estado_conductor']) . "</td>";
                echo "</tr>";
            }
            
            echo "</tbody>";
            echo "</table>";
            
            // Resumen
            echo "<div class='alert alert-" . ($sin_email > 0 || $email_invalido > 0 ? "warning" : "success") . "'>";
            echo "<h3>📊 Resumen</h3>";
            echo "<p><strong>Total conductores:</strong> " . $total . "</p>";
            echo "<p><strong>Con email válido:</strong> " . $con_email . " <span class='ok'>✓</span></p>";
            if ($sin_email > 0) {
                echo "<p><strong>Sin email:</strong> " . $sin_email . " <span class='error'>✗</span></p>";
            }
            if ($email_invalido > 0) {
                echo "<p><strong>Email inválido:</strong> " . $email_invalido . " <span class='warning'>⚠</span></p>";
            }
            echo "<p><strong>Con teléfono:</strong> " . $con_telefono . " <span class='ok'>✓</span></p>";
            if ($sin_telefono > 0) {
                echo "<p><strong>Sin teléfono:</strong> " . $sin_telefono . " <span class='warning'>⚠</span></p>";
            }
            echo "</div>";
            
            // Recomendaciones
            if ($sin_email > 0 || $email_invalido > 0) {
                echo "<div class='alert alert-danger'>";
                echo "<h3>⚠️ ACCIÓN REQUERIDA</h3>";
                echo "<p>Algunos conductores NO tienen email válido. Para que reciban notificaciones, debes actualizarlos:</p>";
                echo "<ol>";
                
                $result->data_seek(0);
                while ($conductor = $result->fetch_assoc()) {
                    if (empty($conductor['email']) || !filter_var($conductor['email'], FILTER_VALIDATE_EMAIL)) {
                        $email_actual = $conductor['email'] ? "'" . $conductor['email'] . "'" : "NULL";
                        echo "<li>";
                        echo "<strong>" . htmlspecialchars($conductor['nombre_completo']) . "</strong> (ID usuario: " . $conductor['usuario_id'] . ")<br>";
                        echo "<code>UPDATE usuarios SET email = 'conductor@ejemplo.com' WHERE id = " . $conductor['usuario_id'] . ";</code>";
                        echo "</li>";
                    }
                }
                
                echo "</ol>";
                echo "<p><strong>Importante:</strong> Ejecuta estas consultas en phpMyAdmin o tu gestor de base de datos.</p>";
                echo "</div>";
            } else {
                echo "<div class='alert alert-success'>";
                echo "<h3>✅ Todo está bien</h3>";
                echo "<p>Todos los conductores tienen emails válidos. El sistema puede enviar notificaciones.</p>";
                echo "</div>";
            }
            
        } else {
            echo "<div class='alert alert-warning'>";
            echo "<h3>⚠️ No hay conductores</h3>";
            echo "<p>No se encontraron conductores en la base de datos.</p>";
            echo "</div>";
        }
        ?>
        
        <div class="alert alert-warning">
            <h3>📝 Próximos pasos:</h3>
            <ol>
                <li>Actualiza los emails faltantes en la base de datos</li>
                <li>Verifica que los emails sean válidos y accesibles</li>
                <li>Prueba crear una reserva y asignar un conductor</li>
                <li>Si mail() no funciona en tu servidor, configura SMTP</li>
            </ol>
        </div>
        
        <div style="text-align: center; margin-top: 30px; color: #666;">
            <p>Una vez verificado, elimina este archivo por seguridad.</p>
        </div>
    </div>
</body>
</html>