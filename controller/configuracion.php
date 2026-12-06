<?php
require_once __DIR__ . '/../helpers/session_helper.php';
require_once __DIR__ . '/../helpers/bcv_rate.php';
require_once __DIR__ . '/../helpers/audit_log.php';
require_once __DIR__ . '/../model/Configuracion.php';

requireLogin();

if (!isAdmin()) {
    flash('login', 'No tiene permisos para acceder a esta sección', 'alert alert-danger');
    redirect('../view/dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../view/configuracion.php');
}

requireCSRF();

$configModel = new Configuracion();
$formType = $_POST['form_type'] ?? 'empresa';

if ($formType === 'empresa') {
    $nombre = trim($_POST['empresa_nombre'] ?? '');
    $tipoRif = trim($_POST['empresa_tipo_rif'] ?? 'J');
    $rif = trim($_POST['empresa_rif'] ?? '');
    $direccion = trim($_POST['empresa_direccion'] ?? '');
    $telefono = trim($_POST['empresa_telefono'] ?? '');
    $email = trim($_POST['empresa_email'] ?? '');
    $ivaInput = trim($_POST['impuesto_iva'] ?? '16');
    $stockMinimoInput = trim($_POST['stock_minimo_alerta'] ?? '5');

    if ($nombre === '' || strlen($nombre) > 255) {
        flash('config', 'El nombre de la empresa es obligatorio y no debe exceder 255 caracteres.', 'alert alert-warning');
        redirect('../view/configuracion.php');
    }

    if (!in_array($tipoRif, ['V', 'E', 'J', 'G', 'P'], true)) {
        $tipoRif = 'J';
    }

    if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100)) {
        flash('config', 'El correo electrónico de la empresa no es válido.', 'alert alert-warning');
        redirect('../view/configuracion.php');
    }

    if (!is_numeric($ivaInput) || floatval($ivaInput) < 0 || floatval($ivaInput) > 100) {
        flash('config', 'El porcentaje de IVA debe estar entre 0 y 100.', 'alert alert-danger');
        redirect('../view/configuracion.php');
    }

    if (!is_numeric($stockMinimoInput) || intval($stockMinimoInput) < 0 || intval($stockMinimoInput) > 9999) {
        flash('config', 'El stock mínimo debe ser un número válido entre 0 y 9999.', 'alert alert-danger');
        redirect('../view/configuracion.php');
    }

    $configModel->setConfig('empresa_nombre', $nombre, 'Nombre de la empresa');
    $configModel->setConfig('empresa_tipo_rif', $tipoRif, 'Tipo de RIF');
    $configModel->setConfig('empresa_rif', substr($rif, 0, 20), 'Número de RIF');
    $configModel->setConfig('empresa_direccion', substr($direccion, 0, 500), 'Dirección de la empresa');
    $configModel->setConfig('empresa_telefono', substr($telefono, 0, 30), 'Teléfono de la empresa');
    $configModel->setConfig('empresa_email', $email, 'Email de la empresa');
    $configModel->setConfig('impuesto_iva', (string)floatval($ivaInput), 'Porcentaje de IVA');
    $configModel->setConfig('stock_minimo_alerta', (string)intval($stockMinimoInput), 'Stock mínimo para alertas');

    AuditLog::log('UPDATE', 'Configuración de datos de la empresa actualizada', 'configuracion');
    flash('config', 'Configuración de empresa guardada correctamente', 'alert alert-success');
} elseif ($formType === 'bcv') {
    $internetEnabled = isset($_POST['bcv_internet_enabled']);
    $manualRateInput = $_POST['bcv_manual_rate'] ?? '0';
    $manualRate = is_numeric($manualRateInput) && floatval($manualRateInput) >= 0 ? floatval($manualRateInput) : 0;
    $showTicker = isset($_POST['bcv_show_ticker']);
    $useBackup = isset($_POST['bcv_use_backup']);

    BCVRate::saveManualRate($manualRate, $internetEnabled, $showTicker);
    BCVRate::setBackupApiEnabled($useBackup);
    BCVRate::refreshAndStoreInSession();

    AuditLog::log('UPDATE', 'Configuración de tasa BCV actualizada', 'configuracion');
    flash('config', 'Configuración de tasa BCV guardada correctamente', 'alert alert-success');
}

redirect('../view/configuracion.php');
