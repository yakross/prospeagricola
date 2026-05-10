<?php
/**
 * Perfil de Usuario
 */

require_once 'init.php';

Auth::requireAuth();

$usuarioId = Auth::getUserId();
$esAdmin = Auth::isAdmin();
$mensaje = '';
$tipoMensaje = '';

// Actualizar perfil
if (Helper::isPost() && isset($_POST['actualizar'])) {
    Security::verifyCsrf();
    
    $data = [
        'nombre' => trim($_POST['nombre'] ?? ''),
        'telefono' => trim($_POST['telefono'] ?? ''),
        'direccion' => trim($_POST['direccion'] ?? ''),
        'ciudad' => trim($_POST['ciudad'] ?? ''),
        'departamento' => trim($_POST['departamento'] ?? '')
    ];
    
    if (User::update($usuarioId, $data)) {
        $_SESSION['usuario_nombre'] = $data['nombre'];
        
        // Actualizar perfil de agricultor si aplica
        if (!$esAdmin) {
            $perfilData = [
                'tamano_finca' => (float)($_POST['tamano_finca'] ?? 0),
                'tipo_cultivo' => trim($_POST['tipo_cultivo'] ?? ''),
                'anos_experiencia' => (int)($_POST['anos_experiencia'] ?? 0),
                'nivel_tecnificacion' => $_POST['nivel_tecnificacion'] ?? 'medio',
                'numero_trabajadores' => (int)($_POST['numero_trabajadores'] ?? 0),
                'observaciones' => trim($_POST['observaciones'] ?? '')
            ];
            User::updatePerfil($usuarioId, $perfilData);
        }
        
        $mensaje = 'Perfil actualizado correctamente';
        $tipoMensaje = 'success';
    } else {
        $mensaje = 'Error al actualizar el perfil';
        $tipoMensaje = 'error';
    }
}

// Cambiar contraseña
if (Helper::isPost() && isset($_POST['cambiar_password'])) {
    Security::verifyCsrf();
    
    $actual = $_POST['password_actual'] ?? '';
    $nueva = $_POST['password_nueva'] ?? '';
    $confirmar = $_POST['password_confirmar'] ?? '';
    
    if ($nueva !== $confirmar) {
        $mensaje = 'Las contraseñas nuevas no coinciden';
        $tipoMensaje = 'error';
    } elseif (strlen($nueva) < 6) {
        $mensaje = 'La contraseña debe tener al menos 6 caracteres';
        $tipoMensaje = 'error';
    } else {
        $result = Auth::changePassword($usuarioId, $actual, $nueva);
        if ($result['success']) {
            $mensaje = 'Contraseña cambiada correctamente';
            $tipoMensaje = 'success';
        } else {
            $mensaje = $result['message'];
            $tipoMensaje = 'error';
        }
    }
}

// Obtener datos del usuario
$usuario = User::findById($usuarioId);
$stats = User::getStats($usuarioId);

$pageTitle = 'Mi Perfil';
include 'views/layout/header.php';
?>

<div class="container">
    <h1 style="color: var(--color-primary); margin-bottom: 2rem;">
        👤 Mi Perfil
    </h1>
    
    <?php if ($mensaje): ?>
        <div class="alert alert-<?php echo $tipoMensaje; ?> alert-dismissible">
            <?php echo Security::e($mensaje); ?>
            <button type="button" class="close" onclick="this.parentElement.remove()">&times;</button>
        </div>
    <?php endif; ?>
    
    <!-- Estadísticas -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 2rem;">
        <div class="card" style="text-align: center; padding: 1.5rem;">
            <h3 style="font-size: 2rem; color: var(--color-primary);"><?php echo $stats['insumos']; ?></h3>
            <p style="color: var(--color-gray-600);">Mis Insumos</p>
        </div>
        <div class="card" style="text-align: center; padding: 1.5rem;">
            <h3 style="font-size: 2rem; color: var(--color-warning);"><?php echo $stats['tareas_pendientes']; ?></h3>
            <p style="color: var(--color-gray-600);">Tareas Pendientes</p>
        </div>
        <div class="card" style="text-align: center; padding: 1.5rem;">
            <h3 style="font-size: 2rem; color: var(--color-danger);"><?php echo $stats['alertas_criticas']; ?></h3>
            <p style="color: var(--color-gray-600);">Alertas Críticas</p>
        </div>
    </div>
    
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 2rem;">
        <!-- Información Personal -->
        <div class="form-container">
            <h3 style="margin-bottom: 1.5rem;">👤 Información Personal</h3>
            <form method="POST" action="">
                <?php echo Security::csrfField(); ?>
                
                <div class="form-group">
                    <label for="nombre">Nombre Completo</label>
                    <input type="text" id="nombre" name="nombre" required
                           value="<?php echo Security::e($usuario['nombre'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="email">Email (no editable)</label>
                    <input type="email" id="email" value="<?php echo Security::e($usuario['email'] ?? ''); ?>" disabled
                           style="background: var(--color-gray-200);">
                </div>
                
                <div class="form-group">
                    <label for="telefono">Teléfono</label>
                    <input type="tel" id="telefono" name="telefono"
                           value="<?php echo Security::e($usuario['telefono'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="direccion">Dirección</label>
                    <input type="text" id="direccion" name="direccion"
                           value="<?php echo Security::e($usuario['direccion'] ?? ''); ?>">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="ciudad">Ciudad</label>
                        <input type="text" id="ciudad" name="ciudad"
                               value="<?php echo Security::e($usuario['ciudad'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="departamento">Departamento</label>
                        <input type="text" id="departamento" name="departamento"
                               value="<?php echo Security::e($usuario['departamento'] ?? ''); ?>">
                    </div>
                </div>
                
                <button type="submit" name="actualizar" class="btn btn-primary">
                    💾 Guardar Cambios
                </button>
            </form>
        </div>
        
        <!-- Perfil de Agricultor (solo para agricultores) -->
        <?php if (!$esAdmin): ?>
        <div class="form-container">
            <h3 style="margin-bottom: 1.5rem;">🌾 Perfil de Agricultor</h3>
            <form method="POST" action="">
                <?php echo Security::csrfField(); ?>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="tamano_finca">Tamaño de la Finca (ha)</label>
                        <input type="number" id="tamano_finca" name="tamano_finca" step="0.1" min="0"
                               value="<?php echo Security::e($usuario['tamano_finca'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="tipo_cultivo">Tipo de Cultivo Principal</label>
                        <input type="text" id="tipo_cultivo" name="tipo_cultivo"
                               value="<?php echo Security::e($usuario['tipo_cultivo'] ?? ''); ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="anos_experiencia">Años de Experiencia</label>
                        <input type="number" id="anos_experiencia" name="anos_experiencia" min="0"
                               value="<?php echo Security::e($usuario['anos_experiencia'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="numero_trabajadores">Número de Trabajadores</label>
                        <input type="number" id="numero_trabajadores" name="numero_trabajadores" min="0"
                               value="<?php echo Security::e($usuario['numero_trabajadores'] ?? ''); ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="nivel_tecnificacion">Nivel de Tecnificación</label>
                    <select id="nivel_tecnificacion" name="nivel_tecnificacion">
                        <option value="basico" <?php echo ($usuario['nivel_tecnificacion'] ?? '') === 'basico' ? 'selected' : ''; ?>>
                            🌱 Básico
                        </option>
                        <option value="medio" <?php echo ($usuario['nivel_tecnificacion'] ?? 'medio') === 'medio' ? 'selected' : ''; ?>>
                            🚜 Medio
                        </option>
                        <option value="avanzado" <?php echo ($usuario['nivel_tecnificacion'] ?? '') === 'avanzado' ? 'selected' : ''; ?>>
                            🚁 Avanzado
                        </option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="observaciones">Observaciones</label>
                    <textarea id="observaciones" name="observaciones" rows="3"
                              placeholder="Información adicional sobre tu finca..."><?php echo Security::e($usuario['observaciones'] ?? ''); ?></textarea>
                </div>
                
                <button type="submit" name="actualizar" class="btn btn-primary">
                    💾 Guardar Perfil
                </button>
            </form>
        </div>
        <?php endif; ?>
        
        <!-- Cambiar Contraseña -->
        <div class="form-container">
            <h3 style="margin-bottom: 1.5rem;">🔒 Cambiar Contraseña</h3>
            <form method="POST" action="">
                <?php echo Security::csrfField(); ?>
                
                <div class="form-group">
                    <label for="password_actual">Contraseña Actual</label>
                    <input type="password" id="password_actual" name="password_actual" required>
                </div>
                
                <div class="form-group">
                    <label for="password_nueva">Nueva Contraseña</label>
                    <input type="password" id="password_nueva" name="password_nueva" required minlength="6">
                    <small style="color: var(--color-gray-600);">Mínimo 6 caracteres</small>
                </div>
                
                <div class="form-group">
                    <label for="password_confirmar">Confirmar Nueva Contraseña</label>
                    <input type="password" id="password_confirmar" name="password_confirmar" required>
                </div>
                
                <button type="submit" name="cambiar_password" class="btn btn-primary">
                    🔒 Cambiar Contraseña
                </button>
            </form>
        </div>
        
        <!-- Información de Cuenta -->
        <div class="form-container">
            <h3 style="margin-bottom: 1.5rem;">ℹ️ Información de Cuenta</h3>
            <div style="color: var(--color-gray-700);">
                <p style="margin-bottom: 0.75rem;">
                    <strong>Rol:</strong> 
                    <?php if ($esAdmin): ?>
                        <span class="badge badge-danger">ADMINISTRADOR</span>
                    <?php else: ?>
                        <span class="badge badge-success">AGRICULTOR</span>
                    <?php endif; ?>
                </p>
                <p style="margin-bottom: 0.75rem;">
                    <strong>Fecha de Registro:</strong> 
                    <?php echo Helper::formatDate($usuario['fecha_registro'] ?? null); ?>
                </p>
                <p style="margin-bottom: 0.75rem;">
                    <strong>Última Conexión:</strong> 
                    <?php echo Helper::formatDateTime($usuario['ultima_conexion'] ?? null); ?>
                </p>
            </div>
        </div>
    </div>
</div>

<?php include 'views/layout/footer.php'; ?>
