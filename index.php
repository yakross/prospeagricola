<?php
/**
 * Página principal - Dashboard
 */

require_once 'core/Auth.php';
require_once 'core/Alertas.php';
require_once 'models/Insumo.php';
require_once 'models/Tarea.php';
require_once 'models/User.php';

$usuarioLogueado = Auth::isLoggedIn();
$esAdmin = Auth::isAdmin();
$usuarioId = Auth::getUserId();
$nombreUsuario = $_SESSION['usuario_nombre'] ?? '';

// Generar alertas y estadísticas para usuarios logueados
if ($usuarioLogueado) {
    Alertas::generar($usuarioId);
    
    // Estadísticas
    $statsInsumos = Insumo::count($esAdmin ? [] : ['usuario_id' => $usuarioId]);
    $statsAgotados = Insumo::countAgotados($esAdmin ? 0 : $usuarioId);
    $statsStockBajo = Insumo::countStockBajo($esAdmin ? 0 : $usuarioId);
    $statsTareas = Tarea::count($esAdmin ? ['estado' => 'pendiente'] : ['usuario_asignado' => $usuarioId, 'estado' => 'pendiente']);
    $totalUsuarios = $esAdmin ? User::count('agricultor') : 0;
    
    // Alertas críticas
    $alertasCriticas = Tarea::getAlertasCriticas($esAdmin ? 0 : $usuarioId, 5);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ProspeAgrícola - Control de Inventario Agrícola</title>
    <link rel="stylesheet" href="styles/styles.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="logo">
                <img src="logo.png" alt="ProspeAgrícola" class="logo-img">
                <span>ProspeAgricola</span>
            </div>
            <ul class="nav-menu">
                <li><a href="index.php" class="active">Inicio</a></li>
                <li><a href="mision.html">Misión</a></li>
                <li><a href="vision.html">Visión</a></li>
                <?php if ($usuarioLogueado): ?>
                    <li><a href="inventario.php">📦 Inventario</a></li>
                    <li><a href="recomendaciones.php">💡 Recomendaciones</a></li>
                    <li><a href="tareas.php">📋 Tareas</a></li>
                    <?php if ($esAdmin): ?>
                        <li><a href="admin.php">👨‍💼 Admin</a></li>
                    <?php endif; ?>
                    <li><a href="logout.php" class="btn-logout">Cerrar Sesión</a></li>
                <?php else: ?>
                    <li><a href="login.php" class="btn-login">Iniciar Sesión</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>

    <?php if (!$usuarioLogueado): ?>
        <!-- Vista para usuarios no logueados -->
        <section class="hero">
            <div class="hero-content">
                <h1>🌾 ¡Bienvenido a ProspeAgrícola!</h1>
                <p>Sistema inteligente de control de inventario agrícola. Gestiona tus insumos, recibe alertas automáticas y optimiza tus recursos.</p>
                <a href="login.php" class="btn-primary">Comenzar Ahora</a>
            </div>
        </section>

        <section class="servicios">
            <div class="container">
                <h2>¿Qué ofrecemos?</h2>
                <div class="servicios-grid">
                    <div class="servicio-card">
                        <h3>📦 Control de Inventario</h3>
                        <p>Lleva el control total de tus insumos agrícolas: fertilizantes, pesticidas, semillas y más. Registra entradas, salidas y mantén tu stock actualizado.</p>
                    </div>
                    <div class="servicio-card">
                        <h3>⚠️ Alertas Inteligentes</h3>
                        <p>Recibe notificaciones automáticas sobre insumos próximos a vencer, stock bajo o productos agotados. Nunca te quedes sin lo que necesitas.</p>
                    </div>
                    <div class="servicio-card">
                        <h3>💡 Recomendaciones</h3>
                        <p>Accede a recomendaciones profesionales sobre el uso adecuado de insumos, dosis recomendadas y mejores prácticas agrícolas.</p>
                    </div>
                    <div class="servicio-card">
                        <h3>📋 Gestión de Tareas</h3>
                        <p>Organiza tus actividades agrícolas, establece prioridades y recibe recordatorios para no olvidar ninguna tarea importante.</p>
                    </div>
                    <div class="servicio-card">
                        <h3>📊 Reportes y Análisis</h3>
                        <p>Visualiza estadísticas de tu inventario, consumo de insumos y toma decisiones informadas para tu cultivo.</p>
                    </div>
                    <div class="servicio-card">
                        <h3>👥 Multi-Usuario</h3>
                        <p>Sistema con roles de Administrador y Agricultor. Cada usuario ve solo su información relevante y personalizada.</p>
                    </div>
                </div>
            </div>
        </section>
    <?php else: ?>
        <!-- Dashboard para usuarios logueados -->
        <div class="container" style="margin-top: 2rem;">
            <?php if ($esAdmin): ?>
                <!-- DASHBOARD DE ADMINISTRADOR -->
                <h1 style="color: #e74c3c; margin-bottom: 1rem;">
                    👨‍💼 Panel de Administración
                    <span class="badge badge-danger">ADMINISTRADOR</span>
                </h1>
                <p style="color: #666; margin-bottom: 2rem;">Bienvenido, <?php echo htmlspecialchars($nombreUsuario); ?>. Vista general del sistema.</p>
            <?php else: ?>
                <!-- DASHBOARD DE AGRICULTOR -->
                <h1 style="color: #27ae60; margin-bottom: 1rem;">
                    🌾 Mi Finca Digital
                    <span class="badge badge-success">AGRICULTOR</span>
                </h1>
                <p style="color: #666; margin-bottom: 2rem;">Bienvenido, <?php echo htmlspecialchars($nombreUsuario); ?>. Gestiona tu inventario y tareas.</p>
            <?php endif; ?>
            
            <!-- Estadísticas -->
            <div class="dashboard-stats">
                <?php if ($esAdmin): ?>
                <div class="stat-card info">
                    <div class="stat-icon" style="background: #d1ecf1; color: #0c5460;">👥</div>
                    <div class="stat-info">
                        <h3><?php echo $totalUsuarios; ?></h3>
                        <p>Agricultores Registrados</p>
                    </div>
                </div>
                <?php endif; ?>
                
                <div class="stat-card success">
                    <div class="stat-icon" style="background: #d4edda; color: #155724;">📦</div>
                    <div class="stat-info">
                        <h3><?php echo $statsInsumos; ?></h3>
                        <p>Total de Insumos</p>
                    </div>
                </div>
                
                <div class="stat-card warning">
                    <div class="stat-icon" style="background: #fff3cd; color: #856404;">⚠️</div>
                    <div class="stat-info">
                        <h3><?php echo $statsStockBajo; ?></h3>
                        <p>Stock Bajo</p>
                    </div>
                </div>
                
                <div class="stat-card danger">
                    <div class="stat-icon" style="background: #f8d7da; color: #721c24;">🚨</div>
                    <div class="stat-info">
                        <h3><?php echo $statsAgotados; ?></h3>
                        <p>Insumos Agotados</p>
                    </div>
                </div>
                
                <div class="stat-card info">
                    <div class="stat-icon" style="background: #d1ecf1; color: #0c5460;">📋</div>
                    <div class="stat-info">
                        <h3><?php echo $statsTareas['pendientes']; ?></h3>
                        <p>Tareas Pendientes</p>
                    </div>
                </div>
            </div>
            
            <!-- Alertas Críticas -->
            <?php if (!empty($alertasCriticas)): ?>
            <div style="margin-top: 3rem;">
                <h2 style="color: #e74c3c; margin-bottom: 1rem;">🚨 Alertas Críticas</h2>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Prioridad</th>
                                <th>Tarea</th>
                                <th>Insumo</th>
                                <th>Tipo</th>
                                <th>Fecha</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($alertasCriticas as $alerta): ?>
                            <tr>
                                <td>
                                    <span class="badge <?php echo $alerta['prioridad'] == 'critica' ? 'badge-danger' : 'badge-warning'; ?>">
                                        <?php echo strtoupper($alerta['prioridad']); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($alerta['titulo']); ?></td>
                                <td><?php echo $alerta['insumo_nombre'] ? htmlspecialchars($alerta['insumo_nombre']) : '-'; ?></td>
                                <td>
                                    <?php
                                    $tipos = [
                                        'alerta_vencimiento' => '⏰ Vencimiento',
                                        'alerta_stock_bajo' => '📉 Stock Bajo',
                                        'alerta_agotado' => '🚨 Agotado',
                                        'manual' => '📝 Manual'
                                    ];
                                    echo $tipos[$alerta['tipo_tarea']] ?? 'Manual';
                                    ?>
                                </td>
                                <td><?php echo Helper::formatDate($alerta['fecha_creacion']); ?></td>
                                <td>
                                    <a href="tareas.php?id=<?php echo $alerta['id']; ?>" class="btn-small view">Ver Detalles</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Accesos Rápidos -->
            <div style="margin-top: 3rem;">
                <?php if ($esAdmin): ?>
                    <h2 style="color: #e74c3c; margin-bottom: 1rem;">⚡ Herramientas de Administración</h2>
                    <div class="servicios-grid">
                        <a href="admin.php" style="text-decoration: none;">
                            <div class="servicio-card" style="border-top-color: #e74c3c;">
                                <h3>👥 Gestionar Usuarios</h3>
                                <p>Administrar agricultores, cambiar roles y permisos</p>
                            </div>
                        </a>
                        <a href="inventario.php" style="text-decoration: none;">
                            <div class="servicio-card" style="border-top-color: #3498db;">
                                <h3>📦 Inventario Global</h3>
                                <p>Ver inventario de todos los agricultores</p>
                            </div>
                        </a>
                        <a href="recomendaciones.php" style="text-decoration: none;">
                            <div class="servicio-card" style="border-top-color: #f39c12;">
                                <h3>💡 Gestionar Recomendaciones</h3>
                                <p>Agregar y editar guías de insumos</p>
                            </div>
                        </a>
                        <a href="tareas.php" style="text-decoration: none;">
                            <div class="servicio-card" style="border-top-color: #9b59b6;">
                                <h3>📋 Todas las Tareas</h3>
                                <p>Supervisar tareas de todos los usuarios</p>
                            </div>
                        </a>
                    </div>
                <?php else: ?>
                    <h2 style="color: #27ae60; margin-bottom: 1rem;">⚡ Accesos Rápidos</h2>
                    <div class="servicios-grid">
                        <a href="inventario.php" style="text-decoration: none;">
                            <div class="servicio-card">
                                <h3>📦 Mi Inventario</h3>
                                <p>Agregar, consultar y gestionar mis insumos</p>
                            </div>
                        </a>
                        <a href="recomendaciones.php" style="text-decoration: none;">
                            <div class="servicio-card">
                                <h3>💡 Recomendaciones</h3>
                                <p>Consulta guías sobre uso adecuado de insumos</p>
                            </div>
                        </a>
                        <a href="tareas.php" style="text-decoration: none;">
                            <div class="servicio-card">
                                <h3>📋 Mis Tareas</h3>
                                <p>Revisa y gestiona tus tareas y alertas</p>
                            </div>
                        </a>
                        <a href="perfil.php" style="text-decoration: none;">
                            <div class="servicio-card">
                                <h3>👤 Mi Perfil</h3>
                                <p>Actualiza tu información personal y de la finca</p>
                            </div>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <footer>
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> ProspeAgricola. Sistema de Control de Inventario Agrícola - Colombia</p>
        </div>
    </footer>
</body>
</html>