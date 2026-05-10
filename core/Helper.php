<?php
/**
 * Clase Helper - Funciones utilitarias
 */

class Helper {
    
    /**
     * Formatea una fecha
     */
    public static function formatDate(?string $date, string $format = 'd/m/Y'): string {
        if (!$date || $date === '0000-00-00') return '-';
        $timestamp = strtotime($date);
        return $timestamp ? date($format, $timestamp) : '-';
    }
    
    /**
     * Formatea fecha y hora
     */
    public static function formatDateTime(?string $datetime): string {
        if (!$datetime) return '-';
        $timestamp = strtotime($datetime);
        return $timestamp ? date('d/m/Y H:i', $timestamp) : '-';
    }
    
    /**
     * Formatea un número decimal
     */
    public static function formatNumber(float $number, int $decimals = 2): string {
        return number_format($number, $decimals, ',', '.');
    }
    
    /**
     * Formatea moneda
     */
    public static function formatCurrency(float $amount): string {
        return '$' . number_format($amount, 0, ',', '.');
    }
    
    /**
     * Obtiene color según prioridad
     */
    public static function getPriorityColor(string $prioridad): string {
        $colors = [
            'baja' => '#28a745',
            'media' => '#ffc107',
            'alta' => '#fd7e14',
            'critica' => '#dc3545'
        ];
        return $colors[$prioridad] ?? '#6c757d';
    }
    
    /**
     * Obtiene clase CSS según prioridad
     */
    public static function getPriorityClass(string $prioridad): string {
        $classes = [
            'baja' => 'badge-success',
            'media' => 'badge-warning',
            'alta' => 'badge-orange',
            'critica' => 'badge-danger'
        ];
        return $classes[$prioridad] ?? 'badge-secondary';
    }
    
    /**
     * Traduce el tipo de tarea
     */
    public static function translateTaskType(string $tipo): string {
        $types = [
            'alerta_vencimiento' => '⏰ Vencimiento',
            'alerta_stock_bajo' => '📉 Stock Bajo',
            'alerta_agotado' => '🚨 Agotado',
            'manual' => '📝 Manual'
        ];
        return $types[$tipo] ?? 'Manual';
    }
    
    /**
     * Trunca un texto
     */
    public static function truncate(string $text, int $length = 50): string {
        if (mb_strlen($text) <= $length) return $text;
        return mb_substr($text, 0, $length) . '...';
    }
    
    /**
     * Genera slug amigable para URLs
     */
    public static function slug(string $text): string {
        $text = strtolower(trim($text));
        $text = preg_replace('/[^a-z0-9\s-]/', '', $text);
        $text = preg_replace('/[\s-]+/', '-', $text);
        return $text;
    }
    
    /**
     * Obtiene parámetro GET de forma segura
     */
    public static function getParam(string $key, $default = null): mixed {
        return $_GET[$key] ?? $default;
    }
    
    /**
     * Obtiene parámetro POST de forma segura
     */
    public static function postParam(string $key, $default = null): mixed {
        return $_POST[$key] ?? $default;
    }
    
    /**
     * Verifica si es una petición POST
     */
    public static function isPost(): bool {
        return $_SERVER['REQUEST_METHOD'] === 'POST';
    }
    
    /**
     * Verifica si es una petición GET
     */
    public static function isGet(): bool {
        return $_SERVER['REQUEST_METHOD'] === 'GET';
    }
    
    /**
     * Muestra mensaje flash y lo limpia
     */
    public static function getFlash(string $key): ?string {
        if (isset($_SESSION['flash'][$key])) {
            $message = $_SESSION['flash'][$key];
            unset($_SESSION['flash'][$key]);
            return $message;
        }
        return null;
    }
    
    /**
     * Establece mensaje flash
     */
    public static function setFlash(string $key, string $message): void {
        $_SESSION['flash'][$key] = $message;
    }
    
    /**
     * Genera nombre de archivo único
     */
    public static function generateFilename(string $originalName): string {
        $ext = pathinfo($originalName, PATHINFO_EXTENSION);
        return date('YmdHis') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    }
    
    /**
     * Valida y sanitiza un array de entrada
     */
    public static function sanitizeArray(array $data, array $allowedFields): array {
        $sanitized = [];
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $sanitized[$field] = is_string($data[$field]) 
                    ? trim($data[$field]) 
                    : $data[$field];
            }
        }
        return $sanitized;
    }
    
    /**
     * Calcula días restantes hasta una fecha
     */
    public static function daysUntil(string $date): ?int {
        $target = strtotime($date);
        if (!$target) return null;
        return (int)round(($target - time()) / 86400);
    }
    
    /**
     * Verifica si una fecha está vencida
     */
    public static function isExpired(string $date): bool {
        return strtotime($date) < time();
    }
}
