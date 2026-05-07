<?php
require_once __DIR__ . '/../helpers/session_helper.php';
requireLogin();

$pageTitle = 'Gestión de Marcas';
include __DIR__ . '/templates/header.php';
?>

<div class="page-header d-flex justify-content-between align-items-center">
    <div>
        <h1><i class="bi bi-award"></i> Marcas</h1>
        <p class="text-muted">Gestión de marcas de productos</p>
    </div>
    <button class="btn btn-gradient" data-bs-toggle="modal" data-bs-target="#modalMarca">
        <i class="bi bi-plus-circle"></i> Nueva Marca
    </button>
</div>

<?php flash('brand'); ?>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover" id="tableMarcas">
                        <thead>
                            <tr>
                                <th>Nombre</th>
                                <th>Descripción</th>
                                <th>Fecha Creación</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td colspan="4" class="text-center">
                                    <div class="spinner-border text-primary" role="status">
                                        <span class="visually-hidden">Cargando...</span>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-info-circle"></i> Información</h5>
                <p class="small">Las marcas te ayudan a identificar y categorizar tus productos por fabricante.</p>
                <hr>
                <div class="d-flex justify-content-between mb-2">
                    <span>Total marcas:</span>
                    <strong id="totalMarcas">0</strong>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Marca -->
<div class="modal fade" id="modalMarca" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalMarcaTitle">Nueva Marca</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="formMarca" action="../controller/brands.php?action=add" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="id_brand" id="marcaId">

                    <div class="mb-3">
                        <label class="form-label">Nombre *</label>
                        <input type="text" class="form-control" name="name_brand" id="marcaNombre" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Descripción</label>
                        <textarea class="form-control" name="description_brand" id="marcaDescripcion" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-gradient">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        loadMarcas();
    });

    function loadMarcas() {
        $.get('../controller/brands.php?action=getAll', function(data) {
            var html = '';
            if (data.length === 0) {
                html = '<tr><td colspan="4" class="text-center text-muted">No hay marcas registradas</td></tr>';
            } else {
                data.forEach(function(marca) {
                    html += '<tr>' +
                        '<td><strong>' + marca.name_brand + '</strong></td>' +
                        '<td>' + (marca.description_brand || '-') + '</td>' +
                        '<td>' + new Date(marca.date_added).toLocaleDateString() + '</td>' +
                        '<td>' +
                            '<div class="btn-group btn-group-sm">' +
                                '<button class="btn btn-outline-primary" onclick="editMarca(' + marca.id_brand + ')" title="Editar">' +
                                    '<i class="bi bi-pencil"></i>' +
                                '</button>' +
                                '<button class="btn btn-outline-danger" onclick="deleteMarca(' + marca.id_brand + ')" title="Eliminar">' +
                                    '<i class="bi bi-trash"></i>' +
                                '</button>' +
                            '</div>' +
                        '</td>' +
                    '</tr>';
                });
            }
            $('#tableMarcas tbody').html(html);
            $('#totalMarcas').text(data.length);
        }).fail(function(jqXHR, textStatus, errorThrown) {
            var errorMsg = 'Error al cargar marcas.';
            if (jqXHR.responseJSON && jqXHR.responseJSON.error) {
                errorMsg = jqXHR.responseJSON.error;
            } else if (jqXHR.responseText) {
                errorMsg = jqXHR.responseText;
            }
            $('#tableMarcas tbody').html('<tr><td colspan="4" class="text-center text-danger">Error: ' + errorMsg + '</td></tr>');
        });
    }

    window.editMarca = function(id) {
        $.get('../controller/brands.php?action=getById&id=' + id, function(data) {
            $('#modalMarcaTitle').text('Editar Marca');
            $('#formMarca').attr('action', '../controller/brands.php?action=update');
            $('#marcaId').val(data.id_brand);
            $('#marcaNombre').val(data.name_brand);
            $('#marcaDescripcion').val(data.description_brand);
            new bootstrap.Modal(document.getElementById('modalMarca')).show();
        });
    };

    window.deleteMarca = function(id) {
        if (confirm('¿Está seguro de eliminar esta marca? Los productos asociados quedarán sin marca.')) {
            window.location.href = '../controller/brands.php?action=delete&id=' + id;
        }
    };

    $('#modalMarca').on('hidden.bs.modal', function() {
        $('#formMarca')[0].reset();
        $('#formMarca').attr('action', '../controller/brands.php?action=add');
        $('#modalMarcaTitle').text('Nueva Marca');
    });
</script>

<?php include __DIR__ . '/templates/footer.php'; ?>