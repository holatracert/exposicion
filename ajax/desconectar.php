<?php
/**
 * AJAX - Desconectar participante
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
    // Marcar como desconectado
    $db->update('participantes', [
        'esta_conectado' => 0,
        'hora_desconexion' => date('Y-m-d H:i:s')
    ], 'id = ?', [$participante_id]);
    
    jsonSuccess(['mensaje' => 'Desconectado correctamente']);
    
} catch (Exception $e) {
    jsonError('Error al desconectar: ' . $e->getMessage(), 500);
}

