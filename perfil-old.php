<?php
require_once 'config.php';
requireLogin();

$conn = getDBConnection();
$usuario_id = $_SESSION['usuario_id'];
$es_admin = isAdmin();
$mensaje = '';

// Actualizar perfil
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['actualizar'])) {
    $nombre = $conn->real_escape_string(trim($_POST['nombre']));
    $telefono = $conn->real_escape_string(trim($_POST['telefono']));
    $direccion = $conn->real_escape_string(trim($_POST['direccion']));
    $ciudad = $conn->real_escape_string(trim($_POST['ciudad']));
    $departamento = $conn->real_escape_string(trim($_POST['departamento']));
    
    // Actualizar usuario
    $sql = "UPDATE usuarios SET nombre=?, telefono=?, direccion=?, ciudad=?, departamento=? WHERE id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssssi", $nombre, $telefono, $direccion, $ciudad, $departamento, $usuario_id);
    
    if ($stmt->execute()) {
        $_SESSION['usuario_nombre'] = $nombre;
        
        // Si es agricultor, actualizar perfil adicional
        if (!$es_admin) {
            $tamano_finca = floatval($_POST['tamano_finca']);
            $tipo_cultivo = $conn->real_escape_string(trim($_POST['tipo_cultivo']));
            $anos_experiencia = intval($_POST['anos_experiencia']);
            $nivel_tecnificacion = $_POST['nivel_tecnificacion'];
            $numero_trabajadores = intval($_POST['numero_trabajadores']);
            $observaciones = $conn->real_escape_string(trim($_POST['observaciones']));
            
            // Verificar si existe perfil
            $check = $conn->query("SELECT id FROM perfiles_agricultor WHERE usuario_id=$usuario_id");
            
            if ($check->num_rows > 0) {
                // Actualizar
                $sql_perfil = "UPDATE perfiles_agricultor SET tamano_finca=?, tipo_cultivo=?, anos_experiencia=?, 
                              nivel_tecnificacion=?, numero_trabajadores=?, observaciones=? WHERE usuario_id=?";
                $stmt_perfil = $conn->prepare($sql_perfil);
                $stmt_perfil->bind_param("dsisssi", $tamano_finca, $tipo_cultivo, $anos_experiencia, 
                                        $nivel_tecnificacion, $numero_trabajadores, $observaciones, $usuario_id);
            } else {
                // Insertar
                $sql_perfil = "INSERT INTO perfiles_agricultor (usuario_id, tamano_finca, tipo_cultivo, anos_experiencia, 
                              nivel_tecnificacion, numero_trabajadores, observaciones) VALUES (?,?,?,?,?,?,?)";
                $stmt_perfil = $conn->prepare($sql_perfil);
                $stmt_perfil->bind_param("idissis", $usuario_id, $tamano_finca, $tipo_cultivo, $anos_experiencia, 
                                        $nivel_tecnificacion, $numero_trabajadores, $observaciones);
            }
            $stmt_perfil->execute();
        }
        
        $mensaje = '<div class="alert alert-success">✅ Perfil actualizado correctamente</div>';
    } else {
        $mensaje = '<div class="alert alert-error">❌ Error al actualizar el perfil</div>';
    }
}

// Cambiar contraseña
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['cambiar_password'])) {
    $password_actual = $_POST['password_actual'];
    $password_nueva = $_POST['password_nueva'];
    $password_confirmar = $_POST['password_confirmar'];
    
    // Verificar contraseña actual
    $result = $conn->query("SELECT password FROM usuarios WHERE id=$usuario_id");
    $usuario = $result->fetch_assoc();
    
    if (password_verify($password_actual, $usuario['password'])) {
        if ($password_nueva === $password_confirmar) {
            if (strlen($password_nueva) >= 6) {
                $password_hash = password_hash($password_nueva, PASSWORD_DEFAULT);
                $conn->query("UPDATE usuarios SET password='$password_hash' WHERE id=$usuario_id");
                $mensaje = '<div class="alert alert-success">✅ Contraseña cambiada correctamente</div>';
            } else {
                $mensaje = '<div class="alert alert-error">❌ La contraseña debe tener al menos 6 caracteres</div>';
            }
        } else {
            $mensaje = '<div class="alert alert-error">❌ Las contraseñas nuevas no coinciden</div>';
        }
    } else {
        $mensaje = '<div class="alert alert-error">❌ La contraseña actual es incorrecta</div>';
    }
}

// Obtener datos del usuario
$sql = "SELECT u.*, p.tamano_finca, p.tipo_cultivo, p.anos_experiencia, p.nivel_tecnificacion, 
        p.numero_trabajadores, p.observaciones
        FROM usuarios u
        LEFT JOIN perfiles_agricultor p ON u.id = p.usuario_id
        WHERE u.id = $usuario_id";
$result = $conn->query($sql);
$usuario = $result->fetch_assoc();

// Estadísticas del usuario
$stats_insumos = $conn->query("SELECT COUNT(*) as total FROM insumos WHERE usuario_id=$usuario_id")->fetch_assoc()['total'];
$stats_tareas = $conn->query("SELECT COUNT(*) as total FROM tareas WHERE usuario_asignado=$usuario_id AND estado='pendiente'")->fetch_assoc()['total'];
$dias_registrado = round((time() - strtotime($usuario['fecha_registro'])) / 86400);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Perfil - ProspeAgrícola</title>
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
        <h1 style="color: #27ae60; margin-bottom: 2rem;">👤 Mi Perfil</h1>
        
        <?php echo $mensaje; ?>
        
        <!-- Información rápida -->
        <div class="dashboard-stats" style="margin-bottom: 3rem;">
            <div class="stat-card success">
                <div class="stat-icon" style="background: #d4edda; color: #155724;">📦</div>
                <div class="stat-info">
                    <h3><?php echo $stats_insumos; ?></h3>
                    <p>Insumos Registrados</p>
                </div>
            </div>
            
            <div class="stat-card warning">
                <div class="stat-icon" style="background: #fff3cd; color: #856404;">📋</div>
                <div class="stat-info">
                    <h3><?php echo $stats_tareas; ?></h3>
                    <p>Tareas Pendientes</p>
                </div>
            </div>
            
            <div class="stat-card info">
                <div class="stat-icon" style="background: #d1ecf1; color: #0c5460;">📅</div>
                <div class="stat-info">
                    <h3><?php echo $dias_registrado; ?></h3>
                    <p>Días en el Sistema</p>
                </div>
            </div>
            
            <div class="stat-card success">
                <div class="stat-icon" style="background: #d4edda; color: #155724;">✅</div>
                <div class="stat-info">
                    <h3><?php echo ucfirst($usuario['rol']); ?></h3>
                    <p>Tipo de Usuario</p>
                </div>
            </div>
        </div>
        
        <!-- Formulario de perfil -->
        <div class="form-container">
            <h2>📝 Editar Información Personal</h2>
            <form method="POST" action="">
                <div class="form-section">
                    <h3 style="color: #27ae60; margin-bottom: 1rem;">👤 Información Básica</h3>
                    
                    <div class="form-group">
                        <label for="nombre">Nombre Completo *</label>
                        <input type="text" id="nombre" name="nombre" required value="<?php echo htmlspecialchars($usuario['nombre']); ?>">
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="email">Email (No se puede cambiar)</label>
                            <input type="email" id="email" value="<?php echo htmlspecialchars($usuario['email']); ?>" disabled style="background: #f5f5f5;">
                        </div>
                        
                        <div class="form-group">
                            <label for="telefono">Teléfono</label>
                            <input type="tel" id="telefono" name="telefono" value="<?php echo htmlspecialchars($usuario['telefono']); ?>">
                        </div>
                    </div>
                </div>
                
                <div class="form-section">
                    <h3 style="color: #27ae60; margin-bottom: 1rem;">📍 Ubicación</h3>
                    
                    <div class="form-group">
                        <label for="direccion">Dirección</label>
                        <input type="text" id="direccion" name="direccion" value="<?php echo htmlspecialchars($usuario['direccion']); ?>">
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="ciudad">Ciudad/Municipio</label>
                            <input type="text" id="ciudad" name="ciudad" value="<?php echo htmlspecialchars($usuario['ciudad']); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="departamento">Departamento</label>
                            <select id="departamento" name="departamento">
                                <option value="">Seleccionar...</option>
                                <?php
                                $departamentos = ['Amazonas','Antioquia','Arauca','Atlántico','Bolívar','Boyacá','Caldas','Caquetá','Casanare','Cauca','Cesar','Chocó','Córdoba','Cundinamarca','Guainía','Guaviare','Huila','La Guajira','Magdalena','Meta','Nariño','Norte de Santander','Putumayo','Quindío','Risaralda','San Andrés y Providencia','Santander','Sucre','Tolima','Valle del Cauca','Vaupés','Vichada'];
                                foreach ($departamentos as $dept) {
                                    $selected = $usuario['departamento'] == $dept ? 'selected' : '';
                                    echo "<option value='$dept' $selected>$dept</option>";
                                }
                                ?>
                            </select>
                        </div>
                    </div>
                </div>
                
                <?php if (!$es_admin): ?>
                <div class="form-section">
                    <h3 style="color: #27ae60; margin-bottom: 1rem;">🌾 Información de mi Finca</h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="tamano_finca">Tamaño (hectáreas)</label>
                            <input type="number" id="tamano_finca" name="tamano_finca" step="0.01" min="0" value="<?php echo $usuario['tamano_finca']; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="anos_experiencia">Años de Experiencia</label>
                            <input type="number" id="anos_experiencia" name="anos_experiencia" min="0" value="<?php echo $usuario['anos_experiencia']; ?>">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="tipo_cultivo">Tipos de Cultivos</label>
                        <input type="text" id="tipo_cultivo" name="tipo_cultivo" value="<?php echo htmlspecialchars($usuario['tipo_cultivo']); ?>" placeholder="Ej: Maíz, Arroz, Café">
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="nivel_tecnificacion">Nivel de Tecnificación</label>
                            <select id="nivel_tecnificacion" name="nivel_tecnificacion">
                                <option value="bajo" <?php echo $usuario['nivel_tecnificacion']=='bajo'?'selected':''; ?>>Bajo - Métodos tradicionales</option>
                                <option value="medio" <?php echo $usuario['nivel_tecnificacion']=='medio'?'selected':''; ?>>Medio - Algunas tecnologías</option>
                                <option value="alto" <?php echo $usuario['nivel_tecnificacion']=='alto'?'selected':''; ?>>Alto - Altamente tecnificado</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="numero_trabajadores">Número de Trabajadores</label>
                            <input type="number" id="numero_trabajadores" name="numero_trabajadores" min="0" value="<?php echo $usuario['numero_trabajadores']; ?>">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="observaciones">Observaciones Adicionales</label>
                        <textarea id="observaciones" name="observaciones" rows="3" placeholder="Información adicional sobre tu finca o cultivos"><?php echo htmlspecialchars($usuario['observaciones']); ?></textarea>
                    </div>
                </div>
                <?php endif; ?>
                
                <button type="submit" name="actualizar" class="btn">💾 Guardar Cambios</button>
            </form>
        </div>
        
        <!-- Cambiar contraseña -->
        <div class="form-container" style="margin-top: 2rem;">
            <h2>🔒 Cambiar Contraseña</h2>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="password_actual">Contraseña Actual *</label>
                    <input type="password" id="password_actual" name="password_actual" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="password_nueva">Nueva Contraseña * (mín. 6 caracteres)</label>
                        <input type="password" id="password_nueva" name="password_nueva" required minlength="6">
                    </div>
                    
                    <div class="form-group">
                        <label for="password_confirmar">Confirmar Nueva Contraseña *</label>
                        <input type="password" id="password_confirmar" name="password_confirmar" required minlength="6">
                    </div>
                </div>
                
                <button type="submit" name="cambiar_password" class="btn btn-secondary">🔑 Cambiar Contraseña</button>
            </form>
        </div>
        
        <!-- Información de la cuenta -->
        <div style="margin-top: 3rem; background: #f8f9fa; padding: 2rem; border-radius: 10px;">
            <h3 style="color: #27ae60; margin-bottom: 1rem;">ℹ️ Información de la Cuenta</h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1rem;">
                <div>
                    <strong>Fecha de Registro:</strong>
                    <p><?php echo formatearFecha($usuario['fecha_registro']); ?></p>
                </div>
                <div>
                    <strong>Última Conexión:</strong>
                    <p><?php echo $usuario['ultima_conexion'] ? date('d/m/Y H:i', strtotime($usuario['ultima_conexion'])) : 'Primera vez'; ?></p>
                </div>
                <div>
                    <strong>Estado:</strong>
                    <p><span class="badge badge-success">✅ Cuenta Activa</span></p>
                </div>
                <div>
                    <strong>Rol:</strong>
                    <p><span class="badge <?php echo $es_admin ? 'badge-danger' : 'badge-info'; ?>">
                        <?php echo $es_admin ? '👨‍💼 Administrador' : '👨‍🌾 Agricultor'; ?>
                    </span></p>
                </div>
            </div>
        </div>
    </div>

    <footer>
        <div class="container">
            <p>&copy; 2025 ProspeAgrícola-Lite. Gestión de Perfil</p>
        </div>
    </footer>
</body>
</html>
<?php $conn->close(); ?>