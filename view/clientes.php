<?php
require_once __DIR__ . '/../helpers/session_helper.php';
requireLogin();

$pageTitle = 'Gestión de Clientes';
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
                        <span class="help-icon" style="margin-left: 0;">
                            ?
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

<!-- Modal Cliente -->
<div class="modal fade" id="modalCliente" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalClienteTitle">Nuevo Cliente</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="formCliente" action="../controller/clientes.php?action=add" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="id_cliente" id="clienteId">

                    <div class="mb-3">
                        <label class="form-label">Nombre *
                            <span class="help-icon">?
                                <span class="help-tooltip">Nombre completo del cliente o razón social. Este campo es obligatorio.</span>
                            </span>
                        </label>
                        <input type="text" class="form-control" name="nombre" id="clienteNombre" required>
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
                            <input type="email" class="form-control" name="email" id="clienteEmail">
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

<script>
    $(document).ready(function() {
        loadClientes();

        let searchTimeout;
        $('#searchCliente').on('keyup', function() {
            clearTimeout(searchTimeout);
            let query = $(this).val();

            searchTimeout = setTimeout(function() {
                if (query.length > 0) {
                    $.get(`../controller/clientes.php?action=search&search=${query}`, function(data) {
                        displayClientes(data);
                    });
                } else {
                    loadClientes();
                }
            }, 300);
        });
    });

    function loadClientes() {
        $.get('../controller/clientes.php?action=getAll', function(data) {
            displayClientes(data);
        });
    }

    function displayClientes(data) {
        let html = '';
        if (data.length === 0) {
            html = '<tr><td colspan="6" class="text-center text-muted">No hay clientes registrados</td></tr>';
        } else {
            data.forEach(function(cliente) {
                html += `
                <tr>
                    <td><strong>${cliente.nombre}</strong></td>
                    <td>${cliente.documento || '-'}</td>
                    <td>${cliente.telefono || '-'}</td>
                    <td>${cliente.email || '-'}</td>
                    <td>${cliente.direccion || '-'}</td>
                    <td>
                        <div class="btn-group btn-group-sm">
                            <button class="btn btn-outline-primary" onclick="editCliente(${cliente.id_cliente})" title="Editar">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <button class="btn btn-outline-danger" onclick="deleteCliente(${cliente.id_cliente})" title="Eliminar">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `;
            });
        }
        $('#tableClientes tbody').html(html);
    }

    window.editCliente = function(id) {
        $.get(`../controller/clientes.php?action=getById&id=${id}`, function(data) {
            $('#modalClienteTitle').text('Editar Cliente');
            $('#formCliente').attr('action', '../controller/clientes.php?action=update');
            $('#clienteId').val(data.id_cliente);
            $('#clienteNombre').val(data.nombre);
            $('#clienteDocumento').val(data.documento);
            $('#clienteTelefono').val(data.telefono);
            $('#clienteEmail').val(data.email);
            $('#clienteDireccion').val(data.direccion);
            new bootstrap.Modal(document.getElementById('modalCliente')).show();
        });
    };

    window.deleteCliente = function(id) {
        if (confirm('¿Está seguro de eliminar este cliente?')) {
            window.location.href = `../controller/clientes.php?action=delete&id=${id}`;
        }
    };

    $('#modalCliente').on('hidden.bs.modal', function() {
        $('#formCliente')[0].reset();
        $('#formCliente').attr('action', '../controller/clientes.php?action=add');
        $('#modalClienteTitle').text('Nuevo Cliente');
    });
</script>

<?php include __DIR__ . '/templates/footer.php'; ?>