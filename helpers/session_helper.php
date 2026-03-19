<?php

// Configurar sesión segura ANTES de iniciarla
if (!isset($_SESSION)) {
    // Configurar cookies de sesión seguras
    $cookieParams = [
        'lifetime' => 0,                    // Expira al cerrar navegador
        'path' => '/',
        'domain' => '',
        'secure' => isset($_SERVER['HTTPS']), // Solo HTTPS si está disponible
        'httponly' => true,                   // No accesible por JavaScript
        'samesite' => 'Strict'               // Protección CSRF
    ];
    
    session_set_cookie_params($cookieParams);
    session_name('INVPOS_SESSION');
    session_start();
    
    // Regenerar ID de sesión periódicamente para prevenir session fixation
    if (!isset($_SESSION['created'])) {
        $_SESSION['created'] = time();
    } elseif (time() - $_SESSION['created'] > 1800) { // 30 minutos
        session_regenerate_id(true);
        $_SESSION['created'] = time();
    }
}

// ========== CSRF TOKEN ==========

/**
 * Genera o retorna el token CSRF actual
 */
function getCSRFToken()
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verifica si el token CSRF es válido
 */
function verifyCSRFToken($token)
{
    if (!isset($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Genera un campo hidden con el token CSRF
 */
function csrfField()
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(getCSRFToken()) . '">';
}

/**
 * Verifica CSRF en peticiones POST
 */
function requireCSRF()
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        if (!verifyCSRFToken($token)) {
            http_response_code(403);
            die('Error de seguridad: Token CSRF inválido');
        }
    }
}

// ========== FUNCIONES DE MENSAJES FLASH ==========

function flash($name = '', $message = '', $class = 'alert alert-primary')
{
    static $assetsIncluded = false;

    if (!empty($name)) {
        if (!empty($message) && empty($_SESSION[$name])) {
            $_SESSION[$name] = $message;
            $_SESSION[$name . '_class'] = $class;
        } elseif (empty($message) && !empty($_SESSION[$name])) {
            // Include global CSS/JS on first toast render
            if (!$assetsIncluded) {
                $scriptDir = dirname($_SERVER['SCRIPT_NAME']);
                $projectRoot = $scriptDir;
                // Navigate up from known subdirectories (view, controller, etc.)
                $knownDirs = ['view', 'controller', 'helpers', 'model', 'lib'];
                if (in_array(basename($projectRoot), $knownDirs)) {
                    $projectRoot = dirname($projectRoot);
                }
                $assetsBase = rtrim($projectRoot, '/') . '/view/assets';
                echo '<link rel="stylesheet" href="' . $assetsBase . '/css/flash-toast.css">';
                echo '<script src="' . $assetsBase . '/js/flash-toast.js" defer></script>';
                $assetsIncluded = true;
            }

            $class = !empty($_SESSION[$name . '_class']) ? $_SESSION[$name . '_class'] : 'alert alert-primary';
            
            // Determine icon based on alert type
            $icon = 'bi-info-circle-fill';
            if (strpos($class, 'alert-success') !== false) {
                $icon = 'bi-check-circle-fill';
            } elseif (strpos($class, 'alert-danger') !== false) {
                $icon = 'bi-exclamation-triangle-fill';
            } elseif (strpos($class, 'alert-warning') !== false) {
                $icon = 'bi-exclamation-circle-fill';
            }
            
            $uniqueId = 'flash-' . $name . '-' . uniqid();
            
            echo '<div id="' . $uniqueId . '" class="flash-toast ' . $class . '" role="alert">
                    <div class="flash-toast-body">
                        <i class="bi ' . $icon . ' flash-toast-icon"></i>
                        <span>' . $_SESSION[$name] . '</span>
                        <button type="button" class="btn-close btn-close-sm" onclick="dismissFlashToast(\'' . $uniqueId . '\')" aria-label="Close"></button>
                    </div>
                    <div class="flash-toast-progress"><div class="flash-toast-progress-bar"></div></div>
                  </div>';
            unset($_SESSION[$name]);
            unset($_SESSION[$name . '_class']);
        }
    }
}

// ========== FUNCIONES DE REDIRECCIÓN ==========

function redirect($location)
{
    if (php_sapi_name() === 'cli') {
        echo "Redirección omitida: $location\n";
        return;
    }
    header("location: " . $location);
    exit();
}

// ========== FUNCIONES DE AUTENTICACIÓN ==========

function isLoggedIn()
{
    return isset($_SESSION['userId']) && !empty($_SESSION['userId']);
}

function requireLogin($redirectTo = '../view/login.php')
{
    if (!isLoggedIn()) {
        flash("login", "Por favor, inicie sesión para continuar", "alert alert-warning");
        redirect($redirectTo);
    }
}

function getUserId()
{
    return $_SESSION['userId'] ?? null;
}

function getUserName()
{
    return $_SESSION['userName'] ?? null;
}

function isAdmin()
{
    return isset($_SESSION['isAdmin']) && $_SESSION['isAdmin'] == 1;
}

// ========== DISPOSITIVOS CONFIABLES ==========

/**
 * Verifica si el dispositivo actual es confiable
 */
function isTrustedDevice($userId)
{
    $token = $_COOKIE['trusted_device'] ?? null;
    if (!$token) {
        return false;
    }
    
    require_once __DIR__ . '/../lib/db.php';
    $db = new DB();
    
    $db->query('SELECT * FROM trusted_devices WHERE device_token = :token AND user_id = :user_id AND expires_at > NOW()');
    $db->bind(':token', $token);
    $db->bind(':user_id', $userId);
    $device = $db->single();
    
    if ($device) {
        // Actualizar último uso
        $db->query('UPDATE trusted_devices SET last_used = NOW() WHERE id = :id');
        $db->bind(':id', $device->id);
        $db->execute();
        return true;
    }
    
    return false;
}

/**
 * Registra el dispositivo como confiable por 30 días
 */
function trustThisDevice($userId)
{
    require_once __DIR__ . '/../lib/db.php';
    $db = new DB();
    
    // Generar token único
    $token = bin2hex(random_bytes(32));
    $expiresAt = date('Y-m-d H:i:s', strtotime('+30 days'));
    $deviceName = getBrowserName();
    $ipAddress = getClientIP();
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    $db->query('INSERT INTO trusted_devices (user_id, device_token, device_name, ip_address, user_agent, expires_at) 
                VALUES (:user_id, :token, :device_name, :ip_address, :user_agent, :expires_at)');
    $db->bind(':user_id', $userId);
    $db->bind(':token', $token);
    $db->bind(':device_name', $deviceName);
    $db->bind(':ip_address', $ipAddress);
    $db->bind(':user_agent', $userAgent);
    $db->bind(':expires_at', $expiresAt);
    
    if ($db->execute()) {
        // Establecer cookie segura
        setcookie('trusted_device', $token, [
            'expires' => strtotime('+30 days'),
            'path' => '/',
            'secure' => isset($_SERVER['HTTPS']),
            'httponly' => true,
            'samesite' => 'Strict'
        ]);
        return true;
    }
    return false;
}

/**
 * Elimina el dispositivo de confianza actual
 */
function removeTrustedDevice()
{
    $token = $_COOKIE['trusted_device'] ?? null;
    if ($token) {
        require_once __DIR__ . '/../lib/db.php';
        $db = new DB();
        $db->query('DELETE FROM trusted_devices WHERE device_token = :token');
        $db->bind(':token', $token);
        $db->execute();
    }
    
    // Eliminar cookie
    setcookie('trusted_device', '', [
        'expires' => time() - 3600,
        'path' => '/',
        'secure' => isset($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Strict'
    ]);
}

// ========== FUNCIONES AUXILIARES ==========

function getClientIP()
{
    $ipKeys = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];
    foreach ($ipKeys as $key) {
        if (!empty($_SERVER[$key])) {
            return explode(',', $_SERVER[$key])[0];
        }
    }
    return 'UNKNOWN';
}

function getBrowserName()
{
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    if (strpos($userAgent, 'Chrome') !== false) return 'Chrome';
    if (strpos($userAgent, 'Firefox') !== false) return 'Firefox';
    if (strpos($userAgent, 'Safari') !== false) return 'Safari';
    if (strpos($userAgent, 'Edge') !== false) return 'Edge';
    if (strpos($userAgent, 'Opera') !== false) return 'Opera';
    
    return 'Navegador desconocido';
}
