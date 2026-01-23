<?php
require_once __DIR__ . "/../helpers/session_helper.php";
require_once __DIR__ . "/../helpers/bcv_rate.php";

requireLogin();

if (isset($_GET['action'])) {
    switch ($_GET['action']) {
        case 'refresh':
            // Forzar actualización desde la API
            $result = BCVRate::forceRefresh();
            
            if ($result['success']) {
                flash('config', 'Tasa BCV actualizada: ' . number_format($result['rate'], 2, ',', '.') . ' Bs/$ (Fecha: ' . $result['fecha'] . ')', 'alert alert-success');
            } else {
                flash('config', 'No se pudo actualizar la tasa: ' . $result['message'], 'alert alert-warning');
            }
            
            redirect('../view/configuracion.php');
            break;
            
        case 'getRate':
            header('Content-Type: application/json');
            echo json_encode(BCVRate::getRate());
            break;
            
        case 'getUsage':
            header('Content-Type: application/json');
            echo json_encode(BCVRate::getApiUsage());
            break;
            
        default:
            redirect('../view/configuracion.php');
    }
}
