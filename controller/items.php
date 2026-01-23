<?php
require_once __DIR__ . "/../model/Item.php";
require_once __DIR__ . "/../helpers/session_helper.php";

class ItemController
{
    private $itemModel;

    public function __construct()
    {
        $this->itemModel = new Item;
    }

    public function getItems()
    {
        $items = $this->itemModel->getItems();
        return $items;
    }

    public function getItemById($id)
    {
        $item = $this->itemModel->getItemById($id);
        return $item;
    }

    public function addItem()
    {
        // Sanitizar POST data
        $_POST['code'] = htmlspecialchars(trim($_POST['code']));
        $_POST['name'] = htmlspecialchars(trim($_POST['name']));
        $_POST['brand'] = htmlspecialchars(trim($_POST['brand']));
        $_POST['category'] = htmlspecialchars(trim($_POST['category']));
        $_POST['price'] = htmlspecialchars(trim($_POST['price']));
        $_POST['stock'] = htmlspecialchars(trim($_POST['stock']));

        // Validar data
        if (empty($_POST['code']) || empty($_POST['name']) || empty($_POST['brand']) || empty($_POST['category']) || empty($_POST['price']) || empty($_POST['stock'])) {
            flash('add_item', 'Por favor, complete todos los campos', 'alert alert-warning');
            redirect('../view/dashboard.php');
        }

        // Preparar data
        $data = [
            'code' => $_POST['code'],
            'name' => $_POST['name'],
            'brand' => $_POST['brand'],
            'category' => $_POST['category'],
            'price' => $_POST['price'],
            'stock' => $_POST['stock']
        ];

        // Añadir item
        $itemId = $this->itemModel->addItem($data);

        if ($itemId) {
            // Registrar en historial
            $historyData = [
                'id_producto' => $itemId,
                'user_id' => $_SESSION['userName'] ?? 'Sistema',
                'nota' => 'Producto agregado al inventario',
                'referencia' => $_POST['code'],
                'stock_up' => $_POST['stock'],
                'stock_down' => null
            ];
            $this->itemModel->addToHistory($historyData);

            flash('add_item', 'Item añadido correctamente', 'alert alert-success');
            redirect('../view/dashboard.php#add-product');
        } else {
            flash('add_item', 'Error al añadir el item', 'alert alert-danger');
            redirect('../view/dashboard.php');
        }
    }

    public function updateItem($data)
    {
        $result = $this->itemModel->updateItem($data);
        if (isset($result) && is_array($result) && array_key_exists('success', $result)) {
            if ($result['success']) {
                flash('edit_item', 'Item modificado correctamente', 'alert alert-success');
                redirect('../view/dashboard.php#add-product');
            } else {
                flash('edit_item', 'Error al modificar el item', 'alert alert-danger');
                redirect('../view/dashboard.php');
            }
        } else {
            flash('edit_item', 'Error al procesar la solicitud', 'alert alert-danger');
            redirect('../view/dashboard.php');
        }
    }

    public function deleteItem($id)
    {
        $result = $this->itemModel->deleteItem($id);
        if ($result) {
            flash('delete_item', 'Item eliminado correctamente', 'alert alert-success');
        } else {
            flash('delete_item', 'Error al eliminar el item', 'alert alert-danger');
        }
        return $result;
    }

    public function getProductHistory($productId)
    {
        return $this->itemModel->getProductHistory($productId);
    }

    public function increaseStock()
    {
        $id = htmlspecialchars(trim($_POST['id']));
        $quantity = htmlspecialchars(trim($_POST['quantity']));

        if (empty($id) || empty($quantity) || $quantity <= 0) {
            flash('stock_message', 'Cantidad inválida', 'alert alert-warning');
            redirect('../view/dashboard.php');
        }

        if ($this->itemModel->increaseStock($id, $quantity)) {
            // Registrar en historial
            $historyData = [
                'id_producto' => $id,
                'user_id' => $_SESSION['userName'] ?? 'Sistema',
                'nota' => 'Stock aumentado',
                'referencia' => 'Aumento manual',
                'stock_up' => $quantity,
                'stock_down' => null
            ];
            $this->itemModel->addToHistory($historyData);

            flash('stock_message', 'Stock aumentado correctamente', 'alert alert-success');
        } else {
            flash('stock_message', 'Error al aumentar el stock', 'alert alert-danger');
        }
        redirect('../view/dashboard.php');
    }

    public function decreaseStock()
    {
        $id = htmlspecialchars(trim($_POST['id']));
        $quantity = htmlspecialchars(trim($_POST['quantity']));

        if (empty($id) || empty($quantity) || $quantity <= 0) {
            flash('stock_message', 'Cantidad inválida', 'alert alert-warning');
            redirect('../view/dashboard.php');
        }

        if ($this->itemModel->decreaseStock($id, $quantity)) {
            // Registrar en historial
            $historyData = [
                'id_producto' => $id,
                'user_id' => $_SESSION['userName'] ?? 'Sistema',
                'nota' => 'Stock disminuido',
                'referencia' => 'Disminución manual',
                'stock_up' => null,
                'stock_down' => $quantity
            ];
            $this->itemModel->addToHistory($historyData);

            flash('stock_message', 'Stock disminuido correctamente', 'alert alert-success');
        } else {
            flash('stock_message', 'Error al disminuir el stock o cantidad insuficiente', 'alert alert-danger');
        }
        redirect('../view/dashboard.php');
    }
}

// Instanciar controlador
$ItemController = new ItemController;

// Manejar peticiones
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    switch ($_POST['type']) {
        case 'addItem':
            $ItemController->addItem();
            break;
        case 'editItem':
            $ItemController->updateItem($_POST);
            break;
        case 'increaseStock':
            $ItemController->increaseStock();
            break;
        case 'decreaseStock':
            $ItemController->decreaseStock();
            break;
        default:
            echo json_encode(['success' => false, 'message' => 'Acción no válida']);
    }
} else if ($_SERVER['REQUEST_METHOD'] == 'GET' && isset($_GET['type'])) {
    switch ($_GET['type']) {
        case 'delete':
            if (isset($_GET['id'])) {
                $ItemController->deleteItem($_GET['id']);
                flash('delete_item', 'Item eliminado correctamente', 'alert alert-success');
                redirect('../view/dashboard.php');
            } else {
                flash('delete_item', 'ID de item no proporcionado', 'alert alert-warning');
                redirect('../view/dashboard.php');
            }
            break;
        case 'getAll':
            header('Content-Type: application/json');
            echo json_encode($ItemController->getItems());
            break;
        case 'getById':
            if (isset($_GET['id'])) {
                header('Content-Type: application/json');
                echo json_encode($ItemController->getItemById($_GET['id']));
            }
            break;
        case 'getHistory':
            if (isset($_GET['id'])) {
                header('Content-Type: application/json');
                echo json_encode($ItemController->getProductHistory($_GET['id']));
            }
            break;
        default:
            redirect('../view/dashboard.php');
    }
}
