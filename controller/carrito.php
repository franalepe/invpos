<?php
require_once __DIR__ . '/../model/Carrito.php';
require_once __DIR__ . '/../helpers/session_helper.php';

requireAuthJson();

class CarritoController
{
    private $carritoModel;

    public function __construct()
    {
        $this->carritoModel = new Carrito();
    }

    public function agregar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            jsonResponse(['success' => false, 'message' => 'Método no permitido'], 405);
        }
        requireCSRF();

        $productoId = (int)($_POST['producto_id'] ?? 0);
        $cantidad = isset($_POST['cantidad']) ? (int)$_POST['cantidad'] : 1;

        jsonResponse($this->carritoModel->agregarProducto($productoId, $cantidad));
    }

    public function actualizar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            jsonResponse(['success' => false, 'message' => 'Método no permitido'], 405);
        }
        requireCSRF();

        $productoId = (int)($_POST['producto_id'] ?? 0);
        $cantidad = (int)($_POST['cantidad'] ?? 0);

        jsonResponse($this->carritoModel->actualizarCantidad($productoId, $cantidad));
    }

    public function eliminar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            jsonResponse(['success' => false, 'message' => 'Método no permitido'], 405);
        }
        requireCSRF();

        $productoId = (int)($_POST['producto_id'] ?? 0);
        jsonResponse($this->carritoModel->eliminarProducto($productoId));
    }

    public function limpiar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            jsonResponse(['success' => false, 'message' => 'Método no permitido'], 405);
        }
        requireCSRF();

        jsonResponse($this->carritoModel->limpiarCarrito());
    }

    public function obtener()
    {
        jsonResponse([
            'success' => true,
            'carrito' => $this->carritoModel->getCarrito()
        ]);
    }

    public function validar()
    {
        jsonResponse($this->carritoModel->validarCarrito());
    }

    public function calcularTotal()
    {
        jsonResponse([
            'success' => true,
            'totales' => $this->carritoModel->calcularTotal()
        ]);
    }

    public function getCantidad()
    {
        jsonResponse([
            'success' => true,
            'cantidad' => $this->carritoModel->getCantidadProductos()
        ]);
    }
}

$carritoController = new CarritoController();
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'agregar':
        $carritoController->agregar();
        break;
    case 'actualizar':
        $carritoController->actualizar();
        break;
    case 'eliminar':
        $carritoController->eliminar();
        break;
    case 'limpiar':
        $carritoController->limpiar();
        break;
    case 'obtener':
        $carritoController->obtener();
        break;
    case 'validar':
        $carritoController->validar();
        break;
    case 'calcularTotal':
        $carritoController->calcularTotal();
        break;
    case 'getCantidad':
        $carritoController->getCantidad();
        break;
    default:
        jsonResponse(['success' => false, 'message' => 'Acción no válida'], 400);
}
