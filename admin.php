<?php
/**
 * Panel de Administración
 */

require_once 'init.php';

Auth::requireAdmin();

$mensaje = '';
$tipoMensaje = '';

// Cambiar rol de usuario
if (Helper::isPost() && isset($_POST['cambiar_rol'])) {
    Security::verifyCsrf();
    $usuarioId = (int)$_POST['usuario_id'];
    $nuevoRol = $_POST['nuevo_rol'] ?? '';
    
    if (User::changeRole($usuarioId, $nuevoRol)) {
        $mensaje = 'Rol actualizado correctamente';
        $tipoMensaje = 'success';
    } else {
        $mensaje = 'Error al cambiar el rol';
        $tipoMensaje = 'error';
    }
}

// Eliminar usuario
if (isset($_GET['eliminar_usuario'])) {
    $id = (int)$_GET['eliminar_usuario'];
    if ($id !== Auth::getUserId()) {
        if (User::delete($id)) {
            $mensaje = 'Usuario eliminado';
            $tipoMensaje = 'success';
        }
    } else {
        $mensaje = 'No puedes eliminar tu propia cuenta';
        $tipoMensaje = 'error';
    }
}

// Estadísticas
$statsUsuarios = User::count('agricultor');
$statsInsumos = Insumo::count();
$statsTareas = Tarea::count();
$statsRecomendaciones = Recomendacion::count();

// Datos
$usuarios = User::getAll();
$insumosCriticos = Insumo::getAll(['estado' => 'agotado']);
if (empty($insumosCriticos)) {
    $insumosCriticos = Insumo::getAll(['estado' => 'stock_bajo']);
}
$movimientos = Insumo::getMovimientos(0, 15);

$pageTitle = 'Panel de Administración';
include 'views/layout/header.php';
?>

<div class="container">
    <h1 style="color: var(--color-danger); margin-bottom: 0.5rem;">
        👨‍💼 Panel de Administración
        <span class="badge badge-danger">ADMIN</span>
    </h1>
    <p style="color: var(--color-gray-600); margin-bottom: 2rem;">
        Vista general del sistema y gestión de usuarios
    </p>
    
    <?php if ($mensaje): ?>
        <div class="alert alert-<?php echo $tipoMensaje; ?> alert-dismissible">
            <?php echo Security::e($mensaje); ?>
            <button type="button" class="close" onclick="this.parentElement.remove()">&times;</button>
        </div>
    <?php endif; ?>
    
    <!-- Estadísticas Generales -->
    <h3 style="margin-bottom: 1.5rem; color: var(--color-gray-800);">📊 Estadísticas del Sistema</h3>
    <div class="dashboard-stats" style="margin-bottom: 3rem;">
        <div class="stat-card info">
            <div class="stat-icon" style="background: var(--color-info-light); color: var(--color-info-dark);">👥</div>
            <div class="stat-info">
                <h3><?php echo $statsUsuarios; ?></h3>
                <p>Agricultores</p>
            </div>
        </div>
        <div class="stat-card success">
            <div class="stat-icon" style="background: var(--color-success-light); color: var(--color-success-dark);">📦</div>
            <div class="stat-info">
                <h3><?php echo $statsInsumos; ?></h3>
                <p>Total Insumos</p>
            </div>
        </div>
        <div class="stat-card warning">
            <div class="stat-icon" style="background: var(--color-warning-light); color: var(--color-warning-dark);">📋</div>
            <div class="stat-info">
                <h3><?php echo $statsTareas['total']; ?></h3>
                <p>Total Tareas</p>
            </div>
        </div>
        <div class="stat-card info">
            <div class="stat-icon" style="background: var(--color-info-light); color: var(--color-info-dark);">💡</div>
            <div class="stat-info">
                <h3><?php echo $statsRecomendaciones; ?></h3>
                <p>Recomendaciones</p>
            </div>
        </div>
    </div>
    
    <!-- Insumos Críticos -->
    <div class="form-container" style="margin-bottom: 3rem;">
        <h3 style="color: var(--color-danger); margin-bottom: 1.5rem;">
            🚨 Insumos Críticos
        </h3>
        <?php if (empty($insumosCriticos)): ?>
            <p style="color: var(--color-gray-600);">
                No hay insumos en estado crítico. ¡Todo está bien! ✅
            </p>
        <?php else: ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Insumo</th>
                            <th>Usuario</th>
                            <th>Stock Actual</th>
                            <th>Mínimo</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_slice($insumosCriticos, 0, 10) as $item): ?>
                            <tr>
                                <td><?php echo Security::e($item['nombre']); ?></td>
                                <td><?php echo Security::e($item['usuario_nombre'] ?? 'N/A'); ?></td>
                                <td>
                                    <?php echo Helper::formatNumber($item['cantidad_actual']); ?>
                                    <?php echo Security::e($item['unidad_medida']); ?>
                                </td>
                                <td>
                                    <?php echo Helper::formatNumber($item['cantidad_minima']); ?>
                                    <?php echo Security::e($item['unidad_medida']); ?>
                                </td>
                                <td>
                                    <?php if ($item['cantidad_actual'] == 0): ?>
                                        <span class="badge badge-danger">AGOTADO</span>
                                    <?php else: ?>
                                        <span class="badge badge-warning">STOCK BAJO</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Gestión de Usuarios -->
    <div class="form-container" style="margin-bottom: 3rem;">
        <h3 style="margin-bottom: 1.5rem;">👥 Gestión de Usuarios</h3>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Usuario</th>
                        <th>Email</th>
                        <th>Rol</th>
                        <th>Registro</th>
                        <th>Última Conexión</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($usuarios as $u): ?>
                        <tr>
                            <td>
                                <strong><?php echo Security::e($u['nombre']); ?></strong>
                            </td>
                            <td><?php echo Security::e($u['email']); ?></td>
                            <td>
                                <?php if ($u['rol'] === 'administrador'): ?>
                                    <span class="badge badge-danger">ADMIN</span>
                                <?php else: ?>
                                    <span class="badge badge-success">AGRICULTOR</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo Helper::formatDate($u['fecha_registro']); ?></td>
                            <td>
                                <?php if ($u['ultima_conexion']): ?>
                                    <?php echo Helper::formatDateTime($u['ultima_conexion']); ?>
                                <?php else: ?>
                                    <span style="color: var(--color-gray-500);">Nunca</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($u['id'] !== Auth::getUserId() && $u['rol'] !== 'administrador'): ?>
                                    <form method="POST" action="" style="display: inline;">
                                        <?php echo Security::csrfField(); ?>
                                        <input type="hidden" name="usuario_id" value="<?php echo $u['id']; ?>">
                                        <input type="hidden" name="nuevo_rol" value="administrador">
                                        <button type="submit" name="cambiar_rol" class="btn btn-sm btn-primary"
                                                onclick="return confirm('¿Convertir en administrador?')">
                                            ⬆️ Admin
                                        </button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($u['id'] !== Auth::getUserId()): ?>
                                    <a href="?eliminar_usuario=<?php echo $u['id']; ?>&<?php echo CSRF_TOKEN_NAME; ?>=<?php echo Security::generateCsrfToken(); ?>" 
                                       class="btn btn-sm btn-danger"
                                       onclick="return confirm('¿Eliminar este usuario permanentemente?')">
                                        🗑️
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Movimientos Recientes -->
    <div class="form-container">
        <h3 style="margin-bottom: 1.5rem;">🔄 Movimientos Recientes del Sistema</h3>
        <?php if (empty($movimientos)): ?>
            <p style="color: var(--color-gray-600);">No hay movimientos registrados.</p>
        <?php else: ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Insumo</th>
                            <th>Tipo</th>
                            <th>Cantidad</th>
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
                                <td><?php echo Security::e($mov['usuario_nombre'] ?? 'N/A'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'views/layout/footer.php'; ?>
