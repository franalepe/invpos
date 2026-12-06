<?php
require_once __DIR__ . '/../model/Item.php';
require_once __DIR__ . '/../helpers/session_helper.php';
require_once __DIR__ . '/../helpers/audit_log.php';

class ItemController
{
    private $itemModel;

    public function __construct()
    {
        $this->itemModel = new Item();
    }

    public function getItems()
    {
        return $this->itemModel->getItems();
    }

    public function getItemById($id)
    {
        return $this->itemModel->getItemById($id);
    }

    public function addItem()
    {
        $code = trim($_POST['code'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $brand = trim($_POST['brand'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $price = trim($_POST['price'] ?? '');
        $stock = trim($_POST['stock'] ?? '');

        if ($code === '' || $name === '' || $brand === '' || $category === '' || $price === '' || $stock === '') {
            flash('add_item', 'Por favor, complete todos los campos', 'alert alert-warning');
            redirect('../view/productos.php');
        }

        if (strlen($code) > 50 || strlen($name) > 100) {
            flash('add_item', 'El código o el nombre exceden la longitud máxima permitida', 'alert alert-warning');
            redirect('../view/productos.php');
        }

        if (!is_numeric($price) || floatval($price) < 0 || !is_numeric($stock) || intval($stock) < 0) {
            flash('add_item', 'El precio y el stock deben ser valores numéricos no negativos', 'alert alert-warning');
            redirect('../view/productos.php');
        }

        $data = [
            'code' => $code,
            'name' => $name,
            'brand' => (int)$brand,
            'category' => (int)$category,
            'price' => floatval($price),
            'stock' => intval($stock)
        ];

        $itemId = $this->itemModel->addItem($data);

        if ($itemId) {
            if ($data['stock'] > 0) {
                $this->itemModel->addToHistory([
                    'id_producto' => $itemId,
                    'user_id' => $_SESSION['userName'] ?? 'Sistema',
                    'nota' => 'Producto agregado al inventario',
                    'referencia' => $code,
                    'stock_up' => $data['stock'],
                    'stock_down' => null
                ]);
            }

            AuditLog::log('CREATE', "Producto agregado: {$name} (Código: {$code})", 'items', $itemId);
            flash('add_item', 'Producto añadido correctamente', 'alert alert-success');
        } else {
            flash('add_item', 'Error al añadir el producto', 'alert alert-danger');
        }

        redirect('../view/productos.php');
    }

    public function updateItem()
    {
        $id = (int)($_POST['id'] ?? 0);
        $code = trim($_POST['code'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $brand = trim($_POST['brand'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $price = trim($_POST['price'] ?? '');

        if ($id <= 0 || $code === '' || $name === '' || $brand === '' || $category === '' || $price === '') {
            flash('edit_item', 'Por favor, complete todos los campos obligatorios', 'alert alert-warning');
            redirect('../view/productos.php');
        }

        if (strlen($code) > 50 || strlen($name) > 100) {
            flash('edit_item', 'El código o el nombre exceden la longitud máxima permitida', 'alert alert-warning');
            redirect('../view/productos.php');
        }

        if (!is_numeric($price) || floatval($price) < 0) {
            flash('edit_item', 'El precio debe ser un valor numérico válido', 'alert alert-warning');
            redirect('../view/productos.php');
        }

        $result = $this->itemModel->updateItem([
            'id' => $id,
            'code' => $code,
            'name' => $name,
            'brand' => (int)$brand,
            'category' => (int)$category,
            'price' => floatval($price)
        ]);

        if (!empty($result['success'])) {
            AuditLog::log('UPDATE', "Producto actualizado: {$name} (ID: {$id})", 'items', $id);
            flash('edit_item', 'Producto modificado correctamente', 'alert alert-success');
        } else {
            flash('edit_item', 'Error al modificar el producto', 'alert alert-danger');
        }

        redirect('../view/productos.php');
    }

    public function deleteItem()
    {
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            flash('delete_item', 'ID de producto no válido', 'alert alert-warning');
            redirect('../view/productos.php');
        }

        if ($this->itemModel->deleteItem($id)) {
            AuditLog::log('DELETE', "Producto eliminado (ID: $id)", 'items', $id);
            flash('delete_item', 'Producto eliminado correctamente', 'alert alert-success');
        } else {
            flash('delete_item', 'Error al eliminar el producto', 'alert alert-danger');
        }

        redirect('../view/productos.php');
    }

    public function getProductHistory($productId)
    {
        return $this->itemModel->getProductHistory($productId);
    }

    public function increaseStock()
    {
        $id = (int)($_POST['id'] ?? 0);
        $quantity = (int)($_POST['quantity'] ?? 0);

        if ($id <= 0 || $quantity <= 0) {
            flash('stock_message', 'Cantidad inválida', 'alert alert-warning');
            redirect('../view/productos.php');
        }

        if ($this->itemModel->increaseStock($id, $quantity)) {
            $this->itemModel->addToHistory([
                'id_producto' => $id,
                'user_id' => $_SESSION['userName'] ?? 'Sistema',
                'nota' => 'Stock aumentado',
                'referencia' => 'Aumento manual',
                'stock_up' => $quantity,
                'stock_down' => null
            ]);

            AuditLog::log('STOCK_UP', "Stock aumentado en $quantity (Producto ID: $id)", 'items', $id);
            flash('stock_message', 'Stock aumentado correctamente', 'alert alert-success');
        } else {
            flash('stock_message', 'Error al aumentar el stock', 'alert alert-danger');
        }

        redirect('../view/productos.php');
    }

    public function decreaseStock()
    {
        $id = (int)($_POST['id'] ?? 0);
        $quantity = (int)($_POST['quantity'] ?? 0);

        if ($id <= 0 || $quantity <= 0) {
            flash('stock_message', 'Cantidad inválida', 'alert alert-warning');
            redirect('../view/productos.php');
        }

        if ($this->itemModel->decreaseStock($id, $quantity)) {
            $this->itemModel->addToHistory([
                'id_producto' => $id,
                'user_id' => $_SESSION['userName'] ?? 'Sistema',
                'nota' => 'Stock disminuido',
                'referencia' => 'Disminución manual',
                'stock_up' => null,
                'stock_down' => $quantity
            ]);

            AuditLog::log('STOCK_DOWN', "Stock disminuido en $quantity (Producto ID: $id)", 'items', $id);
            flash('stock_message', 'Stock disminuido correctamente', 'alert alert-success');
        } else {
            flash('stock_message', 'Stock insuficiente o error al disminuir la cantidad', 'alert alert-danger');
        }

        redirect('../view/productos.php');
    }
}

$itemController = new ItemController();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireLogin();
    requireCSRF();

    $type = $_POST['type'] ?? '';
    switch ($type) {
        case 'addItem':
            $itemController->addItem();
            break;
        case 'editItem':
            $itemController->updateItem();
            break;
        case 'deleteItem':
            $itemController->deleteItem();
            break;
        case 'increaseStock':
            $itemController->increaseStock();
            break;
        case 'decreaseStock':
            $itemController->decreaseStock();
            break;
        default:
            jsonResponse(['success' => false, 'message' => 'Acción no válida'], 400);
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['type'])) {
    requireAuthJson();

    switch ($_GET['type']) {
        case 'getAll':
            jsonResponse($itemController->getItems());
            break;
        case 'getById':
            if (isset($_GET['id'])) {
                jsonResponse($itemController->getItemById((int)$_GET['id']));
            }
            jsonResponse(null, 400);
            break;
        case 'getHistory':
            if (isset($_GET['id'])) {
                jsonResponse($itemController->getProductHistory((int)$_GET['id']));
            }
            jsonResponse([], 400);
            break;
        default:
            redirect('../view/productos.php');
    }
} else {
    requireLogin();
    redirect('../view/productos.php');
}
