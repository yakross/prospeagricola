<?php
require_once 'config.php';
requireLogin();

$conn = getDBConnection();
$usuario_id = $_SESSION['usuario_id'];
$es_admin = isAdmin();
$mensaje = '';

// Agregar insumo
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['agregar'])) {
    $nombre = $conn->real_escape_string($_POST['nombre']);
    $categoria_id = intval($_POST['categoria_id']);
    $cantidad = floatval($_POST['cantidad_actual']);
    $unidad = $conn->real_escape_string($_POST['unidad_medida']);
    $cantidad_min = floatval($_POST['cantidad_minima']);
    $precio = floatval($_POST['precio_unitario']);
    $fecha_compra = $_POST['fecha_compra'];
    $fecha_venc = $_POST['fecha_vencimiento'] ? $_POST['fecha_vencimiento'] : NULL;
    $proveedor = $conn->real_escape_string($_POST['proveedor']);
    $ubicacion = $conn->real_escape_string($_POST['ubicacion']);
    $descripcion = $conn->real_escape_string($_POST['descripcion']);
    
    $sql = "INSERT INTO insumos (nombre, categoria_id, cantidad_actual, unidad_medida, cantidad_minima, 
            precio_unitario, fecha_compra, fecha_vencimiento, proveedor, ubicacion, descripcion, usuario_id) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sidsddsssssi", $nombre, $categoria_id, $cantidad, $unidad, $cantidad_min, 
                      $precio, $fecha_compra, $fecha_venc, $proveedor, $ubicacion, $descripcion, $usuario_id);
    
    if ($stmt->execute()) {
        $insumo_id = $stmt->insert_id;
        
        // Registrar movimiento de entrada
        $sql_mov = "INSERT INTO movimientos_inventario (insumo_id, tipo_movimiento, cantidad, motivo, usuario_id) 
                    VALUES (?, 'entrada', ?, 'Compra inicial', ?)";
        $stmt_mov = $conn->prepare($sql_mov);
        $stmt_mov->bind_param("idi", $insumo_id, $cantidad, $usuario_id);
        $stmt_mov->execute();
        
        $mensaje = '<div class="alert alert-success">✅ Insumo agregado exitosamente</div>';
        generarAlertasAutomaticas($conn);
    }
}

// Registrar movimiento (entrada/salida)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['movimiento'])) {
    $insumo_id = intval($_POST['insumo_id']);
    $tipo = $_POST['tipo_movimiento'];
    $cantidad = floatval($_POST['cantidad']);
    $motivo = $conn->real_escape_string($_POST['motivo']);
    
    // Obtener cantidad actual
    $result = $conn->query("SELECT cantidad_actual FROM insumos WHERE id=$insumo_id");
    $insumo = $result->fetch_assoc();
    $cantidad_actual = $insumo['cantidad_actual'];
    
    // Calcular nueva cantidad
    $nueva_cantidad = $tipo == 'entrada' ? $cantidad_actual + $cantidad : $cantidad_actual - $cantidad;
    
    if ($nueva_cantidad < 0) {
        $mensaje = '<div class="alert alert-error">❌ Error: No hay suficiente stock para esta salida</div>';
    } else {
        // Registrar movimiento
        $sql_mov = "INSERT INTO movimientos_inventario (insumo_id, tipo_movimiento, cantidad, motivo, usuario_id) 
                    VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql_mov);
        $stmt->bind_param("isdsi", $insumo_id, $tipo, $cantidad, $motivo, $usuario_id);
        $stmt->execute();
        
        // Actualizar cantidad del insumo
        $conn->query("UPDATE insumos SET cantidad_actual = $nueva_cantidad WHERE id = $insumo_id");
        
        $mensaje = '<div class="alert alert-success">✅ Movimiento registrado correctamente</div>';
        generarAlertasAutomaticas($conn);
    }
}

// Eliminar insumo (solo admin)
if (isset($_GET['eliminar']) && $es_admin) {
    $id = intval($_GET['eliminar']);
    $conn->query("DELETE FROM insumos WHERE id = $id");
    $mensaje = '<div class="alert alert-success">✅ Insumo eliminado</div>';
}

// Obtener categorías
$categorias = $conn->query("SELECT * FROM categorias_insumos ORDER BY nombre");

// Obtener inventario
$filtro_categoria = isset($_GET['categoria']) ? intval($_GET['categoria']) : 0;
$filtro_sql = $filtro_categoria > 0 ? " AND i.categoria_id = $filtro_categoria" : "";

if (!$es_admin) {
    $filtro_sql .= " AND i.usuario_id = $usuario_id";
}

$inventario = $conn->query("
    SELECT i.*, c.nombre as categoria_nombre,
           u.nombre as usuario_nombre,
           DATEDIFF(i.fecha_vencimiento, CURDATE()) as dias_vencimiento
    FROM insumos i
    LEFT JOIN categorias_insumos c ON i.categoria_id = c.id
    LEFT JOIN usuarios u ON i.usuario_id = u.id
    WHERE 1=1 $filtro_sql
    ORDER BY i.fecha_actualizacion DESC
");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventario - ProspeAgrícola</title>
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
                <li><a href="inventario.php" class="active">📦 Inventario</a></li>
                <li><a href="recomendaciones.php">💡 Recomendaciones</a></li>
                <li><a href="tareas.php">📋 Tareas</a></li>
                <?php if ($es_admin): ?>
                    <li><a href="admin.php">👨‍💼 Admin</a></li>
                <?php endif; ?>
                <li><a href="logout.php" class="btn-logout">Cerrar Sesión</a></li>
            </ul>
        </div>
    </nav>

    <div class="container" style="margin-top: 2rem;">
        <h1 style="color: #27ae60; margin-bottom: 2rem;">📦 Gestión de Inventario de Insumos</h1>
        
        <?php echo $mensaje; ?>
        
        <!-- Formulario para agregar insumos -->
        <div class="form-container">
            <h2>➕ Agregar Nuevo Insumo</h2>
            <form method="POST" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label for="nombre">Nombre del Insumo *</label>
                        <input type="text" id="nombre" name="nombre" required placeholder="Ej: Urea 46%">
                    </div>
                    
                    <div class="form-group">
                        <label for="categoria_id">Categoría *</label>
                        <select id="categoria_id" name="categoria_id" required>
                            <option value="">Seleccionar...</option>
                            <?php 
                            $categorias->data_seek(0);
                            while($cat = $categorias->fetch_assoc()): 
                            ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['nombre']); ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="cantidad_actual">Cantidad Inicial *</label>
                        <input type="number" id="cantidad_actual" name="cantidad_actual" step="0.01" min="0" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="unidad_medida">Unidad de Medida *</label>
                        <select id="unidad_medida" name="unidad_medida" required>
                            <option value="kg">Kilogramos (kg)</option>
                            <option value="litros">Litros</option>
                            <option value="unidades">Unidades</option>
                            <option value="toneladas">Toneladas</option>
                            <option value="sacos">Sacos</option>
                            <option value="galones">Galones</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="cantidad_minima">Cantidad Mínima (Alerta) *</label>
                        <input type="number" id="cantidad_minima" name="cantidad_minima" step="0.01" min="0" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="precio_unitario">Precio Unitario (COP) *</label>
                        <input type="number" id="precio_unitario" name="precio_unitario" step="0.01" min="0" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="fecha_compra">Fecha de Compra *</label>
                        <input type="date" id="fecha_compra" name="fecha_compra" required value="<?php echo date('Y-m-d'); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="fecha_vencimiento">Fecha de Vencimiento</label>
                        <input type="date" id="fecha_vencimiento" name="fecha_vencimiento">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="proveedor">Proveedor</label>
                        <input type="text" id="proveedor" name="proveedor" placeholder="Nombre del proveedor">
                    </div>
                    
                    <div class="form-group">
                        <label for="ubicacion">Ubicación/Bodega</label>
                        <input type="text" id="ubicacion" name="ubicacion" placeholder="Bodega principal, almacén, etc.">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="descripcion">Descripción / Notas</label>
                    <textarea id="descripcion" name="descripcion" rows="3" placeholder="Información adicional sobre el insumo"></textarea>
                </div>
                
                <button type="submit" name="agregar" class="btn">➕ Agregar Insumo</button>
            </form>
        </div>
        
        <!-- Filtros -->
        <div style="margin: 3rem 0 2rem 0; background: white; padding: 1.5rem; border-radius: 10px;">
            <h3 style="margin-bottom: 1rem;">🔍 Filtrar Inventario</h3>
            <form method="GET" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label for="categoria">Filtrar por Categoría</label>
                        <select id="categoria" name="categoria" onchange="this.form.submit()">
                            <option value="0">Todas las categorías</option>
                            <?php 
                            $categorias->data_seek(0);
                            while($cat = $categorias->fetch_assoc()): 
                            ?>
                                <option value="<?php echo $cat['id']; ?>" <?php echo $filtro_categoria == $cat['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['nombre']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>
            </form>
        </div>
        
        <!-- Lista de inventario -->
        <h2 style="margin-bottom: 1rem;">📋 Inventario Actual</h2>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Categoría</th>
                        <th>Cantidad</th>
                        <th>Stock Mín.</th>
                        <th>Estado</th>
                        <th>Precio Unit.</th>
                        <th>Vencimiento</th>
                        <?php if ($es_admin): ?><th>Agricultor</th><?php endif; ?>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($item = $inventario->fetch_assoc()): 
                        $estado_stock = '';
                        $badge_class = '';
                        if ($item['cantidad_actual'] == 0) {
                            $estado_stock = '🚨 Agotado';
                            $badge_class = 'badge-danger';
                        } elseif ($item['cantidad_actual'] <= $item['cantidad_minima']) {
                            $estado_stock = '⚠️ Bajo';
                            $badge_class = 'badge-warning';
                        } else {
                            $estado_stock = '✅ Normal';
                            $badge_class = 'badge-success';
                        }
                        
                        $alerta_venc = '';
                        if ($item['dias_vencimiento'] !== null) {
                            if ($item['dias_vencimiento'] < 0) {
                                $alerta_venc = '💀 Vencido';
                            } elseif ($item['dias_vencimiento'] <= 30) {
                                $alerta_venc = "⏰ {$item['dias_vencimiento']} días";
                            }
                        }
                    ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($item['nombre']); ?></strong></td>
                        <td><?php echo htmlspecialchars($item['categoria_nombre']); ?></td>
                        <td>
                            <strong><?php echo $item['cantidad_actual']; ?></strong> <?php echo htmlspecialchars($item['unidad_medida']); ?>
                        </td>
                        <td><?php echo $item['cantidad_minima']; ?> <?php echo htmlspecialchars($item['unidad_medida']); ?></td>
                        <td><span class="badge <?php echo $badge_class; ?>"><?php echo $estado_stock; ?></span></td>
                        <td>$<?php echo number_format($item['precio_unitario'], 0); ?></td>
                        <td>
                            <?php 
                            echo formatearFecha($item['fecha_vencimiento']); 
                            if ($alerta_venc) echo "<br><span class='badge badge-warning'>$alerta_venc</span>";
                            ?>
                        </td>
                        <?php if ($es_admin): ?>
                            <td><?php echo htmlspecialchars($item['usuario_nombre']); ?></td>
                        <?php endif; ?>
                        <td>
                            <button onclick="mostrarMovimiento(<?php echo $item['id']; ?>, '<?php echo htmlspecialchars($item['nombre']); ?>')" class="btn-small">📊 Movimiento</button>
                            <?php if ($es_admin): ?>
                                <a href="?eliminar=<?php echo $item['id']; ?>" class="btn-small delete" onclick="return confirm('¿Eliminar este insumo?')">🗑️</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Modal para registrar movimientos -->
    <div id="modalMovimiento" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:9999; align-items:center; justify-content:center;">
        <div style="background:white; padding:2rem; border-radius:15px; max-width:500px; width:90%;">
            <h3 id="tituloModal" style="color:#27ae60; margin-bottom:1rem;"></h3>
            <form method="POST" action="">
                <input type="hidden" id="insumo_id" name="insumo_id">
                
                <div class="form-group">
                    <label>Tipo de Movimiento</label>
                    <select name="tipo_movimiento" required>
                        <option value="entrada">📥 Entrada (Compra/Reabastecimiento)</option>
                        <option value="salida">📤 Salida (Uso/Consumo)</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Cantidad</label>
                    <input type="number" name="cantidad" step="0.01" min="0.01" required>
                </div>
                
                <div class="form-group">
                    <label>Motivo</label>
                    <textarea name="motivo" rows="3" required placeholder="Ej: Aplicación en cultivo de maíz"></textarea>
                </div>
                
                <button type="submit" name="movimiento" class="btn">✅ Registrar Movimiento</button>
                <button type="button" onclick="cerrarModal()" class="btn btn-secondary" style="margin-top:0.5rem;">❌ Cancelar</button>
            </form>
        </div>
    </div>
    
    <script>
    function mostrarMovimiento(id, nombre) {
        document.getElementById('insumo_id').value = id;
        document.getElementById('tituloModal').textContent = '📊 Registrar Movimiento: ' + nombre;
        document.getElementById('modalMovimiento').style.display = 'flex';
    }
    
    function cerrarModal() {
        document.getElementById('modalMovimiento').style.display = 'none';
    }
    </script>

    <footer>
        <div class="container">
            <p>&copy; 2025 ProspeAgrícola-Lite. Sistema de Control de Inventario Agrícola</p>
        </div>
    </footer>
</body>
</html>
<?php $conn->close(); ?>