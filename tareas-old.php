<?php
require_once 'config.php';
requireLogin();

$conn = getDBConnection();
$usuario_id = $_SESSION['usuario_id'];
$es_admin = isAdmin();
$mensaje = '';

// Generar alertas automáticas
generarAlertasAutomaticas($conn);

// Agregar tarea manual
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['agregar'])) {
    $titulo = $conn->real_escape_string($_POST['titulo']);
    $descripcion = $conn->real_escape_string($_POST['descripcion']);
    $fecha_inicio = $_POST['fecha_inicio'];
    $fecha_venc = $_POST['fecha_vencimiento'];
    $prioridad = $_POST['prioridad'];
    $usuario_asignado = $es_admin && isset($_POST['usuario_asignado']) ? intval($_POST['usuario_asignado']) : $usuario_id;
    
    $sql = "INSERT INTO tareas (titulo, descripcion, tipo_tarea, prioridad, fecha_inicio, fecha_vencimiento, usuario_asignado, creado_por) 
            VALUES (?, ?, 'manual', ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssssii", $titulo, $descripcion, $prioridad, $fecha_inicio, $fecha_venc, $usuario_asignado, $usuario_id);
    
    if ($stmt->execute()) {
        $mensaje = '<div class="alert alert-success">✅ Tarea creada exitosamente</div>';
    }
}

// Cambiar estado de tarea
if (isset($_GET['estado']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $estado = $conn->real_escape_string($_GET['estado']);
    $conn->query("UPDATE tareas SET estado = '$estado' WHERE id = $id");
    $mensaje = '<div class="alert alert-success">✅ Estado de tarea actualizado</div>';
}

// Eliminar tarea
if (isset($_GET['eliminar'])) {
    $id = intval($_GET['eliminar']);
    $conn->query("DELETE FROM tareas WHERE id = $id");
    $mensaje = '<div class="alert alert-success">✅ Tarea eliminada</div>';
}

// Obtener usuarios (para admin)
$usuarios = null;
if ($es_admin) {
    $usuarios = $conn->query("SELECT id, nombre FROM usuarios WHERE rol='agricultor' ORDER BY nombre");
}

// Filtros
$filtro_estado = isset($_GET['estado_filtro']) ? $_GET['estado_filtro'] : '';
$filtro_tipo = isset($_GET['tipo_filtro']) ? $_GET['tipo_filtro'] : '';
$filtro_prioridad = isset($_GET['prioridad_filtro']) ? $_GET['prioridad_filtro'] : '';

$where_clauses = [];
if ($filtro_estado) $where_clauses[] = "t.estado = '$filtro_estado'";
if ($filtro_tipo) $where_clauses[] = "t.tipo_tarea = '$filtro_tipo'";
if ($filtro_prioridad) $where_clauses[] = "t.prioridad = '$filtro_prioridad'";
if (!$es_admin) $where_clauses[] = "t.usuario_asignado = $usuario_id";

$where_sql = count($where_clauses) > 0 ? "WHERE " . implode(" AND ", $where_clauses) : "";

// Obtener tareas
$tareas = $conn->query("
    SELECT t.*, 
           i.nombre as insumo_nombre,
           u.nombre as usuario_nombre,
           c.nombre as creador_nombre
    FROM tareas t
    LEFT JOIN insumos i ON t.insumo_id = i.id
    LEFT JOIN usuarios u ON t.usuario_asignado = u.id
    LEFT JOIN usuarios c ON t.creado_por = c.id
    $where_sql
    ORDER BY 
        CASE t.estado
            WHEN 'pendiente' THEN 1
            WHEN 'en_proceso' THEN 2
            WHEN 'completada' THEN 3
        END,
        CASE t.prioridad
            WHEN 'critica' THEN 1
            WHEN 'alta' THEN 2
            WHEN 'media' THEN 3
            WHEN 'baja' THEN 4
        END,
        t.fecha_creacion DESC
");

// Estadísticas
$stats = $conn->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN estado='pendiente' THEN 1 ELSE 0 END) as pendientes,
        SUM(CASE WHEN estado='en_proceso' THEN 1 ELSE 0 END) as en_proceso,
        SUM(CASE WHEN estado='completada' THEN 1 ELSE 0 END) as completadas,
        SUM(CASE WHEN prioridad='critica' THEN 1 ELSE 0 END) as criticas
    FROM tareas
    " . (!$es_admin ? "WHERE usuario_asignado = $usuario_id" : "")
)->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tareas y Alertas - ProspeAgrícola</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="logo">
                <span>🌾 ProspeAgrícola-Lite</span>
            </div>
            <ul class="nav-menu">
                <li><a href="index.php">Inicio</a></li>
                <li><a href="mision.html">Misión</a></li>
                <li><a href="vision.html">Visión</a></li>
                <li><a href="inventario.php">📦 Inventario</a></li>
                <li><a href="recomendaciones.php">💡 Recomendaciones</a></li>
                <li><a href="tareas.php" class="active">📋 Tareas</a></li>
                <?php if ($es_admin): ?>
                    <li><a href="admin.php">👨‍💼 Admin</a></li>
                <?php endif; ?>
                <li><a href="logout.php" class="btn-logout">Cerrar Sesión</a></li>
            </ul>
        </div>
    </nav>

    <div class="container" style="margin-top: 2rem;">
        <h1 style="color: #27ae60; margin-bottom: 1rem;">📋 Gestión de Tareas y Alertas</h1>
        <p style="color: #666; margin-bottom: 2rem;">Administra tus tareas agrícolas y mantente al día con las alertas automáticas del sistema.</p>
        
        <?php echo $mensaje; ?>
        
        <!-- Estadísticas -->
        <div class="dashboard-stats">
            <div class="stat-card info">
                <div class="stat-icon" style="background: #d1ecf1; color: #0c5460;">📋</div>
                <div class="stat-info">
                    <h3><?php echo $stats['total']; ?></h3>
                    <p>Total de Tareas</p>
                </div>
            </div>
            
            <div class="stat-card warning">
                <div class="stat-icon" style="background: #fff3cd; color: #856404;">⏳</div>
                <div class="stat-info">
                    <h3><?php echo $stats['pendientes']; ?></h3>
                    <p>Pendientes</p>
                </div>
            </div>
            
            <div class="stat-card success">
                <div class="stat-icon" style="background: #d4edda; color: #155724;">✅</div>
                <div class="stat-info">
                    <h3><?php echo $stats['completadas']; ?></h3>
                    <p>Completadas</p>
                </div>
            </div>
            
            <div class="stat-card danger">
                <div class="stat-icon" style="background: #f8d7da; color: #721c24;">🚨</div>
                <div class="stat-info">
                    <h3><?php echo $stats['criticas']; ?></h3>
                    <p>Críticas</p>
                </div>
            </div>
        </div>
        
        <!-- Formulario para crear tarea manual -->
        <div class="form-container">
            <h2>➕ Crear Nueva Tarea</h2>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="titulo">Título de la Tarea *</label>
                    <input type="text" id="titulo" name="titulo" required placeholder="Ej: Aplicar fertilizante en sector A">
                </div>
                
                <div class="form-group">
                    <label for="descripcion">Descripción</label>
                    <textarea id="descripcion" name="descripcion" rows="3" placeholder="Detalles de la tarea..."></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="prioridad">Prioridad *</label>
                        <select id="prioridad" name="prioridad" required>
                            <option value="baja">🟢 Baja</option>
                            <option value="media" selected>🟡 Media</option>
                            <option value="alta">🟠 Alta</option>
                            <option value="critica">🔴 Crítica</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="fecha_inicio">Fecha de Inicio *</label>
                        <input type="date" id="fecha_inicio" name="fecha_inicio" required value="<?php echo date('Y-m-d'); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="fecha_vencimiento">Fecha de Vencimiento</label>
                        <input type="date" id="fecha_vencimiento" name="fecha_vencimiento">
                    </div>
                </div>
                
                <?php if ($es_admin && $usuarios): ?>
                <div class="form-group">
                    <label for="usuario_asignado">Asignar a</label>
                    <select id="usuario_asignado" name="usuario_asignado">
                        <?php while($usr = $usuarios->fetch_assoc()): ?>
                            <option value="<?php echo $usr['id']; ?>"><?php echo htmlspecialchars($usr['nombre']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <?php endif; ?>
                
                <button type="submit" name="agregar" class="btn">➕ Crear Tarea</button>
            </form>
        </div>
        
        <!-- Filtros -->
        <div style="margin: 3rem 0 2rem 0; background: white; padding: 1.5rem; border-radius: 10px;">
            <h3 style="margin-bottom: 1rem;">🔍 Filtrar Tareas</h3>
            <form method="GET" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label for="estado_filtro">Estado</label>
                        <select id="estado_filtro" name="estado_filtro" onchange="this.form.submit()">
                            <option value="">Todos</option>
                            <option value="pendiente" <?php echo $filtro_estado == 'pendiente' ? 'selected' : ''; ?>>Pendiente</option>
                            <option value="en_proceso" <?php echo $filtro_estado == 'en_proceso' ? 'selected' : ''; ?>>En Proceso</option>
                            <option value="completada" <?php echo $filtro_estado == 'completada' ? 'selected' : ''; ?>>Completada</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="tipo_filtro">Tipo</label>
                        <select id="tipo_filtro" name="tipo_filtro" onchange="this.form.submit()">
                            <option value="">Todos</option>
                            <option value="manual" <?php echo $filtro_tipo == 'manual' ? 'selected' : ''; ?>>Manual</option>
                            <option value="alerta_vencimiento" <?php echo $filtro_tipo == 'alerta_vencimiento' ? 'selected' : ''; ?>>Alerta Vencimiento</option>
                            <option value="alerta_stock_bajo" <?php echo $filtro_tipo == 'alerta_stock_bajo' ? 'selected' : ''; ?>>Alerta Stock Bajo</option>
                            <option value="alerta_agotado" <?php echo $filtro_tipo == 'alerta_agotado' ? 'selected' : ''; ?>>Alerta Agotado</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="prioridad_filtro">Prioridad</label>
                        <select id="prioridad_filtro" name="prioridad_filtro" onchange="this.form.submit()">
                            <option value="">Todas</option>
                            <option value="baja" <?php echo $filtro_prioridad == 'baja' ? 'selected' : ''; ?>>Baja</option>
                            <option value="media" <?php echo $filtro_prioridad == 'media' ? 'selected' : ''; ?>>Media</option>
                            <option value="alta" <?php echo $filtro_prioridad == 'alta' ? 'selected' : ''; ?>>Alta</option>
                            <option value="critica" <?php echo $filtro_prioridad == 'critica' ? 'selected' : ''; ?>>Crítica</option>
                        </select>
                    </div>
                </div>
                <button type="submit" formaction="?" class="btn-small" style="width: auto;">🔄 Limpiar Filtros</button>
            </form>
        </div>
        
        <!-- Lista de tareas -->
        <h2 style="margin-bottom: 1rem;">📝 Lista de Tareas</h2>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Prioridad</th>
                        <th>Estado</th>
                        <th>Tarea</th>
                        <th>Tipo</th>
                        <th>Insumo</th>
                        <?php if ($es_admin): ?><th>Asignado a</th><?php endif; ?>
                        <th>Fecha Venc.</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($tareas->num_rows > 0): ?>
                        <?php while($tarea = $tareas->fetch_assoc()): 
                            $prioridad_badges = [
                                'baja' => 'badge-success',
                                'media' => 'badge-warning',
                                'alta' => 'badge-danger',
                                'critica' => 'badge-danger'
                            ];
                            $estado_badges = [
                                'pendiente' => 'badge-warning',
                                'en_proceso' => 'badge-info',
                                'completada' => 'badge-success'
                            ];
                            $tipo_icons = [
                                'manual' => '📝',
                                'alerta_vencimiento' => '⏰',
                                'alerta_stock_bajo' => '📉',
                                'alerta_agotado' => '🚨'
                            ];
                        ?>
                        <tr style="<?php echo $tarea['prioridad'] == 'critica' ? 'background: #fff5f5;' : ''; ?>">
                            <td>
                                <span class="badge <?php echo $prioridad_badges[$tarea['prioridad']]; ?>">
                                    <?php echo strtoupper($tarea['prioridad']); ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge <?php echo $estado_badges[$tarea['estado']]; ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $tarea['estado'])); ?>
                                </span>
                            </td>
                            <td>
                                <strong><?php echo htmlspecialchars($tarea['titulo']); ?></strong>
                                <?php if ($tarea['descripcion']): ?>
                                    <br><small style="color: #666;"><?php echo htmlspecialchars(substr($tarea['descripcion'], 0, 60)); ?>...</small>
                                <?php endif; ?>
                            </td>
                            <td><?php echo $tipo_icons[$tarea['tipo_tarea']] . ' ' . ucfirst(str_replace('_', ' ', $tarea['tipo_tarea'])); ?></td>
                            <td><?php echo $tarea['insumo_nombre'] ? htmlspecialchars($tarea['insumo_nombre']) : '-'; ?></td>
                            <?php if ($es_admin): ?>
                                <td><?php echo htmlspecialchars($tarea['usuario_nombre']); ?></td>
                            <?php endif; ?>
                            <td><?php echo formatearFecha($tarea['fecha_vencimiento']); ?></td>
                            <td>
                                <?php if ($tarea['estado'] != 'completada'): ?>
                                    <a href="?estado=en_proceso&id=<?php echo $tarea['id']; ?>" class="btn-small" title="Marcar en proceso">⏳</a>
                                    <a href="?estado=completada&id=<?php echo $tarea['id']; ?>" class="btn-small" style="background: #27ae60;" title="Marcar completada">✅</a>
                                <?php endif; ?>
                                <a href="?eliminar=<?php echo $tarea['id']; ?>" class="btn-small delete" onclick="return confirm('¿Eliminar esta tarea?')" title="Eliminar">🗑️</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="<?php echo $es_admin ? '8' : '7'; ?>" style="text-align: center; padding: 2rem;">
                                <p style="color: #666;">No hay tareas que coincidan con los filtros aplicados.</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Información sobre alertas automáticas -->
        <div style="margin-top: 3rem; background: #e8f5e9; padding: 2rem; border-radius: 10px; border-left: 4px solid #27ae60;">
            <h3 style="color: #27ae60; margin-bottom: 1rem;">🤖 Alertas Automáticas</h3>
            <p><strong>El sistema genera automáticamente tareas de alerta cuando:</strong></p>
            <ul style="margin: 1rem 0; padding-left: 2rem;">
                <li>⏰ Un insumo está próximo a vencer (30 días antes)</li>
                <li>📉 La cantidad de un insumo está por debajo del stock mínimo</li>
                <li>🚨 Un insumo se ha agotado completamente</li>
            </ul>
            <p style="color: #666; margin-top: 1rem;">
                <em>Las alertas se generan automáticamente al iniciar sesión y cuando se realizan movimientos en el inventario.</em>
            </p>
        </div>
    </div>

    <footer>
        <div class="container">
            <p>&copy; 2025 ProspeAgrícola-Lite. Sistema Inteligente de Tareas y Alertas</p>
        </div>
    </footer>
</body>
</html>
<?php $conn->close(); ?>