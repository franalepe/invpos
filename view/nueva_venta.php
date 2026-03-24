<?php
require_once __DIR__ . '/../helpers/session_helper.php';
require_once __DIR__ . '/../helpers/bcv_rate.php';
require_once __DIR__ . '/../model/Carrito.php';
require_once __DIR__ . '/../model/Configuracion.php';
requireLogin();

$pageTitle = 'Nueva Venta';
include __DIR__ . '/templates/header.php';

$carritoModel = new Carrito();
$carrito = $carritoModel->getCarrito();
$totales = $carritoModel->calcularTotal();
$bcvRate = BCVRate::getRate();
$tasaBCV = $bcvRate['success'] ? $bcvRate['rate'] : 0;

// Obtener IVA configurado
$configModel = new Configuracion();
$ivaConfig = floatval($configModel->getConfig('impuesto_iva', 16));

// Calcular totales en Bs
$subtotalBs = $tasaBCV > 0 ? $totales['subtotal'] * $tasaBCV : 0;
$ivaBs = $tasaBCV > 0 ? $subtotalBs * ($ivaConfig / 100) : 0;
$totalBs = $subtotalBs + $ivaBs;

// Verificar si hay una nota recién creada para vista previa
$notaCreada = isset($_GET['nota_id']) ? intval($_GET['nota_id']) : null;
?>

<div class="page-header">
    <h1><i class="bi bi-cart-plus"></i> Nueva Venta
        <span class="help-icon">?
            <span class="help-tooltip">Desde aquí puede registrar una venta: busque productos, agréguelos al carrito, ingrese los datos del cliente y procese la venta.</span>
        </span>
    </h1>
    <p class="text-muted">Registrar nota de venta</p>
</div>

<?php flash('venta'); ?>

<?php if ($notaCreada): ?>
<!-- Vista Previa de Nota Creada -->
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

<script>
$(document).ready(function() {
    $.get('../controller/facturas.php?action=imprimir&id=<?php echo $notaCreada; ?>', function(response) {
        if (response.success) {
            let nota = response.factura;
            let detalles = response.detalles;
            let empresa = response.empresa;
            
            let tasa = parseFloat(nota.tasa_bcv) || <?php echo $tasaBCV; ?>;
            let totalUSD = parseFloat(nota.total);
            let totalBs = tasa > 0 ? totalUSD * tasa : 0;
            
            let html = `
                <div class="row">
                    <div class="col-md-6">
                        <h4>${empresa.nombre}</h4>
                        <p class="text-muted small">${empresa.direccion}<br>Tel: ${empresa.telefono}</p>
                    </div>
                    <div class="col-md-6 text-end">
                        <h5 style="color: #ff8c00;">NOTA DE VENTA #NV-${nota.numero_factura}</h5>
                        <p>${new Date(nota.fecha_creacion).toLocaleString()}</p>
                    </div>
                </div>
                <hr>
                <p><strong>Cliente:</strong> ${nota.cliente_nombre} ${nota.cliente_documento ? '(' + nota.cliente_documento + ')' : ''}</p>
                <table class="table table-sm">
                    <thead><tr><th>Producto</th><th>Precio</th><th>Cant.</th><th>Subtotal</th></tr></thead>
                    <tbody>
            `;
            
            detalles.forEach(det => {
                html += `<tr>
                    <td>${det.nombre_producto}</td>
                    <td>$${parseFloat(det.precio_unitario).toFixed(2)}</td>
                    <td>${det.cantidad}</td>
                    <td>$${parseFloat(det.subtotal).toFixed(2)}</td>
                </tr>`;
            });
            
            html += `</tbody></table>
                <div class="row">
                    <div class="col-md-6"></div>
                    <div class="col-md-6">
                        <table class="table table-sm">
                            <tr><td class="text-end">Total USD:</td><td><strong>$${totalUSD.toFixed(2)}</strong></td></tr>
                            ${tasa > 0 ? `<tr class="table-success"><td class="text-end">Total Bs:</td><td><strong>Bs. ${totalBs.toLocaleString('es-VE', {minimumFractionDigits: 2})}</strong></td></tr>` : ''}
                        </table>
                    </div>
                </div>
            `;
            
            $('#notaPreviewContent').html(html);
        }
    });
});
</script>

<?php else: ?>
<!-- Formulario de Nueva Venta -->
<div class="row g-4">
    <!-- Búsqueda de Productos -->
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

        <!-- Carrito -->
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
                                        <td><?php echo htmlspecialchars($item['NAME']); ?></td>
                                        <td>$<?php echo number_format($item['PRICE'], 2); ?></td>
                                        <td>
                                            <input type="number" class="form-control form-control-sm"
                                                value="<?php echo $item['cantidad']; ?>"
                                                min="1" max="<?php echo $item['STOCK']; ?>"
                                                onchange="updateQuantity(<?php echo $item['ID']; ?>, this.value)"
                                                style="width: 70px;">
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
                    <h6>$<?php echo number_format($totales['subtotal'] + ($totales['subtotal'] * $ivaConfig / 100), 2); ?></h6>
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

        <!-- Datos del Cliente -->
       <div class="card">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-person"></i> Datos del Cliente
                    <span class="help-icon">?
                        <span class="help-tooltip">Busque un cliente registrado o ingrese los datos manualmente. El nombre es obligatorio; los demás campos son opcionales.</span>
                    </span>
                </h5>
                
                <!-- Buscador de Cliente -->
                <div class="mb-3">
                    <label class="form-label">Buscar cliente existente
                        <span class="help-icon">?
                            <span class="help-tooltip">Escriba el nombre o documento de un cliente ya registrado para autocompletar sus datos.</span>
                        </span>
                    </label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="buscarCliente" placeholder="Nombre o documento...">
                        <button class="btn btn-outline-secondary" type="button" onclick="buscarClientes()">
                            <i class="bi bi-search"></i>
                        </button>
                    </div>
                    <div id="resultadosClientes" class="list-group mt-2" style="max-height: 200px; overflow-y: auto;"></div>
                </div>

                <form action="../controller/facturas.php?action=procesar" method="POST" id="formVenta">
                    <input type="hidden" name="tasa_bcv" value="<?php echo $tasaBCV; ?>">
                    <input type="hidden" name="porcentaje_iva" value="<?php echo $ivaConfig; ?>">
                    <input type="hidden" name="cliente_id" id="cliente_id" value="">
                    
                    <div class="mb-3">
                        <label class="form-label">Nombre *</label>
                        <input type="text" class="form-control" name="cliente_nombre" id="cliente_nombre" required>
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
                        <input type="email" class="form-control" name="cliente_email" id="cliente_email">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Dirección</label>
                        <textarea class="form-control" name="cliente_direccion" id="cliente_direccion" rows="2"></textarea>
                    </div>

                    <!-- Guardar cliente para futuras compras (solo visible si es cliente nuevo) -->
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
    // Búsqueda de productos
    $(document).ready(function() {
        // Cargar clientes al iniciar
        loadClientes();

        let searchTimeout;

        // Manejar cambio en selector de cliente
        $('#selectCliente').on('change', function() {
            let valor = $(this).val();

            if (valor === 'nuevo') {
                // Mostrar campos para nuevo cliente
                $('#clienteFields').slideDown();
                $('#cliente_nombre').attr('required', true);
                limpiarCamposCliente();
            } else if (valor && valor !== '') {
                // Cliente existente: ocultar campos
                $('#clienteFields').slideUp();
                $('#cliente_nombre').removeAttr('required');
            } else {
                // Sin selección
                $('#clienteFields').slideUp();
                $('#cliente_nombre').removeAttr('required');
                limpiarCamposCliente();
            }
        });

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

        // Búsqueda de clientes al escribir
        $('#buscarCliente').on('keyup', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(buscarClientes, 300);
        });
    });

    // Buscar clientes existentes
    function buscarClientes() {
        let query = $('#buscarCliente').val();
        
        $.get('../controller/clientes.php?action=buscar&q=' + encodeURIComponent(query), function(response) {
            let html = '';
            
            if (response.success && response.clientes.length > 0) {
                response.clientes.forEach(function(cliente) {
                    let tipoDoc = cliente.tipo_documento || 'V';
                    let doc = cliente.documento || 'S/D';
                    html += `
                        <a href="#" class="list-group-item list-group-item-action" onclick="seleccionarCliente(${cliente.id_cliente}, '${cliente.nombre.replace(/'/g, "\\'")}', '${tipoDoc}', '${doc}', '${(cliente.telefono || '').replace(/'/g, "\\'")}', '${(cliente.email || '').replace(/'/g, "\\'")}', '${(cliente.direccion || '').replace(/'/g, "\\'")}'); return false;">
                            <strong>${cliente.nombre}</strong><br>
                            <small class="text-muted">${tipoDoc}-${doc}</small>
                        </a>
                    `;
                });
            } else {
                html = '<div class="list-group-item text-muted text-center"><i class="bi bi-person-x"></i> No se encontraron clientes</div>';
            }
            
            $('#resultadosClientes').html(html);
        }).fail(function() {
            $('#resultadosClientes').html('<div class="list-group-item text-danger">Error al buscar clientes</div>');
        });
    }

    // Seleccionar cliente de la lista
    function seleccionarCliente(id, nombre, tipo, doc, tel, email, dir) {
        $('#cliente_id').val(id);
        $('#cliente_nombre').val(nombre);
        $('#tipo_documento').val(tipo);
        $('#cliente_documento').val(doc);
        $('#cliente_telefono').val(tel);
        $('#cliente_email').val(email);
        $('#cliente_direccion').val(dir);
        $('#resultadosClientes').html('');
        $('#buscarCliente').val('');
        $('#guardar_cliente').prop('checked', false);
        // Ocultar checkbox porque es cliente existente
        $('#divGuardarCliente').hide();
    }

    // Limpiar formulario cliente
    function limpiarFormularioCliente() {
        $('#cliente_id').val('');
        $('#cliente_nombre').val('');
        $('#tipo_documento').val('V');
        $('#cliente_documento').val('');
        $('#cliente_telefono').val('');
        $('#cliente_email').val('');
        $('#cliente_direccion').val('');
        // Mostrar checkbox porque es cliente nuevo
        $('#divGuardarCliente').show();
    }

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

    function loadClientes() {
        $.get('../controller/clientes.php?action=getAll', function(clientes) {
            let options = '<option value="">Seleccione un cliente...</option>';
            options += '<option value="nuevo">➕ Registrar nuevo cliente</option>';

            clientes.forEach(function(cliente) {
                options += `<option value="${cliente.id_cliente}">${cliente.nombre}${cliente.documento ? ' - ' + cliente.documento : ''}</option>`;
            });

            $('#selectCliente').html(options);
        });
    }

    function limpiarCamposCliente() {
        $('#cliente_nombre').val('');
        $('#cliente_documento').val('');
        $('#cliente_telefono').val('');
        $('#cliente_email').val('');
        $('#cliente_direccion').val('');
    }
</script>
<?php endif; ?>

<?php include __DIR__ . '/templates/footer.php'; ?>