<?php
require_once __DIR__ . '/lib/config.php';
require_once __DIR__ . '/helpers/session_helper.php';

if (!defined('DB_HOST')) {
    http_response_code(500);
    die('Error: Configuración de base de datos no disponible.');
}

if (isLoggedIn()) {
    header('Location: view/dashboard.php');
    exit();
}

header('Location: view/login.php');
exit();
