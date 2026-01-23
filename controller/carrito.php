<?php
require_once __DIR__ . "/../model/Carrito.php";
require_once __DIR__ . "/../helpers/session_helper.php";

class CarritoController
{
    private $carritoModel;

    public function __construct()
    {
        $this->carritoModel = new Carrito;
    }

    public function agregar()
    {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $productoId = htmlspecialchars(trim($_POST['producto_id']));
            $cantidad = isset($_POST['cantidad']) ? (int)$_POST['cantidad'] : 1;

            $result = $this->carritoModel->agregarProducto($productoId, $cantidad);

            header('Content-Type: application/json');
            echo json_encode($result);
        }
    }

    public function actualizar()
    {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $productoId = htmlspecialchars(trim($_POST['producto_id']));
            $cantidad = (int)$_POST['cantidad'];

            $result = $this->carritoModel->actualizarCantidad($productoId, $cantidad);

            header('Content-Type: application/json');
            echo json_encode($result);
        }
    }

    public function eliminar()
    {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $productoId = htmlspecialchars(trim($_POST['producto_id']));

            $result = $this->carritoModel->eliminarProducto($productoId);

            header('Content-Type: application/json');
            echo json_encode($result);
        }
    }

    public function limpiar()
    {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $result = $this->carritoModel->limpiarCarrito();

            header('Content-Type: application/json');
            echo json_encode($result);
        }
    }

    public function obtener()
    {
        $carrito = $this->carritoModel->getCarrito();

        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'carrito' => $carrito
        ]);
    }

    public function validar()
    {
        $validacion = $this->carritoModel->validarCarrito();

        header('Content-Type: application/json');
        echo json_encode($validacion);
    }

    public function calcularTotal()
    {
        $totales = $this->carritoModel->calcularTotal();

        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'totales' => $totales
        ]);
    }

    public function getCantidad()
    {
        $cantidad = $this->carritoModel->getCantidadProductos();

        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'cantidad' => $cantidad
        ]);
    }
}

// Instanciar controlador
$CarritoController = new CarritoController;

// Manejar peticiones
if (isset($_GET['action'])) {
    switch ($_GET['action']) {
        case 'agregar':
            $CarritoController->agregar();
            break;
        case 'actualizar':
            $CarritoController->actualizar();
            break;
        case 'eliminar':
            $CarritoController->eliminar();
            break;
        case 'limpiar':
            $CarritoController->limpiar();
            break;
        case 'obtener':
            $CarritoController->obtener();
            break;
        case 'validar':
            $CarritoController->validar();
            break;
        case 'calcularTotal':
            $CarritoController->calcularTotal();
            break;
        case 'getCantidad':
            $CarritoController->getCantidad();
            break;
        default:
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Acción no válida']);
    }
}
