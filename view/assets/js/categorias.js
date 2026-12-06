$(function () {
    loadCategorias();

    function loadCategorias() {
        $.get('../controller/categories.php?action=getAll', function (data) {
            var html = '';
            if (!Array.isArray(data) || data.length === 0) {
                html = '<tr><td colspan="4" class="text-center text-muted">No hay categorías registradas</td></tr>';
                $('#totalCategorias').text(0);
            } else {
                data.forEach(function (cat) {
                    var id = parseInt(cat.id_categoria, 10);
                    var fecha = cat.date_added ? new Date(cat.date_added).toLocaleDateString('es-VE') : '-';
                    html += '<tr>'
                        + '<td><strong>' + escapeHtml(cat.nombre_categoria) + '</strong></td>'
                        + '<td>' + escapeHtml(cat.descripcion_categoria || '-') + '</td>'
                        + '<td>' + escapeHtml(fecha) + '</td>'
                        + '<td>'
                        + '<div class="btn-group btn-group-sm">'
                        + '<button type="button" class="btn btn-outline-primary btn-edit-cat" data-id="' + id + '" title="Editar"><i class="bi bi-pencil"></i></button>'
                        + '<button type="button" class="btn btn-outline-danger btn-delete-cat" data-id="' + id + '" title="Eliminar"><i class="bi bi-trash"></i></button>'
                        + '</div>'
                        + '</td>'
                        + '</tr>';
                });
                $('#totalCategorias').text(data.length);
            }
            $('#tableCategorias tbody').html(html);
        });
    }

    $(document).on('click', '.btn-edit-cat', function () {
        var id = $(this).data('id');
        $.get('../controller/categories.php?action=getById&id=' + encodeURIComponent(id), function (data) {
            if (!data) return;
            $('#modalCategoriaTitle').text('Editar Categoría');
            $('#formCategoria').attr('action', '../controller/categories.php?action=update');
            $('#categoriaId').val(data.id_categoria);
            $('#categoriaNombre').val(data.nombre_categoria);
            $('#categoriaDescripcion').val(data.descripcion_categoria);
            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalCategoria')).show();
        });
    });

    $(document).on('click', '.btn-delete-cat', function () {
        var id = $(this).data('id');
        confirmModal({
            title: 'Eliminar Categoría',
            message: '¿Está seguro de eliminar esta categoría?',
            confirmText: 'Eliminar',
            confirmClass: 'btn-danger'
        }).then(function (confirmed) {
            if (confirmed) {
                postAction('../controller/categories.php?action=delete', { id: id });
            }
        });
    });

    $('#modalCategoria').on('hidden.bs.modal', function () {
        $('#formCategoria')[0].reset();
        $('#categoriaId').val('');
        $('#formCategoria').attr('action', '../controller/categories.php?action=add');
        $('#modalCategoriaTitle').text('Nueva Categoría');
    });
});
