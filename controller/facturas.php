<?php
require_once __DIR__ . "/../model/Factura.php";
require_once __DIR__ . "/../model/Carrito.php";
require_once __DIR__ . "/../model/Configuracion.php";
require_once __DIR__ . "/../helpers/session_helper.php";
require_once __DIR__ . "/../helpers/format_helper.php";
require_once __DIR__ . "/../helpers/audit_log.php";

class FacturaController
{
    private $facturaModel;
    private $carritoModel;
    private $configModel;

    public function __construct()
    {
        $this->facturaModel = new Factura;
        $this->carritoModel = new Carrito;
        $this->configModel = new Configuracion;
    }

   public function procesar()
    {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            // Verificar que el usuario esté logueado
            if (!isLoggedIn()) {
                flash('venta', 'Debe iniciar sesión para crear notas de venta', 'alert alert-warning');
                redirect('../view/login.php');
                return;
            }

            // Obtener datos del cliente
            $clienteNombre = htmlspecialchars(trim($_POST['cliente_nombre']));
            $tipoDocumento = htmlspecialchars(trim($_POST['tipo_documento'] ?? 'V'));
            $clienteDocumento = htmlspecialchars(trim($_POST['cliente_documento'] ?? ''));
            $clienteTelefono = htmlspecialchars(trim($_POST['cliente_telefono'] ?? ''));
            $clienteEmail = htmlspecialchars(trim($_POST['cliente_email'] ?? ''));
            $clienteDireccion = htmlspecialchars(trim($_POST['cliente_direccion'] ?? ''));
            $observaciones = htmlspecialchars(trim($_POST['observaciones'] ?? ''));
            
            // Obtener tasa BCV e IVA del formulario (históricos)
            $tasaBCV = floatval($_POST['tasa_bcv'] ?? 0);
            $porcentajeIVA = floatval($_POST['porcentaje_iva'] ?? 0);

            // Validar datos obligatorios
            if (empty($clienteNombre)) {
                flash('venta', 'El nombre del cliente es obligatorio', 'alert alert-warning');
                redirect('../view/nueva_venta.php');
                return;
            }

            // Obtener carrito
            $carrito = $this->carritoModel->getCarrito();
            if (empty($carrito)) {
                flash('venta', 'El carrito está vacío', 'alert alert-warning');
                redirect('../view/nueva_venta.php');
                return;
            }

            // Validar carrito
            $validacion = $this->carritoModel->validarCarrito();
            if (!$validacion['valido']) {
                flash('venta', 'Error: ' . implode(', ', $validacion['errores']), 'alert alert-danger');
                redirect('../view/nueva_venta.php');
                return;
            }

            // Calcular totales
            $totales = $this->carritoModel->calcularTotal();

            // Preparar datos de nota de venta
            $datosFactura = [
                'cliente_nombre' => $clienteNombre,
                'cliente_documento' => $tipoDocumento . '-' . $clienteDocumento,
                'cliente_telefono' => $clienteTelefono,
                'cliente_email' => $clienteEmail,
                'cliente_direccion' => $clienteDireccion,
                'subtotal' => $totales['subtotal'],
                'impuestos' => 0,
                'total' => $totales['total'],
                'tasa_bcv' => $tasaBCV,
                'porcentaje_iva' => $porcentajeIVA,
                'observaciones' => $observaciones,
                'usuario_id' => getUserId(),
                'usuario_nombre' => getUserName()
            ];

            // Crear nota de venta
            $result = $this->facturaModel->createFactura($datosFactura, $carrito);

            if ($result['success']) {
                // Limpiar carrito
                $this->carritoModel->limpiarCarrito();

                // Guardar cliente para futuras compras si se marcó el checkbox
                $guardarCliente = isset($_POST['guardar_cliente']) && $_POST['guardar_cliente'] == '1';
                $clienteIdExistente = !empty($_POST['cliente_id']) ? intval($_POST['cliente_id']) : 0;
                
                if ($guardarCliente && $clienteIdExistente == 0 && !empty($clienteNombre)) {
                    require_once __DIR__ . "/../model/Cliente.php";
                    $clienteModel = new Cliente();
                    $clienteData = [
                        'nombre' => $clienteNombre,
                        'tipo_documento' => $tipoDocumento,
                        'documento' => $clienteDocumento,
                        'telefono' => $clienteTelefono,
                        'email' => $clienteEmail,
                        'direccion' => $clienteDireccion
                    ];
                    $clienteModel->addCliente($clienteData);
                }

                AuditLog::log('SALE', "Nota de venta creada exitosamente: NV-" . $result['numero_factura'] . " por $" . number_format($totales['total'], 2), 'facturas', $result['id_factura']);
                flash('venta', 'Nota de venta creada exitosamente: NV-' . $result['numero_factura'], 'alert alert-success');
                // Redirigir a vista previa integrada
                redirect('../view/nueva_venta.php?nota_id=' . $result['id_factura']);
            } else {
                flash('venta', $result['message'], 'alert alert-danger');
                redirect('../view/nueva_venta.php');
            }
        }
    }

    public function ver()
    {
        if (isset($_GET['id'])) {
            $id = htmlspecialchars(trim($_GET['id']));
            $factura = $this->facturaModel->getFacturaById($id);

            if ($factura) {
                $detalles = $this->facturaModel->getDetallesFactura($id);

                header('Content-Type: application/json');
                echo json_encode([
                    'success' => true,
                    'factura' => $factura,
                    'detalles' => $detalles
                ]);
            } else {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => false,
                    'message' => 'Factura no encontrada'
                ]);
            }
        }
    }

    public function listar()
    {
        $filtros = [];

        if (isset($_GET['fecha_desde'])) {
            $filtros['fecha_desde'] = htmlspecialchars(trim($_GET['fecha_desde']));
        }
        if (isset($_GET['fecha_hasta'])) {
            $filtros['fecha_hasta'] = htmlspecialchars(trim($_GET['fecha_hasta']));
        }
        if (isset($_GET['estado'])) {
            $filtros['estado'] = htmlspecialchars(trim($_GET['estado']));
        }
        if (isset($_GET['usuario_id'])) {
            $filtros['usuario_id'] = htmlspecialchars(trim($_GET['usuario_id']));
        }
        if (isset($_GET['limit'])) {
            $filtros['limit'] = (int)$_GET['limit'];
        }

        $facturas = $this->facturaModel->getFacturas($filtros);

        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'facturas' => $facturas
        ]);
    }

    public function anular()
    {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            // Verificar permisos (solo admin puede anular)
            if (!isAdmin()) {
                flash('factura', 'No tiene permisos para anular facturas', 'alert alert-danger');
                redirect('../view/facturas.php');
                return;
            }

            $facturaId = htmlspecialchars(trim($_POST['factura_id']));
            $motivo = htmlspecialchars(trim($_POST['motivo'] ?? ''));

            $result = $this->facturaModel->anularFactura($facturaId, $motivo, getUserName());

            if ($result['success']) {
                AuditLog::log('CANCEL_SALE', "Nota de venta anulada (ID: $facturaId). Motivo: $motivo", 'facturas', $facturaId);
                flash('factura', 'Factura anulada exitosamente', 'alert alert-success');
                redirect('../view/facturas.php');
            } else {
                flash('factura', $result['message'], 'alert alert-danger');
                redirect('../view/facturas.php');
            }
        }
    }

    public function imprimir()
    {
        if (isset($_GET['id'])) {
            $id = htmlspecialchars(trim($_GET['id']));
            $factura = $this->facturaModel->getFacturaById($id);

            if ($factura) {
                $detalles = $this->facturaModel->getDetallesFactura($id);
                $empresa = $this->configModel->getEmpresaConfig();

                header('Content-Type: application/json');
                echo json_encode([
                    'success' => true,
                    'factura' => $factura,
                    'detalles' => $detalles,
                    'empresa' => $empresa
                ]);
            } else {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => false,
                    'message' => 'Factura no encontrada'
                ]);
            }
        }
    }
}

// Instanciar controlador
$FacturaController = new FacturaController;

// Manejar peticiones
if (isset($_GET['action'])) {
    switch ($_GET['action']) {
        case 'procesar':
            $FacturaController->procesar();
            break;
        case 'ver':
            $FacturaController->ver();
            break;
        case 'listar':
            $FacturaController->listar();
            break;
        case 'anular':
            $FacturaController->anular();
            break;
        case 'imprimir':
            $FacturaController->imprimir();
            break;
        default:
            redirect('../view/facturas.php');
    }
}
