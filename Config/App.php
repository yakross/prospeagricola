<?php
/**
 * Configuración central de la aplicación
 * Carga variables desde .env y define constantes
 */

class AppConfig {
    private static ?array $config = null;
    
    /**
     * Inicializa la configuración cargando el archivo .env
     */
    public static function init(): void {
        if (self::$config !== null) return;
        
        $envFile = dirname(__DIR__) . '/.env';
        self::$config = [];
        
        if (file_exists($envFile)) {
            $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                if (strpos($line, '#') === 0) continue;
                if (strpos($line, '=') === false) continue;
                
                list($key, $value) = explode('=', $line, 2);
                self::$config[trim($key)] = trim($value);
            }
        }
        
        // Configurar timezone
        date_default_timezone_set(self::get('TIMEZONE', 'America/Bogota'));
        
        // Configurar sesión segura
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_secure', isset($_SERVER['HTTPS']) ? '1' : '0');
        ini_set('session.cookie_samesite', 'Strict');
        ini_set('session.use_strict_mode', '1');
        ini_set('session.gc_maxlifetime', 3600);
        
        session_name(self::get('SESSION_NAME', 'ProspeAgricolaSession'));
    }
    
    /**
     * Obtiene un valor de configuración
     */
    public static function get(string $key, $default = null): mixed {
        if (self::$config === null) self::init();
        return self::$config[$key] ?? $default;
    }
    
    /**
     * Verifica si estamos en modo debug
     */
    public static function isDebug(): bool {
        return self::get('APP_DEBUG', 'false') === 'true';
    }
    
    /**
     * Obtiene la URL base de la aplicación
     */
    public static function getBaseUrl(): string {
        return rtrim(self::get('APP_URL', 'http://localhost/prospeagricola'), '/');
    }
}

// Inicializar al cargar
AppConfig::init();

// Constantes de base de datos
define('DB_HOST', AppConfig::get('DB_HOST', 'localhost'));
define('DB_NAME', AppConfig::get('DB_NAME', 'prospeagricola'));
define('DB_USER', AppConfig::get('DB_USER', 'root'));
define('DB_PASS', AppConfig::get('DB_PASS', ''));
define('DB_CHARSET', AppConfig::get('DB_CHARSET', 'utf8mb4'));

// Constantes de email
define('SMTP_HOST', AppConfig::get('SMTP_HOST', 'smtp.gmail.com'));
define('SMTP_PORT', (int)AppConfig::get('SMTP_PORT', 587));
define('SMTP_USER', AppConfig::get('SMTP_USER', ''));
define('SMTP_PASS', AppConfig::get('SMTP_PASS', ''));
define('SMTP_FROM', AppConfig::get('SMTP_FROM', 'noreply@prospeagricola.com'));
define('SMTP_FROM_NAME', AppConfig::get('SMTP_FROM_NAME', 'ProspeAgricola'));

// Constantes de seguridad
define('CSRF_TOKEN_NAME', AppConfig::get('CSRF_TOKEN_NAME', 'csrf_token'));
