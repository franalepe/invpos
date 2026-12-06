$(function () {
    var currentUserId = parseInt(document.body.getAttribute('data-user-id'), 10) || 0;
    var usuariosData = [];
    var searchTimeout = null;

    loadUsuarios();

    $('#searchUsuario').on('keyup', function () {
        clearTimeout(searchTimeout);
        var query = $(this).val().toLowerCase();
        searchTimeout = setTimeout(function () {
            filterUsuarios(query);
        }, 250);
    });

    $('#formConfirmarAccion').on('submit', function (e) {
        e.preventDefault();
        var userId = $('#confirmarUserId').val();
        var action = $('#confirmarAccion').val();
        var adminPassword = $('#confirmarAdminPassword').val();

        $.post('../controller/users.php?action=' + encodeURIComponent(action), {
            userId: userId,
            adminPassword: adminPassword
        }, function (response) {
            if (response && response.success) {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalConfirmarAccion')).hide();
                $('#confirmarAdminPassword').val('');
                loadUsuarios();
                showFlashToast('Operación realizada correctamente', 'success');
            } else {
                showFlashToast((response && response.message) || 'Error al realizar la operación', 'danger');
            }
        });
    });

    function loadUsuarios() {
        $.get('../controller/users.php?action=getAll', function (data) {
            if (!Array.isArray(data)) return;
            usuariosData = data;
            displayUsuarios(data);
        });
    }

    function filterUsuarios(query) {
        if (!query) {
            displayUsuarios(usuariosData);
            return;
        }
        var filtered = usuariosData.filter(function (u) {
            return (u.userName && u.userName.toLowerCase().indexOf(query) > -1)
                || (u.userUid && u.userUid.toLowerCase().indexOf(query) > -1);
        });
        displayUsuarios(filtered);
    }

    function displayUsuarios(data) {
        var html = '';
        if (data.length === 0) {
            html = '<tr><td colspan="7" class="text-center text-muted">No hay usuarios registrados</td></tr>';
        } else {
            data.forEach(function (user) {
                var id = parseInt(user.userId, 10);
                var safeName = escapeHtml(user.userName);
                var estadoBadge = parseInt(user.IS_ACTIVE, 10) === 1
                    ? '<span class="badge bg-success">Activo</span>'
                    : '<span class="badge bg-danger">Inactivo</span>';

                var rolBadge = parseInt(user.IS_ADMIN, 10) === 1
                    ? '<span class="badge bg-primary"><i class="bi bi-shield-check"></i> Admin</span>'
                    : '<span class="badge bg-secondary">Usuario</span>';

                var lastLogin = user.last_login ? escapeHtml(user.last_login) : 'Nunca';
                var actionButtons = '';

                if (id !== currentUserId) {
                    actionButtons += '<button type="button" class="btn btn-outline-primary btn-sm btn-edit-user" data-id="' + id + '" title="Editar"><i class="bi bi-pencil"></i></button>';
                    actionButtons += '<button type="button" class="btn btn-outline-warning btn-sm btn-reset-pwd" data-id="' + id + '" data-name="' + safeName + '" title="Restablecer Contraseña"><i class="bi bi-key"></i></button>';

                    if (parseInt(user.IS_ACTIVE, 10) === 1) {
                        actionButtons += '<button type="button" class="btn btn-outline-danger btn-sm btn-user-status" data-id="' + id + '" data-action="disable" data-name="' + safeName + '" title="Desactivar"><i class="bi bi-person-x"></i></button>';
                    } else {
                        actionButtons += '<button type="button" class="btn btn-outline-success btn-sm btn-user-status" data-id="' + id + '" data-action="enable" data-name="' + safeName + '" title="Activar"><i class="bi bi-person-check"></i></button>';
                        actionButtons += '<button type="button" class="btn btn-outline-danger btn-sm btn-user-status" data-id="' + id + '" data-action="deleteUser" data-name="' + safeName + '" title="Eliminar definitivamente"><i class="bi bi-trash"></i></button>';
                    }
                } else {
                    actionButtons = '<span class="text-muted small">(Tu cuenta)</span>';
                }

                html += '<tr>'
                    + '<td>' + id + '</td>'
                    + '<td><strong>' + safeName + '</strong></td>'
                    + '<td>' + escapeHtml(user.userUid) + '</td>'
                    + '<td>' + rolBadge + '</td>'
                    + '<td>' + estadoBadge + '</td>'
                    + '<td><small>' + lastLogin + '</small></td>'
                    + '<td><div class="btn-group btn-group-sm">' + actionButtons + '</div></td>'
                    + '</tr>';
            });
        }
        $('#tableUsuarios tbody').html(html);
    }

    $(document).on('click', '.btn-edit-user', function () {
        var userId = $(this).data('id');
        $.get('../controller/users.php?action=getById&id=' + encodeURIComponent(userId), function (data) {
            if (!data) return;
            $('#editUserId').val(data.userId);
            $('#editUserName').val(data.userName);
            $('#editUserUid').val(data.userUid);
            $('#editIsAdmin').prop('checked', parseInt(data.IS_ADMIN, 10) === 1);
            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditarUsuario')).show();
        });
    });

    $(document).on('click', '.btn-reset-pwd', function () {
        $('#resetUserId').val($(this).data('id'));
        $('#resetUserName').text($(this).data('name'));
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalResetPassword')).show();
    });

    $(document).on('click', '.btn-user-status', function () {
        var userId = $(this).data('id');
        var action = $(this).data('action');
        var userName = escapeHtml($(this).data('name'));

        $('#confirmarUserId').val(userId);
        $('#confirmarAccion').val(action);

        var mensaje = '';
        if (action === 'disable') {
            mensaje = '¿Estás seguro de <strong>desactivar</strong> al usuario <strong>' + userName + '</strong>?';
        } else if (action === 'enable') {
            mensaje = '¿Estás seguro de <strong>activar</strong> al usuario <strong>' + userName + '</strong>?';
        } else if (action === 'deleteUser') {
            mensaje = '¿Estás seguro de <strong>ELIMINAR DEFINITIVAMENTE</strong> al usuario <strong>' + userName + '</strong> de la base de datos? <strong class="text-danger">Esta acción no se puede deshacer.</strong>';
        }

        $('#confirmarMensaje').html(mensaje);
        $('#confirmarAdminPassword').val('');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalConfirmarAccion')).show();
    });

    $('#modalUsuario, #modalEditarUsuario, #modalResetPassword').on('hidden.bs.modal', function () {
        $(this).find('form')[0].reset();
    });
});
