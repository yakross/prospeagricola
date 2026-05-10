<?php
require_once 'config.php';
requireLogin();

$conn = getDBConnection();
$es_admin = isAdmin();
$mensaje = '';

// Agregar recomendación (solo admin)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['agregar']) && $es_admin) {
    $categoria_id = intval($_POST['categoria_id']);
    $nombre = $conn->real_escape_string($_POST['nombre_insumo']);
    $descripcion = $conn->real_escape_string($_POST['descripcion']);
    $uso = $conn->real_escape_string($_POST['uso_recomendado']);
    $dosis = $conn->real_escape_string($_POST['dosis_recomendada']);
    $frecuencia = $conn->real_escape_string($_POST['frecuencia_aplicacion']);
    $precauciones = $conn->real_escape_string($_POST['precauciones']);
    
    $sql = "INSERT INTO recomendaciones (categoria_id, nombre_insumo, descripcion, uso_recomendado, 
            dosis_recomendada, frecuencia_aplicacion, precauciones) 
            VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("issssss", $categoria_id, $nombre, $descripcion, $uso, $dosis, $frecuencia, $precauciones);
    
    if ($stmt->execute()) {
        $mensaje = '<div class="alert alert-success">✅ Recomendación agregada exitosamente</div>';
    }
}

// Eliminar recomendación (solo admin)
if (isset($_GET['eliminar']) && $es_admin) {
    $id = intval($_GET['eliminar']);
    $conn->query("DELETE FROM recomendaciones WHERE id = $id");
    $mensaje = '<div class="alert alert-success">✅ Recomendación eliminada</div>';
}

// Obtener categorías
$categorias = $conn->query("SELECT * FROM categorias_insumos ORDER BY nombre");

// Filtro por categoría
$filtro_categoria = isset($_GET['categoria']) ? intval($_GET['categoria']) : 0;
$filtro_sql = $filtro_categoria > 0 ? " AND r.categoria_id = $filtro_categoria" : "";

// Obtener recomendaciones
$recomendaciones = $conn->query("
    SELECT r.*, c.nombre as categoria_nombre
    FROM recomendaciones r
    LEFT JOIN categorias_insumos c ON r.categoria_id = c.id
    WHERE r.activo = 1
    $filtro_sql
    ORDER BY c.nombre, r.nombre_insumo
");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recomendaciones - ProspeAgrícola</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="logo">
                <img src="logo.png" alt="ProspeAgrícola" class="logo-img">
                <span>ProspeAgrícola-Lite</span>
            </div>
            <ul class="nav-menu">
                <li><a href="index.php">Inicio</a></li>
                <li><a href="mision.html">Misión</a></li>
                <li><a href="vision.html">Visión</a></li>
                <li><a href="inventario.php">📦 Inventario</a></li>
                <li><a href="recomendaciones.php" class="active">💡 Recomendaciones</a></li>
                <li><a href="tareas.php">📋 Tareas</a></li>
                <?php if ($es_admin): ?>
                    <li><a href="admin.php">👨‍💼 Admin</a></li>
                <?php endif; ?>
                <li><a href="logout.php" class="btn-logout">Cerrar Sesión</a></li>
            </ul>
        </div>
    </nav>

    <div class="container" style="margin-top: 2rem;">
        <h1 style="color: #27ae60; margin-bottom: 1rem;">💡 Recomendaciones de Insumos Agrícolas</h1>
        <p style="color: #666; margin-bottom: 2rem;">Guía profesional sobre el uso adecuado de insumos, dosis recomendadas y buenas prácticas agrícolas.</p>
        
        <?php echo $mensaje; ?>
        
        <?php if ($es_admin): ?>
        <!-- Formulario para agregar recomendaciones (solo admin) -->
        <div class="form-container">
            <h2>➕ Agregar Nueva Recomendación</h2>
            <form method="POST" action="">
                <div class="form-row">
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
                    
                    <div class="form-group">
                        <label for="nombre_insumo">Nombre del Insumo *</label>
                        <input type="text" id="nombre_insumo" name="nombre_insumo" required placeholder="Ej: Urea 46%">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="descripcion">Descripción del Insumo *</label>
                    <textarea id="descripcion" name="descripcion" rows="2" required placeholder="Breve descripción del insumo"></textarea>
                </div>
                
                <div class="form-group">
                    <label for="uso_recomendado">Uso Recomendado *</label>
                    <textarea id="uso_recomendado" name="uso_recomendado" rows="3" required placeholder="¿Para qué se recomienda usar este insumo?"></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="dosis_recomendada">Dosis Recomendada *</label>
                        <input type="text" id="dosis_recomendada" name="dosis_recomendada" required placeholder="Ej: 50-100 kg/hectárea">
                    </div>
                    
                    <div class="form-group">
                        <label for="frecuencia_aplicacion">Frecuencia de Aplicación *</label>
                        <input type="text" id="frecuencia_aplicacion" name="frecuencia_aplicacion" required placeholder="Ej: Cada 30 días">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="precauciones">Precauciones y Advertencias *</label>
                    <textarea id="precauciones" name="precauciones" rows="3" required placeholder="Medidas de seguridad y precauciones"></textarea>
                </div>
                
                <button type="submit" name="agregar" class="btn">➕ Agregar Recomendación</button>
            </form>
        </div>
        <?php endif; ?>
        
        <!-- Filtros -->
        <div style="margin: 3rem 0 2rem 0; background: white; padding: 1.5rem; border-radius: 10px;">
            <h3 style="margin-bottom: 1rem;">🔍 Filtrar Recomendaciones</h3>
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
        
        <!-- Lista de recomendaciones -->
        <h2 style="margin-bottom: 1.5rem;">📚 Guía de Recomendaciones</h2>
        
        <?php if ($recomendaciones->num_rows > 0): ?>
            <?php while($rec = $recomendaciones->fetch_assoc()): ?>
            <div class="recomendacion-card">
                <div style="display: flex; justify-content: space-between; align-items: start;">
                    <div>
                        <span class="badge badge-info"><?php echo htmlspecialchars($rec['categoria_nombre']); ?></span>
                        <h3 style="margin: 0.5rem 0;"><?php echo htmlspecialchars($rec['nombre_insumo']); ?></h3>
                        <p style="color: #666; margin-bottom: 1rem;"><?php echo htmlspecialchars($rec['descripcion']); ?></p>
                    </div>
                    <?php if ($es_admin): ?>
                    <a href="?eliminar=<?php echo $rec['id']; ?>" class="btn-small delete" onclick="return confirm('¿Eliminar esta recomendación?')">🗑️</a>
                    <?php endif; ?>
                </div>
                
                <div class="recomendacion-info">
                    <div class="info-item">
                        <strong>🎯 Uso Recomendado</strong>
                        <p><?php echo nl2br(htmlspecialchars($rec['uso_recomendado'])); ?></p>
                    </div>
                    
                    <div class="info-item">
                        <strong>💊 Dosis Recomendada</strong>
                        <p><?php echo htmlspecialchars($rec['dosis_recomendada']); ?></p>
                    </div>
                    
                    <div class="info-item">
                        <strong>📅 Frecuencia de Aplicación</strong>
                        <p><?php echo htmlspecialchars($rec['frecuencia_aplicacion']); ?></p>
                    </div>
                </div>
                
                <div style="margin-top: 1rem; padding: 1rem; background: #fff3cd; border-radius: 5px; border-left: 4px solid #ffc107;">
                    <strong style="color: #856404;">⚠️ Precauciones:</strong>
                    <p style="margin: 0.5rem 0 0 0; color: #856404;"><?php echo nl2br(htmlspecialchars($rec['precauciones'])); ?></p>
                </div>
            </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="alert alert-info">
                ℹ️ No hay recomendaciones disponibles para esta categoría. 
                <?php if ($es_admin): ?>
                Puedes agregar nuevas recomendaciones usando el formulario anterior.
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <footer>
        <div class="container">
            <p>&copy; 2025 ProspeAgrícola-Lite. Recomendaciones basadas en buenas prácticas agrícolas</p>
        </div>
    </footer>
</body>
</html>
<?php $conn->close(); ?>