<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once __DIR__ . "/../model/Category.php";
require_once __DIR__ . "/../helpers/session_helper.php";

class CategoryController
{
    private $categoryModel;

    public function __construct()
    {
        $this->categoryModel = new Category;
    }

    public function getCategories()
    {
        return $this->categoryModel->getCategories();
    }

    public function getCategoryById($id)
    {
        return $this->categoryModel->getCategoryById($id);
    }

    public function addCategory()
    {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            // Sanitizar datos
            $data = [
                'nombre_categoria' => htmlspecialchars(trim($_POST['nombre_categoria'])),
                'descripcion_categoria' => htmlspecialchars(trim($_POST['descripcion_categoria']))
            ];

            // Validar
            if (empty($data['nombre_categoria'])) {
                flash('category', 'El nombre de la categoría es obligatorio', 'alert alert-warning');
                redirect('../view/categorias.php');
                return;
            }
            if (strlen($data['nombre_categoria']) > 255 || strlen($data['descripcion_categoria']) > 255) {
                flash('category', 'El texto excede el límite de caracteres (255)', 'alert alert-warning');
                redirect('../view/categorias.php');
                return;
            }

            // Agregar categoría
            if ($this->categoryModel->addCategory($data)) {
                flash('category', 'Categoría agregada correctamente', 'alert alert-success');
                redirect('../view/categorias.php');
            } else {
                flash('category', 'Error al agregar categoría', 'alert alert-danger');
                redirect('../view/categorias.php');
            }
        }
    }

    public function updateCategory()
    {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            // Sanitizar datos
            $data = [
                'id_categoria' => htmlspecialchars(trim($_POST['id_categoria'])),
                'nombre_categoria' => htmlspecialchars(trim($_POST['nombre_categoria'])),
                'descripcion_categoria' => htmlspecialchars(trim($_POST['descripcion_categoria']))
            ];

            // Validar
            if (empty($data['id_categoria']) || empty($data['nombre_categoria'])) {
                flash('category', 'Datos incompletos', 'alert alert-warning');
                redirect('../view/categorias.php');
                return;
            }
            if (strlen($data['nombre_categoria']) > 255 || strlen($data['descripcion_categoria']) > 255) {
                flash('category', 'El texto excede el límite de caracteres (255)', 'alert alert-warning');
                redirect('../view/categorias.php');
                return;
            }

            // Actualizar categoría
            if ($this->categoryModel->updateCategory($data)) {
                flash('category', 'Categoría actualizada correctamente', 'alert alert-success');
                redirect('../view/categorias.php');
            } else {
                flash('category', 'Error al actualizar categoría', 'alert alert-danger');
                redirect('../view/categorias.php');
            }
        }
    }

    public function deleteCategory()
    {
        if (isset($_GET['id'])) {
            $id = htmlspecialchars(trim($_GET['id']));

            if ($this->categoryModel->deleteCategory($id)) {
                flash('category', 'Categoría eliminada correctamente', 'alert alert-success');
            } else {
                flash('category', 'Error al eliminar categoría', 'alert alert-danger');
            }
            redirect('../view/categorias.php');
        }
    }
}

// Instanciar controlador
$CategoryController = new CategoryController;

// Manejar peticiones
if (isset($_GET['action'])) {
    switch ($_GET['action']) {
        case 'add':
            $CategoryController->addCategory();
            break;
        case 'update':
            $CategoryController->updateCategory();
            break;
        case 'delete':
            $CategoryController->deleteCategory();
            break;
        case 'getAll':
            header('Content-Type: application/json');
            try {
                echo json_encode($CategoryController->getCategories());
            } catch (Exception $e) {
                http_response_code(500);
                echo json_encode(['error' => $e->getMessage()]);
            }
            break;
        case 'getById':
            if (isset($_GET['id'])) {
                header('Content-Type: application/json');
                try {
                    echo json_encode($CategoryController->getCategoryById($_GET['id']));
                } catch (Exception $e) {
                    http_response_code(500);
                    echo json_encode(['error' => $e->getMessage()]);
                }
            }
            break;
        default:
            redirect('../view/categorias.php');
    }
}
