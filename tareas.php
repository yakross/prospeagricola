<?php
/**
 * Tareas - Gestión de tareas y alertas
 */

require_once 'init.php';

Auth::requireAuth();

$usuarioId = Auth::getUserId();
$esAdmin = Auth::isAdmin();
$mensaje = '';
$tipoMensaje = '';

// Generar alertas automáticas
Alertas::generar($usuarioId);

// Procesar formularios
if (Helper::isPost()) {
    Security::verifyCsrf();
    
    // Agregar tarea
    if (isset($_POST['agregar'])) {
        $data = [
            'titulo' => trim($_POST['titulo'] ?? ''),
            'descripcion' => trim($_POST['descripcion'] ?? ''),
            'prioridad' => $_POST['prioridad'] ?? 'media',
            'fecha_inicio' => $_POST['fecha_inicio'] ?? null,
            'fecha_vencimiento' => $_POST['fecha_vencimiento'] ?: null,
            'usuario_asignado' => $esAdmin && !empty($_POST['usuario_asignado']) 
                ? (int)$_POST['usuario_asignado'] 
                : $usuarioId,
            'creado_por' => $usuarioId
        ];
        
        if (empty($data['titulo'])) {
            $mensaje = 'El título de la tarea es obligatorio';
            $tipoMensaje = 'error';
        } else {
            try {
                Tarea::create($data);
                $mensaje = 'Tarea creada exitosamente';
                $tipoMensaje = 'success';
            } catch (Exception $e) {
                $mensaje = 'Error al crear la tarea';
                $tipoMensaje = 'error';
            }
        }
    }
}

// Cambiar estado
if (isset($_GET['estado']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $estado = $_GET['estado'];
    if (Tarea::cambiarEstado($id, $estado)) {
        $mensaje = 'Estado actualizado';
        $tipoMensaje = 'success';
    }
}

// Eliminar tarea
if (isset($_GET['eliminar'])) {
    $id = (int)$_GET['eliminar'];
    if (Tarea::delete($id)) {
        $mensaje = 'Tarea eliminada';
        $tipoMensaje = 'success';
    }
}

// Obtener datos
$filtroEstado = $_GET['estado_filtro'] ?? '';
$filtroTipo = $_GET['tipo_filtro'] ?? '';
$filtroPrioridad = $_GET['prioridad_filtro'] ?? '';

$filtros = [];
if (!$esAdmin) {
    $filtros['usuario_asignado'] = $usuarioId;
}
if ($filtroEstado) $filtros['estado'] = $filtroEstado;
if ($filtroTipo) $filtros['tipo_tarea'] = $filtroTipo;
if ($filtroPrioridad) $filtros['prioridad'] = $filtroPrioridad;

$tareas = Tarea::getAll($filtros);
$stats = Tarea::count($esAdmin ? [] : ['usuario_asignado' => $usuarioId]);
$usuarios = $esAdmin ? User::getAgricultores() : [];

$pageTitle = 'Tareas';
include 'views/layout/header.php';
?>

<div class="container">
    <h1 style="color: var(--color-primary); margin-bottom: 2rem;">
        📋 Gestión de Tareas
    </h1>
    
    <?php if ($mensaje): ?>
        <div class="alert alert-<?php echo $tipoMensaje; ?> alert-dismissible">
            <?php echo Security::e($mensaje); ?>
            <button type="button" class="close" onclick="this.parentElement.remove()">&times;</button>
        </div>
    <?php endif; ?>
    
    <!-- Estadísticas -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 1rem; margin-bottom: 2rem;">
        <div class="card" style="text-align: center; padding: 1.5rem;">
            <h3 style="font-size: 2rem; color: var(--color-primary);"><?php echo $stats['pendientes']; ?></h3>
            <p style="color: var(--color-gray-600);">Pendientes</p>
        </div>
        <div class="card" style="text-align: center; padding: 1.5rem;">
            <h3 style="font-size: 2rem; color: var(--color-warning);"><?php echo $stats['en_proceso']; ?></h3>
            <p style="color: var(--color-gray-600);">En Proceso</p>
        </div>
        <div class="card" style="text-align: center; padding: 1.5rem;">
            <h3 style="font-size: 2rem; color: var(--color-success);"><?php echo $stats['completadas']; ?></h3>
            <p style="color: var(--color-gray-600);">Completadas</p>
        </div>
        <div class="card" style="text-align: center; padding: 1.5rem;">
            <h3 style="font-size: 2rem; color: var(--color-danger);"><?php echo $stats['criticas']; ?></h3>
            <p style="color: var(--color-gray-600);">Críticas</p>
        </div>
    </div>
    
    <!-- Formulario Nueva Tarea -->
    <div class="form-container">
        <h3 style="margin-bottom: 1.5rem;">➕ Nueva Tarea</h3>
        <form method="POST" action="">
            <?php echo Security::csrfField(); ?>
            
            <div class="form-group">
                <label for="titulo">Título <span class="required">*</span></label>
                <input type="text" id="titulo" name="titulo" required 
                       placeholder="Ej: Revisar stock de fertilizantes">
            </div>
            
            <div class="form-group">
                <label for="descripcion">Descripción</label>
                <textarea id="descripcion" name="descripcion" rows="2"
                          placeholder="Detalles de la tarea..."></textarea>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="prioridad">Prioridad</label>
                    <select id="prioridad" name="prioridad">
                        <option value="baja">🟢 Baja</option>
                        <option value="media" selected>🟡 Media</option>
                        <option value="alta">🟠 Alta</option>
                        <option value="critica">🔴 Crítica</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="fecha_inicio">Fecha Inicio</label>
                    <input type="date" id="fecha_inicio" name="fecha_inicio">
                </div>
                
                <div class="form-group">
                    <label for="fecha_vencimiento">Fecha Vencimiento</label>
                    <input type="date" id="fecha_vencimiento" name="fecha_vencimiento">
                </div>
            </div>
            
            <?php if ($esAdmin && !empty($usuarios)): ?>
                <div class="form-group">
                    <label for="usuario_asignado">Asignar a</label>
                    <select id="usuario_asignado" name="usuario_asignado">
                        <option value="">-- Seleccionar agricultor --</option>
                        <?php foreach ($usuarios as $u): ?>
                            <option value="<?php echo $u['id']; ?>">
                                <?php echo Security::e($u['nombre']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
            
            <button type="submit" name="agregar" class="btn btn-primary">
                💾 Crear Tarea
            </button>
        </form>
    </div>
    
    <!-- Filtros -->
    <div style="margin: 2rem 0; display: flex; gap: 1rem; flex-wrap: wrap; align-items: center;">
        <form method="GET" action="" style="display: flex; gap: 1rem; flex-wrap: wrap; align-items: center;">
            <label>Filtrar:</label>
            <select name="estado_filtro" onchange="this.form.submit()">
                <option value="">Todos los estados</option>
                <option value="pendiente" <?php echo $filtroEstado === 'pendiente' ? 'selected' : ''; ?>>⏳ Pendiente</option>
                <option value="en_proceso" <?php echo $filtroEstado === 'en_proceso' ? 'selected' : ''; ?>>🔧 En Proceso</option>
                <option value="completada" <?php echo $filtroEstado === 'completada' ? 'selected' : ''; ?>>✅ Completada</option>
            </select>
            <select name="prioridad_filtro" onchange="this.form.submit()">
                <option value="">Todas las prioridades</option>
                <option value="critica" <?php echo $filtroPrioridad === 'critica' ? 'selected' : ''; ?>>🔴 Crítica</option>
                <option value="alta" <?php echo $filtroPrioridad === 'alta' ? 'selected' : ''; ?>>🟠 Alta</option>
            </select>
        </form>
    </div>
    
    <!-- Tabla de Tareas -->
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Prioridad</th>
                    <th>Tarea</th>
                    <th>Tipo</th>
                    <th>Insumo</th>
                    <th>Estado</th>
                    <th>Vencimiento</th>
                    <?php if ($esAdmin): ?>
                        <th>Asignado a</th>
                    <?php endif; ?>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($tareas)): ?>
                    <tr>
                        <td colspan="<?php echo $esAdmin ? 8 : 7; ?>" style="text-align: center; padding: 3rem;">
                            <p style="color: var(--color-gray-600);">
                                No hay tareas pendientes. ¡Excelente! 🎉
                            </p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($tareas as $tarea): 
                        $colorPrioridad = Helper::getPriorityColor($tarea['prioridad']);
                        $classPrioridad = Helper::getPriorityClass($tarea['prioridad']);
                        $tipoTexto = Helper::translateTaskType($tarea['tipo_tarea']);
                    ?>
                        <tr>
                            <td>
                                <span class="badge <?php echo $classPrioridad; ?>">
                                    <?php echo strtoupper($tarea['prioridad']); ?>
                                </span>
                            </td>
                            <td>
                                <strong><?php echo Security::e($tarea['titulo']); ?></strong>
                                <?php if ($tarea['descripcion']): ?>
                                    <br><small style="color: var(--color-gray-600);">
                                        <?php echo Security::e(Helper::truncate($tarea['descripcion'], 40)); ?>
                                    </small>
                                <?php endif; ?>
                            </td>
                            <td><?php echo $tipoTexto; ?></td>
                            <td>
                                <?php if ($tarea['insumo_nombre']): ?>
                                    <span style="color: var(--color-primary);">
                                        📦 <?php echo Security::e($tarea['insumo_nombre']); ?>
                                    </span>
                                <?php else: ?>
                                    <span style="color: var(--color-gray-500);">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($tarea['estado'] === 'pendiente'): ?>
                                    <span style="color: var(--color-gray-600);">⏳ Pendiente</span>
                                <?php elseif ($tarea['estado'] === 'en_proceso'): ?>
                                    <span style="color: var(--color-warning);">🔧 En Proceso</span>
                                <?php elseif ($tarea['estado'] === 'completada'): ?>
                                    <span style="color: var(--color-success);">✅ Completada</span>
                                <?php else: ?>
                                    <span style="color: var(--color-gray-500);">❌ Cancelada</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($tarea['fecha_vencimiento']): ?>
                                    <?php 
                                    $dias = Helper::daysUntil($tarea['fecha_vencimiento']);
                                    if ($dias !== null && $dias < 0): 
                                    ?>
                                        <span style="color: var(--color-danger);">
                                            Venció hace <?php echo abs($dias); ?> días
                                        </span>
                                    <?php elseif ($dias !== null && $dias <= 3): ?>
                                        <span style="color: var(--color-warning);">
                                            Vence en <?php echo $dias; ?> días
                                        </span>
                                    <?php else: ?>
                                        <?php echo Helper::formatDate($tarea['fecha_vencimiento']); ?>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span style="color: var(--color-gray-500);">Sin fecha</span>
                                <?php endif; ?>
                            </td>
                            <?php if ($esAdmin): ?>
                                <td><?php echo Security::e($tarea['usuario_nombre'] ?? 'N/A'); ?></td>
                            <?php endif; ?>
                            <td>
                                <?php if ($tarea['estado'] !== 'completada'): ?>
                                    <a href="?estado=completada&id=<?php echo $tarea['id']; ?>&<?php echo CSRF_TOKEN_NAME; ?>=<?php echo Security::generateCsrfToken(); ?>" 
                                       class="btn btn-sm btn-success" style="margin-bottom: 0.25rem;"
                                       title="Marcar como completada">
                                        ✅
                                    </a>
                                <?php endif; ?>
                                <?php if ($tarea['estado'] === 'pendiente'): ?>
                                    <a href="?estado=en_proceso&id=<?php echo $tarea['id']; ?>&<?php echo CSRF_TOKEN_NAME; ?>=<?php echo Security::generateCsrfToken(); ?>" 
                                       class="btn btn-sm btn-warning" style="margin-bottom: 0.25rem;"
                                       title="Iniciar tarea">
                                        🔧
                                    </a>
                                <?php endif; ?>
                                <a href="?eliminar=<?php echo $tarea['id']; ?>&<?php echo CSRF_TOKEN_NAME; ?>=<?php echo Security::generateCsrfToken(); ?>" 
                                   class="btn btn-sm btn-danger"
                                   onclick="return confirm('¿Eliminar esta tarea?')"
                                   title="Eliminar">
                                    🗑️
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'views/layout/footer.php'; ?>
