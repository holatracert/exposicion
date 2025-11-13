<?php
/**
 * Clase GeolocationHelper - Detección de país y geolocalización
 */

class GeolocationHelper {
    
    /**
     * Obtiene información del país basado en IP
     */
    public function getInfoPais($ip = null) {
        if (!ENABLE_GEOLOCATION) {
            return null;
        }
        
        if ($ip === null) {
            $ip = $this->getIpAddress();
        }
        
        // No procesar IPs locales
        if ($this->esIpLocal($ip)) {
            return [
                'pais_codigo' => 'PY',
                'pais_nombre' => 'Paraguay',
                'ciudad' => 'Local',
                'timezone' => 'America/Asuncion'
            ];
        }
        
        try {
            $url = IPAPI_URL . $ip . '?fields=status,country,countryCode,city,timezone,lat,lon';
            $response = @file_get_contents($url);
            
            if ($response === false) {
                return $this->getInfoDefault();
            }
            
            $data = json_decode($response, true);
            
            if ($data && $data['status'] === 'success') {
                return [
                    'pais_codigo' => $data['countryCode'] ?? 'PY',
                    'pais_nombre' => $data['country'] ?? 'Paraguay',
                    'ciudad' => $data['city'] ?? '',
                    'timezone' => $data['timezone'] ?? 'America/Asuncion',
                    'lat' => $data['lat'] ?? null,
                    'lon' => $data['lon'] ?? null
                ];
            }
            
        } catch (Exception $e) {
            error_log("Error obteniendo geolocalización: " . $e->getMessage());
        }
        
        return $this->getInfoDefault();
    }
    
    /**
     * Obtiene la bandera del país (emoji)
     */
    public function getBandera($codigo_pais) {
        if (strlen($codigo_pais) !== 2) {
            return '🌐';
        }
        
        $codigo_pais = strtoupper($codigo_pais);
        $offset = 127397;
        
        $flag = mb_chr($offset + ord($codigo_pais[0])) . mb_chr($offset + ord($codigo_pais[1]));
        
        return $flag;
    }
    
    /**
     * Obtiene URL de imagen de bandera
     */
    public function getBanderaUrl($codigo_pais, $estilo = 'flat') {
        $codigo_pais = strtolower($codigo_pais);
        // Usando flagcdn.com para banderas
        return "https://flagcdn.com/w40/{$codigo_pais}.png";
    }
    
    /**
     * Obtiene la hora local del usuario
     */
    public function getHoraLocal($timezone = null, $formato = 'Y-m-d H:i:s') {
        if ($timezone === null) {
            $timezone = 'America/Asuncion';
        }
        
        try {
            $dt = new DateTime('now', new DateTimeZone($timezone));
            return $dt->format($formato);
        } catch (Exception $e) {
            return date($formato);
        }
    }
    
    /**
     * Convierte hora a timezone específico
     */
    public function convertirTimezone($fecha, $timezone_origen, $timezone_destino, $formato = 'Y-m-d H:i:s') {
        try {
            $dt = new DateTime($fecha, new DateTimeZone($timezone_origen));
            $dt->setTimezone(new DateTimeZone($timezone_destino));
            return $dt->format($formato);
        } catch (Exception $e) {
            return $fecha;
        }
    }
    
    /**
     * Obtiene la dirección IP real
     */
    private function getIpAddress() {
        $ip_keys = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED', 'HTTP_X_CLUSTER_CLIENT_IP', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR'];
        
        foreach ($ip_keys as $key) {
            if (array_key_exists($key, $_SERVER) === true) {
                foreach (explode(',', $_SERVER[$key]) as $ip) {
                    $ip = trim($ip);
                    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                        return $ip;
                    }
                }
            }
        }
        
        return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    }
    
    /**
     * Verifica si es IP local
     */
    private function esIpLocal($ip) {
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
    }
    
    /**
     * Obtiene información por defecto
     */
    private function getInfoDefault() {
        return [
            'pais_codigo' => 'PY',
            'pais_nombre' => 'Paraguay',
            'ciudad' => '',
            'timezone' => 'America/Asuncion'
        ];
    }
    
    /**
     * Lista de países con códigos ISO
     */
    public function getListaPaises() {
        return [
            'AR' => 'Argentina',
            'BO' => 'Bolivia',
            'BR' => 'Brasil',
            'CL' => 'Chile',
            'CO' => 'Colombia',
            'CR' => 'Costa Rica',
            'CU' => 'Cuba',
            'EC' => 'Ecuador',
            'SV' => 'El Salvador',
            'ES' => 'España',
            'GT' => 'Guatemala',
            'HN' => 'Honduras',
            'MX' => 'México',
            'NI' => 'Nicaragua',
            'PA' => 'Panamá',
            'PY' => 'Paraguay',
            'PE' => 'Perú',
            'PR' => 'Puerto Rico',
            'DO' => 'República Dominicana',
            'UY' => 'Uruguay',
            'VE' => 'Venezuela',
            'US' => 'Estados Unidos',
            'CA' => 'Canadá',
            // Agregar más según necesidad
        ];
    }
}

