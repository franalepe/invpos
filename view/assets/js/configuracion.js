$(function () {
    $('#bcv_internet_enabled').on('change', function () {
        $('#manualRateSection').toggle(!this.checked);
    });

    $('#btnRefreshBcv').on('click', function () {
        confirmModal({
            title: 'Actualizar Tasa BCV',
            message: '¿Desea consultar y actualizar la tasa desde la API ahora?',
            confirmText: 'Actualizar',
            confirmClass: 'btn-gradient'
        }).then(function (confirmed) {
            if (confirmed) {
                postAction('../controller/bcv.php?action=refresh', {});
            }
        });
    });

    $.get('../controller/bcv.php?action=historial', function (response) {
        if (response && response.success && Array.isArray(response.historial) && response.historial.length > 0) {
            var html = '';
            response.historial.forEach(function (item) {
                var fecha = item.date ? new Date(item.date).toLocaleDateString('es-VE') : '-';
                var usd = (parseFloat(item.usd) || 0).toLocaleString('es-VE', { minimumFractionDigits: 2 });
                var eur = (parseFloat(item.eur) || 0).toLocaleString('es-VE', { minimumFractionDigits: 2 });
                html += '<tr>'
                    + '<td>' + escapeHtml(fecha) + '</td>'
                    + '<td>Bs. ' + escapeHtml(usd) + '</td>'
                    + '<td>Bs. ' + escapeHtml(eur) + '</td>'
                    + '</tr>';
            });
            $('#historialBody').html(html);
        } else {
            $('#historialBody').html('<tr><td colspan="3" class="text-center text-muted">Sin datos de historial</td></tr>');
        }
    }).fail(function () {
        $('#historialBody').html('<tr><td colspan="3" class="text-center text-danger">Error al cargar historial</td></tr>');
    });
});
