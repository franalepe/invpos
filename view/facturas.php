<?php
require_once __DIR__ . '/../helpers/session_helper.php';
require_once __DIR__ . '/../helpers/bcv_rate.php';
requireLogin();

$bcvRate = BCVRate::getRate();

$pageTitle = 'Notas de Venta';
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
                <button class="btn btn-gradient w-100" onclick="loadVentas()">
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

<!-- Modal Ver Nota de Venta -->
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
                <button type="button" class="btn btn-gradient" onclick="printNota()">
                    <i class="bi bi-printer"></i> Imprimir
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    let currentNotaId = null;
    const tasaBCV = <?php echo $bcvRate['success'] ? $bcvRate['rate'] : 0; ?>;

    $(document).ready(function() {
        loadVentas();
    });

    function formatBs(usd) {
        if (tasaBCV > 0) {
            return 'Bs. ' + (usd * tasaBCV).toFixed(2).replace('.', ',');
        }
        return '---';
    }

    function loadVentas() {
        let params = '?action=listar';

        if ($('#fechaDesde').val()) params += '&fecha_desde=' + $('#fechaDesde').val();
        if ($('#fechaHasta').val()) params += '&fecha_hasta=' + $('#fechaHasta').val();
        if ($('#filterEstado').val()) params += '&estado=' + $('#filterEstado').val();

        $.get('../controller/facturas.php' + params, function(response) {
            let html = '';
            if (response.facturas.length === 0) {
                html = '<tr><td colspan="7" class="text-center text-muted">No hay notas de venta registradas</td></tr>';
            } else {
                response.facturas.forEach(function(nota) {
                    let estadoBadge = nota.estado === 'activa' ?
                        '<span class="badge bg-success">Activa</span>' :
                        '<span class="badge bg-danger">Anulada</span>';
                    
                    let totalUSD = parseFloat(nota.total);
                    // Usar tasa BCV HISTÓRICA guardada en la nota
                    let tasaHistorica = parseFloat(nota.tasa_bcv) || 0;
                    let totalBs = tasaHistorica > 0 ? (totalUSD * tasaHistorica).toLocaleString('es-VE', {minimumFractionDigits: 2, maximumFractionDigits: 2}) : '---';

                    html += `
                    <tr>
                        <td><strong>NV-${nota.numero_factura}</strong></td>
                        <td>${new Date(nota.fecha_creacion).toLocaleDateString()}</td>
                        <td>${nota.cliente_nombre}</td>
                        <td>$${totalUSD.toFixed(2)}</td>
                        <td class="text-success">Bs. ${totalBs}</td>
                        <td>${estadoBadge}</td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <button class="btn btn-outline-primary" onclick="verNota(${nota.id_factura})" title="Ver">
                                    <i class="bi bi-eye"></i>
                                </button>
                                ${nota.estado === 'activa' && <?php echo $_SESSION['isAdmin'] == 1 ? 'true' : 'false'; ?> ? `
                                    <button class="btn btn-outline-danger" onclick="anularNota(${nota.id_factura})" title="Anular">
                                        <i class="bi bi-x-circle"></i>
                                    </button>
                                ` : ''}
                            </div>
                        </td>
                    </tr>
                `;
                });
            }
            $('#tableVentas tbody').html(html);
        });
    }

    function verNota(id) {
        currentNotaId = id;
        $.get(`../controller/facturas.php?action=ver&id=${id}`, function(response) {
            if (response.success) {
                let nota = response.factura;
                let detalles = response.detalles;
                
                let totalUSD = parseFloat(nota.total);
                // Usar tasa BCV HISTÓRICA guardada en la nota
                let tasaHistorica = parseFloat(nota.tasa_bcv) || 0;
                let porcentajeIVA = parseFloat(nota.porcentaje_iva) || 0;
                let totalBs = tasaHistorica > 0 ? (totalUSD * tasaHistorica).toLocaleString('es-VE', {minimumFractionDigits: 2, maximumFractionDigits: 2}) : '---';

                let html = `
                <div class="text-center mb-4">
                    <h3>Nota de Venta #NV-${nota.numero_factura}</h3>
                    <p class="text-muted">${new Date(nota.fecha_creacion).toLocaleString()}</p>
                </div>
                
                <div class="row mb-4">
                    <div class="col-md-6">
                        <h6>Cliente:</h6>
                        <p class="mb-1"><strong>${nota.cliente_nombre}</strong></p>
                        ${nota.cliente_documento ? `<p class="mb-1">Doc: ${nota.cliente_documento}</p>` : ''}
                        ${nota.cliente_telefono ? `<p class="mb-1">Tel: ${nota.cliente_telefono}</p>` : ''}
                    </div>
                    <div class="col-md-6 text-end">
                        <p>Estado: ${nota.estado === 'activa' ? '<span class="badge bg-success">Activa</span>' : '<span class="badge bg-danger">Anulada</span>'}</p>
                        ${tasaHistorica > 0 ? `<p class="text-muted small">Tasa BCV histórica: ${tasaHistorica.toLocaleString('es-VE', {minimumFractionDigits: 2})} Bs/$</p>` : ''}
                        ${porcentajeIVA > 0 ? `<p class="text-muted small">IVA: ${porcentajeIVA}%</p>` : ''}
                    </div>
                </div>
                
                <table class="table">
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th>Precio</th>
                            <th>Cant.</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
            `;

                detalles.forEach(function(det) {
                    html += `
                    <tr>
                        <td>${det.nombre_producto}</td>
                        <td>$${parseFloat(det.precio_unitario).toFixed(2)}</td>
                        <td>${det.cantidad}</td>
                        <td>$${parseFloat(det.subtotal).toFixed(2)}</td>
                    </tr>
                `;
                });

                html += `
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3" class="text-end"><strong>Subtotal:</strong></td>
                            <td>$${parseFloat(nota.subtotal).toFixed(2)}</td>
                        </tr>
                        <tr>
                            <td colspan="3" class="text-end"><strong>IVA (${porcentajeIVA}%):</strong></td>
                            <td>$${parseFloat(nota.impuestos).toFixed(2)}</td>
                        </tr>
                        <tr class="table-primary">
                            <td colspan="3" class="text-end"><h5>Total USD:</h5></td>
                            <td><h5>$${totalUSD.toFixed(2)}</h5></td>
                        </tr>
                        <tr class="table-success">
                            <td colspan="3" class="text-end"><h5>Total Bs:</h5></td>
                            <td><h5>Bs. ${totalBs}</h5></td>
                        </tr>
                    </tfoot>
                </table>
            `;

                $('#notaContent').html(html);
                new bootstrap.Modal(document.getElementById('modalVerNota')).show();
            }
        });
    }

    function anularNota(id) {
        let motivo = prompt('Ingrese el motivo de anulación:');
        if (motivo) {
            $.post('../controller/facturas.php?action=anular', {
                factura_id: id,
                motivo: motivo
            }, function() {
                location.reload();
            });
        }
    }

    function printNota() {
        window.open(`imprimir_nota.php?id=${currentNotaId}`, '_blank');
    }
</script>

<?php include __DIR__ . '/templates/footer.php'; ?>