<?php
/**
 * Modelo User - Gestión de usuarios
 */

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Security.php';

class User {
    
    /**
     * Obtiene un usuario por ID
     */
    public static function findById(int $id): ?array {
        return Database::fetchOne(
            "SELECT u.*, p.tamano_finca, p.tipo_cultivo, p.anos_experiencia, 
                    p.nivel_tecnificacion, p.numero_trabajadores, p.observaciones
             FROM usuarios u
             LEFT JOIN perfiles_agricultor p ON u.id = p.usuario_id
             WHERE u.id = :id AND u.activo = 1",
            ['id' => $id]
        );
    }
    
    /**
     * Obtiene un usuario por email
     */
    public static function findByEmail(string $email): ?array {
        return Database::fetchOne(
            "SELECT * FROM usuarios WHERE email = :email AND activo = 1",
            ['email' => $email]
        );
    }
    
    /**
     * Obtiene todos los usuarios con paginación opcional
     */
    public static function getAll(string $rol = '', int $limit = 0, int $offset = 0): array {
        $where = $rol ? "WHERE rol = :rol AND activo = 1" : "WHERE activo = 1";
        $params = $rol ? ['rol' => $rol] : [];
        
        $sql = "SELECT * FROM usuarios {$where} ORDER BY nombre";
        
        if ($limit > 0) {
            $sql .= " LIMIT :limit OFFSET :offset";
            $params['limit'] = $limit;
            $params['offset'] = $offset;
        }
        
        return Database::fetchAll($sql, $params);
    }
    
    /**
     * Obtiene todos los agricultores
     */
    public static function getAgricultores(): array {
        return self::getAll('agricultor');
    }
    
    /**
     * Cuenta total de usuarios
     */
    public static function count(string $rol = ''): int {
        $sql = $rol 
            ? "SELECT COUNT(*) as total FROM usuarios WHERE rol = :rol AND activo = 1"
            : "SELECT COUNT(*) as total FROM usuarios WHERE activo = 1";
        
        $params = $rol ? ['rol' => $rol] : [];
        $result = Database::fetchOne($sql, $params);
        
        return (int)($result['total'] ?? 0);
    }
    
    /**
     * Actualiza datos del usuario
     */
    public static function update(int $id, array $data): bool {
        $allowed = ['nombre', 'telefono', 'direccion', 'ciudad', 'departamento', 'rol', 'activo'];
        $updateData = [];
        
        foreach ($allowed as $field) {
            if (isset($data[$field])) {
                $updateData[$field] = $data[$field];
            }
        }
        
        if (empty($updateData)) return false;
        
        $result = Database::update('usuarios', $updateData, 'id = :id', ['id' => $id]);
        return $result > 0;
    }
    
    /**
     * Actualiza o crea perfil de agricultor
     */
    public static function updatePerfil(int $usuarioId, array $data): bool {
        $existing = Database::fetchOne(
            "SELECT id FROM perfiles_agricultor WHERE usuario_id = :usuario_id",
            ['usuario_id' => $usuarioId]
        );
        
        $perfilData = [
            'tamano_finca' => $data['tamano_finca'] ?? 0,
            'tipo_cultivo' => $data['tipo_cultivo'] ?? null,
            'anos_experiencia' => $data['anos_experiencia'] ?? 0,
            'nivel_tecnificacion' => $data['nivel_tecnificacion'] ?? 'medio',
            'numero_trabajadores' => $data['numero_trabajadores'] ?? 0,
            'observaciones' => $data['observaciones'] ?? null
        ];
        
        if ($existing) {
            Database::update('perfiles_agricultor', $perfilData, 'usuario_id = :usuario_id', ['usuario_id' => $usuarioId]);
        } else {
            $perfilData['usuario_id'] = $usuarioId;
            Database::insert('perfiles_agricultor', $perfilData);
        }
        
        return true;
    }
    
    /**
     * Elimina un usuario (soft delete)
     */
    public static function delete(int $id): bool {
        $result = Database::update('usuarios', ['activo' => 0], 'id = :id', ['id' => $id]);
        return $result > 0;
    }
    
    /**
     * Cambia el rol de un usuario
     */
    public static function changeRole(int $id, string $newRole): bool {
        $validRoles = ['administrador', 'agricultor'];
        if (!in_array($newRole, $validRoles)) return false;
        
        $result = Database::update('usuarios', ['rol' => $newRole], 'id = :id', ['id' => $id]);
        return $result > 0;
    }
    
    /**
     * Obtiene estadísticas del usuario
     */
    public static function getStats(int $userId): array {
        $insumos = Database::fetchOne(
            "SELECT COUNT(*) as total FROM insumos WHERE usuario_id = :id",
            ['id' => $userId]
        );
        
        $tareas = Database::fetchOne(
            "SELECT COUNT(*) as total FROM tareas WHERE usuario_asignado = :id AND estado = 'pendiente'",
            ['id' => $userId]
        );
        
        $criticas = Database::fetchOne(
            "SELECT COUNT(*) as total FROM tareas 
             WHERE usuario_asignado = :id AND estado = 'pendiente' AND prioridad = 'critica'",
            ['id' => $userId]
        );
        
        return [
            'insumos' => (int)($insumos['total'] ?? 0),
            'tareas_pendientes' => (int)($tareas['total'] ?? 0),
            'alertas_criticas' => (int)($criticas['total'] ?? 0)
        ];
    }
}
