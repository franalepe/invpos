<?php
/**
 * INVPOS - Helper para Tasa BCV (Banco Central de Venezuela)
 * Obtiene la tasa del dólar oficial desde API con fecha de actualización
 */

require_once __DIR__ . '/../lib/db.php';

class BCVRate
{
    private static $cacheTime = 3600; // 1 hora de cache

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
        
        // Si hay cache pero no tiene fecha, forzar refetch de la API
        if ($cached !== null && !empty($fechaCache)) {
            return [
                'rate' => $cached,
                'source' => 'cache',
                'success' => true,
                'message' => 'BCV',
                'fecha' => $fechaCache
            ];
        }

        // Obtener de la API
        $apiData = self::fetchFromAPI();
        
        if ($apiData !== null) {
            // Guardar en cache
            self::saveToCache($db, $apiData['rate'], $apiData['fecha']);
            return [
                'rate' => $apiData['rate'],
                'source' => 'api',
                'success' => true,
                'message' => 'BCV',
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
     * Obtiene la tasa desde la API de dolarapi.com
     * @return array|null ['rate' => float, 'fecha' => string]
     */
    private static function fetchFromAPI()
    {
        $url = "https://ve.dolarapi.com/v1/dolares/oficial";
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Accept: application/json',
            'User-Agent: INVPOS/1.0'
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode === 200 && $response) {
            $data = json_decode($response, true);
            if (isset($data['promedio'])) {
                // Formatear fecha de actualización
                $fechaFormateada = 'No disponible';
                if (isset($data['fechaActualizacion'])) {
                    $fechaFormateada = self::formatearFechaAPI($data['fechaActualizacion']);
                }
                
                return [
                    'rate' => floatval($data['promedio']),
                    'fecha' => $fechaFormateada
                ];
            }
        }
        
        return null;
    }

    /**
     * Formatea la fecha de la API a formato legible
     * Ejemplo: "2026-01-20T16:03:00.209Z" -> "20 Ene, 4:03 PM"
     */
    private static function formatearFechaAPI($fechaISO)
    {
        try {
            $fecha = new DateTime($fechaISO);
            // Ajustar a hora de Venezuela (UTC-4)
            $fecha->setTimezone(new DateTimeZone('America/Caracas'));
            
            $meses = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
            $mes = $meses[intval($fecha->format('n')) - 1];
            $dia = $fecha->format('j');
            $hora = $fecha->format('g:i A'); // Formato 12 horas con AM/PM
            
            return "{$dia} {$mes}, {$hora}";
        } catch (Exception $e) {
            return 'Fecha inválida';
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
            $db->bind(':desc', 'Configuración BCV');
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
}
