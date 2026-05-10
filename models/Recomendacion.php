<?php
/**
 * Modelo Recomendacion - Gestión de recomendaciones de insumos
 */

require_once __DIR__ . '/../core/Database.php';

class Recomendacion {
    
    /**
     * Obtiene todas las recomendaciones con filtros
     */
    public static function getAll(array $filters = []): array {
        $where = ["r.activo = 1"];
        $params = [];
        
        if (!empty($filters['categoria_id'])) {
            $where[] = "r.categoria_id = :categoria_id";
            $params['categoria_id'] = $filters['categoria_id'];
        }
        
        $whereClause = implode(' AND ', $where);
        
        $sql = "SELECT r.*, c.nombre as categoria_nombre
                FROM recomendaciones r
                LEFT JOIN categorias_insumos c ON r.categoria_id = c.id
                WHERE {$whereClause}
                ORDER BY c.nombre, r.nombre_insumo";
        
        return Database::fetchAll($sql, $params);
    }
    
    /**
     * Obtiene una recomendación por ID
     */
    public static function findById(int $id): ?array {
        return Database::fetchOne(
            "SELECT r.*, c.nombre as categoria_nombre
             FROM recomendaciones r
             LEFT JOIN categorias_insumos c ON r.categoria_id = c.id
             WHERE r.id = :id AND r.activo = 1",
            ['id' => $id]
        );
    }
    
    /**
     * Crea una nueva recomendación
     */
    public static function create(array $data): int {
        return Database::insert('recomendaciones', [
            'categoria_id' => $data['categoria_id'],
            'nombre_insumo' => $data['nombre_insumo'],
            'descripcion' => $data['descripcion'] ?? null,
            'uso_recomendado' => $data['uso_recomendado'] ?? null,
            'dosis_recomendada' => $data['dosis_recomendada'] ?? null,
            'frecuencia_aplicacion' => $data['frecuencia_aplicacion'] ?? null,
            'precauciones' => $data['precauciones'] ?? null,
            'activo' => 1,
            'fecha_creacion' => date('Y-m-d H:i:s')
        ]);
    }
    
    /**
     * Actualiza una recomendación
     */
    public static function update(int $id, array $data): bool {
        $allowed = [
            'categoria_id', 'nombre_insumo', 'descripcion', 'uso_recomendado',
            'dosis_recomendada', 'frecuencia_aplicacion', 'precauciones'
        ];
        
        $updateData = [];
        foreach ($allowed as $field) {
            if (isset($data[$field])) {
                $updateData[$field] = $data[$field];
            }
        }
        
        if (empty($updateData)) return false;
        
        $result = Database::update('recomendaciones', $updateData, 'id = :id', ['id' => $id]);
        return $result > 0;
    }
    
    /**
     * Elimina (desactiva) una recomendación
     */
    public static function delete(int $id): bool {
        $result = Database::update(
            'recomendaciones', 
            ['activo' => 0], 
            'id = :id', 
            ['id' => $id]
        );
        return $result > 0;
    }
    
    /**
     * Cuenta recomendaciones activas
     */
    public static function count(): int {
        $result = Database::fetchOne(
            "SELECT COUNT(*) as total FROM recomendaciones WHERE activo = 1"
        );
        return (int)($result['total'] ?? 0);
    }
    
    /**
     * Busca recomendaciones por texto
     */
    public static function search(string $query): array {
        $search = "%{$query}%";
        
        return Database::fetchAll(
            "SELECT r.*, c.nombre as categoria_nombre
             FROM recomendaciones r
             LEFT JOIN categorias_insumos c ON r.categoria_id = c.id
             WHERE r.activo = 1
             AND (r.nombre_insumo LIKE :query OR r.descripcion LIKE :query)
             ORDER BY r.nombre_insumo",
            ['query' => $search]
        );
    }
}
