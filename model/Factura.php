<?php
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/Item.php';

class Factura
{
    private $db;
    private $itemModel;

    public function __construct()
    {
        $this->db = new DB;
        $this->itemModel = new Item;
    }

    // Crear factura completa con transacción
    public function createFactura($datosFactura, $productosCarrito)
    {
        try {
            // Iniciar transacción
            $this->db->beginTransaction();

            // Validar stock de todos los productos
            foreach ($productosCarrito as $producto) {
                $productoActual = $this->itemModel->getItemById($producto['ID']);
                if (!$productoActual || $productoActual->STOCK < $producto['cantidad']) {
                    throw new Exception("Stock insuficiente para {$producto['NAME']}");
                }
            }

            // Generar número de factura
            $numeroFactura = $this->generarNumeroFactura();

            // Insertar factura
            $this->db->query('
                INSERT INTO facturas (
                    numero_factura, cliente_nombre, cliente_documento, cliente_telefono,
                    cliente_email, cliente_direccion, subtotal, impuestos, total, 
                    tasa_bcv, porcentaje_iva, observaciones, usuario_id, usuario_nombre
                ) VALUES (
                    :numero_factura, :cliente_nombre, :cliente_documento, :cliente_telefono,
                    :cliente_email, :cliente_direccion, :subtotal, :impuestos, :total,
                    :tasa_bcv, :porcentaje_iva, :observaciones, :usuario_id, :usuario_nombre
                )
            ');

            $this->db->bind(':numero_factura', $numeroFactura);
            $this->db->bind(':cliente_nombre', $datosFactura['cliente_nombre']);
            $this->db->bind(':cliente_documento', $datosFactura['cliente_documento'] ?? '');
            $this->db->bind(':cliente_telefono', $datosFactura['cliente_telefono'] ?? '');
            $this->db->bind(':cliente_email', $datosFactura['cliente_email'] ?? '');
            $this->db->bind(':cliente_direccion', $datosFactura['cliente_direccion'] ?? '');
            $this->db->bind(':subtotal', $datosFactura['subtotal']);
            $this->db->bind(':impuestos', $datosFactura['impuestos']);
            $this->db->bind(':total', $datosFactura['total']);
            $this->db->bind(':tasa_bcv', $datosFactura['tasa_bcv'] ?? null);
            $this->db->bind(':porcentaje_iva', $datosFactura['porcentaje_iva'] ?? 0);
            $this->db->bind(':observaciones', $datosFactura['observaciones'] ?? '');
            $this->db->bind(':usuario_id', $datosFactura['usuario_id']);
            $this->db->bind(':usuario_nombre', $datosFactura['usuario_nombre'] ?? '');

            $this->db->execute();
            $idFactura = $this->db->lastInsertId();

            // Insertar detalles y actualizar stock
            foreach ($productosCarrito as $producto) {
                // Insertar detalle
                $this->db->query('
                    INSERT INTO factura_detalles (
                        id_factura, id_producto, codigo_producto, nombre_producto,
                        precio_unitario, cantidad, subtotal
                    ) VALUES (
                        :id_factura, :id_producto, :codigo_producto, :nombre_producto,
                        :precio_unitario, :cantidad, :subtotal
                    )
                ');

                $this->db->bind(':id_factura', $idFactura);
                $this->db->bind(':id_producto', $producto['ID']);
                $this->db->bind(':codigo_producto', $producto['CODE']);
                $this->db->bind(':nombre_producto', $producto['NAME']);
                $this->db->bind(':precio_unitario', $producto['PRICE']);
                $this->db->bind(':cantidad', $producto['cantidad']);
                $this->db->bind(':subtotal', $producto['subtotal']);
                $this->db->execute();

                // Decrementar stock
                if (!$this->itemModel->decreaseStock($producto['ID'], $producto['cantidad'])) {
                    throw new Exception("Error al actualizar stock de {$producto['NAME']}");
                }

                // Registrar en historial
                $historialData = [
                    'id_producto' => $producto['ID'],
                    'user_id' => $datosFactura['usuario_nombre'] ?? 'Sistema',
                    'nota' => "Venta - Factura #{$numeroFactura}",
                    'referencia' => $numeroFactura,
                    'stock_down' => $producto['cantidad']
                ];
                $this->itemModel->addToHistory($historialData);
            }

            // Confirmar transacción
            $this->db->commit();

            return [
                'success' => true,
                'id_factura' => $idFactura,
                'numero_factura' => $numeroFactura,
                'message' => 'Factura creada exitosamente'
            ];
        } catch (Exception $e) {
            // Revertir transacción
            $this->db->rollBack();
            return [
                'success' => false,
                'message' => 'Error al crear factura: ' . $e->getMessage()
            ];
        }
    }

    // Obtener factura por ID
    public function getFacturaById($id)
    {
        $this->db->query('
            SELECT f.*, u.userName as usuario_nombre
            FROM facturas f
            LEFT JOIN users u ON f.usuario_id = u.userId
            WHERE f.id_factura = :id
        ');
        $this->db->bind(':id', $id);
        return $this->db->single();
    }

    // Obtener detalles de factura
    public function getDetallesFactura($facturaId)
    {
        $this->db->query('SELECT * FROM factura_detalles WHERE id_factura = :id ORDER BY id_detalle');
        $this->db->bind(':id', $facturaId);
        return $this->db->resultSet();
    }

    // Listar facturas con filtros
    public function getFacturas($filtros = [])
    {
        $sql = '
            SELECT f.*, u.userName as usuario_nombre
            FROM facturas f
            LEFT JOIN users u ON f.usuario_id = u.userId
            WHERE 1=1
        ';
        $params = [];

        if (isset($filtros['fecha_desde']) && !empty($filtros['fecha_desde'])) {
            $sql .= ' AND DATE(f.fecha_creacion) >= :fecha_desde';
            $params['fecha_desde'] = $filtros['fecha_desde'];
        }

        if (isset($filtros['fecha_hasta']) && !empty($filtros['fecha_hasta'])) {
            $sql .= ' AND DATE(f.fecha_creacion) <= :fecha_hasta';
            $params['fecha_hasta'] = $filtros['fecha_hasta'];
        }

        if (isset($filtros['estado']) && !empty($filtros['estado'])) {
            $sql .= ' AND f.estado = :estado';
            $params['estado'] = $filtros['estado'];
        }

        if (isset($filtros['usuario_id']) && !empty($filtros['usuario_id'])) {
            $sql .= ' AND f.usuario_id = :usuario_id';
            $params['usuario_id'] = $filtros['usuario_id'];
        }

        $sql .= ' ORDER BY f.fecha_creacion DESC';

        if (isset($filtros['limit']) && $filtros['limit'] > 0) {
            $sql .= ' LIMIT :limit';
            $params['limit'] = $filtros['limit'];
        }

        $this->db->query($sql);
        foreach ($params as $key => $value) {
            $this->db->bind(":$key", $value);
        }

        return $this->db->resultSet();
    }

    // Anular factura y restaurar stock
    public function anularFactura($facturaId, $motivo = '', $usuarioNombre = 'Sistema')
    {
        try {
            $this->db->beginTransaction();

            // Obtener detalles de la factura
            $detalles = $this->getDetallesFactura($facturaId);

            // Restaurar stock de cada producto
            foreach ($detalles as $detalle) {
                $this->itemModel->increaseStock($detalle->id_producto, $detalle->cantidad);

                // Registrar en historial
                $historialData = [
                    'id_producto' => $detalle->id_producto,
                    'user_id' => $usuarioNombre,
                    'nota' => "Anulación de factura" . ($motivo ? " - $motivo" : ''),
                    'referencia' => "ANULACION-$facturaId",
                    'stock_up' => $detalle->cantidad
                ];
                $this->itemModel->addToHistory($historialData);
            }

            // Marcar factura como anulada
            $this->db->query("UPDATE facturas SET estado = 'anulada' WHERE id_factura = :id");
            $this->db->bind(':id', $facturaId);
            $this->db->execute();

            $this->db->commit();

            return ['success' => true, 'message' => 'Factura anulada exitosamente'];
        } catch (Exception $e) {
            $this->db->rollBack();
            return ['success' => false, 'message' => 'Error al anular factura: ' . $e->getMessage()];
        }
    }

    // Generar número único de factura (formato: YYYYMM0001)
    public function generarNumeroFactura()
    {
        $year = date('Y');
        $month = date('m');
        $prefix = $year . $month;

        // Buscar el último número de factura del mes
        $this->db->query("
            SELECT numero_factura 
            FROM facturas 
            WHERE numero_factura LIKE :prefix 
            ORDER BY id_factura DESC 
            LIMIT 1
        ");
        $this->db->bind(':prefix', $prefix . '%');
        $lastFactura = $this->db->single();

        if ($lastFactura) {
            $lastNumber = (int)substr($lastFactura->numero_factura, -4);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return $prefix . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
    }
}
