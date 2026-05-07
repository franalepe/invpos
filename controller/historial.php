<?php
require_once __DIR__ . "/../lib/db.php";
require_once __DIR__ . "/../helpers/session_helper.php";

class HistorialController
{
    private $db;

    public function __construct()
    {
        $this->db = new DB;
    }

    public function getRecent($limit = 10)
    {
        $this->db->query('
            SELECT h.*, i.NAME as nombre_producto, u.userName as user_name
            FROM historial h
            LEFT JOIN items i ON h.id_producto = i.ID
            LEFT JOIN users u ON h.user_id = u.userId
            ORDER BY h.fecha DESC
            LIMIT :limit
        ');
        $this->db->bind(':limit', $limit);
        $historial = $this->db->resultSet();
        
        // Convertir a array
        $result = [];
        foreach ($historial as $item) {
            $result[] = is_object($item) ? (array)$item : $item;
        }
        
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'historial' => $result
        ]);
    }

    public function clear()
    {
        header('Content-Type: application/json');
        if (!isAdmin()) {
            echo json_encode(['success' => false, 'message' => 'No autorizado']);
            return;
        }
        $this->db->query('TRUNCATE TABLE historial');
        if ($this->db->execute()) {
            require_once __DIR__ . "/../helpers/audit_log.php";
            AuditLog::log('CLEAR_LOGS', 'Limpieza del historial de actividad reciente', 'historial');
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false]);
        }
    }
}

// Instanciar controlador
$historialController = new HistorialController;

// Manejar peticiones
if (isset($_GET['action'])) {
    switch ($_GET['action']) {
        case 'getRecent':
            $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;
            $historialController->getRecent($limit);
            break;
        case 'clear':
            $historialController->clear();
            break;
        default:
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Acción no válida']);
    }
}
