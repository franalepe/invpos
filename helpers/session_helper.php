<?php
function isHttpsRequest()
{
    return (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);
}

function initSecureSession()
{
    if (session_status() === PHP_SESSION_NONE) {
        if (!headers_sent()) {
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'domain' => '',
                'secure' => isHttpsRequest(),
                'httponly' => true,
                'samesite' => 'Strict'
            ]);
            session_name('INVPOS_SESSION');
        }
        session_start();
    }

    if (!isset($_SESSION['created'])) {
        $_SESSION['created'] = time();
    } elseif (time() - $_SESSION['created'] > 1800) {
        if (!headers_sent()) {
            session_regenerate_id(true);
        }
        $_SESSION['created'] = time();
    }
}

initSecureSession();

function getCSRFToken()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRFToken($token)
{
    if (empty($_SESSION['csrf_token']) || !is_string($token) || $token === '') {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function csrfField()
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(getCSRFToken(), ENT_QUOTES, 'UTF-8') . '">';
}

function isAjaxRequest()
{
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        return true;
    }
    if (!empty($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) {
        return true;
    }
    return false;
}

function jsonResponse($data, $statusCode = 200)
{
    if (!headers_sent()) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
    }
    $flags = defined('JSON_INVALID_UTF8_SUBSTITUTE') ? JSON_INVALID_UTF8_SUBSTITUTE : 0;
    echo json_encode($data, $flags);
    exit();
}

function isLocalNetworkHost()
{
    $remoteAddr = $_SERVER['REMOTE_ADDR'] ?? '';
    if ($remoteAddr !== '' && filter_var($remoteAddr, FILTER_VALIDATE_IP)) {
        return filter_var($remoteAddr, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
    }
    $host = $_SERVER['HTTP_HOST'] ?? '';
    return preg_match('/^(localhost|127\.0\.0\.1|::1)(:\d+)?$/', $host) === 1;
}

function requireCSRF()
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!verifyCSRFToken($token)) {
            if (isAjaxRequest()) {
                jsonResponse(['success' => false, 'message' => 'Sesión inválida o expirada. Recargue la página.'], 403);
            }
            http_response_code(403);
            die('Error de seguridad: Token CSRF inválido o expirado.');
        }
    }
}

function flash($name = '', $message = '', $class = 'alert alert-primary')
{
    static $assetsIncluded = false;

    if ($name === '') {
        return;
    }

    if ($message !== '' && empty($_SESSION[$name])) {
        $_SESSION[$name] = $message;
        $_SESSION[$name . '_class'] = $class;
    } elseif ($message === '' && !empty($_SESSION[$name])) {
        if (!$assetsIncluded) {
            $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
            $projectRoot = $scriptDir;
            $knownDirs = ['view', 'controller', 'helpers', 'model', 'lib'];
            if (in_array(basename($projectRoot), $knownDirs, true)) {
                $projectRoot = str_replace('\\', '/', dirname($projectRoot));
            }
            $assetsBase = rtrim($projectRoot, '/') . '/view/assets';
            echo '<link rel="stylesheet" href="' . htmlspecialchars($assetsBase, ENT_QUOTES, 'UTF-8') . '/css/flash-toast.css">';
            echo '<script src="' . htmlspecialchars($assetsBase, ENT_QUOTES, 'UTF-8') . '/js/flash-toast.js" defer></script>';
            $assetsIncluded = true;
        }

        $savedClass = !empty($_SESSION[$name . '_class']) ? $_SESSION[$name . '_class'] : 'alert alert-primary';
        $safeClass = preg_replace('/[^a-zA-Z0-9_\-\s]/', '', $savedClass);

        $icon = 'bi-info-circle-fill';
        if (strpos($safeClass, 'alert-success') !== false) {
            $icon = 'bi-check-circle-fill';
        } elseif (strpos($safeClass, 'alert-danger') !== false) {
            $icon = 'bi-exclamation-triangle-fill';
        } elseif (strpos($safeClass, 'alert-warning') !== false) {
            $icon = 'bi-exclamation-circle-fill';
        }

        $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '', $name);
        $uniqueId = 'flash-' . $safeName . '-' . uniqid();
        $escapedMessage = htmlspecialchars((string)$_SESSION[$name], ENT_QUOTES, 'UTF-8');

        echo '<div id="' . $uniqueId . '" class="flash-toast ' . $safeClass . '" role="alert">'
            . '<div class="flash-toast-body">'
            . '<i class="bi ' . $icon . ' flash-toast-icon"></i>'
            . '<span>' . $escapedMessage . '</span>'
            . '<button type="button" class="btn-close btn-close-sm" onclick="dismissFlashToast(\'' . $uniqueId . '\')" aria-label="Cerrar"></button>'
            . '</div>'
            . '<div class="flash-toast-progress"><div class="flash-toast-progress-bar"></div></div>'
            . '</div>';

        unset($_SESSION[$name], $_SESSION[$name . '_class']);
    }
}

function redirect($location)
{
    if (php_sapi_name() === 'cli') {
        return;
    }
    header('Location: ' . $location);
    exit();
}

function isLoggedIn()
{
    return !empty($_SESSION['userId']);
}

function requireLogin($redirectTo = '../view/login.php')
{
    if (!isLoggedIn()) {
        flash('login', 'Por favor, inicie sesión para continuar', 'alert alert-warning');
        redirect($redirectTo);
    }
}

function requireAuthJson()
{
    if (!isLoggedIn()) {
        jsonResponse(['success' => false, 'message' => 'No autenticado'], 401);
    }
}

function requireAdminJson()
{
    if (!isLoggedIn() || !isAdmin()) {
        jsonResponse(['success' => false, 'message' => 'Acceso denegado. Se requieren permisos de administrador.'], 403);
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
    return isset($_SESSION['isAdmin']) && (int)$_SESSION['isAdmin'] === 1;
}

function isTrustedDevice($userId)
{
    $token = $_COOKIE['trusted_device'] ?? null;
    if (!$token || !is_string($token)) {
        return false;
    }

    require_once __DIR__ . '/../lib/db.php';
    $db = new DB();
    $tokenHash = hash('sha256', $token);

    $db->query('SELECT id FROM trusted_devices WHERE (device_token = :token_hash OR device_token = :token_raw) AND user_id = :user_id AND expires_at > NOW()');
    $db->bind(':token_hash', $tokenHash);
    $db->bind(':token_raw', $token);
    $db->bind(':user_id', (int)$userId, PDO::PARAM_INT);
    $device = $db->single();

    if ($device) {
        $db->query('UPDATE trusted_devices SET last_used = NOW(), device_token = :token_hash WHERE id = :id');
        $db->bind(':token_hash', $tokenHash);
        $db->bind(':id', (int)$device->id, PDO::PARAM_INT);
        $db->execute();
        return true;
    }

    return false;
}

function trustThisDevice($userId)
{
    require_once __DIR__ . '/../lib/db.php';
    $db = new DB();

    $rawToken = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $rawToken);
    $expiresAt = date('Y-m-d H:i:s', strtotime('+30 days'));
    $deviceName = getBrowserName();
    $ipAddress = getClientIP();
    $userAgent = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500);

    $db->query('INSERT INTO trusted_devices (user_id, device_token, device_name, ip_address, user_agent, expires_at)
                VALUES (:user_id, :token, :device_name, :ip_address, :user_agent, :expires_at)');
    $db->bind(':user_id', (int)$userId, PDO::PARAM_INT);
    $db->bind(':token', $tokenHash);
    $db->bind(':device_name', $deviceName);
    $db->bind(':ip_address', $ipAddress);
    $db->bind(':user_agent', $userAgent);
    $db->bind(':expires_at', $expiresAt);

    if ($db->execute()) {
        setcookie('trusted_device', $rawToken, [
            'expires' => strtotime('+30 days'),
            'path' => '/',
            'secure' => isHttpsRequest(),
            'httponly' => true,
            'samesite' => 'Strict'
        ]);
        return true;
    }
    return false;
}

function removeTrustedDevice()
{
    $token = $_COOKIE['trusted_device'] ?? null;
    if ($token && is_string($token)) {
        require_once __DIR__ . '/../lib/db.php';
        $db = new DB();
        $db->query('DELETE FROM trusted_devices WHERE device_token = :token_hash OR device_token = :token_raw');
        $db->bind(':token_hash', hash('sha256', $token));
        $db->bind(':token_raw', $token);
        $db->execute();
    }

    setcookie('trusted_device', '', [
        'expires' => time() - 3600,
        'path' => '/',
        'secure' => isHttpsRequest(),
        'httponly' => true,
        'samesite' => 'Strict'
    ]);
}

function getClientIP()
{
    $remoteAddr = $_SERVER['REMOTE_ADDR'] ?? '';
    if ($remoteAddr !== '' && filter_var($remoteAddr, FILTER_VALIDATE_IP)) {
        return $remoteAddr;
    }
    return '0.0.0.0';
}

function getBrowserName()
{
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';

    if (strpos($userAgent, 'Edg') !== false) return 'Edge';
    if (strpos($userAgent, 'OPR') !== false || strpos($userAgent, 'Opera') !== false) return 'Opera';
    if (strpos($userAgent, 'Firefox') !== false) return 'Firefox';
    if (strpos($userAgent, 'Chrome') !== false) return 'Chrome';
    if (strpos($userAgent, 'Safari') !== false) return 'Safari';

    return 'Navegador desconocido';
}
