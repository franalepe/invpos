$(function () {
    var root = document.getElementById('nuevaVentaRoot');
    var notaId = root ? parseInt(root.getAttribute('data-nota-id'), 10) : 0;
    var tasaFallback = root ? (parseFloat(root.getAttribute('data-tasa-bcv')) || 0) : 0;

    if (notaId > 0) {
        $.get('../controller/facturas.php?action=imprimir&id=' + encodeURIComponent(notaId), function (response) {
            if (response && response.success) {
                var nota = response.factura;
                var detalles = response.detalles || [];
                var empresa = response.empresa || {};

                var tasa = parseFloat(nota.tasa_bcv) || tasaFallback;
                var totalUSD = parseFloat(nota.total) || 0;
                var totalBs = tasa > 0 ? totalUSD * tasa : 0;

                var html = '<div class="row">'
                    + '<div class="col-md-6">'
                    + '<h4>' + escapeHtml(empresa.nombre || '') + '</h4>'
                    + '<p class="text-muted small">' + escapeHtml(empresa.direccion || '') + '<br>Tel: ' + escapeHtml(empresa.telefono || '') + '</p>'
                    + '</div>'
                    + '<div class="col-md-6 text-end">'
                    + '<h5 style="color: #ff8c00;">NOTA DE VENTA #NV-' + escapeHtml(nota.numero_factura) + '</h5>'
                    + '<p>' + escapeHtml(new Date(nota.fecha_creacion).toLocaleString('es-VE')) + '</p>'
                    + '</div>'
                    + '</div>'
                    + '<hr>'
                    + '<p><strong>Cliente:</strong> ' + escapeHtml(nota.cliente_nombre)
                    + (nota.cliente_documento ? ' (' + escapeHtml(nota.cliente_documento) + ')' : '') + '</p>'
                    + '<table class="table table-sm">'
                    + '<thead><tr><th>Producto</th><th>Precio</th><th>Cant.</th><th>Subtotal</th></tr></thead>'
                    + '<tbody>';

                detalles.forEach(function (det) {
                    html += '<tr>'
                        + '<td>' + escapeHtml(det.nombre_producto) + '</td>'
                        + '<td>$' + (parseFloat(det.precio_unitario) || 0).toFixed(2) + '</td>'
                        + '<td>' + parseInt(det.cantidad, 10) + '</td>'
                        + '<td>$' + (parseFloat(det.subtotal) || 0).toFixed(2) + '</td>'
                        + '</tr>';
                });

                html += '</tbody></table>'
                    + '<div class="row">'
                    + '<div class="col-md-6"></div>'
                    + '<div class="col-md-6">'
                    + '<table class="table table-sm">'
                    + '<tr><td class="text-end">Total USD:</td><td><strong>$' + totalUSD.toFixed(2) + '</strong></td></tr>'
                    + (tasa > 0 ? '<tr class="table-success"><td class="text-end">Total Bs:</td><td><strong>Bs. ' + totalBs.toLocaleString('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '</strong></td></tr>' : '')
                    + '</table>'
                    + '</div>'
                    + '</div>';

                $('#notaPreviewContent').html(html);
            } else {
                $('#notaPreviewContent').html('<div class="alert alert-danger">No se pudo cargar la vista previa.</div>');
            }
        });
        return;
    }

    var productTimeout = null;
    var clientTimeout = null;
    var clientesCache = {};

    $('#searchProductSale').on('keyup', function () {
        clearTimeout(productTimeout);
        var query = $(this).val().trim();

        if (query.length < 2) {
            $('#searchResults').html('');
            return;
        }

        productTimeout = setTimeout(function () {
            $.get('../controller/items.php?type=getAll', function (data) {
                if (!Array.isArray(data)) return;
                var lower = query.toLowerCase();
                var results = data.filter(function (item) {
                    return (item.NAME && item.NAME.toLowerCase().indexOf(lower) > -1)
                        || (item.CODE && item.CODE.toLowerCase().indexOf(lower) > -1);
                });

                if (results.length === 0) {
                    $('#searchResults').html('<div class="text-muted small">Sin coincidencias</div>');
                    return;
                }

                var html = '<div class="list-group">';
                results.slice(0, 5).forEach(function (item) {
                    var id = parseInt(item.ID, 10);
                    html += '<a href="#" class="list-group-item list-group-item-action btn-add-to-cart" data-id="' + id + '">'
                        + '<div class="d-flex justify-content-between align-items-center">'
                        + '<div>'
                        + '<strong>' + escapeHtml(item.NAME) + '</strong><br>'
                        + '<small class="text-muted">Código: ' + escapeHtml(item.CODE) + ' | Stock: ' + parseInt(item.STOCK, 10) + '</small>'
                        + '</div>'
                        + '<span class="badge bg-primary">$' + (parseFloat(item.PRICE) || 0).toFixed(2) + '</span>'
                        + '</div>'
                        + '</a>';
                });
                html += '</div>';
                $('#searchResults').html(html);
            });
        }, 250);
    });

    function buscarClientes() {
        var query = $('#buscarCliente').val().trim();
        if (query === '') {
            $('#resultadosClientes').html('');
            return;
        }

        $.get('../controller/clientes.php?action=buscar&q=' + encodeURIComponent(query), function (response) {
            var html = '';
            clientesCache = {};

            if (response && response.success && Array.isArray(response.clientes) && response.clientes.length > 0) {
                response.clientes.forEach(function (cliente) {
                    var id = parseInt(cliente.id_cliente, 10);
                    clientesCache[id] = cliente;
                    var tipoDoc = cliente.tipo_documento || 'V';
                    var doc = cliente.documento || 'S/D';

                    html += '<a href="#" class="list-group-item list-group-item-action btn-select-cliente" data-id="' + id + '">'
                        + '<strong>' + escapeHtml(cliente.nombre) + '</strong><br>'
                        + '<small class="text-muted">' + escapeHtml(tipoDoc + '-' + doc) + '</small>'
                        + '</a>';
                });
            } else {
                html = '<div class="list-group-item text-muted text-center"><i class="bi bi-person-x"></i> No se encontraron clientes</div>';
            }

            $('#resultadosClientes').html(html);
        }).fail(function () {
            $('#resultadosClientes').html('<div class="list-group-item text-danger">Error al buscar clientes</div>');
        });
    }

    $('#buscarCliente').on('keyup', function () {
        clearTimeout(clientTimeout);
        clientTimeout = setTimeout(buscarClientes, 300);
    });

    $('#btnBuscarCliente').on('click', buscarClientes);

    $(document).on('click', '.btn-select-cliente', function (e) {
        e.preventDefault();
        var id = $(this).data('id');
        var cliente = clientesCache[id];
        if (!cliente) return;

        $('#cliente_id').val(cliente.id_cliente);
        $('#cliente_nombre').val(cliente.nombre || '');
        $('#tipo_documento').val(cliente.tipo_documento || 'V');
        $('#cliente_documento').val(cliente.documento || '');
        $('#cliente_telefono').val(cliente.telefono || '');
        $('#cliente_email').val(cliente.email || '');
        $('#cliente_direccion').val(cliente.direccion || '');
        $('#resultadosClientes').html('');
        $('#buscarCliente').val('');
        $('#guardar_cliente').prop('checked', false);
        $('#divGuardarCliente').hide();
    });

    $('#cliente_nombre, #cliente_documento').on('input', function () {
        if ($('#cliente_id').val() !== '') {
            $('#cliente_id').val('');
            $('#divGuardarCliente').show();
        }
    });

    $(document).on('click', '.btn-add-to-cart', function (e) {
        e.preventDefault();
        var productId = $(this).data('id');
        $.post('../controller/carrito.php?action=agregar', {
            producto_id: productId,
            cantidad: 1
        }, function (response) {
            if (response && response.success) {
                location.reload();
            } else {
                showFlashToast((response && response.message) || 'No se pudo agregar al carrito', 'warning');
            }
        });
    });

    $(document).on('change', '.cart-qty-input', function () {
        var productId = $(this).data('id');
        var quantity = parseInt($(this).val(), 10);
        $.post('../controller/carrito.php?action=actualizar', {
            producto_id: productId,
            cantidad: quantity
        }, function (response) {
            if (response && response.success) {
                location.reload();
            } else {
                showFlashToast((response && response.message) || 'Stock insuficiente', 'warning');
                setTimeout(function () { location.reload(); }, 900);
            }
        });
    });

    $(document).on('click', '.btn-remove-cart', function () {
        var productId = $(this).data('id');
        confirmModal({
            title: 'Quitar Producto',
            message: '¿Desea eliminar este producto del carrito?',
            confirmText: 'Eliminar',
            confirmClass: 'btn-danger'
        }).then(function (confirmed) {
            if (!confirmed) return;
            $.post('../controller/carrito.php?action=eliminar', {
                producto_id: productId
            }, function () {
                location.reload();
            });
        });
    });

    $('#btnClearCart').on('click', function () {
        confirmModal({
            title: 'Limpiar Carrito',
            message: '¿Está seguro de vaciar todo el carrito de venta?',
            confirmText: 'Vaciar carrito',
            confirmClass: 'btn-danger'
        }).then(function (confirmed) {
            if (!confirmed) return;
            $.post('../controller/carrito.php?action=limpiar', {}, function () {
                location.reload();
            });
        });
    });
});
