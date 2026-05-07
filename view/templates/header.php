<!DOCTYPE html>
<?php
require_once __DIR__ . '/../../helpers/bcv_rate.php';
$bcvData = BCVRate::getRateFromSession();
$showBcvTicker = BCVRate::showTicker();
?>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle ?? 'INVPOS'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <style>
        :root {
            /* Tema Claro - Mandarina */
            --primary: #FF8C00;
            --primary-dark: #E67E00;
            --primary-light: #FFA333;
            --primary-gradient: linear-gradient(135deg, #FF8C00 0%, #E67E00 100%);
            --sidebar-width: 250px;
            --bg-color: #f8f9fa;
            --card-bg: #ffffff;
            --text-color: #333333;
            --text-muted: #6c757d;
            --border-color: #dee2e6;
            --shadow: rgba(0, 0, 0, 0.1);
        }

        [data-theme="dark"] {
            /* Tema Oscuro */
            --primary: #FF8C00;
            --primary-dark: #CC7000;
            --primary-light: #FFB347;
            --primary-gradient: linear-gradient(135deg, #FF8C00 0%, #CC7000 100%);
            --bg-color: #1a1a1a;
            --card-bg: #2d2d2d;
            --text-color: #ffffff;
            --text-muted: #aaaaaa;
            --border-color: #444444;
            --shadow: rgba(0, 0, 0, 0.3);
        }

        * {
            transition: background-color 0.3s, color 0.3s, border-color 0.3s;
        }

        body {
            font-family: 'Poppins', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--bg-color);
            color: var(--text-color);
        }

        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            width: var(--sidebar-width);
            background: var(--primary-gradient);
            color: white;
            padding: 20px 0;
            z-index: 1000;
            overflow-y: auto;
        }

        .sidebar-brand {
            padding: 0 20px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
            margin-bottom: 20px;
        }

        .sidebar-brand h4 {
            margin: 0;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .sidebar-brand h4 i {
            font-size: 1.5rem;
        }

        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .sidebar-menu li a {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: white;
            text-decoration: none;
            transition: all 0.3s;
        }

        .sidebar-menu li a:hover,
        .sidebar-menu li a.active {
            background: rgba(255, 255, 255, 0.2);
            border-left: 4px solid white;
            padding-left: 16px;
        }

        .sidebar-menu li a i {
            margin-right: 10px;
            font-size: 1.2rem;
        }

        .main-content {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
            background: var(--bg-color);
        }

        .top-navbar {
            background: var(--card-bg);
            padding: 15px 30px;
            box-shadow: 0 2px 4px var(--shadow);
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid var(--border-color);
        }

        .top-navbar h5 {
            color: var(--text-color);
            margin: 0;
        }

        .content-area {
            padding: 30px;
        }

        .stat-card {
            background: var(--card-bg);
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px var(--shadow);
            transition: transform 0.3s;
            border: 1px solid var(--border-color);
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-card .icon {
            width: 60px;
            height: 60px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            margin-bottom: 15px;
        }

        .stat-card.primary .icon {
            background: var(--primary-gradient);
            color: white;
        }

        .stat-card.success .icon {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            color: white;
        }

        .stat-card.warning .icon {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
        }

        .stat-card.info .icon {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            color: white;
        }

        .stat-card h3, .stat-card p {
            color: var(--text-color);
        }

        .stat-card p {
            color: var(--text-muted);
        }

        .page-header {
            margin-bottom: 30px;
        }

        .page-header h1 {
            font-size: 2rem;
            font-weight: 700;
            color: var(--text-color);
        }

        .page-header p {
            color: var(--text-muted);
        }

        .btn-gradient {
            background: var(--primary-gradient);
            border: none;
            color: white;
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .btn-gradient:hover {
            opacity: 0.9;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(255, 140, 0, 0.3);
        }

        .card {
            border: none;
            box-shadow: 0 2px 10px var(--shadow);
            background: var(--card-bg);
            border: 1px solid var(--border-color);
        }

        .card-header {
            background: var(--card-bg);
            border-bottom: 1px solid var(--border-color);
            color: var(--text-color);
        }

        .card-body {
            background: var(--card-bg);
            color: var(--text-color);
        }

        .table-responsive {
            background: var(--card-bg);
            border-radius: 10px;
            padding: 20px;
        }

        .table {
            color: var(--text-color);
        }

        .table thead th {
            border-bottom-color: var(--border-color);
            color: var(--text-color);
        }

        .table td, .table th {
            border-top-color: var(--border-color);
        }

        .form-control, .form-select {
            background: var(--card-bg);
            border-color: var(--border-color);
            color: var(--text-color);
        }

        .form-control:focus, .form-select:focus {
            background: var(--card-bg);
            border-color: var(--primary);
            color: var(--text-color);
            box-shadow: 0 0 0 0.2rem rgba(255, 140, 0, 0.25);
        }

        .form-control::placeholder {
            color: var(--text-muted);
        }

        .modal-content {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
        }

        .modal-header {
            background: var(--primary-gradient);
            color: white;
            border-bottom: none;
        }

        .modal-header .btn-close {
            filter: brightness(0) invert(1);
        }

        .modal-body, .modal-footer {
            background: var(--card-bg);
            color: var(--text-color);
            border-color: var(--border-color);
        }

        /* Toggle Modo Oscuro */
        .theme-toggle {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            padding: 5px 10px;
            border-radius: 20px;
            background: var(--bg-color);
            border: 1px solid var(--border-color);
        }

        .theme-toggle i {
            font-size: 16px;
            color: var(--text-muted);
        }

        .toggle-switch-mini {
            position: relative;
            width: 36px;
            height: 20px;
            background: var(--border-color);
            border-radius: 20px;
            transition: 0.3s;
        }

        .toggle-switch-mini::before {
            content: '';
            position: absolute;
            width: 14px;
            height: 14px;
            background: var(--primary);
            border-radius: 50%;
            top: 3px;
            left: 3px;
            transition: 0.3s;
        }

        [data-theme="dark"] .toggle-switch-mini::before {
            left: 19px;
        }

        /* Dropdown */
        .dropdown-menu {
            background: var(--card-bg);
            border-color: var(--border-color);
        }

        .dropdown-item {
            color: var(--text-color);
        }

        .dropdown-item:hover {
            background: var(--bg-color);
            color: var(--primary);
        }

        .dropdown-divider {
            border-color: var(--border-color);
        }

        .btn-link {
            color: var(--text-color);
        }

        .btn-link:hover {
            color: var(--primary);
        }

        /* Badges */
        .badge.bg-primary {
            background: var(--primary) !important;
        }

        /* Alertas */
        .alert {
            border: none;
            border-radius: 8px;
        }

        /* ========== DARK MODE: Bootstrap overrides ========== */

        /* Override Bootstrap 5 table CSS custom properties */
        [data-theme="dark"] .table {
            --bs-table-bg: transparent;
            --bs-table-color: var(--text-color);
            --bs-table-border-color: var(--border-color);
            --bs-table-hover-bg: rgba(255, 140, 0, 0.08);
            --bs-table-hover-color: var(--text-color);
            --bs-table-striped-bg: rgba(255, 255, 255, 0.03);
            --bs-table-striped-color: var(--text-color);
            color: var(--text-color);
        }

        /* Table rows: hover, striped, contextual */
        [data-theme="dark"] .table-hover > tbody > tr:hover > * {
            background-color: rgba(255, 140, 0, 0.08) !important;
            color: var(--text-color) !important;
        }

        [data-theme="dark"] .table-striped > tbody > tr:nth-of-type(odd) > * {
            background-color: rgba(255, 255, 255, 0.03) !important;
            color: var(--text-color) !important;
        }

        [data-theme="dark"] .table > thead {
            border-bottom-color: var(--border-color);
        }

        [data-theme="dark"] .table-light,
        [data-theme="dark"] .table-light > th,
        [data-theme="dark"] .table-light > td,
        [data-theme="dark"] thead.table-light > tr > th {
            --bs-table-bg: rgba(255, 255, 255, 0.05);
            --bs-table-color: var(--text-color);
            background-color: rgba(255, 255, 255, 0.05) !important;
            color: var(--text-color) !important;
        }

        [data-theme="dark"] .table-primary,
        [data-theme="dark"] .table-primary > th,
        [data-theme="dark"] .table-primary > td {
            --bs-table-bg: rgba(255, 140, 0, 0.15);
            --bs-table-color: var(--text-color);
            background-color: rgba(255, 140, 0, 0.15) !important;
            color: var(--text-color) !important;
        }

        [data-theme="dark"] .table-success,
        [data-theme="dark"] .table-success > th,
        [data-theme="dark"] .table-success > td {
            --bs-table-bg: rgba(25, 135, 84, 0.15);
            --bs-table-color: #38ef7d;
            background-color: rgba(25, 135, 84, 0.15) !important;
            color: #38ef7d !important;
        }

        [data-theme="dark"] .table-warning,
        [data-theme="dark"] .table-warning > th,
        [data-theme="dark"] .table-warning > td {
            --bs-table-bg: rgba(255, 193, 7, 0.12);
            --bs-table-color: #ffc107;
            background-color: rgba(255, 193, 7, 0.12) !important;
            color: #ffc107 !important;
        }

        [data-theme="dark"] .table-danger,
        [data-theme="dark"] .table-danger > th,
        [data-theme="dark"] .table-danger > td {
            --bs-table-bg: rgba(220, 53, 69, 0.12);
            --bs-table-color: #f5576c;
            background-color: rgba(220, 53, 69, 0.12) !important;
            color: #f5576c !important;
        }

        [data-theme="dark"] .table > :not(caption) > * > * {
            border-bottom-color: var(--border-color);
        }

        /* List group items (search results, etc.) */
        [data-theme="dark"] .list-group-item {
            background-color: var(--card-bg);
            border-color: var(--border-color);
            color: var(--text-color);
        }

        [data-theme="dark"] .list-group-item-action:hover,
        [data-theme="dark"] .list-group-item-action:focus {
            background-color: rgba(255, 140, 0, 0.1);
            color: var(--text-color);
        }

        /* Input group text */
        [data-theme="dark"] .input-group-text {
            background-color: var(--card-bg);
            border-color: var(--border-color);
            color: var(--text-color);
        }

        /* Form labels and check labels */
        [data-theme="dark"] .form-label {
            color: var(--text-color);
        }

        [data-theme="dark"] .form-check-label {
            color: var(--text-color);
        }

        /* HR elements */
        [data-theme="dark"] hr {
            border-color: var(--border-color);
            opacity: 0.4;
        }

        /* Card footer */
        [data-theme="dark"] .card-footer {
            background-color: var(--card-bg);
            border-top-color: var(--border-color);
            color: var(--text-color);
        }

        /* Hardcoded bg-white overrides */
        [data-theme="dark"] .bg-white {
            background-color: var(--card-bg) !important;
            color: var(--text-color) !important;
        }

        /* text-muted override for dark mode readability */
        [data-theme="dark"] .text-muted {
            color: #b0b0b0 !important;
        }

        /* Alerts in dark mode */
        [data-theme="dark"] .alert-success {
            background-color: rgba(25, 135, 84, 0.15);
            color: #75d4a0;
        }

        [data-theme="dark"] .alert-warning {
            background-color: rgba(255, 193, 7, 0.12);
            color: #ffe066;
        }

        [data-theme="dark"] .alert-danger {
            background-color: rgba(220, 53, 69, 0.12);
            color: #f5576c;
        }

        [data-theme="dark"] .alert-primary {
            background-color: rgba(255, 140, 0, 0.12);
            color: #FFB347;
        }

        [data-theme="dark"] .alert-info {
            background-color: rgba(13, 202, 240, 0.1);
            color: #6edff6;
        }

        /* Outline buttons in dark mode */
        [data-theme="dark"] .btn-outline-secondary {
            color: var(--text-muted);
            border-color: var(--border-color);
        }

        [data-theme="dark"] .btn-outline-secondary:hover {
            background-color: rgba(255, 255, 255, 0.1);
            color: var(--text-color);
        }

        [data-theme="dark"] .btn-outline-primary {
            color: var(--primary-light);
            border-color: var(--primary);
        }

        [data-theme="dark"] .btn-outline-success {
            color: #38ef7d;
            border-color: #38ef7d;
        }

        [data-theme="dark"] .btn-secondary {
            background-color: #555;
            border-color: #555;
        }

        /* Pagination */
        [data-theme="dark"] .page-link {
            background-color: var(--card-bg);
            border-color: var(--border-color);
            color: var(--text-color);
        }

        [data-theme="dark"] .page-item.active .page-link {
            background-color: var(--primary);
            border-color: var(--primary);
        }

        /* Disabled form elements */
        [data-theme="dark"] .form-control:disabled,
        [data-theme="dark"] .form-control[readonly],
        [data-theme="dark"] .form-select:disabled {
            background-color: rgba(255, 255, 255, 0.05);
            color: var(--text-muted);
        }

        /* Form switch in dark mode */
        [data-theme="dark"] .form-check-input {
            background-color: var(--border-color);
            border-color: var(--border-color);
        }

        [data-theme="dark"] .form-check-input:checked {
            background-color: var(--primary);
            border-color: var(--primary);
        }

        /* Breadcrumb */
        [data-theme="dark"] .breadcrumb-item + .breadcrumb-item::before {
            color: var(--text-muted);
        }

        /* Close button */
        [data-theme="dark"] .btn-close {
            filter: invert(1) grayscale(100%) brightness(200%);
        }

        /* Modal - ensure btn-close stays visible (already white) */
        .modal-header .btn-close {
            filter: brightness(0) invert(1);
        }

        /* Spinner */
        [data-theme="dark"] .spinner-border.text-primary {
            color: var(--primary) !important;
        }

        /* Ticker BCV */
        .bcv-ticker {
            background: linear-gradient(90deg, var(--primary-dark), var(--primary));
            color: white;
            padding: 6px 0;
            overflow: hidden;
            white-space: nowrap;
            font-size: 13px;
            font-weight: 500;
        }

        .bcv-ticker-content {
            display: inline-block;
            animation: ticker-scroll 20s linear infinite;
        }

        .bcv-ticker-content span {
            display: inline-block;
            padding: 0 50px;
        }

        .bcv-ticker i {
            margin-right: 8px;
        }

        @keyframes ticker-scroll {
            0% { transform: translateX(100%); }
            100% { transform: translateX(-100%); }
        }

        .main-content {
            margin-top: 0; /* Se ajusta dinámicamente */
        }

        body.with-ticker .main-content {
            margin-top: 32px;
        }

        /* ========== RESPONSIVE SIDEBAR ========== */
        .sidebar-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--text-color);
            cursor: pointer;
            padding: 5px;
        }

        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 999;
            opacity: 0;
            transition: opacity 0.3s;
        }

        .sidebar-overlay.active {
            opacity: 1;
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s ease;
            }

            .sidebar.active {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0 !important;
            }

            .sidebar-toggle {
                display: block;
            }

            .sidebar-overlay {
                display: block;
                pointer-events: none;
            }

            .sidebar-overlay.active {
                pointer-events: auto;
            }

            .content-area {
                padding: 15px;
            }

            .top-navbar {
                padding: 10px 15px;
            }

            .page-header h1 {
                font-size: 1.5rem;
            }

            .stat-card {
                padding: 15px;
            }
        }

        /* ========== HELP TOOLTIPS ========== */
        .help-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            background: var(--primary);
            color: white;
            font-size: 11px;
            font-weight: 700;
            cursor: pointer;
            margin-left: 5px;
            position: relative;
            vertical-align: middle;
            transition: transform 0.2s, box-shadow 0.2s;
            flex-shrink: 0;
            line-height: 1;
        }

        .help-icon:hover {
            transform: scale(1.15);
            box-shadow: 0 2px 8px rgba(255, 140, 0, 0.4);
        }

        .help-tooltip {
            display: none;
            position: absolute;
            bottom: calc(100% + 8px);
            left: 50%;
            transform: translateX(-50%);
            background: var(--card-bg);
            color: var(--text-color);
            border: 1px solid var(--primary);
            border-radius: 10px;
            padding: 10px 14px;
            font-size: 13px;
            font-weight: 400;
            line-height: 1.4;
            width: 240px;
            box-shadow: 0 4px 15px var(--shadow);
            z-index: 1050;
            text-align: left;
            white-space: normal;
        }

        .help-tooltip::after {
            content: '';
            position: absolute;
            top: 100%;
            left: 50%;
            transform: translateX(-50%);
            border: 6px solid transparent;
            border-top-color: var(--primary);
        }

        .help-icon:hover .help-tooltip,
        .help-icon.active .help-tooltip {
            display: block;
        }

        @media (max-width: 768px) {
            .help-tooltip {
                width: 200px;
                font-size: 12px;
                left: auto;
                right: -10px;
                transform: none;
            }
            .help-tooltip::after {
                left: auto;
                right: 14px;
                transform: none;
            }
        }
    </style>
</head>

<body class="<?php echo $showBcvTicker ? 'with-ticker' : ''; ?>">
    <?php if ($showBcvTicker): ?>
    <!-- Ticker BCV con auto-refresh -->
    <div class="bcv-ticker">
        <div class="bcv-ticker-content" id="bcvTickerContent">
            <?php if ($bcvData['success']): ?>
                <span><i class="bi bi-currency-dollar"></i> BCV: <strong>1 USD = <?php echo number_format($bcvData['rate'], 2, ',', '.'); ?> Bs</strong><?php if (isset($bcvData['euro']) && $bcvData['euro'] > 0): ?> | <i class="bi bi-currency-euro"></i> <strong>1 EUR = <?php echo number_format($bcvData['euro'], 2, ',', '.'); ?> Bs</strong><?php endif; ?> | Actualizado: <?php echo $bcvData['fecha']; ?></span>
                <span><i class="bi bi-currency-dollar"></i> BCV: <strong>1 USD = <?php echo number_format($bcvData['rate'], 2, ',', '.'); ?> Bs</strong><?php if (isset($bcvData['euro']) && $bcvData['euro'] > 0): ?> | <i class="bi bi-currency-euro"></i> <strong>1 EUR = <?php echo number_format($bcvData['euro'], 2, ',', '.'); ?> Bs</strong><?php endif; ?> | Actualizado: <?php echo $bcvData['fecha']; ?></span>
            <?php elseif ($bcvData['source'] === 'manual' && $bcvData['rate'] == 0): ?>
                <span><i class="bi bi-exclamation-triangle"></i> Tasa BCV: Configure la tasa manual en Configuración</span>
                <span><i class="bi bi-exclamation-triangle"></i> Tasa BCV: Configure la tasa manual en Configuración</span>
            <?php else: ?>
                <span><i class="bi bi-exclamation-triangle"></i> Tasa BCV: ??? - No se pudo obtener la tasa</span>
                <span><i class="bi bi-exclamation-triangle"></i> Tasa BCV: ??? - No se pudo obtener la tasa</span>
            <?php endif; ?>
        </div>
    </div>
    <?php flash('bcv_api_key'); ?>

    <?php endif; ?>

    <!-- Overlay para cerrar sidebar en móvil -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <h4><i class="bi bi-car-front"></i> INVPOS</h4>
            <?php 
            $moduloActual = isset($_SESSION['modulo']) ? $_SESSION['modulo'] : 'ventas';
            $moduloNombre = $moduloActual === 'inventario' ? 'Inventario' : 'Ventas';
            ?>
            <small><?php echo $moduloNombre; ?></small>
        </div>

        <ul class="sidebar-menu">
            <li>
                <a href="dashboard.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
                    <i class="bi bi-speedometer2"></i>
                    <span>Dashboard</span>
                </a>
            </li>

            <?php if ($moduloActual === 'inventario'): ?>
            <!-- MENÚ INVENTARIO -->
            <li class="mt-3">
                <div class="px-3 mb-2">
                    <small class="text-white-50">INVENTARIO</small>
                </div>
            </li>
            <li>
                <a href="productos.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'productos.php' ? 'active' : ''; ?>">
                    <i class="bi bi-box-seam"></i>
                    <span>Productos</span>
                </a>
            </li>
            <li>
                <a href="categorias.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'categorias.php' ? 'active' : ''; ?>">
                    <i class="bi bi-tags"></i>
                    <span>Categorías</span>
                </a>
            </li>
            <li>
                <a href="marcas.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'marcas.php' ? 'active' : ''; ?>">
                    <i class="bi bi-award"></i>
                    <span>Marcas</span>
                </a>
            </li>

            <?php if (isset($_SESSION['isAdmin']) && $_SESSION['isAdmin'] == 1): ?>
            <li class="mt-3">
                <div class="px-3 mb-2">
                    <small class="text-white-50">ADMINISTRACIÓN</small>
                </div>
            </li>
            <li>
                <a href="usuarios.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'usuarios.php' ? 'active' : ''; ?>">
                    <i class="bi bi-person-gear"></i>
                    <span>Usuarios</span>
                </a>
            </li>
            <?php endif; ?>

            <?php else: ?>
            <!-- MENÚ VENTAS -->
            <li class="mt-3">
                <div class="px-3 mb-2">
                    <small class="text-white-50">VENTAS</small>
                </div>
            </li>
            <li>
                <a href="nueva_venta.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'nueva_venta.php' ? 'active' : ''; ?>">
                    <i class="bi bi-cart-plus"></i>
                    <span>Nueva Venta</span>
                </a>
            </li>
            <li>
                <a href="facturas.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'facturas.php' ? 'active' : ''; ?>">
                    <i class="bi bi-receipt"></i>
                    <span>Notas de Venta</span>
                </a>
            </li>
            <li>
                <a href="clientes.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'clientes.php' ? 'active' : ''; ?>">
                    <i class="bi bi-people"></i>
                    <span>Clientes</span>
                </a>
            </li>

            <?php if (isset($_SESSION['isAdmin']) && $_SESSION['isAdmin'] == 1): ?>
            <li class="mt-3">
                <div class="px-3 mb-2">
                    <small class="text-white-50">ADMINISTRACIÓN</small>
                </div>
            </li>
            <li>
                <a href="usuarios.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'usuarios.php' ? 'active' : ''; ?>">
                    <i class="bi bi-person-gear"></i>
                    <span>Usuarios</span>
                </a>
            </li>
            <li>
                <a href="configuracion.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'configuracion.php' ? 'active' : ''; ?>">
                    <i class="bi bi-gear"></i>
                    <span>Configuración</span>
                </a>
            </li>
            <?php endif; ?>
            <?php endif; ?>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Navbar -->
        <div class="top-navbar">
            <div class="d-flex align-items-center gap-2">
                <button class="sidebar-toggle" id="sidebarToggle" aria-label="Abrir menú">
                    <i class="bi bi-list"></i>
                </button>
                <h5 class="mb-0"><?php echo $pageTitle ?? 'Dashboard'; ?></h5>
            </div>
            <div class="d-flex align-items-center gap-3">
                <!-- Toggle Modo Oscuro -->
                <div class="theme-toggle" id="themeToggle" title="Cambiar tema">
                    <i class="bi bi-sun-fill"></i>
                    <div class="toggle-switch-mini"></div>
                    <i class="bi bi-moon-fill"></i>
                </div>

                <div class="dropdown">
                    <button class="btn btn-link text-decoration-none dropdown-toggle" type="button" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle"></i>
                        <span><?php echo $_SESSION['userName'] ?? 'Usuario'; ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="perfil.php"><i class="bi bi-person"></i> Mi Perfil</a></li>
                        <li><a class="dropdown-item" href="configurar_2fa.php"><i class="bi bi-shield-lock"></i> Seguridad 2FA</a></li>
                        <li>
                            <hr class="dropdown-divider">
                        </li>
                        <li><a class="dropdown-item text-danger" href="#" data-bs-toggle="modal" data-bs-target="#logoutConfirmModal"><i class="bi bi-box-arrow-right"></i> Cerrar Sesión</a></li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Content Area -->
        <div class="content-area">

        <!-- Modal Confirmación Cerrar Sesión -->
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
                        <a href="../controller/users.php?action=logout" class="btn btn-danger px-4" id="confirmLogoutBtn">
                            <i class="bi bi-box-arrow-right me-1"></i>Sí, cerrar sesión
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <script>
            // Toggle Modo Oscuro - Cargar preferencia guardada
            (function() {
                if (localStorage.getItem('theme') === 'dark') {
                    document.documentElement.setAttribute('data-theme', 'dark');
                }
            })();

            // Sidebar responsive toggle
            (function() {
                var toggle = document.getElementById('sidebarToggle');
                var sidebar = document.getElementById('sidebar');
                var overlay = document.getElementById('sidebarOverlay');
                if (!toggle || !sidebar || !overlay) return;

                toggle.addEventListener('click', function() {
                    sidebar.classList.toggle('active');
                    overlay.classList.toggle('active');
                });

                overlay.addEventListener('click', function() {
                    sidebar.classList.remove('active');
                    overlay.classList.remove('active');
                });

                // Cerrar sidebar al hacer click en un link (móvil)
                sidebar.querySelectorAll('.sidebar-menu a').forEach(function(link) {
                    link.addEventListener('click', function() {
                        if (window.innerWidth <= 768) {
                            sidebar.classList.remove('active');
                            overlay.classList.remove('active');
                        }
                    });
                });
            })();
        </script>