<?php
require_once __DIR__ . '/../model/Brand.php';
require_once __DIR__ . '/../helpers/session_helper.php';
require_once __DIR__ . '/../helpers/audit_log.php';

class BrandController
{
    private $brandModel;

    public function __construct()
    {
        $this->brandModel = new Brand();
    }

    public function getBrands()
    {
        return $this->brandModel->getBrands();
    }

    public function getBrandById($id)
    {
        return $this->brandModel->getBrandById($id);
    }

    public function addBrand()
    {
        requireLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('../view/marcas.php');
        }
        requireCSRF();

        $data = [
            'name_brand' => trim($_POST['name_brand'] ?? ''),
            'description_brand' => trim($_POST['description_brand'] ?? '')
        ];

        if ($data['name_brand'] === '') {
            flash('brand', 'El nombre de la marca es obligatorio', 'alert alert-warning');
            redirect('../view/marcas.php');
        }
        if (strlen($data['name_brand']) > 255 || strlen($data['description_brand']) > 255) {
            flash('brand', 'El texto excede el límite de caracteres (255)', 'alert alert-warning');
            redirect('../view/marcas.php');
        }

        $brandId = $this->brandModel->addBrand($data);
        if ($brandId) {
            AuditLog::log('CREATE', 'Marca agregada: ' . $data['name_brand'], 'brand', $brandId);
            flash('brand', 'Marca agregada correctamente', 'alert alert-success');
        } else {
            flash('brand', 'Error al agregar marca', 'alert alert-danger');
        }
        redirect('../view/marcas.php');
    }

    public function updateBrand()
    {
        requireLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('../view/marcas.php');
        }
        requireCSRF();

        $data = [
            'id_brand' => (int)($_POST['id_brand'] ?? 0),
            'name_brand' => trim($_POST['name_brand'] ?? ''),
            'description_brand' => trim($_POST['description_brand'] ?? '')
        ];

        if ($data['id_brand'] <= 0 || $data['name_brand'] === '') {
            flash('brand', 'Datos incompletos', 'alert alert-warning');
            redirect('../view/marcas.php');
        }
        if (strlen($data['name_brand']) > 255 || strlen($data['description_brand']) > 255) {
            flash('brand', 'El texto excede el límite de caracteres (255)', 'alert alert-warning');
            redirect('../view/marcas.php');
        }

        if ($this->brandModel->updateBrand($data)) {
            AuditLog::log('UPDATE', 'Marca actualizada: ' . $data['name_brand'], 'brand', $data['id_brand']);
            flash('brand', 'Marca actualizada correctamente', 'alert alert-success');
        } else {
            flash('brand', 'Error al actualizar marca', 'alert alert-danger');
        }
        redirect('../view/marcas.php');
    }

    public function deleteBrand()
    {
        requireLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('../view/marcas.php');
        }
        requireCSRF();

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            flash('brand', 'Marca no válida', 'alert alert-warning');
            redirect('../view/marcas.php');
        }

        if ($this->brandModel->hasProducts($id)) {
            flash('brand', 'No se puede eliminar la marca porque tiene productos asociados', 'alert alert-warning');
            redirect('../view/marcas.php');
        }

        if ($this->brandModel->deleteBrand($id)) {
            AuditLog::log('DELETE', "Marca eliminada (ID: $id)", 'brand', $id);
            flash('brand', 'Marca eliminada correctamente', 'alert alert-success');
        } else {
            flash('brand', 'Error al eliminar marca', 'alert alert-danger');
        }
        redirect('../view/marcas.php');
    }
}

$brandController = new BrandController();
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'add':
        $brandController->addBrand();
        break;
    case 'update':
        $brandController->updateBrand();
        break;
    case 'delete':
        $brandController->deleteBrand();
        break;
    case 'getAll':
        requireAuthJson();
        jsonResponse($brandController->getBrands());
        break;
    case 'getById':
        requireAuthJson();
        if (isset($_GET['id'])) {
            jsonResponse($brandController->getBrandById((int)$_GET['id']));
        }
        jsonResponse(null, 400);
        break;
    default:
        requireLogin();
        redirect('../view/marcas.php');
}
