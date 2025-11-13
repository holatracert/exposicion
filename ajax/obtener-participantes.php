<?php
/**
 * Obtener participantes activos de una presentación
 */

require_once __DIR__ . '/../includes/init.php';

header('Content-Type: application/json');

$presentacion_id = (int) ($_GET['presentacion_id'] ?? 0);

if (!$presentacion_id) {
    echo json_encode(['success' => false, 'message' => 'ID de presentación no válido']);
    exit;
}

try {
    $db = Database::getInstance();
    
    // Obtener participantes activos (conectados en los últimos 5 minutos)
    $participantes = $db->fetchAll(
        "SELECT p.id, p.nombre, p.email, p.ultima_actividad,
                CASE 
                    WHEN p.ultima_actividad > DATE_SUB(NOW(), INTERVAL 2 MINUTE) THEN 'activo'
                    ELSE 'inactivo'
                END as estado
         FROM participantes p
         WHERE p.presentacion_id = ? 
         AND p.ultima_actividad > DATE_SUB(NOW(), INTERVAL 5 MINUTE)
         ORDER BY p.ultima_actividad DESC",
        [$presentacion_id]
    );
    
    // Contar participantes activos
    $participantes_activos = array_filter($participantes, function($p) {
        return $p['estado'] === 'activo';
    });
    
    echo json_encode([
        'success' => true,
        'participantes' => $participantes,
        'total_activos' => count($participantes_activos),
        'total_conectados' => count($participantes)
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
