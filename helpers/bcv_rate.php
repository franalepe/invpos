<?php
/**
 * INVPOS - Helper para Tasa BCV (Banco Central de Venezuela)
 * API: bcvapi.tech (50 consultas gratis/mes)
 * Estrategia: Caché de 14 horas = ~48 consultas/mes (dentro del límite)
 */

require_once __DIR__ . '/../lib/db.php';

class BCVRate
{
    // Caché de 14 horas (50400 segundos) para ~48 consultas/mes
    private static $cacheTime = 50400; // 14 horas
    
    // API Key de bcvapi.tech
    private static $apiKey = 'b0e3f07a-1b5b-4139-b710-a58c2d3bc5c4';
    private static $apiUrl = 'https://bcvapi.tech/api/v1/dolar';

    /**
     * Obtiene la tasa del BCV (desde API, cache o configuración manual)
     * @return array ['rate' => float, 'source' => string, 'success' => bool, 'fecha' => string]
     */
    public static function getRate()
    {
        $db = new DB();
        
        // Verificar si la opción de internet está habilitada
        $internetEnabled = self::getConfig($db, 'bcv_internet_enabled', '1') === '1';
        
        if (!$internetEnabled) {
            // Usar tasa manual
            $manualRate = self::getConfig($db, 'bcv_manual_rate', '0');
            return [
                'rate' => floatval($manualRate),
                'source' => 'manual',
                'success' => $manualRate > 0,
                'message' => $manualRate > 0 ? 'Tasa personalizada' : 'Sin configurar',
                'fecha' => 'Configuración manual'
            ];
        }

        // Intentar obtener del cache
        $cached = self::getFromCache($db);
        $fechaCache = self::getConfig($db, 'bcv_cache_fecha', '');
        
        // Si hay cache válido con fecha, usarlo
        if ($cached !== null && !empty($fechaCache)) {
            return [
                'rate' => $cached,
                'source' => 'cache',
                'success' => true,
                'message' => 'BCV',
                'fecha' => $fechaCache
            ];
        }

        // Verificar contador de consultas del mes
        $consultasRestantes = self::getConsultasRestantes($db);
        
        if ($consultasRestantes <= 0) {
            // Sin consultas disponibles, usar última tasa conocida
            $lastRate = self::getConfig($db, 'bcv_last_rate', '0');
            $lastFecha = self::getConfig($db, 'bcv_last_fecha', '');
            if ($lastRate > 0) {
                return [
                    'rate' => floatval($lastRate),
                    'source' => 'last_known',
                    'success' => true,
                    'message' => 'Límite API alcanzado',
                    'fecha' => $lastFecha ?: 'Sin fecha'
                ];
            }
        }

        // Obtener de la API
        $apiData = self::fetchFromAPI($db);
        
        if ($apiData !== null) {
            // Guardar en cache
            self::saveToCache($db, $apiData['rate'], $apiData['fecha']);
            return [
                'rate' => $apiData['rate'],
                'source' => 'api',
                'success' => true,
                'message' => 'BCV (bcvapi.tech)',
                'fecha' => $apiData['fecha']
            ];
        }

        // Si la API falla, intentar usar el último valor cacheado aunque esté expirado
        $lastRate = self::getConfig($db, 'bcv_last_rate', '0');
        $lastFecha = self::getConfig($db, 'bcv_last_fecha', '');
        if ($lastRate > 0) {
            return [
                'rate' => floatval($lastRate),
                'source' => 'last_known',
                'success' => true,
                'message' => 'Última tasa',
                'fecha' => $lastFecha ?: 'Fecha no disponible'
            ];
        }

        // Todo falló
        return [
            'rate' => 0,
            'source' => 'error',
            'success' => false,
            'message' => '???',
            'fecha' => 'Sin conexión'
        ];
    }

    /**
     * Obtiene la tasa desde bcvapi.tech
     * @return array|null ['rate' => float, 'fecha' => string]
     */
    private static function fetchFromAPI($db)
    {
        $ch = curl_init(self::$apiUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: ' . self::$apiKey,
            'Content-Type: application/json',
            'Accept: application/json'
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode === 200 && $response) {
            $data = json_decode($response, true);
            
            if (isset($data['tasa'])) {
                // Incrementar contador de consultas
                self::incrementarConsultas($db);
                
                // Formatear fecha de actualización
                $fechaFormateada = 'Hoy';
                if (isset($data['fecha'])) {
                    $fechaFormateada = self::formatearFechaAPI($data['fecha']);
                }
                
                return [
                    'rate' => floatval($data['tasa']),
                    'fecha' => $fechaFormateada
                ];
            }
        }
        
        // Manejar errores específicos de la API
        if ($httpCode === 401) {
            error_log('BCVRate API: Token inválido');
        } elseif ($httpCode === 429) {
            error_log('BCVRate API: Límite de consultas excedido');
            // Marcar que se excedió el límite
            self::setConfig($db, 'bcv_api_limit_reached', '1');
        } elseif ($httpCode === 500) {
            error_log('BCVRate API: Error del servidor');
        }
        
        return null;
    }

    /**
     * Formatea la fecha de la API a formato legible
     * Ejemplo: "2024-01-15" -> "15 Ene, 2024"
     */
    private static function formatearFechaAPI($fechaStr)
    {
        try {
            $fecha = new DateTime($fechaStr);
            $fecha->setTimezone(new DateTimeZone('America/Caracas'));
            
            $meses = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
            $mes = $meses[intval($fecha->format('n')) - 1];
            $dia = $fecha->format('j');
            $anio = $fecha->format('Y');
            
            return "{$dia} {$mes}, {$anio}";
        } catch (Exception $e) {
            return $fechaStr;
        }
    }

    /**
     * Obtiene valor del cache si no ha expirado
     */
    private static function getFromCache($db)
    {
        $cacheTime = self::getConfig($db, 'bcv_cache_time', '0');
        $cacheRate = self::getConfig($db, 'bcv_cache_rate', '0');
        
        if ($cacheTime > 0 && (time() - $cacheTime) < self::$cacheTime) {
            return floatval($cacheRate);
        }
        
        return null;
    }

    /**
     * Guarda la tasa en cache
     */
    private static function saveToCache($db, $rate, $fecha)
    {
        self::setConfig($db, 'bcv_cache_time', time());
        self::setConfig($db, 'bcv_cache_rate', $rate);
        self::setConfig($db, 'bcv_cache_fecha', $fecha);
        self::setConfig($db, 'bcv_last_rate', $rate);
        self::setConfig($db, 'bcv_last_fecha', $fecha);
    }

    /**
     * Obtiene las consultas restantes del mes
     */
    private static function getConsultasRestantes($db)
    {
        $mesActual = date('Y-m');
        $mesGuardado = self::getConfig($db, 'bcv_api_mes', '');
        
        // Si cambió el mes, reiniciar contador
        if ($mesGuardado !== $mesActual) {
            self::setConfig($db, 'bcv_api_mes', $mesActual);
            self::setConfig($db, 'bcv_api_consultas', '0');
            self::setConfig($db, 'bcv_api_limit_reached', '0');
            return 50;
        }
        
        $consultasUsadas = intval(self::getConfig($db, 'bcv_api_consultas', '0'));
        return max(0, 50 - $consultasUsadas);
    }

    /**
     * Incrementa el contador de consultas
     */
    private static function incrementarConsultas($db)
    {
        $consultasActuales = intval(self::getConfig($db, 'bcv_api_consultas', '0'));
        self::setConfig($db, 'bcv_api_consultas', $consultasActuales + 1);
    }

    /**
     * Obtiene información de uso de la API
     */
    public static function getApiUsage()
    {
        $db = new DB();
        $mesActual = date('Y-m');
        $mesGuardado = self::getConfig($db, 'bcv_api_mes', '');
        
        if ($mesGuardado !== $mesActual) {
            return [
                'usadas' => 0,
                'restantes' => 50,
                'limite' => 50,
                'mes' => $mesActual
            ];
        }
        
        $usadas = intval(self::getConfig($db, 'bcv_api_consultas', '0'));
        return [
            'usadas' => $usadas,
            'restantes' => max(0, 50 - $usadas),
            'limite' => 50,
            'mes' => $mesActual
        ];
    }

    /**
     * Convierte USD a Bolívares
     */
    public static function toBolivares($usd)
    {
        $rateData = self::getRate();
        if ($rateData['success'] && $rateData['rate'] > 0) {
            return $usd * $rateData['rate'];
        }
        return null;
    }

    /**
     * Formatea precio en bolívares
     */
    public static function formatBs($amount)
    {
        if ($amount === null) {
            return '---';
        }
        return 'Bs. ' . number_format($amount, 2, ',', '.');
    }

    /**
     * Formatea precio en dólares
     */
    public static function formatUSD($amount)
    {
        return '$' . number_format($amount, 2, '.', ',');
    }

    /**
     * Obtiene configuración de la base de datos
     */
    private static function getConfig($db, $key, $default = null)
    {
        $db->query('SELECT valor FROM configuracion WHERE clave = :clave');
        $db->bind(':clave', $key);
        $row = $db->single();
        return $row ? $row->valor : $default;
    }

    /**
     * Guarda configuración en la base de datos (INSERT OR UPDATE)
     */
    private static function setConfig($db, $key, $value)
    {
        // Primero verificar si existe
        $db->query('SELECT id FROM configuracion WHERE clave = :clave');
        $db->bind(':clave', $key);
        $exists = $db->single();
        
        if ($exists) {
            // Actualizar
            $db->query('UPDATE configuracion SET valor = :valor, fecha_actualizacion = NOW() WHERE clave = :clave');
            $db->bind(':valor', $value);
            $db->bind(':clave', $key);
        } else {
            // Insertar
            $db->query('INSERT INTO configuracion (clave, valor, descripcion) VALUES (:clave, :valor, :desc)');
            $db->bind(':clave', $key);
            $db->bind(':valor', $value);
            $db->bind(':desc', 'Configuración BCV API');
        }
        
        $db->execute();
    }

    /**
     * Guarda configuración manual de tasa
     */
    public static function saveManualRate($rate, $internetEnabled, $showTicker = true)
    {
        $db = new DB();
        self::setConfig($db, 'bcv_internet_enabled', $internetEnabled ? '1' : '0');
        self::setConfig($db, 'bcv_manual_rate', $rate);
        self::setConfig($db, 'bcv_show_ticker', $showTicker ? '1' : '0');
        return true;
    }

    /**
     * Obtiene la configuración actual
     */
    public static function getSettings()
    {
        $db = new DB();
        return [
            'internet_enabled' => self::getConfig($db, 'bcv_internet_enabled', '1') === '1',
            'manual_rate' => floatval(self::getConfig($db, 'bcv_manual_rate', '0')),
            'show_ticker' => self::getConfig($db, 'bcv_show_ticker', '1') === '1'
        ];
    }

    /**
     * Verifica si se debe mostrar el ticker
     */
    public static function showTicker()
    {
        $db = new DB();
        return self::getConfig($db, 'bcv_show_ticker', '1') === '1';
    }

    /**
     * Fuerza una actualización desde la API (consume 1 consulta)
     */
    public static function forceRefresh()
    {
        $db = new DB();
        
        // Limpiar cache para forzar consulta
        self::setConfig($db, 'bcv_cache_time', '0');
        
        // Obtener tasa fresca
        return self::getRate();
    }
}
