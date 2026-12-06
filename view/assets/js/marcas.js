$(function () {
    loadMarcas();

    function loadMarcas() {
        $.get('../controller/brands.php?action=getAll', function (data) {
            var html = '';
            if (!Array.isArray(data) || data.length === 0) {
                html = '<tr><td colspan="4" class="text-center text-muted">No hay marcas registradas</td></tr>';
                $('#totalMarcas').text(0);
            } else {
                data.forEach(function (marca) {
                    var id = parseInt(marca.id_brand, 10);
                    var fecha = marca.date_added ? new Date(marca.date_added).toLocaleDateString('es-VE') : '-';
                    html += '<tr>'
                        + '<td><strong>' + escapeHtml(marca.name_brand) + '</strong></td>'
                        + '<td>' + escapeHtml(marca.description_brand || '-') + '</td>'
                        + '<td>' + escapeHtml(fecha) + '</td>'
                        + '<td>'
                        + '<div class="btn-group btn-group-sm">'
                        + '<button type="button" class="btn btn-outline-primary btn-edit-brand" data-id="' + id + '" title="Editar"><i class="bi bi-pencil"></i></button>'
                        + '<button type="button" class="btn btn-outline-danger btn-delete-brand" data-id="' + id + '" title="Eliminar"><i class="bi bi-trash"></i></button>'
                        + '</div>'
                        + '</td>'
                        + '</tr>';
                });
                $('#totalMarcas').text(data.length);
            }
            $('#tableMarcas tbody').html(html);
        });
    }

    $(document).on('click', '.btn-edit-brand', function () {
        var id = $(this).data('id');
        $.get('../controller/brands.php?action=getById&id=' + encodeURIComponent(id), function (data) {
            if (!data) return;
            $('#modalMarcaTitle').text('Editar Marca');
            $('#formMarca').attr('action', '../controller/brands.php?action=update');
            $('#marcaId').val(data.id_brand);
            $('#marcaNombre').val(data.name_brand);
            $('#marcaDescripcion').val(data.description_brand);
            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalMarca')).show();
        });
    });

    $(document).on('click', '.btn-delete-brand', function () {
        var id = $(this).data('id');
        confirmModal({
            title: 'Eliminar Marca',
            message: '¿Está seguro de eliminar esta marca?',
            confirmText: 'Eliminar',
            confirmClass: 'btn-danger'
        }).then(function (confirmed) {
            if (confirmed) {
                postAction('../controller/brands.php?action=delete', { id: id });
            }
        });
    });

    $('#modalMarca').on('hidden.bs.modal', function () {
        $('#formMarca')[0].reset();
        $('#marcaId').val('');
        $('#formMarca').attr('action', '../controller/brands.php?action=add');
        $('#modalMarcaTitle').text('Nueva Marca');
    });
});
