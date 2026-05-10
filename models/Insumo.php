<?php
/**
 * Modelo Insumo - Gestión de insumos agrícolas
 */

require_once __DIR__ . '/../core/Database.php';

class Insumo {
    
    /**
     * Obtiene un insumo por ID
     */
    public static function findById(int $id): ?array {
        return Database::fetchOne(
            "SELECT i.*, c.nombre as categoria_nombre, u.nombre as usuario_nombre,
                    DATEDIFF(i.fecha_vencimiento, CURDATE()) as dias_vencimiento
             FROM insumos i
             LEFT JOIN categorias_insumos c ON i.categoria_id = c.id
             LEFT JOIN usuarios u ON i.usuario_id = u.id
             WHERE i.id = :id",
            ['id' => $id]
        );
    }
    
    /**
     * Obtiene todos los insumos con filtros opcionales
     */
    public static function getAll(array $filters = []): array {
        $where = ["1=1"];
        $params = [];
        
        if (!empty($filters['usuario_id'])) {
            $where[] = "i.usuario_id = :usuario_id";
            $params['usuario_id'] = $filters['usuario_id'];
        }
        
        if (!empty($filters['categoria_id'])) {
            $where[] = "i.categoria_id = :categoria_id";
            $params['categoria_id'] = $filters['categoria_id'];
        }
        
        if (!empty($filters['estado'])) {
            switch ($filters['estado']) {
                case 'agotado':
                    $where[] = "i.cantidad_actual = 0";
                    break;
                case 'stock_bajo':
                    $where[] = "i.cantidad_actual <= i.cantidad_minima AND i.cantidad_actual > 0";
                    break;
                case 'ok':
                    $where[] = "i.cantidad_actual > i.cantidad_minima";
                    break;
            }
        }
        
        $whereClause = implode(' AND ', $where);
        
        $sql = "SELECT i.*, c.nombre as categoria_nombre, u.nombre as usuario_nombre,
                       DATEDIFF(i.fecha_vencimiento, CURDATE()) as dias_vencimiento
                FROM insumos i
                LEFT JOIN categorias_insumos c ON i.categoria_id = c.id
                LEFT JOIN usuarios u ON i.usuario_id = u.id
                WHERE {$whereClause}
                ORDER BY i.fecha_actualizacion DESC";
        
        return Database::fetchAll($sql, $params);
    }
    
    /**
     * Cuenta insumos con filtros
     */
    public static function count(array $filters = []): int {
        $where = ["1=1"];
        $params = [];
        
        if (!empty($filters['usuario_id'])) {
            $where[] = "usuario_id = :usuario_id";
            $params['usuario_id'] = $filters['usuario_id'];
        }
        
        $whereClause = implode(' AND ', $where);
        
        $sql = "SELECT COUNT(*) as total FROM insumos WHERE {$whereClause}";
        $result = Database::fetchOne($sql, $params);
        
        return (int)($result['total'] ?? 0);
    }
    
    /**
     * Cuenta insumos agotados
     */
    public static function countAgotados(int $usuarioId = 0): int {
        $sql = $usuarioId 
            ? "SELECT COUNT(*) as total FROM insumos WHERE cantidad_actual = 0 AND usuario_id = :usuario_id"
            : "SELECT COUNT(*) as total FROM insumos WHERE cantidad_actual = 0";
        
        $params = $usuarioId ? ['usuario_id' => $usuarioId] : [];
        $result = Database::fetchOne($sql, $params);
        
        return (int)($result['total'] ?? 0);
    }
    
    /**
     * Cuenta insumos con stock bajo
     */
    public static function countStockBajo(int $usuarioId = 0): int {
        $sql = $usuarioId
            ? "SELECT COUNT(*) as total FROM insumos WHERE cantidad_actual <= cantidad_minima AND cantidad_actual > 0 AND usuario_id = :usuario_id"
            : "SELECT COUNT(*) as total FROM insumos WHERE cantidad_actual <= cantidad_minima AND cantidad_actual > 0";
        
        $params = $usuarioId ? ['usuario_id' => $usuarioId] : [];
        $result = Database::fetchOne($sql, $params);
        
        return (int)($result['total'] ?? 0);
    }
    
    /**
     * Crea un nuevo insumo
     */
    public static function create(array $data): int {
        $insumoData = [
            'nombre' => $data['nombre'],
            'categoria_id' => $data['categoria_id'],
            'cantidad_actual' => $data['cantidad_actual'],
            'unidad_medida' => $data['unidad_medida'],
            'cantidad_minima' => $data['cantidad_minima'],
            'precio_unitario' => $data['precio_unitario'] ?? 0,
            'fecha_compra' => $data['fecha_compra'] ?? null,
            'fecha_vencimiento' => $data['fecha_vencimiento'] ?? null,
            'proveedor' => $data['proveedor'] ?? null,
            'ubicacion' => $data['ubicacion'] ?? null,
            'descripcion' => $data['descripcion'] ?? null,
            'usuario_id' => $data['usuario_id'],
            'fecha_registro' => date('Y-m-d H:i:s'),
            'fecha_actualizacion' => date('Y-m-d H:i:s')
        ];
        
        $id = Database::insert('insumos', $insumoData);
        
        // Registrar movimiento de entrada
        self::registrarMovimiento($id, 'entrada', $data['cantidad_actual'], 'Compra inicial', $data['usuario_id']);
        
        return $id;
    }
    
    /**
     * Actualiza un insumo
     */
    public static function update(int $id, array $data): bool {
        $allowed = [
            'nombre', 'categoria_id', 'cantidad_actual', 'unidad_medida',
            'cantidad_minima', 'precio_unitario', 'fecha_compra',
            'fecha_vencimiento', 'proveedor', 'ubicacion', 'descripcion'
        ];
        
        $updateData = [];
        foreach ($allowed as $field) {
            if (isset($data[$field])) {
                $updateData[$field] = $data[$field];
            }
        }
        
        if (empty($updateData)) return false;
        
        $updateData['fecha_actualizacion'] = date('Y-m-d H:i:s');
        
        $result = Database::update('insumos', $updateData, 'id = :id', ['id' => $id]);
        return $result > 0;
    }
    
    /**
     * Elimina un insumo
     */
    public static function delete(int $id): bool {
        // Eliminar movimientos relacionados primero
        Database::delete('movimientos_inventario', 'insumo_id = :id', ['id' => $id]);
        
        // Eliminar tareas relacionadas
        Database::delete('tareas', 'insumo_id = :id', ['id' => $id]);
        
        // Eliminar insumo
        $result = Database::delete('insumos', 'id = :id', ['id' => $id]);
        return $result > 0;
    }
    
    /**
     * Registra un movimiento de inventario
     */
    public static function registrarMovimiento(int $insumoId, string $tipo, float $cantidad, string $motivo, int $usuarioId): int {
        $movData = [
            'insumo_id' => $insumoId,
            'tipo_movimiento' => $tipo,
            'cantidad' => $cantidad,
            'motivo' => $motivo,
            'usuario_id' => $usuarioId,
            'fecha_movimiento' => date('Y-m-d H:i:s')
        ];
        
        return Database::insert('movimientos_inventario', $movData);
    }
    
    /**
     * Procesa una entrada o salida de inventario
     */
    public static function procesarMovimiento(int $insumoId, string $tipo, float $cantidad, string $motivo, int $usuarioId): array {
        $insumo = self::findById($insumoId);
        
        if (!$insumo) {
            return ['success' => false, 'message' => 'Insumo no encontrado'];
        }
        
        $cantidadActual = (float)$insumo['cantidad_actual'];
        
        if ($tipo === 'salida') {
            $nuevaCantidad = $cantidadActual - $cantidad;
            if ($nuevaCantidad < 0) {
                return ['success' => false, 'message' => 'No hay suficiente stock para esta salida'];
            }
        } else {
            $nuevaCantidad = $cantidadActual + $cantidad;
        }
        
        try {
            Database::beginTransaction();
            
            // Registrar movimiento
            self::registrarMovimiento($insumoId, $tipo, $cantidad, $motivo, $usuarioId);
            
            // Actualizar cantidad
            self::update($insumoId, ['cantidad_actual' => $nuevaCantidad]);
            
            Database::commit();
            
            return ['success' => true, 'nueva_cantidad' => $nuevaCantidad];
            
        } catch (Exception $e) {
            Database::rollback();
            return ['success' => false, 'message' => 'Error al procesar el movimiento'];
        }
    }
    
    /**
     * Obtiene historial de movimientos
     */
    public static function getMovimientos(int $insumoId = 0, int $limit = 50): array {
        $where = $insumoId ? "WHERE m.insumo_id = :insumo_id" : "";
        $params = $insumoId ? ['insumo_id' => $insumoId] : [];
        
        $sql = "SELECT m.*, i.nombre as insumo_nombre, u.nombre as usuario_nombre
                FROM movimientos_inventario m
                LEFT JOIN insumos i ON m.insumo_id = i.id
                LEFT JOIN usuarios u ON m.usuario_id = u.id
                {$where}
                ORDER BY m.fecha_movimiento DESC
                LIMIT {$limit}";
        
        return Database::fetchAll($sql, $params);
    }
    
    /**
     * Obtiene insumos próximos a vencer
     */
    public static function getProximosAVencer(int $dias = 30, int $usuarioId = 0): array {
        $where = $usuarioId ? "AND i.usuario_id = :usuario_id" : "";
        $params = $usuarioId ? ['usuario_id' => $usuarioId] : [];
        
        $sql = "SELECT i.*, c.nombre as categoria_nombre, u.nombre as usuario_nombre,
                       DATEDIFF(i.fecha_vencimiento, CURDATE()) as dias_restantes
                FROM insumos i
                LEFT JOIN categorias_insumos c ON i.categoria_id = c.id
                LEFT JOIN usuarios u ON i.usuario_id = u.id
                WHERE i.fecha_vencimiento IS NOT NULL
                AND DATEDIFF(i.fecha_vencimiento, CURDATE()) <= :dias
                AND DATEDIFF(i.fecha_vencimiento, CURDATE()) > 0
                {$where}
                ORDER BY i.fecha_vencimiento ASC";
        
        $params['dias'] = $dias;
        
        return Database::fetchAll($sql, $params);
    }
}
