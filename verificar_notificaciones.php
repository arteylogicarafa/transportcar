<?php
/**
 * SCRIPT DE VERIFICACIÓN DEL SISTEMA DE NOTIFICACIONES
 * Ejecuta este archivo para verificar que todo está configurado correctamente
 * 
 * INSTRUCCIONES:
 * 1. Sube este archivo a la raíz de tu proyecto
 * 2. Accede desde el navegador: http://tudominio.com/verificar_notificaciones.php
 * 3. Revisa los resultados
 */

// Incluir configuración de base de datos
require_once 'config/database.php';

// Configuración de visualización
error_reporting(E_ALL);
ini_set('display_errors', 1);

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verificación Sistema de Notificaciones</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f5f5f5;
            padding: 20px;
        }
        .container { 
            max-width: 900px; 
            margin: 0 auto; 
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .header { 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 10px 10px 0 0;
            text-align: center;
        }
        .header h1 { font-size: 28px; margin-bottom: 10px; }
        .section { padding: 30px; border-bottom: 1px solid #eee; }
        .section:last-child { border-bottom: none; }
        .section h2 { 
            color: #333;
            margin-bottom: 20px;
            font-size: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .check-item { 
            padding: 15px;
            margin: 10px 0;
            border-radius: 8px;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .check-item.success { background: #d4edda; border-left: 4px solid #28a745; }
        .check-item.warning { background: #fff3cd; border-left: 4px solid #ffc107; }
        .check-item.error { background: #f8d7da; border-left: 4px solid #dc3545; }
        .check-item.info { background: #d1ecf1; border-left: 4px solid #17a2b8; }
        .icon { 
            font-size: 24px;
            font-weight: bold;
            min-width: 30px;
            text-align: center;
        }
        .content { flex: 1; }
        .content strong { display: block; margin-bottom: 5px; }
        .content small { color: #666; }
        table { 
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }
        table th, table td { 
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        table th { 
            background: #f8f9fa;
            font-weight: 600;
            color: #495057;
        }
        table tr:hover { background: #f8f9fa; }
        .badge { 
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge.success { background: #28a745; color: white; }
        .badge.warning { background: #ffc107; color: #333; }
        .badge.error { background: #dc3545; color: white; }
        code { 
            background: #f4f4f4;
            padding: 2px 6px;
            border-radius: 4px;
            font-family: 'Courier New', monospace;
            font-size: 14px;
        }
        .footer { 
            text-align: center;
            padding: 20px;
            color: #666;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🔍 Verificación del Sistema de Notificaciones</h1>
            <p>Diagnóstico completo de configuración</p>
        </div>

        <?php
        $errores = 0;
        $advertencias = 0;
        $exitos = 0;
        ?>

        <!-- VERIFICACIÓN 1: Archivos -->
        <div class="section">
            <h2>📁 Verificación de Archivos</h2>
            
            <?php
            $archivos_requeridos = [
                'includes/notificaciones.php' => 'Funciones de notificación',
                'reserva_form.php' => 'Formulario de reservas modificado',
                'config/database.php' => 'Configuración de base de datos'
            ];
            
            foreach ($archivos_requeridos as $archivo => $descripcion) {
                if (file_exists($archivo)) {
                    echo "<div class='check-item success'>
                            <div class='icon'>✅</div>
                            <div class='content'>
                                <strong>$descripcion</strong>
                                <small>Archivo encontrado: <code>$archivo</code></small>
                            </div>
                          </div>";
                    $exitos++;
                } else {
                    echo "<div class='check-item error'>
                            <div class='icon'>❌</div>
                            <div class='content'>
                                <strong>$descripcion</strong>
                                <small>Archivo NO encontrado: <code>$archivo</code></small>
                            </div>
                          </div>";
                    $errores++;
                }
            }
            ?>
        </div>

        <!-- VERIFICACIÓN 2: Base de Datos -->
        <div class="section">
            <h2>🗄️ Verificación de Base de Datos</h2>
            
            <?php
            // Verificar conexión
            if ($conn && $conn->ping()) {
                echo "<div class='check-item success'>
                        <div class='icon'>✅</div>
                        <div class='content'>
                            <strong>Conexión a Base de Datos</strong>
                            <small>Conectado correctamente</small>
                        </div>
                      </div>";
                $exitos++;
                
                // Verificar estructura de tabla usuarios
                $result = $conn->query("SHOW COLUMNS FROM usuarios");
                $columnas = [];
                while ($row = $result->fetch_assoc()) {
                    $columnas[] = $row['Field'];
                }
                
                $campos_necesarios = ['email', 'telefono'];
                foreach ($campos_necesarios as $campo) {
                    if (in_array($campo, $columnas)) {
                        echo "<div class='check-item success'>
                                <div class='icon'>✅</div>
                                <div class='content'>
                                    <strong>Campo '$campo' en tabla usuarios</strong>
                                    <small>Estructura correcta</small>
                                </div>
                              </div>";
                        $exitos++;
                    } else {
                        echo "<div class='check-item error'>
                                <div class='icon'>❌</div>
                                <div class='content'>
                                    <strong>Campo '$campo' en tabla usuarios</strong>
                                    <small>Falta este campo. Ejecuta el script SQL.</small>
                                </div>
                              </div>";
                        $errores++;
                    }
                }
                
            } else {
                echo "<div class='check-item error'>
                        <div class='icon'>❌</div>
                        <div class='content'>
                            <strong>Conexión a Base de Datos</strong>
                            <small>Error de conexión. Verifica config/database.php</small>
                        </div>
                      </div>";
                $errores++;
            }
            ?>
        </div>

        <!-- VERIFICACIÓN 3: Conductores -->
        <div class="section">
            <h2>👥 Conductores Registrados</h2>
            
            <?php
            $sql = "SELECT 
                        c.id,
                        CONCAT(u.nombre, ' ', u.apellido) as conductor,
                        u.email,
                        u.telefono,
                        c.estado_conductor
                    FROM conductores c
                    INNER JOIN usuarios u ON c.usuario_id = u.id
                    WHERE u.estado = 'activo'
                    ORDER BY c.id";
            
            $result = $conn->query($sql);
            
            if ($result && $result->num_rows > 0) {
                echo "<table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Conductor</th>
                                <th>Email</th>
                                <th>Teléfono</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>";
                
                while ($conductor = $result->fetch_assoc()) {
                    $estado_email = '';
                    $estado_telefono = '';
                    
                    // Verificar email
                    if (!empty($conductor['email'])) {
                        $estado_email = "<span class='badge success'>✓</span>";
                        $exitos++;
                    } else {
                        $estado_email = "<span class='badge error'>✗</span>";
                        $advertencias++;
                    }
                    
                    // Verificar teléfono
                    if (!empty($conductor['telefono'])) {
                        $estado_telefono = "<span class='badge success'>✓</span>";
                        $exitos++;
                    } else {
                        $estado_telefono = "<span class='badge warning'>⚠</span>";
                        $advertencias++;
                    }
                    
                    echo "<tr>
                            <td>{$conductor['id']}</td>
                            <td>{$conductor['conductor']}</td>
                            <td>{$estado_email} " . ($conductor['email'] ?: '<em>Sin email</em>') . "</td>
                            <td>{$estado_telefono} " . ($conductor['telefono'] ?: '<em>Sin teléfono</em>') . "</td>
                            <td>" . ucfirst($conductor['estado_conductor']) . "</td>
                          </tr>";
                }
                
                echo "</tbody></table>";
                
                // Recomendaciones
                if ($advertencias > 0) {
                    echo "<div class='check-item warning'>
                            <div class='icon'>⚠️</div>
                            <div class='content'>
                                <strong>Algunos conductores sin datos de contacto</strong>
                                <small>Actualiza los emails y teléfonos para que puedan recibir notificaciones</small>
                            </div>
                          </div>";
                }
                
            } else {
                echo "<div class='check-item warning'>
                        <div class='icon'>⚠️</div>
                        <div class='content'>
                            <strong>No hay conductores registrados</strong>
                            <small>Crea al menos un conductor para probar las notificaciones</small>
                        </div>
                      </div>";
                $advertencias++;
            }
            ?>
        </div>

        <!-- VERIFICACIÓN 4: Función mail() -->
        <div class="section">
            <h2>📧 Configuración de Email</h2>
            
            <?php
            if (function_exists('mail')) {
                echo "<div class='check-item success'>
                        <div class='icon'>✅</div>
                        <div class='content'>
                            <strong>Función mail() disponible</strong>
                            <small>PHP puede enviar emails</small>
                        </div>
                      </div>";
                $exitos++;
                
                // Verificar configuración sendmail
                $sendmail = ini_get('sendmail_path');
                if (!empty($sendmail)) {
                    echo "<div class='check-item info'>
                            <div class='icon'>ℹ️</div>
                            <div class='content'>
                                <strong>Sendmail configurado</strong>
                                <small><code>$sendmail</code></small>
                            </div>
                          </div>";
                } else {
                    echo "<div class='check-item warning'>
                            <div class='icon'>⚠️</div>
                            <div class='content'>
                                <strong>Sendmail no configurado</strong>
                                <small>Puede que los emails no se envíen. Considera configurar SMTP.</small>
                            </div>
                          </div>";
                    $advertencias++;
                }
            } else {
                echo "<div class='check-item error'>
                        <div class='icon'>❌</div>
                        <div class='content'>
                            <strong>Función mail() no disponible</strong>
                            <small>Necesitas configurar SMTP para enviar emails</small>
                        </div>
                      </div>";
                $errores++;
            }
            ?>
        </div>

        <!-- VERIFICACIÓN 5: Permisos -->
        <div class="section">
            <h2>🔐 Permisos de Archivos</h2>
            
            <?php
            $archivo_notif = 'includes/notificaciones.php';
            if (file_exists($archivo_notif)) {
                if (is_readable($archivo_notif)) {
                    echo "<div class='check-item success'>
                            <div class='icon'>✅</div>
                            <div class='content'>
                                <strong>Permisos de lectura correctos</strong>
                                <small>El servidor puede leer includes/notificaciones.php</small>
                            </div>
                          </div>";
                    $exitos++;
                } else {
                    echo "<div class='check-item error'>
                            <div class='icon'>❌</div>
                            <div class='content'>
                                <strong>Error de permisos</strong>
                                <small>El servidor no puede leer includes/notificaciones.php</small>
                            </div>
                          </div>";
                    $errores++;
                }
            }
            ?>
        </div>

        <!-- RESUMEN FINAL -->
        <div class="section" style="background: #f8f9fa;">
            <h2>📊 Resumen de Verificación</h2>
            
            <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-top: 20px;">
                <div style="text-align: center; padding: 20px; background: white; border-radius: 8px;">
                    <div style="font-size: 48px; color: #28a745;">✅</div>
                    <div style="font-size: 32px; font-weight: bold; color: #28a745;"><?php echo $exitos; ?></div>
                    <div style="color: #666;">Verificaciones OK</div>
                </div>
                
                <div style="text-align: center; padding: 20px; background: white; border-radius: 8px;">
                    <div style="font-size: 48px; color: #ffc107;">⚠️</div>
                    <div style="font-size: 32px; font-weight: bold; color: #ffc107;"><?php echo $advertencias; ?></div>
                    <div style="color: #666;">Advertencias</div>
                </div>
                
                <div style="text-align: center; padding: 20px; background: white; border-radius: 8px;">
                    <div style="font-size: 48px; color: #dc3545;">❌</div>
                    <div style="font-size: 32px; font-weight: bold; color: #dc3545;"><?php echo $errores; ?></div>
                    <div style="color: #666;">Errores</div>
                </div>
            </div>

            <?php if ($errores == 0): ?>
                <div class='check-item success' style="margin-top: 20px;">
                    <div class='icon'>🎉</div>
                    <div class='content'>
                        <strong>¡Sistema listo para usar!</strong>
                        <small>Todas las verificaciones críticas pasaron. Puedes empezar a usar las notificaciones.</small>
                    </div>
                </div>
            <?php else: ?>
                <div class='check-item error' style="margin-top: 20px;">
                    <div class='icon'>🔧</div>
                    <div class='content'>
                        <strong>Hay errores que corregir</strong>
                        <small>Revisa los errores marcados arriba y corrígelos antes de usar el sistema.</small>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="footer">
            <p>Sistema de Notificaciones VIP Transport</p>
            <p style="margin-top: 10px; font-size: 12px;">
                Una vez verificado todo, elimina este archivo por seguridad.
            </p>
        </div>
    </div>
</body>
</html>
