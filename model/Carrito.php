<?php
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/Item.php';
require_once __DIR__ . '/Configuracion.php';

class Carrito
{
    private $db;
    private $itemModel;
    private $configModel;

    public function __construct()
    {
        $this->db = new DB;
        $this->itemModel = new Item;
        $this->configModel = new Configuracion;

        // Inicializar carrito en sesión si no existe
        if (!isset($_SESSION['carrito'])) {
            $_SESSION['carrito'] = [];
        }
    }

    // Agregar producto al carrito
    public function agregarProducto($productoId, $cantidad = 1)
    {
        // Verificar que el producto existe y tiene stock
        $producto = $this->itemModel->getItemById($productoId);
        if (!$producto) {
            return ['success' => false, 'message' => 'Producto no encontrado'];
        }

        // Verificar stock disponible
        $cantidadActual = isset($_SESSION['carrito'][$productoId]) ? $_SESSION['carrito'][$productoId] : 0;
        $cantidadTotal = $cantidadActual + $cantidad;

        if ($cantidadTotal > $producto->STOCK) {
            return ['success' => false, 'message' => 'Stock insuficiente'];
        }

        // Agregar o actualizar cantidad
        if (isset($_SESSION['carrito'][$productoId])) {
            $_SESSION['carrito'][$productoId] += $cantidad;
        } else {
            $_SESSION['carrito'][$productoId] = $cantidad;
        }

        return ['success' => true, 'message' => 'Producto agregado al carrito'];
    }

    // Actualizar cantidad de producto
    public function actualizarCantidad($productoId, $cantidad)
    {
        if ($cantidad <= 0) {
            return $this->eliminarProducto($productoId);
        }

        // Verificar stock disponible
        $producto = $this->itemModel->getItemById($productoId);
        if (!$producto || $cantidad > $producto->STOCK) {
            return ['success' => false, 'message' => 'Stock insuficiente'];
        }

        $_SESSION['carrito'][$productoId] = $cantidad;
        return ['success' => true, 'message' => 'Cantidad actualizada'];
    }

    // Eliminar producto del carrito
    public function eliminarProducto($productoId)
    {
        if (isset($_SESSION['carrito'][$productoId])) {
            unset($_SESSION['carrito'][$productoId]);
        }
        return ['success' => true, 'message' => 'Producto eliminado'];
    }

    // Limpiar todo el carrito
    public function limpiarCarrito()
    {
        $_SESSION['carrito'] = [];
        return ['success' => true, 'message' => 'Carrito limpiado'];
    }

    // Obtener productos del carrito con información completa
    public function getCarrito()
    {
        if (empty($_SESSION['carrito'])) {
            return [];
        }

        $productos = [];
        foreach ($_SESSION['carrito'] as $productoId => $cantidad) {
            $producto = $this->itemModel->getItemById($productoId);
            if ($producto) {
                $productoArray = (array) $producto;
                $productoArray['cantidad'] = $cantidad;
                $productoArray['subtotal'] = $producto->PRICE * $cantidad;
                $productos[] = $productoArray;
            }
        }

        return $productos;
    }

    // Validar carrito (verificar stock actual)
    public function validarCarrito()
    {
        $carrito = $this->getCarrito();
        $errores = [];

        if (empty($carrito)) {
            return ['valido' => false, 'errores' => ['El carrito está vacío']];
        }

        foreach ($carrito as $item) {
            // Verificar stock actual
            $productoActual = $this->itemModel->getItemById($item['ID']);
            if (!$productoActual) {
                $errores[] = "El producto '{$item['NAME']}' ya no está disponible";
                continue;
            }

            if ($item['cantidad'] > $productoActual->STOCK) {
                $errores[] = "Stock insuficiente para '{$item['NAME']}'. Disponible: {$productoActual->STOCK}, Solicitado: {$item['cantidad']}";
            }
        }

        return [
            'valido' => empty($errores),
            'errores' => $errores,
            'productos' => $carrito
        ];
    }

    // Calcular total del carrito
    public function calcularTotal()
    {
        $carrito = $this->getCarrito();
        $subtotal = 0;

        foreach ($carrito as $item) {
            $subtotal += $item['subtotal'];
        }

        $porcentajeIva = floatval($this->configModel->getConfig('impuesto_iva', 0));
        $impuestos = $subtotal * ($porcentajeIva / 100);
        $total = $subtotal + $impuestos;

        return [
            'subtotal' => $subtotal,
            'impuestos' => $impuestos,
            'total' => $total,
            'cantidad_productos' => count($carrito),
            'cantidad_items' => array_sum(array_column($carrito, 'cantidad'))
        ];
    }

    // Obtener cantidad de productos en carrito
    public function getCantidadProductos()
    {
        return array_sum($_SESSION['carrito']);
    }
}
