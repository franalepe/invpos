<?php
/**
 * INVPOS - Verificación de Código 2FA
 * Con opción de recordar dispositivo por 30 días
 */

require_once __DIR__ . '/../helpers/session_helper.php';
require_once __DIR__ . '/../helpers/totp.php';
require_once __DIR__ . '/../helpers/audit_log.php';
require_once __DIR__ . '/../model/User.php';

// Verificar que haya una sesión pendiente de 2FA
if (!isset($_SESSION['pending_2fa_user'])) {
    redirect('login.php');
}

$pendingUserId = $_SESSION['pending_2fa_user'];
$userModel = new User();
$user = $userModel->getUserById($pendingUserId);

if (!$user) {
    unset($_SESSION['pending_2fa_user']);
    redirect('login.php');
}

// Procesar verificación
$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $code = trim($_POST['code'] ?? '');
    $rememberDevice = isset($_POST['remember_device']);
    
    if (empty($code)) {
        $error = 'Por favor, ingrese el código';
    } elseif (TOTP::verifyCode($user->totp_secret, $code, 2)) {
        // Código correcto - completar login
        $_SESSION['userId'] = $user->userId;
        $_SESSION['userName'] = $user->userName;
        $_SESSION['userUid'] = $user->userUid;
        $_SESSION['isAdmin'] = $user->IS_ADMIN;
        
        // Recuperar el módulo seleccionado durante el login
        $_SESSION['modulo'] = isset($_SESSION['pending_modulo']) ? $_SESSION['pending_modulo'] : 'ventas';
        
        $userModel->updateLastLogin($user->userId);
        $userModel->updateLast2FAVerify($user->userId);
        
        // Registrar en bitácora
        AuditLog::log('LOGIN_2FA', 'Login con verificación 2FA exitosa');
        
        // Recordar dispositivo si lo solicitó
        if ($rememberDevice) {
            trustThisDevice($user->userId);
            AuditLog::log('TRUST_DEVICE', 'Dispositivo marcado como confiable por 30 días');
        }
        
        // Limpiar datos pendientes
        unset($_SESSION['pending_2fa_user']);
        unset($_SESSION['pending_modulo']);
        
        redirect('dashboard.php');
    } else {
        $error = 'Código incorrecto. Verifique que la hora de su teléfono esté sincronizada.';
        AuditLog::log('LOGIN_2FA_FAILED', 'Intento fallido de verificación 2FA para usuario: ' . $user->userUid);
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verificación 2FA - INVPOS</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #FF8C00;
            --primary-dark: #E67E00;
            --primary-gradient: linear-gradient(135deg, #FF8C00 0%, #E67E00 100%);
            --bg-gradient: linear-gradient(135deg, #ffe4c4 0%, #ffd4a3 50%, #ffcc80 100%);
            --card-bg: #ffffff;
            --text-color: #333333;
            --text-muted: #666666;
            --input-bg: #f0f0f0;
            --shadow: rgba(0, 0, 0, 0.15);
        }

        [data-theme="dark"] {
            --bg-gradient: linear-gradient(135deg, #2d2d2d 0%, #1a1a1a 50%, #0d0d0d 100%);
            --card-bg: #2d2d2d;
            --text-color: #ffffff;
            --text-muted: #aaaaaa;
            --input-bg: #3d3d3d;
            --shadow: rgba(0, 0, 0, 0.4);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: "Poppins", sans-serif; }

        body {
            min-height: 100vh;
            background: var(--bg-gradient);
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .verify-card {
            background: var(--card-bg);
            border-radius: 20px;
            box-shadow: 0 10px 40px var(--shadow);
            width: 100%;
            max-width: 400px;
            padding: 40px;
            text-align: center;
        }

        .icon-container {
            width: 80px;
            height: 80px;
            background: var(--primary-gradient);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }

        .icon-container i { font-size: 40px; color: white; }

        h1 { font-size: 22px; color: var(--text-color); margin-bottom: 10px; }
        .description { color: var(--text-muted); font-size: 14px; margin-bottom: 25px; }

        .code-input {
            width: 100%;
            padding: 15px;
            font-size: 24px;
            text-align: center;
            letter-spacing: 10px;
            background: var(--input-bg);
            border: 2px solid transparent;
            border-radius: 10px;
            color: var(--text-color);
            margin-bottom: 15px;
        }

        .code-input:focus { border-color: var(--primary); outline: none; }

        .remember-device {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-bottom: 20px;
            color: var(--text-color);
        }

        .remember-device input[type="checkbox"] {
            width: 18px;
            height: 18px;
            accent-color: var(--primary);
        }

        .btn-verify {
            width: 100%;
            padding: 14px;
            background: var(--primary-gradient);
            border: none;
            border-radius: 10px;
            color: white;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
        }

        .btn-verify:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(255, 140, 0, 0.4);
        }

        .error-message {
            background: #ffe0e0;
            color: #c00;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 15px;
            font-size: 14px;
        }

        .cancel-link {
            display: block;
            margin-top: 20px;
            color: var(--text-muted);
            text-decoration: none;
            font-size: 14px;
        }

        .cancel-link:hover { color: var(--primary); }

        .timer { color: var(--text-muted); font-size: 12px; margin-top: 15px; }

        .remember-info {
            background: rgba(255, 140, 0, 0.1);
            border-radius: 8px;
            padding: 10px;
            margin-bottom: 20px;
            font-size: 12px;
            color: var(--text-muted);
        }
    </style>
</head>
<body>
    <div class="verify-card">
        <div class="icon-container">
            <i class='bx bx-lock-open-alt'></i>
        </div>
        
        <h1>Verificación en Dos Pasos</h1>
        <p class="description">Ingresa el código de 6 dígitos de tu app Google Authenticator</p>
        
        <?php if ($error): ?>
            <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <form method="post">
            <?php echo csrfField(); ?>
            
            <input type="text" 
                   name="code" 
                   class="code-input" 
                   placeholder="000000" 
                   maxlength="6" 
                   pattern="\d{6}" 
                   inputmode="numeric"
                   autocomplete="one-time-code"
                   autofocus
                   required>
            
            <div class="remember-device">
                <input type="checkbox" name="remember_device" id="remember_device">
                <label for="remember_device">Recordar este dispositivo por 30 días</label>
            </div>
            
            <div class="remember-info">
                <i class='bx bx-info-circle'></i> Si marcas esta opción, no se te pedirá el código en este navegador durante 30 días.
            </div>
            
            <button type="submit" class="btn-verify">
                <i class='bx bx-check'></i> Verificar
            </button>
        </form>

        <a href="login.php?cancel2fa=1" class="cancel-link">
            <i class='bx bx-arrow-back'></i> Cancelar e iniciar con otra cuenta
        </a>
        
        <p class="timer">El código cambia cada 30 segundos</p>
    </div>

    <script>
        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.setAttribute('data-theme', 'dark');
        }
        
        // Solo permitir números
        document.querySelector('.code-input').addEventListener('input', function(e) {
            this.value = this.value.replace(/\D/g, '');
        });
    </script>
</body>
</html>
