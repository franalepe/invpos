<?php
require_once __DIR__ . '/../helpers/session_helper.php';
require_once __DIR__ . '/../helpers/bcv_rate.php';
require_once __DIR__ . '/../helpers/audit_log.php';

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'refresh':
        requireLogin();
        if (!isAdmin()) {
            flash('login', 'No tiene permisos para realizar esta acción', 'alert alert-danger');
            redirect('../view/dashboard.php');
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('../view/configuracion.php');
        }
        requireCSRF();

        $result = BCVRate::forceRefresh();
        BCVRate::storeInSession($result);

        if ($result['success']) {
            $msg = 'Tasa BCV actualizada: ' . number_format($result['rate'], 2, ',', '.') . ' Bs/$';
            if ($result['euro'] > 0) {
                $msg .= ' | EUR: ' . number_format($result['euro'], 2, ',', '.') . ' Bs';
            }
            $msg .= ' (Fuente: ' . $result['message'] . ')';
            AuditLog::log('UPDATE', 'Actualización manual de tasa BCV desde API', 'configuracion');
            flash('config', $msg, 'alert alert-success');
        } else {
            flash('config', 'No se pudo actualizar la tasa: ' . $result['message'], 'alert alert-warning');
        }

        redirect('../view/configuracion.php');
        break;

    case 'getRate':
        requireAuthJson();
        jsonResponse(BCVRate::getRateFromSession());
        break;

    case 'getUsage':
        requireAdminJson();
        jsonResponse(BCVRate::getApiUsage());
        break;

    case 'historial':
        requireAdminJson();
        $from = $_GET['from'] ?? null;
        $to = $_GET['to'] ?? null;
        jsonResponse(BCVRate::getHistorial($from, $to));
        break;

    case 'setBackup':
        requireAdminJson();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            jsonResponse(['success' => false, 'message' => 'Método no permitido'], 405);
        }
        requireCSRF();
        $enabled = isset($_POST['enabled']) && $_POST['enabled'] == '1';
        BCVRate::setBackupApiEnabled($enabled);
        AuditLog::log('UPDATE', 'API de respaldo BCV ' . ($enabled ? 'activada' : 'desactivada'), 'configuracion');
        jsonResponse(['success' => true]);
        break;

    default:
        requireLogin();
        redirect('../view/configuracion.php');
}
