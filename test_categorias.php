<?php
require_once __DIR__ . '/lib/config.php';
require_once __DIR__ . '/lib/db.php';
require_once __DIR__ . '/model/Category.php';

echo "=== TEST CATEGORÍAS ===\n\n";

$categoryModel = new Category();

// Listar categorías
echo "Categorías en BD:\n";
$categorias = $categoryModel->getCategories();
echo "Total: " . count($categorias) . "\n";
foreach ($categorias as $cat) {
    echo "- ID: {$cat->id_categoria}, Nombre: {$cat->nombre_categoria}, Fecha: {$cat->date_added}\n";
}

echo "\n=== FIN TEST ===\n";
