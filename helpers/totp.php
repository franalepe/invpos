<?php
/**
 * TOTP Helper - Generador de códigos para Google Authenticator
 * Implementación sin dependencias externas
 */

class TOTP
{
    private static $base32chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    
    /**
     * Genera una clave secreta aleatoria de 16 caracteres Base32
     */
    public static function generateSecret($length = 16)
    {
        $secret = '';
        for ($i = 0; $i < $length; $i++) {
            $secret .= self::$base32chars[random_int(0, 31)];
        }
        return $secret;
    }
    
    /**
     * Genera el código TOTP actual para una clave secreta
     */
    public static function getCode($secret, $timeSlice = null)
    {
        if ($timeSlice === null) {
            $timeSlice = floor(time() / 30);
        }
        
        $secretKey = self::base32Decode($secret);
        
        // Empaquetar el tiempo en 8 bytes (64 bits)
        $time = chr(0) . chr(0) . chr(0) . chr(0) . pack('N*', $timeSlice);
        
        // Hash HMAC-SHA1
        $hash = hash_hmac('sha1', $time, $secretKey, true);
        
        // Obtener offset
        $offset = ord(substr($hash, -1)) & 0x0F;
        
        // Obtener 4 bytes desde offset
        $hashPart = substr($hash, $offset, 4);
        $value = unpack('N', $hashPart)[1];
        $value = $value & 0x7FFFFFFF;
        
        // Obtener 6 dígitos
        $code = $value % 1000000;
        
        return str_pad($code, 6, '0', STR_PAD_LEFT);
    }
    
    /**
     * Verifica si un código es válido (permite 1 ventana antes/después)
     */
    public static function verifyCode($secret, $code, $discrepancy = 1)
    {
        $currentTimeSlice = floor(time() / 30);
        
        for ($i = -$discrepancy; $i <= $discrepancy; $i++) {
            $calculatedCode = self::getCode($secret, $currentTimeSlice + $i);
            if ($calculatedCode === $code) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Genera la URL para código QR de Google Authenticator
     */
    public static function getQRCodeUrl($secret, $accountName, $issuer = 'INVPOS')
    {
        $otpauthUrl = 'otpauth://totp/' . rawurlencode($issuer) . ':' . rawurlencode($accountName) 
                    . '?secret=' . $secret 
                    . '&issuer=' . rawurlencode($issuer)
                    . '&algorithm=SHA1'
                    . '&digits=6'
                    . '&period=30';
        
        // Usar API de QRServer (gratuita y funcional)
        return 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' . urlencode($otpauthUrl);
    }
    
    /**
     * Decodifica Base32 a binario
     */
    private static function base32Decode($secret)
    {
        $secret = strtoupper($secret);
        $n = 0;
        $j = 0;
        $binary = '';
        
        for ($i = 0; $i < strlen($secret); $i++) {
            $n = $n << 5;
            $n = $n + strpos(self::$base32chars, $secret[$i]);
            $j += 5;
            
            if ($j >= 8) {
                $j -= 8;
                $binary .= chr(($n & (0xFF << $j)) >> $j);
            }
        }
        
        return $binary;
    }
}
