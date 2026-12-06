<?php
require_once __DIR__ . '/../helpers/session_helper.php';
requireLogin();

$pageTitle = 'Notas de Venta';
$pageScript = 'facturas.js';
include __DIR__ . '/templates/header.php';
?>

<div class="page-header">
    <h1><i class="bi bi-receipt"></i> Notas de Venta
        <span class="help-icon">?
            <span class="help-tooltip">Aquí aparecen todas las notas de venta emitidas. Puede filtrar por fecha o estado, ver el detalle o anular una nota (solo administradores).</span>
        </span>
    </h1>
    <p class="text-muted">Historial de ventas realizadas</p>
</div>

<?php flash('venta'); ?>

<div class="card">
    <div class="card-body">
        <div class="row mb-3 align-items-end">
            <div class="col-md-3">
                <input type="date" class="form-control" id="fechaDesde" title="Fecha desde">
            </div>
            <div class="col-md-3">
                <input type="date" class="form-control" id="fechaHasta" title="Fecha hasta">
            </div>
            <div class="col-md-3">
                <select class="form-select" id="filterEstado" title="Filtrar por estado">
                    <option value="">Todos los estados</option>
                    <option value="activa">Activas</option>
                    <option value="anulada">Anuladas</option>
                </select>
            </div>
            <div class="col-md-3">
                <button type="button" class="btn btn-gradient w-100" id="btnBuscarVentas">
                    <i class="bi bi-search"></i> Buscar
                </button>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover" id="tableVentas">
                <thead>
                    <tr>
                        <th>Número</th>
                        <th>Fecha</th>
                        <th>Cliente</th>
                        <th>Total USD</th>
                        <th>Total Bs</th>
                        <th>Estado</th>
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

<div class="modal fade" id="modalVerNota" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detalle de Nota de Venta</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="notaContent">
                <div class="text-center">
                    <div class="spinner-border text-primary" role="status"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                <button type="button" class="btn btn-gradient" id="btnPrintNota">
                    <i class="bi bi-printer"></i> Imprimir
                </button>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/templates/footer.php'; ?>
