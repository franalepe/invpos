<?php
require_once __DIR__ . '/../helpers/session_helper.php';
requireLogin();

// Solo administradores pueden acceder
if (!isAdmin()) {
    flash('login', 'No tiene permisos para acceder a esta sección', 'alert alert-danger');
    redirect('dashboard.php');
}

$pageTitle = 'Gestión de Usuarios';
include __DIR__ . '/templates/header.php';
?>

<div class="page-header d-flex justify-content-between align-items-center">
    <div>
        <h1><i class="bi bi-person-gear"></i> Usuarios
            <span class="help-icon">?
                <span class="help-tooltip">Administre los usuarios del sistema. Puede crear, editar, desactivar usuarios y restablecer contraseñas. Solo los administradores pueden acceder.</span>
            </span>
        </h1>
        <p class="text-muted">Administración de usuarios del sistema</p>
    </div>
    <button class="btn btn-gradient" data-bs-toggle="modal" data-bs-target="#modalUsuario">
        <i class="bi bi-person-plus"></i> Nuevo Usuario
    </button>
</div>

<?php flash('register'); ?>

<div class="card">
    <div class="card-body">
        <div class="row mb-3">
            <div class="col-md-6">
                <input type="text" class="form-control" id="searchUsuario" placeholder="Buscar por nombre o usuario...">
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover" id="tableUsuarios">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Usuario</th>
                        <th>Rol</th>
                        <th>Estado</th>
                        <th>Último Acceso</th>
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

<!-- Modal Nuevo Usuario -->
<div class="modal fade" id="modalUsuario" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-person-plus"></i> Nuevo Usuario</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="../controller/users.php?action=register" method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nombre Completo *</label>
                        <input type="text" class="form-control" name="userName" required maxlength="100">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Usuario (login) *</label>
                        <input type="text" class="form-control" name="userUid" required maxlength="50" pattern="[a-zA-Z0-9_.-]+">
                        <small class="text-muted">Sin espacios. Letras, números, guiones y puntos.</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Contraseña *</label>
                        <input type="password" class="form-control" name="userPwd" required minlength="8">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Palabra Secreta *</label>
                        <input type="text" class="form-control" name="secretWord" required>
                        <small class="text-muted"><i class="bi bi-shield-lock"></i> Para recuperación de contraseña (el usuario debe recordarla)</small>
                    </div>

                    <div class="form-check mb-3">
                        <input type="checkbox" class="form-check-input" name="IS_ADMIN" id="IS_ADMIN" value="1">
                        <label class="form-check-label" for="IS_ADMIN">
                            <i class="bi bi-shield-check"></i> Es Administrador
                        </label>
                    </div>

                    <hr>
                    <div class="alert alert-warning mb-0">
                        <i class="bi bi-lock-fill"></i> <strong>Confirmación requerida</strong>
                    </div>
                    <div class="mb-3 mt-3">
                        <label class="form-label">Tu contraseña de administrador *</label>
                        <input type="password" class="form-control" name="adminPassword" required>
                        <small class="text-muted">Ingresa tu contraseña para confirmar esta acción</small>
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

<!-- Modal Editar Usuario -->
<div class="modal fade" id="modalEditarUsuario" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-pencil"></i> Editar Usuario</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="../controller/users.php?action=updateUser" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="userId" id="editUserId">
                    
                    <div class="mb-3">
                        <label class="form-label">Nombre Completo *</label>
                        <input type="text" class="form-control" name="userName" id="editUserName" required maxlength="100">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Usuario (login)</label>
                        <input type="text" class="form-control" id="editUserUid" disabled>
                        <small class="text-muted">El nombre de usuario no se puede cambiar</small>
                    </div>

                    <div class="form-check mb-3">
                        <input type="checkbox" class="form-check-input" name="IS_ADMIN" id="editIsAdmin" value="1">
                        <label class="form-check-label" for="editIsAdmin">
                            <i class="bi bi-shield-check"></i> Es Administrador
                        </label>
                    </div>

                    <hr>
                    <div class="alert alert-warning mb-0">
                        <i class="bi bi-lock-fill"></i> <strong>Confirmación requerida</strong>
                    </div>
                    <div class="mb-3 mt-3">
                        <label class="form-label">Tu contraseña de administrador *</label>
                        <input type="password" class="form-control" name="adminPassword" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-gradient">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Restablecer Contraseña -->
<div class="modal fade" id="modalResetPassword" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-key"></i> Restablecer Contraseña</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="../controller/users.php?action=resetPassword" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="userId" id="resetUserId">
                    
                    <p>Restablecer contraseña para: <strong id="resetUserName"></strong></p>
                    
                    <div class="mb-3">
                        <label class="form-label">Nueva Contraseña *</label>
                        <input type="password" class="form-control" name="newPassword" required minlength="8">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Confirmar Nueva Contraseña *</label>
                        <input type="password" class="form-control" name="confirmPassword" required minlength="8">
                    </div>

                    <hr>
                    <div class="alert alert-warning mb-0">
                        <i class="bi bi-lock-fill"></i> <strong>Confirmación requerida</strong>
                    </div>
                    <div class="mb-3 mt-3">
                        <label class="form-label">Tu contraseña de administrador *</label>
                        <input type="password" class="form-control" name="adminPassword" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-gradient">Restablecer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Confirmar Acción (para activar/desactivar) -->
<div class="modal fade" id="modalConfirmarAccion" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-shield-lock"></i> Confirmar Acción</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="formConfirmarAccion">
                <div class="modal-body">
                    <input type="hidden" id="confirmarUserId">
                    <input type="hidden" id="confirmarAccion">
                    
                    <p id="confirmarMensaje"></p>
                    
                    <div class="alert alert-warning">
                        <i class="bi bi-lock-fill"></i> Por seguridad, ingresa tu contraseña para confirmar esta acción.
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Tu contraseña de administrador *</label>
                        <input type="password" class="form-control" id="confirmarAdminPassword" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-gradient">Confirmar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        loadUsuarios();

        let searchTimeout;
        $('#searchUsuario').on('keyup', function() {
            clearTimeout(searchTimeout);
            let query = $(this).val().toLowerCase();

            searchTimeout = setTimeout(function() {
                filterUsuarios(query);
            }, 300);
        });

        // Form de confirmar acción
        $('#formConfirmarAccion').on('submit', function(e) {
            e.preventDefault();
            let userId = $('#confirmarUserId').val();
            let action = $('#confirmarAccion').val();
            let adminPassword = $('#confirmarAdminPassword').val();

            $.post(`../controller/users.php?action=${action}`, {
                userId: userId,
                adminPassword: adminPassword
            }, function(response) {
                if (response.success) {
                    bootstrap.Modal.getInstance(document.getElementById('modalConfirmarAccion')).hide();
                    loadUsuarios();
                    $('#confirmarAdminPassword').val('');
                } else {
                    alert(response.message || 'Error al realizar la operación');
                }
            });
        });
    });

    let usuariosData = [];

    function loadUsuarios() {
        $.get('../controller/users.php?action=getAll', function(data) {
            usuariosData = data;
            displayUsuarios(data);
        });
    }

    function filterUsuarios(query) {
        if (query.length === 0) {
            displayUsuarios(usuariosData);
        } else {
            let filtered = usuariosData.filter(u =>
                u.userName.toLowerCase().includes(query) ||
                u.userUid.toLowerCase().includes(query)
            );
            displayUsuarios(filtered);
        }
    }

    function displayUsuarios(data) {
        let html = '';
        if (data.length === 0) {
            html = '<tr><td colspan="7" class="text-center text-muted">No hay usuarios registrados</td></tr>';
        } else {
            data.forEach(function(user) {
                let estadoBadge = user.IS_ACTIVE == 1 ?
                    '<span class="badge bg-success">Activo</span>' :
                    '<span class="badge bg-danger">Inactivo</span>';

                let rolBadge = user.IS_ADMIN == 1 ?
                    '<span class="badge bg-primary"><i class="bi bi-shield-check"></i> Admin</span>' :
                    '<span class="badge bg-secondary">Usuario</span>';

                let lastLogin = user.last_login ? user.last_login : 'Nunca';

                let currentUserId = <?php echo $_SESSION['userId']; ?>;
                let actionButtons = '';

                if (user.userId != currentUserId) {
                    actionButtons += `
                        <button class="btn btn-outline-primary btn-sm" onclick="editUser(${user.userId})" title="Editar">
                            <i class="bi bi-pencil"></i>
                        </button>
                    `;
                    
                    actionButtons += `
                        <button class="btn btn-outline-warning btn-sm" onclick="resetPassword(${user.userId}, '${user.userName}')" title="Restablecer Contraseña">
                            <i class="bi bi-key"></i>
                        </button>
                    `;

                    if (user.IS_ACTIVE == 1) {
                        actionButtons += `
                            <button class="btn btn-outline-danger btn-sm" onclick="confirmarAccion(${user.userId}, 'disable', '${user.userName}')" title="Desactivar">
                                <i class="bi bi-person-x"></i>
                            </button>
                        `;
                    } else {
                        actionButtons += `
                            <button class="btn btn-outline-success btn-sm" onclick="confirmarAccion(${user.userId}, 'enable', '${user.userName}')" title="Activar">
                                <i class="bi bi-person-check"></i>
                            </button>
                            <button class="btn btn-outline-danger btn-sm" onclick="confirmarAccion(${user.userId}, 'deleteUser', '${user.userName}')" title="Eliminar definitivamente">
                                <i class="bi bi-trash"></i>
                            </button>
                        `;
                    }
                } else {
                    actionButtons = '<span class="text-muted small">(Tu cuenta)</span>';
                }

                html += `
                <tr>
                    <td>${user.userId}</td>
                    <td><strong>${user.userName}</strong></td>
                    <td>${user.userUid}</td>
                    <td>${rolBadge}</td>
                    <td>${estadoBadge}</td>
                    <td><small>${lastLogin}</small></td>
                    <td>
                        <div class="btn-group btn-group-sm">
                            ${actionButtons}
                        </div>
                    </td>
                </tr>
            `;
            });
        }
        $('#tableUsuarios tbody').html(html);
    }

    function editUser(userId) {
        $.get(`../controller/users.php?action=getById&id=${userId}`, function(data) {
            $('#editUserId').val(data.userId);
            $('#editUserName').val(data.userName);
            $('#editUserUid').val(data.userUid);
            $('#editIsAdmin').prop('checked', data.IS_ADMIN == 1);
            new bootstrap.Modal(document.getElementById('modalEditarUsuario')).show();
        });
    }

    function resetPassword(userId, userName) {
        $('#resetUserId').val(userId);
        $('#resetUserName').text(userName);
        new bootstrap.Modal(document.getElementById('modalResetPassword')).show();
    }

    function confirmarAccion(userId, action, userName) {
        $('#confirmarUserId').val(userId);
        $('#confirmarAccion').val(action);
        let mensaje = '';
        if (action === 'disable') mensaje = `¿Estás seguro de <strong>desactivar</strong> al usuario <strong>${userName}</strong>?`;
        else if (action === 'enable') mensaje = `¿Estás seguro de <strong>activar</strong> al usuario <strong>${userName}</strong>?`;
        else if (action === 'deleteUser') mensaje = `¿Estás seguro de <strong>ELIMINAR DEFINITIVAMENTE</strong> al usuario <strong>${userName}</strong> de la base de datos? <strong class="text-danger">¡Esto no se puede deshacer!</strong>`;
        $('#confirmarMensaje').html(mensaje);
        new bootstrap.Modal(document.getElementById('modalConfirmarAccion')).show();
    }

    $('#modalUsuario, #modalEditarUsuario, #modalResetPassword').on('hidden.bs.modal', function() {
        $(this).find('form')[0].reset();
    });
</script>

<?php include __DIR__ . '/templates/footer.php'; ?>
