<?php
/**
 * INVPOS - Helper de Bitácora (Audit Log)
 * Registra todas las acciones importantes del sistema
 */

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

    /**
     * Registra una acción en la bitácora
     * @param string $action Tipo de acción (LOGIN, LOGOUT, CREATE, UPDATE, DELETE, etc.)
     * @param string $description Descripción detallada
     * @param string|null $tableAffected Tabla afectada (opcional)
     * @param int|null $recordId ID del registro afectado (opcional)
     */
    public static function log($action, $description, $tableAffected = null, $recordId = null)
    {
        $db = self::getDb();
        
        $userId = isset($_SESSION['userId']) ? $_SESSION['userId'] : null;
        $userName = isset($_SESSION['userName']) ? $_SESSION['userName'] : 'Sistema';
        $ipAddress = self::getClientIP();
        $userAgent = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';

        $db->query('INSERT INTO audit_log (user_id, user_name, action, description, table_affected, record_id, ip_address, user_agent) 
                    VALUES (:user_id, :user_name, :action, :description, :table_affected, :record_id, :ip_address, :user_agent)');
        
        $db->bind(':user_id', $userId);
        $db->bind(':user_name', $userName);
        $db->bind(':action', $action);
        $db->bind(':description', $description);
        $db->bind(':table_affected', $tableAffected);
        $db->bind(':record_id', $recordId);
        $db->bind(':ip_address', $ipAddress);
        $db->bind(':user_agent', $userAgent);
        
        return $db->execute();
    }

    /**
     * Obtiene la IP real del cliente
     */
    private static function getClientIP()
    {
        $ipKeys = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR'];
        
        foreach ($ipKeys as $key) {
            if (!empty($_SERVER[$key])) {
                $ip = $_SERVER[$key];
                // Si hay múltiples IPs, tomar la primera
                if (strpos($ip, ',') !== false) {
                    $ip = explode(',', $ip)[0];
                }
                return trim($ip);
            }
        }
        return 'UNKNOWN';
    }

    /**
     * Obtiene los logs para visualización
     */
    public static function getLogs($limit = 100, $userId = null, $action = null)
    {
        $db = self::getDb();
        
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
            $db->bind(':user_id', $userId);
        }
        if ($action) {
            $db->bind(':action', $action);
        }
        $db->bind(':limit', $limit, PDO::PARAM_INT);
        
        return $db->resultSet();
    }

    /**
     * Limpia la bitácora
     * @param string $type 'all' o 'old'
     */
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

    // Métodos de conveniencia para acciones comunes
    public static function loginSuccess($userId, $userName)
    {
        $_SESSION['userId'] = $userId;
        $_SESSION['userName'] = $userName;
        self::log('LOGIN', "Inicio de sesión exitoso para usuario: $userName");
    }

    public static function loginFailed($username)
    {
        self::log('LOGIN_FAILED', "Intento fallido de inicio de sesión para: $username");
    }

    public static function logout()
    {
        $userName = isset($_SESSION['userName']) ? $_SESSION['userName'] : 'Desconocido';
        self::log('LOGOUT', "Cierre de sesión: $userName");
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
        self::log('PASSWORD_CHANGE', "Contraseña cambiada", 'users', $userId);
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
