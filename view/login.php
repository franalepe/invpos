<?php
/**
 * INVPOS - Sistema Integrado de Inventario y Registro de Compras
 * Página de Login con 2FA, bloqueo por intentos y modo oscuro
 */

require_once __DIR__ . '/../helpers/session_helper.php';
require_once __DIR__ . '/../model/User.php';
require_once __DIR__ . '/../helpers/bcv_rate.php';

// Si ya está logueado, redirigir al dashboard
if (isLoggedIn()) {
    redirect('dashboard.php');
}

// Cancelar 2FA pendiente
if (isset($_GET['cancel2fa'])) {
    unset($_SESSION['pending_2fa_user']);
}

$userModel = new User();

// Obtener tasa BCV para mostrar en login
$bcvData = BCVRate::getRate();
$showBcvTicker = BCVRate::showTicker();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión - INVPOS</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    <style>
        :root {
            --primary: #FF8C00;
            --primary-dark: #E67E00;
            --primary-light: #FFA333;
            --bg-color: #f5f5f5;
            --bg-gradient: linear-gradient(135deg, #ffe4c4 0%, #ffd4a3 50%, #ffcc80 100%);
            --card-bg: #ffffff;
            --text-color: #333333;
            --text-muted: #666666;
            --input-bg: #f0f0f0;
            --input-border: #ddd;
            --shadow: rgba(0, 0, 0, 0.15);
            --toggle-bg: #e0e0e0;
        }

        [data-theme="dark"] {
            --primary: #FF8C00;
            --primary-dark: #CC7000;
            --primary-light: #FFB347;
            --bg-color: #1a1a1a;
            --bg-gradient: linear-gradient(135deg, #2d2d2d 0%, #1a1a1a 50%, #0d0d0d 100%);
            --card-bg: #2d2d2d;
            --text-color: #ffffff;
            --text-muted: #aaaaaa;
            --input-bg: #3d3d3d;
            --input-border: #555;
            --shadow: rgba(0, 0, 0, 0.4);
            --toggle-bg: #444;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: "Poppins", sans-serif;
            text-decoration: none;
            list-style: none;
            transition: background-color 0.3s, color 0.3s;
        }

        body {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background: var(--bg-gradient);
        }

        .theme-toggle {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
            display: flex;
            align-items: center;
            gap: 10px;
            background: var(--card-bg);
            padding: 8px 15px;
            border-radius: 50px;
            box-shadow: 0 4px 15px var(--shadow);
            cursor: pointer;
        }

        .theme-toggle i { font-size: 20px; color: var(--text-color); }

        .toggle-switch {
            position: relative;
            width: 50px;
            height: 26px;
            background: var(--toggle-bg);
            border-radius: 50px;
            transition: 0.3s;
        }

        .toggle-switch::before {
            content: '';
            position: absolute;
            width: 20px;
            height: 20px;
            background: var(--primary);
            border-radius: 50%;
            top: 3px;
            left: 3px;
            transition: 0.3s;
        }

        [data-theme="dark"] .toggle-switch::before { left: 27px; }

        .container {
            position: relative;
            width: 850px;
            height: 550px;
            background: var(--card-bg);
            margin: 20px;
            border-radius: 30px;
            box-shadow: 0 0 40px var(--shadow);
            overflow: hidden;
        }

        .container h1 {
            font-size: 36px;
            margin: -10px 0;
            color: var(--text-color);
        }

        .container p {
            font-size: 14.5px;
            margin: 15px 0;
            color: var(--text-muted);
        }

        form { width: 100%; }

        .form-box {
            position: absolute;
            right: 0;
            width: 50%;
            height: 100%;
            background: var(--card-bg);
            display: flex;
            align-items: center;
            color: var(--text-color);
            text-align: center;
            padding: 40px;
            z-index: 1;
            transition: .6s ease-in-out 1.2s, visibility 0s 1s;
        }

        .container.active .form-box { right: 50%; }
        .form-box.register { visibility: hidden; }
        .container.active .form-box.register { visibility: visible; }

        .input-box {
            position: relative;
            margin: 20px 0;
        }

        .input-box input {
            width: 100%;
            padding: 13px 50px 13px 20px;
            background: var(--input-bg);
            border-radius: 8px;
            border: 2px solid transparent;
            outline: none;
            font-size: 16px;
            color: var(--text-color);
            font-weight: 500;
            transition: border 0.3s;
        }

        .input-box input:focus { border: 2px solid var(--primary); }
        .input-box input::placeholder { color: var(--text-muted); font-weight: 400; }
        
        .input-box i {
            position: absolute;
            right: 20px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 20px;
            color: var(--text-muted);
        }

        .forgot-link { margin: -10px 0 15px; }
        .forgot-link a { font-size: 14.5px; color: var(--primary); transition: 0.3s; }
        .forgot-link a:hover { color: var(--primary-dark); }

        .btn-primary-custom {
            width: 100%;
            height: 48px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(255, 140, 0, 0.3);
            border: none;
            cursor: pointer;
            font-size: 16px;
            color: #fff;
            font-weight: 600;
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .btn-primary-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(255, 140, 0, 0.4);
        }

        .toggle-box {
            position: absolute;
            width: 100%;
            height: 100%;
        }

        .toggle-box::before {
            content: '';
            position: absolute;
            left: -250%;
            width: 300%;
            height: 100%;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            border-radius: 150px;
            z-index: 2;
            transition: 1.8s ease-in-out;
        }

        .container.active .toggle-box::before { left: 50%; }

        .toggle-panel {
            position: absolute;
            width: 50%;
            height: 100%;
            color: #fff;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            padding: 0 30px;
            z-index: 2;
            transition: .6s ease-in-out;
        }

        .toggle-panel h1 { color: #fff; text-shadow: 0 2px 10px rgba(0,0,0,0.2); }
        .toggle-panel p { color: rgba(255,255,255,0.9); max-width: 280px; margin-bottom: 25px; }

        .toggle-panel.toggle-left { left: 0; transition-delay: 1.2s; }
        .container.active .toggle-panel.toggle-left { left: -50%; transition-delay: .6s; }
        .toggle-panel.toggle-right { right: -50%; transition-delay: .6s; }
        .container.active .toggle-panel.toggle-right { right: 0; transition-delay: 1.2s; }

        .toggle-panel .btn-outline {
            width: 160px;
            height: 46px;
            background: transparent;
            border: 2px solid #fff;
            border-radius: 8px;
            color: #fff;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
        }

        .toggle-panel .btn-outline:hover { background: rgba(255,255,255,0.2); }

        .logo-container {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 15px;
            gap: 10px;
        }

        .logo-container i { font-size: 40px; color: var(--primary); }
        .logo-text { font-size: 28px; font-weight: 800; color: var(--text-color); letter-spacing: 2px; }

        .login-footer {
            position: fixed;
            bottom: 0;
            width: 100%;
            text-align: center;
            padding: 12px;
            background-color: var(--card-bg);
            color: var(--text-muted);
            font-size: 13px;
            box-shadow: 0 -2px 10px var(--shadow);
        }

        .g-recaptcha { 
            margin-bottom: 15px; 
            display: flex; 
            justify-content: center; 
            transform: scale(0.85); 
            transform-origin: center; 
        }

        @media screen and (max-width: 650px) {
            .container { height: calc(100vh - 40px); }
            .form-box { bottom: 0; width: 100%; height: 70%; }
            .container.active .form-box { right: 0; bottom: 30%; }
            .toggle-box::before { left: 0; top: -270%; width: 100%; height: 300%; border-radius: 20vw; }
            .container.active .toggle-box::before { left: 0; top: 70%; }
            .container.active .toggle-panel.toggle-left { left: 0; top: -30%; }
            .toggle-panel { width: 100%; height: 30%; }
            .toggle-panel.toggle-left { top: 0; }
            .toggle-panel.toggle-right { right: 0; bottom: -30%; }
            .container.active .toggle-panel.toggle-right { bottom: 0; }
            .theme-toggle { top: 10px; right: 10px; padding: 6px 12px; }
        }

        @media screen and (max-width: 400px) {
            .form-box { padding: 20px; }
            .toggle-panel h1 { font-size: 26px; }
            .logo-text { font-size: 22px; }
        }
    </style>
</head>
<body>
    <?php if ($showBcvTicker && $bcvData['success']): ?>
    <!-- Ticker BCV en Login -->
    <div style="position: fixed; top: 0; left: 0; right: 0; background: linear-gradient(90deg, #CC7000, #FF8C00); color: white; padding: 8px 20px; font-size: 13px; text-align: center; z-index: 2000; font-weight: 500;">
        <i class='bx bx-dollar-circle'></i> BCV: <strong>1 USD = <?php echo number_format($bcvData['rate'], 2, ',', '.'); ?> Bs</strong>
        <?php if (isset($bcvData['euro']) && $bcvData['euro'] > 0): ?>
        &nbsp;|&nbsp; <i class='bx bx-euro'></i> <strong>1 EUR = <?php echo number_format($bcvData['euro'], 2, ',', '.'); ?> Bs</strong>
        <?php endif; ?>
        &nbsp;|&nbsp; <small style="opacity: 0.9;"><?php echo $bcvData['fecha']; ?></small>
    </div>
    <style>body { padding-top: 40px; }</style>
    <?php endif; ?>

    <div class="theme-toggle" id="themeToggle">
        <i class='bx bx-sun'></i>
        <div class="toggle-switch"></div>
        <i class='bx bx-moon'></i>
    </div>

    <div class="container">
        <div class="form-box login">
            <form method="post" action="../controller/users.php?action=login">
                <div class="logo-container">
                    <i class='bx bx-car'></i>
                    <span class="logo-text">INVPOS</span>
                </div>
                <h1>Iniciar Sesión</h1>
                
                <!-- Selector de Módulo -->
                <div class="module-selector" style="display: flex; gap: 15px; margin: 20px 0; justify-content: center;">
                    <div class="module-option" id="modInventario" onclick="selectModule('inventario')" 
                         style="flex: 1; padding: 15px 10px; border-radius: 12px; cursor: pointer; text-align: center; 
                                border: 2px solid #ddd; background: var(--input-bg); transition: all 0.3s;">
                        <i class='bx bx-cabinet' style="font-size: 32px; display: block; margin-bottom: 5px;"></i>
                        <span style="font-size: 12px; font-weight: 600;">Inventario</span>
                    </div>
                    <div class="module-option" id="modVentas" onclick="selectModule('ventas')" 
                         style="flex: 1; padding: 15px 10px; border-radius: 12px; cursor: pointer; text-align: center;
                                border: 2px solid #ddd; background: var(--input-bg); transition: all 0.3s;">
                        <i class='bx bx-cart' style="font-size: 32px; display: block; margin-bottom: 5px;"></i>
                        <span style="font-size: 12px; font-weight: 600;">Ventas</span>
                    </div>
                </div>
                <input type="hidden" name="modulo" id="moduloInput" value="ventas">
                
                <?php flash('login'); ?>
                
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
                
                <div class="g-recaptcha" data-sitekey="6LeMXlIsAAAAABprNmItFRU4671kb5f8BKHpYA8w" data-theme="light"></div>
                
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
                    <p style="font-size: 15px;">El registro de usuarios es manejado por los administradores del sistema.</p>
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
                <p>Sistema de Inventario y Registro de Compras para repuestos de auto</p>
                <button class="btn-outline register-btn">Información</button>
            </div>
            <div class="toggle-panel toggle-right">
                <h1>¡INVPOS!</h1>
                <p>Sistema profesional para tu negocio de repuestos</p>
                <button class="btn-outline login-btn">Iniciar Sesión</button>
            </div>
        </div>
    </div>

    <footer class="login-footer">
        <p class="mb-0">© 2025 INVPOS - Sistema Integrado de Inventario y Registro de Compras</p>
    </footer>

    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const container = document.querySelector('.container');
        document.querySelectorAll('.register-btn').forEach(btn => {
            btn.addEventListener('click', (e) => { e.preventDefault(); container.classList.add('active'); });
        });
        document.querySelectorAll('.login-btn').forEach(btn => {
            btn.addEventListener('click', (e) => { e.preventDefault(); container.classList.remove('active'); });
        });

        const themeToggle = document.getElementById('themeToggle');
        const html = document.documentElement;
        if (localStorage.getItem('theme') === 'dark') { html.setAttribute('data-theme', 'dark'); }
        themeToggle.addEventListener('click', () => {
            if (html.getAttribute('data-theme') === 'dark') {
                html.removeAttribute('data-theme');
                localStorage.setItem('theme', 'light');
            } else {
                html.setAttribute('data-theme', 'dark');
                localStorage.setItem('theme', 'dark');
            }
        });

        document.addEventListener('DOMContentLoaded', () => {
            document.querySelector('.container').style.opacity = '0';
            document.querySelector('.container').style.transform = 'scale(0.95)';
            setTimeout(() => {
                document.querySelector('.container').style.transition = 'all 0.5s ease';
                document.querySelector('.container').style.opacity = '1';
                document.querySelector('.container').style.transform = 'scale(1)';
            }, 100);
            
            // Inicializar selector de módulo (Ventas por defecto)
            selectModule('ventas');
        });

        // Función para seleccionar módulo
        function selectModule(modulo) {
            document.getElementById('moduloInput').value = modulo;
            
            // Resetear estilos
            document.getElementById('modInventario').style.border = '2px solid #ddd';
            document.getElementById('modInventario').style.background = 'var(--input-bg)';
            document.getElementById('modInventario').querySelector('i').style.color = 'var(--text-muted)';
            
            document.getElementById('modVentas').style.border = '2px solid #ddd';
            document.getElementById('modVentas').style.background = 'var(--input-bg)';
            document.getElementById('modVentas').querySelector('i').style.color = 'var(--text-muted)';
            
            // Marcar seleccionado
            if (modulo === 'inventario') {
                document.getElementById('modInventario').style.border = '2px solid #FF8C00';
                document.getElementById('modInventario').style.background = 'rgba(255, 140, 0, 0.1)';
                document.getElementById('modInventario').querySelector('i').style.color = '#FF8C00';
            } else {
                document.getElementById('modVentas').style.border = '2px solid #FF8C00';
                document.getElementById('modVentas').style.background = 'rgba(255, 140, 0, 0.1)';
                document.getElementById('modVentas').querySelector('i').style.color = '#FF8C00';
            }
        }
    </script>
</body>
</html>