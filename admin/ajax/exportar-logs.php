<?php
/**
 * AJAX - Exportar logs a CSV
 */

define('ADMIN_AREA', true);
require_once __DIR__ . '/../../includes/init.php';

if (!estaAutenticado()) {
    die('No autenticado');
}

$usuario = usuarioActual();
if ($usuario['rol_nivel'] < 80) {
    die('Sin permisos');
}

$auditoriaHelper = new AuditoriaHelper();

// Obtener filtros de la URL
$filtros = [
    'grupo_id' => $_SESSION['grupo_id']
];

if (!empty($_GET['accion'])) $filtros['accion'] = $_GET['accion'];
if (!empty($_GET['usuario_id'])) $filtros['usuario_id'] = $_GET['usuario_id'];
if (!empty($_GET['severidad'])) $filtros['severidad'] = $_GET['severidad'];
if (!empty($_GET['fecha_desde'])) $filtros['fecha_desde'] = $_GET['fecha_desde'];
if (!empty($_GET['fecha_hasta'])) $filtros['fecha_hasta'] = $_GET['fecha_hasta'];

// Exportar
$filename = $auditoriaHelper->exportarLogsCSV($filtros);

// Descargar archivo
$filepath = LOGS_PATH . '/' . $filename;

if (file_exists($filepath)) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . filesize($filepath));
    readfile($filepath);
    
    // Eliminar archivo temporal
    unlink($filepath);
} else {
    die('Error al generar archivo');
}

