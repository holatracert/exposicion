<?php
/**
 * Servidor de archivos temporales para sistemas SMB/CIFS
 */

// Obtener la ruta solicitada
$request_uri = $_SERVER['REQUEST_URI'];
$path_info = parse_url($request_uri, PHP_URL_PATH);

// Extraer la ruta del archivo
$base_path = '/exposicion/temp-uploads/';
$file_path = str_replace($base_path, '', $path_info);

// Ruta completa del archivo en el directorio temporal
$full_file_path = sys_get_temp_dir() . '/exposicion_uploads/' . $file_path;

// Verificar que el archivo existe y está dentro del directorio permitido
if (!file_exists($full_file_path) || strpos(realpath($full_file_path), sys_get_temp_dir() . '/exposicion_uploads/') !== 0) {
    http_response_code(404);
    exit('Archivo no encontrado');
}

// Obtener información del archivo
$mime_type = mime_content_type($full_file_path);
$file_size = filesize($full_file_path);
$last_modified = filemtime($full_file_path);

// Configurar headers
header('Content-Type: ' . $mime_type);
header('Content-Length: ' . $file_size);
header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $last_modified) . ' GMT');
header('Cache-Control: public, max-age=3600');

// Verificar si el cliente tiene una copia en caché
if (isset($_SERVER['HTTP_IF_MODIFIED_SINCE'])) {
    $if_modified_since = strtotime($_SERVER['HTTP_IF_MODIFIED_SINCE']);
    if ($if_modified_since >= $last_modified) {
        http_response_code(304);
        exit();
    }
}

// Enviar el archivo
readfile($full_file_path);
?>
