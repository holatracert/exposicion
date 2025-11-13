<?php
/**
 * Enviar interacciones en tiempo real (mano levantada, reacciones, etc.)
 */

require_once __DIR__ . '/../includes/init.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

$presentacion_id = (int) ($input['presentacion_id'] ?? 0);
$tipo = $input['tipo'] ?? '';
$datos = $input['datos'] ?? [];

if (!$presentacion_id || !$tipo) {
    echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
    exit;
}

try {
    $db = Database::getInstance();
    
    // Obtener participante actual (simulado por ahora - en producción sería por sesión)
    $participante_id = $_SESSION['participante_id'] ?? null;
    
    if (!$participante_id) {
        // Crear participante temporal si no existe
        $participante_id = $db->insert('participantes', [
            'presentacion_id' => $presentacion_id,
            'nombre' => 'Participante ' . rand(1000, 9999),
            'email' => 'temp@example.com',
            'pais_codigo' => 'PY',
            'pais_nombre' => 'Paraguay',
            'fecha_conexion' => date('Y-m-d H:i:s'),
            'ultima_actividad' => date('Y-m-d H:i:s')
        ]);
    }
    
    // Guardar interacción
    $interaccion_id = $db->insert('interacciones_presentacion', [
        'presentacion_id' => $presentacion_id,
        'participante_id' => $participante_id,
        'tipo' => $tipo,
        'datos' => json_encode($datos),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
    // Actualizar última actividad del participante
    $db->update(
        'participantes',
        ['ultima_actividad' => date('Y-m-d H:i:s')],
        'id = ?',
        [$participante_id]
    );
    
    // Si es mano levantada, notificar al presentador
    if ($tipo === 'mano_levantada') {
        // Aquí podrías enviar notificación push o WebSocket
        error_log("Mano levantada por participante $participante_id en presentación $presentacion_id");
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Interacción enviada correctamente',
        'interaccion_id' => $interaccion_id
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
