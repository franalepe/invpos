<?php
require_once __DIR__ . '/../helpers/session_helper.php';
requireLogin();

if (!isset($_GET['id'])) {
    redirect('facturas.php');
}

$facturaId = htmlspecialchars($_GET['id']);
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Factura</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print {
            .no-print {
                display: none;
            }
        }

        .invoice-box {
            max-width: 800px;
            margin: auto;
            padding: 30px;
            border: 1px solid #eee;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.15);
            font-size: 16px;
            line-height: 24px;
            font-family: 'Helvetica Neue', 'Helvetica', Helvetica, Arial, sans-serif;
            color: #555;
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
        $(document).ready(function() {
            $.get(`../controller/facturas.php?action=imprimir&id=<?php echo $facturaId; ?>`, function(response) {
                if (response.success) {
                    let factura = response.factura;
                    let detalles = response.detalles;
                    let empresa = response.empresa;

                    let html = `
                    <table style="width: 100%;">
                        <tr>
                            <td style="width: 50%;">
                                <h2>${empresa.nombre}</h2>
                                <p>
                                    ${empresa.direccion}<br>
                                    Tel: ${empresa.telefono}<br>
                                    Email: ${empresa.email}
                                </p>
                            </td>
                            <td style="width: 50%; text-align: right;">
                                <h3>FACTURA</h3>
                                <p>
                                    <strong>#${factura.numero_factura}</strong><br>
                                    Fecha: ${new Date(factura.fecha_creacion).toLocaleDateString()}<br>
                                    Estado: ${factura.estado === 'activa' ? 'ACTIVA' : 'ANULADA'}
                                </p>
                            </td>
                        </tr>
                    </table>
                    
                    <hr>
                    
                    <table style="width: 100%; margin-bottom: 20px;">
                        <tr>
                            <td>
                                <h5>Cliente:</h5>
                                <p>
                                    <strong>${factura.cliente_nombre}</strong><br>
                                    ${factura.cliente_documento ? 'Doc: ' + factura.cliente_documento + '<br>' : ''}
                                    ${factura.cliente_telefono ? 'Tel: ' + factura.cliente_telefono + '<br>' : ''}
                                    ${factura.cliente_email ? 'Email: ' + factura.cliente_email : ''}
                                </p>
                            </td>
                        </tr>
                    </table>
                    
                    <table class="table table-bordered">
                        <thead class="table-light">
                            <tr>
                                <th>Producto</th>
                                <th>Precio Unit.</th>
                                <th>Cantidad</th>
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
                                <td>$${parseFloat(factura.subtotal).toFixed(2)}</td>
                            </tr>
                            <tr>
                                <td colspan="3" class="text-end"><strong>Impuestos (${empresa.impuesto_iva}%):</strong></td>
                                <td>$${parseFloat(factura.impuestos).toFixed(2)}</td>
                            </tr>
                            <tr class="table-primary">
                                <td colspan="3" class="text-end"><h5>TOTAL:</h5></td>
                                <td><h5>$${parseFloat(factura.total).toFixed(2)}</h5></td>
                            </tr>
                        </tfoot>
                    </table>
                    
                    ${factura.observaciones ? `
                        <div class="mt-3">
                            <strong>Observaciones:</strong>
                            <p>${factura.observaciones}</p>
                        </div>
                    ` : ''}
                    
                    <div class="text-center mt-5">
                        <p class="text-muted">Atendido por: ${factura.usuario_nombre || 'N/A'}</p>
                        <p class="text-muted">¡Gracias por su compra!</p>
                    </div>
                `;

                    $('#invoiceContent').html(html);
                } else {
                    $('#invoiceContent').html('<div class="alert alert-danger">Error al cargar la factura</div>');
                }
            });
        });
    </script>
</body>

</html>