<?php
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/Item.php';

class Factura
{
    private $db;
    private $itemModel;

    public function __construct(?DB $db = null)
    {
        $this->db = $db ?? new DB();
        $this->itemModel = new Item($this->db);
    }

    public function createFactura($datosFactura, $productosCarrito)
    {
        try {
            $this->db->beginTransaction();

            foreach ($productosCarrito as $producto) {
                $productoActual = $this->itemModel->getItemById($producto['ID']);
                if (!$productoActual || (int)$productoActual->STOCK < (int)$producto['cantidad']) {
                    throw new Exception("Stock insuficiente para {$producto['NAME']}");
                }
            }

            $numeroFactura = $this->generarNumeroFactura();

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
            $this->db->bind(':usuario_id', (int)$datosFactura['usuario_id'], PDO::PARAM_INT);
            $this->db->bind(':usuario_nombre', $datosFactura['usuario_nombre'] ?? '');

            $this->db->execute();
            $idFactura = $this->db->lastInsertId();

            foreach ($productosCarrito as $producto) {
                $this->db->query('
                    INSERT INTO factura_detalles (
                        id_factura, id_producto, codigo_producto, nombre_producto,
                        precio_unitario, cantidad, subtotal
                    ) VALUES (
                        :id_factura, :id_producto, :codigo_producto, :nombre_producto,
                        :precio_unitario, :cantidad, :subtotal
                    )
                ');

                $this->db->bind(':id_factura', (int)$idFactura, PDO::PARAM_INT);
                $this->db->bind(':id_producto', (int)$producto['ID'], PDO::PARAM_INT);
                $this->db->bind(':codigo_producto', $producto['CODE']);
                $this->db->bind(':nombre_producto', $producto['NAME']);
                $this->db->bind(':precio_unitario', $producto['PRICE']);
                $this->db->bind(':cantidad', (int)$producto['cantidad'], PDO::PARAM_INT);
                $this->db->bind(':subtotal', $producto['subtotal']);
                $this->db->execute();

                if (!$this->itemModel->decreaseStock($producto['ID'], $producto['cantidad'])) {
                    throw new Exception("Error al descontar stock de {$producto['NAME']}");
                }

                $this->itemModel->addToHistory([
                    'id_producto' => $producto['ID'],
                    'user_id' => $datosFactura['usuario_nombre'] ?? 'Sistema',
                    'nota' => "Venta - Nota #{$numeroFactura}",
                    'referencia' => $numeroFactura,
                    'stock_down' => $producto['cantidad']
                ]);
            }

            $this->db->commit();

            return [
                'success' => true,
                'id_factura' => $idFactura,
                'numero_factura' => $numeroFactura,
                'message' => 'Nota de venta creada exitosamente'
            ];
        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return [
                'success' => false,
                'message' => 'Error al crear nota de venta: ' . $e->getMessage()
            ];
        }
    }

    public function getFacturaById($id)
    {
        $this->db->query('
            SELECT f.*, COALESCE(u.userName, f.usuario_nombre) AS usuario_nombre
            FROM facturas f
            LEFT JOIN users u ON f.usuario_id = u.userId
            WHERE f.id_factura = :id
        ');
        $this->db->bind(':id', (int)$id, PDO::PARAM_INT);
        return $this->db->single();
    }

    public function getDetallesFactura($facturaId)
    {
        $this->db->query('SELECT * FROM factura_detalles WHERE id_factura = :id ORDER BY id_detalle');
        $this->db->bind(':id', (int)$facturaId, PDO::PARAM_INT);
        return $this->db->resultSet();
    }

    public function getFacturas($filtros = [])
    {
        $sql = '
            SELECT f.*, COALESCE(u.userName, f.usuario_nombre) AS usuario_nombre
            FROM facturas f
            LEFT JOIN users u ON f.usuario_id = u.userId
            WHERE 1=1
        ';
        $params = [];

        if (!empty($filtros['fecha_desde'])) {
            $sql .= ' AND DATE(f.fecha_creacion) >= :fecha_desde';
            $params['fecha_desde'] = $filtros['fecha_desde'];
        }

        if (!empty($filtros['fecha_hasta'])) {
            $sql .= ' AND DATE(f.fecha_creacion) <= :fecha_hasta';
            $params['fecha_hasta'] = $filtros['fecha_hasta'];
        }

        if (!empty($filtros['estado'])) {
            $sql .= ' AND f.estado = :estado';
            $params['estado'] = $filtros['estado'];
        }

        if (!empty($filtros['usuario_id'])) {
            $sql .= ' AND f.usuario_id = :usuario_id';
            $params['usuario_id'] = (int)$filtros['usuario_id'];
        }

        $sql .= ' ORDER BY f.fecha_creacion DESC';

        $hasLimit = isset($filtros['limit']) && (int)$filtros['limit'] > 0;
        if ($hasLimit) {
            $sql .= ' LIMIT :limit';
        }

        $this->db->query($sql);
        foreach ($params as $key => $value) {
            $this->db->bind(":$key", $value);
        }
        if ($hasLimit) {
            $this->db->bind(':limit', (int)$filtros['limit'], PDO::PARAM_INT);
        }

        return $this->db->resultSet();
    }

    public function anularFactura($facturaId, $motivo = '', $usuarioNombre = 'Sistema')
    {
        try {
            $this->db->beginTransaction();

            $this->db->query('SELECT id_factura, numero_factura, estado FROM facturas WHERE id_factura = :id FOR UPDATE');
            $this->db->bind(':id', (int)$facturaId, PDO::PARAM_INT);
            $factura = $this->db->single();

            if (!$factura) {
                throw new Exception('Nota de venta no encontrada');
            }
            if ($factura->estado === 'anulada') {
                throw new Exception('Esta nota de venta ya fue anulada');
            }

            $detalles = $this->getDetallesFactura($facturaId);

            foreach ($detalles as $detalle) {
                $this->itemModel->increaseStock($detalle->id_producto, $detalle->cantidad);

                $this->itemModel->addToHistory([
                    'id_producto' => $detalle->id_producto,
                    'user_id' => $usuarioNombre,
                    'nota' => 'Anulación de nota' . ($motivo !== '' ? " - $motivo" : ''),
                    'referencia' => "ANULACION-{$factura->numero_factura}",
                    'stock_up' => $detalle->cantidad
                ]);
            }

            $this->db->query("UPDATE facturas SET estado = 'anulada' WHERE id_factura = :id");
            $this->db->bind(':id', (int)$facturaId, PDO::PARAM_INT);
            $this->db->execute();

            $this->db->commit();

            return ['success' => true, 'message' => 'Nota de venta anulada exitosamente'];
        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    public function generarNumeroFactura()
    {
        $prefix = date('Ym');

        $this->db->query('
            SELECT numero_factura
            FROM facturas
            WHERE numero_factura LIKE :prefix
            ORDER BY id_factura DESC
            LIMIT 1
        ');
        $this->db->bind(':prefix', $prefix . '%');
        $lastFactura = $this->db->single();

        $newNumber = $lastFactura ? ((int)substr($lastFactura->numero_factura, -4) + 1) : 1;

        return $prefix . str_pad((string)$newNumber, 4, '0', STR_PAD_LEFT);
    }
}
