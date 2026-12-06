<?php
require_once __DIR__ . '/../helpers/session_helper.php';
require_once __DIR__ . '/../helpers/audit_log.php';

requireAdminJson();

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'getLogs':
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 100;
        $userId = isset($_GET['user_id']) && $_GET['user_id'] !== '' ? (int)$_GET['user_id'] : null;
        $type = isset($_GET['type']) && $_GET['type'] !== '' ? trim($_GET['type']) : null;

        $logs = AuditLog::getLogs($limit, $userId, $type);
        $result = [];
        foreach ($logs as $log) {
            $result[] = is_object($log) ? (array)$log : $log;
        }

        jsonResponse(['success' => true, 'logs' => $result]);
        break;

    case 'clearLogs':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            jsonResponse(['success' => false, 'message' => 'Método no permitido'], 405);
        }
        requireCSRF();

        $clearType = ($_POST['type'] ?? 'all') === 'old' ? 'old' : 'all';
        $adminPassword = trim($_POST['adminPassword'] ?? '');

        require_once __DIR__ . '/../model/User.php';
        $userModel = new User();
        $user = $userModel->getUserById($_SESSION['userId']);

        if (!$user || !password_verify($adminPassword, $user->userPwd)) {
            jsonResponse(['success' => false, 'message' => 'Contraseña de administrador incorrecta']);
        }

        if (AuditLog::clearLogs($clearType)) {
            $desc = $clearType === 'all'
                ? 'Limpieza total de la bitácora'
                : 'Limpieza de bitácora (registros mayores a 30 días)';
            AuditLog::log('CLEAR_LOGS', $desc, 'audit_log');
            jsonResponse(['success' => true]);
        }

        jsonResponse(['success' => false, 'message' => 'Error al limpiar la bitácora']);
        break;

    default:
        jsonResponse(['success' => false, 'message' => 'Acción no válida'], 400);
}
