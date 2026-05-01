<?php
// Menú lateral que cambia según el rol del usuario
$rol = $_SESSION['usuario_rol'] ?? 'cliente';
$nombre_usuario = obtener_nombre_usuario();
$foto_perfil = $_SESSION['foto_perfil'] ?? null;
?>

<nav class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="logo-container">
            <i class="bi bi-car-front-fill"></i>
            <span class="logo-text">Sistema Transporte</span>
        </div>
        <button class="btn-close-sidebar d-lg-none" id="closeSidebar">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>
    
    <div class="sidebar-user">
        <div class="user-avatar">
            <?php if ($foto_perfil): ?>
                <img src="<?php echo $foto_perfil; ?>" alt="Usuario">
            <?php else: ?>
                <i class="bi bi-person-circle"></i>
            <?php endif; ?>
        </div>
        <div class="user-info">
            <h6><?php echo $nombre_usuario; ?></h6>
            <span class="badge bg-primary"><?php echo ucfirst($rol); ?></span>
        </div>
    </div>
    
    <div class="sidebar-menu">
        <ul class="menu-list">
            <li class="menu-item active">
                <a href="dashboard.php">
                    <i class="bi bi-speedometer2"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            
            <?php if (in_array($rol, ['administrador', 'secretaria'])): ?>
            <li class="menu-section">
                <span>GESTIÓN</span>
            </li>
            
            <li class="menu-item">
                <a href="reservas.php">
                    <i class="bi bi-calendar-check"></i>
                    <span>Reservas</span>
                </a>
            </li>
            
            <li class="menu-item">
                <a href="clientes.php">
                    <i class="bi bi-people"></i>
                    <span>Clientes</span>
                </a>
            </li>
            
            <li class="menu-item">
                <a href="conductores.php">
                    <i class="bi bi-person-badge"></i>
                    <span>Conductores</span>
                </a>
            </li>
            
            <li class="menu-item">
                <a href="ranking-conductores.php">
                    <i class="bi bi-trophy-fill"></i>
                    <span>Rankings</span>
                </a>
            </li>
            <li class="menu-item">
                <a href="tipos-vehiculos.php">
                    <i class="bi bi-truck"></i>
                    <span>Tipo de Vehículos</span>
                </a>
            </li>
            <li class="menu-item">
                <a href="vehiculos.php">
                    <i class="bi bi-truck"></i>
                    <span>Vehículos</span>
                </a>
            </li>
            <?php endif; ?>
            
            <?php if ($rol == 'administrador'): ?>
            <li class="menu-section">
                <span>FINANZAS</span>
            </li>
            
            <li class="menu-item">
                <a href="pagos-clientes.php">
                    <i class="bi bi-cash-coin"></i>
                    <span>Pagos de Clientes</span>
                </a>
            </li>
            
            <!-- ⭐ NUEVO: Cobros a Clientes ⭐ -->
            <li class="menu-item">
                <a href="cobros-clientes.php">
                    <i class="bi bi-currency-dollar"></i>
                    <span>Cobrar Clientes</span>
                </a>
            </li>
            
            <li class="menu-item">
                <a href="pagos-conductores.php">
                    <i class="bi bi-wallet2"></i>
                    <span>Pagar Conductores</span>
                </a>
            </li>
            
            <li class="menu-item">
                <a href="gastos.php">
                    <i class="bi bi-receipt"></i>
                    <span>Gastos</span>
                </a>
            </li>
            
            <li class="menu-section">
                <span>REPORTES</span>
            </li>
            
            <li class="menu-item">
                <a href="reportes-financieros.php">
                    <i class="bi bi-graph-up"></i>
                    <span>Reportes Financieros</span>
                </a>
            </li>
            
            <li class="menu-item">
                <a href="reportes-operativos.php">
                    <i class="bi bi-file-earmark-bar-graph"></i>
                    <span>Reportes Operativos</span>
                </a>
            </li>
            
            <!-- ⭐ NUEVO: Reporte de Servicios ⭐ -->
            <li class="menu-item">
                <a href="reporte-servicios.php">
                    <i class="bi bi-clipboard-data"></i>
                    <span>Servicios Realizados</span>
                </a>
            </li>

            <?php endif; ?>
            
            <?php if ($rol == 'conductor'): ?>
            <li class="menu-section">
                <span>MIS SERVICIOS</span>
            </li>
            
            <!-- ⭐ ACTUALIZADO: Mis Servicios con Trazabilidad ⭐ -->
            <li class="menu-item">
                <a href="mis-servicios-conductor.php">
                    <i class="bi bi-list-check"></i>
                    <span>Mis Servicios</span>
                    <span class="badge bg-warning ms-auto">3</span>
                </a>
            </li>
            
            <li class="menu-item">
                <a href="historial-servicios.php">
                    <i class="bi bi-clock-history"></i>
                    <span>Historial</span>
                </a>
            </li>
            
            <li class="menu-item">
                <a href="mis-pagos.php">
                    <i class="bi bi-wallet2"></i>
                    <span>Mis Pagos</span>
                </a>
            </li>
            <?php endif; ?>
            
            <?php if ($rol == 'cliente'): ?>
            <li class="menu-section">
                <span>MIS RESERVAS</span>
            </li>
            
            <li class="menu-item">
                <a href="mis-reservas.php">
                    <i class="bi bi-calendar-event"></i>
                    <span>Mis Reservas</span>
                </a>
            </li>
            
            <li class="menu-item">
                <a href="nueva-reserva.php">
                    <i class="bi bi-plus-circle"></i>
                    <span>Nueva Reserva</span>
                </a>
            </li>
            
            <!-- ⭐ NUEVO: Mis Servicios para Clientes ⭐ -->
            <li class="menu-item">
                <a href="mis-servicios-cliente.php">
                    <i class="bi bi-receipt-cutoff"></i>
                    <span>Mis Servicios</span>
                </a>
            </li>
            
            <li class="menu-item">
                <a href="mi-estado-cuenta.php">
                    <i class="bi bi-file-text"></i>
                    <span>Estado de Cuenta</span>
                </a>
            </li>

            <?php endif; ?>
            
            <li class="menu-section">
                <span>OTROS</span>
            </li>
            
            <?php if ($rol == 'administrador'): ?>
            <li class="menu-item">
                <a href="usuarios.php">
                    <i class="bi bi-person-gear"></i>
                    <span>Usuarios</span>
                </a>
            </li>
            
            <li class="menu-item">
                <a href="historial-completo.php">
                    <i class="bi bi-activity"></i>
                    <span>Historial Conexiones</span>
                </a>
            </li>
            
            <li class="menu-item">
                <a href="configuracion.php">
                    <i class="bi bi-gear"></i>
                    <span>Configuración</span>
                </a>
            </li>
            <?php endif; ?>
            
            <li class="menu-item">
                <a href="perfil.php">
                    <i class="bi bi-person"></i>
                    <span>Mi Perfil</span>
                </a>
            </li>
            
            <li class="menu-item">
                <a href="logout.php">
                    <i class="bi bi-box-arrow-right"></i>
                    <span>Cerrar Sesión</span>
                </a>
            </li>
        </ul>
    </div>
</nav>

<div class="sidebar-overlay" id="sidebarOverlay"></div>