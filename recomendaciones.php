<?php
/**
 * Recomendaciones - Guías de uso de insumos agrícolas
 */

require_once 'init.php';

Auth::requireAuth();

$esAdmin = Auth::isAdmin();
$mensaje = '';
$tipoMensaje = '';

// Agregar recomendación (solo admin)
if ($esAdmin && Helper::isPost() && isset($_POST['agregar'])) {
    Security::verifyCsrf();
    
    $data = [
        'categoria_id' => (int)($_POST['categoria_id'] ?? 0),
        'nombre_insumo' => trim($_POST['nombre_insumo'] ?? ''),
        'descripcion' => trim($_POST['descripcion'] ?? ''),
        'uso_recomendado' => trim($_POST['uso_recomendado'] ?? ''),
        'dosis_recomendada' => trim($_POST['dosis_recomendada'] ?? ''),
        'frecuencia_aplicacion' => trim($_POST['frecuencia_aplicacion'] ?? ''),
        'precauciones' => trim($_POST['precauciones'] ?? '')
    ];
    
    if (empty($data['nombre_insumo']) || empty($data['categoria_id'])) {
        $mensaje = 'El nombre y categoría son obligatorios';
        $tipoMensaje = 'error';
    } else {
        try {
            Recomendacion::create($data);
            $mensaje = 'Recomendación agregada exitosamente';
            $tipoMensaje = 'success';
        } catch (Exception $e) {
            $mensaje = 'Error al agregar la recomendación';
            $tipoMensaje = 'error';
        }
    }
}

// Eliminar recomendación (solo admin)
if ($esAdmin && isset($_GET['eliminar'])) {
    $id = (int)$_GET['eliminar'];
    if (Recomendacion::delete($id)) {
        $mensaje = 'Recomendación eliminada';
        $tipoMensaje = 'success';
    }
}

// Buscar
$busqueda = trim($_GET['buscar'] ?? '');
if ($busqueda) {
    $recomendaciones = Recomendacion::search($busqueda);
} else {
    $filtroCategoria = (int)($_GET['categoria'] ?? 0);
    $filtros = $filtroCategoria > 0 ? ['categoria_id' => $filtroCategoria] : [];
    $recomendaciones = Recomendacion::getAll($filtros);
}

$categorias = Categoria::getAll();

$pageTitle = 'Recomendaciones';
include 'views/layout/header.php';
?>

<div class="container">
    <h1 style="color: var(--color-primary); margin-bottom: 0.5rem;">
        💡 Recomendaciones de Insumos
    </h1>
    <p style="color: var(--color-gray-600); margin-bottom: 2rem;">
        Guía profesional sobre el uso adecuado de insumos, dosis recomendadas y buenas prácticas agrícolas.
    </p>
    
    <?php if ($mensaje): ?>
        <div class="alert alert-<?php echo $tipoMensaje; ?> alert-dismissible">
            <?php echo Security::e($mensaje); ?>
            <button type="button" class="close" onclick="this.parentElement.remove()">&times;</button>
        </div>
    <?php endif; ?>
    
    <!-- Formulario para agregar (solo admin) -->
    <?php if ($esAdmin): ?>
    <div class="form-container" style="margin-bottom: 3rem;">
        <h3 style="margin-bottom: 1.5rem;">➕ Agregar Nueva Recomendación</h3>
        <form method="POST" action="">
            <?php echo Security::csrfField(); ?>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="categoria_id">Categoría <span class="required">*</span></label>
                    <select id="categoria_id" name="categoria_id" required>
                        <option value="">Seleccionar...</option>
                        <?php foreach ($categorias as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>">
                                <?php echo Security::e($cat['nombre']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="nombre_insumo">Nombre del Insumo <span class="required">*</span></label>
                    <input type="text" id="nombre_insumo" name="nombre_insumo" required
                           placeholder="Ej: Urea 46%">
                </div>
            </div>
            
            <div class="form-group">
                <label for="descripcion">Descripción</label>
                <textarea id="descripcion" name="descripcion" rows="2"
                          placeholder="Descripción general del insumo..."></textarea>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="uso_recomendado">Uso Recomendado</label>
                    <textarea id="uso_recomendado" name="uso_recomendado" rows="2"
                              placeholder="Cómo y cuándo aplicar..."></textarea>
                </div>
                <div class="form-group">
                    <label for="dosis_recomendada">Dosis Recomendada</label>
                    <input type="text" id="dosis_recomendada" name="dosis_recomendada"
                           placeholder="Ej: 50-100 kg/hectárea">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="frecuencia_aplicacion">Frecuencia de Aplicación</label>
                    <input type="text" id="frecuencia_aplicacion" name="frecuencia_aplicacion"
                           placeholder="Ej: Cada 3-4 semanas">
                </div>
            </div>
            
            <div class="form-group">
                <label for="precauciones">Precauciones y Advertencias</label>
                <textarea id="precauciones" name="precauciones" rows="3"
                          placeholder="Equipos de protección, condiciones climáticas, carencias, etc."></textarea>
            </div>
            
            <button type="submit" name="agregar" class="btn btn-primary">
                💾 Agregar Recomendación
            </button>
        </form>
    </div>
    <?php endif; ?>
    
    <!-- Búsqueda y filtros -->
    <div style="margin-bottom: 2rem; display: flex; gap: 1rem; flex-wrap: wrap; align-items: center;">
        <form method="GET" action="" style="display: flex; gap: 1rem; flex-wrap: wrap; align-items: center; flex: 1;">
            <input type="text" name="buscar" placeholder="Buscar insumo..." 
                   value="<?php echo Security::e($busqueda); ?>"
                   style="padding: 0.5rem 1rem; border: 2px solid var(--color-gray-300); border-radius: var(--border-radius);">
            <button type="submit" class="btn btn-primary btn-sm">🔍 Buscar</button>
            <?php if ($busqueda): ?>
                <a href="recomendaciones.php" class="btn btn-secondary btn-sm">✖️ Limpiar</a>
            <?php endif; ?>
        </form>
        
        <form method="GET" action="" style="display: flex; gap: 1rem; align-items: center;">
            <label>Filtrar por:</label>
            <select name="categoria" onchange="this.form.submit()">
                <option value="0">Todas las categorías</option>
                <?php foreach ($categorias as $cat): ?>
                    <option value="<?php echo $cat['id']; ?>" 
                            <?php echo (int)($_GET['categoria'] ?? 0) === $cat['id'] ? 'selected' : ''; ?>>
                        <?php echo Security::e($cat['nombre']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>
    
    <!-- Lista de Recomendaciones -->
    <div class="servicios-grid">
        <?php if (empty($recomendaciones)): ?>
            <div style="grid-column: 1 / -1; text-align: center; padding: 3rem;">
                <p style="color: var(--color-gray-600);">
                    <?php if ($busqueda): ?>
                        No se encontraron resultados para "<?php echo Security::e($busqueda); ?>"
                    <?php else: ?>
                        No hay recomendaciones registradas.
                    <?php endif; ?>
                </p>
            </div>
        <?php else: ?>
            <?php foreach ($recomendaciones as $rec): ?>
                <div class="servicio-card" style="border-top-color: <?php echo $rec['color'] ?? 'var(--color-primary)'; ?>;">
                    <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 1rem;">
                        <span class="badge badge-info">
                            <?php echo Security::e($rec['categoria_nombre'] ?? 'General'); ?>
                        </span>
                        <?php if ($esAdmin): ?>
                            <a href="?eliminar=<?php echo $rec['id']; ?>&<?php echo CSRF_TOKEN_NAME; ?>=<?php echo Security::generateCsrfToken(); ?>" 
                               class="btn btn-sm btn-danger"
                               onclick="return confirm('¿Eliminar esta recomendación?')">
                                🗑️
                            </a>
                        <?php endif; ?>
                    </div>
                    
                    <h3><?php echo Security::e($rec['nombre_insumo']); ?></h3>
                    
                    <?php if ($rec['descripcion']): ?>
                        <p style="margin-bottom: 1rem; color: var(--color-gray-600);">
                            <?php echo Security::e($rec['descripcion']); ?>
                        </p>
                    <?php endif; ?>
                    
                    <?php if ($rec['uso_recomendado']): ?>
                        <div style="margin-bottom: 1rem; padding: 1rem; background: var(--color-gray-100); border-radius: var(--border-radius);">
                            <strong style="color: var(--color-primary);">📝 Uso Recomendado:</strong><br>
                            <?php echo Security::e($rec['uso_recomendado']); ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($rec['dosis_recomendada']): ?>
                        <p style="margin-bottom: 0.5rem;">
                            <strong>⚖️ Dosis:</strong> 
                            <?php echo Security::e($rec['dosis_recomendada']); ?>
                        </p>
                    <?php endif; ?>
                    
                    <?php if ($rec['frecuencia_aplicacion']): ?>
                        <p style="margin-bottom: 0.5rem;">
                            <strong>🔄 Frecuencia:</strong> 
                            <?php echo Security::e($rec['frecuencia_aplicacion']); ?>
                        </p>
                    <?php endif; ?>
                    
                    <?php if ($rec['precauciones']): ?>
                        <div style="margin-top: 1rem; padding: 1rem; background: #fff3cd; border-radius: var(--border-radius); border-left: 4px solid var(--color-warning);">
                            <strong style="color: var(--color-warning-dark);">⚠️ Precauciones:</strong><br>
                            <?php echo Security::e($rec['precauciones']); ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php include 'views/layout/footer.php'; ?>
