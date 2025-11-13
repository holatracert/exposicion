<?php
/**
 * Clase GrupoHelper - Gestión de grupos y aislamiento de datos
 */

class GrupoHelper {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Obtiene el grupo del usuario actual
     */
    public function getGrupoActual() {
        if (!isset($_SESSION['usuario_id'])) {
            return null;
        }
        
        return $this->db->fetchOne(
            "SELECT g.*, p.nombre as plan_nombre, p.max_presentaciones, p.max_participantes,
                    p.max_slides_por_presentacion, p.permite_reportes_avanzados,
                    p.permite_exportar_datos, p.almacenamiento_gb
             FROM grupos g
             LEFT JOIN planes p ON g.plan_id = p.id
             WHERE g.id = (SELECT grupo_id FROM usuarios WHERE id = ?)",
            [$_SESSION['usuario_id']]
        );
    }
    
    /**
     * Verifica si el usuario tiene acceso al grupo
     */
    public function tieneAccesoGrupo($grupo_id) {
        if (!isset($_SESSION['usuario_id'])) {
            return false;
        }
        
        // Super admin tiene acceso a todos
        if ($this->esSuperAdmin()) {
            return true;
        }
        
        $usuario_grupo_id = $this->db->fetchColumn(
            "SELECT grupo_id FROM usuarios WHERE id = ?",
            [$_SESSION['usuario_id']]
        );
        
        return $usuario_grupo_id == $grupo_id;
    }
    
    /**
     * Verifica si el usuario actual es super admin
     */
    public function esSuperAdmin() {
        if (!isset($_SESSION['usuario_id'])) {
            return false;
        }
        
        $nivel = $this->db->fetchColumn(
            "SELECT r.nivel FROM usuarios u 
             JOIN roles r ON u.rol_id = r.id 
             WHERE u.id = ?",
            [$_SESSION['usuario_id']]
        );
        
        return $nivel >= 100;
    }
    
    /**
     * Obtiene el ID del grupo actual
     */
    public function getGrupoId() {
        if (!isset($_SESSION['usuario_id'])) {
            return null;
        }
        
        if (!isset($_SESSION['grupo_id'])) {
            $_SESSION['grupo_id'] = $this->db->fetchColumn(
                "SELECT grupo_id FROM usuarios WHERE id = ?",
                [$_SESSION['usuario_id']]
            );
        }
        
        return $_SESSION['grupo_id'];
    }
    
    /**
     * Verifica límites del plan actual
     */
    public function verificarLimite($tipo) {
        $grupo = $this->getGrupoActual();
        if (!$grupo) {
            return ['permitido' => false, 'mensaje' => 'Grupo no encontrado'];
        }
        
        $limites = $this->db->fetchOne(
            "SELECT * FROM limites_uso WHERE grupo_id = ?",
            [$grupo['id']]
        );
        
        switch ($tipo) {
            case 'presentaciones':
                $max = $grupo['max_presentaciones'];
                $usado = $limites['presentaciones_creadas'];
                $nombre = 'presentaciones';
                break;
                
            case 'participantes':
                $max = $grupo['max_participantes'];
                $usado = $limites['participantes_totales'];
                $nombre = 'participantes';
                break;
                
            case 'almacenamiento':
                $max = $grupo['almacenamiento_gb'] * 1024; // Convertir a MB
                $usado = $limites['almacenamiento_usado_mb'];
                $nombre = 'almacenamiento';
                break;
                
            default:
                return ['permitido' => false, 'mensaje' => 'Tipo de límite no válido'];
        }
        
        // -1 significa ilimitado
        if ($max == -1) {
            return ['permitido' => true, 'usado' => $usado, 'maximo' => 'Ilimitado'];
        }
        
        $permitido = $usado < $max;
        $mensaje = $permitido 
            ? "Está usando {$usado} de {$max} {$nombre} disponibles"
            : "Ha alcanzado el límite de {$max} {$nombre}. Actualice su plan.";
        
        return [
            'permitido' => $permitido,
            'usado' => $usado,
            'maximo' => $max,
            'porcentaje' => ($usado / $max) * 100,
            'mensaje' => $mensaje
        ];
    }
    
    /**
     * Actualiza el uso de almacenamiento
     */
    public function actualizarAlmacenamiento($grupo_id, $tamano_mb, $operacion = 'sumar') {
        $sql = $operacion === 'sumar'
            ? "UPDATE limites_uso SET almacenamiento_usado_mb = almacenamiento_usado_mb + ? WHERE grupo_id = ?"
            : "UPDATE limites_uso SET almacenamiento_usado_mb = GREATEST(0, almacenamiento_usado_mb - ?) WHERE grupo_id = ?";
        
        $this->db->query($sql, [$tamano_mb, $grupo_id]);
    }
    
    /**
     * Obtiene todos los usuarios del grupo
     */
    public function getUsuariosGrupo($grupo_id = null) {
        if ($grupo_id === null) {
            $grupo_id = $this->getGrupoId();
        }
        
        if (!$this->tieneAccesoGrupo($grupo_id)) {
            return [];
        }
        
        return $this->db->fetchAll(
            "SELECT u.*, r.nombre as rol_nombre, r.nivel as rol_nivel
             FROM usuarios u
             LEFT JOIN roles r ON u.rol_id = r.id
             WHERE u.grupo_id = ? AND u.activo = 1
             ORDER BY r.nivel DESC, u.nombre ASC",
            [$grupo_id]
        );
    }
    
    /**
     * Crea un nuevo grupo con plan gratuito
     */
    public function crearGrupo($datos) {
        try {
            // Solo iniciar transacción si no hay una activa
            $transaccion_propia = false;
            if (!$this->db->getConnection()->inTransaction()) {
                $this->db->beginTransaction();
                $transaccion_propia = true;
            }
            
            // Crear slug único
            $slug = $this->generarSlug($datos['nombre']);
            
            // Obtener plan gratuito
            $plan_gratuito = $this->db->fetchOne(
                "SELECT id FROM planes WHERE nombre = 'Gratuito' LIMIT 1"
            );
            
            // Crear grupo
            $grupo_id = $this->db->insert('grupos', [
                'nombre' => $datos['nombre'],
                'descripcion' => $datos['descripcion'] ?? '',
                'slug' => $slug,
                'plan_id' => $plan_gratuito['id'],
                'fecha_inicio_plan' => date('Y-m-d'),
                'activo' => 1
            ]);
            
            // Crear suscripción gratuita
            $this->db->insert('suscripciones', [
                'grupo_id' => $grupo_id,
                'plan_id' => $plan_gratuito['id'],
                'estado' => 'activa',
                'fecha_inicio' => date('Y-m-d'),
                'tipo_pago' => 'gratuito',
                'monto' => 0.00,
                'auto_renovar' => 1
            ]);
            
            // Inicializar límites
            $this->db->insert('limites_uso', [
                'grupo_id' => $grupo_id,
                'presentaciones_creadas' => 0,
                'participantes_totales' => 0,
                'almacenamiento_usado_mb' => 0
            ]);
            
            // Solo hacer commit si iniciamos la transacción
            if ($transaccion_propia) {
                $this->db->commit();
            }
            
            return ['success' => true, 'grupo_id' => $grupo_id];
            
        } catch (Exception $e) {
            // Solo hacer rollback si iniciamos la transacción
            if (isset($transaccion_propia) && $transaccion_propia) {
                $this->db->rollback();
            }
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    /**
     * Genera un slug único para el grupo
     */
    private function generarSlug($nombre) {
        $slug = strtolower(trim($nombre));
        $slug = preg_replace('/[^a-z0-9-]/', '-', $slug);
        $slug = preg_replace('/-+/', '-', $slug);
        $slug = trim($slug, '-');
        
        // Verificar si existe
        $existe = $this->db->exists('grupos', 'slug = ?', [$slug]);
        
        if ($existe) {
            $contador = 1;
            while ($this->db->exists('grupos', 'slug = ?', [$slug . '-' . $contador])) {
                $contador++;
            }
            $slug = $slug . '-' . $contador;
        }
        
        return $slug;
    }
    
    /**
     * Obtiene estadísticas del grupo
     */
    public function getEstadisticasGrupo($grupo_id = null) {
        if ($grupo_id === null) {
            $grupo_id = $this->getGrupoId();
        }
        
        if (!$this->tieneAccesoGrupo($grupo_id)) {
            return null;
        }
        
        return [
            'presentaciones' => $this->db->count('presentaciones', 'grupo_id = ?', [$grupo_id]),
            'presentaciones_activas' => $this->db->count('presentaciones', 'grupo_id = ? AND estado = ?', [$grupo_id, 'en_vivo']),
            'usuarios' => $this->db->count('usuarios', 'grupo_id = ? AND activo = 1', [$grupo_id]),
            'participantes_totales' => $this->db->fetchColumn(
                "SELECT COUNT(DISTINCT pa.email) 
                 FROM participantes pa
                 JOIN presentaciones pr ON pa.presentacion_id = pr.id
                 WHERE pr.grupo_id = ?",
                [$grupo_id]
            ),
            'limites' => $this->db->fetchOne('SELECT * FROM limites_uso WHERE grupo_id = ?', [$grupo_id])
        ];
    }
    
    /**
     * Cambia el plan del grupo
     */
    public function cambiarPlan($grupo_id, $plan_id, $tipo_pago = 'mensual') {
        try {
            // Solo iniciar transacción si no hay una activa
            $transaccion_propia = false;
            if (!$this->db->getConnection()->inTransaction()) {
                $this->db->beginTransaction();
                $transaccion_propia = true;
            }
            
            // Obtener información del plan
            $plan = $this->db->fetchOne("SELECT * FROM planes WHERE id = ?", [$plan_id]);
            
            if (!$plan) {
                throw new Exception('Plan no encontrado');
            }
            
            // Actualizar grupo
            $this->db->update('grupos', [
                'plan_id' => $plan_id,
                'fecha_inicio_plan' => date('Y-m-d'),
                'fecha_fin_plan' => $tipo_pago === 'anual' 
                    ? date('Y-m-d', strtotime('+1 year'))
                    : date('Y-m-d', strtotime('+1 month'))
            ], 'id = ?', [$grupo_id]);
            
            // Crear nueva suscripción
            $monto = $tipo_pago === 'anual' ? $plan['precio_anual'] : $plan['precio_mensual'];
            
            $this->db->insert('suscripciones', [
                'grupo_id' => $grupo_id,
                'plan_id' => $plan_id,
                'estado' => 'activa',
                'fecha_inicio' => date('Y-m-d'),
                'fecha_fin' => $tipo_pago === 'anual' 
                    ? date('Y-m-d', strtotime('+1 year'))
                    : date('Y-m-d', strtotime('+1 month')),
                'fecha_renovacion' => $tipo_pago === 'anual'
                    ? date('Y-m-d', strtotime('+1 year'))
                    : date('Y-m-d', strtotime('+1 month')),
                'tipo_pago' => $tipo_pago,
                'monto' => $monto,
                'auto_renovar' => 1
            ]);
            
            // Solo hacer commit si iniciamos la transacción
            if ($transaccion_propia) {
                $this->db->commit();
            }
            
            return ['success' => true, 'mensaje' => 'Plan actualizado correctamente'];
            
        } catch (Exception $e) {
            // Solo hacer rollback si iniciamos la transacción
            if (isset($transaccion_propia) && $transaccion_propia) {
                $this->db->rollback();
            }
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}

