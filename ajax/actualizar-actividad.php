<?php
/**
 * AJAX - Actualizar actividad del participante (heartbeat)
 */

require_once __DIR__ . '/../includes/init.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonError('Método no permitido', 405);
}

$participante_id = (int) ($_POST['participante_id'] ?? 0);

if (!$participante_id) {
    jsonError('ID de participante no válido');
}

$db = Database::getInstance();

try {
    // Actualizar última actividad
    $db->update('participantes', [
        'ultima_actividad' => date('Y-m-d H:i:s'),
        'esta_conectado' => 1
    ], 'id = ?', [$participante_id]);
    
    jsonSuccess(['mensaje' => 'Actividad actualizada']);
    
} catch (Exception $e) {
    jsonError('Error al actualizar actividad: ' . $e->getMessage(), 500);
}

