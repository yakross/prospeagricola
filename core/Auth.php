<?php
/**
 * Clase Auth - Sistema de autenticación
 * Maneja login, logout, verificación de roles y sesiones
 */

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Security.php';

class Auth {
    
    /**
     * Inicializa la sesión de forma segura
     */
    public static function init(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Verificar timeout de sesión (1 hora)
        if (isset($_SESSION['last_activity'])) {
            $inactive = time() - $_SESSION['last_activity'];
            if ($inactive > 3600) {
                self::logout();
                return;
            }
        }
        
        if (self::isLoggedIn()) {
            $_SESSION['last_activity'] = time();
        }
    }
    
    /**
     * Intenta hacer login
     */
    public static function login(string $email, string $password): array {
        // Buscar usuario por email
        $sql = "SELECT * FROM usuarios WHERE email = :email AND activo = 1 LIMIT 1";
        $user = Database::fetchOne($sql, ['email' => $email]);
        
        if (!$user) {
            return ['success' => false, 'message' => 'Credenciales inválidas'];
        }
        
        // Verificar contraseña
        if (!Security::verifyPassword($password, $user['password'])) {
            // Incrementar intentos fallidos
            self::incrementFailedAttempts($user['id']);
            return ['success' => false, 'message' => 'Credenciales inválidas'];
        }
        
        // Verificar si la cuenta está bloqueada
        if ($user['intentos_fallidos'] >= 5) {
            $lastAttempt = strtotime($user['ultimo_intento'] ?? 'now');
            if (time() - $lastAttempt < 900) { // 15 minutos de bloqueo
                return ['success' => false, 'message' => 'Cuenta temporalmente bloqueada. Intente en 15 minutos.'];
            }
        }
        
        // Login exitoso - regenerar sesión
        Security::regenerateSession();
        
        // Guardar datos en sesión
        $_SESSION['usuario_id'] = $user['id'];
        $_SESSION['usuario_nombre'] = $user['nombre'];
        $_SESSION['usuario_email'] = $user['email'];
        $_SESSION['usuario_rol'] = $user['rol'];
        $_SESSION['last_activity'] = time();
        $_SESSION['login_time'] = time();
        
        // Actualizar última conexión
        Database::update('usuarios', [
            'ultima_conexion' => date('Y-m-d H:i:s'),
            'intentos_fallidos' => 0,
            'ultimo_intento' => null
        ], 'id = :id', ['id' => $user['id']]);
        
        return ['success' => true, 'user' => $user];
    }
    
    /**
     * Registra un nuevo usuario
     */
    public static function register(array $data): array {
        // Validaciones
        $email = Security::validateEmail($data['email'] ?? '');
        if (!$email) {
            return ['success' => false, 'message' => 'El email no es válido'];
        }
        
        if (!Security::validateRequired($data['nombre'] ?? '')) {
            return ['success' => false, 'message' => 'El nombre es requerido'];
        }
        
        if (!Security::validateMinLength($data['password'] ?? '', 6)) {
            return ['success' => false, 'message' => 'La contraseña debe tener al menos 6 caracteres'];
        }
        
        // Verificar que el email no exista
        $existing = Database::fetchOne("SELECT id FROM usuarios WHERE email = :email", ['email' => $email]);
        if ($existing) {
            return ['success' => false, 'message' => 'Este email ya está registrado'];
        }
        
        // Crear usuario
        $userData = [
            'nombre' => trim($data['nombre']),
            'email' => $email,
            'password' => Security::hashPassword($data['password']),
            'rol' => $data['rol'] ?? 'agricultor',
            'telefono' => $data['telefono'] ?? null,
            'direccion' => $data['direccion'] ?? null,
            'ciudad' => $data['ciudad'] ?? null,
            'departamento' => $data['departamento'] ?? null,
            'activo' => 1,
            'fecha_registro' => date('Y-m-d H:i:s')
        ];
        
        try {
            Database::beginTransaction();
            
            $userId = Database::insert('usuarios', $userData);
            
            // Crear perfil de agricultor si aplica
            if ($userData['rol'] === 'agricultor' && isset($data['tamano_finca'])) {
                Database::insert('perfiles_agricultor', [
                    'usuario_id' => $userId,
                    'tamano_finca' => Security::validatePositiveFloat($data['tamano_finca']) ?? 0,
                    'tipo_cultivo' => $data['tipo_cultivo'] ?? null,
                    'anos_experiencia' => Security::validatePositiveInt($data['anos_experiencia']) ?? 0,
                    'nivel_tecnificacion' => $data['nivel_tecnificacion'] ?? 'medio',
                    'numero_trabajadores' => Security::validatePositiveInt($data['numero_trabajadores']) ?? 0
                ]);
            }
            
            Database::commit();
            
            return ['success' => true, 'user_id' => $userId];
            
        } catch (Exception $e) {
            Database::rollback();
            return ['success' => false, 'message' => 'Error al registrar usuario'];
        }
    }
    
    /**
     * Cierra la sesión
     */
    public static function logout(): void {
        $_SESSION = [];
        
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params["path"],
                'domain' => $params["domain"],
                'secure' => $params["secure"],
                'httponly' => $params["httponly"],
                'samesite' => 'Strict'
            ]);
        }
        
        session_destroy();
    }
    
    /**
     * Verifica si hay sesión activa
     */
    public static function isLoggedIn(): bool {
        return isset($_SESSION['usuario_id']) && !empty($_SESSION['usuario_id']);
    }
    
    /**
     * Obtiene el ID del usuario actual
     */
    public static function getUserId(): ?int {
        return $_SESSION['usuario_id'] ?? null;
    }
    
    /**
     * Obtiene el rol del usuario actual
     */
    public static function getRole(): ?string {
        return $_SESSION['usuario_rol'] ?? null;
    }
    
    /**
     * Verifica si es administrador
     */
    public static function isAdmin(): bool {
        return self::getRole() === 'administrador';
    }
    
    /**
     * Obtiene datos del usuario actual
     */
    public static function getUser(): ?array {
        if (!self::isLoggedIn()) return null;
        
        return Database::fetchOne(
            "SELECT * FROM usuarios WHERE id = :id",
            ['id' => self::getUserId()]
        );
    }
    
    /**
     * Requiere autenticación
     */
    public static function requireAuth(): void {
        if (!self::isLoggedIn()) {
            $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
            Security::redirect('login.php');
        }
    }
    
    /**
     * Requiere rol de administrador
     */
    public static function requireAdmin(): void {
        self::requireAuth();
        if (!self::isAdmin()) {
            Security::redirect('index.php?error=acceso_denegado');
        }
    }
    
    /**
     * Incrementa intentos fallidos
     */
    private static function incrementFailedAttempts(int $userId): void {
        Database::query(
            "UPDATE usuarios SET intentos_fallidos = intentos_fallidos + 1, ultimo_intento = NOW() WHERE id = :id",
            ['id' => $userId]
        );
    }
    
    /**
     * Cambia la contraseña del usuario
     */
    public static function changePassword(int $userId, string $currentPassword, string $newPassword): array {
        $user = Database::fetchOne("SELECT password FROM usuarios WHERE id = :id", ['id' => $userId]);
        
        if (!$user || !Security::verifyPassword($currentPassword, $user['password'])) {
            return ['success' => false, 'message' => 'La contraseña actual es incorrecta'];
        }
        
        if (!Security::validateMinLength($newPassword, 6)) {
            return ['success' => false, 'message' => 'La nueva contraseña debe tener al menos 6 caracteres'];
        }
        
        Database::update('usuarios', [
            'password' => Security::hashPassword($newPassword)
        ], 'id = :id', ['id' => $userId]);
        
        return ['success' => true, 'message' => 'Contraseña actualizada correctamente'];
    }
}

// Inicializar sesión al cargar
Auth::init();
