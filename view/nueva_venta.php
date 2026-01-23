<?php
require_once __DIR__ . '/../helpers/session_helper.php';
require_once __DIR__ . '/../model/Carrito.php';
requireLogin();

$pageTitle = 'Nueva Venta';
include __DIR__ . '/templates/header.php';

$carritoModel = new Carrito();
$carrito = $carritoModel->getCarrito();
$totales = $carritoModel->calcularTotal();
?>

<div class="page-header">
    <h1><i class="bi bi-cart-plus"></i> Nueva Venta</h1>
    <p class="text-muted">Crear factura de venta</p>
</div>

<?php flash('factura'); ?>

<div class="row g-4">
    <!-- Búsqueda de Productos -->
    <div class="col-md-8">
        <div class="card mb-3">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-search"></i> Buscar Productos</h5>
                <input type="text" class="form-control" id="searchProductSale" placeholder="Buscar por código o nombre...">
                <div id="searchResults" class="mt-3"></div>
            </div>
        </div>

        <!-- Carrito -->
        <div class="card">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-cart"></i> Carrito de Compras</h5>
                <div class="table-responsive">
                    <table class="table" id="tableCarrito">
                        <thead>
                            <tr>
                                <th>Producto</th>
                                <th>Precio</th>
                                <th>Cantidad</th>
                                <th>Subtotal</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($carrito)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted">
                                        <i class="bi bi-cart-x"></i> El carrito está vacío
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($carrito as $item): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($item['NAME']); ?></td>
                                        <td>$<?php echo number_format($item['PRICE'], 2); ?></td>
                                        <td>
                                            <input type="number" class="form-control form-control-sm"
                                                value="<?php echo $item['cantidad']; ?>"
                                                min="1" max="<?php echo $item['STOCK']; ?>"
                                                onchange="updateQuantity(<?php echo $item['ID']; ?>, this.value)"
                                                style="width: 80px;">
                                        </td>
                                        <td>$<?php echo number_format($item['subtotal'], 2); ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-danger" onclick="removeFromCart(<?php echo $item['ID']; ?>)">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Resumen y Cliente -->
    <div class="col-md-4">
        <!-- Resumen -->
        <div class="card mb-3">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-calculator"></i> Resumen</h5>
                <div class="d-flex justify-content-between mb-2">
                    <span>Subtotal:</span>
                    <strong>$<?php echo number_format($totales['subtotal'], 2); ?></strong>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span>Impuestos:</span>
                    <strong>$<?php echo number_format($totales['impuestos'], 2); ?></strong>
                </div>
                <hr>
                <div class="d-flex justify-content-between">
                    <h5>Total:</h5>
                    <h5 class="text-primary">$<?php echo number_format($totales['total'], 2); ?></h5>
                </div>
            </div>
        </div>

        <!-- Datos del Cliente -->
        <div class="card">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-person"></i> Datos del Cliente</h5>
                <form action="../controller/facturas.php?action=procesar" method="POST" id="formFactura">
                    <div class="mb-3">
                        <label class="form-label">Nombre *</label>
                        <input type="text" class="form-control" name="cliente_nombre" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Documento</label>
                        <input type="text" class="form-control" name="cliente_documento">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Teléfono</label>
                        <input type="text" class="form-control" name="cliente_telefono">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" name="cliente_email">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Dirección</label>
                        <textarea class="form-control" name="cliente_direccion" rows="2"></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Observaciones</label>
                        <textarea class="form-control" name="observaciones" rows="2"></textarea>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-gradient btn-lg" <?php echo empty($carrito) ? 'disabled' : ''; ?>>
                            <i class="bi bi-receipt"></i> Procesar Venta
                        </button>
                        <button type="button" class="btn btn-outline-danger" onclick="clearCart()">
                            <i class="bi bi-trash"></i> Limpiar Carrito
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        let searchTimeout;

        $('#searchProductSale').on('keyup', function() {
            clearTimeout(searchTimeout);
            let query = $(this).val();

            if (query.length < 2) {
                $('#searchResults').html('');
                return;
            }

            searchTimeout = setTimeout(function() {
                $.get('../controller/items.php?type=getAll', function(data) {
                    let results = data.filter(item =>
                        item.NAME.toLowerCase().includes(query.toLowerCase()) ||
                        item.CODE.toLowerCase().includes(query.toLowerCase())
                    );

                    let html = '<div class="list-group">';
                    results.slice(0, 5).forEach(function(item) {
                        html += `
                        <a href="#" class="list-group-item list-group-item-action" onclick="addToCart(${item.ID}); return false;">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <strong>${item.NAME}</strong><br>
                                    <small class="text-muted">Código: ${item.CODE} | Stock: ${item.STOCK}</small>
                                </div>
                                <span class="badge bg-primary">$${parseFloat(item.PRICE).toFixed(2)}</span>
                            </div>
                        </a>
                    `;
                    });
                    html += '</div>';
                    $('#searchResults').html(html);
                });
            }, 300);
        });
    });

    function addToCart(productId) {
        $.post('../controller/carrito.php?action=agregar', {
            producto_id: productId,
            cantidad: 1
        }, function(response) {
            if (response.success) {
                location.reload();
            } else {
                alert(response.message);
            }
        });
    }

    function updateQuantity(productId, quantity) {
        $.post('../controller/carrito.php?action=actualizar', {
            producto_id: productId,
            cantidad: quantity
        }, function(response) {
            if (response.success) {
                location.reload();
            } else {
                alert(response.message);
            }
        });
    }

    function removeFromCart(productId) {
        if (confirm('¿Eliminar este producto del carrito?')) {
            $.post('../controller/carrito.php?action=eliminar', {
                producto_id: productId
            }, function(response) {
                location.reload();
            });
        }
    }

    function clearCart() {
        if (confirm('¿Limpiar todo el carrito?')) {
            $.post('../controller/carrito.php?action=limpiar', {}, function(response) {
                location.reload();
            });
        }
    }
</script>

<?php include __DIR__ . '/templates/footer.php'; ?>