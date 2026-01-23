-- =====================================================
-- INVPOS - Actualización para Tasa Histórica y Tipo Documento
-- Ejecutar en phpMyAdmin después de tener las tablas base
-- =====================================================

-- Agregar columna tasa_bcv a facturas para guardar la tasa del día
ALTER TABLE `facturas` ADD COLUMN `tasa_bcv` DECIMAL(10,2) DEFAULT NULL AFTER `total`;

-- Agregar columna porcentaje_iva para guardar el IVA histórico
ALTER TABLE `facturas` ADD COLUMN `porcentaje_iva` DECIMAL(5,2) DEFAULT 0.00 AFTER `tasa_bcv`;

-- Agregar columna usuario_nombre para referencia
ALTER TABLE `facturas` ADD COLUMN `usuario_nombre` VARCHAR(128) DEFAULT NULL AFTER `usuario_id`;

-- Agregar tipo_documento a clientes (V, E, SC, P)
ALTER TABLE `clientes` ADD COLUMN `tipo_documento` ENUM('V', 'E', 'SC', 'P') DEFAULT 'V' AFTER `nombre`;
