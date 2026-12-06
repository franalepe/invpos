$(function () {
    var currentNotaId = null;
    var isAdmin = document.body.getAttribute('data-is-admin') === '1';

    loadVentas();

    $('#btnBuscarVentas').on('click', loadVentas);

    function loadVentas() {
        var params = '?action=listar';
        if ($('#fechaDesde').val()) params += '&fecha_desde=' + encodeURIComponent($('#fechaDesde').val());
        if ($('#fechaHasta').val()) params += '&fecha_hasta=' + encodeURIComponent($('#fechaHasta').val());
        if ($('#filterEstado').val()) params += '&estado=' + encodeURIComponent($('#filterEstado').val());

        $.get('../controller/facturas.php' + params, function (response) {
            var html = '';
            if (!response || !Array.isArray(response.facturas) || response.facturas.length === 0) {
                html = '<tr><td colspan="7" class="text-center text-muted">No hay notas de venta registradas</td></tr>';
            } else {
                response.facturas.forEach(function (nota) {
                    var id = parseInt(nota.id_factura, 10);
                    var estadoBadge = nota.estado === 'activa'
                        ? '<span class="badge bg-success">Activa</span>'
                        : '<span class="badge bg-danger">Anulada</span>';

                    var totalUSD = parseFloat(nota.total) || 0;
                    var tasaHistorica = parseFloat(nota.tasa_bcv) || 0;
                    var totalBs = tasaHistorica > 0
                        ? 'Bs. ' + (totalUSD * tasaHistorica).toLocaleString('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
                        : '---';

                    var fecha = nota.fecha_creacion ? new Date(nota.fecha_creacion).toLocaleDateString('es-VE') : '-';

                    html += '<tr>'
                        + '<td><strong>NV-' + escapeHtml(nota.numero_factura) + '</strong></td>'
                        + '<td>' + escapeHtml(fecha) + '</td>'
                        + '<td>' + escapeHtml(nota.cliente_nombre) + '</td>'
                        + '<td>$' + totalUSD.toFixed(2) + '</td>'
                        + '<td class="text-success">' + escapeHtml(totalBs) + '</td>'
                        + '<td>' + estadoBadge + '</td>'
                        + '<td>'
                        + '<div class="btn-group btn-group-sm">'
                        + '<button type="button" class="btn btn-outline-primary btn-ver-nota" data-id="' + id + '" title="Ver"><i class="bi bi-eye"></i></button>';

                    if (nota.estado === 'activa' && isAdmin) {
                        html += '<button type="button" class="btn btn-outline-danger btn-anular-nota" data-id="' + id + '" title="Anular"><i class="bi bi-x-circle"></i></button>';
                    }

                    html += '</div></td></tr>';
                });
            }
            $('#tableVentas tbody').html(html);
        });
    }

    $(document).on('click', '.btn-ver-nota', function () {
        var id = $(this).data('id');
        currentNotaId = id;

        $.get('../controller/facturas.php?action=ver&id=' + encodeURIComponent(id), function (response) {
            if (!response || !response.success) return;
            var nota = response.factura;
            var detalles = response.detalles || [];

            var totalUSD = parseFloat(nota.total) || 0;
            var tasaHistorica = parseFloat(nota.tasa_bcv) || 0;
            var porcentajeIVA = parseFloat(nota.porcentaje_iva) || 0;
            var totalBs = tasaHistorica > 0
                ? 'Bs. ' + (totalUSD * tasaHistorica).toLocaleString('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
                : '---';

            var html = '<div class="text-center mb-4">'
                + '<h3>Nota de Venta #NV-' + escapeHtml(nota.numero_factura) + '</h3>'
                + '<p class="text-muted">' + escapeHtml(new Date(nota.fecha_creacion).toLocaleString('es-VE')) + '</p>'
                + '</div>'
                + '<div class="row mb-4">'
                + '<div class="col-md-6">'
                + '<h6>Cliente:</h6>'
                + '<p class="mb-1"><strong>' + escapeHtml(nota.cliente_nombre) + '</strong></p>'
                + (nota.cliente_documento ? '<p class="mb-1">Doc: ' + escapeHtml(nota.cliente_documento) + '</p>' : '')
                + (nota.cliente_telefono ? '<p class="mb-1">Tel: ' + escapeHtml(nota.cliente_telefono) + '</p>' : '')
                + '</div>'
                + '<div class="col-md-6 text-end">'
                + '<p>Estado: ' + (nota.estado === 'activa' ? '<span class="badge bg-success">Activa</span>' : '<span class="badge bg-danger">Anulada</span>') + '</p>'
                + (tasaHistorica > 0 ? '<p class="text-muted small">Tasa BCV histórica: ' + tasaHistorica.toLocaleString('es-VE', { minimumFractionDigits: 2 }) + ' Bs/$</p>' : '')
                + (porcentajeIVA > 0 ? '<p class="text-muted small">IVA: ' + porcentajeIVA + '%</p>' : '')
                + '</div>'
                + '</div>'
                + '<table class="table">'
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

            html += '</tbody>'
                + '<tfoot>'
                + '<tr><td colspan="3" class="text-end"><strong>Subtotal:</strong></td><td>$' + (parseFloat(nota.subtotal) || 0).toFixed(2) + '</td></tr>'
                + '<tr><td colspan="3" class="text-end"><strong>IVA (' + porcentajeIVA + '%):</strong></td><td>$' + (parseFloat(nota.impuestos) || 0).toFixed(2) + '</td></tr>'
                + '<tr class="table-primary"><td colspan="3" class="text-end"><h5>Total USD:</h5></td><td><h5>$' + totalUSD.toFixed(2) + '</h5></td></tr>'
                + '<tr class="table-success"><td colspan="3" class="text-end"><h5>Total Bs:</h5></td><td><h5>' + escapeHtml(totalBs) + '</h5></td></tr>'
                + '</tfoot></table>';

            if (nota.observaciones) {
                html += '<div class="mt-2 small text-muted"><strong>Observaciones:</strong> ' + escapeHtml(nota.observaciones) + '</div>';
            }

            $('#notaContent').html(html);
            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalVerNota')).show();
        });
    });

    $(document).on('click', '.btn-anular-nota', function () {
        var id = $(this).data('id');
        confirmModal({
            title: 'Anular Nota de Venta',
            message: 'Esta operación marcará la nota como anulada y devolverá las unidades al inventario.',
            confirmText: 'Anular Nota',
            confirmClass: 'btn-danger',
            inputLabel: 'Motivo de anulación *',
            inputPlaceholder: 'Ej: Devolución de mercancía o error en carga',
            inputRequired: true
        }).then(function (motivo) {
            if (!motivo) return;
            postAction('../controller/facturas.php?action=anular', {
                factura_id: id,
                motivo: motivo
            });
        });
    });

    $('#btnPrintNota').on('click', function () {
        if (currentNotaId) {
            window.open('imprimir_nota.php?id=' + encodeURIComponent(currentNotaId), '_blank');
        }
    });
});
