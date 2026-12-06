<?php
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/Item.php';
require_once __DIR__ . '/Configuracion.php';

class Carrito
{
    private $db;
    private $itemModel;
    private $configModel;

    public function __construct(?DB $db = null)
    {
        $this->db = $db ?? new DB();
        $this->itemModel = new Item($this->db);
        $this->configModel = new Configuracion($this->db);

        if (!isset($_SESSION['carrito']) || !is_array($_SESSION['carrito'])) {
            $_SESSION['carrito'] = [];
        }
    }

    public function agregarProducto($productoId, $cantidad = 1)
    {
        $productoId = (int)$productoId;
        $cantidad = (int)$cantidad;

        if ($productoId <= 0 || $cantidad <= 0) {
            return ['success' => false, 'message' => 'Cantidad inválida'];
        }

        $producto = $this->itemModel->getItemById($productoId);
        if (!$producto) {
            return ['success' => false, 'message' => 'Producto no encontrado'];
        }

        $cantidadActual = isset($_SESSION['carrito'][$productoId]) ? (int)$_SESSION['carrito'][$productoId] : 0;
        $cantidadTotal = $cantidadActual + $cantidad;

        if ($cantidadTotal > (int)$producto->STOCK) {
            return ['success' => false, 'message' => 'Stock insuficiente'];
        }

        $_SESSION['carrito'][$productoId] = $cantidadTotal;
        return ['success' => true, 'message' => 'Producto agregado al carrito'];
    }

    public function actualizarCantidad($productoId, $cantidad)
    {
        $productoId = (int)$productoId;
        $cantidad = (int)$cantidad;

        if ($cantidad <= 0) {
            return $this->eliminarProducto($productoId);
        }

        $producto = $this->itemModel->getItemById($productoId);
        if (!$producto || $cantidad > (int)$producto->STOCK) {
            return ['success' => false, 'message' => 'Stock insuficiente'];
        }

        $_SESSION['carrito'][$productoId] = $cantidad;
        return ['success' => true, 'message' => 'Cantidad actualizada'];
    }

    public function eliminarProducto($productoId)
    {
        $productoId = (int)$productoId;
        unset($_SESSION['carrito'][$productoId]);
        return ['success' => true, 'message' => 'Producto eliminado'];
    }

    public function limpiarCarrito()
    {
        $_SESSION['carrito'] = [];
        return ['success' => true, 'message' => 'Carrito limpiado'];
    }

    public function getCarrito()
    {
        if (empty($_SESSION['carrito'])) {
            return [];
        }

        $productos = [];
        foreach ($_SESSION['carrito'] as $productoId => $cantidad) {
            $producto = $this->itemModel->getItemById((int)$productoId);
            if ($producto) {
                $cantidad = (int)$cantidad;
                $productoArray = (array)$producto;
                $productoArray['cantidad'] = $cantidad;
                $productoArray['subtotal'] = (float)$producto->PRICE * $cantidad;
                $productos[] = $productoArray;
            }
        }

        return $productos;
    }

    public function validarCarrito()
    {
        if (empty($_SESSION['carrito'])) {
            return ['valido' => false, 'errores' => ['El carrito está vacío'], 'productos' => []];
        }

        $productos = [];
        $errores = [];

        foreach ($_SESSION['carrito'] as $productoId => $cantidad) {
            $cantidad = (int)$cantidad;
            $productoActual = $this->itemModel->getItemById((int)$productoId);

            if (!$productoActual) {
                $errores[] = "Un producto del carrito (ID {$productoId}) ya no está disponible";
                continue;
            }

            if ($cantidad <= 0 || $cantidad > (int)$productoActual->STOCK) {
                $errores[] = "Stock insuficiente para '{$productoActual->NAME}'. Disponible: {$productoActual->STOCK}, Solicitado: {$cantidad}";
            }

            $productoArray = (array)$productoActual;
            $productoArray['cantidad'] = $cantidad;
            $productoArray['subtotal'] = (float)$productoActual->PRICE * $cantidad;
            $productos[] = $productoArray;
        }

        return [
            'valido' => empty($errores),
            'errores' => $errores,
            'productos' => $productos
        ];
    }

    public function calcularTotal()
    {
        $carrito = $this->getCarrito();
        $subtotal = 0.0;

        foreach ($carrito as $item) {
            $subtotal += (float)$item['subtotal'];
        }

        $porcentajeIva = floatval($this->configModel->getConfig('impuesto_iva', 16));
        $impuestos = $subtotal * ($porcentajeIva / 100);
        $total = $subtotal + $impuestos;

        return [
            'subtotal' => $subtotal,
            'impuestos' => $impuestos,
            'total' => $total,
            'porcentaje_iva' => $porcentajeIva,
            'cantidad_productos' => count($carrito),
            'cantidad_items' => array_sum(array_column($carrito, 'cantidad'))
        ];
    }

    public function getCantidadProductos()
    {
        return array_sum($_SESSION['carrito']);
    }
}
