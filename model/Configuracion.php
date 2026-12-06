<?php
require_once __DIR__ . '/../lib/db.php';

class Configuracion
{
    private $db;

    public function __construct(?DB $db = null)
    {
        $this->db = $db ?? new DB();
    }

    public function getConfig($clave, $default = null)
    {
        $this->db->query('SELECT valor FROM configuracion WHERE clave = :clave');
        $this->db->bind(':clave', $clave);
        $result = $this->db->single();

        return $result ? $result->valor : $default;
    }

    public function setConfig($clave, $valor, $descripcion = '')
    {
        $this->db->query('SELECT id FROM configuracion WHERE clave = :clave');
        $this->db->bind(':clave', $clave);
        $exists = $this->db->single();

        if ($exists) {
            $this->db->query('UPDATE configuracion SET valor = :valor WHERE clave = :clave');
            $this->db->bind(':valor', (string)$valor);
            $this->db->bind(':clave', $clave);
        } else {
            $this->db->query('INSERT INTO configuracion (clave, valor, descripcion) VALUES (:clave, :valor, :descripcion)');
            $this->db->bind(':clave', $clave);
            $this->db->bind(':valor', (string)$valor);
            $this->db->bind(':descripcion', $descripcion);
        }

        return $this->db->execute();
    }

    public function getEmpresaConfig()
    {
        return [
            'nombre' => $this->getConfig('empresa_nombre', 'Mi Empresa'),
            'tipo_rif' => $this->getConfig('empresa_tipo_rif', 'J'),
            'rif' => $this->getConfig('empresa_rif', '00000000-0'),
            'direccion' => $this->getConfig('empresa_direccion', 'Dirección de la empresa'),
            'telefono' => $this->getConfig('empresa_telefono', '(0000) 000-0000'),
            'email' => $this->getConfig('empresa_email', 'info@empresa.com'),
            'impuesto_iva' => $this->getConfig('impuesto_iva', 16)
        ];
    }

    public function initDefaultConfig()
    {
        $defaults = [
            ['empresa_nombre', 'Mi Empresa', 'Nombre de la empresa'],
            ['empresa_tipo_rif', 'J', 'Tipo de RIF (V/E/J/P/G)'],
            ['empresa_rif', '00000000-0', 'Número de RIF'],
            ['empresa_direccion', 'Dirección de la empresa', 'Dirección de la empresa'],
            ['empresa_telefono', '(0000) 000-0000', 'Teléfono de la empresa'],
            ['empresa_email', 'info@empresa.com', 'Email de la empresa'],
            ['impuesto_iva', '16', 'Porcentaje de IVA'],
            ['stock_minimo_alerta', '5', 'Stock mínimo para alertas']
        ];

        foreach ($defaults as $config) {
            $this->db->query('SELECT id FROM configuracion WHERE clave = :clave');
            $this->db->bind(':clave', $config[0]);
            if (!$this->db->single()) {
                $this->setConfig($config[0], $config[1], $config[2]);
            }
        }

        return true;
    }
}
