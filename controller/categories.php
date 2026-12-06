<?php
require_once __DIR__ . '/../model/Category.php';
require_once __DIR__ . '/../helpers/session_helper.php';
require_once __DIR__ . '/../helpers/audit_log.php';

class CategoryController
{
    private $categoryModel;

    public function __construct()
    {
        $this->categoryModel = new Category();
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
        requireLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('../view/categorias.php');
        }
        requireCSRF();

        $data = [
            'nombre_categoria' => trim($_POST['nombre_categoria'] ?? ''),
            'descripcion_categoria' => trim($_POST['descripcion_categoria'] ?? '')
        ];

        if ($data['nombre_categoria'] === '') {
            flash('category', 'El nombre de la categoría es obligatorio', 'alert alert-warning');
            redirect('../view/categorias.php');
        }
        if (strlen($data['nombre_categoria']) > 255 || strlen($data['descripcion_categoria']) > 255) {
            flash('category', 'El texto excede el límite de caracteres (255)', 'alert alert-warning');
            redirect('../view/categorias.php');
        }

        $categoryId = $this->categoryModel->addCategory($data);
        if ($categoryId) {
            AuditLog::log('CREATE', 'Categoría agregada: ' . $data['nombre_categoria'], 'categorias', $categoryId);
            flash('category', 'Categoría agregada correctamente', 'alert alert-success');
        } else {
            flash('category', 'Error al agregar categoría', 'alert alert-danger');
        }
        redirect('../view/categorias.php');
    }

    public function updateCategory()
    {
        requireLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('../view/categorias.php');
        }
        requireCSRF();

        $data = [
            'id_categoria' => (int)($_POST['id_categoria'] ?? 0),
            'nombre_categoria' => trim($_POST['nombre_categoria'] ?? ''),
            'descripcion_categoria' => trim($_POST['descripcion_categoria'] ?? '')
        ];

        if ($data['id_categoria'] <= 0 || $data['nombre_categoria'] === '') {
            flash('category', 'Datos incompletos', 'alert alert-warning');
            redirect('../view/categorias.php');
        }
        if (strlen($data['nombre_categoria']) > 255 || strlen($data['descripcion_categoria']) > 255) {
            flash('category', 'El texto excede el límite de caracteres (255)', 'alert alert-warning');
            redirect('../view/categorias.php');
        }

        if ($this->categoryModel->updateCategory($data)) {
            AuditLog::log('UPDATE', 'Categoría actualizada: ' . $data['nombre_categoria'], 'categorias', $data['id_categoria']);
            flash('category', 'Categoría actualizada correctamente', 'alert alert-success');
        } else {
            flash('category', 'Error al actualizar categoría', 'alert alert-danger');
        }
        redirect('../view/categorias.php');
    }

    public function deleteCategory()
    {
        requireLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('../view/categorias.php');
        }
        requireCSRF();

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            flash('category', 'Categoría no válida', 'alert alert-warning');
            redirect('../view/categorias.php');
        }

        if ($this->categoryModel->hasProducts($id)) {
            flash('category', 'No se puede eliminar la categoría porque tiene productos asociados', 'alert alert-warning');
            redirect('../view/categorias.php');
        }

        if ($this->categoryModel->deleteCategory($id)) {
            AuditLog::log('DELETE', "Categoría eliminada (ID: $id)", 'categorias', $id);
            flash('category', 'Categoría eliminada correctamente', 'alert alert-success');
        } else {
            flash('category', 'Error al eliminar categoría', 'alert alert-danger');
        }
        redirect('../view/categorias.php');
    }
}

$categoryController = new CategoryController();
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'add':
        $categoryController->addCategory();
        break;
    case 'update':
        $categoryController->updateCategory();
        break;
    case 'delete':
        $categoryController->deleteCategory();
        break;
    case 'getAll':
        requireAuthJson();
        jsonResponse($categoryController->getCategories());
        break;
    case 'getById':
        requireAuthJson();
        if (isset($_GET['id'])) {
            jsonResponse($categoryController->getCategoryById((int)$_GET['id']));
        }
        jsonResponse(null, 400);
        break;
    default:
        requireLogin();
        redirect('../view/categorias.php');
}
