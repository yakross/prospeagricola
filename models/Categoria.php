<?php
/**
 * Modelo Categoria - Gestión de categorías de insumos
 */

require_once __DIR__ . '/../core/Database.php';

class Categoria {
    
    /**
     * Obtiene todas las categorías
     */
    public static function getAll(): array {
        return Database::fetchAll(
            "SELECT * FROM categorias_insumos ORDER BY nombre ASC"
        );
    }
    
    /**
     * Obtiene una categoría por ID
     */
    public static function findById(int $id): ?array {
        return Database::fetchOne(
            "SELECT * FROM categorias_insumos WHERE id = :id",
            ['id' => $id]
        );
    }
    
    /**
     * Crea una nueva categoría
     */
    public static function create(array $data): int {
        return Database::insert('categorias_insumos', [
            'nombre' => $data['nombre'],
            'descripcion' => $data['descripcion'] ?? null,
            'icono' => $data['icono'] ?? null,
            'color' => $data['color'] ?? null
        ]);
    }
    
    /**
     * Actualiza una categoría
     */
    public static function update(int $id, array $data): bool {
        $allowed = ['nombre', 'descripcion', 'icono', 'color'];
        
        $updateData = [];
        foreach ($allowed as $field) {
            if (isset($data[$field])) {
                $updateData[$field] = $data[$field];
            }
        }
        
        if (empty($updateData)) return false;
        
        $result = Database::update('categorias_insumos', $updateData, 'id = :id', ['id' => $id]);
        return $result > 0;
    }
    
    /**
     * Elimina una categoría
     */
    public static function delete(int $id): bool {
        // Verificar si hay insumos usando esta categoría
        $count = Database::fetchOne(
            "SELECT COUNT(*) as total FROM insumos WHERE categoria_id = :id",
            ['id' => $id]
        );
        
        if ($count['total'] > 0) {
            return false; // No se puede eliminar si tiene insumos
        }
        
        $result = Database::delete('categorias_insumos', 'id = :id', ['id' => $id]);
        return $result > 0;
    }
    
    /**
     * Obtiene estadísticas por categoría
     */
    public static function getStats(): array {
        return Database::fetchAll(
            "SELECT c.id, c.nombre, COUNT(i.id) as total_insumos,
                    SUM(i.cantidad_actual) as stock_total
             FROM categorias_insumos c
             LEFT JOIN insumos i ON c.id = i.categoria_id
             GROUP BY c.id, c.nombre
             ORDER BY c.nombre"
        );
    }
}
