<?php
/**
 * Modelo Tarea - Gestión de tareas y alertas
 */

require_once __DIR__ . '/../core/Database.php';

class Tarea {
    
    /**
     * Obtiene una tarea por ID
     */
    public static function findById(int $id): ?array {
        return Database::fetchOne(
            "SELECT t.*, i.nombre as insumo_nombre, u.nombre as usuario_nombre,
                    c.nombre as creador_nombre
             FROM tareas t
             LEFT JOIN insumos i ON t.insumo_id = i.id
             LEFT JOIN usuarios u ON t.usuario_asignado = u.id
             LEFT JOIN usuarios c ON t.creado_por = c.id
             WHERE t.id = :id",
            ['id' => $id]
        );
    }
    
    /**
     * Obtiene todas las tareas con filtros
     */
    public static function getAll(array $filters = []): array {
        $where = ["1=1"];
        $params = [];
        
        if (!empty($filters['usuario_asignado'])) {
            $where[] = "t.usuario_asignado = :usuario_asignado";
            $params['usuario_asignado'] = $filters['usuario_asignado'];
        }
        
        if (!empty($filters['estado'])) {
            $where[] = "t.estado = :estado";
            $params['estado'] = $filters['estado'];
        }
        
        if (!empty($filters['tipo_tarea'])) {
            $where[] = "t.tipo_tarea = :tipo_tarea";
            $params['tipo_tarea'] = $filters['tipo_tarea'];
        }
        
        if (!empty($filters['prioridad'])) {
            $where[] = "t.prioridad = :prioridad";
            $params['prioridad'] = $filters['prioridad'];
        }
        
        $whereClause = implode(' AND ', $where);
        
        $sql = "SELECT t.*, i.nombre as insumo_nombre, u.nombre as usuario_nombre,
                       c.nombre as creador_nombre
                FROM tareas t
                LEFT JOIN insumos i ON t.insumo_id = i.id
                LEFT JOIN usuarios u ON t.usuario_asignado = u.id
                LEFT JOIN usuarios c ON t.creado_por = c.id
                WHERE {$whereClause}
                ORDER BY 
                    CASE t.estado
                        WHEN 'pendiente' THEN 1
                        WHEN 'en_proceso' THEN 2
                        WHEN 'completada' THEN 3
                    END,
                    CASE t.prioridad
                        WHEN 'critica' THEN 1
                        WHEN 'alta' THEN 2
                        WHEN 'media' THEN 3
                        WHEN 'baja' THEN 4
                    END,
                    t.fecha_creacion DESC";
        
        return Database::fetchAll($sql, $params);
    }
    
    /**
     * Cuenta tareas con filtros
     */
    public static function count(array $filters = []): array {
        $where = ["1=1"];
        $params = [];
        
        if (!empty($filters['usuario_asignado'])) {
            $where[] = "usuario_asignado = :usuario_asignado";
            $params['usuario_asignado'] = $filters['usuario_asignado'];
        }
        
        if (!empty($filters['estado'])) {
            $where[] = "estado = :estado";
            $params['estado'] = $filters['estado'];
        }
        
        $whereClause = implode(' AND ', $where);
        
        $sql = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN estado='pendiente' THEN 1 ELSE 0 END) as pendientes,
                    SUM(CASE WHEN estado='en_proceso' THEN 1 ELSE 0 END) as en_proceso,
                    SUM(CASE WHEN estado='completada' THEN 1 ELSE 0 END) as completadas,
                    SUM(CASE WHEN prioridad='critica' AND estado='pendiente' THEN 1 ELSE 0 END) as criticas
                FROM tareas
                WHERE {$whereClause}";
        
        return Database::fetchOne($sql, $params) ?? [
            'total' => 0, 'pendientes' => 0, 'en_proceso' => 0, 
            'completadas' => 0, 'criticas' => 0
        ];
    }
    
    /**
     * Crea una nueva tarea
     */
    public static function create(array $data): int {
        $tareaData = [
            'titulo' => $data['titulo'],
            'descripcion' => $data['descripcion'] ?? null,
            'tipo_tarea' => $data['tipo_tarea'] ?? 'manual',
            'prioridad' => $data['prioridad'] ?? 'media',
            'fecha_inicio' => $data['fecha_inicio'] ?? null,
            'fecha_vencimiento' => $data['fecha_vencimiento'] ?? null,
            'usuario_asignado' => $data['usuario_asignado'],
            'creado_por' => $data['creado_por'],
            'insumo_id' => $data['insumo_id'] ?? null,
            'estado' => 'pendiente',
            'fecha_creacion' => date('Y-m-d H:i:s')
        ];
        
        return Database::insert('tareas', $tareaData);
    }
    
    /**
     * Actualiza una tarea
     */
    public static function update(int $id, array $data): bool {
        $allowed = ['titulo', 'descripcion', 'prioridad', 'estado', 'fecha_inicio', 'fecha_vencimiento'];
        
        $updateData = [];
        foreach ($allowed as $field) {
            if (isset($data[$field])) {
                $updateData[$field] = $data[$field];
            }
        }
        
        if (empty($updateData)) return false;
        
        $result = Database::update('tareas', $updateData, 'id = :id', ['id' => $id]);
        return $result > 0;
    }
    
    /**
     * Cambia el estado de una tarea
     */
    public static function cambiarEstado(int $id, string $estado): bool {
        $validos = ['pendiente', 'en_proceso', 'completada', 'cancelada'];
        if (!in_array($estado, $validos)) return false;
        
        $result = Database::update('tareas', ['estado' => $estado], 'id = :id', ['id' => $id]);
        return $result > 0;
    }
    
    /**
     * Elimina una tarea
     */
    public static function delete(int $id): bool {
        $result = Database::delete('tareas', 'id = :id', ['id' => $id]);
        return $result > 0;
    }
    
    /**
     * Obtiene alertas críticas y altas pendientes
     */
    public static function getAlertasCriticas(int $usuarioId = 0, int $limit = 10): array {
        $where = "WHERE t.estado = 'pendiente' AND t.prioridad IN ('critica', 'alta')";
        $params = [];
        
        if ($usuarioId) {
            $where .= " AND t.usuario_asignado = :usuario_id";
            $params['usuario_id'] = $usuarioId;
        }
        
        $sql = "SELECT t.*, i.nombre as insumo_nombre, u.nombre as usuario_nombre
                FROM tareas t
                LEFT JOIN insumos i ON t.insumo_id = i.id
                LEFT JOIN usuarios u ON t.usuario_asignado = u.id
                {$where}
                ORDER BY 
                    CASE t.prioridad
                        WHEN 'critica' THEN 1
                        WHEN 'alta' THEN 2
                    END,
                    t.fecha_creacion DESC
                LIMIT :limit";
        
        $params['limit'] = $limit;
        
        return Database::fetchAll($sql, $params);
    }
    
    /**
     * Completar tareas automáticamente al reabastecer
     */
    public static function completarAlertasStock(int $insumoId): void {
        Database::query(
            "UPDATE tareas SET estado = 'completada' 
             WHERE insumo_id = :insumo_id 
             AND tipo_tarea IN ('alerta_stock_bajo', 'alerta_agotado')
             AND estado != 'completada'",
            ['insumo_id' => $insumoId]
        );
    }
}
