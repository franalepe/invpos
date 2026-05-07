<?php
require_once __DIR__ . "/../helpers/audit_log.php";
require_once __DIR__ . "/../helpers/session_helper.php";

// Solo permitir acceso a administradores
if (!isset($_SESSION['isAdmin']) || $_SESSION['isAdmin'] != 1) {
    header('HTTP/1.1 403 Forbidden');
    echo json_encode(['success' => false, 'message' => 'Acceso denegado. Se requieren permisos de administrador.']);
    exit;
}

// Manejar peticiones
if (isset($_GET['action'])) {
    switch ($_GET['action']) {
        case 'getLogs':
            $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 100;
            $userId = isset($_GET['user_id']) && $_GET['user_id'] !== '' ? intval($_GET['user_id']) : null;
            $action = isset($_GET['type']) && $_GET['type'] !== '' ? htmlspecialchars($_GET['type']) : null;
            
            $logs = AuditLog::getLogs($limit, $userId, $action);
            
            // Convertir objetos a array si es necesario
            $result = [];
            foreach ($logs as $log) {
                $result[] = is_object($log) ? (array)$log : $log;
            }
            
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'logs' => $result
            ]);
            break;

        case 'clearLogs':
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $type = isset($_POST['type']) ? $_POST['type'] : 'all';
                $adminPassword = trim($_POST['adminPassword'] ?? '');
                
                require_once __DIR__ . '/../model/User.php';
                $userModel = new User();
                $user = $userModel->getUserById($_SESSION['userId']);
                
                if (!$user || !password_verify($adminPassword, $user->userPwd)) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'message' => 'Contraseña de administrador incorrecta']);
                    break;
                }

                if (AuditLog::clearLogs($type)) {
                    $desc = $type === 'all' ? 'Limpieza total de la bitácora' : 'Limpieza de bitácora (registros > 30 días)';
                    AuditLog::log('CLEAR_LOGS', $desc, 'audit_log');
                    
                    header('Content-Type: application/json');
                    echo json_encode(['success' => true]);
                } else {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'message' => 'Error al limpiar la bitácora']);
                }
            }
            break;
            
        default:
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Acción no válida']);
    }
} else {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Falta parámetro de acción']);
}
