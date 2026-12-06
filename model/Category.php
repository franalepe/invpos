<?php
require_once __DIR__ . '/../lib/db.php';

class Category
{
    private $db;

    public function __construct(?DB $db = null)
    {
        $this->db = $db ?? new DB();
    }

    public function getCategories()
    {
        $this->db->query('SELECT * FROM categorias ORDER BY date_added DESC');
        return $this->db->resultSet();
    }

    public function getCategoryById($id)
    {
        $this->db->query('SELECT * FROM categorias WHERE id_categoria = :id');
        $this->db->bind(':id', (int)$id, PDO::PARAM_INT);
        return $this->db->single();
    }

    public function addCategory($data)
    {
        $this->db->query('INSERT INTO categorias (nombre_categoria, descripcion_categoria, date_added) VALUES (:nombre, :descripcion, :fecha)');
        $this->db->bind(':nombre', $data['nombre_categoria']);
        $this->db->bind(':descripcion', $data['descripcion_categoria']);
        $this->db->bind(':fecha', date('Y-m-d H:i:s'));
        if ($this->db->execute()) {
            return $this->db->lastInsertId();
        }
        return false;
    }

    public function updateCategory($data)
    {
        $this->db->query('UPDATE categorias SET nombre_categoria = :nombre, descripcion_categoria = :descripcion WHERE id_categoria = :id');
        $this->db->bind(':nombre', $data['nombre_categoria']);
        $this->db->bind(':descripcion', $data['descripcion_categoria']);
        $this->db->bind(':id', (int)$data['id_categoria'], PDO::PARAM_INT);
        return $this->db->execute();
    }

    public function hasProducts($id)
    {
        $this->db->query('SELECT COUNT(*) AS total FROM items WHERE CATEGORY = :id');
        $this->db->bind(':id', (int)$id, PDO::PARAM_INT);
        $row = $this->db->single();
        return $row && (int)$row->total > 0;
    }

    public function deleteCategory($id)
    {
        $this->db->query('DELETE FROM categorias WHERE id_categoria = :id');
        $this->db->bind(':id', (int)$id, PDO::PARAM_INT);
        return $this->db->execute();
    }
}
