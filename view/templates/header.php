<!DOCTYPE html>
<?php
require_once __DIR__ . '/../../helpers/bcv_rate.php';
$bcvData = BCVRate::getRateFromSession();
$showBcvTicker = BCVRate::showTicker();
$currentScript = basename($_SERVER['PHP_SELF'] ?? '');
?>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo htmlspecialchars(getCSRFToken(), ENT_QUOTES, 'UTF-8'); ?>">
    <title><?php echo htmlspecialchars($pageTitle ?? 'INVPOS', ENT_QUOTES, 'UTF-8'); ?></title>
    <script>if (localStorage.getItem('theme') === 'dark') document.documentElement.setAttribute('data-theme', 'dark');</script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/flash-toast.css">
    <link rel="stylesheet" href="assets/css/app.css">
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="assets/js/flash-toast.js" defer></script>
</head>

<body class="<?php echo $showBcvTicker ? 'with-ticker' : ''; ?>"
      data-is-admin="<?php echo isAdmin() ? '1' : '0'; ?>"
      data-user-id="<?php echo (int)($_SESSION['userId'] ?? 0); ?>">
    <?php if ($showBcvTicker): ?>
    <div class="bcv-ticker">
        <div class="bcv-ticker-content" id="bcvTickerContent">
            <?php if ($bcvData['success']): ?>
                <?php $fechaTicker = htmlspecialchars($bcvData['fecha'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                <span><i class="bi bi-currency-dollar"></i> BCV: <strong>1 USD = <?php echo number_format($bcvData['rate'], 2, ',', '.'); ?> Bs</strong><?php if (!empty($bcvData['euro']) && $bcvData['euro'] > 0): ?> | <i class="bi bi-currency-euro"></i> <strong>1 EUR = <?php echo number_format($bcvData['euro'], 2, ',', '.'); ?> Bs</strong><?php endif; ?> | Actualizado: <?php echo $fechaTicker; ?></span>
                <span><i class="bi bi-currency-dollar"></i> BCV: <strong>1 USD = <?php echo number_format($bcvData['rate'], 2, ',', '.'); ?> Bs</strong><?php if (!empty($bcvData['euro']) && $bcvData['euro'] > 0): ?> | <i class="bi bi-currency-euro"></i> <strong>1 EUR = <?php echo number_format($bcvData['euro'], 2, ',', '.'); ?> Bs</strong><?php endif; ?> | Actualizado: <?php echo $fechaTicker; ?></span>
            <?php elseif (($bcvData['source'] ?? '') === 'manual' && $bcvData['rate'] == 0): ?>
                <span><i class="bi bi-exclamation-triangle"></i> Tasa BCV: Configure la tasa manual en Configuración</span>
                <span><i class="bi bi-exclamation-triangle"></i> Tasa BCV: Configure la tasa manual en Configuración</span>
            <?php else: ?>
                <span><i class="bi bi-exclamation-triangle"></i> Tasa BCV: No se pudo obtener la tasa</span>
                <span><i class="bi bi-exclamation-triangle"></i> Tasa BCV: No se pudo obtener la tasa</span>
            <?php endif; ?>
        </div>
    </div>
    <?php flash('bcv_api_key'); ?>
    <?php endif; ?>

    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <div class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <h4><i class="bi bi-car-front"></i> INVPOS</h4>
            <small>Inventario &amp; Ventas</small>
        </div>

        <ul class="sidebar-menu">
            <li>
                <a href="dashboard.php" class="<?php echo $currentScript === 'dashboard.php' ? 'active' : ''; ?>">
                    <i class="bi bi-speedometer2"></i>
                    <span>Dashboard</span>
                </a>
            </li>

            <li class="mt-3">
                <div class="px-3 mb-2">
                    <small class="text-white-50">INVENTARIO</small>
                </div>
            </li>
            <li>
                <a href="productos.php" class="<?php echo $currentScript === 'productos.php' ? 'active' : ''; ?>">
                    <i class="bi bi-box-seam"></i>
                    <span>Productos</span>
                </a>
            </li>
            <li>
                <a href="categorias.php" class="<?php echo $currentScript === 'categorias.php' ? 'active' : ''; ?>">
                    <i class="bi bi-tags"></i>
                    <span>Categorías</span>
                </a>
            </li>
            <li>
                <a href="marcas.php" class="<?php echo $currentScript === 'marcas.php' ? 'active' : ''; ?>">
                    <i class="bi bi-award"></i>
                    <span>Marcas</span>
                </a>
            </li>

            <li class="mt-3">
                <div class="px-3 mb-2">
                    <small class="text-white-50">VENTAS</small>
                </div>
            </li>
            <li>
                <a href="nueva_venta.php" class="<?php echo $currentScript === 'nueva_venta.php' ? 'active' : ''; ?>">
                    <i class="bi bi-cart-plus"></i>
                    <span>Nueva Venta</span>
                </a>
            </li>
            <li>
                <a href="facturas.php" class="<?php echo $currentScript === 'facturas.php' ? 'active' : ''; ?>">
                    <i class="bi bi-receipt"></i>
                    <span>Notas de Venta</span>
                </a>
            </li>
            <li>
                <a href="clientes.php" class="<?php echo $currentScript === 'clientes.php' ? 'active' : ''; ?>">
                    <i class="bi bi-people"></i>
                    <span>Clientes</span>
                </a>
            </li>

            <?php if (isAdmin()): ?>
            <li class="mt-3">
                <div class="px-3 mb-2">
                    <small class="text-white-50">ADMINISTRACIÓN</small>
                </div>
            </li>
            <li>
                <a href="usuarios.php" class="<?php echo $currentScript === 'usuarios.php' ? 'active' : ''; ?>">
                    <i class="bi bi-person-gear"></i>
                    <span>Usuarios</span>
                </a>
            </li>
            <li>
                <a href="configuracion.php" class="<?php echo $currentScript === 'configuracion.php' ? 'active' : ''; ?>">
                    <i class="bi bi-gear"></i>
                    <span>Configuración</span>
                </a>
            </li>
            <li>
                <a href="#" data-bs-toggle="modal" data-bs-target="#modalAuditLog" class="text-warning">
                    <i class="bi bi-shield-lock"></i>
                    <span>Audit Log</span>
                </a>
            </li>
            <?php endif; ?>
        </ul>
    </div>

    <div class="main-content">
        <div class="top-navbar">
            <div class="d-flex align-items-center gap-2">
                <button class="sidebar-toggle" id="sidebarToggle" aria-label="Abrir menú">
                    <i class="bi bi-list"></i>
                </button>
                <h5 class="mb-0"><?php echo htmlspecialchars($pageTitle ?? 'Dashboard', ENT_QUOTES, 'UTF-8'); ?></h5>
            </div>
            <div class="d-flex align-items-center gap-3">
                <div class="theme-toggle" id="themeToggle" title="Cambiar tema">
                    <i class="bi bi-sun-fill"></i>
                    <div class="toggle-switch-mini"></div>
                    <i class="bi bi-moon-fill"></i>
                </div>

                <div class="dropdown">
                    <button class="btn btn-link text-decoration-none dropdown-toggle" type="button" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle"></i>
                        <span><?php echo htmlspecialchars($_SESSION['userName'] ?? 'Usuario', ENT_QUOTES, 'UTF-8'); ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="perfil.php"><i class="bi bi-person"></i> Mi Perfil</a></li>
                        <li><a class="dropdown-item" href="configurar_2fa.php"><i class="bi bi-shield-lock"></i> Seguridad 2FA</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="#" data-bs-toggle="modal" data-bs-target="#logoutConfirmModal"><i class="bi bi-box-arrow-right"></i> Cerrar Sesión</a></li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="content-area">

        <div class="modal fade" id="logoutConfirmModal" tabindex="-1" aria-labelledby="logoutConfirmModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content" style="border-radius: 12px; overflow: hidden;">
                    <div class="modal-header">
                        <h5 class="modal-title" id="logoutConfirmModalLabel">
                            <i class="bi bi-box-arrow-right me-2"></i>Cerrar Sesión
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body text-center py-4">
                        <div style="font-size: 3rem; color: var(--primary); margin-bottom: 15px;">
                            <i class="bi bi-question-circle"></i>
                        </div>
                        <p class="mb-0" style="font-size: 1.1rem;">¿Está seguro que desea cerrar sesión?</p>
                    </div>
                    <div class="modal-footer justify-content-center border-0 pb-4">
                        <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">
                            <i class="bi bi-x-lg me-1"></i>Cancelar
                        </button>
                        <form id="logoutForm" method="POST" action="../controller/users.php?action=logout" class="d-inline">
                            <?php echo csrfField(); ?>
                            <button type="submit" class="btn btn-danger px-4" id="confirmLogoutBtn">
                                <i class="bi bi-box-arrow-right me-1"></i>Sí, cerrar sesión
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
