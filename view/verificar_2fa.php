<?php
require_once __DIR__ . '/../helpers/session_helper.php';
require_once __DIR__ . '/../model/User.php';

if (!isset($_SESSION['pending_2fa_user'])) {
    redirect('login.php');
}

$userModel = new User();
$user = $userModel->getUserById((int)$_SESSION['pending_2fa_user']);

if (!$user) {
    unset($_SESSION['pending_2fa_user'], $_SESSION['pending_2fa_attempts']);
    redirect('login.php');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verificación 2FA - INVPOS</title>
    <script>if (localStorage.getItem('theme') === 'dark') document.documentElement.setAttribute('data-theme', 'dark');</script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/flash-toast.css">
    <link rel="stylesheet" href="assets/css/auth.css">
    <script src="assets/js/flash-toast.js" defer></script>
</head>
<body class="verify-page">
    <?php flash('2fa'); ?>

    <div class="verify-card">
        <div class="icon-container">
            <i class='bx bx-lock-open-alt'></i>
        </div>

        <h1>Verificación en Dos Pasos</h1>
        <p class="description">Ingresa el código de 6 dígitos de tu app Google Authenticator</p>

        <form method="POST" action="../controller/users.php?action=verify2fa">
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

            <button type="submit" class="btn-primary-custom">
                <i class='bx bx-check'></i> Verificar
            </button>
        </form>

        <a href="login.php?cancel2fa=1" class="cancel-link">
            <i class='bx bx-arrow-back'></i> Cancelar e iniciar con otra cuenta
        </a>

        <p class="timer">El código cambia cada 30 segundos</p>
    </div>

    <script>
        document.querySelector('.code-input').addEventListener('input', function () {
            this.value = this.value.replace(/\D/g, '');
        });
    </script>
</body>
</html>
