<?php
/**
 * Enviar mensajes de chat en presentaciones interactivas
 */

require_once __DIR__ . '/../includes/init.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

$presentacion_id = (int) ($input['presentacion_id'] ?? 0);
$mensaje = trim($input['mensaje'] ?? '');
$tipo = $input['tipo'] ?? 'mensaje';

if (!$presentacion_id || !$mensaje) {
    echo json_encode(['success' => false, 'message' => 'Mensaje vacío']);
    exit;
}

try {
    $db = Database::getInstance();
    
    // Obtener participante actual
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
    
    // Guardar mensaje como interacción
    $interaccion_id = $db->insert('interacciones_presentacion', [
        'presentacion_id' => $presentacion_id,
        'participante_id' => $participante_id,
        'tipo' => $tipo,
        'datos' => json_encode(['mensaje' => $mensaje]),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
    // Actualizar última actividad
    $db->update(
        'participantes',
        ['ultima_actividad' => date('Y-m-d H:i:s')],
        'id = ?',
        [$participante_id]
    );
    
    echo json_encode([
        'success' => true,
        'message' => 'Mensaje enviado correctamente',
        'interaccion_id' => $interaccion_id
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
