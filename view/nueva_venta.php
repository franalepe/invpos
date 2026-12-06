<?php
require_once __DIR__ . '/../helpers/session_helper.php';
require_once __DIR__ . '/../helpers/bcv_rate.php';
require_once __DIR__ . '/../model/Carrito.php';
require_once __DIR__ . '/../model/Configuracion.php';
requireLogin();

$carritoModel = new Carrito();
$carrito = $carritoModel->getCarrito();
$totales = $carritoModel->calcularTotal();
$bcvRate = BCVRate::getRate();
$tasaBCV = $bcvRate['success'] ? (float)$bcvRate['rate'] : 0.0;

$configModel = new Configuracion();
$ivaConfig = floatval($configModel->getConfig('impuesto_iva', 16));

$subtotalBs = $tasaBCV > 0 ? $totales['subtotal'] * $tasaBCV : 0;
$ivaBs = $tasaBCV > 0 ? $subtotalBs * ($ivaConfig / 100) : 0;
$totalBs = $subtotalBs + $ivaBs;

$notaCreada = isset($_GET['nota_id']) ? (int)$_GET['nota_id'] : 0;

$pageTitle = 'Nueva Venta';
$pageScript = 'nueva_venta.js';
include __DIR__ . '/templates/header.php';
?>

<div id="nuevaVentaRoot" data-nota-id="<?php echo $notaCreada; ?>" data-tasa-bcv="<?php echo $tasaBCV; ?>">
    <div class="page-header">
        <h1><i class="bi bi-cart-plus"></i> Nueva Venta
            <span class="help-icon">?
                <span class="help-tooltip">Desde aquí puede registrar una venta: busque productos, agréguelos al carrito, ingrese los datos del cliente y procese la venta.</span>
            </span>
        </h1>
        <p class="text-muted">Registrar nota de venta</p>
    </div>

    <?php flash('venta'); ?>

    <?php if ($notaCreada > 0): ?>
    <div class="card mb-4" id="vistaPrevia">
        <div class="card-header bg-success text-white">
            <h5 class="mb-0"><i class="bi bi-check-circle"></i> Nota de Venta Procesada Exitosamente</h5>
        </div>
        <div class="card-body">
            <div id="notaPreviewContent">
                <div class="text-center">
                    <div class="spinner-border text-primary" role="status"></div>
                    <p class="mt-2">Cargando vista previa...</p>
                </div>
            </div>
        </div>
        <div class="card-footer">
            <div class="d-flex gap-2 justify-content-center">
                <a href="imprimir_nota.php?id=<?php echo $notaCreada; ?>" target="_blank" class="btn btn-gradient">
                    <i class="bi bi-printer"></i> Imprimir en Nueva Pestaña
                </a>
                <a href="nueva_venta.php" class="btn btn-outline-primary">
                    <i class="bi bi-plus-circle"></i> Nueva Venta
                </a>
                <a href="facturas.php" class="btn btn-outline-secondary">
                    <i class="bi bi-list"></i> Ver Todas las Notas
                </a>
            </div>
        </div>
    </div>
    <?php else: ?>
    <div class="row g-4">
        <div class="col-md-8">
            <div class="card mb-3">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-search"></i> Buscar Productos
                        <span class="help-icon">?
                            <span class="help-tooltip">Escriba el nombre o código del producto. Los resultados aparecerán debajo; haga clic en uno para agregarlo al carrito.</span>
                        </span>
                    </h5>
                    <input type="text" class="form-control" id="searchProductSale" placeholder="Buscar por código o nombre...">
                    <div id="searchResults" class="mt-3"></div>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-cart"></i> Productos a Vender
                        <span class="help-icon">?
                            <span class="help-tooltip">Aquí se muestran los productos agregados. Puede cambiar la cantidad o eliminarlos con el botón rojo.</span>
                        </span>
                    </h5>
                    <div class="table-responsive">
                        <table class="table" id="tableCarrito">
                            <thead>
                                <tr>
                                    <th>Producto</th>
                                    <th>Precio USD</th>
                                    <th>Cant.</th>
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
                                            <td><?php echo htmlspecialchars($item['NAME'], ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td>$<?php echo number_format((float)$item['PRICE'], 2); ?></td>
                                            <td>
                                                <input type="number" class="form-control form-control-sm cart-qty-input"
                                                    data-id="<?php echo (int)$item['ID']; ?>"
                                                    value="<?php echo (int)$item['cantidad']; ?>"
                                                    min="1" max="<?php echo (int)$item['STOCK']; ?>"
                                                    style="width: 70px;">
                                            </td>
                                            <td>$<?php echo number_format((float)$item['subtotal'], 2); ?></td>
                                            <td>
                                                <button type="button" class="btn btn-sm btn-outline-danger btn-remove-cart" data-id="<?php echo (int)$item['ID']; ?>">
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

        <div class="col-md-4">
            <div class="card mb-3">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-calculator"></i> Resumen
                        <span class="help-icon">?
                            <span class="help-tooltip">Muestra el total de la venta en USD y Bs según la tasa BCV del día. El IVA se calcula automáticamente.</span>
                        </span>
                    </h5>

                    <div class="d-flex justify-content-between mb-1">
                        <span>Subtotal USD:</span>
                        <strong>$<?php echo number_format($totales['subtotal'], 2); ?></strong>
                    </div>

                    <?php if ($tasaBCV > 0): ?>
                    <div class="d-flex justify-content-between mb-1 text-success">
                        <span>Subtotal Bs:</span>
                        <strong>Bs. <?php echo number_format($subtotalBs, 2, ',', '.'); ?></strong>
                    </div>
                    <div class="d-flex justify-content-between mb-1 text-success">
                        <span>IVA (<?php echo $ivaConfig; ?>%) Bs:</span>
                        <strong>Bs. <?php echo number_format($ivaBs, 2, ',', '.'); ?></strong>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between">
                        <h6>Total USD:</h6>
                        <h6>$<?php echo number_format($totales['total'], 2); ?></h6>
                    </div>
                    <div class="d-flex justify-content-between text-success">
                        <h5>Total Bs:</h5>
                        <h5>Bs. <?php echo number_format($totalBs, 2, ',', '.'); ?></h5>
                    </div>
                    <small class="text-muted">Tasa BCV: <?php echo number_format($tasaBCV, 2, ',', '.'); ?> Bs/$</small>
                    <?php else: ?>
                    <div class="d-flex justify-content-between mb-2">
                        <span>IVA (<?php echo $ivaConfig; ?>%):</span>
                        <strong>$<?php echo number_format($totales['impuestos'], 2); ?></strong>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between">
                        <h5>Total:</h5>
                        <h5 class="text-primary">$<?php echo number_format($totales['total'], 2); ?></h5>
                    </div>
                    <small class="text-warning"><i class="bi bi-exclamation-triangle"></i> Tasa BCV no disponible</small>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-person"></i> Datos del Cliente
                        <span class="help-icon">?
                            <span class="help-tooltip">Busque un cliente registrado o ingrese los datos manualmente. El nombre es obligatorio; los demás campos son opcionales.</span>
                        </span>
                    </h5>

                    <div class="mb-3">
                        <label class="form-label">Buscar cliente existente
                            <span class="help-icon">?
                                <span class="help-tooltip">Escriba el nombre o documento de un cliente ya registrado para autocompletar sus datos.</span>
                            </span>
                        </label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="buscarCliente" placeholder="Nombre o documento...">
                            <button class="btn btn-outline-secondary" type="button" id="btnBuscarCliente">
                                <i class="bi bi-search"></i>
                            </button>
                        </div>
                        <div id="resultadosClientes" class="list-group mt-2" style="max-height: 200px; overflow-y: auto;"></div>
                    </div>

                    <form action="../controller/facturas.php?action=procesar" method="POST" id="formVenta">
                        <?php echo csrfField(); ?>
                        <input type="hidden" name="cliente_id" id="cliente_id" value="">

                        <div class="mb-3">
                            <label class="form-label">Nombre *</label>
                            <input type="text" class="form-control" name="cliente_nombre" id="cliente_nombre" maxlength="255" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Documento de Identidad
                                <span class="help-icon">?
                                    <span class="help-tooltip">Seleccione el tipo (V, E, J, G, P o SC) y escriba el número. Esto aparecerá en la nota de venta.</span>
                                </span>
                            </label>
                            <div class="input-group">
                                <select class="form-select" name="tipo_documento" id="tipo_documento" style="max-width: 80px;">
                                    <option value="V">V</option>
                                    <option value="E">E</option>
                                    <option value="J">J</option>
                                    <option value="G">G</option>
                                    <option value="P">P</option>
                                    <option value="SC">SC</option>
                                </select>
                                <input type="text" class="form-control" name="cliente_documento" id="cliente_documento" placeholder="Número" inputmode="numeric" pattern="[0-9]*" maxlength="10" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                            </div>
                            <small class="text-muted">V=Venezolano, E=Extranjero, J=Jurídico, G=Gobierno, P=Pasaporte, SC=Sin Cédula</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Teléfono</label>
                            <input type="tel" class="form-control" name="cliente_telefono" id="cliente_telefono" inputmode="numeric" pattern="[0-9+\-\s]*" maxlength="15" oninput="this.value = this.value.replace(/[^0-9+\-\s]/g, '')">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="cliente_email" id="cliente_email" maxlength="100">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Dirección</label>
                            <textarea class="form-control" name="cliente_direccion" id="cliente_direccion" rows="2"></textarea>
                        </div>

                        <div class="form-check mb-3" id="divGuardarCliente">
                            <input class="form-check-input" type="checkbox" name="guardar_cliente" id="guardar_cliente" value="1">
                            <label class="form-check-label" for="guardar_cliente">
                                <i class="bi bi-person-plus"></i> Guardar cliente para futuras compras
                            </label>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Observaciones
                                <span class="help-icon">?
                                    <span class="help-tooltip">Notas adicionales sobre la venta (ej: condiciones especiales, forma de pago, etc.).</span>
                                </span>
                            </label>
                            <textarea class="form-control" name="observaciones" rows="2"></textarea>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-gradient btn-lg" <?php echo empty($carrito) ? 'disabled' : ''; ?>>
                                <i class="bi bi-receipt"></i> Procesar Venta
                            </button>
                            <button type="button" class="btn btn-outline-danger" id="btnClearCart" <?php echo empty($carrito) ? 'disabled' : ''; ?>>
                                <i class="bi bi-trash"></i> Limpiar Carrito
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/templates/footer.php'; ?>
