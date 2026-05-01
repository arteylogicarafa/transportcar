<?php
/**
 * Función para registrar conexión de usuario
 * Llamar después del login exitoso
 */

function registrarConexion($usuario_id, $conn) {
    $ip = $_SERVER['REMOTE_ADDR'];
    $user_agent = $_SERVER['HTTP_USER_AGENT'];
    
    // Detectar tipo de dispositivo
    $tipo = 'desktop';
    if (preg_match('/(android|iphone|ipad|mobile)/i', $user_agent)) {
        $tipo = preg_match('/(ipad|tablet)/i', $user_agent) ? 'tablet' : 'mobile';
    }
    
    // Detectar navegador
    $navegador = 'Desconocido';
    if (strpos($user_agent, 'Chrome') !== false) $navegador = 'Chrome';
    elseif (strpos($user_agent, 'Firefox') !== false) $navegador = 'Firefox';
    elseif (strpos($user_agent, 'Safari') !== false) $navegador = 'Safari';
    elseif (strpos($user_agent, 'Edge') !== false) $navegador = 'Edge';
    elseif (strpos($user_agent, 'Opera') !== false) $navegador = 'Opera';
    
    // Detectar SO
    $so = 'Desconocido';
    if (strpos($user_agent, 'Windows') !== false) $so = 'Windows';
    elseif (strpos($user_agent, 'Mac') !== false) $so = 'macOS';
    elseif (strpos($user_agent, 'Linux') !== false) $so = 'Linux';
    elseif (strpos($user_agent, 'Android') !== false) $so = 'Android';
    elseif (strpos($user_agent, 'iOS') !== false) $so = 'iOS';
    
    // Registrar en historial
    $sql = "INSERT INTO historial_conexiones 
            (usuario_id, ip_address, user_agent, tipo_dispositivo, navegador, sistema_operativo, sesion_activa) 
            VALUES ($usuario_id, '$ip', '$user_agent', '$tipo', '$navegador', '$so', 1)";
    $conn->query($sql);
    
    // Actualizar último acceso en usuarios
    $sql = "UPDATE usuarios SET ultimo_acceso = NOW(), ip_ultimo_acceso = '$ip' WHERE id = $usuario_id";
    $conn->query($sql);
    
    // Cerrar sesiones antiguas (más de 24 horas)
    $sql = "UPDATE historial_conexiones 
            SET sesion_activa = 0, fecha_desconexion = NOW() 
            WHERE usuario_id = $usuario_id 
            AND sesion_activa = 1 
            AND fecha_conexion < DATE_SUB(NOW(), INTERVAL 24 HOUR)";
    $conn->query($sql);
}

/**
 * Función para cerrar sesión en historial
 * Llamar en logout.php
 */
function cerrarSesion($usuario_id, $conn) {
    $sql = "UPDATE historial_conexiones 
            SET sesion_activa = 0, fecha_desconexion = NOW() 
            WHERE usuario_id = $usuario_id 
            AND sesion_activa = 1 
            ORDER BY id DESC 
            LIMIT 1";
    $conn->query($sql);
}
?>
