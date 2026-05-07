<?php
require_once __DIR__ . '/../helpers/session_helper.php';
requireLogin();

$pageTitle = 'Dashboard';
include __DIR__ . '/templates/header.php';
?>

<?php // debug, ignorar por ahora
//print_r(get_defined_constants()) ; 
?>
<div class="page-header">
    <h1><i class="bi bi-speedometer2"></i> Dashboard</h1>
    <p class="text-muted">Resumen general del sistema</p>
</div>

<?php flash(); ?>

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
                    <!-- Inventario -->
                    <a href="productos.php" class="btn btn-gradient">
                        <i class="bi bi-box-seam"></i> Productos
                    </a>
                    <a href="categorias.php" class="btn btn-outline-primary">
                        <i class="bi bi-tags"></i> Categorías
                    </a>
                    <a href="marcas.php" class="btn btn-outline-success">
                        <i class="bi bi-award"></i> Marcas
                    </a>
                    <!-- Ventas -->
                    <a href="nueva_venta.php" class="btn btn-gradient">
                        <i class="bi bi-cart-plus"></i> Nueva Venta
                    </a>
                    <a href="facturas.php" class="btn btn-outline-primary">
                        <i class="bi bi-receipt"></i> Notas de Venta
                    </a>
                    <a href="clientes.php" class="btn btn-outline-success">
                        <i class="bi bi-person-plus"></i> Clientes
                    </a>
                    <!-- Admin solo -->
                    <?php if (isset($_SESSION['isAdmin']) && $_SESSION['isAdmin'] == 1): ?>
                    <button type="button" class="btn btn-dark" data-bs-toggle="modal" data-bs-target="#modalAuditLog">
                        <i class="bi bi-shield-lock"></i> Audit Log
                    </button>
                    <?php endif; ?>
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

<!-- Modal Historial Avanzado -->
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
                        <?php if (isset($_SESSION['isAdmin']) && $_SESSION['isAdmin'] == 1): ?>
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

<!-- Modal Confirmar Limpieza de Historial -->
<div class="modal fade" id="modalConfirmDeleteHistorial" tabindex="-1" style="z-index: 1060;">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="bi bi-exclamation-triangle"></i> Confirmar</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                ¿Estás seguro de limpiar todo el historial de inventario y ventas? Esto no se puede deshacer.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-danger" id="btnConfirmDeleteHistorialAction">Sí, limpiar</button>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        // Cargar estadísticas
        loadStats();
        loadRecentActivity();

        function loadStats() {
            // Cargar total de productos y contar stock bajo
            $.get('../controller/items.php?type=getAll', function(data) {
                $('#total-productos').text(data.length);
                
                // Contar productos con stock bajo (menos de 5)
                let stockBajo = 0;
                data.forEach(function(item) {
                    if (parseInt(item.STOCK) < 5) {
                        stockBajo++;
                    }
                });
                $('#stock-bajo').text(stockBajo);
            });

            // Cargar total de clientes
            $.get('../controller/clientes.php?action=getAll', function(data) {
                if (Array.isArray(data)) {
                    $('#total-clientes').text(data.length);
                } else if (data.clientes) {
                    $('#total-clientes').text(data.clientes.length);
                }
            });

            // Cargar facturas del mes
            $.get('../controller/facturas.php?action=listar', function(response) {
                if (response.success && response.facturas) {
                    let facturas = response.facturas;
                    let mesActual = new Date().getMonth();
                    let anioActual = new Date().getFullYear();
                    
                    let facturasMes = 0;
                    let totalVentas = 0;
                    let facturasActivas = 0;
                    
                    facturas.forEach(function(f) {
                        let fecha = new Date(f.fecha_creacion);
                        if (fecha.getMonth() === mesActual && fecha.getFullYear() === anioActual) {
                            facturasMes++;
                            if (f.estado === 'activa') {
                                totalVentas += parseFloat(f.total);
                                facturasActivas++;
                            }
                        }
                    });
                    
                    $('#facturas-mes').text(facturasMes);
                    $('#ventas-mes').text('$' + totalVentas.toFixed(2));
                    $('#facturas-activas').text(facturasActivas);
                    $('#promedio-venta').text(facturasActivas > 0 ? '$' + (totalVentas / facturasActivas).toFixed(2) : '$0.00');
                }
            });
        }

        function loadRecentActivity() {
            $.get('../controller/historial.php?action=getRecent&limit=10', function(response) {
                let tbody = $('#recent-activity tbody');
                
                if (response.success && response.historial && response.historial.length > 0) {
                    let html = '';
                    response.historial.forEach(function(item) {
                        let accion = '';
                        let cantidad = '';
                        
                        if (item.stock_up) {
                            accion = '<span class="badge bg-success">Entrada</span>';
                            cantidad = '+' + item.stock_up;
                        } else if (item.stock_down) {
                            accion = '<span class="badge bg-danger">Salida</span>';
                            cantidad = '-' + item.stock_down;
                        }
                        
                        let fecha = new Date(item.fecha).toLocaleDateString('es-VE');
                        
                        html += `<tr>
                            <td>${fecha}</td>
                            <td>${item.nombre_producto || 'Producto'}</td>
                            <td>${accion}</td>
                            <td>${item.user_name}</td>
                            <td>${cantidad}</td>
                        </tr>`;
                    });
                    tbody.html(html);
                } else {
                    tbody.html('<tr><td colspan="5" class="text-center text-muted"><i class="bi bi-inbox"></i> Sin actividad reciente</td></tr>');
                }
            }).fail(function() {
                $('#recent-activity tbody').html('<tr><td colspan="5" class="text-center text-muted"><i class="bi bi-inbox"></i> Sin actividad reciente</td></tr>');
            });
        }

        // Logic for Historial Avanzado Modal
        $('#modalHistorial').on('show.bs.modal', function () {
            loadHistorialModal();
        });

        function loadHistorialModal() {
            let tbody = $('#tableHistorialModal tbody');
            tbody.html('<tr><td colspan="5" class="text-center"><div class="spinner-border text-primary" role="status"></div></td></tr>');
            
            $.get('../controller/historial.php?action=getRecent&limit=200', function(response) {
                if (response.success && response.historial && response.historial.length > 0) {
                    let html = '';
                    response.historial.forEach(function(item) {
                        let date = new Date(item.fecha).toLocaleString('es-VE');
                        let actionHtml = '';
                        if (item.stock_up) actionHtml = '<span class="badge bg-success"><i class="bi bi-arrow-up-circle"></i> ' + item.nota + '</span>';
                        else if (item.stock_down) actionHtml = '<span class="badge bg-danger"><i class="bi bi-arrow-down-circle"></i> ' + item.nota + '</span>';
                        else actionHtml = '<span class="badge bg-primary">' + item.nota + '</span>';

                        let stockHtml = '';
                        if (item.stock_up) stockHtml = '<span class="text-success">+' + item.stock_up + '</span>';
                        if (item.stock_down) stockHtml = '<span class="text-danger">-' + item.stock_down + '</span>';

                        html += `<tr>
                            <td><small>${date}</small></td>
                            <td><strong>${item.nombre_producto || '-'}</strong> <br><small class="text-muted">Ref: ${item.referencia}</small></td>
                            <td>${actionHtml}</td>
                            <td>${item.user_name || '-'}</td>
                            <td><strong>${stockHtml}</strong></td>
                        </tr>`;
                    });
                    tbody.html(html);
                } else {
                    tbody.html('<tr><td colspan="5" class="text-center text-muted">No hay historial disponible</td></tr>');
                }
            });
        }

        $('#searchHistorialModal').on('keyup', function() {
            let query = $(this).val().toLowerCase();
            $('#tableHistorialModal tbody tr').each(function() {
                if ($(this).find('td').length === 1) return;
                let text = $(this).text().toLowerCase();
                $(this).toggle(text.indexOf(query) > -1);
            });
        });

        $('#btnClearHistorial').on('click', function() {
            $('#modalConfirmDeleteHistorial').modal('show');
        });

        $('#btnConfirmDeleteHistorialAction').on('click', function() {
            $.post('../controller/historial.php?action=clear', function(response) {
                $('#modalConfirmDeleteHistorial').modal('hide');
                if (response.success) {
                    $('#tableHistorialModal tbody').html('<tr><td colspan="5" class="text-center text-success"><i class="bi bi-check-circle"></i> Historial limpiado correctamente</td></tr>');
                    setTimeout(function() {
                        loadHistorialModal();
                        loadDashboardData();
                    }, 1500);
                } else {
                    $('#tableHistorialModal tbody').prepend('<tr><td colspan="5"><div class="alert alert-danger mb-0">Error al limpiar el historial.</div></td></tr>');
                }
            });
        });
    });
</script>

<?php include __DIR__ . '/templates/footer.php'; ?>