<?php
/**
 * Obtener interacciones recientes de una presentación
 */

require_once __DIR__ . '/../includes/init.php';

header('Content-Type: application/json');

$presentacion_id = (int) ($_GET['presentacion_id'] ?? 0);
$ultima_interaccion = $_GET['ultima_interaccion'] ?? 0;

if (!$presentacion_id) {
    echo json_encode(['success' => false, 'message' => 'ID de presentación no válido']);
    exit;
}

try {
    $db = Database::getInstance();
    
    // Obtener interacciones recientes (últimos 5 minutos)
    $where_clause = "i.presentacion_id = ? AND i.timestamp > DATE_SUB(NOW(), INTERVAL 5 MINUTE)";
    $params = [$presentacion_id];
    
    if ($ultima_interaccion > 0) {
        $where_clause .= " AND i.id > ?";
        $params[] = $ultima_interaccion;
    }
    
    $interacciones = $db->fetchAll(
        "SELECT i.id, i.tipo, i.datos, i.timestamp,
                p.nombre as participante_nombre, p.id as participante_id
         FROM interacciones_presentacion i
         LEFT JOIN participantes p ON i.participante_id = p.id
         WHERE $where_clause
         ORDER BY i.timestamp DESC
         LIMIT 50",
        $params
    );
    
    // Procesar datos JSON
    foreach ($interacciones as &$interaccion) {
        $interaccion['datos'] = json_decode($interaccion['datos'], true);
        $interaccion['tiempo_transcurrido'] = time() - strtotime($interaccion['timestamp']);
    }
    
    echo json_encode([
        'success' => true,
        'interacciones' => $interacciones,
        'total' => count($interacciones)
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
