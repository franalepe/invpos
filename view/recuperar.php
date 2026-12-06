<?php
require_once __DIR__ . '/../helpers/session_helper.php';
require_once __DIR__ . '/../model/User.php';

if (isLoggedIn()) {
    redirect('dashboard.php');
}

if (isset($_GET['reset'])) {
    unset($_SESSION['recover_username']);
}

$step = 1;
$hasTOTP = false;
$recoverUsername = '';

if (!empty($_SESSION['recover_username'])) {
    $userModel = new User();
    $user = $userModel->findUserByUsername($_SESSION['recover_username']);
    if ($user) {
        $step = 2;
        $hasTOTP = (int)$user->totp_enabled === 1;
        $recoverUsername = $user->userUid;
    } else {
        unset($_SESSION['recover_username']);
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Contraseña - INVPOS</title>
    <script>if (localStorage.getItem('theme') === 'dark') document.documentElement.setAttribute('data-theme', 'dark');</script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/flash-toast.css">
    <link rel="stylesheet" href="assets/css/auth.css">
    <script src="assets/js/flash-toast.js" defer></script>
</head>
<body class="recover-page">
    <div class="recover-card">
        <div class="logo-container">
            <i class='bx bx-lock-open-alt'></i>
            <span class="logo-text">INVPOS</span>
        </div>

        <h1>Recuperar Contraseña</h1>

        <?php flash('recover'); ?>

        <?php if ($step === 1): ?>
            <p class="description">Ingresa tu nombre de usuario para continuar</p>

            <form method="POST" action="../controller/users.php?action=recoverCheck">
                <?php echo csrfField(); ?>
                <div class="mb-3">
                    <label class="form-label">Usuario</label>
                    <input type="text" class="form-control" name="username" placeholder="Tu nombre de usuario" maxlength="50" required autofocus>
                </div>
                <button type="submit" class="btn-primary-custom">Continuar</button>
            </form>
        <?php else: ?>
            <p class="description">Elige un método de verificación para <strong><?php echo htmlspecialchars($recoverUsername, ENT_QUOTES, 'UTF-8'); ?></strong></p>

            <form method="POST" action="../controller/users.php?action=recover" id="recoverForm">
                <?php echo csrfField(); ?>
                <input type="hidden" name="username" value="<?php echo htmlspecialchars($recoverUsername, ENT_QUOTES, 'UTF-8'); ?>">

                <div class="method-card selected" data-method="secret">
                    <div class="d-flex align-items-center gap-3">
                        <input type="radio" name="method" value="secret" id="methodSecret" checked>
                        <i class='bx bx-key'></i>
                        <div>
                            <h5>Palabra Secreta</h5>
                            <p>Ingresa la palabra secreta configurada en tu cuenta</p>
                        </div>
                    </div>
                </div>
                <div class="mb-3" id="secretField">
                    <label class="form-label">Palabra Secreta</label>
                    <input type="password" class="form-control" name="secretWord" placeholder="Tu palabra secreta">
                </div>

                <?php if ($hasTOTP): ?>
                    <div class="method-card" data-method="totp">
                        <div class="d-flex align-items-center gap-3">
                            <input type="radio" name="method" value="totp" id="methodTotp">
                            <i class='bx bx-mobile-alt'></i>
                            <div>
                                <h5>Google Authenticator</h5>
                                <p>Usa el código actual de tu app de autenticación</p>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3" id="totpField" style="display: none;">
                        <label class="form-label">Código de 6 dígitos</label>
                        <input type="text" class="form-control" name="totpCode" placeholder="000000" maxlength="6" pattern="\d{6}" inputmode="numeric" oninput="this.value = this.value.replace(/\D/g, '')">
                    </div>
                <?php endif; ?>

                <hr>

                <div class="mb-3">
                    <label class="form-label">Nueva Contraseña</label>
                    <input type="password" class="form-control" name="newPassword" placeholder="Mínimo 8 caracteres" required minlength="8">
                </div>

                <div class="mb-3">
                    <label class="form-label">Confirmar Contraseña</label>
                    <input type="password" class="form-control" name="confirmPassword" placeholder="Repite la contraseña" required minlength="8">
                </div>

                <button type="submit" class="btn-primary-custom">
                    <i class='bx bx-check'></i> Restablecer Contraseña
                </button>
            </form>

            <a href="recuperar.php?reset=1" class="back-link">
                <i class='bx bx-user'></i> Cambiar de usuario
            </a>
        <?php endif; ?>

        <a href="login.php" class="back-link">
            <i class='bx bx-arrow-back'></i> Volver al inicio de sesión
        </a>
    </div>

    <footer class="login-footer">
        &copy; <?php echo date('Y'); ?> INVPOS - Sistema Integrado de Inventario y Ventas
    </footer>

    <script>
        document.querySelectorAll('.method-card').forEach(function (card) {
            card.addEventListener('click', function () {
                var method = card.getAttribute('data-method');
                document.querySelectorAll('.method-card').forEach(function (c) {
                    c.classList.remove('selected');
                });
                card.classList.add('selected');

                var totpField = document.getElementById('totpField');
                if (method === 'secret') {
                    document.getElementById('methodSecret').checked = true;
                    document.getElementById('secretField').style.display = 'block';
                    if (totpField) totpField.style.display = 'none';
                } else {
                    var methodTotp = document.getElementById('methodTotp');
                    if (methodTotp) methodTotp.checked = true;
                    document.getElementById('secretField').style.display = 'none';
                    if (totpField) totpField.style.display = 'block';
                }
            });
        });
    </script>
</body>
</html>
