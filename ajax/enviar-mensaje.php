<?php
/**
 * AJAX - Enviar mensaje al chat
 */

require_once __DIR__ . '/../includes/init.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonError('Método no permitido', 405);
}

$presentacion_id = (int) ($_POST['presentacion_id'] ?? 0);
$participante_id = (int) ($_POST['participante_id'] ?? 0);
$mensaje = sanitizar($_POST['mensaje'] ?? '');

if (!$presentacion_id || !$participante_id || empty($mensaje)) {
    jsonError('Datos incompletos');
}

$db = Database::getInstance();

// Obtener nombre del participante
$participante = $db->fetchOne(
    "SELECT nombre FROM participantes WHERE id = ?",
    [$participante_id]
);

if (!$participante) {
    jsonError('Participante no encontrado', 404);
}

try {
    // Insertar mensaje
    $mensaje_id = $db->insert('mensajes_chat', [
        'presentacion_id' => $presentacion_id,
        'participante_id' => $participante_id,
        'nombre_remitente' => $participante['nombre'],
        'mensaje' => $mensaje,
        'tipo' => 'mensaje'
    ]);
    
    jsonSuccess([
        'mensaje_id' => $mensaje_id,
        'mensaje' => 'Mensaje enviado correctamente'
    ]);
    
} catch (Exception $e) {
    jsonError('Error al enviar mensaje: ' . $e->getMessage(), 500);
}

