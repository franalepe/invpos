$(function () {
    loadClientes();

    $('#searchCliente').on('keyup', function () {
        var query = $(this).val().toLowerCase();
        $('#tableClientes tbody tr').each(function () {
            if ($(this).find('td').length === 1) return;
            var text = $(this).text().toLowerCase();
            $(this).toggle(text.indexOf(query) > -1);
        });
    });

    function loadClientes() {
        $.get('../controller/clientes.php?action=getAll', function (data) {
            var html = '';
            if (!Array.isArray(data) || data.length === 0) {
                html = '<tr><td colspan="6" class="text-center text-muted">No hay clientes registrados</td></tr>';
            } else {
                data.forEach(function (cliente) {
                    var id = parseInt(cliente.id_cliente, 10);
                    var docDisplay = '-';
                    if (cliente.tipo_documento === 'SC' && !cliente.documento) {
                        docDisplay = 'SC';
                    } else if (cliente.documento) {
                        docDisplay = (cliente.tipo_documento ? cliente.tipo_documento + '-' : '') + cliente.documento;
                    }

                    html += '<tr>'
                        + '<td><strong>' + escapeHtml(cliente.nombre) + '</strong></td>'
                        + '<td>' + escapeHtml(docDisplay) + '</td>'
                        + '<td>' + escapeHtml(cliente.telefono || '-') + '</td>'
                        + '<td>' + escapeHtml(cliente.email || '-') + '</td>'
                        + '<td>' + escapeHtml(cliente.direccion || '-') + '</td>'
                        + '<td>'
                        + '<div class="btn-group btn-group-sm">'
                        + '<button type="button" class="btn btn-outline-primary btn-edit-cliente" data-id="' + id + '" title="Editar"><i class="bi bi-pencil"></i></button>'
                        + '<button type="button" class="btn btn-outline-danger btn-delete-cliente" data-id="' + id + '" title="Eliminar"><i class="bi bi-trash"></i></button>'
                        + '</div>'
                        + '</td>'
                        + '</tr>';
                });
            }
            $('#tableClientes tbody').html(html);
        });
    }

    $(document).on('click', '.btn-edit-cliente', function () {
        var id = $(this).data('id');
        $.get('../controller/clientes.php?action=getById&id=' + encodeURIComponent(id), function (data) {
            if (!data) return;
            $('#modalClienteTitle').text('Editar Cliente');
            $('#formCliente').attr('action', '../controller/clientes.php?action=update');
            $('#clienteId').val(data.id_cliente);
            $('#clienteNombre').val(data.nombre);
            $('#clienteTipoDoc').val(data.tipo_documento || 'V');
            $('#clienteDocumento').val(data.documento);
            $('#clienteTelefono').val(data.telefono);
            $('#clienteEmail').val(data.email);
            $('#clienteDireccion').val(data.direccion);
            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalCliente')).show();
        });
    });

    $(document).on('click', '.btn-delete-cliente', function () {
        var id = $(this).data('id');
        confirmModal({
            title: 'Eliminar Cliente',
            message: '¿Está seguro de eliminar este cliente?',
            confirmText: 'Eliminar',
            confirmClass: 'btn-danger'
        }).then(function (confirmed) {
            if (confirmed) {
                postAction('../controller/clientes.php?action=delete', { id: id });
            }
        });
    });

    $('#modalCliente').on('hidden.bs.modal', function () {
        $('#formCliente')[0].reset();
        $('#clienteId').val('');
        $('#clienteTipoDoc').val('V');
        $('#formCliente').attr('action', '../controller/clientes.php?action=add');
        $('#modalClienteTitle').text('Nuevo Cliente');
    });
});
