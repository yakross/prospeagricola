<?php
// Configuración de la base de datos
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'prospeagricola');

// Crear conexión
function getDBConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($conn->connect_error) {
        die("Error de conexión: " . $conn->connect_error);
    }
    
    $conn->set_charset("utf8");
    return $conn;
}

// Iniciar sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Función para verificar si el usuario está logueado
function isLoggedIn() {
    return isset($_SESSION['usuario_id']);
}

// Función para obtener el rol del usuario
function getUserRole() {
    return (isset($_SESSION['usuario_rol'])) ? $_SESSION['usuario_rol'] : null;
}

// Función para verificar si es administrador
function isAdmin() {
    if (!isLoggedIn()) {
        return false;
    }
    return getUserRole() === 'administrador';
}

// Función para redirigir si no está logueado
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
    
    // Actualizar última conexión
    $conn = getDBConnection();
    $usuario_id = $_SESSION['usuario_id'];
    $conn->query("UPDATE usuarios SET ultima_conexion = NOW() WHERE id = $usuario_id");
    $conn->close();
}

// Función para requerir rol de administrador
function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: index.php?error=acceso_denegado');
        exit();
    }
}

// Función para generar alertas automáticas de insumos
function generarAlertasAutomaticas($conn) {
    $usuario_id = $_SESSION['usuario_id'];
    $fecha_actual = date('Y-m-d');
    
    // Alertas de vencimiento (30 días antes)
    $sql_vencimiento = "
        SELECT i.id, i.nombre, i.fecha_vencimiento, i.usuario_id
        FROM insumos i
        WHERE i.fecha_vencimiento IS NOT NULL
        AND DATEDIFF(i.fecha_vencimiento, '$fecha_actual') <= 30
        AND DATEDIFF(i.fecha_vencimiento, '$fecha_actual') > 0
        AND NOT EXISTS (
            SELECT 1 FROM tareas t 
            WHERE t.insumo_id = i.id 
            AND t.tipo_tarea = 'alerta_vencimiento'
            AND t.estado != 'completada'
        )
    ";
    
    $result = $conn->query($sql_vencimiento);
    while ($row = $result->fetch_assoc()) {
        $dias_restantes = round((strtotime($row['fecha_vencimiento']) - strtotime($fecha_actual)) / 86400);
        $titulo = "⚠️ Insumo próximo a vencer: " . $row['nombre'];
        $descripcion = "Este insumo vencerá en $dias_restantes días. Por favor, utilícelo pronto o gestione su reposición.";
        
        $sql_insert = "INSERT INTO tareas (titulo, descripcion, tipo_tarea, insumo_id, prioridad, fecha_vencimiento, usuario_asignado, creado_por) 
                      VALUES (?, ?, 'alerta_vencimiento', ?, 'alta', ?, ?, ?)";
        $stmt = $conn->prepare($sql_insert);
        $stmt->bind_param("ssissi", $titulo, $descripcion, $row['id'], $row['fecha_vencimiento'], $row['usuario_id'], $usuario_id);
        $stmt->execute();
    }
    
    // Alertas de stock bajo
    $sql_stock_bajo = "
        SELECT i.id, i.nombre, i.cantidad_actual, i.cantidad_minima, i.unidad_medida, i.usuario_id
        FROM insumos i
        WHERE i.cantidad_actual <= i.cantidad_minima
        AND i.cantidad_actual > 0
        AND NOT EXISTS (
            SELECT 1 FROM tareas t 
            WHERE t.insumo_id = i.id 
            AND t.tipo_tarea = 'alerta_stock_bajo'
            AND t.estado != 'completada'
        )
    ";
    
    $result = $conn->query($sql_stock_bajo);
    while ($row = $result->fetch_assoc()) {
        $titulo = "📉 Stock bajo: " . $row['nombre'];
        $descripcion = "El insumo tiene {$row['cantidad_actual']} {$row['unidad_medida']}. Cantidad mínima: {$row['cantidad_minima']} {$row['unidad_medida']}. Se recomienda reabastecer.";
        
        $sql_insert = "INSERT INTO tareas (titulo, descripcion, tipo_tarea, insumo_id, prioridad, usuario_asignado, creado_por) 
                      VALUES (?, ?, 'alerta_stock_bajo', ?, 'media', ?, ?)";
        $stmt = $conn->prepare($sql_insert);
        $stmt->bind_param("ssiii", $titulo, $descripcion, $row['id'], $row['usuario_id'], $usuario_id);
        $stmt->execute();
    }
    
    // Alertas de insumo agotado
    $sql_agotado = "
        SELECT i.id, i.nombre, i.usuario_id
        FROM insumos i
        WHERE i.cantidad_actual = 0
        AND NOT EXISTS (
            SELECT 1 FROM tareas t 
            WHERE t.insumo_id = i.id 
            AND t.tipo_tarea = 'alerta_agotado'
            AND t.estado != 'completada'
        )
    ";
    
    $result = $conn->query($sql_agotado);
    while ($row = $result->fetch_assoc()) {
        $titulo = "🚨 Insumo agotado: " . $row['nombre'];
        $descripcion = "Este insumo está completamente agotado. Es urgente realizar su reabastecimiento.";
        
        $sql_insert = "INSERT INTO tareas (titulo, descripcion, tipo_tarea, insumo_id, prioridad, usuario_asignado, creado_por) 
                      VALUES (?, ?, 'alerta_agotado', ?, 'critica', ?, ?)";
        $stmt = $conn->prepare($sql_insert);
        $stmt->bind_param("ssiii", $titulo, $descripcion, $row['id'], $row['usuario_id'], $usuario_id);
        $stmt->execute();
    }
}

// Función para formatear fecha en español
function formatearFecha($fecha) {
    if (!$fecha) return '-';
    $timestamp = strtotime($fecha);
    return date('d/m/Y', $timestamp);
}

// Función para obtener color según prioridad
function getColorPrioridad($prioridad) {
    $colores = [
        'baja' => '#28a745',
        'media' => '#ffc107',
        'alta' => '#fd7e14',
        'critica' => '#dc3545'
    ];
    return $colores[$prioridad] ?? '#6c757d';
}
?>