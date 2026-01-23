<?php
/**
 * INVPOS - Generador de CAPTCHA Local
 * Genera una imagen con texto aleatorio para validación
 */

session_start();

// Configuración
$captchaLength = 5; // Longitud del código
$width = 150;
$height = 50;

// Generar código aleatorio (solo letras y números fáciles de leer)
$characters = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ'; // Sin 0, O, 1, I para evitar confusión
$captchaCode = '';
for ($i = 0; $i < $captchaLength; $i++) {
    $captchaCode .= $characters[rand(0, strlen($characters) - 1)];
}

// Guardar en sesión para validar después
$_SESSION['captcha_code'] = $captchaCode;

// Crear imagen
$image = imagecreatetruecolor($width, $height);

// Colores
$bgColor = imagecolorallocate($image, 45, 45, 45); // Fondo oscuro
$textColor = imagecolorallocate($image, 255, 140, 0); // Mandarina
$noiseColor = imagecolorallocate($image, 100, 100, 100); // Ruido gris

// Rellenar fondo
imagefilledrectangle($image, 0, 0, $width, $height, $bgColor);

// Agregar ruido (líneas aleatorias)
for ($i = 0; $i < 5; $i++) {
    imageline(
        $image,
        rand(0, $width),
        rand(0, $height),
        rand(0, $width),
        rand(0, $height),
        $noiseColor
    );
}

// Agregar puntos de ruido
for ($i = 0; $i < 100; $i++) {
    imagesetpixel($image, rand(0, $width), rand(0, $height), $noiseColor);
}

// Dibujar texto
$fontSize = 5; // Tamaño de fuente incorporada (1-5)
$textWidth = imagefontwidth($fontSize) * strlen($captchaCode);
$textHeight = imagefontheight($fontSize);
$x = ($width - $textWidth) / 2;
$y = ($height - $textHeight) / 2;

// Dibujar cada carácter con pequeña variación
for ($i = 0; $i < strlen($captchaCode); $i++) {
    $charX = $x + ($i * imagefontwidth($fontSize));
    $charY = $y + rand(-5, 5); // Variación vertical
    imagestring($image, $fontSize, $charX, $charY, $captchaCode[$i], $textColor);
}

// Agregar borde
$borderColor = imagecolorallocate($image, 255, 140, 0);
imagerectangle($image, 0, 0, $width - 1, $height - 1, $borderColor);

// Enviar imagen
header('Content-Type: image/png');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');
imagepng($image);
imagedestroy($image);
