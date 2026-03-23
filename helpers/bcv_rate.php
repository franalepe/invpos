<?php

require_once __DIR__ . '/../lib/db.php';

class BCVRate
{
    // Caché de 30 segundos para actualización casi en tiempo real (60 req/min disponibles)
    private static $cacheTime = 30;
    
    // API Principal (Recomendada) - Sin límites estrictos
    private static $apiPrimaria = 'https://api.dolarvzla.com/public/bcv/exchange-rate';
    private static $apiHistorial = 'https://api.dolarvzla.com/public/bcv/exchange-rate/list';
    
    // API Secundaria (Backup) - 50 consultas/mes
    private static $apiSecundaria = 'https://bcvapi.tech/api/v1/dolar';

    /**
     * Obtiene la tasa BCV desde la sesión PHP (sin llamar a la API ni a la BD)
     * Ideal para header.php y páginas que cargan frecuentemente
     * @return array Datos de la tasa BCV desde sesión, o fallback desde BD
     */
    public static function getRateFromSession()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (isset($_SESSION['bcv_data']) && !empty($_SESSION['bcv_data'])) {
            return $_SESSION['bcv_data'];
        }

        // Si no hay datos en sesión, leer los últimos datos conocidos de la BD
        $db = new DB();
        $lastRate = self::getConfig($db, 'bcv_last_rate', '0');
        $lastFecha = self::getConfig($db, 'bcv_last_fecha', '');
        $lastEuro = floatval(self::getConfig($db, 'bcv_last_euro', '0'));

        if ($lastRate > 0) {
            $data = [
                'rate' => floatval($lastRate),
                'euro' => $lastEuro,
                'source' => 'last_known',
                'success' => true,
                'message' => 'Última tasa',
                'fecha' => $lastFecha ?: 'Fecha no disponible'
            ];
            $_SESSION['bcv_data'] = $data;
            return $data;
        }

        return [
            'rate' => 0,
            'euro' => 0,
            'source' => 'error',
            'success' => false,
            'message' => '???',
            'fecha' => 'Sin conexión'
        ];
    }

    /**
     * Obtiene la tasa fresca desde la API y la guarda en sesión
     * Usar solo en login.php y configuracion.php
     * @return array Datos de la tasa BCV
     */
    public static function refreshAndStoreInSession()
    {
        $result = self::getRate();
        self::storeInSession($result);
        return $result;
    }

    /**
     * Guarda datos de tasa BCV en la sesión PHP
     * @param array $data Datos de tasa BCV
     */
    public static function storeInSession($data)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['bcv_data'] = $data;
    }

    /**
     * Obtiene la tasa del BCV (desde API, cache o configuración manual)
     * @return array ['rate' => float, 'source' => string, 'success' => bool, 'fecha' => string, 'euro' => float]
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
                'euro' => 0,
                'source' => 'manual',
                'success' => $manualRate > 0,
                'message' => $manualRate > 0 ? 'Tasa personalizada' : 'Sin configurar',
                'fecha' => 'Configuración manual'
            ];
        }

        // Intentar obtener del cache
        $cached = self::getFromCache($db);
        $fechaCache = self::getConfig($db, 'bcv_cache_fecha', '');
        $euroCache = floatval(self::getConfig($db, 'bcv_cache_euro', '0'));
        
        // Si hay cache válido, usarlo
        if ($cached !== null && !empty($fechaCache)) {
            return [
                'rate' => $cached,
                'euro' => $euroCache,
                'source' => 'cache',
                'success' => true,
                'message' => 'BCV',
                'fecha' => $fechaCache
            ];
        }

        // Intentar API Principal (dolarvzla.com) - Recomendada
        $apiData = self::fetchFromPrimaryAPI();
        
        if ($apiData !== null) {
            self::saveToCache($db, $apiData['rate'], $apiData['fecha'], $apiData['euro']);
            return [
                'rate' => $apiData['rate'],
                'euro' => $apiData['euro'],
                'source' => 'api_primaria',
                'success' => true,
                'message' => 'BCV (dolarvzla.com)',
                'fecha' => $apiData['fecha']
            ];
        }

        // Si la API primaria falla, intentar API secundaria (bcvapi.tech)
        $useBackup = self::getConfig($db, 'bcv_use_backup_api', '0') === '1';
        
        if ($useBackup) {
            $consultasRestantes = self::getConsultasRestantes($db);
            
            if ($consultasRestantes > 0) {
                $apiData = self::fetchFromSecondaryAPI($db);
                
                if ($apiData !== null) {
                    self::saveToCache($db, $apiData['rate'], $apiData['fecha'], 0);
                    return [
                        'rate' => $apiData['rate'],
                        'euro' => 0,
                        'source' => 'api_secundaria',
                        'success' => true,
                        'message' => 'BCV (bcvapi.tech)',
                        'fecha' => $apiData['fecha']
                    ];
                }
            }
        }

        // Si todo falla, usar último valor conocido
        $lastRate = self::getConfig($db, 'bcv_last_rate', '0');
        $lastFecha = self::getConfig($db, 'bcv_last_fecha', '');
        $lastEuro = floatval(self::getConfig($db, 'bcv_last_euro', '0'));
        
        if ($lastRate > 0) {
            return [
                'rate' => floatval($lastRate),
                'euro' => $lastEuro,
                'source' => 'last_known',
                'success' => true,
                'message' => 'Última tasa',
                'fecha' => $lastFecha ?: 'Fecha no disponible'
            ];
        }

        // Todo falló
        return [
            'rate' => 0,
            'euro' => 0,
            'source' => 'error',
            'success' => false,
            'message' => '???',
            'fecha' => 'Sin conexión'
        ];
    }

    /**
     * Obtiene la tasa desde API Principal (dolarvzla.com) - Recomendada
     */
    private static function fetchFromPrimaryAPI()
    {
        $ch = curl_init(self::$apiPrimaria);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Accept: application/json',
            'x-dolarvzla-key: ' . BCVAPI_PRIMARY_API_KEY
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($response) {
            $data = json_decode($response, true);
            
            // Detectar API key inválida o vencida
            if (isset($data['error'])) {
                if (session_status() === PHP_SESSION_NONE) {
                    session_start();
                }
                $_SESSION['bcv_api_key_error'] = true;

                // Mensaje diferenciado según el rol del usuario
                require_once __DIR__ . '/../helpers/session_helper.php';
                if (isAdmin()) {
                    flash('bcv_api_key', 
                        '<i class="bi bi-key-fill"></i> <strong>API Key del BCV inválida o vencida.</strong> '
                        . 'Vaya a <a href="configuracion.php" class="alert-link">Configuración</a> para resolver el problema, '
                        . 'o genere una nueva key en <a href="https://www.dolarvzla.com" target="_blank" class="alert-link">dolarvzla.com</a> '
                        . 'y actualícela en <code>config.json</code>.', 
                        'alert alert-danger');
                } else {
                    flash('bcv_api_key', 
                        '<i class="bi bi-key-fill"></i> <strong>No se pudo obtener la tasa del BCV.</strong> '
                        . 'Contacte al administrador del sistema para resolver el problema.', 
                        'alert alert-warning');
                }
                return null;
            }

            if ($httpCode === 200) {
                // Limpiar error de API key si la respuesta es exitosa
                if (session_status() === PHP_SESSION_NONE) {
                    session_start();
                }
                unset($_SESSION['bcv_api_key_error']);

                // La API devuelve los datos dentro de 'current'
                if (isset($data['current'])) {
                    $current = $data['current'];
                    $usd = isset($current['usd']) ? str_replace(',', '.', $current['usd']) : 0;
                    $eur = isset($current['eur']) ? str_replace(',', '.', $current['eur']) : 0;
                    $fechaFormateada = isset($current['date']) ? self::formatearFecha($current['date']) : 'Hoy';
                    
                    return [
                        'rate' => floatval($usd),
                        'euro' => floatval($eur),
                        'fecha' => $fechaFormateada
                    ];
                }
                // Fallback para estructura anterior (usd directo)
                elseif (isset($data['usd'])) {
                    $usd = str_replace(',', '.', $data['usd']);
                    $eur = isset($data['eur']) ? str_replace(',', '.', $data['eur']) : 0;
                    $fechaFormateada = isset($data['date']) ? self::formatearFecha($data['date']) : 'Hoy';
                    
                    return [
                        'rate' => floatval($usd),
                        'euro' => floatval($eur),
                        'fecha' => $fechaFormateada
                    ];
                }
            }
        }
        
        return null;
    }

    /**
     * Obtiene la tasa desde API Secundaria (bcvapi.tech) - Backup
     */
    private static function fetchFromSecondaryAPI($db)
    {
        $ch = curl_init(self::$apiSecundaria);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: ' . BCVAPI_SECONDARY_API_KEY,
            'Content-Type: application/json'
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode === 200 && $response) {
            $data = json_decode($response, true);
            
            if (isset($data['tasa'])) {
                self::incrementarConsultas($db);
                $fechaFormateada = isset($data['fecha']) ? self::formatearFecha($data['fecha']) : 'Hoy';
                
                return [
                    'rate' => floatval($data['tasa']),
                    'fecha' => $fechaFormateada
                ];
            }
        }
        
        return null;
    }

    /**
     * Obtiene historial de tasas (últimos 30 días por defecto)
     */
    public static function getHistorial($from = null, $to = null)
    {
        if (!$from) {
            $from = date('Y-m-d', strtotime('-30 days'));
        }
        if (!$to) {
            $to = date('Y-m-d');
        }
        
        $url = self::$apiHistorial . "?from={$from}&to={$to}";
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Accept: application/json',
            'x-dolarvzla-key: ' . BCVAPI_PRIMARY_API_KEY
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        
        if ($httpCode === 200 && $response) {
            $data = json_decode($response, true);
            
            // Verificar si la respuesta es un array
            if (is_array($data)) {
                // Si tiene una clave 'data' o 'rates', usar esa
                if (isset($data['data']) && is_array($data['data'])) {
                    $historial = $data['data'];
                } elseif (isset($data['rates']) && is_array($data['rates'])) {
                    $historial = $data['rates'];
                } else {
                    // Asumir que la respuesta es directamente el array
                    $historial = $data;
                }
                
                return [
                    'success' => true,
                    'historial' => $historial
                ];
            }
        }
        
        return [
            'success' => false,
            'historial' => [],
            'message' => 'No se pudo obtener el historial',
            'debug' => ['httpCode' => $httpCode, 'error' => $curlError]
        ];
    }

    /**
     * Formatea fecha a formato legible
     */
    private static function formatearFecha($fechaStr)
    {
        try {
            $fecha = new DateTime($fechaStr);
            $fecha->setTimezone(new DateTimeZone('America/Caracas'));
            
            $dias = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
            $meses = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
            
            $diaSemana = $dias[intval($fecha->format('w'))];
            $dia = $fecha->format('j');
            $mes = $meses[intval($fecha->format('n')) - 1];
            $anio = $fecha->format('Y');
            
            return "{$diaSemana}, {$dia} {$mes} {$anio}";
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
    private static function saveToCache($db, $rate, $fecha, $euro = 0)
    {
        self::setConfig($db, 'bcv_cache_time', time());
        self::setConfig($db, 'bcv_cache_rate', $rate);
        self::setConfig($db, 'bcv_cache_fecha', $fecha);
        self::setConfig($db, 'bcv_cache_euro', $euro);
        self::setConfig($db, 'bcv_last_rate', $rate);
        self::setConfig($db, 'bcv_last_fecha', $fecha);
        self::setConfig($db, 'bcv_last_euro', $euro);
    }

    /**
     * Obtiene las consultas restantes del mes (para API secundaria)
     */
    private static function getConsultasRestantes($db)
    {
        $mesActual = date('Y-m');
        $mesGuardado = self::getConfig($db, 'bcv_api_mes', '');
        
        if ($mesGuardado !== $mesActual) {
            self::setConfig($db, 'bcv_api_mes', $mesActual);
            self::setConfig($db, 'bcv_api_consultas', '0');
            return 50;
        }
        
        $consultasUsadas = intval(self::getConfig($db, 'bcv_api_consultas', '0'));
        return max(0, 50 - $consultasUsadas);
    }

    /**
     * Incrementa el contador de consultas (para API secundaria)
     */
    private static function incrementarConsultas($db)
    {
        $consultasActuales = intval(self::getConfig($db, 'bcv_api_consultas', '0'));
        self::setConfig($db, 'bcv_api_consultas', $consultasActuales + 1);
    }

    /**
     * Obtiene información de uso de la API secundaria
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
     * Guarda configuración en la base de datos
     */
    private static function setConfig($db, $key, $value)
    {
        $db->query('SELECT id FROM configuracion WHERE clave = :clave');
        $db->bind(':clave', $key);
        $exists = $db->single();
        
        if ($exists) {
            $db->query('UPDATE configuracion SET valor = :valor, fecha_actualizacion = NOW() WHERE clave = :clave');
            $db->bind(':valor', $value);
            $db->bind(':clave', $key);
        } else {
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
            'show_ticker' => self::getConfig($db, 'bcv_show_ticker', '1') === '1',
            'use_backup_api' => self::getConfig($db, 'bcv_use_backup_api', '0') === '1'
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
     * Fuerza una actualización desde la API
     */
    public static function forceRefresh()
    {
        $db = new DB();
        self::setConfig($db, 'bcv_cache_time', '0');
        return self::getRate();
    }

    /**
     * Habilitar/deshabilitar API de backup
     */
    public static function setBackupApiEnabled($enabled)
    {
        $db = new DB();
        self::setConfig($db, 'bcv_use_backup_api', $enabled ? '1' : '0');
        return true;
    }
}
