<?php
require_once __DIR__ . '/../helpers/session_helper.php';
requireLogin();

$pageTitle = 'Gestión de Categorías';
$pageScript = 'categorias.js';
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
                <p class="small">Las categorías permiten agrupar y filtrar el inventario por tipo de repuesto.</p>
                <hr>
                <div class="d-flex justify-content-between mb-2">
                    <span>Total categorías:</span>
                    <strong id="totalCategorias">0</strong>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalCategoria" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalCategoriaTitle">Nueva Categoría</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="formCategoria" action="../controller/categories.php?action=add" method="POST">
                <?php echo csrfField(); ?>
                <div class="modal-body">
                    <input type="hidden" name="id_categoria" id="categoriaId">

                    <div class="mb-3">
                        <label class="form-label">Nombre *</label>
                        <input type="text" class="form-control" name="nombre_categoria" id="categoriaNombre" maxlength="255" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Descripción</label>
                        <textarea class="form-control" name="descripcion_categoria" id="categoriaDescripcion" maxlength="255" rows="3"></textarea>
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

<?php include __DIR__ . '/templates/footer.php'; ?>
