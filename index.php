<?php
/**
 * INVPOS - Sistema Integrado de Inventario y Facturación
 * Punto de entrada principal del sistema
 * 
 * Este archivo actúa como router principal:
 * - Si el usuario está logueado → Dashboard
 * - Si no está logueado → Login
 */

require_once __DIR__ . '/lib/config.php';
require_once __DIR__ . '/helpers/session_helper.php';

// Verificar que la base de datos esté configurada
if (!defined('DB_HOST')) {
    die("Error: La configuración de la base de datos no está disponible. Verifica config.json");
}

// Redirección inteligente basada en estado de sesión
if (isLoggedIn()) {
    // Usuario autenticado → Dashboard
    header('Location: view/dashboard.php');
    exit();
} else {
    // Usuario no autenticado → Login
    header('Location: view/login.php');
    exit();
}