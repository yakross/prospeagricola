<?php
/**
 * Inventario - Gestión de insumos agrícolas
 */

require_once 'init.php';

// Verificar autenticación
Auth::requireAuth();

$usuarioId = Auth::getUserId();
$esAdmin = Auth::isAdmin();
$mensaje = '';
$tipoMensaje = '';

// Procesar formularios
if (Helper::isPost()) {
    Security::verifyCsrf();
    
    // Agregar insumo
    if (isset($_POST['agregar'])) {
        $data = [
            'nombre' => trim($_POST['nombre'] ?? ''),
            'categoria_id' => (int)($_POST['categoria_id'] ?? 0),
            'cantidad_actual' => (float)($_POST['cantidad_actual'] ?? 0),
            'unidad_medida' => trim($_POST['unidad_medida'] ?? 'kg'),
            'cantidad_minima' => (float)($_POST['cantidad_minima'] ?? 0),
            'precio_unitario' => (float)($_POST['precio_unitario'] ?? 0),
            'fecha_compra' => $_POST['fecha_compra'] ?? null,
            'fecha_vencimiento' => $_POST['fecha_vencimiento'] ?: null,
            'proveedor' => trim($_POST['proveedor'] ?? ''),
            'ubicacion' => trim($_POST['ubicacion'] ?? ''),
            'descripcion' => trim($_POST['descripcion'] ?? ''),
            'usuario_id' => $usuarioId
        ];
        
        if (empty($data['nombre'])) {
            $mensaje = 'El nombre del insumo es obligatorio';
            $tipoMensaje = 'error';
        } else {
            try {
                $insumoId = Insumo::create($data);
                Alertas::generar($usuarioId);
                $mensaje = 'Insumo agregado exitosamente';
                $tipoMensaje = 'success';
            } catch (Exception $e) {
                $mensaje = 'Error al agregar el insumo';
                $tipoMensaje = 'error';
            }
        }
    }
    
    // Registrar movimiento
    if (isset($_POST['movimiento'])) {
        $insumoId = (int)($_POST['insumo_id'] ?? 0);
        $tipo = $_POST['tipo_movimiento'] ?? '';
        $cantidad = (float)($_POST['cantidad'] ?? 0);
        $motivo = trim($_POST['motivo'] ?? '');
        
        $result = Insumo::procesarMovimiento($insumoId, $tipo, $cantidad, $motivo, $usuarioId);
        
        if ($result['success']) {
            Alertas::generar($usuarioId);
            $mensaje = 'Movimiento registrado correctamente';
            $tipoMensaje = 'success';
        } else {
            $mensaje = $result['message'];
            $tipoMensaje = 'error';
        }
    }
}

// Eliminar insumo (solo admin)
if (isset($_GET['eliminar']) && $esAdmin) {
    $id = (int)$_GET['eliminar'];
    if (Insumo::delete($id)) {
        $mensaje = 'Insumo eliminado';
        $tipoMensaje = 'success';
    }
}

// Obtener datos
$filtroCategoria = (int)($_GET['categoria'] ?? 0);
$filtros = $esAdmin ? [] : ['usuario_id' => $usuarioId];
if ($filtroCategoria > 0) {
    $filtros['categoria_id'] = $filtroCategoria;
}

$inventario = Insumo::getAll($filtros);
$categorias = Categoria::getAll();
$movimientos = Insumo::getMovimientos(0, 10);

$pageTitle = 'Inventario';
include 'views/layout/header.php';
?>

<div class="container">
    <h1 style="color: var(--color-primary); margin-bottom: 2rem;">
        📦 Gestión de Inventario
    </h1>
    
    <?php if ($mensaje): ?>
        <div class="alert alert-<?php echo $tipoMensaje; ?> alert-dismissible">
            <?php echo Security::e($mensaje); ?>
            <button type="button" class="close" onclick="this.parentElement.remove()">&times;</button>
        </div>
    <?php endif; ?>
    
    <!-- Formulario Agregar Insumo -->
    <div class="form-container">
        <h3 style="margin-bottom: 1.5rem;">➕ Agregar Nuevo Insumo</h3>
        <form method="POST" action="">
            <?php echo Security::csrfField(); ?>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="nombre">Nombre del Insumo <span class="required">*</span></label>
                    <input type="text" id="nombre" name="nombre" required 
                           placeholder="Ej: Urea 46%">
                </div>
                <div class="form-group">
                    <label for="categoria_id">Categoría</label>
                    <select id="categoria_id" name="categoria_id">
                        <option value="">Seleccionar...</option>
                        <?php foreach ($categorias as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>">
                                <?php echo Security::e($cat['nombre']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="cantidad_actual">Cantidad Actual</label>
                    <input type="number" id="cantidad_actual" name="cantidad_actual" 
                           step="0.01" min="0" value="0">
                </div>
                <div class="form-group">
                    <label for="unidad_medida">Unidad de Medida</label>
                    <select id="unidad_medida" name="unidad_medida">
                        <option value="kg">Kilogramos (kg)</option>
                        <option value="g">Gramos (g)</option>
                        <option value="l">Litros (L)</option>
                        <option value="ml">Mililitros (ml)</option>
                        <option value="unidades">Unidades</option>
                        <option value="sacos">Sacos</option>
                        <option value="cajas">Cajas</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="cantidad_minima">Cantidad Mínima (alerta)</label>
                    <input type="number" id="cantidad_minima" name="cantidad_minima" 
                           step="0.01" min="0" value="10">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="precio_unitario">Precio Unitario ($)</label>
                    <input type="number" id="precio_unitario" name="precio_unitario" 
                           step="0.01" min="0" placeholder="0.00">
                </div>
                <div class="form-group">
                    <label for="fecha_compra">Fecha de Compra</label>
                    <input type="date" id="fecha_compra" name="fecha_compra">
                </div>
                <div class="form-group">
                    <label for="fecha_vencimiento">Fecha de Vencimiento</label>
                    <input type="date" id="fecha_vencimiento" name="fecha_vencimiento">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="proveedor">Proveedor</label>
                    <input type="text" id="proveedor" name="proveedor" 
                           placeholder="Nombre del proveedor">
                </div>
                <div class="form-group">
                    <label for="ubicacion">Ubicación en Bodega</label>
                    <input type="text" id="ubicacion" name="ubicacion" 
                           placeholder="Estante A-3">
                </div>
            </div>
            
            <div class="form-group">
                <label for="descripcion">Descripción</label>
                <textarea id="descripcion" name="descripcion" rows="2"
                          placeholder="Detalles adicionales..."></textarea>
            </div>
            
            <button type="submit" name="agregar" class="btn btn-primary">
                💾 Guardar Insumo
            </button>
        </form>
    </div>
    
    <!-- Filtros -->
    <div style="margin-bottom: 2rem; display: flex; gap: 1rem; align-items: center; flex-wrap: wrap;">
        <form method="GET" action="" style="display: flex; gap: 1rem; align-items: center;">
            <label>Filtrar por categoría:</label>
            <select name="categoria" onchange="this.form.submit()">
                <option value="0">Todas las categorías</option>
                <?php foreach ($categorias as $cat): ?>
                    <option value="<?php echo $cat['id']; ?>" 
                            <?php echo $filtroCategoria == $cat['id'] ? 'selected' : ''; ?>>
                        <?php echo Security::e($cat['nombre']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
        
        <span style="color: var(--color-gray-600);">
            Total: <strong><?php echo count($inventario); ?></strong> insumos
        </span>
    </div>
    
    <!-- Tabla de Inventario -->
    <div class="table-container" style="margin-bottom: 3rem;">
        <table>
            <thead>
                <tr>
                    <th>Insumo</th>
                    <th>Categoría</th>
                    <th>Stock</th>
                    <th>Mínimo</th>
                    <th>Estado</th>
                    <th>Vencimiento</th>
                    <?php if ($esAdmin): ?>
                        <th>Usuario</th>
                    <?php endif; ?>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($inventario)): ?>
                    <tr>
                        <td colspan="<?php echo $esAdmin ? 8 : 7; ?>" style="text-align: center; padding: 3rem;">
                            <p style="color: var(--color-gray-600);">
                                No hay insumos registrados. ¡Agrega tu primer insumo!
                            </p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($inventario as $item): 
                        $stockBajo = $item['cantidad_actual'] <= $item['cantidad_minima'] && $item['cantidad_actual'] > 0;
                        $agotado = $item['cantidad_actual'] == 0;
                        $proximoVencer = $item['dias_vencimiento'] !== null && $item['dias_vencimiento'] <= 30 && $item['dias_vencimiento'] > 0;
                        $vencido = $item['dias_vencimiento'] !== null && $item['dias_vencimiento'] < 0;
                    ?>
                        <tr>
                            <td>
                                <strong><?php echo Security::e($item['nombre']); ?></strong>
                                <?php if ($item['descripcion']): ?>
                                    <br><small style="color: var(--color-gray-600);">
                                        <?php echo Security::e(Helper::truncate($item['descripcion'], 30)); ?>
                                    </small>
                                <?php endif; ?>
                            </td>
                            <td><?php echo Security::e($item['categoria_nombre'] ?? 'Sin categoría'); ?></td>
                            <td>
                                <?php echo Helper::formatNumber($item['cantidad_actual']); ?>
                                <?php echo Security::e($item['unidad_medida']); ?>
                            </td>
                            <td>
                                <?php echo Helper::formatNumber($item['cantidad_minima']); ?>
                                <?php echo Security::e($item['unidad_medida']); ?>
                            </td>
                            <td>
                                <?php if ($vencido): ?>
                                    <span class="badge badge-danger">VENCIDO</span>
                                <?php elseif ($agotado): ?>
                                    <span class="badge badge-danger">AGOTADO</span>
                                <?php elseif ($stockBajo): ?>
                                    <span class="badge badge-warning">STOCK BAJO</span>
                                <?php elseif ($proximoVencer): ?>
                                    <span class="badge badge-warning">VENCE EN <?php echo $item['dias_vencimiento']; ?> DÍAS</span>
                                <?php else: ?>
                                    <span class="badge badge-success">OK</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($item['fecha_vencimiento']): ?>
                                    <?php echo Helper::formatDate($item['fecha_vencimiento']); ?>
                                <?php else: ?>
                                    <span style="color: var(--color-gray-500);">-</span>
                                <?php endif; ?>
                            </td>
                            <?php if ($esAdmin): ?>
                                <td><?php echo Security::e($item['usuario_nombre'] ?? 'N/A'); ?></td>
                            <?php endif; ?>
                            <td>
                                <button onclick="mostrarMovimiento(<?php echo $item['id']; ?>, '<?php echo Security::e($item['nombre']); ?>')" 
                                        class="btn btn-sm btn-primary" style="margin-bottom: 0.25rem;">
                                    📦 Movimiento
                                </button>
                                <?php if ($esAdmin): ?>
                                    <a href="?eliminar=<?php echo $item['id']; ?>&<?php echo CSRF_TOKEN_NAME; ?>=<?php echo Security::generateCsrfToken(); ?>" 
                                       class="btn btn-sm btn-danger"
                                       onclick="return confirm('¿Eliminar este insumo?')"
                                       style="margin-bottom: 0.25rem;">
                                        🗑️
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Modal Movimiento -->
    <div id="modalMovimiento" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 2000; align-items: center; justify-content: center;">
        <div style="background: white; padding: 2rem; border-radius: 12px; max-width: 500px; width: 90%; box-shadow: var(--shadow-xl);">
            <h3 style="margin-bottom: 1.5rem;">📦 Registrar Movimiento</h3>
            <p id="nombreInsumoModal" style="color: var(--color-gray-600); margin-bottom: 1rem;"></p>
            
            <form method="POST" action="">
                <?php echo Security::csrfField(); ?>
                <input type="hidden" id="insumoIdModal" name="insumo_id">
                
                <div class="form-group">
                    <label>Tipo de Movimiento</label>
                    <div style="display: flex; gap: 1rem;">
                        <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                            <input type="radio" name="tipo_movimiento" value="entrada" checked>
                            <span>📥 Entrada</span>
                        </label>
                        <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                            <input type="radio" name="tipo_movimiento" value="salida">
                            <span>📤 Salida</span>
                        </label>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="cantidadMov">Cantidad</label>
                    <input type="number" id="cantidadMov" name="cantidad" step="0.01" min="0.01" required>
                </div>
                
                <div class="form-group">
                    <label for="motivoMov">Motivo</label>
                    <input type="text" id="motivoMov" name="motivo" 
                           placeholder="Ej: Compra, Venta, Uso en cultivo..." required>
                </div>
                
                <div style="display: flex; gap: 1rem; justify-content: flex-end;">
                    <button type="button" onclick="cerrarModal()" class="btn btn-secondary">
                        Cancelar
                    </button>
                    <button type="submit" name="movimiento" class="btn btn-primary">
                        Guardar Movimiento
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Movimientos Recientes -->
    <?php if (!empty($movimientos)): ?>
    <div class="form-container">
        <h3 style="margin-bottom: 1.5rem;">🔄 Movimientos Recientes</h3>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Insumo</th>
                        <th>Tipo</th>
                        <th>Cantidad</th>
                        <th>Motivo</th>
                        <th>Usuario</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($movimientos as $mov): ?>
                        <tr>
                            <td><?php echo Helper::formatDateTime($mov['fecha_movimiento']); ?></td>
                            <td><?php echo Security::e($mov['insumo_nombre'] ?? 'N/A'); ?></td>
                            <td>
                                <?php if ($mov['tipo_movimiento'] === 'entrada'): ?>
                                    <span style="color: var(--color-success);">📥 Entrada</span>
                                <?php else: ?>
                                    <span style="color: var(--color-danger);">📤 Salida</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo Helper::formatNumber($mov['cantidad']); ?></td>
                            <td><?php echo Security::e($mov['motivo']); ?></td>
                            <td><?php echo Security::e($mov['usuario_nombre'] ?? 'N/A'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
function mostrarMovimiento(id, nombre) {
    document.getElementById('insumoIdModal').value = id;
    document.getElementById('nombreInsumoModal').textContent = 'Insumo: ' + nombre;
    document.getElementById('modalMovimiento').style.display = 'flex';
}

function cerrarModal() {
    document.getElementById('modalMovimiento').style.display = 'none';
}

// Cerrar modal al hacer clic fuera
document.getElementById('modalMovimiento').addEventListener('click', function(e) {
    if (e.target === this) {
        cerrarModal();
    }
});

// Cerrar con Escape
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        cerrarModal();
    }
});
</script>

<?php include 'views/layout/footer.php'; ?>
