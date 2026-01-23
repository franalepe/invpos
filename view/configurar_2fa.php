<?php
/**
 * INVPOS - Configurar Google Authenticator
 * Permite al usuario activar/desactivar 2FA
 */

require_once __DIR__ . '/../helpers/session_helper.php';
require_once __DIR__ . '/../helpers/totp.php';
require_once __DIR__ . '/../model/User.php';
requireLogin();

$userModel = new User();
$user = $userModel->getUserById($_SESSION['userId']);

$message = '';
$messageType = '';

// Manejar el secreto TOTP
// Si el usuario ya tiene 2FA activado, usar su secreto guardado
// Si no, usar el de la sesión o generar uno nuevo
if ($user->totp_enabled && $user->totp_secret) {
    $totpSecret = $user->totp_secret;
} else {
    // Mantener el secreto en la sesión para que no cambie entre cargas
    if (!isset($_SESSION['pending_totp_secret'])) {
        $_SESSION['pending_totp_secret'] = TOTP::generateSecret();
    }
    $totpSecret = $_SESSION['pending_totp_secret'];
}

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'enable') {
        $code = trim($_POST['code'] ?? '');
        $password = trim($_POST['password'] ?? '');
        
        // Verificar contraseña
        if (!password_verify($password, $user->userPwd)) {
            $message = 'Contraseña incorrecta';
            $messageType = 'danger';
        } elseif (empty($code)) {
            $message = 'Ingrese el código de verificación';
            $messageType = 'warning';
        } elseif (!TOTP::verifyCode($totpSecret, $code, 2)) {
            // Permitir 2 ventanas de tiempo (60 segundos de tolerancia)
            $message = 'Código incorrecto. Verifica que la hora de tu teléfono esté sincronizada.';
            $messageType = 'danger';
        } else {
            // Guardar secreto y activar
            $userModel->setTotpSecret($_SESSION['userId'], $totpSecret);
            $userModel->enableTotp($_SESSION['userId']);
            
            // Limpiar secreto pendiente de la sesión
            unset($_SESSION['pending_totp_secret']);
            
            $message = '¡Autenticación de dos factores activada correctamente!';
            $messageType = 'success';
            
            // Recargar usuario
            $user = $userModel->getUserById($_SESSION['userId']);
        }
    } elseif ($action === 'disable') {
        $password = trim($_POST['password'] ?? '');
        $code = trim($_POST['code'] ?? '');
        
        if (!password_verify($password, $user->userPwd)) {
            $message = 'Contraseña incorrecta';
            $messageType = 'danger';
        } elseif (!TOTP::verifyCode($user->totp_secret, $code, 2)) {
            $message = 'Código de verificación incorrecto';
            $messageType = 'danger';
        } else {
            $userModel->disableTotp($_SESSION['userId']);
            $message = 'Autenticación de dos factores desactivada';
            $messageType = 'success';
            
            // Recargar usuario y generar nuevo secreto para próxima vez
            $user = $userModel->getUserById($_SESSION['userId']);
            $_SESSION['pending_totp_secret'] = TOTP::generateSecret();
            $totpSecret = $_SESSION['pending_totp_secret'];
        }
    } elseif ($action === 'regenerate') {
        // Regenerar un nuevo secreto
        $_SESSION['pending_totp_secret'] = TOTP::generateSecret();
        $totpSecret = $_SESSION['pending_totp_secret'];
        $message = 'Se ha generado un nuevo código QR. Escanéalo nuevamente.';
        $messageType = 'info';
    }
}

$qrCodeUrl = TOTP::getQRCodeUrl($totpSecret, $user->userUid);

$pageTitle = 'Configurar 2FA';
include __DIR__ . '/templates/header.php';
?>

<div class="page-header">
    <h1><i class="bi bi-shield-lock"></i> Autenticación de Dos Factores</h1>
    <p class="text-muted">Protege tu cuenta con Google Authenticator</p>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show">
        <?php echo htmlspecialchars($message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <?php if ($user->totp_enabled): ?>
                        <span class="badge bg-success me-2"><i class="bi bi-check-circle"></i> Activado</span>
                    <?php else: ?>
                        <span class="badge bg-secondary me-2"><i class="bi bi-x-circle"></i> Desactivado</span>
                    <?php endif; ?>
                    Estado de 2FA
                </h5>
            </div>
            <div class="card-body">
                <?php if (!$user->totp_enabled): ?>
                    <!-- ACTIVAR 2FA -->
                    <div class="row">
                        <div class="col-md-6 text-center">
                            <h5>Paso 1: Escanea el código QR</h5>
                            <p class="text-muted">Usa la app Google Authenticator o Authy</p>
                            <img src="<?php echo htmlspecialchars($qrCodeUrl); ?>" alt="Código QR" class="mb-3" style="border: 5px solid #fff; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                            <p class="small text-muted">O ingresa este código manualmente:</p>
                            <code style="font-size: 16px; letter-spacing: 2px;"><?php echo htmlspecialchars($totpSecret); ?></code>
                            
                            <form method="post" class="mt-3">
                                <input type="hidden" name="action" value="regenerate">
                                <button type="submit" class="btn btn-outline-secondary btn-sm">
                                    <i class="bi bi-arrow-clockwise"></i> Generar nuevo código
                                </button>
                            </form>
                        </div>
                        <div class="col-md-6">
                            <h5>Paso 2: Verifica el código</h5>
                            <p class="text-muted">Ingresa el código de 6 dígitos que muestra la app</p>
                            
                            <form method="post">
                                <input type="hidden" name="action" value="enable">
                                
                                <div class="mb-3">
                                    <label class="form-label">Código de verificación</label>
                                    <input type="text" class="form-control" name="code" placeholder="000000" maxlength="6" inputmode="numeric" autocomplete="off" required>
                                    <small class="text-muted">Ingresa los 6 dígitos que muestra la app</small>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Tu contraseña actual</label>
                                    <input type="password" class="form-control" name="password" required>
                                </div>
                                
                                <button type="submit" class="btn btn-gradient">
                                    <i class="bi bi-shield-check"></i> Activar 2FA
                                </button>
                            </form>
                        </div>
                    </div>
                    
                    <div class="alert alert-info mt-4">
                        <i class="bi bi-info-circle"></i> <strong>Importante:</strong> Asegúrate de que la hora de tu teléfono esté correctamente sincronizada. El código cambia cada 30 segundos.
                    </div>
                <?php else: ?>
                    <!-- DESACTIVAR 2FA -->
                    <div class="text-center mb-4">
                        <div style="width: 80px; height: 80px; background: linear-gradient(135deg, #28a745 0%, #20c997 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px;">
                            <i class="bi bi-shield-check" style="font-size: 40px; color: white;"></i>
                        </div>
                        <h4>Tu cuenta está protegida</h4>
                        <p class="text-muted">La autenticación de dos factores está activa</p>
                    </div>
                    
                    <hr>
                    
                    <h5 class="text-danger"><i class="bi bi-exclamation-triangle"></i> Desactivar 2FA</h5>
                    <p class="text-muted">Esto reducirá la seguridad de tu cuenta</p>
                    
                    <form method="post">
                        <input type="hidden" name="action" value="disable">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Código de verificación</label>
                                <input type="text" class="form-control" name="code" placeholder="000000" maxlength="6" inputmode="numeric" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tu contraseña</label>
                                <input type="password" class="form-control" name="password" required>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-outline-danger">
                            <i class="bi bi-shield-x"></i> Desactivar 2FA
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-question-circle"></i> ¿Cómo funciona?</h5>
            </div>
            <div class="card-body">
                <ol class="mb-0">
                    <li class="mb-2">Descarga <strong>Google Authenticator</strong> en tu teléfono</li>
                    <li class="mb-2">Escanea el código QR con la app</li>
                    <li class="mb-2">Cada vez que inicies sesión, te pedirá el código</li>
                    <li class="mb-2">El código cambia cada 30 segundos</li>
                </ol>
                
                <hr>
                
                <p class="mb-2"><strong>Apps compatibles:</strong></p>
                <ul class="mb-0">
                    <li>Google Authenticator</li>
                    <li>Authy</li>
                    <li>Microsoft Authenticator</li>
                </ul>
                
                <hr>
                
                <p class="mb-2"><strong>¿Problemas con el código?</strong></p>
                <ul class="small text-muted mb-0">
                    <li>Verifica que la hora de tu teléfono esté sincronizada</li>
                    <li>El código cambia cada 30 segundos</li>
                    <li>Usa "Generar nuevo código" si escaneaste uno antiguo</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/templates/footer.php'; ?>
