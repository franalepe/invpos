<?php
require_once __DIR__ . '/../helpers/session_helper.php';
requireLogin();

$pageTitle = 'Mi Perfil';
include __DIR__ . '/templates/header.php';

// Obtener datos del usuario actual
require_once __DIR__ . '/../model/User.php';
$userModel = new User();
$user = $userModel->getUserById($_SESSION['userId']);
?>

<div class="page-header">
    <h1><i class="bi bi-person-circle"></i> Mi Perfil</h1>
    <p class="text-muted">Información de tu cuenta</p>
</div>

<?php flash('password'); ?>

<div class="row">
    <!-- Información del Usuario -->
    <div class="col-md-6">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-person"></i> Datos Personales</h5>
            </div>
            <div class="card-body">
                <div class="text-center mb-4">
                    <div style="width: 100px; height: 100px; background: var(--primary-gradient); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto; font-size: 48px; color: white;">
                        <i class="bi bi-person-fill"></i>
                    </div>
                </div>

                <table class="table table-borderless">
                    <tr>
                        <td class="text-muted" style="width: 40%;"><i class="bi bi-person"></i> Nombre:</td>
                        <td><strong><?php echo htmlspecialchars($user->userName); ?></strong></td>
                    </tr>
                    <tr>
                        <td class="text-muted"><i class="bi bi-at"></i> Usuario:</td>
                        <td><strong><?php echo htmlspecialchars($user->userUid); ?></strong></td>
                    </tr>
                    <tr>
                        <td class="text-muted"><i class="bi bi-shield"></i> Rol:</td>
                        <td>
                            <?php if ($user->IS_ADMIN): ?>
                                <span class="badge bg-primary"><i class="bi bi-shield-check"></i> Administrador</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Usuario</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="text-muted"><i class="bi bi-clock"></i> Último acceso:</td>
                        <td><?php echo $user->last_login ? date('d/m/Y H:i', strtotime($user->last_login)) : 'N/A'; ?></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>

    <!-- Cambiar Contraseña -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-key"></i> Cambiar Contraseña</h5>
            </div>
            <div class="card-body">
                <form action="../controller/users.php?action=updatePassword" method="POST">
                    <input type="hidden" name="userId" value="<?php echo $_SESSION['userId']; ?>">

                    <div class="mb-3">
                        <label class="form-label">Contraseña Actual</label>
                        <input type="password" class="form-control" name="currentPassword" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Nueva Contraseña</label>
                        <input type="password" class="form-control" name="newPassword" required minlength="16">
                        <small class="text-muted">Mínimo 16 caracteres</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Confirmar Nueva Contraseña</label>
                        <input type="password" class="form-control" name="confirmPassword" required>
                    </div>

                    <button type="submit" class="btn btn-gradient">
                        <i class="bi bi-check-lg"></i> Actualizar Contraseña
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/templates/footer.php'; ?>
