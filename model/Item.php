<?php
require_once __DIR__ . '/../lib/db.php';

class Item
{
    private $db;

    public function __construct(?DB $db = null)
    {
        $this->db = $db ?? new DB();
    }

    public function getItems()
    {
        $this->db->query('
            SELECT items.*,
                   COALESCE(categorias.nombre_categoria, \'Sin categoría\') AS category_name,
                   COALESCE(brand.name_brand, \'Sin marca\') AS name_brand
            FROM items
            LEFT JOIN categorias ON items.CATEGORY = categorias.id_categoria
            LEFT JOIN brand ON items.BRAND = brand.id_brand
        ');
        return $this->db->resultSet();
    }

    public function getItemById($id)
    {
        $this->db->query('
            SELECT items.*,
                   COALESCE(categorias.nombre_categoria, \'Sin categoría\') AS category_name,
                   COALESCE(brand.name_brand, \'Sin marca\') AS name_brand
            FROM items
            LEFT JOIN categorias ON items.CATEGORY = categorias.id_categoria
            LEFT JOIN brand ON items.BRAND = brand.id_brand
            WHERE items.ID = :id
        ');
        $this->db->bind(':id', (int)$id, PDO::PARAM_INT);
        return $this->db->single();
    }

    public function addItem($data)
    {
        $this->db->query('INSERT INTO items (CODE, NAME, BRAND, CATEGORY, PRICE, STOCK) VALUES (:code, :name, :brand, :category, :price, :stock)');
        $this->db->bind(':code', $data['code']);
        $this->db->bind(':name', $data['name']);
        $this->db->bind(':brand', (int)$data['brand'], PDO::PARAM_INT);
        $this->db->bind(':category', (int)$data['category'], PDO::PARAM_INT);
        $this->db->bind(':price', $data['price']);
        $this->db->bind(':stock', (int)$data['stock'], PDO::PARAM_INT);

        if ($this->db->execute()) {
            return $this->db->lastInsertId();
        }
        return false;
    }

    public function addToHistory($data)
    {
        $this->db->query('INSERT INTO historial (id_producto, user_name, nota, referencia, stock_up, stock_down) VALUES (:id_producto, :user_name, :nota, :referencia, :stock_up, :stock_down)');
        $this->db->bind(':id_producto', (int)$data['id_producto'], PDO::PARAM_INT);
        $this->db->bind(':user_name', $data['user_id'] ?? $data['user_name'] ?? 'Sistema');
        $this->db->bind(':nota', $data['nota']);
        $this->db->bind(':referencia', $data['referencia']);
        $this->db->bind(':stock_up', isset($data['stock_up']) && $data['stock_up'] !== null ? (int)$data['stock_up'] : null);
        $this->db->bind(':stock_down', isset($data['stock_down']) && $data['stock_down'] !== null ? (int)$data['stock_down'] : null);
        return $this->db->execute();
    }

    public function updateItem($data)
    {
        $this->db->query('UPDATE items SET CODE = :code, NAME = :name, BRAND = :brand, CATEGORY = :category, PRICE = :price WHERE ID = :id');
        $this->db->bind(':code', $data['code']);
        $this->db->bind(':name', $data['name']);
        $this->db->bind(':brand', (int)$data['brand'], PDO::PARAM_INT);
        $this->db->bind(':category', (int)$data['category'], PDO::PARAM_INT);
        $this->db->bind(':price', $data['price']);
        $this->db->bind(':id', (int)$data['id'], PDO::PARAM_INT);

        if ($this->db->execute()) {
            return ['success' => true, 'message' => 'Producto modificado correctamente'];
        }
        return ['success' => false, 'message' => 'Error al modificar el producto'];
    }

    public function deleteItem($id)
    {
        $this->db->query('DELETE FROM items WHERE ID = :id');
        $this->db->bind(':id', (int)$id, PDO::PARAM_INT);
        return $this->db->execute();
    }

    public function getProductHistory($productId)
    {
        $this->db->query('SELECT * FROM historial WHERE id_producto = :id_producto ORDER BY fecha DESC');
        $this->db->bind(':id_producto', (int)$productId, PDO::PARAM_INT);
        return $this->db->resultSet();
    }

    public function increaseStock($id, $quantity)
    {
        $qty = (int)$quantity;
        if ($qty <= 0) {
            return false;
        }
        $this->db->query('UPDATE items SET STOCK = STOCK + :quantity WHERE ID = :id');
        $this->db->bind(':quantity', $qty, PDO::PARAM_INT);
        $this->db->bind(':id', (int)$id, PDO::PARAM_INT);
        return $this->db->execute() && $this->db->rowCount() > 0;
    }

    public function decreaseStock($id, $quantity)
    {
        $qty = (int)$quantity;
        if ($qty <= 0) {
            return false;
        }
        $this->db->query('UPDATE items SET STOCK = STOCK - :qty_sub WHERE ID = :id AND STOCK >= :qty_min');
        $this->db->bind(':qty_sub', $qty, PDO::PARAM_INT);
        $this->db->bind(':id', (int)$id, PDO::PARAM_INT);
        $this->db->bind(':qty_min', $qty, PDO::PARAM_INT);
        return $this->db->execute() && $this->db->rowCount() > 0;
    }
}
