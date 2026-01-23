<?php
require_once __DIR__ . '/../helpers/session_helper.php';
require_once __DIR__ . '/../helpers/bcv_rate.php';
requireLogin();

if (!isset($_GET['id'])) {
    redirect('facturas.php');
}

$notaId = htmlspecialchars($_GET['id']);
$bcvRate = BCVRate::getRate();
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nota de Venta</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print {
            .no-print { display: none; }
            body { margin: 0; padding: 15px; }
            .invoice-box { box-shadow: none; border: none; }
        }

        .invoice-box {
            max-width: 800px;
            margin: auto;
            padding: 30px;
            border: 1px solid #eee;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.15);
            font-size: 14px;
            line-height: 22px;
            font-family: 'Helvetica Neue', 'Helvetica', Helvetica, Arial, sans-serif;
            color: #333;
        }

        .disclaimer {
            margin-top: 30px;
            padding: 15px;
            background: #f8f9fa;
            border-left: 4px solid #6c757d;
            font-size: 11px;
            color: #6c757d;
        }

        .totales-bs {
            background: #d4edda;
        }
    </style>
</head>

<body>
    <div class="container mt-4">
        <div class="invoice-box" id="invoiceContent">
            <div class="text-center">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Cargando...</span>
                </div>
            </div>
        </div>

        <div class="text-center mt-3 no-print">
            <button class="btn btn-primary" onclick="window.print()">
                <i class="bi bi-printer"></i> Imprimir
            </button>
            <button class="btn btn-secondary" onclick="window.close()">
                Cerrar
            </button>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script>
        const tasaBCV = <?php echo $bcvRate['success'] ? $bcvRate['rate'] : 0; ?>;
        const tasaFuente = '<?php echo $bcvRate["fecha"] ?? ""; ?>';

        function formatBs(usd) {
            if (tasaBCV > 0) {
                return 'Bs. ' + (usd * tasaBCV).toLocaleString('es-VE', {minimumFractionDigits: 2, maximumFractionDigits: 2});
            }
            return '---';
        }

        $(document).ready(function() {
            $.get(`../controller/facturas.php?action=imprimir&id=<?php echo $notaId; ?>`, function(response) {
                if (response.success) {
                    let nota = response.factura;
                    let detalles = response.detalles;
                    let empresa = response.empresa;
                    
                    // Usar tasa BCV HISTÓRICA guardada en la nota (no la actual)
                    let tasaHistorica = parseFloat(nota.tasa_bcv) || 0;
                    
                    // Calcular sobre Bs usando tasa histórica
                    let subtotalUSD = parseFloat(nota.subtotal);
                    let subtotalBs = tasaHistorica > 0 ? subtotalUSD * tasaHistorica : 0;
                    
                    // El IVA histórico guardado en la nota
                    let porcentajeIVA = parseFloat(nota.porcentaje_iva) || 0;
                    let ivaBs = tasaHistorica > 0 ? subtotalBs * (porcentajeIVA / 100) : 0;
                    
                    let totalUSD = parseFloat(nota.total);
                    let totalBs = tasaHistorica > 0 ? (subtotalBs + ivaBs) : 0;

                    let html = `
                    <table style="width: 100%;">
                        <tr>
                            <td style="width: 60%;">
                                <h3>${empresa.nombre}</h3>
                                <p style="font-size: 12px;">
                                    <strong>RIF: ${empresa.tipo_rif || 'J'}-${empresa.rif || '00000000-0'}</strong><br>
                                    ${empresa.direccion}<br>
                                    Tel: ${empresa.telefono}<br>
                                    Email: ${empresa.email}
                                </p>
                            </td>
                            <td style="width: 40%; text-align: right;">
                                <h4 style="color: #ff8c00;">NOTA DE VENTA</h4>
                                <p>
                                    <strong>#NV-${nota.numero_factura}</strong><br>
                                    Fecha: ${new Date(nota.fecha_creacion).toLocaleDateString()}<br>
                                    ${nota.estado === 'anulada' ? '<span style="color: red; font-weight: bold;">ANULADA</span>' : ''}
                                </p>
                            </td>
                        </tr>
                    </table>
                    
                    <hr>
                    
                    <table style="width: 100%; margin-bottom: 20px;">
                        <tr>
                            <td style="width: 60%;">
                                <strong>Cliente:</strong><br>
                                ${nota.cliente_nombre}<br>
                                ${nota.cliente_documento ? 'Doc: ' + nota.cliente_documento + '<br>' : ''}
                                ${nota.cliente_telefono ? 'Tel: ' + nota.cliente_telefono : ''}
                            </td>
                            <td style="width: 40%; text-align: right; font-size: 11px; color: #666;">
                                ${tasaHistorica > 0 ? `Tasa BCV histórica: ${tasaHistorica.toLocaleString('es-VE', {minimumFractionDigits: 2})} Bs/$<br>IVA: ${porcentajeIVA}%` : 'Sin tasa registrada'}
                            </td>
                        </tr>
                    </table>
                    
                    <table class="table table-sm table-bordered">
                        <thead class="table-light">
                            <tr>
                                <th>Producto</th>
                                <th style="width: 90px;">P. Unit.</th>
                                <th style="width: 50px;">Cant.</th>
                                <th style="width: 100px;">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                `;

                    detalles.forEach(function(det) {
                        let precioUSD = parseFloat(det.precio_unitario);
                        let precioBs = tasaHistorica > 0 ? precioUSD * tasaHistorica : 0;
                        let subtotDet = parseFloat(det.subtotal);
                        let subtotBsDet = tasaHistorica > 0 ? subtotDet * tasaHistorica : 0;
                        
                        html += `
                        <tr>
                            <td>${det.nombre_producto}</td>
                            <td>$${precioUSD.toFixed(2)}</td>
                            <td>${det.cantidad}</td>
                            <td>$${subtotDet.toFixed(2)}</td>
                        </tr>
                    `;
                    });

                    html += `
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="3" class="text-end"><strong>Subtotal USD:</strong></td>
                                <td>$${subtotalUSD.toFixed(2)}</td>
                            </tr>
                            ${tasaHistorica > 0 ? `
                            <tr>
                                <td colspan="3" class="text-end"><strong>Subtotal Bs:</strong></td>
                                <td>Bs. ${subtotalBs.toLocaleString('es-VE', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                            </tr>
                            <tr>
                                <td colspan="3" class="text-end"><strong>IVA (${porcentajeIVA}%) en Bs:</strong></td>
                                <td>Bs. ${ivaBs.toLocaleString('es-VE', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                            </tr>
                            ` : `
                            <tr>
                                <td colspan="3" class="text-end"><strong>IVA (${porcentajeIVA}%):</strong></td>
                                <td>$${impuestosUSD.toFixed(2)}</td>
                            </tr>
                            `}
                            <tr class="table-primary">
                                <td colspan="3" class="text-end"><strong>TOTAL USD:</strong></td>
                                <td><strong>$${totalUSD.toFixed(2)}</strong></td>
                            </tr>
                            ${tasaHistorica > 0 ? `
                            <tr class="totales-bs">
                                <td colspan="3" class="text-end"><strong>TOTAL Bs:</strong></td>
                                <td><strong>Bs. ${totalBs.toLocaleString('es-VE', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</strong></td>
                            </tr>
                            <tr>
                                <td colspan="4" class="text-end text-muted" style="font-size: 11px;">
                                    Tasa BCV histórica: ${tasaHistorica.toLocaleString('es-VE', {minimumFractionDigits: 2})} Bs/$
                                </td>
                            </tr>
                            ` : ''}
                        </tfoot>
                    </table>
                    
                    ${nota.observaciones ? `
                        <div class="mt-3" style="font-size: 12px;">
                            <strong>Observaciones:</strong> ${nota.observaciones}
                        </div>
                    ` : ''}
                    
                    <div class="text-center mt-4">
                        <p style="margin-bottom: 5px;">Atendido por: ${nota.usuario_nombre || 'N/A'}</p>
                        <p style="font-weight: bold; color: #ff8c00;">¡Gracias por su preferencia!</p>
                    </div>
                    
                    <div class="disclaimer">
                        <strong>AVISO LEGAL:</strong> Este documento es de uso interno y referencial únicamente. 
                        No constituye factura fiscal ni tiene validez tributaria según la normativa del SENIAT. 
                        La empresa emisora no se hace responsable del uso indebido de este comprobante. 
                        Para efectos fiscales, solicite su factura legal correspondiente.
                    </div>
                `;

                    $('#invoiceContent').html(html);
                } else {
                    $('#invoiceContent').html('<div class="alert alert-danger">Error al cargar la nota de venta</div>');
                }
            });
        });
    </script>
</body>

</html>
