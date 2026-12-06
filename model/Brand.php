<?php
require_once __DIR__ . '/../lib/db.php';

class Brand
{
    private $db;

    public function __construct(?DB $db = null)
    {
        $this->db = $db ?? new DB();
    }

    public function getBrands()
    {
        $this->db->query('SELECT * FROM brand ORDER BY date_added DESC');
        return $this->db->resultSet();
    }

    public function getBrandById($id)
    {
        $this->db->query('SELECT * FROM brand WHERE id_brand = :id');
        $this->db->bind(':id', (int)$id, PDO::PARAM_INT);
        return $this->db->single();
    }

    public function addBrand($data)
    {
        $this->db->query('INSERT INTO brand (name_brand, description_brand, date_added) VALUES (:name, :description, :date)');
        $this->db->bind(':name', $data['name_brand']);
        $this->db->bind(':description', $data['description_brand']);
        $this->db->bind(':date', date('Y-m-d H:i:s'));
        if ($this->db->execute()) {
            return $this->db->lastInsertId();
        }
        return false;
    }

    public function updateBrand($data)
    {
        $this->db->query('UPDATE brand SET name_brand = :name, description_brand = :description WHERE id_brand = :id');
        $this->db->bind(':name', $data['name_brand']);
        $this->db->bind(':description', $data['description_brand']);
        $this->db->bind(':id', (int)$data['id_brand'], PDO::PARAM_INT);
        return $this->db->execute();
    }

    public function hasProducts($id)
    {
        $this->db->query('SELECT COUNT(*) AS total FROM items WHERE BRAND = :id');
        $this->db->bind(':id', (int)$id, PDO::PARAM_INT);
        $row = $this->db->single();
        return $row && (int)$row->total > 0;
    }

    public function deleteBrand($id)
    {
        $this->db->query('DELETE FROM brand WHERE id_brand = :id');
        $this->db->bind(':id', (int)$id, PDO::PARAM_INT);
        return $this->db->execute();
    }
}
