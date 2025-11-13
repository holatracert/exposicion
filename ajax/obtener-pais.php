<?php
/**
 * AJAX - Obtener información del país del participante
 */

require_once __DIR__ . '/../includes/init.php';

header('Content-Type: application/json');

$participante_id = (int) ($_GET['participante_id'] ?? 0);

if (!$participante_id) {
    jsonError('ID de participante no válido');
}

$db = Database::getInstance();
$geoHelper = new GeolocationHelper();

// Obtener participante
$participante = $db->fetchOne(
    "SELECT pais_codigo, pais_nombre FROM participantes WHERE id = ?",
    [$participante_id]
);

if (!$participante) {
    jsonError('Participante no encontrado', 404);
}

$bandera = $geoHelper->getBandera($participante['pais_codigo']);

jsonSuccess([
    'pais_codigo' => $participante['pais_codigo'],
    'pais_nombre' => $participante['pais_nombre'],
    'bandera' => $bandera
]);

