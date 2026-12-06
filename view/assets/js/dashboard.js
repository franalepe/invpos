$(function () {
    var root = document.getElementById('dashboardRoot');
    var stockMin = root ? (parseInt(root.getAttribute('data-stock-min'), 10) || 5) : 5;

    loadStats();
    loadRecentActivity();

    function loadStats() {
        $.get('../controller/items.php?type=getAll', function (data) {
            if (!Array.isArray(data)) return;
            $('#total-productos').text(data.length);

            var stockBajo = 0;
            data.forEach(function (item) {
                if (parseInt(item.STOCK, 10) <= stockMin) {
                    stockBajo++;
                }
            });
            $('#stock-bajo').text(stockBajo);
        });

        $.get('../controller/clientes.php?action=getAll', function (data) {
            if (Array.isArray(data)) {
                $('#total-clientes').text(data.length);
            } else if (data && Array.isArray(data.clientes)) {
                $('#total-clientes').text(data.clientes.length);
            }
        });

        $.get('../controller/facturas.php?action=listar', function (response) {
            if (response && response.success && Array.isArray(response.facturas)) {
                var now = new Date();
                var mesActual = now.getMonth();
                var anioActual = now.getFullYear();

                var facturasMes = 0;
                var totalVentas = 0;
                var facturasActivas = 0;

                response.facturas.forEach(function (f) {
                    var fecha = new Date(f.fecha_creacion);
                    if (fecha.getMonth() === mesActual && fecha.getFullYear() === anioActual) {
                        facturasMes++;
                        if (f.estado === 'activa') {
                            totalVentas += parseFloat(f.total) || 0;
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
        $.get('../controller/historial.php?action=getRecent&limit=10', function (response) {
            var tbody = $('#recent-activity tbody');

            if (response && response.success && response.historial && response.historial.length > 0) {
                var html = '';
                response.historial.forEach(function (item) {
                    var accion = '<span class="badge bg-secondary">Movimiento</span>';
                    var cantidad = '-';

                    if (item.stock_up) {
                        accion = '<span class="badge bg-success">Entrada</span>';
                        cantidad = '+' + parseInt(item.stock_up, 10);
                    } else if (item.stock_down) {
                        accion = '<span class="badge bg-danger">Salida</span>';
                        cantidad = '-' + parseInt(item.stock_down, 10);
                    }

                    var fecha = item.fecha ? new Date(item.fecha).toLocaleDateString('es-VE') : '-';

                    html += '<tr>'
                        + '<td>' + escapeHtml(fecha) + '</td>'
                        + '<td>' + escapeHtml(item.nombre_producto || 'Producto') + '</td>'
                        + '<td>' + accion + '</td>'
                        + '<td>' + escapeHtml(item.user_name || 'Sistema') + '</td>'
                        + '<td>' + escapeHtml(cantidad) + '</td>'
                        + '</tr>';
                });
                tbody.html(html);
            } else {
                tbody.html('<tr><td colspan="5" class="text-center text-muted"><i class="bi bi-inbox"></i> Sin actividad reciente</td></tr>');
            }
        }).fail(function () {
            $('#recent-activity tbody').html('<tr><td colspan="5" class="text-center text-muted"><i class="bi bi-inbox"></i> Sin actividad reciente</td></tr>');
        });
    }

    $('#modalHistorial').on('show.bs.modal', function () {
        loadHistorialModal();
    });

    function loadHistorialModal() {
        var tbody = $('#tableHistorialModal tbody');
        tbody.html('<tr><td colspan="5" class="text-center"><div class="spinner-border text-primary" role="status"></div></td></tr>');

        $.get('../controller/historial.php?action=getRecent&limit=200', function (response) {
            if (response && response.success && response.historial && response.historial.length > 0) {
                var html = '';
                response.historial.forEach(function (item) {
                    var date = item.fecha ? new Date(item.fecha).toLocaleString('es-VE') : '-';
                    var nota = escapeHtml(item.nota || 'Movimiento');
                    var actionHtml = '';
                    if (item.stock_up) {
                        actionHtml = '<span class="badge bg-success"><i class="bi bi-arrow-up-circle"></i> ' + nota + '</span>';
                    } else if (item.stock_down) {
                        actionHtml = '<span class="badge bg-danger"><i class="bi bi-arrow-down-circle"></i> ' + nota + '</span>';
                    } else {
                        actionHtml = '<span class="badge bg-primary">' + nota + '</span>';
                    }

                    var stockHtml = '';
                    if (item.stock_up) stockHtml = '<span class="text-success">+' + parseInt(item.stock_up, 10) + '</span>';
                    if (item.stock_down) stockHtml = '<span class="text-danger">-' + parseInt(item.stock_down, 10) + '</span>';

                    html += '<tr>'
                        + '<td><small>' + escapeHtml(date) + '</small></td>'
                        + '<td><strong>' + escapeHtml(item.nombre_producto || '-') + '</strong><br><small class="text-muted">Ref: ' + escapeHtml(item.referencia || '-') + '</small></td>'
                        + '<td>' + actionHtml + '</td>'
                        + '<td>' + escapeHtml(item.user_name || '-') + '</td>'
                        + '<td><strong>' + stockHtml + '</strong></td>'
                        + '</tr>';
                });
                tbody.html(html);
            } else {
                tbody.html('<tr><td colspan="5" class="text-center text-muted">No hay historial disponible</td></tr>');
            }
        });
    }

    $('#searchHistorialModal').on('keyup', function () {
        var query = $(this).val().toLowerCase();
        $('#tableHistorialModal tbody tr').each(function () {
            if ($(this).find('td').length === 1) return;
            var text = $(this).text().toLowerCase();
            $(this).toggle(text.indexOf(query) > -1);
        });
    });

    $('#btnClearHistorial').on('click', function () {
        confirmModal({
            title: 'Limpiar Historial',
            message: '¿Está seguro de limpiar todo el historial de inventario y ventas? Esta acción no se puede deshacer.',
            confirmText: 'Sí, limpiar',
            confirmClass: 'btn-danger'
        }).then(function (confirmed) {
            if (!confirmed) return;
            $.post('../controller/historial.php?action=clear', {}, function (response) {
                if (response && response.success) {
                    showFlashToast('Historial limpiado correctamente', 'success');
                    loadHistorialModal();
                    loadStats();
                    loadRecentActivity();
                } else {
                    showFlashToast((response && response.message) || 'Error al limpiar el historial', 'danger');
                }
            });
        });
    });
});
