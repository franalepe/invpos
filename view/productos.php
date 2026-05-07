<?php
require_once __DIR__ . '/../helpers/session_helper.php';
requireLogin();

$pageTitle = 'Gestión de Productos';
include __DIR__ . '/templates/header.php';
?>

<div class="page-header d-flex justify-content-between align-items-center">
    <div>
        <h1><i class="bi bi-box-seam"></i> Productos</h1>
        <p class="text-muted">Gestión de inventario</p>
    </div>
    <button class="btn btn-gradient" data-bs-toggle="modal" data-bs-target="#modalProducto">
        <i class="bi bi-plus-circle"></i> Nuevo Producto
    </button>
</div>

<?php flash('add_item');
flash('edit_item');
flash('delete_item');
flash('stock_message'); ?>

<div class="card">
    <div class="card-body">
        <div class="row mb-3">
            <div class="col-md-6">
                <input type="text" class="form-control" id="searchProduct" placeholder="Buscar producto...">
            </div>
            <div class="col-md-3">
                <select class="form-select" id="filterCategory">
                    <option value="">Todas las categorías</option>
                </select>
            </div>
            <div class="col-md-3">
                <select class="form-select" id="filterBrand">
                    <option value="">Todas las marcas</option>
                </select>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover" id="tableProductos">
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Nombre</th>
                        <th>Marca</th>
                        <th>Categoría</th>
                        <th>Precio</th>
                        <th>Stock</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td colspan="7" class="text-center">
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

<!-- Modal Producto -->
<div class="modal fade" id="modalProducto" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalProductoTitle">Nuevo Producto</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="formProducto" action="../controller/items.php" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="type" id="formType" value="addItem">
                    <input type="hidden" name="id" id="productId">

                    <div class="mb-3">
                        <label class="form-label">Código</label>
                        <input type="text" class="form-control" name="code" id="productCode" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Nombre</label>
                        <input type="text" class="form-control" name="name" id="productName" required>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Marca</label>
                            <select class="form-select" name="brand" id="productBrand" required>
                                <option value="">Seleccionar...</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Categoría</label>
                            <select class="form-select" name="category" id="productCategory" required>
                                <option value="">Seleccionar...</option>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Precio</label>
                            <input type="number" step="0.01" class="form-control" name="price" id="productPrice" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Stock Inicial</label>
                            <input type="number" class="form-control" name="stock" id="productStock" required>
                        </div>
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

<!-- Modal Stock -->
<div class="modal fade" id="modalStock" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalStockTitle">Ajustar Stock</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="formStock" action="../controller/items.php" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="type" id="stockType">
                    <input type="hidden" name="id" id="stockProductId">

                    <div class="mb-3">
                        <label class="form-label">Cantidad</label>
                        <input type="number" class="form-control" name="quantity" id="stockQuantity" required min="1">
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
        loadProducts();
        loadCategories();
        loadBrands();

        function loadProducts() {
            $.get('../controller/items.php?type=getAll', function(data) {
                var html = '';
                if (data.length === 0) {
                    html = '<tr><td colspan="7" class="text-center text-muted">No hay productos registrados</td></tr>';
                } else {
                    data.forEach(function(item) {
                        var stockClass = item.STOCK < 10 ? 'text-danger' : (item.STOCK < 20 ? 'text-warning' : 'text-success');
                        html += '<tr data-category="' + item.CATEGORY + '" data-brand="' + item.BRAND + '">' +
                            '<td>' + item.CODE + '</td>' +
                            '<td>' + item.NAME + '</td>' +
                            '<td>' + item.name_brand + '</td>' +
                            '<td>' + item.category_name + '</td>' +
                            '<td>$' + parseFloat(item.PRICE).toFixed(2) + '</td>' +
                            '<td class="' + stockClass + '"><strong>' + item.STOCK + '</strong></td>' +
                            '<td>' +
                                '<div class="btn-group btn-group-sm">' +
                                    '<button class="btn btn-outline-primary" onclick="editProduct(' + item.ID + ')" title="Editar">' +
                                        '<i class="bi bi-pencil"></i>' +
                                    '</button>' +
                                    '<button class="btn btn-outline-success" onclick="adjustStock(' + item.ID + ', \'increase\')" title="Aumentar stock">' +
                                        '<i class="bi bi-plus"></i>' +
                                    '</button>' +
                                    '<button class="btn btn-outline-warning" onclick="adjustStock(' + item.ID + ', \'decrease\')" title="Disminuir stock">' +
                                        '<i class="bi bi-dash"></i>' +
                                    '</button>' +
                                    '<button class="btn btn-outline-danger" onclick="deleteProduct(' + item.ID + ')" title="Eliminar">' +
                                        '<i class="bi bi-trash"></i>' +
                                    '</button>' +
                                '</div>' +
                            '</td>' +
                        '</tr>';
                    });
                }
                $('#tableProductos tbody').html(html);
                filterTable(); // Aplicar filtros actuales si los hay
            });
        }

        // Eventos para filtros
        $('#searchProduct').on('keyup', filterTable);
        $('#filterCategory, #filterBrand').on('change', filterTable);

        function filterTable() {
            var search = $('#searchProduct').val().toLowerCase();
            var category = $('#filterCategory').val();
            var brand = $('#filterBrand').val();

            $('#tableProductos tbody tr').each(function() {
                if ($(this).find('td').length === 1) return; // Ignorar fila de "No hay productos"
                
                var text = $(this).text().toLowerCase();
                var itemCategory = $(this).data('category') ? $(this).data('category').toString() : '';
                var itemBrand = $(this).data('brand') ? $(this).data('brand').toString() : '';

                var matchSearch = search === '' || text.indexOf(search) > -1;
                var matchCategory = category === '' || itemCategory === category;
                var matchBrand = brand === '' || itemBrand === brand;

                $(this).toggle(matchSearch && matchCategory && matchBrand);
            });
        }

        function loadCategories() {
            $.get('../controller/categories.php?action=getAll', function(data) {
                var options = '<option value="">Seleccionar...</option>';
                var filterOptions = '<option value="">Todas las categorías</option>';
                data.forEach(function(cat) {
                    options += '<option value="' + cat.id_categoria + '">' + cat.nombre_categoria + '</option>';
                    filterOptions += '<option value="' + cat.id_categoria + '">' + cat.nombre_categoria + '</option>';
                });
                $('#productCategory').html(options);
                $('#filterCategory').html(filterOptions);
            });
        }

        function loadBrands() {
            $.get('../controller/brands.php?action=getAll', function(data) {
                var options = '<option value="">Seleccionar...</option>';
                var filterOptions = '<option value="">Todas las marcas</option>';
                data.forEach(function(brand) {
                    options += '<option value="' + brand.id_brand + '">' + brand.name_brand + '</option>';
                    filterOptions += '<option value="' + brand.id_brand + '">' + brand.name_brand + '</option>';
                });
                $('#productBrand').html(options);
                $('#filterBrand').html(filterOptions);
            });
        }

        window.editProduct = function(id) {
            $.get('../controller/items.php?type=getById&id=' + id, function(data) {
                $('#modalProductoTitle').text('Editar Producto');
                $('#formType').val('editItem');
                $('#productId').val(data.ID);
                $('#productCode').val(data.CODE);
                $('#productName').val(data.NAME);
                $('#productBrand').val(data.BRAND);
                $('#productCategory').val(data.CATEGORY);
                $('#productPrice').val(data.PRICE);
                $('#productStock').val(data.STOCK).prop('readonly', true);
                new bootstrap.Modal(document.getElementById('modalProducto')).show();
            });
        };

        window.adjustStock = function(id, type) {
            $('#stockProductId').val(id);
            $('#stockType').val(type === 'increase' ? 'increaseStock' : 'decreaseStock');
            $('#modalStockTitle').text(type === 'increase' ? 'Aumentar Stock' : 'Disminuir Stock');
            new bootstrap.Modal(document.getElementById('modalStock')).show();
        };

        window.deleteProduct = function(id) {
            if (confirm('¿Está seguro de eliminar este producto?')) {
                window.location.href = '../controller/items.php?type=delete&id=' + id;
            }
        };

        $('#modalProducto').on('hidden.bs.modal', function() {
            $('#formProducto')[0].reset();
            $('#formType').val('addItem');
            $('#modalProductoTitle').text('Nuevo Producto');
            $('#productStock').prop('readonly', false);
        });
    });
</script>

<?php include __DIR__ . '/templates/footer.php'; ?>