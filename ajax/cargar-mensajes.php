<?php
/**
 * AJAX - Cargar mensajes del chat
 */

require_once __DIR__ . '/../includes/init.php';

header('Content-Type: application/json');

$presentacion_id = (int) ($_GET['presentacion_id'] ?? 0);

if (!$presentacion_id) {
    jsonError('ID de presentación no válido');
}

$db = Database::getInstance();

// Obtener últimos 50 mensajes
$mensajes = $db->fetchAll(
    "SELECT * FROM mensajes_chat 
     WHERE presentacion_id = ? 
     ORDER BY created_at DESC 
     LIMIT 50",
    [$presentacion_id]
);

// Formatear mensajes
$mensajes_formateados = [];
foreach (array_reverse($mensajes) as $msg) {
    $mensajes_formateados[] = [
        'id' => $msg['id'],
        'nombre_remitente' => $msg['nombre_remitente'],
        'mensaje' => e($msg['mensaje']),
        'tipo' => $msg['tipo'],
        'tiempo' => tiempoRelativo($msg['created_at']),
        'destacado' => (bool) $msg['destacado']
    ];
}

jsonSuccess([
    'mensajes' => $mensajes_formateados,
    'total' => count($mensajes_formateados)
]);

