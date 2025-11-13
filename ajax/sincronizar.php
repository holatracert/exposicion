<?php
/**
 * AJAX - Sincronización en tiempo real para participantes
 */

require_once __DIR__ . '/../includes/init.php';

header('Content-Type: application/json');

$presentacion_id = (int) ($_GET['presentacion_id'] ?? 0);

if (!$presentacion_id) {
    jsonError('ID de presentación no válido');
}

$db = Database::getInstance();

// Obtener estado de sincronización
$sync = $db->fetchOne(
    "SELECT * FROM sincronizacion_presentacion WHERE presentacion_id = ?",
    [$presentacion_id]
);

if (!$sync) {
    // Crear registro de sincronización si no existe
    $db->insert('sincronizacion_presentacion', [
        'presentacion_id' => $presentacion_id,
        'slide_actual' => 1,
        'esta_reproduciendo_audio' => 0
    ]);
    
    jsonSuccess([
        'slide_actual' => 1,
        'esta_reproduciendo_audio' => false,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}

jsonSuccess([
    'slide_actual' => (int) $sync['slide_actual'],
    'esta_reproduciendo_audio' => (bool) $sync['esta_reproduciendo_audio'],
    'accion' => $sync['accion'],
    'timestamp' => $sync['timestamp_cambio']
]);

