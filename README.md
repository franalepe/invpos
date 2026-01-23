# INVPOS - Sistema Integrado de Inventario y Facturación

Sistema que combina la gestión de inventario (de laja-db) con facturación y ventas (de sistema_facturacion) en una arquitectura MVC unificada.

## Estado del Proyecto

✅ **Backend Completado**
- Infraestructura base (DB con transacciones, Config)
- 8 Modelos MVC
- 2 Helpers
- Script de prueba

⏳ **Pendiente**
- Controladores
- Vistas (Frontend)

## Estructura de Directorios

```
invpos/
├── config.json              # Configuración de base de datos
├── newdb.sql               # Esquema de base de datos
├── index.php               # Punto de entrada
├── test_models.php         # Script de prueba
├── lib/
│   ├── config.php          # Carga configuración desde JSON
│   └── db.php              # Clase DB con PDO y transacciones
├── model/
│   ├── Item.php            # Productos/inventario
│   ├── User.php            # Usuarios y autenticación
│   ├── Brand.php           # Marcas
│   ├── Category.php        # Categorías
│   ├── Cliente.php         # Clientes
│   ├── Factura.php         # Facturas (con transacciones)
│   ├── Carrito.php         # Carrito de compras
│   └── Configuracion.php   # Configuración del sistema
├── helpers/
│   ├── session_helper.php  # Sesiones y autenticación
│   └── format_helper.php   # Formateo y validación
├── controller/             # (vacío - por crear)
└── view/                   # (por desarrollar)
```

## Base de Datos

El sistema usa el esquema definido en `newdb.sql` que incluye:

**Tablas de Inventario:**
- `users` - Usuarios del sistema
- `items` - Productos
- `brand` - Marcas
- `categorias` - Categorías
- `historial` - Historial de movimientos

**Tablas de Facturación:**
- `clientes` - Clientes
- `facturas` - Encabezados de facturas
- `factura_detalles` - Detalles de facturas
- `configuracion` - Configuración del sistema

## Instalación

1. **Importar base de datos:**
   ```
   - Abrir phpMyAdmin
   - Crear base de datos 'lajadb' (o la que uses)
   - Importar newdb.sql
   ```

2. **Configurar conexión:**
   - Editar `config.json` con tus credenciales de BD

3. **Probar modelos:**
   ```
   php test_models.php
   ```
   Deberías ver ✓ para todos los modelos

## Modelos Principales

### Item (Inventario)
- CRUD de productos
- Control de stock (increase/decrease)
- Historial de movimientos

### Factura (Ventas)
- Crear facturas con transacciones
- Descuento automático de inventario
- Anulación con restauración de stock
- Generación de números únicos

### Carrito
- Gestión de carrito en sesión
- Validación de stock
- Cálculo de totales e impuestos

### Cliente
- CRUD de clientes
- Soft delete

## Integración Inventario-Facturación

Al crear una factura:
1. Se valida stock de todos los productos
2. Se crea la factura y sus detalles
3. Se descuenta el stock automáticamente
4. Se registra en historial
5. Todo en una transacción (rollback si falla)

Al anular una factura:
1. Se restaura el stock
2. Se registra en historial
3. Se marca como anulada

## Próximos Pasos

1. **Crear Controladores** - Manejar peticiones HTTP
2. **Desarrollar Vistas** - Interfaz de usuario
3. **Implementar Autenticación** - Login/logout
4. **Crear Dashboard** - Panel principal

## Notas Técnicas

- **PDO con Prepared Statements** - Seguridad contra SQL injection
- **Transacciones** - Integridad de datos en facturación
- **MVC Pattern** - Separación de responsabilidades
- **Session Management** - Carrito y autenticación
- **Soft Delete** - Clientes no se eliminan físicamente

## Autor

Integración realizada combinando:
- laja-db (radrian05)
- sistema_facturacion (franalepe)
