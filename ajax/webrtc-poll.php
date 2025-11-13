<?php
/**
 * Polling para señales WebRTC
 * Obtiene señales pendientes para un usuario
 */

require_once '../includes/init.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

$db = Database::getInstance();
$usuario = usuarioActual();

if (!$usuario) {
    http_response_code(401);
    echo json_encode(['error' => 'No autenticado']);
    exit;
}

$presentacion_id = (int) ($_GET['presentacion_id'] ?? $_POST['presentacion_id'] ?? 0);
$last_check = $_GET['last_check'] ?? $_POST['last_check'] ?? date('Y-m-d H:i:s', strtotime('-1 minute'));

if (!$presentacion_id) {
    http_response_code(400);
    echo json_encode(['error' => 'ID de presentación requerido']);
    exit;
}

try {
    // Obtener señales pendientes para este usuario
    $signals = $db->fetchAll(
        "SELECT s.*, u.nombre as from_user_name 
         FROM webrtc_signaling s
         LEFT JOIN usuarios u ON s.from_user_id = u.id
         WHERE s.presentacion_id = ? 
         AND s.to_user_id = ? 
         AND s.created_at > ?
         ORDER BY s.created_at ASC",
        [$presentacion_id, $usuario['id'], $last_check]
    );
    
    // Obtener participantes activos
    $participantes = $db->fetchAll(
        "SELECT * FROM participantes_webrtc 
         WHERE presentacion_id = ? AND usuario_id != ? AND activo = 1
         ORDER BY ultimo_acceso DESC",
        [$presentacion_id, $usuario['id']]
    );
    
    // Limpiar señales antiguas (más de 1 hora)
    $db->delete('webrtc_signaling', 
        'created_at < ?',
        [date('Y-m-d H:i:s', strtotime('-1 hour'))]
    );
    
    // Limpiar participantes inactivos (más de 5 minutos)
    $db->delete('participantes_webrtc', 
        'activo = 0 AND ultimo_acceso < ?',
        [date('Y-m-d H:i:s', strtotime('-5 minutes'))]
    );
    
    echo json_encode([
        'success' => true,
        'signals' => $signals,
        'participantes' => $participantes,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    error_log('Error en WebRTC poll: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Error interno del servidor']);
}
?>
