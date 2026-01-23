<?php
require_once __DIR__ . '/../lib/db.php';

class Cliente
{
    private $db;

    public function __construct()
    {
        $this->db = new DB;
    }

    // Obtener todos los clientes activos con búsqueda opcional
    public function getClientes($search = '')
    {
        if (!empty($search)) {
            $this->db->query('
                SELECT * FROM clientes 
                WHERE activo = 1 
                AND (nombre LIKE :search OR documento LIKE :search OR telefono LIKE :search OR email LIKE :search)
                ORDER BY nombre
            ');
            $searchParam = "%$search%";
            $this->db->bind(':search', $searchParam);
        } else {
            $this->db->query('SELECT * FROM clientes WHERE activo = 1 ORDER BY nombre');
        }
        return $this->db->resultSet();
    }

    // Obtener cliente por ID
    public function getClienteById($id)
    {
        $this->db->query('SELECT * FROM clientes WHERE id_cliente = :id AND activo = 1');
        $this->db->bind(':id', $id);
        return $this->db->single();
    }

    // Agregar nuevo cliente
    public function addCliente($data)
    {
        $this->db->query('
            INSERT INTO clientes (nombre, tipo_documento, documento, telefono, email, direccion) 
            VALUES (:nombre, :tipo_doc, :documento, :telefono, :email, :direccion)
        ');
        $this->db->bind(':nombre', $data['nombre']);
        $this->db->bind(':tipo_doc', $data['tipo_documento'] ?? 'V');
        $this->db->bind(':documento', $data['documento'] ?? '');
        $this->db->bind(':telefono', $data['telefono'] ?? '');
        $this->db->bind(':email', $data['email'] ?? '');
        $this->db->bind(':direccion', $data['direccion'] ?? '');

        if ($this->db->execute()) {
            return $this->db->lastInsertId();
        }
        return false;
    }

    // Actualizar cliente
    public function updateCliente($data)
    {
        $this->db->query('
            UPDATE clientes 
            SET nombre = :nombre, tipo_documento = :tipo_doc, documento = :documento, 
                telefono = :telefono, email = :email, direccion = :direccion
            WHERE id_cliente = :id
        ');
        $this->db->bind(':nombre', $data['nombre']);
        $this->db->bind(':tipo_doc', $data['tipo_documento'] ?? 'V');
        $this->db->bind(':documento', $data['documento'] ?? '');
        $this->db->bind(':telefono', $data['telefono'] ?? '');
        $this->db->bind(':email', $data['email'] ?? '');
        $this->db->bind(':direccion', $data['direccion'] ?? '');
        $this->db->bind(':id', $data['id_cliente']);

        return $this->db->execute();
    }

    // Eliminar cliente (soft delete)
    public function deleteCliente($id)
    {
        $this->db->query('UPDATE clientes SET activo = 0 WHERE id_cliente = :id');
        $this->db->bind(':id', $id);
        return $this->db->execute();
    }
}
