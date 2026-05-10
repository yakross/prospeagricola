<?php
/**
 * Clase Security - Maneja todas las funciones de seguridad
 * CSRF, sanitización, validación, encriptación
 */

class Security {
    
    /**
     * Genera un token CSRF
     */
    public static function generateCsrfToken(): string {
        if (empty($_SESSION[CSRF_TOKEN_NAME])) {
            $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
        }
        return $_SESSION[CSRF_TOKEN_NAME];
    }
    
    /**
     * Valida un token CSRF
     */
    public static function validateCsrfToken(?string $token): bool {
        if (empty($_SESSION[CSRF_TOKEN_NAME]) || empty($token)) {
            return false;
        }
        return hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
    }
    
    /**
     * Obtiene el campo input hidden CSRF
     */
    public static function csrfField(): string {
        $token = self::generateCsrfToken();
        return '<input type="hidden" name="' . CSRF_TOKEN_NAME . '" value="' . $token . '">';
    }
    
    /**
     * Verifica el token CSRF de la petición
     */
    public static function verifyCsrf(): void {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST[CSRF_TOKEN_NAME] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
            
            if (!self::validateCsrfToken($token)) {
                http_response_code(403);
                die('Error de seguridad: Token CSRF inválido');
            }
        }
    }
    
    /**
     * Sanitiza un string para prevenir XSS
     */
    public static function sanitize(string $data): string {
        return htmlspecialchars($data, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
    
    /**
     * Sanitiza output para mostrar en HTML
     */
    public static function e(string $text): string {
        return self::sanitize($text);
    }
    
    /**
     * Valida y sanitiza email
     */
    public static function validateEmail(string $email): ?string {
        $email = filter_var(trim($email), FILTER_SANITIZE_EMAIL);
        return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
    }
    
    /**
     * Valida que un string no esté vacío
     */
    public static function validateRequired(string $value): bool {
        return !empty(trim($value));
    }
    
    /**
     * Valida longitud mínima
     */
    public static function validateMinLength(string $value, int $min): bool {
        return mb_strlen($value) >= $min;
    }
    
    /**
     * Valida que sea un número entero positivo
     */
    public static function validatePositiveInt($value): ?int {
        $int = filter_var($value, FILTER_VALIDATE_INT);
        return ($int !== false && $int > 0) ? $int : null;
    }
    
    /**
     * Valida que sea un número decimal positivo
     */
    public static function validatePositiveFloat($value): ?float {
        $float = filter_var($value, FILTER_VALIDATE_FLOAT);
        return ($float !== false && $float >= 0) ? $float : null;
    }
    
    /**
     * Valida formato de fecha
     */
    public static function validateDate(string $date, string $format = 'Y-m-d'): bool {
        $d = DateTime::createFromFormat($format, $date);
        return $d && $d->format($format) === $date;
    }
    
    /**
     * Genera hash seguro de contraseña
     */
    public static function hashPassword(string $password): string {
        return password_hash($password, PASSWORD_ARGON2ID, [
            'memory_cost' => 65536,
            'time_cost' => 4,
            'threads' => 3
        ]);
    }
    
    /**
     * Verifica contraseña
     */
    public static function verifyPassword(string $password, string $hash): bool {
        return password_verify($password, $hash);
    }
    
    /**
     * Genera token aleatorio seguro
     */
    public static function generateToken(int $length = 32): string {
        return bin2hex(random_bytes($length / 2));
    }
    
    /**
     * Escapa para usar en JavaScript
     */
    public static function escapeJs(string $string): string {
        return json_encode($string, JSON_UNESCAPED_UNICODE);
    }
    
    /**
     * Verifica si la petición es AJAX
     */
    public static function isAjax(): bool {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }
    
    /**
     * Redirige a una URL
     */
    public static function redirect(string $url): never {
        header("Location: {$url}");
        exit();
    }
    
    /**
     * Regenera el ID de sesión de forma segura
     */
    public static function regenerateSession(): void {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }
}
