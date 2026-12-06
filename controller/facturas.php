<?php
require_once __DIR__ . '/../model/Factura.php';
require_once __DIR__ . '/../model/Carrito.php';
require_once __DIR__ . '/../model/Configuracion.php';
require_once __DIR__ . '/../helpers/session_helper.php';
require_once __DIR__ . '/../helpers/format_helper.php';
require_once __DIR__ . '/../helpers/bcv_rate.php';
require_once __DIR__ . '/../helpers/audit_log.php';

class FacturaController
{
    private $facturaModel;
    private $carritoModel;
    private $configModel;

    public function __construct()
    {
        $db = new DB();
        $this->facturaModel = new Factura($db);
        $this->carritoModel = new Carrito($db);
        $this->configModel = new Configuracion($db);
    }

    public function procesar()
    {
        requireLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('../view/nueva_venta.php');
        }
        requireCSRF();

        $clienteNombre = trim($_POST['cliente_nombre'] ?? '');
        $tipoDocumento = trim($_POST['tipo_documento'] ?? 'V');
        if (!in_array($tipoDocumento, ['V', 'E', 'J', 'G', 'P', 'SC'], true)) {
            $tipoDocumento = 'V';
        }
        $clienteDocumento = trim($_POST['cliente_documento'] ?? '');
        $clienteTelefono = trim($_POST['cliente_telefono'] ?? '');
        $clienteEmail = trim($_POST['cliente_email'] ?? '');
        $clienteDireccion = trim($_POST['cliente_direccion'] ?? '');
        $observaciones = trim($_POST['observaciones'] ?? '');

        if ($clienteNombre === '' || strlen($clienteNombre) > 255) {
            flash('venta', 'El nombre del cliente es obligatorio (máximo 255 caracteres)', 'alert alert-warning');
            redirect('../view/nueva_venta.php');
        }

        if ($clienteEmail !== '' && !filter_var($clienteEmail, FILTER_VALIDATE_EMAIL)) {
            flash('venta', 'El correo electrónico del cliente no es válido', 'alert alert-warning');
            redirect('../view/nueva_venta.php');
        }

        $validacion = $this->carritoModel->validarCarrito();
        if (!$validacion['valido']) {
            flash('venta', 'Error: ' . implode(', ', $validacion['errores']), 'alert alert-danger');
            redirect('../view/nueva_venta.php');
        }

        $carrito = $validacion['productos'];
        $totales = $this->carritoModel->calcularTotal();

        $bcvData = BCVRate::getRate();
        $tasaBCV = $bcvData['success'] ? floatval($bcvData['rate']) : 0.0;
        $porcentajeIVA = floatval($this->configModel->getConfig('impuesto_iva', 16));

        if ($tipoDocumento === 'SC') {
            $docFormateado = $clienteDocumento !== '' ? 'SC-' . $clienteDocumento : 'SC';
        } else {
            $docFormateado = $clienteDocumento !== '' ? $tipoDocumento . '-' . $clienteDocumento : '';
        }

        $datosFactura = [
            'cliente_nombre' => $clienteNombre,
            'cliente_documento' => $docFormateado,
            'cliente_telefono' => substr($clienteTelefono, 0, 50),
            'cliente_email' => substr($clienteEmail, 0, 100),
            'cliente_direccion' => $clienteDireccion,
            'subtotal' => $totales['subtotal'],
            'impuestos' => $totales['impuestos'],
            'total' => $totales['total'],
            'tasa_bcv' => $tasaBCV > 0 ? $tasaBCV : null,
            'porcentaje_iva' => $porcentajeIVA,
            'observaciones' => $observaciones,
            'usuario_id' => getUserId(),
            'usuario_nombre' => getUserName()
        ];

        $result = $this->facturaModel->createFactura($datosFactura, $carrito);

        if ($result['success']) {
            $this->carritoModel->limpiarCarrito();

            $guardarCliente = isset($_POST['guardar_cliente']) && $_POST['guardar_cliente'] == '1';
            $clienteIdExistente = !empty($_POST['cliente_id']) ? (int)$_POST['cliente_id'] : 0;

            if ($guardarCliente && $clienteIdExistente === 0 && $clienteNombre !== '') {
                require_once __DIR__ . '/../model/Cliente.php';
                $clienteModel = new Cliente();
                $nuevoClienteId = $clienteModel->addCliente([
                    'nombre' => $clienteNombre,
                    'tipo_documento' => $tipoDocumento,
                    'documento' => substr($clienteDocumento, 0, 50),
                    'telefono' => substr($clienteTelefono, 0, 50),
                    'email' => substr($clienteEmail, 0, 100),
                    'direccion' => $clienteDireccion
                ]);
                if ($nuevoClienteId) {
                    AuditLog::log('CREATE', 'Cliente registrado desde venta: ' . $clienteNombre, 'clientes', $nuevoClienteId);
                }
            }

            AuditLog::log(
                'SALE',
                'Nota de venta creada: NV-' . $result['numero_factura'] . ' por $' . number_format($totales['total'], 2),
                'facturas',
                $result['id_factura']
            );
            flash('venta', 'Nota de venta creada exitosamente: NV-' . $result['numero_factura'], 'alert alert-success');
            redirect('../view/nueva_venta.php?nota_id=' . (int)$result['id_factura']);
        }

        flash('venta', $result['message'], 'alert alert-danger');
        redirect('../view/nueva_venta.php');
    }

    public function ver()
    {
        requireAuthJson();
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $factura = $id > 0 ? $this->facturaModel->getFacturaById($id) : null;

        if ($factura) {
            $detalles = $this->facturaModel->getDetallesFactura($id);
            jsonResponse([
                'success' => true,
                'factura' => $factura,
                'detalles' => $detalles
            ]);
        }

        jsonResponse([
            'success' => false,
            'message' => 'Nota de venta no encontrada'
        ], 404);
    }

    public function listar()
    {
        requireAuthJson();
        $filtros = [];

        if (!empty($_GET['fecha_desde']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['fecha_desde'])) {
            $filtros['fecha_desde'] = $_GET['fecha_desde'];
        }
        if (!empty($_GET['fecha_hasta']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['fecha_hasta'])) {
            $filtros['fecha_hasta'] = $_GET['fecha_hasta'];
        }
        if (!empty($_GET['estado']) && in_array($_GET['estado'], ['activa', 'anulada'], true)) {
            $filtros['estado'] = $_GET['estado'];
        }
        if (!empty($_GET['usuario_id'])) {
            $filtros['usuario_id'] = (int)$_GET['usuario_id'];
        }
        if (!empty($_GET['limit'])) {
            $filtros['limit'] = max(1, min(1000, (int)$_GET['limit']));
        }

        jsonResponse([
            'success' => true,
            'facturas' => $this->facturaModel->getFacturas($filtros)
        ]);
    }

    public function anular()
    {
        requireLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('../view/facturas.php');
        }
        requireCSRF();

        if (!isAdmin()) {
            if (isAjaxRequest()) {
                jsonResponse(['success' => false, 'message' => 'No tiene permisos para anular notas de venta'], 403);
            }
            flash('venta', 'No tiene permisos para anular notas de venta', 'alert alert-danger');
            redirect('../view/facturas.php');
        }

        $facturaId = (int)($_POST['factura_id'] ?? 0);
        $motivo = trim($_POST['motivo'] ?? '');

        if ($facturaId <= 0 || $motivo === '') {
            if (isAjaxRequest()) {
                jsonResponse(['success' => false, 'message' => 'Debe indicar un motivo de anulación válido']);
            }
            flash('venta', 'Debe indicar un motivo de anulación válido', 'alert alert-warning');
            redirect('../view/facturas.php');
        }

        $result = $this->facturaModel->anularFactura($facturaId, $motivo, getUserName());

        if ($result['success']) {
            AuditLog::log('CANCEL_SALE', "Nota de venta anulada (ID: $facturaId). Motivo: $motivo", 'facturas', $facturaId);
            if (isAjaxRequest()) {
                jsonResponse(['success' => true, 'message' => 'Nota de venta anulada exitosamente']);
            }
            flash('venta', 'Nota de venta anulada exitosamente', 'alert alert-success');
        } else {
            if (isAjaxRequest()) {
                jsonResponse(['success' => false, 'message' => $result['message']]);
            }
            flash('venta', $result['message'], 'alert alert-danger');
        }

        redirect('../view/facturas.php');
    }

    public function imprimir()
    {
        requireAuthJson();
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $factura = $id > 0 ? $this->facturaModel->getFacturaById($id) : null;

        if ($factura) {
            $detalles = $this->facturaModel->getDetallesFactura($id);
            $empresa = $this->configModel->getEmpresaConfig();

            jsonResponse([
                'success' => true,
                'factura' => $factura,
                'detalles' => $detalles,
                'empresa' => $empresa
            ]);
        }

        jsonResponse([
            'success' => false,
            'message' => 'Nota de venta no encontrada'
        ], 404);
    }
}

$facturaController = new FacturaController();
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'procesar':
        $facturaController->procesar();
        break;
    case 'ver':
        $facturaController->ver();
        break;
    case 'listar':
        $facturaController->listar();
        break;
    case 'anular':
        $facturaController->anular();
        break;
    case 'imprimir':
        $facturaController->imprimir();
        break;
    default:
        requireLogin();
        redirect('../view/facturas.php');
}
