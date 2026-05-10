<?php
/**
 * Clase Alertas - Sistema de alertas automáticas
 * Genera tareas automáticas basadas en inventario
 */

require_once __DIR__ . '/Database.php';

class Alertas {
    
    /**
     * Genera todas las alertas automáticas para el usuario
     */
    public static function generar(int $usuarioId): void {
        self::alertasVencimiento($usuarioId);
        self::alertasStockBajo($usuarioId);
        self::alertasAgotado($usuarioId);
    }
    
    /**
     * Genera alertas de vencimiento (30 días antes)
     */
    private static function alertasVencimiento(int $usuarioId): void {
        $sql = "
            SELECT i.id, i.nombre, i.fecha_vencimiento, i.usuario_id
            FROM insumos i
            WHERE i.fecha_vencimiento IS NOT NULL
            AND DATEDIFF(i.fecha_vencimiento, CURDATE()) <= 30
            AND DATEDIFF(i.fecha_vencimiento, CURDATE()) > 0
            AND i.usuario_id = :usuario_id
            AND NOT EXISTS (
                SELECT 1 FROM tareas t 
                WHERE t.insumo_id = i.id 
                AND t.tipo_tarea = 'alerta_vencimiento'
                AND t.estado != 'completada'
            )
        ";
        
        $insumos = Database::fetchAll($sql, ['usuario_id' => $usuarioId]);
        
        foreach ($insumos as $insumo) {
            $diasRestantes = (int)round((strtotime($insumo['fecha_vencimiento']) - time()) / 86400);
            $titulo = "⚠️ Insumo próximo a vencer: " . $insumo['nombre'];
            $descripcion = "Este insumo vencerá en {$diasRestantes} días. Por favor, utilícelo pronto o gestione su reposición.";
            
            Database::insert('tareas', [
                'titulo' => $titulo,
                'descripcion' => $descripcion,
                'tipo_tarea' => 'alerta_vencimiento',
                'insumo_id' => $insumo['id'],
                'prioridad' => 'alta',
                'fecha_vencimiento' => $insumo['fecha_vencimiento'],
                'usuario_asignado' => $insumo['usuario_id'],
                'creado_por' => $usuarioId,
                'estado' => 'pendiente',
                'fecha_creacion' => date('Y-m-d H:i:s')
            ]);
        }
    }
    
    /**
     * Genera alertas de stock bajo
     */
    private static function alertasStockBajo(int $usuarioId): void {
        $sql = "
            SELECT i.id, i.nombre, i.cantidad_actual, i.cantidad_minima, i.unidad_medida, i.usuario_id
            FROM insumos i
            WHERE i.cantidad_actual <= i.cantidad_minima
            AND i.cantidad_actual > 0
            AND i.usuario_id = :usuario_id
            AND NOT EXISTS (
                SELECT 1 FROM tareas t 
                WHERE t.insumo_id = i.id 
                AND t.tipo_tarea = 'alerta_stock_bajo'
                AND t.estado != 'completada'
            )
        ";
        
        $insumos = Database::fetchAll($sql, ['usuario_id' => $usuarioId]);
        
        foreach ($insumos as $insumo) {
            $titulo = "📉 Stock bajo: " . $insumo['nombre'];
            $descripcion = "El insumo tiene {$insumo['cantidad_actual']} {$insumo['unidad_medida']}. Cantidad mínima: {$insumo['cantidad_minima']} {$insumo['unidad_medida']}. Se recomienda reabastecer.";
            
            Database::insert('tareas', [
                'titulo' => $titulo,
                'descripcion' => $descripcion,
                'tipo_tarea' => 'alerta_stock_bajo',
                'insumo_id' => $insumo['id'],
                'prioridad' => 'media',
                'usuario_asignado' => $insumo['usuario_id'],
                'creado_por' => $usuarioId,
                'estado' => 'pendiente',
                'fecha_creacion' => date('Y-m-d H:i:s')
            ]);
        }
    }
    
    /**
     * Genera alertas de insumo agotado
     */
    private static function alertasAgotado(int $usuarioId): void {
        $sql = "
            SELECT i.id, i.nombre, i.usuario_id
            FROM insumos i
            WHERE i.cantidad_actual = 0
            AND i.usuario_id = :usuario_id
            AND NOT EXISTS (
                SELECT 1 FROM tareas t 
                WHERE t.insumo_id = i.id 
                AND t.tipo_tarea = 'alerta_agotado'
                AND t.estado != 'completada'
            )
        ";
        
        $insumos = Database::fetchAll($sql, ['usuario_id' => $usuarioId]);
        
        foreach ($insumos as $insumo) {
            $titulo = "🚨 Insumo agotado: " . $insumo['nombre'];
            $descripcion = "Este insumo está completamente agotado. Es urgente realizar su reabastecimiento.";
            
            Database::insert('tareas', [
                'titulo' => $titulo,
                'descripcion' => $descripcion,
                'tipo_tarea' => 'alerta_agotado',
                'insumo_id' => $insumo['id'],
                'prioridad' => 'critica',
                'usuario_asignado' => $insumo['usuario_id'],
                'creado_por' => $usuarioId,
                'estado' => 'pendiente',
                'fecha_creacion' => date('Y-m-d H:i:s')
            ]);
        }
    }
    
    /**
     * Obtiene estadísticas de alertas
     */
    public static function getEstadisticas(int $usuarioId, bool $esAdmin = false): array {
        $where = $esAdmin ? "" : "AND usuario_asignado = :usuario_id";
        $params = $esAdmin ? [] : ['usuario_id' => $usuarioId];
        
        $sql = "
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN estado='pendiente' THEN 1 ELSE 0 END) as pendientes,
                SUM(CASE WHEN prioridad='critica' AND estado='pendiente' THEN 1 ELSE 0 END) as criticas,
                SUM(CASE WHEN prioridad='alta' AND estado='pendiente' THEN 1 ELSE 0 END) as altas
            FROM tareas
            WHERE 1=1 {$where}
        ";
        
        return Database::fetchOne($sql, $params) ?? [
            'total' => 0,
            'pendientes' => 0,
            'criticas' => 0,
            'altas' => 0
        ];
    }
}
