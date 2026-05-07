<?php
require_once __DIR__ . "/../model/Cliente.php";
require_once __DIR__ . "/../helpers/session_helper.php";
require_once __DIR__ . "/../helpers/audit_log.php";

class ClienteController
{
    private $clienteModel;

    public function __construct()
    {
        $this->clienteModel = new Cliente;
    }

    public function getClientes($search = '')
    {
        return $this->clienteModel->getClientes($search);
    }

    public function getClienteById($id)
    {
        return $this->clienteModel->getClienteById($id);
    }

    public function addCliente()
    {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            // Sanitizar datos
            $data = [
                'nombre' => htmlspecialchars(trim($_POST['nombre'])),
                'tipo_documento' => htmlspecialchars(trim($_POST['tipo_documento'] ?? 'V')),
                'documento' => htmlspecialchars(trim($_POST['documento'] ?? '')),
                'telefono' => htmlspecialchars(trim($_POST['telefono'] ?? '')),
                'email' => htmlspecialchars(trim($_POST['email'] ?? '')),
                'direccion' => htmlspecialchars(trim($_POST['direccion'] ?? ''))
            ];

            // Validar
            if (empty($data['nombre'])) {
                flash('cliente', 'El nombre del cliente es obligatorio', 'alert alert-warning');
                redirect('../view/clientes.php');
                return;
            }
            if (strlen($data['nombre']) > 255 || strlen($data['documento']) > 50 || strlen($data['telefono']) > 50 || strlen($data['email']) > 100) {
                flash('cliente', 'Alguno de los campos excede la longitud permitida', 'alert alert-warning');
                redirect('../view/clientes.php');
                return;
            }
            if (!empty($data['email']) && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                flash('cliente', 'El formato del correo electrónico es inválido', 'alert alert-warning');
                redirect('../view/clientes.php');
                return;
            }
            if (!empty($data['documento']) && !preg_match('/^[a-zA-Z0-9\-]+$/', $data['documento'])) {
                flash('cliente', 'El documento contiene caracteres no válidos', 'alert alert-warning');
                redirect('../view/clientes.php');
                return;
            }

            // Agregar cliente
            $clienteId = $this->clienteModel->addCliente($data);
            if ($clienteId) {
                AuditLog::log('CREATE', "Cliente agregado: " . $data['nombre'], 'clientes', $clienteId);
                flash('cliente', 'Cliente agregado correctamente', 'alert alert-success');
                redirect('../view/clientes.php');
            } else {
                flash('cliente', 'Error al agregar cliente', 'alert alert-danger');
                redirect('../view/clientes.php');
            }
        }
    }

    public function updateCliente()
    {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            // Sanitizar datos
            $data = [
                'id_cliente' => htmlspecialchars(trim($_POST['id_cliente'])),
                'nombre' => htmlspecialchars(trim($_POST['nombre'])),
                'tipo_documento' => htmlspecialchars(trim($_POST['tipo_documento'] ?? 'V')),
                'documento' => htmlspecialchars(trim($_POST['documento'] ?? '')),
                'telefono' => htmlspecialchars(trim($_POST['telefono'] ?? '')),
                'email' => htmlspecialchars(trim($_POST['email'] ?? '')),
                'direccion' => htmlspecialchars(trim($_POST['direccion'] ?? ''))
            ];

            // Validar
            if (empty($data['id_cliente']) || empty($data['nombre'])) {
                flash('cliente', 'Datos incompletos', 'alert alert-warning');
                redirect('../view/clientes.php');
                return;
            }
            if (strlen($data['nombre']) > 255 || strlen($data['documento']) > 50 || strlen($data['telefono']) > 50 || strlen($data['email']) > 100) {
                flash('cliente', 'Alguno de los campos excede la longitud permitida', 'alert alert-warning');
                redirect('../view/clientes.php');
                return;
            }
            if (!empty($data['email']) && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                flash('cliente', 'El formato del correo electrónico es inválido', 'alert alert-warning');
                redirect('../view/clientes.php');
                return;
            }
            if (!empty($data['documento']) && !preg_match('/^[a-zA-Z0-9\-]+$/', $data['documento'])) {
                flash('cliente', 'El documento contiene caracteres no válidos', 'alert alert-warning');
                redirect('../view/clientes.php');
                return;
            }

            // Actualizar cliente
            if ($this->clienteModel->updateCliente($data)) {
                AuditLog::log('UPDATE', "Cliente actualizado: " . $data['nombre'], 'clientes', $data['id_cliente']);
                flash('cliente', 'Cliente actualizado correctamente', 'alert alert-success');
                redirect('../view/clientes.php');
            } else {
                flash('cliente', 'Error al actualizar cliente', 'alert alert-danger');
                redirect('../view/clientes.php');
            }
        }
    }

    public function deleteCliente()
    {
        if (isset($_GET['id'])) {
            $id = htmlspecialchars(trim($_GET['id']));

            if ($this->clienteModel->deleteCliente($id)) {
                AuditLog::log('DELETE', "Cliente eliminado (ID: $id)", 'clientes', $id);
                flash('cliente', 'Cliente eliminado correctamente', 'alert alert-success');
            } else {
                flash('cliente', 'Error al eliminar cliente', 'alert alert-danger');
            }
            redirect('../view/clientes.php');
        }
    }

    public function buscarClientes()
    {
        $search = isset($_GET['q']) ? htmlspecialchars(trim($_GET['q'])) : '';
        $clientes = $this->clienteModel->getClientes($search);
        
        // Convertir objetos a arrays si es necesario
        $clientesArray = [];
        if (!empty($clientes)) {
            foreach ($clientes as $cliente) {
                $clientesArray[] = is_object($cliente) ? (array)$cliente : $cliente;
            }
        }
        
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'clientes' => $clientesArray
        ]);
    }
}

// Instanciar controlador
$ClienteController = new ClienteController;

// Manejar peticiones
if (isset($_GET['action'])) {
    switch ($_GET['action']) {
        case 'add':
            $ClienteController->addCliente();
            break;
        case 'update':
            $ClienteController->updateCliente();
            break;
        case 'delete':
            $ClienteController->deleteCliente();
            break;
        case 'getAll':
            header('Content-Type: application/json');
            echo json_encode($ClienteController->getClientes());
            break;
        case 'getById':
            if (isset($_GET['id'])) {
                header('Content-Type: application/json');
                echo json_encode($ClienteController->getClienteById($_GET['id']));
            }
            break;
        case 'search':
        case 'buscar':
            $ClienteController->buscarClientes();
            break;
        default:
            redirect('../view/clientes.php');
    }
}
