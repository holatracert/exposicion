<?php
/**
 * Servidor de Señalización WebRTC
 * Maneja las ofertas, respuestas y ICE candidates para WebRTC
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

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$presentacion_id = (int) ($_POST['presentacion_id'] ?? $_GET['presentacion_id'] ?? 0);

if (!$presentacion_id) {
    http_response_code(400);
    echo json_encode(['error' => 'ID de presentación requerido']);
    exit;
}

// Verificar que el usuario tiene acceso a la presentación
$presentacion = $db->fetchOne(
    "SELECT p.*, u.nombre as presentador_nombre 
     FROM presentaciones p
     LEFT JOIN usuarios u ON p.usuario_id = u.id
     WHERE p.id = ? AND p.estado IN ('publicada', 'en_vivo')",
    [$presentacion_id]
);

if (!$presentacion) {
    http_response_code(404);
    echo json_encode(['error' => 'Presentación no encontrada']);
    exit;
}

try {
    switch ($action) {
        case 'join':
            handleJoin($db, $usuario, $presentacion_id);
            break;
            
        case 'offer':
            handleOffer($db, $usuario, $presentacion_id);
            break;
            
        case 'answer':
            handleAnswer($db, $usuario, $presentacion_id);
            break;
            
        case 'ice-candidate':
            handleIceCandidate($db, $usuario, $presentacion_id);
            break;
            
        case 'leave':
            handleLeave($db, $usuario, $presentacion_id);
            break;
            
        case 'get-participants':
            getParticipants($db, $presentacion_id);
            break;
            
        default:
            http_response_code(400);
            echo json_encode(['error' => 'Acción no válida']);
    }
} catch (Exception $e) {
    error_log('Error en WebRTC signaling: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Error interno del servidor']);
}

function handleJoin($db, $usuario, $presentacion_id) {
    // Registrar o actualizar participación
    $existing = $db->fetchOne(
        "SELECT * FROM participantes_webrtc 
         WHERE presentacion_id = ? AND usuario_id = ?",
        [$presentacion_id, $usuario['id']]
    );
    
    if ($existing) {
        $db->update('participantes_webrtc', [
            'ultimo_acceso' => date('Y-m-d H:i:s'),
            'activo' => 1
        ], 'id = ?', [$existing['id']]);
    } else {
        $db->insert('participantes_webrtc', [
            'presentacion_id' => $presentacion_id,
            'usuario_id' => $usuario['id'],
            'nombre' => $usuario['nombre'] . ' ' . $usuario['apellido'],
            'rol' => $usuario['rol_nivel'] >= 50 ? 'presentador' : 'oyente',
            'activo' => 1,
            'ultimo_acceso' => date('Y-m-d H:i:s')
        ]);
    }
    
    // Obtener otros participantes activos
    $participantes = $db->fetchAll(
        "SELECT * FROM participantes_webrtc 
         WHERE presentacion_id = ? AND usuario_id != ? AND activo = 1
         ORDER BY ultimo_acceso DESC",
        [$presentacion_id, $usuario['id']]
    );
    
    echo json_encode([
        'success' => true,
        'usuario_id' => $usuario['id'],
        'participantes' => $participantes
    ]);
}

function handleOffer($db, $usuario, $presentacion_id) {
    $data = json_decode(file_get_contents('php://input'), true);
    $target_user_id = $data['target_user_id'] ?? null;
    $offer = $data['offer'] ?? null;
    
    if (!$target_user_id || !$offer) {
        http_response_code(400);
        echo json_encode(['error' => 'Datos incompletos']);
        return;
    }
    
    // Guardar oferta
    $db->insert('webrtc_signaling', [
        'presentacion_id' => $presentacion_id,
        'from_user_id' => $usuario['id'],
        'to_user_id' => $target_user_id,
        'type' => 'offer',
        'data' => json_encode($offer),
        'created_at' => date('Y-m-d H:i:s')
    ]);
    
    echo json_encode(['success' => true]);
}

function handleAnswer($db, $usuario, $presentacion_id) {
    $data = json_decode(file_get_contents('php://input'), true);
    $target_user_id = $data['target_user_id'] ?? null;
    $answer = $data['answer'] ?? null;
    
    if (!$target_user_id || !$answer) {
        http_response_code(400);
        echo json_encode(['error' => 'Datos incompletos']);
        return;
    }
    
    // Guardar respuesta
    $db->insert('webrtc_signaling', [
        'presentacion_id' => $presentacion_id,
        'from_user_id' => $usuario['id'],
        'to_user_id' => $target_user_id,
        'type' => 'answer',
        'data' => json_encode($answer),
        'created_at' => date('Y-m-d H:i:s')
    ]);
    
    echo json_encode(['success' => true]);
}

function handleIceCandidate($db, $usuario, $presentacion_id) {
    $data = json_decode(file_get_contents('php://input'), true);
    $target_user_id = $data['target_user_id'] ?? null;
    $candidate = $data['candidate'] ?? null;
    
    if (!$target_user_id || !$candidate) {
        http_response_code(400);
        echo json_encode(['error' => 'Datos incompletos']);
        return;
    }
    
    // Guardar ICE candidate
    $db->insert('webrtc_signaling', [
        'presentacion_id' => $presentacion_id,
        'from_user_id' => $usuario['id'],
        'to_user_id' => $target_user_id,
        'type' => 'ice-candidate',
        'data' => json_encode($candidate),
        'created_at' => date('Y-m-d H:i:s')
    ]);
    
    echo json_encode(['success' => true]);
}

function handleLeave($db, $usuario, $presentacion_id) {
    // Marcar como inactivo
    $db->update('participantes_webrtc', [
        'activo' => 0,
        'ultimo_acceso' => date('Y-m-d H:i:s')
    ], 'presentacion_id = ? AND usuario_id = ?', [$presentacion_id, $usuario['id']]);
    
    // Limpiar señales antiguas
    $db->delete('webrtc_signaling', 
        'presentacion_id = ? AND (from_user_id = ? OR to_user_id = ?) AND created_at < ?',
        [$presentacion_id, $usuario['id'], $usuario['id'], date('Y-m-d H:i:s', strtotime('-1 hour'))]
    );
    
    echo json_encode(['success' => true]);
}

function getParticipants($db, $presentacion_id) {
    $participantes = $db->fetchAll(
        "SELECT pw.*, u.email 
         FROM participantes_webrtc pw
         LEFT JOIN usuarios u ON pw.usuario_id = u.id
         WHERE pw.presentacion_id = ? AND pw.activo = 1
         ORDER BY pw.ultimo_acceso DESC",
        [$presentacion_id]
    );
    
    echo json_encode([
        'success' => true,
        'participantes' => $participantes
    ]);
}
?>
