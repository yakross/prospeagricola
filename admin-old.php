<?php
require_once 'config.php';
requireAdmin();

$conn = getDBConnection();
$mensaje = '';

// Cambiar rol de usuario
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['cambiar_rol'])) {
    $usuario_id = intval($_POST['usuario_id']);
    $nuevo_rol = $_POST['nuevo_rol'];
    
    $sql = "UPDATE usuarios SET rol = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $nuevo_rol, $usuario_id);
    
    if ($stmt->execute()) {
        $mensaje = '<div class="alert alert-success">✅ Rol actualizado correctamente</div>';
    }
}

// Eliminar usuario
if (isset($_GET['eliminar_usuario'])) {
    $id = intval($_GET['eliminar_usuario']);
    if ($id != $_SESSION['usuario_id']) {
        $conn->query("DELETE FROM usuarios WHERE id = $id");
        $mensaje = '<div class="alert alert-success">✅ Usuario eliminado</div>';
    } else {
        $mensaje = '<div class="alert alert-error">❌ No puedes eliminar tu propia cuenta</div>';
    }
}

// Estadísticas generales
$total_usuarios = $conn->query("SELECT COUNT(*) as total FROM usuarios WHERE rol='agricultor'")->fetch_assoc()['total'];
$total_insumos = $conn->query("SELECT COUNT(*) as total FROM insumos")->fetch_assoc()['total'];
$total_tareas = $conn->query("SELECT COUNT(*) as total FROM tareas")->fetch_assoc()['total'];
$total_recomendaciones = $conn->query("SELECT COUNT(*) as total FROM recomendaciones WHERE activo=1")->fetch_assoc()['total'];

// Insumos críticos
$insumos_criticos = $conn->query("
    SELECT i.*, u.nombre as usuario_nombre, c.nombre as categoria_nombre
    FROM insumos i
    LEFT JOIN usuarios u ON i.usuario_id = u.id
    LEFT JOIN categorias_insumos c ON i.categoria_id = c.id
    WHERE i.cantidad_actual = 0 OR i.cantidad_actual <= i.cantidad_minima
    ORDER BY i.cantidad_actual ASC
    LIMIT 10
");

// Obtener todos los usuarios
$usuarios = $conn->query("SELECT * FROM usuarios ORDER BY rol, nombre");

// Movimientos recientes
$movimientos = $conn->query("
    SELECT m.*, i.nombre as insumo_nombre, u.nombre as usuario_nombre
    FROM movimientos_inventario m
    LEFT JOIN insumos i ON m.insumo_id = i.id
    LEFT JOIN usuarios u ON m.usuario_id = u.id
    ORDER BY m.fecha_movimiento DESC
    LIMIT 15
");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Administración - ProspeAgrícola</title>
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
                <li><a href="tareas.php">📋 Tareas</a></li>
                <li><a href="admin.php" class="active">👨‍💼 Admin</a></li>
                <li><a href="logout.php" class="btn-logout">Cerrar Sesión</a></li>
            </ul>
        </div>
    </nav>

    <div class="container" style="margin-top: 2rem;">
        <h1 style="color: #27ae60; margin-bottom: 1rem;">
            👨‍💼 Panel de Administración
            <span class="badge badge-danger">ADMIN</span>
        </h1>
        <p style="color: #666; margin-bottom: 2rem;">Vista general del sistema y gestión de usuarios</p>
        
        <?php echo $mensaje; ?>
        
        <!-- Estadísticas Generales -->
        <h2 style="color: #27ae60; margin-bottom: 1rem;">📊 Estadísticas del Sistema</h2>
        <div class="dashboard-stats">
            <div class="stat-card info">
                <div class="stat-icon" style="background: #d1ecf1; color: #0c5460;">👥</div>
                <div class="stat-info">
                    <h3><?php echo $total_usuarios; ?></h3>
                    <p>Agricultores Registrados</p>
                </div>
            </div>
            
            <div class="stat-card success">
                <div class="stat-icon" style="background: #d4edda; color: #155724;">📦</div>
                <div class="stat-info">
                    <h3><?php echo $total_insumos; ?></h3>
                    <p>Total de Insumos</p>
                </div>
            </div>
            
            <div class="stat-card warning">
                <div class="stat-icon" style="background: #fff3cd; color: #856404;">📋</div>
                <div class="stat-info">
                    <h3><?php echo $total_tareas; ?></h3>
                    <p>Tareas Activas</p>
                </div>
            </div>
            
            <div class="stat-card info">
                <div class="stat-icon" style="background: #d1ecf1; color: #0c5460;">💡</div>
                <div class="stat-info">
                    <h3><?php echo $total_recomendaciones; ?></h3>
                    <p>Recomendaciones</p>
                </div>
            </div>
        </div>
        
        <!-- Insumos Críticos -->
        <?php if ($insumos_criticos->num_rows > 0): ?>
        <div style="margin-top: 3rem;">
            <h2 style="color: #e74c3c; margin-bottom: 1rem;">🚨 Insumos Críticos (Stock Bajo/Agotado)</h2>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Insumo</th>
                            <th>Categoría</th>
                            <th>Agricultor</th>
                            <th>Cantidad Actual</th>
                            <th>Cantidad Mínima</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($insumo = $insumos_criticos->fetch_assoc()): ?>
                        <tr style="<?php echo $insumo['cantidad_actual'] == 0 ? 'background: #fff5f5;' : ''; ?>">
                            <td><strong><?php echo htmlspecialchars($insumo['nombre']); ?></strong></td>
                            <td><?php echo htmlspecialchars($insumo['categoria_nombre']); ?></td>
                            <td><?php echo htmlspecialchars($insumo['usuario_nombre']); ?></td>
                            <td><strong><?php echo $insumo['cantidad_actual']; ?></strong> <?php echo $insumo['unidad_medida']; ?></td>
                            <td><?php echo $insumo['cantidad_minima']; ?> <?php echo $insumo['unidad_medida']; ?></td>
                            <td>
                                <?php if ($insumo['cantidad_actual'] == 0): ?>
                                    <span class="badge badge-danger">🚨 Agotado</span>
                                <?php else: ?>
                                    <span class="badge badge-warning">⚠️ Stock Bajo</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Gestión de Usuarios -->
        <div style="margin-top: 3rem;">
            <h2 style="color: #27ae60; margin-bottom: 1rem;">👥 Gestión de Usuarios</h2>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Email</th>
                            <th>Rol Actual</th>
                            <th>Fecha Registro</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($usuario = $usuarios->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $usuario['id']; ?></td>
                            <td><strong><?php echo htmlspecialchars($usuario['nombre']); ?></strong></td>
                            <td><?php echo htmlspecialchars($usuario['email']); ?></td>
                            <td>
                                <span class="badge <?php echo $usuario['rol'] == 'administrador' ? 'badge-danger' : 'badge-info'; ?>">
                                    <?php echo $usuario['rol'] == 'administrador' ? '👨‍💼 Admin' : '👨‍🌾 Agricultor'; ?>
                                </span>
                            </td>
                            <td><?php echo formatearFecha($usuario['fecha_registro']); ?></td>
                            <td>
                                <?php if ($usuario['id'] != $_SESSION['usuario_id']): ?>
                                    <button onclick="cambiarRol(<?php echo $usuario['id']; ?>, '<?php echo $usuario['nombre']; ?>', '<?php echo $usuario['rol']; ?>')" class="btn-small edit">🔄 Cambiar Rol</button>
                                    <a href="?eliminar_usuario=<?php echo $usuario['id']; ?>" class="btn-small delete" onclick="return confirm('¿Eliminar usuario <?php echo htmlspecialchars($usuario['nombre']); ?>?')">🗑️</a>
                                <?php else: ?>
                                    <span class="badge badge-secondary">Tu cuenta</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Movimientos Recientes -->
        <div style="margin-top: 3rem;">
            <h2 style="color: #27ae60; margin-bottom: 1rem;">📊 Movimientos Recientes de Inventario</h2>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Tipo</th>
                            <th>Insumo</th>
                            <th>Cantidad</th>
                            <th>Usuario</th>
                            <th>Motivo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($mov = $movimientos->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo date('d/m/Y H:i', strtotime($mov['fecha_movimiento'])); ?></td>
                            <td>
                                <?php if ($mov['tipo_movimiento'] == 'entrada'): ?>
                                    <span class="badge badge-success">📥 Entrada</span>
                                <?php else: ?>
                                    <span class="badge badge-warning">📤 Salida</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($mov['insumo_nombre']); ?></td>
                            <td><strong><?php echo $mov['cantidad']; ?></strong></td>
                            <td><?php echo htmlspecialchars($mov['usuario_nombre']); ?></td>
                            <td><?php echo htmlspecialchars($mov['motivo']); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Información del Sistema -->
        <div style="margin-top: 3rem; background: #e8f5e9; padding: 2rem; border-radius: 10px;">
            <h3 style="color: #27ae60; margin-bottom: 1rem;">ℹ️ Información del Sistema</h3>
            <p><strong>Sistema:</strong> ProspeAgrícola-Lite v1.0</p>
            <p><strong>Módulos Activos:</strong> Inventario, Recomendaciones, Tareas, Alertas Automáticas</p>
            <p><strong>Base de Datos:</strong> MySQL - <?php echo DB_NAME; ?></p>
            <p><strong>Administrador:</strong> <?php echo htmlspecialchars($_SESSION['usuario_nombre']); ?></p>
        </div>
    </div>
    
    <!-- Modal para cambiar rol -->
    <div id="modalCambiarRol" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:9999; align-items:center; justify-content:center;">
        <div style="background:white; padding:2rem; border-radius:15px; max-width:400px; width:90%;">
            <h3 id="tituloModalRol" style="color:#27ae60; margin-bottom:1rem;"></h3>
            <form method="POST" action="">
                <input type="hidden" id="usuario_id_rol" name="usuario_id">
                
                <div class="form-group">
                    <label>Nuevo Rol</label>
                    <select name="nuevo_rol" id="nuevo_rol" required>
                        <option value="agricultor">👨‍🌾 Agricultor</option>
                        <option value="administrador">👨‍💼 Administrador</option>
                    </select>
                </div>
                
                <button type="submit" name="cambiar_rol" class="btn">✅ Cambiar Rol</button>
                <button type="button" onclick="cerrarModalRol()" class="btn btn-secondary" style="margin-top:0.5rem;">❌ Cancelar</button>
            </form>
        </div>
    </div>
    
    <script>
    function cambiarRol(id, nombre, rolActual) {
        document.getElementById('usuario_id_rol').value = id;
        document.getElementById('tituloModalRol').textContent = '🔄 Cambiar rol de: ' + nombre;
        document.getElementById('nuevo_rol').value = rolActual == 'administrador' ? 'agricultor' : 'administrador';
        document.getElementById('modalCambiarRol').style.display = 'flex';
    }
    
    function cerrarModalRol() {
        document.getElementById('modalCambiarRol').style.display = 'none';
    }
    </script>

    <footer>
        <div class="container">
            <p>&copy; 2025 ProspeAgrícola-Lite. Panel de Administración</p>
        </div>
    </footer>
</body>
</html>
<?php $conn->close(); ?>