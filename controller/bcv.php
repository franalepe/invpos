<?php
require_once __DIR__ . "/../helpers/session_helper.php";
require_once __DIR__ . "/../helpers/bcv_rate.php";

requireLogin();

if (isset($_GET['action'])) {
    switch ($_GET['action']) {
        case 'refresh':
            // Forzar actualización desde la API
            $result = BCVRate::forceRefresh();
            BCVRate::storeInSession($result);
            
            if ($result['success']) {
                $msg = 'Tasa BCV actualizada: ' . number_format($result['rate'], 2, ',', '.') . ' Bs/$';
                if ($result['euro'] > 0) {
                    $msg .= ' | EUR: ' . number_format($result['euro'], 2, ',', '.') . ' Bs';
                }
                $msg .= ' (Fuente: ' . $result['message'] . ')';
                flash('config', $msg, 'alert alert-success');
            } else {
                flash('config', 'No se pudo actualizar la tasa: ' . $result['message'], 'alert alert-warning');
            }
            
            redirect('../view/configuracion.php');
            break;
            
        case 'getRate':
            header('Content-Type: application/json');
            echo json_encode(BCVRate::getRateFromSession());
            break;
            
        case 'getUsage':
            header('Content-Type: application/json');
            echo json_encode(BCVRate::getApiUsage());
            break;
            
        case 'historial':
            header('Content-Type: application/json');
            $from = isset($_GET['from']) ? $_GET['from'] : null;
            $to = isset($_GET['to']) ? $_GET['to'] : null;
            echo json_encode(BCVRate::getHistorial($from, $to));
            break;
            
        case 'setBackup':
            if (isAdmin()) {
                $enabled = isset($_POST['enabled']) && $_POST['enabled'] == '1';
                BCVRate::setBackupApiEnabled($enabled);
                header('Content-Type: application/json');
                echo json_encode(['success' => true]);
            }
            break;
            
        default:
            redirect('../view/configuracion.php');
    }
}
