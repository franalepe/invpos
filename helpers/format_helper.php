<?php
// Formatear moneda
function formatCurrency($amount, $currency = 'COP')
{
    return number_format($amount, 2, '.', ',');
}

// Formatear fecha
function formatDate($date, $format = 'd/m/Y')
{
    try {
        $dateObj = new DateTime($date);
        return $dateObj->format($format);
    } catch (Exception $e) {
        return $date;
    }
}

// Formatear fecha y hora
function formatDateTime($datetime, $format = 'd/m/Y H:i:s')
{
    try {
        $dateObj = new DateTime($datetime);
        return $dateObj->format($format);
    } catch (Exception $e) {
        return $datetime;
    }
}

// Sanitizar entrada
function sanitizeInput($input)
{
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

// Calcular impuestos
function calcularImpuestos($subtotal, $porcentaje = 19)
{
    return $subtotal * ($porcentaje / 100);
}

// Validar email
function isValidEmail($email)
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Generar código único
function generateUniqueCode($prefix = '', $length = 8)
{
    $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $code = $prefix;

    for ($i = 0; $i < $length; $i++) {
        $code .= $characters[rand(0, strlen($characters) - 1)];
    }

    return $code;
}

// Validar número de teléfono (básico)
function isValidPhone($phone)
{
    // Eliminar espacios y guiones
    $phone = str_replace([' ', '-', '(', ')'], '', $phone);
    // Verificar que solo contenga números y tenga entre 7 y 15 dígitos
    return preg_match('/^[0-9]{7,15}$/', $phone);
}

// Truncar texto
function truncateText($text, $maxLength = 100, $suffix = '...')
{
    if (strlen($text) <= $maxLength) {
        return $text;
    }
    return substr($text, 0, $maxLength) . $suffix;
}
