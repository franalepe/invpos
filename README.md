# INVPOS

Sistema web de inventario y notas de venta orientado a comercios de repuestos automotrices, con soporte multimoneda (USD / Bs según tasa BCV), control de usuarios por roles, autenticación en dos pasos (TOTP) y bitácora de auditoría.

## Requisitos

- PHP 8.0+ con extensiones `pdo_mysql` y `curl`
- MySQL 5.7+ o MariaDB 10.4+
- Servidor web Apache (`mod_rewrite` / `.htaccess` habilitado)

## Instalación

1. Clonar el repositorio dentro del directorio público del servidor web (por ejemplo `htdocs/invpos`).
2. Copiar `config.example.json` a `config.json` y configurar las credenciales de base de datos, Google reCAPTCHA v2 y API de consulta BCV.
3. Crear una base de datos vacía en MySQL/MariaDB (por defecto `newdb`) e importar `newdb.sql`.
4. *(Opcional)* Importar `seed_repuestos.sql` para precargar marcas y categorías automotrices.
5. Ingresar desde el navegador y cambiar de inmediato la contraseña y palabra secreta del usuario administrador inicial.

## Estructura del Proyecto

```text
invpos/
├── controller/       # Endpoints HTTP y validación de peticiones
├── helpers/          # Sesión, CSRF, bitácora, TOTP y consulta de tasa BCV
├── lib/              # Carga de configuración y wrapper PDO
├── model/            # Acceso a datos y transacciones de negocio
├── view/             # Vistas PHP, plantillas base y recursos estáticos (CSS/JS)
├── config.example.json
├── index.php
└── newdb.sql
```

## Módulos Principales

- **Inventario:** Gestión de productos, marcas, categorías y movimientos manuales o automáticos de stock.
- **Ventas:** Carrito de venta, cálculo de IVA, conversión referencial en bolívares con registro de tasa histórica y emisión/anulación de notas de venta.
- **Clientes:** Directorio de clientes con búsqueda rápida por nombre o documento.
- **Seguridad y Auditoría:** Sesiones con protección CSRF, bloqueo temporal por intentos fallidos, segundo factor compatible con Google Authenticator, dispositivos de confianza por 30 días y registro exportable de eventos en `audit_log`.
