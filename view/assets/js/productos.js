$(function () {
    var root = document.getElementById('productosRoot');
    var stockMin = root ? (parseInt(root.getAttribute('data-stock-min'), 10) || 5) : 5;

    loadProducts();
    loadCategories();
    loadBrands();

    function loadProducts() {
        $.get('../controller/items.php?type=getAll', function (data) {
            var html = '';
            if (!Array.isArray(data) || data.length === 0) {
                html = '<tr><td colspan="7" class="text-center text-muted">No hay productos registrados</td></tr>';
            } else {
                data.forEach(function (item) {
                    var stock = parseInt(item.STOCK, 10) || 0;
                    var stockClass = stock <= stockMin
                        ? 'text-danger'
                        : (stock <= stockMin * 2 ? 'text-warning' : 'text-success');
                    var id = parseInt(item.ID, 10);

                    html += '<tr data-category="' + escapeHtml(item.CATEGORY) + '" data-brand="' + escapeHtml(item.BRAND) + '">'
                        + '<td>' + escapeHtml(item.CODE) + '</td>'
                        + '<td>' + escapeHtml(item.NAME) + '</td>'
                        + '<td>' + escapeHtml(item.name_brand) + '</td>'
                        + '<td>' + escapeHtml(item.category_name) + '</td>'
                        + '<td>$' + (parseFloat(item.PRICE) || 0).toFixed(2) + '</td>'
                        + '<td class="' + stockClass + '"><strong>' + stock + '</strong></td>'
                        + '<td>'
                        + '<div class="btn-group btn-group-sm">'
                        + '<button type="button" class="btn btn-outline-primary btn-edit-product" data-id="' + id + '" title="Editar"><i class="bi bi-pencil"></i></button>'
                        + '<button type="button" class="btn btn-outline-success btn-stock-adjust" data-id="' + id + '" data-mode="increase" title="Aumentar stock"><i class="bi bi-plus"></i></button>'
                        + '<button type="button" class="btn btn-outline-warning btn-stock-adjust" data-id="' + id + '" data-mode="decrease" title="Disminuir stock"><i class="bi bi-dash"></i></button>'
                        + '<button type="button" class="btn btn-outline-danger btn-delete-product" data-id="' + id + '" title="Eliminar"><i class="bi bi-trash"></i></button>'
                        + '</div>'
                        + '</td>'
                        + '</tr>';
                });
            }
            $('#tableProductos tbody').html(html);
            filterTable();
        });
    }

    $('#searchProduct').on('keyup', filterTable);
    $('#filterCategory, #filterBrand').on('change', filterTable);

    function filterTable() {
        var search = $('#searchProduct').val().toLowerCase();
        var category = $('#filterCategory').val();
        var brand = $('#filterBrand').val();

        $('#tableProductos tbody tr').each(function () {
            if ($(this).find('td').length === 1) return;

            var text = $(this).text().toLowerCase();
            var itemCategory = $(this).attr('data-category') || '';
            var itemBrand = $(this).attr('data-brand') || '';

            var matchSearch = search === '' || text.indexOf(search) > -1;
            var matchCategory = category === '' || itemCategory === category;
            var matchBrand = brand === '' || itemBrand === brand;

            $(this).toggle(matchSearch && matchCategory && matchBrand);
        });
    }

    function loadCategories() {
        $.get('../controller/categories.php?action=getAll', function (data) {
            if (!Array.isArray(data)) return;
            var options = '<option value="">Seleccionar...</option>';
            var filterOptions = '<option value="">Todas las categorías</option>';
            data.forEach(function (cat) {
                var id = escapeHtml(cat.id_categoria);
                var name = escapeHtml(cat.nombre_categoria);
                options += '<option value="' + id + '">' + name + '</option>';
                filterOptions += '<option value="' + id + '">' + name + '</option>';
            });
            $('#productCategory').html(options);
            $('#filterCategory').html(filterOptions);
        });
    }

    function loadBrands() {
        $.get('../controller/brands.php?action=getAll', function (data) {
            if (!Array.isArray(data)) return;
            var options = '<option value="">Seleccionar...</option>';
            var filterOptions = '<option value="">Todas las marcas</option>';
            data.forEach(function (brand) {
                var id = escapeHtml(brand.id_brand);
                var name = escapeHtml(brand.name_brand);
                options += '<option value="' + id + '">' + name + '</option>';
                filterOptions += '<option value="' + id + '">' + name + '</option>';
            });
            $('#productBrand').html(options);
            $('#filterBrand').html(filterOptions);
        });
    }

    $(document).on('click', '.btn-edit-product', function () {
        var id = $(this).data('id');
        $.get('../controller/items.php?type=getById&id=' + encodeURIComponent(id), function (data) {
            if (!data) return;
            $('#modalProductoTitle').text('Editar Producto');
            $('#formType').val('editItem');
            $('#productId').val(data.ID);
            $('#productCode').val(data.CODE);
            $('#productName').val(data.NAME);
            $('#productBrand').val(data.BRAND);
            $('#productCategory').val(data.CATEGORY);
            $('#productPrice').val(data.PRICE);
            $('#productStock').val(data.STOCK).prop('readonly', true);
            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalProducto')).show();
        });
    });

    $(document).on('click', '.btn-stock-adjust', function () {
        var id = $(this).data('id');
        var mode = $(this).data('mode');
        $('#stockProductId').val(id);
        $('#stockType').val(mode === 'increase' ? 'increaseStock' : 'decreaseStock');
        $('#modalStockTitle').text(mode === 'increase' ? 'Aumentar Stock' : 'Disminuir Stock');
        $('#stockQuantity').val('');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalStock')).show();
    });

    $(document).on('click', '.btn-delete-product', function () {
        var id = $(this).data('id');
        confirmModal({
            title: 'Eliminar Producto',
            message: '¿Está seguro de eliminar este producto del inventario?',
            confirmText: 'Eliminar',
            confirmClass: 'btn-danger'
        }).then(function (confirmed) {
            if (confirmed) {
                postAction('../controller/items.php', { type: 'deleteItem', id: id });
            }
        });
    });

    $('#modalProducto').on('hidden.bs.modal', function () {
        $('#formProducto')[0].reset();
        $('#formType').val('addItem');
        $('#productId').val('');
        $('#modalProductoTitle').text('Nuevo Producto');
        $('#productStock').prop('readonly', false);
    });
});
