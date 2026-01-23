<?php

/**
 * Script de prueba para verificar que todos los modelos se pueden instanciar correctamente
 * Este script NO realiza operaciones en la base de datos, solo verifica la sintaxis y estructura
 */

// Iniciar sesión (necesario para algunos modelos)
session_start();

echo "=== PRUEBA DE MODELOS - INVPOS ===\n\n";

// Incluir configuración
require_once __DIR__ . '/lib/config.php';
require_once __DIR__ . '/lib/db.php';

echo "✓ Configuración y DB cargados\n";

// Probar modelos de inventario
echo "\n--- Modelos de Inventario ---\n";

try {
    require_once __DIR__ . '/model/Item.php';
    $itemModel = new Item();
    echo "✓ Item model OK\n";
} catch (Exception $e) {
    echo "✗ Error en Item model: " . $e->getMessage() . "\n";
}

try {
    require_once __DIR__ . '/model/User.php';
    $userModel = new User();
    echo "✓ User model OK\n";
} catch (Exception $e) {
    echo "✗ Error en User model: " . $e->getMessage() . "\n";
}

try {
    require_once __DIR__ . '/model/Brand.php';
    $brandModel = new Brand();
    echo "✓ Brand model OK\n";
} catch (Exception $e) {
    echo "✗ Error en Brand model: " . $e->getMessage() . "\n";
}

try {
    require_once __DIR__ . '/model/Category.php';
    $categoryModel = new Category();
    echo "✓ Category model OK\n";
} catch (Exception $e) {
    echo "✗ Error en Category model: " . $e->getMessage() . "\n";
}

// Probar modelos de facturación
echo "\n--- Modelos de Facturación ---\n";

try {
    require_once __DIR__ . '/model/Cliente.php';
    $clienteModel = new Cliente();
    echo "✓ Cliente model OK\n";
} catch (Exception $e) {
    echo "✗ Error en Cliente model: " . $e->getMessage() . "\n";
}

try {
    require_once __DIR__ . '/model/Configuracion.php';
    $configModel = new Configuracion();
    echo "✓ Configuracion model OK\n";
} catch (Exception $e) {
    echo "✗ Error en Configuracion model: " . $e->getMessage() . "\n";
}

try {
    require_once __DIR__ . '/model/Carrito.php';
    $carritoModel = new Carrito();
    echo "✓ Carrito model OK\n";
} catch (Exception $e) {
    echo "✗ Error en Carrito model: " . $e->getMessage() . "\n";
}

try {
    require_once __DIR__ . '/model/Factura.php';
    $facturaModel = new Factura();
    echo "✓ Factura model OK\n";
} catch (Exception $e) {
    echo "✗ Error en Factura model: " . $e->getMessage() . "\n";
}

// Probar helpers
echo "\n--- Helpers ---\n";

try {
    require_once __DIR__ . '/helpers/session_helper.php';
    echo "✓ session_helper.php OK\n";
} catch (Exception $e) {
    echo "✗ Error en session_helper.php: " . $e->getMessage() . "\n";
}

try {
    require_once __DIR__ . '/helpers/format_helper.php';
    echo "✓ format_helper.php OK\n";

    // Probar algunas funciones
    $formatted = formatCurrency(1234.56);
    echo "  - formatCurrency(1234.56) = $formatted\n";

    $date = formatDate('2025-12-04');
    echo "  - formatDate('2025-12-04') = $date\n";
} catch (Exception $e) {
    echo "✗ Error en format_helper.php: " . $e->getMessage() . "\n";
}

echo "\n=== FIN DE PRUEBAS ===\n";
echo "\nSi todos los modelos muestran ✓, la estructura está correcta.\n";
echo "El siguiente paso es importar newdb.sql en tu base de datos.\n";
