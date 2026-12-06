<?php
require_once __DIR__ . '/../lib/db.php';

class Cliente
{
    private $db;

    public function __construct(?DB $db = null)
    {
        $this->db = $db ?? new DB();
    }

    public function getClientes($search = '')
    {
        $search = trim((string)$search);
        if ($search !== '') {
            $this->db->query('
                SELECT * FROM clientes
                WHERE activo = 1
                AND (nombre LIKE :s1 OR documento LIKE :s2 OR telefono LIKE :s3 OR email LIKE :s4)
                ORDER BY nombre
            ');
            $searchParam = "%{$search}%";
            $this->db->bind(':s1', $searchParam);
            $this->db->bind(':s2', $searchParam);
            $this->db->bind(':s3', $searchParam);
            $this->db->bind(':s4', $searchParam);
        } else {
            $this->db->query('SELECT * FROM clientes WHERE activo = 1 ORDER BY nombre');
        }
        return $this->db->resultSet();
    }

    public function getClienteById($id)
    {
        $this->db->query('SELECT * FROM clientes WHERE id_cliente = :id AND activo = 1');
        $this->db->bind(':id', (int)$id, PDO::PARAM_INT);
        return $this->db->single();
    }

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
        $this->db->bind(':id', (int)$data['id_cliente'], PDO::PARAM_INT);

        return $this->db->execute();
    }

    public function deleteCliente($id)
    {
        $this->db->query('UPDATE clientes SET activo = 0 WHERE id_cliente = :id');
        $this->db->bind(':id', (int)$id, PDO::PARAM_INT);
        return $this->db->execute();
    }
}
