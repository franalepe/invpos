<?php
require_once __DIR__ . '/../helpers/session_helper.php';
require_once __DIR__ . '/../helpers/bcv_rate.php';

if (isLoggedIn()) {
    redirect('dashboard.php');
}

if (isset($_GET['cancel2fa'])) {
    unset($_SESSION['pending_2fa_user'], $_SESSION['pending_2fa_attempts']);
}

$bcvData = BCVRate::refreshAndStoreInSession();
$showBcvTicker = BCVRate::showTicker();
$hasTicker = $showBcvTicker && !empty($bcvData['success']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión - INVPOS</title>
    <script>if (localStorage.getItem('theme') === 'dark') document.documentElement.setAttribute('data-theme', 'dark');</script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/flash-toast.css">
    <link rel="stylesheet" href="assets/css/auth.css">
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    <script src="assets/js/flash-toast.js" defer></script>
</head>
<body class="login-page<?php echo $hasTicker ? ' with-auth-ticker' : ''; ?>">
    <?php if ($hasTicker): ?>
    <div class="auth-ticker">
        <i class='bx bx-dollar-circle'></i> BCV: <strong>1 USD = <?php echo number_format($bcvData['rate'], 2, ',', '.'); ?> Bs</strong>
        <?php if (!empty($bcvData['euro']) && $bcvData['euro'] > 0): ?>
        &nbsp;|&nbsp; <i class='bx bx-euro'></i> <strong>1 EUR = <?php echo number_format($bcvData['euro'], 2, ',', '.'); ?> Bs</strong>
        <?php endif; ?>
        &nbsp;|&nbsp; <small style="opacity: 0.9;"><?php echo htmlspecialchars($bcvData['fecha'] ?? '', ENT_QUOTES, 'UTF-8'); ?></small>
    </div>
    <?php endif; ?>

    <div class="theme-toggle" id="themeToggle">
        <i class='bx bx-sun'></i>
        <div class="toggle-switch"></div>
        <i class='bx bx-moon'></i>
    </div>

    <?php flash('login'); ?>

    <div class="auth-container">
        <div class="form-box login">
            <form method="POST" action="../controller/users.php?action=login">
                <?php echo csrfField(); ?>
                <div class="logo-container">
                    <i class='bx bx-car'></i>
                    <span class="logo-text">INVPOS</span>
                </div>
                <h1>Iniciar Sesión</h1>
                <p>Inventario &amp; Ventas</p>

                <div class="input-box">
                    <input type="text" name="username" placeholder="Usuario" required autofocus>
                    <i class='bx bxs-user'></i>
                </div>
                <div class="input-box">
                    <input type="password" name="password" placeholder="Contraseña" required>
                    <i class='bx bxs-lock-alt'></i>
                </div>
                <div class="forgot-link">
                    <a href="recuperar.php">¿Olvidaste tu contraseña?</a>
                </div>

                <?php if (!isLocalNetworkHost()): ?>
                <div class="g-recaptcha" data-sitekey="<?php echo htmlspecialchars(RECAPTCHA_SITE_KEY, ENT_QUOTES, 'UTF-8'); ?>" data-theme="light"></div>
                <?php else: ?>
                <div class="alert alert-info py-1 px-2 mb-3 text-center" style="font-size: 13px; transform: scale(0.9);">
                    <i class='bx bx-check-shield'></i> Captcha omitido (Red Local)
                </div>
                <?php endif; ?>

                <button type="submit" class="btn-primary-custom">Iniciar Sesión</button>
            </form>
        </div>

        <div class="form-box register">
            <form id="registroForm">
                <div class="logo-container">
                    <i class='bx bx-car'></i>
                    <span class="logo-text">INVPOS</span>
                </div>
                <h1>Información</h1>
                <div id="registro-info" style="margin-top: 15px;">
                    <p><i class='bx bx-info-circle' style="font-size: 50px; color: var(--primary);"></i></p>
                    <p style="font-size: 15px;">El registro de usuarios es gestionado por los administradores del sistema.</p>
                    <p style="font-size: 14px; color: var(--text-muted);">Contacta al administrador si necesitas una cuenta.</p>
                </div>
                <button type="button" class="btn-primary-custom login-btn" style="margin-top: 20px;">
                    <i class='bx bx-arrow-back'></i> Volver al Login
                </button>
            </form>
        </div>

        <div class="toggle-box">
            <div class="toggle-panel toggle-left">
                <h1>¡Bienvenido!</h1>
                <p>Sistema Integrado de Inventario y Ventas para repuestos automotrices</p>
                <button type="button" class="btn-outline register-btn">Información</button>
            </div>
            <div class="toggle-panel toggle-right">
                <h1>¡INVPOS!</h1>
                <p>Gestión ágil para tu negocio de repuestos</p>
                <button type="button" class="btn-outline login-btn">Iniciar Sesión</button>
            </div>
        </div>
    </div>

    <footer class="login-footer">
        <p class="mb-0">&copy; <?php echo date('Y'); ?> INVPOS - Sistema Integrado de Inventario y Ventas</p>
    </footer>

    <script>
        (function () {
            var container = document.querySelector('.auth-container');
            document.querySelectorAll('.register-btn').forEach(function (btn) {
                btn.addEventListener('click', function (e) {
                    e.preventDefault();
                    container.classList.add('active');
                });
            });
            document.querySelectorAll('.login-btn').forEach(function (btn) {
                btn.addEventListener('click', function (e) {
                    e.preventDefault();
                    container.classList.remove('active');
                });
            });

            var themeToggle = document.getElementById('themeToggle');
            var html = document.documentElement;
            themeToggle.addEventListener('click', function () {
                if (html.getAttribute('data-theme') === 'dark') {
                    html.removeAttribute('data-theme');
                    localStorage.setItem('theme', 'light');
                } else {
                    html.setAttribute('data-theme', 'dark');
                    localStorage.setItem('theme', 'dark');
                }
            });

            document.addEventListener('DOMContentLoaded', function () {
                container.style.opacity = '0';
                container.style.transform = 'scale(0.95)';
                setTimeout(function () {
                    container.style.transition = 'all 0.5s ease';
                    container.style.opacity = '1';
                    container.style.transform = 'scale(1)';
                }, 100);
            });
        })();
    </script>
</body>
</html>
