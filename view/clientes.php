<?php
require_once __DIR__ . '/../helpers/session_helper.php';
requireLogin();

$pageTitle = 'Gestión de Clientes';
$pageScript = 'clientes.js';
include __DIR__ . '/templates/header.php';
?>

<div class="page-header d-flex justify-content-between align-items-center">
    <div>
        <h1><i class="bi bi-people"></i> Clientes
            <span class="help-icon">?
                <span class="help-tooltip">Administre su base de clientes. Los clientes guardados aquí pueden seleccionarse rápidamente al crear una venta.</span>
            </span>
        </h1>
        <p class="text-muted">Gestión de clientes</p>
    </div>
    <button class="btn btn-gradient" data-bs-toggle="modal" data-bs-target="#modalCliente">
        <i class="bi bi-person-plus"></i> Nuevo Cliente
    </button>
</div>

<?php flash('cliente'); ?>

<div class="card">
    <div class="card-body">
        <div class="row mb-3">
            <div class="col-md-6">
                <div class="input-group">
                    <input type="text" class="form-control" id="searchCliente" placeholder="Buscar por nombre, documento, teléfono o email...">
                    <span class="input-group-text" style="background: transparent; border-left: none;">
                        <span class="help-icon" style="margin-left: 0;">?
                            <span class="help-tooltip">Escriba cualquier dato del cliente para buscarlo: nombre, número de documento, teléfono o email.</span>
                        </span>
                    </span>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover" id="tableClientes">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Documento</th>
                        <th>Teléfono</th>
                        <th>Email</th>
                        <th>Dirección</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td colspan="6" class="text-center">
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

<div class="modal fade" id="modalCliente" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalClienteTitle">Nuevo Cliente</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="formCliente" action="../controller/clientes.php?action=add" method="POST">
                <?php echo csrfField(); ?>
                <div class="modal-body">
                    <input type="hidden" name="id_cliente" id="clienteId">

                    <div class="mb-3">
                        <label class="form-label">Nombre *
                            <span class="help-icon">?
                                <span class="help-tooltip">Nombre completo del cliente o razón social. Este campo es obligatorio.</span>
                            </span>
                        </label>
                        <input type="text" class="form-control" name="nombre" id="clienteNombre" maxlength="255" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Documento de Identidad
                            <span class="help-icon">?
                                <span class="help-tooltip">Tipo de documento y número de cédula o RIF del cliente. Se usará para identificarlo en las notas de venta.</span>
                            </span>
                        </label>
                        <div class="input-group">
                            <select class="form-select" name="tipo_documento" id="clienteTipoDoc" style="max-width: 80px;">
                                <option value="V">V</option>
                                <option value="E">E</option>
                                <option value="J">J</option>
                                <option value="G">G</option>
                                <option value="P">P</option>
                                <option value="SC">SC</option>
                            </select>
                            <input type="text" class="form-control" name="documento" id="clienteDocumento" placeholder="Número" inputmode="numeric" pattern="[0-9]*" maxlength="10" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                        </div>
                        <small class="text-muted">V=Venezolano, E=Extranjero, J=Jurídico, G=Gobierno, P=Pasaporte, SC=Sin Cédula</small>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Teléfono</label>
                            <input type="tel" class="form-control" name="telefono" id="clienteTelefono" inputmode="numeric" pattern="[0-9+\-\s]*" maxlength="15" oninput="this.value = this.value.replace(/[^0-9+\-\s]/g, '')">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email" id="clienteEmail" maxlength="100">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Dirección</label>
                        <textarea class="form-control" name="direccion" id="clienteDireccion" rows="2"></textarea>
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
