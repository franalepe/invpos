<?php
require_once __DIR__ . "/../model/Factura.php";
require_once __DIR__ . "/../model/Carrito.php";
require_once __DIR__ . "/../model/Configuracion.php";
require_once __DIR__ . "/../helpers/session_helper.php";
require_once __DIR__ . "/../helpers/format_helper.php";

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
                flash('factura', 'Debe iniciar sesión para crear facturas', 'alert alert-warning');
                redirect('../view/login.php');
                return;
            }

            // Verificar qué tipo de cliente se está procesando
            $clienteId = $_POST['cliente_id'] ?? '';

            if ($clienteId !== '' && $clienteId !== 'nuevo') {
                // Cliente existente: obtener datos de la BD
                require_once __DIR__ . '/../model/Cliente.php';
                $clienteModel = new Cliente();
                $cliente = $clienteModel->getClienteById($clienteId);

                if (!$cliente) {
                    flash('factura', 'Cliente no encontrado', 'alert alert-danger');
                    redirect('../view/nueva_venta.php');
                    return;
                }

                $clienteNombre = $cliente->nombre;
                $clienteDocumento = $cliente->documento ?? '';
                $clienteTelefono = $cliente->telefono ?? '';
                $clienteEmail = $cliente->email ?? '';
                $clienteDireccion = $cliente->direccion ?? '';
            } else {
                // Cliente nuevo: obtener datos del formulario
                $clienteNombre = htmlspecialchars(trim($_POST['cliente_nombre'] ?? ''));
                $clienteDocumento = htmlspecialchars(trim($_POST['cliente_documento'] ?? ''));
                $clienteTelefono = htmlspecialchars(trim($_POST['cliente_telefono'] ?? ''));
                $clienteEmail = htmlspecialchars(trim($_POST['cliente_email'] ?? ''));
                $clienteDireccion = htmlspecialchars(trim($_POST['cliente_direccion'] ?? ''));

                // Validar nombre obligatorio
                if (empty($clienteNombre)) {
                    flash('factura', 'El nombre del cliente es obligatorio', 'alert alert-warning');
                    redirect('../view/nueva_venta.php');
                    return;
                }
            }

            $observaciones = htmlspecialchars(trim($_POST['observaciones'] ?? ''));

            // Si es un cliente nuevo y se marcó la opción de guardar, registrarlo en la BD
            if ($clienteId === 'nuevo' && isset($_POST['guardar_cliente']) && $_POST['guardar_cliente'] == '1') {
                require_once __DIR__ . '/../model/Cliente.php';
                $clienteModel = new Cliente();

                $datosCliente = [
                    'nombre' => $clienteNombre,
                    'documento' => $clienteDocumento,
                    'telefono' => $clienteTelefono,
                    'email' => $clienteEmail,
                    'direccion' => $clienteDireccion
                ];

                $nuevoClienteId = $clienteModel->addCliente($datosCliente);

                if ($nuevoClienteId) {
                    // Cliente guardado exitosamente
                    // Podríamos usar este ID si quisiéramos, pero no es necesario
                }
            }

            // Obtener carrito
            $carrito = $this->carritoModel->getCarrito();
            if (empty($carrito)) {
                flash('factura', 'El carrito está vacío', 'alert alert-warning');
                redirect('../view/factura.php');
                return;
            }

            // Validar carrito
            $validacion = $this->carritoModel->validarCarrito();
            if (!$validacion['valido']) {
                flash('factura', 'Error: ' . implode(', ', $validacion['errores']), 'alert alert-danger');
                redirect('../view/factura.php');
                return;
            }

            // Calcular totales
            $totales = $this->carritoModel->calcularTotal();

            // Preparar datos de factura
            $datosFactura = [
                'cliente_nombre' => $clienteNombre,
                'cliente_documento' => $clienteDocumento,
                'cliente_telefono' => $clienteTelefono,
                'cliente_email' => $clienteEmail,
                'cliente_direccion' => $clienteDireccion,
                'subtotal' => $totales['subtotal'],
                'impuestos' => 0,
                'total' => $totales['total'],
                'observaciones' => $observaciones,
                'usuario_id' => getUserId(),
                'usuario_nombre' => getUserName()
            ];

            // Crear factura
            $result = $this->facturaModel->createFactura($datosFactura, $carrito);

            if ($result['success']) {
                // Limpiar carrito
                $this->carritoModel->limpiarCarrito();

                flash('factura', 'Factura creada exitosamente: ' . $result['numero_factura'], 'alert alert-success');
                redirect('../view/imprimir_nota.php?id=' . $result['id_factura']);
            } else {
                flash('factura', $result['message'], 'alert alert-danger');
                redirect('../view/factura.php');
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
