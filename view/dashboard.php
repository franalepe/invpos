<?php
require_once __DIR__ . '/../helpers/session_helper.php';
requireLogin();

$pageTitle = 'Dashboard';
include __DIR__ . '/templates/header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <h1><i class="bi bi-speedometer2"></i> Dashboard</h1>
    <p class="text-muted">Resumen general del sistema</p>
</div>

<?php flash('dashboard'); ?>

<!-- Stats Cards -->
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
            <p class="text-muted mb-0">Facturas del Mes</p>
        </div>
    </div>

    <div class="col-md-3">
        <div class="stat-card warning">
            <div class="icon">
                <i class="bi bi-exclamation-triangle"></i>
            </div>
            <h3 class="mb-1" id="stock-bajo">0</h3>
            <p class="text-muted mb-0">Stock Bajo</p>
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

<!-- Quick Actions -->
<div class="row g-4 mb-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title mb-3"><i class="bi bi-lightning-fill"></i> Acciones Rápidas</h5>
                <div class="d-flex gap-2 flex-wrap">
                    <a href="nueva_venta.php" class="btn btn-gradient">
                        <i class="bi bi-cart-plus"></i> Nueva Venta
                    </a>
                    <a href="productos.php" class="btn btn-outline-primary">
                        <i class="bi bi-plus-circle"></i> Agregar Producto
                    </a>
                    <a href="clientes.php" class="btn btn-outline-success">
                        <i class="bi bi-person-plus"></i> Nuevo Cliente
                    </a>
                    <a href="facturas.php" class="btn btn-outline-info">
                        <i class="bi bi-receipt"></i> Ver Facturas
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Activity -->
<div class="row g-4">
    <div class="col-md-8">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title mb-3"><i class="bi bi-clock-history"></i> Actividad Reciente</h5>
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
                    <span>Facturas activas:</span>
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
                <p class="small mb-2"><strong>Usuario:</strong> <?php echo $_SESSION['userName']; ?></p>
                <p class="small mb-2"><strong>Rol:</strong> <?php echo $_SESSION['isAdmin'] == 1 ? 'Administrador' : 'Usuario'; ?></p>
                <p class="small mb-0"><strong>Última sesión:</strong> Ahora</p>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        // Cargar estadísticas
        loadStats();

        function loadStats() {
            // Cargar total de productos
            $.get('../controller/items.php?type=getAll', function(data) {
                $('#total-productos').text(data.length);
            });

            // Cargar total de clientes
            $.get('../controller/clientes.php?action=getAll', function(data) {
                $('#total-clientes').text(data.length);
            });

            // Aquí puedes agregar más llamadas AJAX para cargar otras estadísticas
        }
    });
</script>

<?php include __DIR__ . '/templates/footer.php'; ?>