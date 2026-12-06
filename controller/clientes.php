<?php
require_once __DIR__ . '/../model/Cliente.php';
require_once __DIR__ . '/../helpers/session_helper.php';
require_once __DIR__ . '/../helpers/audit_log.php';

class ClienteController
{
    private $clienteModel;
    private $tiposValidos = ['V', 'E', 'J', 'G', 'P', 'SC'];

    public function __construct()
    {
        $this->clienteModel = new Cliente();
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
        requireLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('../view/clientes.php');
        }
        requireCSRF();

        $tipoDoc = trim($_POST['tipo_documento'] ?? 'V');
        if (!in_array($tipoDoc, $this->tiposValidos, true)) {
            $tipoDoc = 'V';
        }

        $data = [
            'nombre' => trim($_POST['nombre'] ?? ''),
            'tipo_documento' => $tipoDoc,
            'documento' => trim($_POST['documento'] ?? ''),
            'telefono' => trim($_POST['telefono'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'direccion' => trim($_POST['direccion'] ?? '')
        ];

        if ($data['nombre'] === '') {
            flash('cliente', 'El nombre del cliente es obligatorio', 'alert alert-warning');
            redirect('../view/clientes.php');
        }
        if (strlen($data['nombre']) > 255 || strlen($data['documento']) > 50 || strlen($data['telefono']) > 50 || strlen($data['email']) > 100) {
            flash('cliente', 'Alguno de los campos excede la longitud permitida', 'alert alert-warning');
            redirect('../view/clientes.php');
        }
        if ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            flash('cliente', 'El formato del correo electrónico es inválido', 'alert alert-warning');
            redirect('../view/clientes.php');
        }
        if ($data['documento'] !== '' && !preg_match('/^[a-zA-Z0-9\-]+$/', $data['documento'])) {
            flash('cliente', 'El documento contiene caracteres no válidos', 'alert alert-warning');
            redirect('../view/clientes.php');
        }

        $clienteId = $this->clienteModel->addCliente($data);
        if ($clienteId) {
            AuditLog::log('CREATE', 'Cliente agregado: ' . $data['nombre'], 'clientes', $clienteId);
            flash('cliente', 'Cliente agregado correctamente', 'alert alert-success');
        } else {
            flash('cliente', 'Error al agregar cliente', 'alert alert-danger');
        }
        redirect('../view/clientes.php');
    }

    public function updateCliente()
    {
        requireLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('../view/clientes.php');
        }
        requireCSRF();

        $tipoDoc = trim($_POST['tipo_documento'] ?? 'V');
        if (!in_array($tipoDoc, $this->tiposValidos, true)) {
            $tipoDoc = 'V';
        }

        $data = [
            'id_cliente' => (int)($_POST['id_cliente'] ?? 0),
            'nombre' => trim($_POST['nombre'] ?? ''),
            'tipo_documento' => $tipoDoc,
            'documento' => trim($_POST['documento'] ?? ''),
            'telefono' => trim($_POST['telefono'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'direccion' => trim($_POST['direccion'] ?? '')
        ];

        if ($data['id_cliente'] <= 0 || $data['nombre'] === '') {
            flash('cliente', 'Datos incompletos', 'alert alert-warning');
            redirect('../view/clientes.php');
        }
        if (strlen($data['nombre']) > 255 || strlen($data['documento']) > 50 || strlen($data['telefono']) > 50 || strlen($data['email']) > 100) {
            flash('cliente', 'Alguno de los campos excede la longitud permitida', 'alert alert-warning');
            redirect('../view/clientes.php');
        }
        if ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            flash('cliente', 'El formato del correo electrónico es inválido', 'alert alert-warning');
            redirect('../view/clientes.php');
        }
        if ($data['documento'] !== '' && !preg_match('/^[a-zA-Z0-9\-]+$/', $data['documento'])) {
            flash('cliente', 'El documento contiene caracteres no válidos', 'alert alert-warning');
            redirect('../view/clientes.php');
        }

        if ($this->clienteModel->updateCliente($data)) {
            AuditLog::log('UPDATE', 'Cliente actualizado: ' . $data['nombre'], 'clientes', $data['id_cliente']);
            flash('cliente', 'Cliente actualizado correctamente', 'alert alert-success');
        } else {
            flash('cliente', 'Error al actualizar cliente', 'alert alert-danger');
        }
        redirect('../view/clientes.php');
    }

    public function deleteCliente()
    {
        requireLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('../view/clientes.php');
        }
        requireCSRF();

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            flash('cliente', 'Cliente no válido', 'alert alert-warning');
            redirect('../view/clientes.php');
        }

        if ($this->clienteModel->deleteCliente($id)) {
            AuditLog::log('DELETE', "Cliente eliminado (ID: $id)", 'clientes', $id);
            flash('cliente', 'Cliente eliminado correctamente', 'alert alert-success');
        } else {
            flash('cliente', 'Error al eliminar cliente', 'alert alert-danger');
        }
        redirect('../view/clientes.php');
    }

    public function buscarClientes()
    {
        requireAuthJson();
        $search = trim($_GET['q'] ?? '');
        $clientes = $this->clienteModel->getClientes($search);

        $clientesArray = [];
        if (!empty($clientes)) {
            foreach ($clientes as $cliente) {
                $clientesArray[] = is_object($cliente) ? (array)$cliente : $cliente;
            }
        }

        jsonResponse([
            'success' => true,
            'clientes' => $clientesArray
        ]);
    }
}

$clienteController = new ClienteController();
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'add':
        $clienteController->addCliente();
        break;
    case 'update':
        $clienteController->updateCliente();
        break;
    case 'delete':
        $clienteController->deleteCliente();
        break;
    case 'getAll':
        requireAuthJson();
        jsonResponse($clienteController->getClientes());
        break;
    case 'getById':
        requireAuthJson();
        if (isset($_GET['id'])) {
            jsonResponse($clienteController->getClienteById((int)$_GET['id']));
        }
        jsonResponse(null, 400);
        break;
    case 'search':
    case 'buscar':
        $clienteController->buscarClientes();
        break;
    default:
        requireLogin();
        redirect('../view/clientes.php');
}
