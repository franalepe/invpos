<?php
$configFile = __DIR__ . '/../config.json';

if (!file_exists($configFile)) {
    die("Error: El archivo de configuración no existe.");
}

$configData = json_decode(file_get_contents($configFile), true);

if (json_last_error() !== JSON_ERROR_NONE) {
    die("Error: No se pudo decodificar el archivo de configuración.");
}

if (isset($configData['DB'][0])) {
    define('DB_HOST', $configData['DB'][0]['host']);
    define('DB_USER', $configData['DB'][0]['user']);
    define('DB_PASSWORD', $configData['DB'][0]['password']);
    define('DB_NAME', $configData['DB'][0]['dbname']);
    define('RECAPTCHA_SITE_KEY', $configData['RECAPTCHA'][0]['site_key']);
    define('RECAPTCHA_SECRET_KEY', $configData['RECAPTCHA'][0]['secret_key']);
    define('BCVAPI_PRIMARY_API_KEY', $configData['BCVAPI'][0]['primary_api_key']);
    define('BCVAPI_SECONDARY_API_KEY', $configData['BCVAPI'][0]['secondary_api_key']);
} else {
    die("Error: Configuración de la base de datos no encontrada en config.json.");
}