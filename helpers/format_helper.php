<?php
function formatCurrency($amount, $currency = 'USD')
{
    $formatted = number_format((float)$amount, 2, '.', ',');
    return $currency === 'BS' ? 'Bs. ' . number_format((float)$amount, 2, ',', '.') : $formatted;
}

function formatDate($date, $format = 'd/m/Y')
{
    try {
        $dateObj = new DateTime($date);
        return $dateObj->format($format);
    } catch (Exception $e) {
        return $date;
    }
}

function formatDateTime($datetime, $format = 'd/m/Y H:i:s')
{
    try {
        $dateObj = new DateTime($datetime);
        return $dateObj->format($format);
    } catch (Exception $e) {
        return $datetime;
    }
}

function sanitizeInput($input)
{
    return htmlspecialchars(trim((string)$input), ENT_QUOTES, 'UTF-8');
}

function calcularImpuestos($subtotal, $porcentaje = 16)
{
    return (float)$subtotal * ((float)$porcentaje / 100);
}

function isValidEmail($email)
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function generateUniqueCode($prefix = '', $length = 8)
{
    $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $max = strlen($characters) - 1;
    $code = $prefix;

    for ($i = 0; $i < $length; $i++) {
        $code .= $characters[random_int(0, $max)];
    }

    return $code;
}

function isValidPhone($phone)
{
    $phone = str_replace([' ', '-', '(', ')', '+'], '', (string)$phone);
    return preg_match('/^[0-9]{7,15}$/', $phone) === 1;
}

function truncateText($text, $maxLength = 100, $suffix = '...')
{
    $text = (string)$text;
    if (strlen($text) <= $maxLength) {
        return $text;
    }
    return substr($text, 0, $maxLength) . $suffix;
}
