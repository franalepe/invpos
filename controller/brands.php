<?php
require_once __DIR__ . "/../model/Brand.php";
require_once __DIR__ . "/../helpers/session_helper.php";

class BrandController
{
    private $brandModel;

    public function __construct()
    {
        $this->brandModel = new Brand;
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
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            // Sanitizar datos
            $data = [
                'name_brand' => htmlspecialchars(trim($_POST['name_brand'])),
                'description_brand' => htmlspecialchars(trim($_POST['description_brand']))
            ];

            // Validar
            if (empty($data['name_brand'])) {
                flash('brand', 'El nombre de la marca es obligatorio', 'alert alert-warning');
                redirect('../view/marcas.php');
                return;
            }
            if (strlen($data['name_brand']) > 255 || strlen($data['description_brand']) > 255) {
                flash('brand', 'El texto excede el límite de caracteres (255)', 'alert alert-warning');
                redirect('../view/marcas.php');
                return;
            }

            // Agregar marca
            if ($this->brandModel->addBrand($data)) {
                flash('brand', 'Marca agregada correctamente', 'alert alert-success');
                redirect('../view/marcas.php');
            } else {
                flash('brand', 'Error al agregar marca', 'alert alert-danger');
                redirect('../view/marcas.php');
            }
        }
    }

    public function updateBrand()
    {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            // Sanitizar datos
            $data = [
                'id_brand' => htmlspecialchars(trim($_POST['id_brand'])),
                'name_brand' => htmlspecialchars(trim($_POST['name_brand'])),
                'description_brand' => htmlspecialchars(trim($_POST['description_brand']))
            ];

            // Validar
            if (empty($data['id_brand']) || empty($data['name_brand'])) {
                flash('brand', 'Datos incompletos', 'alert alert-warning');
                redirect('../view/marcas.php');
                return;
            }
            if (strlen($data['name_brand']) > 255 || strlen($data['description_brand']) > 255) {
                flash('brand', 'El texto excede el límite de caracteres (255)', 'alert alert-warning');
                redirect('../view/marcas.php');
                return;
            }

            // Actualizar marca
            if ($this->brandModel->updateBrand($data)) {
                flash('brand', 'Marca actualizada correctamente', 'alert alert-success');
                redirect('../view/marcas.php');
            } else {
                flash('brand', 'Error al actualizar marca', 'alert alert-danger');
                redirect('../view/marcas.php');
            }
        }
    }

    public function deleteBrand()
    {
        if (isset($_GET['id'])) {
            $id = htmlspecialchars(trim($_GET['id']));

            if ($this->brandModel->deleteBrand($id)) {
                flash('brand', 'Marca eliminada correctamente', 'alert alert-success');
            } else {
                flash('brand', 'Error al eliminar marca', 'alert alert-danger');
            }
            redirect('../view/marcas.php');
        }
    }
}

// Instanciar controlador
$BrandController = new BrandController;

// Manejar peticiones
if (isset($_GET['action'])) {
    switch ($_GET['action']) {
        case 'add':
            $BrandController->addBrand();
            break;
        case 'update':
            $BrandController->updateBrand();
            break;
        case 'delete':
            $BrandController->deleteBrand();
            break;
        case 'getAll':
            header('Content-Type: application/json');
            try {
                echo json_encode($BrandController->getBrands());
            } catch (Exception $e) {
                http_response_code(500);
                echo json_encode(['error' => $e->getMessage()]);
            }
            break;
        case 'getById':
            if (isset($_GET['id'])) {
                header('Content-Type: application/json');
                try {
                    echo json_encode($BrandController->getBrandById($_GET['id']));
                } catch (Exception $e) {
                    http_response_code(500);
                    echo json_encode(['error' => $e->getMessage()]);
                }
            }
            break;
        default:
            redirect('../view/marcas.php');
    }
}
