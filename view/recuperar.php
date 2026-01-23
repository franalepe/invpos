<?php
/**
 * INVPOS - Recuperación de Contraseña
 * Permite elegir entre palabra secreta o Google Authenticator
 */

require_once __DIR__ . '/../helpers/session_helper.php';
require_once __DIR__ . '/../model/User.php';

if (isLoggedIn()) {
    redirect('dashboard.php');
}

$userModel = new User();
$step = 1;
$user = null;
$hasTOTP = false;

// Si viene un usuario, verificar si tiene 2FA
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['checkUser'])) {
    $username = htmlspecialchars(trim($_POST['username']));
    $user = $userModel->findUserByUsername($username);
    if ($user) {
        $step = 2;
        $hasTOTP = $user->totp_enabled == 1;
        $_SESSION['recover_username'] = $username;
    } else {
        flash('recover', 'Usuario no encontrado', 'alert alert-danger');
    }
} elseif (isset($_SESSION['recover_username'])) {
    $user = $userModel->findUserByUsername($_SESSION['recover_username']);
    if ($user) {
        $step = 2;
        $hasTOTP = $user->totp_enabled == 1;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Contraseña - INVPOS</title>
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

        .recover-card {
            background: var(--card-bg);
            border-radius: 20px;
            box-shadow: 0 10px 40px var(--shadow);
            width: 100%;
            max-width: 480px;
            padding: 40px;
        }

        .logo-container { text-align: center; margin-bottom: 20px; }
        .logo-container i { font-size: 50px; color: var(--primary); }
        .logo-text { font-size: 24px; font-weight: 800; color: var(--text-color); letter-spacing: 2px; display: block; margin-top: 5px; }

        h1 { text-align: center; font-size: 20px; color: var(--text-color); margin-bottom: 10px; }
        .description { text-align: center; color: var(--text-muted); font-size: 14px; margin-bottom: 20px; }

        .form-label { color: var(--text-color); font-weight: 500; margin-bottom: 5px; }
        .form-control { background: var(--input-bg); border: 2px solid transparent; border-radius: 10px; padding: 12px 15px; color: var(--text-color); font-size: 15px; }
        .form-control:focus { background: var(--input-bg); border-color: var(--primary); box-shadow: none; color: var(--text-color); }
        .form-control::placeholder { color: var(--text-muted); }

        .btn-primary-custom { width: 100%; padding: 14px; background: var(--primary-gradient); border: none; border-radius: 10px; color: white; font-size: 16px; font-weight: 600; cursor: pointer; transition: 0.3s; margin-top: 10px; }
        .btn-primary-custom:hover { transform: translateY(-2px); box-shadow: 0 5px 20px rgba(255, 140, 0, 0.4); }

        .back-link { display: block; text-align: center; margin-top: 20px; color: var(--primary); text-decoration: none; font-size: 14px; }
        .back-link:hover { text-decoration: underline; }

        .alert { border-radius: 10px; margin-bottom: 15px; }

        .method-card { border: 2px solid var(--input-bg); border-radius: 15px; padding: 20px; margin-bottom: 15px; cursor: pointer; transition: 0.3s; }
        .method-card:hover { border-color: var(--primary); }
        .method-card.selected { border-color: var(--primary); background: rgba(255, 140, 0, 0.1); }
        .method-card h5 { color: var(--text-color); margin-bottom: 5px; }
        .method-card p { color: var(--text-muted); font-size: 13px; margin: 0; }
        .method-card i { font-size: 30px; color: var(--primary); }

        .login-footer { position: fixed; bottom: 0; left: 0; right: 0; text-align: center; padding: 12px; background: var(--card-bg); color: var(--text-muted); font-size: 12px; box-shadow: 0 -2px 10px var(--shadow); }
    </style>
</head>
<body>
    <div class="recover-card">
        <div class="logo-container">
            <i class='bx bx-lock-open-alt'></i>
            <span class="logo-text">INVPOS</span>
        </div>
        
        <h1>Recuperar Contraseña</h1>
        
        <?php flash('recover'); ?>
        
        <?php if ($step === 1): ?>
            <!-- PASO 1: Ingresar usuario -->
            <p class="description">Ingresa tu nombre de usuario para continuar</p>
            
            <form method="post">
                <input type="hidden" name="checkUser" value="1">
                <div class="mb-3">
                    <label class="form-label">Usuario</label>
                    <input type="text" class="form-control" name="username" placeholder="Tu nombre de usuario" required autofocus>
                </div>
                <button type="submit" class="btn-primary-custom">Continuar</button>
            </form>
            
        <?php else: ?>
            <!-- PASO 2: Elegir método y cambiar contraseña -->
            <p class="description">Elige un método de verificación</p>
            
            <form method="post" action="../controller/users.php?action=recover" id="recoverForm">
                <input type="hidden" name="username" value="<?php echo htmlspecialchars($_SESSION['recover_username'] ?? ''); ?>">
                
                <!-- Método: Palabra Secreta -->
                <div class="method-card selected" onclick="selectMethod('secret')">
                    <div class="d-flex align-items-center gap-3">
                        <input type="radio" name="method" value="secret" id="methodSecret" checked>
                        <i class='bx bx-key'></i>
                        <div>
                            <h5>Palabra Secreta</h5>
                            <p>Ingresa la palabra secreta que configuraste</p>
                        </div>
                    </div>
                </div>
                <div class="mb-3" id="secretField">
                    <label class="form-label">Palabra Secreta</label>
                    <input type="password" class="form-control" name="secretWord" placeholder="Tu palabra secreta">
                </div>

                <?php if ($hasTOTP): ?>
                    <!-- Método: Google Authenticator -->
                    <div class="method-card" onclick="selectMethod('totp')">
                        <div class="d-flex align-items-center gap-3">
                            <input type="radio" name="method" value="totp" id="methodTotp">
                            <i class='bx bx-mobile-alt'></i>
                            <div>
                                <h5>Google Authenticator</h5>
                                <p>Usa el código de tu app de autenticación</p>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3" id="totpField" style="display: none;">
                        <label class="form-label">Código de 6 dígitos</label>
                        <input type="text" class="form-control" name="totpCode" placeholder="000000" maxlength="6" pattern="\d{6}">
                    </div>
                <?php endif; ?>

                <hr>

                <div class="mb-3">
                    <label class="form-label">Nueva Contraseña</label>
                    <input type="password" class="form-control" name="newPassword" placeholder="Mínimo 6 caracteres" required minlength="6">
                </div>

                <div class="mb-3">
                    <label class="form-label">Confirmar Contraseña</label>
                    <input type="password" class="form-control" name="confirmPassword" placeholder="Repite la contraseña" required minlength="6">
                </div>
                
                <button type="submit" class="btn-primary-custom">
                    <i class='bx bx-check'></i> Restablecer Contraseña
                </button>
            </form>
        <?php endif; ?>

        <a href="login.php" class="back-link">
            <i class='bx bx-arrow-back'></i> Volver al inicio de sesión
        </a>
    </div>

    <footer class="login-footer">
        © 2025 INVPOS - Sistema Integrado de Inventario y Registro de Compras
    </footer>

    <script>
        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.setAttribute('data-theme', 'dark');
        }

        function selectMethod(method) {
            document.querySelectorAll('.method-card').forEach(c => c.classList.remove('selected'));
            event.currentTarget.classList.add('selected');
            
            if (method === 'secret') {
                document.getElementById('methodSecret').checked = true;
                document.getElementById('secretField').style.display = 'block';
                if (document.getElementById('totpField')) {
                    document.getElementById('totpField').style.display = 'none';
                }
            } else {
                document.getElementById('methodTotp').checked = true;
                document.getElementById('secretField').style.display = 'none';
                document.getElementById('totpField').style.display = 'block';
            }
        }
    </script>
</body>
</html>
