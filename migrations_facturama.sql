-- =====================================================
-- SCRIPT SQL PARA AGREGAR FUNCIONALIDAD DE FACTURAMA
-- Ejecuta esto en tu base de datos 'papeleria'
-- =====================================================

-- 1. Tabla de clientes para facturación
CREATE TABLE IF NOT EXISTS clientes_facturacion (
    id INT AUTO_INCREMENT PRIMARY KEY,
    rfc VARCHAR(13) UNIQUE NOT NULL,
    razon_social VARCHAR(255) NOT NULL,
    correo VARCHAR(255),
    telefono VARCHAR(20),
    regimen VARCHAR(5),
    uso_cfdi VARCHAR(5),
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 2. Agregar columnas a la tabla 'venta' para rastrear facturación
-- (Si estas columnas ya existen, ignora estos comandos)
ALTER TABLE venta ADD COLUMN IF NOT EXISTS factura_id VARCHAR(100);
ALTER TABLE venta ADD COLUMN IF NOT EXISTS facturado_en TIMESTAMP NULL;

-- 3. Crear índices para búsquedas rápidas
CREATE INDEX IF NOT EXISTS idx_rfc ON clientes_facturacion(rfc);
CREATE INDEX IF NOT EXISTS idx_factura_id ON venta(factura_id);

-- =====================================================
-- FIN DEL SCRIPT
-- =====================================================
