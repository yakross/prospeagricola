<?php
/**
 * Registro - Página de registro de usuarios
 */

require_once 'core/Auth.php';
require_once 'core/Security.php';
require_once 'core/Helper.php';
require_once 'models/Categoria.php';

// Si ya está logueado, redirigir
if (Auth::isLoggedIn()) {
    Security::redirect('index.php');
}

$error = '';
$success = '';
$datos = [];

// Procesar registro
if (Helper::isPost()) {
    Security::verifyCsrf();
    
    $datos = [
        'nombre' => trim($_POST['nombre'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'password' => $_POST['password'] ?? '',
        'telefono' => trim($_POST['telefono'] ?? ''),
        'direccion' => trim($_POST['direccion'] ?? ''),
        'ciudad' => trim($_POST['ciudad'] ?? ''),
        'departamento' => trim($_POST['departamento'] ?? ''),
        'tamano_finca' => $_POST['tamano_finca'] ?? 0,
        'tipo_cultivo' => trim($_POST['tipo_cultivo'] ?? ''),
        'anos_experiencia' => $_POST['anos_experiencia'] ?? 0,
        'nivel_tecnificacion' => $_POST['nivel_tecnificacion'] ?? 'medio',
        'numero_trabajadores' => $_POST['numero_trabajadores'] ?? 0
    ];
    
    // Validaciones
    if (empty($datos['nombre']) || empty($datos['email']) || empty($datos['password'])) {
        $error = 'Por favor complete todos los campos obligatorios';
    } elseif (!Security::validateEmail($datos['email'])) {
        $error = 'El email no es válido';
    } elseif (!Security::validateMinLength($datos['password'], 6)) {
        $error = 'La contraseña debe tener al menos 6 caracteres';
    } elseif ($datos['password'] !== ($_POST['password_confirm'] ?? '')) {
        $error = 'Las contraseñas no coinciden';
    } else {
        $result = Auth::register($datos);
        
        if ($result['success']) {
            $success = '¡Registro exitoso! Ya puedes iniciar sesión.';
            $datos = [];
        } else {
            $error = $result['message'];
        }
    }
}

$pageTitle = 'Registro';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo Security::e($pageTitle); ?> - ProspeAgricola</title>
    <link rel="stylesheet" href="styles/styles.css">
    <style>
        .registro-page {
            min-height: 100vh;
            background: linear-gradient(135deg, #2ecc71 0%, #27ae60 100%);
            padding: 2rem 1rem;
        }
        .registro-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 3rem;
            border-radius: 15px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        .registro-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        .registro-header img {
            width: 60px;
            height: 60px;
            margin-bottom: 1rem;
        }
        .registro-header h2 {
            color: #27ae60;
        }
        .form-section {
            margin-bottom: 2rem;
            padding-bottom: 2rem;
            border-bottom: 1px solid #e0e0e0;
        }
        .form-section h3 {
            color: #333;
            margin-bottom: 1.5rem;
            font-size: 1.2rem;
        }
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
        }
        .form-group {
            margin-bottom: 1rem;
        }
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #333;
        }
        .form-group label .required {
            color: #e74c3c;
        }
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #27ae60;
        }
        .btn-registro {
            width: 100%;
            padding: 1rem;
            background: #27ae60;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-registro:hover {
            background: #229954;
            transform: translateY(-2px);
        }
        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
        }
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .login-link {
            text-align: center;
            margin-top: 1.5rem;
        }
        .login-link a {
            color: #27ae60;
            text-decoration: none;
        }
        .login-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="registro-page">
        <div class="registro-container">
            <div class="registro-header">
                <img src="logo.png" alt="ProspeAgricola">
                <h2>🌾 Registro de Agricultor</h2>
                <p>Crea tu cuenta para comenzar a gestionar tu inventario</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <?php echo Security::e($error); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <?php echo Security::e($success); ?>
                    <p style="margin-top: 1rem;">
                        <a href="login.php" class="btn-registro" style="display: inline-block; width: auto; padding: 0.75rem 2rem;">
                            Ir a Iniciar Sesión
                        </a>
                    </p>
                </div>
            <?php else: ?>
                
            <form method="POST" action="">
                <?php echo Security::csrfField(); ?>
                
                <div class="form-section">
                    <h3>👤 Información Personal</h3>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="nombre">Nombre Completo <span class="required">*</span></label>
                            <input type="text" id="nombre" name="nombre" required
                                   value="<?php echo Security::e($datos['nombre'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="email">Email <span class="required">*</span></label>
                            <input type="email" id="email" name="email" required
                                   value="<?php echo Security::e($datos['email'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="password">Contraseña <span class="required">*</span></label>
                            <input type="password" id="password" name="password" required minlength="6">
                        </div>
                        <div class="form-group">
                            <label for="password_confirm">Confirmar Contraseña <span class="required">*</span></label>
                            <input type="password" id="password_confirm" name="password_confirm" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="telefono">Teléfono</label>
                            <input type="tel" id="telefono" name="telefono"
                                   value="<?php echo Security::e($datos['telefono'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="direccion">Dirección</label>
                            <input type="text" id="direccion" name="direccion"
                                   value="<?php echo Security::e($datos['direccion'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="ciudad">Ciudad</label>
                            <input type="text" id="ciudad" name="ciudad"
                                   value="<?php echo Security::e($datos['ciudad'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="departamento">Departamento</label>
                            <input type="text" id="departamento" name="departamento"
                                   value="<?php echo Security::e($datos['departamento'] ?? ''); ?>">
                        </div>
                    </div>
                </div>
                
                <div class="form-section">
                    <h3>🌾 Información de la Finca</h3>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="tamano_finca">Tamaño de la Finca (hectáreas)</label>
                            <input type="number" id="tamano_finca" name="tamano_finca" step="0.1" min="0"
                                   value="<?php echo Security::e($datos['tamano_finca'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="tipo_cultivo">Tipo de Cultivo Principal</label>
                            <input type="text" id="tipo_cultivo" name="tipo_cultivo"
                                   value="<?php echo Security::e($datos['tipo_cultivo'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="anos_experiencia">Años de Experiencia</label>
                            <input type="number" id="anos_experiencia" name="anos_experiencia" min="0"
                                   value="<?php echo Security::e($datos['anos_experiencia'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="numero_trabajadores">Número de Trabajadores</label>
                            <input type="number" id="numero_trabajadores" name="numero_trabajadores" min="0"
                                   value="<?php echo Security::e($datos['numero_trabajadores'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="nivel_tecnificacion">Nivel de Tecnificación</label>
                            <select id="nivel_tecnificacion" name="nivel_tecnificacion">
                                <option value="basico" <?php echo ($datos['nivel_tecnificacion'] ?? '') === 'basico' ? 'selected' : ''; ?>>Básico</option>
                                <option value="medio" <?php echo ($datos['nivel_tecnificacion'] ?? 'medio') === 'medio' ? 'selected' : ''; ?>>Medio</option>
                                <option value="avanzado" <?php echo ($datos['nivel_tecnificacion'] ?? '') === 'avanzado' ? 'selected' : ''; ?>>Avanzado</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <button type="submit" class="btn-registro">Crear Cuenta</button>
            </form>
            
            <div class="login-link">
                <p>¿Ya tienes cuenta? <a href="login.php">Inicia sesión aquí</a></p>
            </div>
            
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
