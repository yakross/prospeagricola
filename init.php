<?php
/**
 * Archivo de inicialización - Cargado por todos los archivos PHP
 * Unifica configuración, autoloading y seguridad
 */

// Prevenir acceso directo
if (!defined('PROSPEAGRPROSPEAGR_DIR')) {
    define('PROSPEAGR_DIR', __DIR__);
}

// Configuración de error reporting
error_reporting(E_ALL);
ini_set('display_errors', '1');

// Autoloader simple para clases
spl_autoload_register(function ($class) {
    $paths = [
        PROSPEAGR_DIR . '/core/' . $class . '.php',
        PROSPEAGR_DIR . '/models/' . $class . '.php',
        PROSPEAGR_DIR . '/config/' . $class . '.php',
    ];
    
    foreach ($paths as $path) {
        if (file_exists($path)) {
            require_once $path;
            return;
        }
    }
});

// Cargar configuración
require_once PROSPEAGR_DIR . '/config/App.php';

// Inicializar sesión y autenticación
require_once PROSPEAGR_DIR . '/core/Auth.php';
require_once PROSPEAGR_DIR . '/core/Security.php';
require_once PROSPEAGR_DIR . '/core/Helper.php';

// Headers de seguridad
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

// Función helper para incluir vistas
function view(string $viewPath, array $data = []): void {
    extract($data);
    include PROSPEAGR_DIR . '/views/' . $viewPath . '.php';
}

// Función helper para layout
function layout(string $section): void {
    include PROSPEAGR_DIR . '/views/layout/' . $section . '.php';
}
