<?php
require_once __DIR__ . '/../helpers/session_helper.php';
require_once __DIR__ . '/../helpers/totp.php';
require_once __DIR__ . '/../model/User.php';
requireLogin();

$userModel = new User();
$user = $userModel->getUserById($_SESSION['userId']);
if (!$user) {
    redirect('login.php');
}

if ($user->totp_enabled && $user->totp_secret) {
    $totpSecret = $user->totp_secret;
} else {
    if (empty($_SESSION['pending_totp_secret'])) {
        $_SESSION['pending_totp_secret'] = TOTP::generateSecret();
    }
    $totpSecret = $_SESSION['pending_totp_secret'];
}

$otpAuthUrl = TOTP::getOtpAuthUrl($totpSecret, $user->userUid);

$pageTitle = 'Configurar 2FA';
include __DIR__ . '/templates/header.php';
?>

<div class="page-header">
    <h1><i class="bi bi-shield-lock"></i> Autenticación de Dos Factores</h1>
    <p class="text-muted">Protege tu cuenta con Google Authenticator</p>
</div>

<?php flash('2fa_config'); ?>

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
                    <div class="row">
                        <div class="col-md-6 text-center">
                            <h5>Paso 1: Escanea el código QR</h5>
                            <p class="text-muted">Usa la app Google Authenticator o Authy</p>
                            <div id="totpQrContainer"
                                 data-otpauth="<?php echo htmlspecialchars($otpAuthUrl, ENT_QUOTES, 'UTF-8'); ?>"
                                 class="mb-3 d-inline-block"
                                 style="background: #ffffff; padding: 12px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.12);"></div>
                            <p class="small text-muted">O ingresa este código manualmente:</p>
                            <code style="font-size: 16px; letter-spacing: 2px;"><?php echo htmlspecialchars($totpSecret, ENT_QUOTES, 'UTF-8'); ?></code>

                            <form method="POST" action="../controller/users.php?action=configure2fa" class="mt-3">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="sub_action" value="regenerate">
                                <button type="submit" class="btn btn-outline-secondary btn-sm">
                                    <i class="bi bi-arrow-clockwise"></i> Generar nuevo código
                                </button>
                            </form>
                        </div>
                        <div class="col-md-6">
                            <h5>Paso 2: Verifica el código</h5>
                            <p class="text-muted">Ingresa el código de 6 dígitos que muestra la app</p>

                            <form method="POST" action="../controller/users.php?action=configure2fa">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="sub_action" value="enable">

                                <div class="mb-3">
                                    <label class="form-label">Código de verificación *</label>
                                    <input type="text" class="form-control" name="code" placeholder="000000" maxlength="6" pattern="\d{6}" inputmode="numeric" autocomplete="off" required oninput="this.value = this.value.replace(/\D/g, '')">
                                    <small class="text-muted">Ingresa los 6 dígitos que muestra la app</small>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Tu contraseña actual *</label>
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

                    <form method="POST" action="../controller/users.php?action=configure2fa">
                        <?php echo csrfField(); ?>
                        <input type="hidden" name="sub_action" value="disable">

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Código de verificación *</label>
                                <input type="text" class="form-control" name="code" placeholder="000000" maxlength="6" pattern="\d{6}" inputmode="numeric" required oninput="this.value = this.value.replace(/\D/g, '')">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tu contraseña *</label>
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
                    <li class="mb-2">Al iniciar sesión, ingresa el código de 6 dígitos</li>
                    <li class="mb-2">El código se renueva cada 30 segundos</li>
                </ol>

                <hr>

                <p class="mb-2"><strong>Apps compatibles:</strong></p>
                <ul class="mb-0">
                    <li>Google Authenticator</li>
                    <li>Authy</li>
                    <li>Microsoft Authenticator</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php if (!$user->totp_enabled): ?>
<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var qrEl = document.getElementById('totpQrContainer');
    if (qrEl && typeof QRCode !== 'undefined') {
        var uri = qrEl.getAttribute('data-otpauth');
        new QRCode(qrEl, {
            text: uri,
            width: 190,
            height: 190,
            colorDark: '#000000',
            colorLight: '#ffffff',
            correctLevel: QRCode.CorrectLevel.M
        });
    }
});
</script>
<?php endif; ?>

<?php include __DIR__ . '/templates/footer.php'; ?>
