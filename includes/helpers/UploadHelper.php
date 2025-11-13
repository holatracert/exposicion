<?php
/**
 * Clase UploadHelper - Gestión de carga de archivos
 */

class UploadHelper {
    private $db;
    private $grupoHelper;
    
    public function __construct() {
        $this->db = Database::getInstance();
        $this->grupoHelper = new GrupoHelper();
        
        // Limpiar archivos temporales huérfanos al inicializar
        $this->limpiarArchivosTemporales();
    }
    
    /**
     * Sube una imagen
     */
    public function subirImagen($archivo, $carpeta = 'images') {
        return $this->subirArchivo($archivo, $carpeta, ALLOWED_IMAGE_EXTENSIONS);
    }
    
    /**
     * Sube un audio
     */
    public function subirAudio($archivo, $carpeta = 'audio') {
        return $this->subirArchivo($archivo, $carpeta, ALLOWED_AUDIO_EXTENSIONS);
    }
    
    /**
     * Sube un archivo genérico
     */
    public function subirArchivo($archivo, $carpeta, $extensiones_permitidas) {
        try {
            // Verificar que se haya subido el archivo
            if (!isset($archivo) || $archivo['error'] !== UPLOAD_ERR_OK) {
                throw new Exception('Error al subir el archivo');
            }
            
            // Verificar tamaño
            if ($archivo['size'] > MAX_FILE_SIZE) {
                throw new Exception('El archivo excede el tamaño máximo permitido de ' . (MAX_FILE_SIZE / 1024 / 1024) . 'MB');
            }
            
            // Obtener extensión
            $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
            
            // Verificar extensión
            if (!in_array($extension, $extensiones_permitidas)) {
                throw new Exception('Tipo de archivo no permitido. Extensiones permitidas: ' . implode(', ', $extensiones_permitidas));
            }
            
            // Verificar límites de almacenamiento
            $tamano_mb = $archivo['size'] / 1024 / 1024;
            $limite = $this->grupoHelper->verificarLimite('almacenamiento');
            
            if (!$limite['permitido']) {
                throw new Exception($limite['mensaje']);
            }
            
            // Generar nombre único
            $nombre_archivo = $this->generarNombreUnico($extension);
            
            // Crear ruta completa - usar directorio temporal si UPLOADS_PATH no es escribible
            $directorio_destino = UPLOADS_PATH . '/' . $carpeta;
            
            // Verificar si el directorio es escribible
            if (!is_writable($directorio_destino)) {
                // Usar directorio temporal del sistema como fallback
                $directorio_destino = sys_get_temp_dir() . '/exposicion_uploads/' . $carpeta;
                if (!is_dir($directorio_destino)) {
                    mkdir($directorio_destino, 0755, true);
                }
            }
            
            $ruta_destino = $directorio_destino . '/' . $nombre_archivo;
            
            // Mover archivo con múltiples estrategias para sistemas SMB/CIFS
            $archivo_movido = false;
            $archivo_temporal = $archivo['tmp_name'];
            
            // Estrategia 1: move_uploaded_file (estándar)
            if (move_uploaded_file($archivo_temporal, $ruta_destino)) {
                $archivo_movido = true;
                // Verificar que el archivo temporal se eliminó correctamente
                if (file_exists($archivo_temporal)) {
                    @unlink($archivo_temporal);
                }
            } 
            // Estrategia 2: copy + unlink (para sistemas de archivos remotos)
            else if (copy($archivo_temporal, $ruta_destino)) {
                // Eliminar archivo temporal explícitamente
                if (file_exists($archivo_temporal)) {
                    @unlink($archivo_temporal);
                }
                $archivo_movido = true;
            }
            // Estrategia 3: file_get_contents + file_put_contents (último recurso)
            else {
                $contenido = file_get_contents($archivo_temporal);
                if ($contenido !== false && file_put_contents($ruta_destino, $contenido) !== false) {
                    // Eliminar archivo temporal explícitamente
                    if (file_exists($archivo_temporal)) {
                        @unlink($archivo_temporal);
                    }
                    $archivo_movido = true;
                }
            }
            
            if (!$archivo_movido) {
                // Limpiar archivo temporal si existe
                if (file_exists($archivo_temporal)) {
                    @unlink($archivo_temporal);
                }
                throw new Exception('Error al mover el archivo al directorio de destino. Verifique permisos de escritura.');
            }
            
            // Actualizar almacenamiento usado
            $grupo_id = $this->grupoHelper->getGrupoId();
            $this->grupoHelper->actualizarAlmacenamiento($grupo_id, $tamano_mb, 'sumar');
            
            // Optimizar imagen si es imagen
            if (in_array($extension, ALLOWED_IMAGE_EXTENSIONS)) {
                $this->optimizarImagen($ruta_destino, $extension);
            }
            
            // Calcular ruta relativa y URL
            $ruta_relativa = $carpeta . '/' . $nombre_archivo;
            $url_archivo = UPLOADS_URL . '/' . $ruta_relativa;
            
            // Si se usó directorio temporal, ajustar la URL
            if (strpos($directorio_destino, sys_get_temp_dir()) === 0) {
                $url_archivo = APP_URL . '/temp-uploads/' . $ruta_relativa;
            }
            
            return [
                'success' => true,
                'filename' => $nombre_archivo,
                'path' => $ruta_relativa,
                'url' => $url_archivo,
                'size' => $archivo['size'],
                'extension' => $extension,
                'full_path' => $ruta_destino
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Elimina un archivo
     */
    public function eliminarArchivo($ruta_relativa) {
        try {
            $ruta_completa = UPLOADS_PATH . '/' . $ruta_relativa;
            
            if (!file_exists($ruta_completa)) {
                return ['success' => true, 'mensaje' => 'Archivo no existe'];
            }
            
            // Obtener tamaño antes de eliminar
            $tamano_mb = filesize($ruta_completa) / 1024 / 1024;
            
            // Eliminar archivo
            if (unlink($ruta_completa)) {
                // Actualizar almacenamiento usado
                $grupo_id = $this->grupoHelper->getGrupoId();
                $this->grupoHelper->actualizarAlmacenamiento($grupo_id, $tamano_mb, 'restar');
                
                return ['success' => true, 'mensaje' => 'Archivo eliminado correctamente'];
            } else {
                throw new Exception('No se pudo eliminar el archivo');
            }
            
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    /**
     * Genera un nombre único para el archivo
     */
    private function generarNombreUnico($extension) {
        return uniqid('file_', true) . '_' . time() . '.' . $extension;
    }
    
    /**
     * Optimiza una imagen (reduce tamaño)
     */
    private function optimizarImagen($ruta, $extension) {
        try {
            $max_ancho = 1920;
            $max_alto = 1080;
            $calidad = 85;
            
            // Obtener dimensiones originales
            list($ancho, $alto) = getimagesize($ruta);
            
            // Calcular nuevas dimensiones manteniendo proporción
            if ($ancho > $max_ancho || $alto > $max_alto) {
                $ratio = min($max_ancho / $ancho, $max_alto / $alto);
                $nuevo_ancho = round($ancho * $ratio);
                $nuevo_alto = round($alto * $ratio);
            } else {
                return; // No necesita optimización
            }
            
            // Crear imagen según extensión
            switch ($extension) {
                case 'jpg':
                case 'jpeg':
                    $imagen_original = imagecreatefromjpeg($ruta);
                    break;
                case 'png':
                    $imagen_original = imagecreatefrompng($ruta);
                    break;
                case 'gif':
                    $imagen_original = imagecreatefromgif($ruta);
                    break;
                case 'webp':
                    $imagen_original = imagecreatefromwebp($ruta);
                    break;
                default:
                    return;
            }
            
            // Crear nueva imagen
            $imagen_nueva = imagecreatetruecolor($nuevo_ancho, $nuevo_alto);
            
            // Preservar transparencia para PNG
            if ($extension === 'png') {
                imagealphablending($imagen_nueva, false);
                imagesavealpha($imagen_nueva, true);
            }
            
            // Redimensionar
            imagecopyresampled($imagen_nueva, $imagen_original, 0, 0, 0, 0, $nuevo_ancho, $nuevo_alto, $ancho, $alto);
            
            // Guardar imagen optimizada
            switch ($extension) {
                case 'jpg':
                case 'jpeg':
                    imagejpeg($imagen_nueva, $ruta, $calidad);
                    break;
                case 'png':
                    imagepng($imagen_nueva, $ruta, 9);
                    break;
                case 'gif':
                    imagegif($imagen_nueva, $ruta);
                    break;
                case 'webp':
                    imagewebp($imagen_nueva, $ruta, $calidad);
                    break;
            }
            
            // Liberar memoria
            imagedestroy($imagen_original);
            imagedestroy($imagen_nueva);
            
        } catch (Exception $e) {
            error_log("Error optimizando imagen: " . $e->getMessage());
        }
    }
    
    /**
     * Sube múltiples archivos
     */
    public function subirMultiples($archivos, $carpeta, $extensiones_permitidas) {
        $resultados = [];
        
        // Reorganizar array si viene de input multiple
        if (isset($archivos['name']) && is_array($archivos['name'])) {
            $archivos = $this->reorganizarArrayArchivos($archivos);
        }
        
        foreach ($archivos as $archivo) {
            $resultado = $this->subirArchivo($archivo, $carpeta, $extensiones_permitidas);
            $resultados[] = $resultado;
        }
        
        return $resultados;
    }
    
    /**
     * Reorganiza el array de archivos múltiples
     */
    private function reorganizarArrayArchivos($archivos) {
        $reorganizado = [];
        
        foreach ($archivos['name'] as $key => $value) {
            $reorganizado[$key] = [
                'name' => $archivos['name'][$key],
                'type' => $archivos['type'][$key],
                'tmp_name' => $archivos['tmp_name'][$key],
                'error' => $archivos['error'][$key],
                'size' => $archivos['size'][$key]
            ];
        }
        
        return $reorganizado;
    }
    
    /**
     * Convierte imagen a WebP (más eficiente)
     */
    public function convertirAWebP($ruta_imagen) {
        try {
            $info = pathinfo($ruta_imagen);
            $extension = strtolower($info['extension']);
            
            // Crear imagen según extensión
            switch ($extension) {
                case 'jpg':
                case 'jpeg':
                    $imagen = imagecreatefromjpeg($ruta_imagen);
                    break;
                case 'png':
                    $imagen = imagecreatefrompng($ruta_imagen);
                    break;
                case 'gif':
                    $imagen = imagecreatefromgif($ruta_imagen);
                    break;
                default:
                    return ['success' => false, 'error' => 'Formato no soportado'];
            }
            
            // Crear ruta WebP
            $ruta_webp = $info['dirname'] . '/' . $info['filename'] . '.webp';
            
            // Guardar como WebP
            imagewebp($imagen, $ruta_webp, 85);
            imagedestroy($imagen);
            
            return [
                'success' => true,
                'path' => $ruta_webp,
                'original' => $ruta_imagen
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    /**
     * Limpia archivos temporales huérfanos
     */
    private function limpiarArchivosTemporales() {
        try {
            // Limpiar archivos temporales del sistema
            $temp_dir = sys_get_temp_dir() . '/exposicion_uploads';
            if (is_dir($temp_dir)) {
                $archivos_temp = glob($temp_dir . '/**/*');
                foreach ($archivos_temp as $archivo) {
                    if (is_file($archivo)) {
                        // Eliminar archivos más antiguos de 1 hora
                        if (filemtime($archivo) < (time() - 3600)) {
                            @unlink($archivo);
                        }
                    }
                }
            }
            
            // Limpiar archivos huérfanos en uploads (sin referencia en BD)
            $this->limpiarArchivosHuerfanos();
            
        } catch (Exception $e) {
            // No lanzar excepción en limpieza automática
            error_log('Error en limpieza automática: ' . $e->getMessage());
        }
    }
    
    /**
     * Limpia archivos huérfanos en el directorio uploads
     */
    private function limpiarArchivosHuerfanos() {
        try {
            $directorios = ['images', 'audio'];
            
            foreach ($directorios as $directorio) {
                $ruta_directorio = UPLOADS_PATH . '/' . $directorio;
                if (!is_dir($ruta_directorio)) continue;
                
                $archivos = glob($ruta_directorio . '/*');
                foreach ($archivos as $archivo) {
                    if (is_file($archivo)) {
                        $nombre_archivo = basename($archivo);
                        $ruta_relativa = $directorio . '/' . $nombre_archivo;
                        
                        // Verificar si el archivo tiene referencia en la BD
                        $existe_en_bd = $this->db->fetchColumn(
                            "SELECT COUNT(*) FROM slides WHERE imagen = ? OR audio = ?",
                            [$ruta_relativa, $ruta_relativa]
                        );
                        
                        if (!$existe_en_bd && filemtime($archivo) < (time() - 86400)) { // 24 horas
                            @unlink($archivo);
                        }
                    }
                }
            }
        } catch (Exception $e) {
            error_log('Error en limpieza de archivos huérfanos: ' . $e->getMessage());
        }
    }
}

