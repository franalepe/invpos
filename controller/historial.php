<?php
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../helpers/session_helper.php';

class HistorialController
{
    private $db;

    public function __construct()
    {
        $this->db = new DB();
    }

    private function getHistorialColumns()
    {
        $this->db->query('SHOW COLUMNS FROM historial');
        $rows = $this->db->resultSet();
        $cols = [];
        foreach ($rows as $row) {
            $cols[] = $row->Field;
        }
        return $cols;
    }

    public function getRecent($limit = 10)
    {
        requireAuthJson();
        $limit = max(1, min(1000, (int)$limit));

        $cols = $this->getHistorialColumns();
        $hasUserId = in_array('user_id', $cols, true);
        $hasUserName = in_array('user_name', $cols, true);

        if ($hasUserId && $hasUserName) {
            $sql = '
                SELECT h.*, i.NAME AS nombre_producto,
                       COALESCE(NULLIF(h.user_name, \'\'), u.userName, \'Sistema\') AS user_name
                FROM historial h
                LEFT JOIN items i ON h.id_producto = i.ID
                LEFT JOIN users u ON h.user_id = u.userId
                ORDER BY h.fecha DESC
                LIMIT :limit
            ';
        } elseif ($hasUserId) {
            $sql = '
                SELECT h.*, i.NAME AS nombre_producto,
                       COALESCE(u.userName, \'Sistema\') AS user_name
                FROM historial h
                LEFT JOIN items i ON h.id_producto = i.ID
                LEFT JOIN users u ON h.user_id = u.userId
                ORDER BY h.fecha DESC
                LIMIT :limit
            ';
        } else {
            $sql = '
                SELECT h.*, i.NAME AS nombre_producto,
                       COALESCE(NULLIF(h.user_name, \'\'), \'Sistema\') AS user_name
                FROM historial h
                LEFT JOIN items i ON h.id_producto = i.ID
                ORDER BY h.fecha DESC
                LIMIT :limit
            ';
        }

        $this->db->query($sql);
        $this->db->bind(':limit', $limit, PDO::PARAM_INT);
        $historial = $this->db->resultSet();

        $result = [];
        foreach ($historial as $item) {
            $result[] = is_object($item) ? (array)$item : $item;
        }

        jsonResponse([
            'success' => true,
            'historial' => $result
        ]);
    }

    public function clear()
    {
        requireAdminJson();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            jsonResponse(['success' => false, 'message' => 'Método no permitido'], 405);
        }
        requireCSRF();

        $this->db->query('TRUNCATE TABLE historial');
        if ($this->db->execute()) {
            require_once __DIR__ . '/../helpers/audit_log.php';
            AuditLog::log('CLEAR_LOGS', 'Limpieza del historial de actividad reciente', 'historial');
            jsonResponse(['success' => true]);
        }

        jsonResponse(['success' => false, 'message' => 'No se pudo limpiar el historial']);
    }
}

$historialController = new HistorialController();
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'getRecent':
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
        $historialController->getRecent($limit);
        break;
    case 'clear':
        $historialController->clear();
        break;
    default:
        jsonResponse(['success' => false, 'message' => 'Acción no válida'], 400);
}
