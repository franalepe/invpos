<?php
require_once __DIR__ . '/../lib/db.php';

class BCVRate
{
    private static $cacheTime = 30;
    private static $apiPrimaria = 'https://api.dolarvzla.com/public/bcv/exchange-rate';
    private static $apiHistorial = 'https://api.dolarvzla.com/public/bcv/exchange-rate/list';
    private static $apiSecundaria = 'https://bcvapi.tech/api/v1/dolar';
    private static $db = null;

    private static function getDb()
    {
        if (self::$db === null) {
            self::$db = new DB();
        }
        return self::$db;
    }

    public static function getRateFromSession()
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }

        if (!empty($_SESSION['bcv_data'])) {
            return $_SESSION['bcv_data'];
        }

        $db = self::getDb();
        $lastRate = floatval(self::getConfig($db, 'bcv_last_rate', '0'));
        $lastFecha = self::getConfig($db, 'bcv_last_fecha', '');
        $lastEuro = floatval(self::getConfig($db, 'bcv_last_euro', '0'));

        if ($lastRate > 0) {
            $data = [
                'rate' => $lastRate,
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

    public static function refreshAndStoreInSession()
    {
        $result = self::getRate();
        self::storeInSession($result);
        return $result;
    }

    public static function storeInSession($data)
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }
        $_SESSION['bcv_data'] = $data;
    }

    public static function getRate()
    {
        $db = self::getDb();
        $internetEnabled = self::getConfig($db, 'bcv_internet_enabled', '1') === '1';

        if (!$internetEnabled) {
            $manualRate = floatval(self::getConfig($db, 'bcv_manual_rate', '0'));
            return [
                'rate' => $manualRate,
                'euro' => 0,
                'source' => 'manual',
                'success' => $manualRate > 0,
                'message' => $manualRate > 0 ? 'Tasa personalizada' : 'Sin configurar',
                'fecha' => 'Configuración manual'
            ];
        }

        $cached = self::getFromCache($db);
        $fechaCache = self::getConfig($db, 'bcv_cache_fecha', '');
        $euroCache = floatval(self::getConfig($db, 'bcv_cache_euro', '0'));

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

        $useBackup = self::getConfig($db, 'bcv_use_backup_api', '0') === '1';

        if ($useBackup && self::getConsultasRestantes($db) > 0) {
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

        $lastRate = floatval(self::getConfig($db, 'bcv_last_rate', '0'));
        $lastFecha = self::getConfig($db, 'bcv_last_fecha', '');
        $lastEuro = floatval(self::getConfig($db, 'bcv_last_euro', '0'));

        if ($lastRate > 0) {
            return [
                'rate' => $lastRate,
                'euro' => $lastEuro,
                'source' => 'last_known',
                'success' => true,
                'message' => 'Última tasa',
                'fecha' => $lastFecha ?: 'Fecha no disponible'
            ];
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

    private static function fetchFromPrimaryAPI()
    {
        if (empty(BCVAPI_PRIMARY_API_KEY)) {
            return null;
        }

        $ch = curl_init(self::$apiPrimaria);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Accept: application/json',
            'x-dolarvzla-key: ' . BCVAPI_PRIMARY_API_KEY
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response) {
            $data = json_decode($response, true);

            if (isset($data['error'])) {
                if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
                    session_start();
                }
                $_SESSION['bcv_api_key_error'] = true;

                require_once __DIR__ . '/../helpers/session_helper.php';
                if (isAdmin()) {
                    flash(
                        'bcv_api_key',
                        'API Key del BCV inválida o vencida. Revise la sección Configuración o actualice la clave en config.json.',
                        'alert alert-danger'
                    );
                } else {
                    flash(
                        'bcv_api_key',
                        'No se pudo obtener la tasa del BCV. Contacte al administrador del sistema.',
                        'alert alert-warning'
                    );
                }
                return null;
            }

            if ($httpCode === 200) {
                if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
                    session_start();
                }
                unset($_SESSION['bcv_api_key_error']);

                if (isset($data['current'])) {
                    $current = $data['current'];
                    $usd = isset($current['usd']) ? str_replace(',', '.', (string)$current['usd']) : 0;
                    $eur = isset($current['eur']) ? str_replace(',', '.', (string)$current['eur']) : 0;
                    $fechaFormateada = isset($current['date']) ? self::formatearFecha($current['date']) : 'Hoy';

                    return [
                        'rate' => floatval($usd),
                        'euro' => floatval($eur),
                        'fecha' => $fechaFormateada
                    ];
                } elseif (isset($data['usd'])) {
                    $usd = str_replace(',', '.', (string)$data['usd']);
                    $eur = isset($data['eur']) ? str_replace(',', '.', (string)$data['eur']) : 0;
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

    private static function fetchFromSecondaryAPI($db)
    {
        if (empty(BCVAPI_SECONDARY_API_KEY)) {
            return null;
        }

        $ch = curl_init(self::$apiSecundaria);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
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

    public static function getHistorial($from = null, $to = null)
    {
        if (!$from || !preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$from)) {
            $from = date('Y-m-d', strtotime('-30 days'));
        }
        if (!$to || !preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$to)) {
            $to = date('Y-m-d');
        }

        $url = self::$apiHistorial . '?from=' . rawurlencode($from) . '&to=' . rawurlencode($to);

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Accept: application/json',
            'x-dolarvzla-key: ' . BCVAPI_PRIMARY_API_KEY
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode === 200 && $response) {
            $data = json_decode($response, true);

            if (is_array($data)) {
                if (isset($data['data']) && is_array($data['data'])) {
                    $historial = $data['data'];
                } elseif (isset($data['rates']) && is_array($data['rates'])) {
                    $historial = $data['rates'];
                } else {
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
            'message' => 'No se pudo obtener el historial'
        ];
    }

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

    private static function getFromCache($db)
    {
        $cacheTime = intval(self::getConfig($db, 'bcv_cache_time', '0'));
        $cacheRate = self::getConfig($db, 'bcv_cache_rate', '0');

        if ($cacheTime > 0 && (time() - $cacheTime) < self::$cacheTime) {
            return floatval($cacheRate);
        }

        return null;
    }

    private static function saveToCache($db, $rate, $fecha, $euro = 0)
    {
        self::setConfig($db, 'bcv_cache_time', (string)time());
        self::setConfig($db, 'bcv_cache_rate', (string)$rate);
        self::setConfig($db, 'bcv_cache_fecha', (string)$fecha);
        self::setConfig($db, 'bcv_cache_euro', (string)$euro);
        self::setConfig($db, 'bcv_last_rate', (string)$rate);
        self::setConfig($db, 'bcv_last_fecha', (string)$fecha);
        self::setConfig($db, 'bcv_last_euro', (string)$euro);
    }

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

    private static function incrementarConsultas($db)
    {
        $consultasActuales = intval(self::getConfig($db, 'bcv_api_consultas', '0'));
        self::setConfig($db, 'bcv_api_consultas', (string)($consultasActuales + 1));
    }

    public static function getApiUsage()
    {
        $db = self::getDb();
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

    public static function toBolivares($usd)
    {
        $rateData = self::getRate();
        if ($rateData['success'] && $rateData['rate'] > 0) {
            return (float)$usd * $rateData['rate'];
        }
        return null;
    }

    public static function formatBs($amount)
    {
        if ($amount === null) {
            return '---';
        }
        return 'Bs. ' . number_format((float)$amount, 2, ',', '.');
    }

    public static function formatUSD($amount)
    {
        return '$' . number_format((float)$amount, 2, '.', ',');
    }

    private static function getConfig($db, $key, $default = null)
    {
        $db->query('SELECT valor FROM configuracion WHERE clave = :clave');
        $db->bind(':clave', $key);
        $row = $db->single();
        return $row ? $row->valor : $default;
    }

    private static function setConfig($db, $key, $value)
    {
        $db->query('SELECT id FROM configuracion WHERE clave = :clave');
        $db->bind(':clave', $key);
        $exists = $db->single();

        if ($exists) {
            $db->query('UPDATE configuracion SET valor = :valor, fecha_actualizacion = NOW() WHERE clave = :clave');
            $db->bind(':valor', (string)$value);
            $db->bind(':clave', $key);
        } else {
            $db->query('INSERT INTO configuracion (clave, valor, descripcion) VALUES (:clave, :valor, :desc)');
            $db->bind(':clave', $key);
            $db->bind(':valor', (string)$value);
            $db->bind(':desc', 'Configuración BCV API');
        }

        $db->execute();
    }

    public static function saveManualRate($rate, $internetEnabled, $showTicker = true)
    {
        $db = self::getDb();
        self::setConfig($db, 'bcv_internet_enabled', $internetEnabled ? '1' : '0');
        self::setConfig($db, 'bcv_manual_rate', (string)$rate);
        self::setConfig($db, 'bcv_show_ticker', $showTicker ? '1' : '0');
        return true;
    }

    public static function getSettings()
    {
        $db = self::getDb();
        return [
            'internet_enabled' => self::getConfig($db, 'bcv_internet_enabled', '1') === '1',
            'manual_rate' => floatval(self::getConfig($db, 'bcv_manual_rate', '0')),
            'show_ticker' => self::getConfig($db, 'bcv_show_ticker', '1') === '1',
            'use_backup_api' => self::getConfig($db, 'bcv_use_backup_api', '0') === '1'
        ];
    }

    public static function showTicker()
    {
        $db = self::getDb();
        return self::getConfig($db, 'bcv_show_ticker', '1') === '1';
    }

    public static function forceRefresh()
    {
        $db = self::getDb();
        self::setConfig($db, 'bcv_cache_time', '0');
        return self::getRate();
    }

    public static function setBackupApiEnabled($enabled)
    {
        $db = self::getDb();
        self::setConfig($db, 'bcv_use_backup_api', $enabled ? '1' : '0');
        return true;
    }
}
