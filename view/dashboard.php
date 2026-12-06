<?php
require_once __DIR__ . '/../helpers/session_helper.php';
require_once __DIR__ . '/../model/Configuracion.php';
requireLogin();

$configModel = new Configuracion();
$stockMinimo = (int)$configModel->getConfig('stock_minimo_alerta', 5);

$pageTitle = 'Dashboard';
$pageScript = 'dashboard.js';
include __DIR__ . '/templates/header.php';
?>

<div id="dashboardRoot" data-stock-min="<?php echo $stockMinimo; ?>">
    <div class="page-header">
        <h1><i class="bi bi-speedometer2"></i> Dashboard</h1>
        <p class="text-muted">Resumen general del sistema</p>
    </div>

    <?php flash('login'); ?>

    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="stat-card primary">
                <div class="icon">
                    <i class="bi bi-box-seam"></i>
                </div>
                <h3 class="mb-1" id="total-productos">0</h3>
                <p class="text-muted mb-0">Total Productos</p>
            </div>
        </div>

        <div class="col-md-3">
            <div class="stat-card success">
                <div class="icon">
                    <i class="bi bi-receipt"></i>
                </div>
                <h3 class="mb-1" id="facturas-mes">0</h3>
                <p class="text-muted mb-0">Notas del Mes</p>
            </div>
        </div>

        <div class="col-md-3">
            <div class="stat-card warning">
                <div class="icon">
                    <i class="bi bi-exclamation-triangle"></i>
                </div>
                <h3 class="mb-1" id="stock-bajo">0</h3>
                <p class="text-muted mb-0">Stock Bajo (&le; <?php echo $stockMinimo; ?>)</p>
            </div>
        </div>

        <div class="col-md-3">
            <div class="stat-card info">
                <div class="icon">
                    <i class="bi bi-people"></i>
                </div>
                <h3 class="mb-1" id="total-clientes">0</h3>
                <p class="text-muted mb-0">Clientes</p>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title mb-3"><i class="bi bi-lightning-fill"></i> Acciones Rápidas</h5>
                    <div class="d-flex gap-2 flex-wrap">
                        <a href="productos.php" class="btn btn-gradient">
                            <i class="bi bi-box-seam"></i> Productos
                        </a>
                        <a href="categorias.php" class="btn btn-outline-primary">
                            <i class="bi bi-tags"></i> Categorías
                        </a>
                        <a href="marcas.php" class="btn btn-outline-success">
                            <i class="bi bi-award"></i> Marcas
                        </a>
                        <a href="nueva_venta.php" class="btn btn-gradient">
                            <i class="bi bi-cart-plus"></i> Nueva Venta
                        </a>
                        <a href="facturas.php" class="btn btn-outline-primary">
                            <i class="bi bi-receipt"></i> Notas de Venta
                        </a>
                        <a href="clientes.php" class="btn btn-outline-success">
                            <i class="bi bi-person-plus"></i> Clientes
                        </a>
                        <?php if (isAdmin()): ?>
                        <button type="button" class="btn btn-dark" data-bs-toggle="modal" data-bs-target="#modalAuditLog">
                            <i class="bi bi-shield-lock"></i> Audit Log
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-md-8">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="card-title mb-0"><i class="bi bi-clock-history"></i> Actividad Reciente</h5>
                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalHistorial">Ver Todo</button>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover" id="recent-activity">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Producto</th>
                                    <th>Acción</th>
                                    <th>Usuario</th>
                                    <th>Cantidad</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td colspan="5" class="text-center text-muted">
                                        <i class="bi bi-hourglass-split"></i> Cargando...
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title mb-3"><i class="bi bi-graph-up"></i> Ventas del Mes</h5>
                    <div class="text-center py-4">
                        <h2 class="text-primary mb-0" id="ventas-mes">$0.00</h2>
                        <p class="text-muted">Total en ventas</p>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Notas activas:</span>
                        <strong id="facturas-activas">0</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Promedio por venta:</span>
                        <strong id="promedio-venta">$0.00</strong>
                    </div>
                </div>
            </div>

            <div class="card mt-3">
                <div class="card-body">
                    <h5 class="card-title mb-3"><i class="bi bi-info-circle"></i> Información</h5>
                    <p class="small mb-2"><strong>Usuario:</strong> <?php echo htmlspecialchars($_SESSION['userName'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
                    <p class="small mb-2"><strong>Rol:</strong> <?php echo isAdmin() ? 'Administrador' : 'Usuario'; ?></p>
                    <p class="small mb-0"><strong>Estado de sesión:</strong> Activa</p>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalHistorial" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="bi bi-clock-history"></i> Historial Avanzado de Inventario y Ventas</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row mb-3">
                    <div class="col-md-8">
                        <input type="text" class="form-control form-control-sm" id="searchHistorialModal" placeholder="Buscar por producto, acción o usuario...">
                    </div>
                    <div class="col-md-4 text-end">
                        <?php if (isAdmin()): ?>
                        <button class="btn btn-sm btn-outline-danger" id="btnClearHistorial">
                            <i class="bi bi-trash"></i> Limpiar Historial
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover table-bordered" id="tableHistorialModal">
                        <thead class="table-light">
                            <tr>
                                <th>Fecha</th>
                                <th>Producto / Referencia</th>
                                <th>Acción</th>
                                <th>Usuario</th>
                                <th>Cantidades</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td colspan="5" class="text-center"><div class="spinner-border text-primary" role="status"></div></td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/templates/footer.php'; ?>
