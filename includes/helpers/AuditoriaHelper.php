<?php
/**
 * Clase AuditoriaHelper - Sistema de logs y auditoría
 */

class AuditoriaHelper {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Registra una acción en el log de auditoría
     */
    public function registrar($accion, $tabla_afectada = null, $registro_id = null, $datos_anteriores = null, $datos_nuevos = null, $severidad = 'info', $descripcion = null) {
        try {
            $grupo_id = isset($_SESSION['grupo_id']) ? $_SESSION['grupo_id'] : null;
            $usuario_id = isset($_SESSION['usuario_id']) ? $_SESSION['usuario_id'] : null;
            $ip_address = $this->getIpAddress();
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? null;
            
            $this->db->insert('logs_auditoria', [
                'grupo_id' => $grupo_id,
                'usuario_id' => $usuario_id,
                'accion' => $accion,
                'tabla_afectada' => $tabla_afectada,
                'registro_id' => $registro_id,
                'datos_anteriores' => $datos_anteriores ? json_encode($datos_anteriores, JSON_UNESCAPED_UNICODE) : null,
                'datos_nuevos' => $datos_nuevos ? json_encode($datos_nuevos, JSON_UNESCAPED_UNICODE) : null,
                'ip_address' => $ip_address,
                'user_agent' => $user_agent,
                'severidad' => $severidad,
                'descripcion' => $descripcion
            ]);
            
            return true;
        } catch (Exception $e) {
            error_log("Error al registrar auditoría: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Registra login de usuario
     */
    public function registrarLogin($usuario_id, $exitoso = true) {
        $accion = $exitoso ? 'login_exitoso' : 'login_fallido';
        $severidad = $exitoso ? 'info' : 'warning';
        
        $this->registrar(
            $accion,
            'usuarios',
            $usuario_id,
            null,
            ['timestamp' => date('Y-m-d H:i:s')],
            $severidad,
            $exitoso ? 'Usuario inició sesión correctamente' : 'Intento de login fallido'
        );
    }
    
    /**
     * Registra logout de usuario
     */
    public function registrarLogout($usuario_id) {
        $this->registrar(
            'logout',
            'usuarios',
            $usuario_id,
            null,
            ['timestamp' => date('Y-m-d H:i:s')],
            'info',
            'Usuario cerró sesión'
        );
    }
    
    /**
     * Registra creación de registro
     */
    public function registrarCreacion($tabla, $registro_id, $datos) {
        $this->registrar(
            'crear',
            $tabla,
            $registro_id,
            null,
            $datos,
            'info',
            "Nuevo registro creado en {$tabla}"
        );
    }
    
    /**
     * Registra actualización de registro
     */
    public function registrarActualizacion($tabla, $registro_id, $datos_anteriores, $datos_nuevos) {
        $this->registrar(
            'actualizar',
            $tabla,
            $registro_id,
            $datos_anteriores,
            $datos_nuevos,
            'info',
            "Registro actualizado en {$tabla}"
        );
    }
    
    /**
     * Registra eliminación de registro
     */
    public function registrarEliminacion($tabla, $registro_id, $datos) {
        $this->registrar(
            'eliminar',
            $tabla,
            $registro_id,
            $datos,
            null,
            'warning',
            "Registro eliminado de {$tabla}"
        );
    }
    
    /**
     * Registra acceso denegado
     */
    public function registrarAccesoDenegado($recurso, $accion) {
        $this->registrar(
            'acceso_denegado',
            null,
            null,
            null,
            ['recurso' => $recurso, 'accion' => $accion],
            'warning',
            "Intento de acceso no autorizado a {$recurso}"
        );
    }
    
    /**
     * Registra error del sistema
     */
    public function registrarError($mensaje, $datos = null) {
        $this->registrar(
            'error_sistema',
            null,
            null,
            null,
            $datos,
            'error',
            $mensaje
        );
    }
    
    /**
     * Registra error crítico
     */
    public function registrarErrorCritico($mensaje, $datos = null) {
        $this->registrar(
            'error_critico',
            null,
            null,
            null,
            $datos,
            'critical',
            $mensaje
        );
    }
    
    /**
     * Obtiene logs por filtros
     */
    public function getLogs($filtros = []) {
        $where = ['1=1'];
        $params = [];
        
        if (!empty($filtros['grupo_id'])) {
            $where[] = 'l.grupo_id = ?';
            $params[] = $filtros['grupo_id'];
        }
        
        if (!empty($filtros['usuario_id'])) {
            $where[] = 'usuario_id = ?';
            $params[] = $filtros['usuario_id'];
        }
        
        if (!empty($filtros['accion'])) {
            $where[] = 'accion = ?';
            $params[] = $filtros['accion'];
        }
        
        if (!empty($filtros['tabla_afectada'])) {
            $where[] = 'tabla_afectada = ?';
            $params[] = $filtros['tabla_afectada'];
        }
        
        if (!empty($filtros['severidad'])) {
            $where[] = 'severidad = ?';
            $params[] = $filtros['severidad'];
        }
        
        if (!empty($filtros['fecha_desde'])) {
            $where[] = 'created_at >= ?';
            $params[] = $filtros['fecha_desde'];
        }
        
        if (!empty($filtros['fecha_hasta'])) {
            $where[] = 'created_at <= ?';
            $params[] = $filtros['fecha_hasta'] . ' 23:59:59';
        }
        
        $limit = isset($filtros['limit']) ? (int) $filtros['limit'] : 100;
        $offset = isset($filtros['offset']) ? (int) $filtros['offset'] : 0;
        
        $sql = "SELECT l.*, u.nombre as usuario_nombre, u.email as usuario_email
                FROM logs_auditoria l
                LEFT JOIN usuarios u ON l.usuario_id = u.id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY l.created_at DESC
                LIMIT {$limit} OFFSET {$offset}";
        
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Obtiene historial de un registro específico
     */
    public function getHistorialRegistro($tabla, $registro_id) {
        return $this->db->fetchAll(
            "SELECT l.*, u.nombre as usuario_nombre, u.email as usuario_email
             FROM logs_auditoria l
             LEFT JOIN usuarios u ON l.usuario_id = u.id
             WHERE l.tabla_afectada = ? AND l.registro_id = ?
             ORDER BY l.created_at DESC",
            [$tabla, $registro_id]
        );
    }
    
    /**
     * Obtiene estadísticas de auditoría
     */
    public function getEstadisticas($grupo_id = null, $dias = 30) {
        $where = "created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)";
        $params = [$dias];
        
        if ($grupo_id !== null) {
            $where .= " AND grupo_id = ?";
            $params[] = $grupo_id;
        }
        
        return [
            'total_acciones' => $this->db->fetchColumn(
                "SELECT COUNT(*) FROM logs_auditoria WHERE {$where}",
                $params
            ),
            'por_severidad' => $this->db->fetchAll(
                "SELECT severidad, COUNT(*) as total 
                 FROM logs_auditoria 
                 WHERE {$where}
                 GROUP BY severidad",
                $params
            ),
            'por_accion' => $this->db->fetchAll(
                "SELECT accion, COUNT(*) as total 
                 FROM logs_auditoria 
                 WHERE {$where}
                 GROUP BY accion 
                 ORDER BY total DESC 
                 LIMIT 10",
                $params
            ),
            'usuarios_activos' => $this->db->fetchAll(
                "SELECT u.nombre, u.email, COUNT(*) as acciones
                 FROM logs_auditoria l
                 JOIN usuarios u ON l.usuario_id = u.id
                 WHERE l.created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)" . 
                 ($grupo_id !== null ? " AND l.grupo_id = ?" : "") . "
                 GROUP BY u.id
                 ORDER BY acciones DESC
                 LIMIT 10",
                $params
            )
        ];
    }
    
    /**
     * Limpia logs antiguos
     */
    public function limpiarLogsAntiguos($dias = 90) {
        $eliminados = $this->db->query(
            "DELETE FROM logs_auditoria WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)",
            [$dias]
        )->rowCount();
        
        $this->registrar(
            'limpieza_logs',
            'logs_auditoria',
            null,
            null,
            ['dias' => $dias, 'eliminados' => $eliminados],
            'info',
            "Se eliminaron {$eliminados} logs antiguos"
        );
        
        return $eliminados;
    }
    
    /**
     * Obtiene la dirección IP real del usuario
     */
    private function getIpAddress() {
        $ip_keys = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED', 'HTTP_X_CLUSTER_CLIENT_IP', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR'];
        
        foreach ($ip_keys as $key) {
            if (array_key_exists($key, $_SERVER) === true) {
                foreach (explode(',', $_SERVER[$key]) as $ip) {
                    $ip = trim($ip);
                    if (filter_var($ip, FILTER_VALIDATE_IP) !== false) {
                        return $ip;
                    }
                }
            }
        }
        
        return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    }
    
    /**
     * Exporta logs a CSV
     */
    public function exportarLogsCSV($filtros = []) {
        $logs = $this->getLogs(array_merge($filtros, ['limit' => 10000]));
        
        $filename = 'logs_auditoria_' . date('Y-m-d_His') . '.csv';
        $filepath = LOGS_PATH . '/' . $filename;
        
        $fp = fopen($filepath, 'w');
        
        // Encabezados
        fputcsv($fp, ['ID', 'Fecha', 'Usuario', 'Acción', 'Tabla', 'Registro ID', 'Severidad', 'Descripción', 'IP']);
        
        // Datos
        foreach ($logs as $log) {
            fputcsv($fp, [
                $log['id'],
                $log['created_at'],
                $log['usuario_nombre'] ?? 'Sistema',
                $log['accion'],
                $log['tabla_afectada'],
                $log['registro_id'],
                $log['severidad'],
                $log['descripcion'],
                $log['ip_address']
            ]);
        }
        
        fclose($fp);
        
        return $filename;
    }
}

