<?php
require_once __DIR__ . '/../lib/db.php';

class AuditLog
{
    private static $db = null;

    private static function getDb()
    {
        if (self::$db === null) {
            self::$db = new DB();
        }
        return self::$db;
    }

    public static function log($action, $description, $tableAffected = null, $recordId = null)
    {
        $db = self::getDb();

        $userId = isset($_SESSION['userId']) ? (int)$_SESSION['userId'] : null;
        $userName = $_SESSION['userName'] ?? 'Sistema';
        $ipAddress = function_exists('getClientIP')
            ? getClientIP()
            : (filter_var($_SERVER['REMOTE_ADDR'] ?? '', FILTER_VALIDATE_IP) ?: '0.0.0.0');
        $userAgent = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500);

        $db->query('INSERT INTO audit_log (user_id, user_name, action, description, table_affected, record_id, ip_address, user_agent)
                    VALUES (:user_id, :user_name, :action, :description, :table_affected, :record_id, :ip_address, :user_agent)');

        $db->bind(':user_id', $userId);
        $db->bind(':user_name', $userName);
        $db->bind(':action', $action);
        $db->bind(':description', $description);
        $db->bind(':table_affected', $tableAffected);
        $db->bind(':record_id', $recordId !== null ? (int)$recordId : null);
        $db->bind(':ip_address', $ipAddress);
        $db->bind(':user_agent', $userAgent);

        return $db->execute();
    }

    public static function getLogs($limit = 100, $userId = null, $action = null)
    {
        $db = self::getDb();
        $limit = max(1, min(1000, (int)$limit));

        $sql = 'SELECT * FROM audit_log WHERE 1=1';

        if ($userId) {
            $sql .= ' AND user_id = :user_id';
        }
        if ($action) {
            $sql .= ' AND action = :action';
        }

        $sql .= ' ORDER BY created_at DESC LIMIT :limit';

        $db->query($sql);

        if ($userId) {
            $db->bind(':user_id', (int)$userId, PDO::PARAM_INT);
        }
        if ($action) {
            $db->bind(':action', $action);
        }
        $db->bind(':limit', $limit, PDO::PARAM_INT);

        return $db->resultSet();
    }

    public static function clearLogs($type = 'all')
    {
        $db = self::getDb();
        if ($type === 'old') {
            $db->query('DELETE FROM audit_log WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)');
        } else {
            $db->query('TRUNCATE TABLE audit_log');
        }
        return $db->execute();
    }

    public static function loginSuccess($userId, $userName)
    {
        $_SESSION['userId'] = $userId;
        $_SESSION['userName'] = $userName;
        self::log('LOGIN', "Inicio de sesión exitoso para usuario: $userName", 'users', $userId);
    }

    public static function loginFailed($username)
    {
        self::log('LOGIN_FAILED', "Intento fallido de inicio de sesión para: $username", 'users');
    }

    public static function logout()
    {
        $userId = $_SESSION['userId'] ?? null;
        $userName = $_SESSION['userName'] ?? 'Desconocido';
        self::log('LOGOUT', "Cierre de sesión: $userName", 'users', $userId);
    }

    public static function userCreated($userId, $userName)
    {
        self::log('CREATE', "Usuario creado: $userName", 'users', $userId);
    }

    public static function userUpdated($userId, $userName)
    {
        self::log('UPDATE', "Usuario actualizado: $userName", 'users', $userId);
    }

    public static function passwordChanged($userId)
    {
        self::log('PASSWORD_CHANGE', 'Contraseña actualizada por el usuario', 'users', $userId);
    }

    public static function passwordReset($userId, $userName)
    {
        self::log('PASSWORD_RESET', "Contraseña restablecida para: $userName", 'users', $userId);
    }

    public static function productCreated($productId, $productName)
    {
        self::log('CREATE', "Producto creado: $productName", 'items', $productId);
    }

    public static function productUpdated($productId, $productName)
    {
        self::log('UPDATE', "Producto actualizado: $productName", 'items', $productId);
    }

    public static function saleCreated($facturaId, $total)
    {
        self::log('SALE', "Venta registrada por $total", 'facturas', $facturaId);
    }
}
