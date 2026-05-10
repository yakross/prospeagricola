<?php
/**
 * Layout Header - Cabecera común para todas las páginas
 */

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Security.php';
require_once __DIR__ . '/../../core/Helper.php';

$usuarioLogueado = Auth::isLoggedIn();
$esAdmin = Auth::isAdmin();
$nombreUsuario = $_SESSION['usuario_nombre'] ?? '';
$paginaActual = basename($_SERVER['PHP_SELF'], '.php');

// Mensajes flash
$mensajeExito = Helper::getFlash('success');
$mensajeError = Helper::getFlash('error');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="description" content="Sistema inteligente de control de inventario agrícola">
    <title><?php echo isset($pageTitle) ? Security::e($pageTitle) . ' - ' : ''; ?>ProspeAgricola</title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="logo.png">
    
    <!-- Styles -->
    <link rel="stylesheet" href="styles/styles.css">
    
    <!-- Meta de seguridad -->
    <?php echo Security::csrfField(); ?>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar">
        <div class="nav-container">
            <div class="logo">
                <img src="logo.png" alt="ProspeAgricola" class="logo-img">
                <span>ProspeAgricola</span>
            </div>
            
            <ul class="nav-menu" id="navMenu">
                <li>
                    <a href="index.php" class="<?php echo $paginaActual === 'index' ? 'active' : ''; ?>">
                        Inicio
                    </a>
                </li>
                <li>
                    <a href="mision.html">Misión</a>
                </li>
                <li>
                    <a href="vision.html">Visión</a>
                </li>
                
                <?php if ($usuarioLogueado): ?>
                    <li>
                        <a href="inventario.php" class="<?php echo $paginaActual === 'inventario' ? 'active' : ''; ?>">
                            📦 Inventario
                        </a>
                    </li>
                    <li>
                        <a href="recomendaciones.php" class="<?php echo $paginaActual === 'recomendaciones' ? 'active' : ''; ?>">
                            💡 Recomendaciones
                        </a>
                    </li>
                    <li>
                        <a href="tareas.php" class="<?php echo $paginaActual === 'tareas' ? 'active' : ''; ?>">
                            📋 Tareas
                        </a>
                    </li>
                    
                    <?php if ($esAdmin): ?>
                        <li>
                            <a href="admin.php" class="<?php echo $paginaActual === 'admin' ? 'active' : ''; ?>">
                                👨‍💼 Admin
                            </a>
                        </li>
                    <?php else: ?>
                        <li>
                            <a href="perfil.php" class="<?php echo $paginaActual === 'perfil' ? 'active' : ''; ?>">
                                👤 Perfil
                            </a>
                        </li>
                    <?php endif; ?>
                    
                    <li>
                        <a href="logout.php" class="btn-logout">
                            Cerrar Sesión
                        </a>
                    </li>
                <?php else: ?>
                    <li>
                        <a href="login.php" class="btn-login">
                            Iniciar Sesión
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
            
            <!-- Mobile Menu Button -->
            <button class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Menú">
                <span></span>
                <span></span>
                <span></span>
            </button>
        </div>
    </nav>
    
    <!-- Mensajes Flash -->
    <?php if ($mensajeExito): ?>
        <div class="alert alert-success alert-dismissible" role="alert">
            <?php echo Security::e($mensajeExito); ?>
            <button type="button" class="close" data-dismiss="alert" aria-label="Cerrar">&times;</button>
        </div>
    <?php endif; ?>
    
    <?php if ($mensajeError): ?>
        <div class="alert alert-error alert-dismissible" role="alert">
            <?php echo Security::e($mensajeError); ?>
            <button type="button" class="close" data-dismiss="alert" aria-label="Cerrar">&times;</button>
        </div>
    <?php endif; ?>
    
    <!-- Main Content Container -->
    <main class="main-content">
