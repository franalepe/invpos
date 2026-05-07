<?php
require_once __DIR__ . '/../helpers/session_helper.php';
requireLogin();

$pageTitle = 'Gestión de Categorías';
include __DIR__ . '/templates/header.php';
?>

<div class="page-header d-flex justify-content-between align-items-center">
    <div>
        <h1><i class="bi bi-tags"></i> Categorías</h1>
        <p class="text-muted">Gestión de categorías de productos</p>
    </div>
    <button class="btn btn-gradient" data-bs-toggle="modal" data-bs-target="#modalCategoria">
        <i class="bi bi-plus-circle"></i> Nueva Categoría
    </button>
</div>

<?php flash('category'); ?>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover" id="tableCategorias">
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
                <p class="small">Las categorías te permiten organizar tus productos de manera eficiente.</p>
                <hr>
                <div class="d-flex justify-content-between mb-2">
                    <span>Total categorías:</span>
                    <strong id="totalCategorias">0</strong>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Categoría -->
<div class="modal fade" id="modalCategoria" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalCategoriaTitle">Nueva Categoría</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="formCategoria" action="../controller/categories.php?action=add" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="id_categoria" id="categoriaId">

                    <div class="mb-3">
                        <label class="form-label">Nombre *</label>
                        <input type="text" class="form-control" name="nombre_categoria" id="categoriaNombre" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Descripción</label>
                        <textarea class="form-control" name="descripcion_categoria" id="categoriaDescripcion" rows="3"></textarea>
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
        loadCategorias();
    });

    function loadCategorias() {
        $.get('../controller/categories.php?action=getAll', function(data) {
            var html = '';
            if (data.length === 0) {
                html = '<tr><td colspan="4" class="text-center text-muted">No hay categorías registradas</td></tr>';
            } else {
                data.forEach(function(cat) {
                    html += '<tr>' +
                        '<td><strong>' + cat.nombre_categoria + '</strong></td>' +
                        '<td>' + (cat.descripcion_categoria || '-') + '</td>' +
                        '<td>' + new Date(cat.date_added).toLocaleDateString() + '</td>' +
                        '<td>' +
                            '<div class="btn-group btn-group-sm">' +
                                '<button class="btn btn-outline-primary" onclick="editCategoria(' + cat.id_categoria + ')" title="Editar">' +
                                    '<i class="bi bi-pencil"></i>' +
                                '</button>' +
                                '<button class="btn btn-outline-danger" onclick="deleteCategoria(' + cat.id_categoria + ')" title="Eliminar">' +
                                    '<i class="bi bi-trash"></i>' +
                                '</button>' +
                            '</div>' +
                        '</td>' +
                    '</tr>';
                });
            }
            $('#tableCategorias tbody').html(html);
            $('#totalCategorias').text(data.length);
        }).fail(function(jqXHR, textStatus, errorThrown) {
            var errorMsg = 'Error al cargar categorías.';
            if (jqXHR.responseJSON && jqXHR.responseJSON.error) {
                errorMsg = jqXHR.responseJSON.error;
            } else if (jqXHR.responseText) {
                errorMsg = jqXHR.responseText;
            }
            $('#tableCategorias tbody').html('<tr><td colspan="4" class="text-center text-danger">Error: ' + errorMsg + '</td></tr>');
        });
    }

    window.editCategoria = function(id) {
        $.get('../controller/categories.php?action=getById&id=' + id, function(data) {
            $('#modalCategoriaTitle').text('Editar Categoría');
            $('#formCategoria').attr('action', '../controller/categories.php?action=update');
            $('#categoriaId').val(data.id_categoria);
            $('#categoriaNombre').val(data.nombre_categoria);
            $('#categoriaDescripcion').val(data.descripcion_categoria);
            new bootstrap.Modal(document.getElementById('modalCategoria')).show();
        });
    };

    window.deleteCategoria = function(id) {
        if (confirm('¿Está seguro de eliminar esta categoría? Los productos asociados quedarán sin categoría.')) {
            window.location.href = '../controller/categories.php?action=delete&id=' + id;
        }
    };

    $('#modalCategoria').on('hidden.bs.modal', function() {
        $('#formCategoria')[0].reset();
        $('#formCategoria').attr('action', '../controller/categories.php?action=add');
        $('#modalCategoriaTitle').text('Nueva Categoría');
    });
</script>

<?php include __DIR__ . '/templates/footer.php'; ?>