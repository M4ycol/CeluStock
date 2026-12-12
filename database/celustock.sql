-- =============================================================
-- CeluStock - Esquema de base de datos (MySQL / MariaDB)
-- =============================================================
CREATE DATABASE IF NOT EXISTS `celustock` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `celustock`;

CREATE TABLE IF NOT EXISTS `usuarios` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nombre` VARCHAR(120) NOT NULL,
  `usuario` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `rol` ENUM('jefe','vendedor') NOT NULL DEFAULT 'vendedor',
  `comision_tipo` ENUM('ninguna','fijo','porcentaje') NOT NULL DEFAULT 'ninguna',
  `comision_valor` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `activo` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `configuracion` (
  `id` TINYINT PRIMARY KEY,
  `nombre_tienda` VARCHAR(120) NOT NULL DEFAULT 'CeluStock',
  `telefono` VARCHAR(40) DEFAULT NULL,
  `direccion` VARCHAR(200) DEFAULT NULL,
  `moneda` VARCHAR(10) NOT NULL DEFAULT 'Bs.',
  `codigo_pais` VARCHAR(5) NOT NULL DEFAULT '591',
  `texto_garantia` TEXT,
  `gemini_api_key` VARCHAR(180) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Catálogo de modelos (cada combinación modelo + RAM + memoria + condición)
CREATE TABLE IF NOT EXISTS `modelos` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `marca` VARCHAR(60) NOT NULL,
  `modelo` VARCHAR(100) NOT NULL,
  `ram` VARCHAR(20) NOT NULL,
  `almacenamiento` VARCHAR(20) NOT NULL,
  `color` VARCHAR(40) DEFAULT NULL,
  `condicion` ENUM('nuevo','seminuevo') NOT NULL DEFAULT 'nuevo',
  `imagen` VARCHAR(255) DEFAULT NULL,
  `precio_compra` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `precio_venta` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `precio_minimo` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `stock_libre` INT NOT NULL DEFAULT 0 COMMENT 'Unidades sin IMEI registrado (opción híbrida)',
  `stock_minimo` INT NOT NULL DEFAULT 2,
  `garantia_dias` INT NOT NULL DEFAULT 30,
  `ficha_json` LONGTEXT DEFAULT NULL,
  `activo` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_modelos_marca` (`marca`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Unidades físicas identificadas por IMEI
CREATE TABLE IF NOT EXISTS `imeis` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `modelo_id` INT NOT NULL,
  `imei1` CHAR(15) NOT NULL UNIQUE,
  `imei2` CHAR(15) DEFAULT NULL UNIQUE,
  `color` VARCHAR(60) DEFAULT NULL,
  `estado` ENUM('disponible','vendido') NOT NULL DEFAULT 'disponible',
  `origen` ENUM('registrado','libre') NOT NULL DEFAULT 'registrado',
  `venta_id` INT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_imeis_modelo_estado` (`modelo_id`, `estado`),
  CONSTRAINT `fk_imeis_modelo` FOREIGN KEY (`modelo_id`) REFERENCES `modelos`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `accesorios` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nombre` VARCHAR(120) NOT NULL,
  `precio_compra` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `precio_venta` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `stock` INT NOT NULL DEFAULT 0,
  `activo` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `ventas` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `codigo` VARCHAR(20) DEFAULT NULL UNIQUE,
  `modelo_id` INT NOT NULL,
  `imei_id` INT NOT NULL,
  `marca` VARCHAR(60) NOT NULL,
  `modelo` VARCHAR(100) NOT NULL,
  `ram` VARCHAR(20) NOT NULL,
  `almacenamiento` VARCHAR(20) NOT NULL,
  `condicion` VARCHAR(20) NOT NULL,
  `color` VARCHAR(60) DEFAULT NULL,
  `imei1` CHAR(15) NOT NULL,
  `imei2` CHAR(15) DEFAULT NULL,
  `vendedor_id` INT NOT NULL,
  `cliente_nombre` VARCHAR(120) DEFAULT NULL,
  `cliente_ci` VARCHAR(30) DEFAULT NULL,
  `cliente_telefono` VARCHAR(30) DEFAULT NULL,
  `precio_lista` DECIMAL(10,2) NOT NULL,
  `precio_final` DECIMAL(10,2) NOT NULL,
  `costo` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `comision` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `total_accesorios` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `costo_accesorios` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `total` DECIMAL(10,2) NOT NULL,
  `metodo_pago` ENUM('efectivo','qr','transferencia','tarjeta') NOT NULL DEFAULT 'efectivo',
  `garantia_dias` INT NOT NULL DEFAULT 0,
  `garantia_hasta` DATE DEFAULT NULL,
  `estado` ENUM('vigente','anulada') NOT NULL DEFAULT 'vigente',
  `motivo_anulacion` VARCHAR(255) DEFAULT NULL,
  `anulada_por` INT DEFAULT NULL,
  `anulada_at` DATETIME DEFAULT NULL,
  `notas` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME NOT NULL,
  KEY `idx_ventas_fecha` (`created_at`),
  KEY `idx_ventas_vendedor` (`vendedor_id`),
  KEY `idx_ventas_imei1` (`imei1`),
  KEY `idx_ventas_imei2` (`imei2`),
  CONSTRAINT `fk_ventas_modelo` FOREIGN KEY (`modelo_id`) REFERENCES `modelos`(`id`),
  CONSTRAINT `fk_ventas_vendedor` FOREIGN KEY (`vendedor_id`) REFERENCES `usuarios`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `venta_accesorios` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `venta_id` INT NOT NULL,
  `accesorio_id` INT NOT NULL,
  `nombre` VARCHAR(120) NOT NULL,
  `cantidad` INT NOT NULL,
  `precio_unit` DECIMAL(10,2) NOT NULL,
  `costo_unit` DECIMAL(10,2) NOT NULL DEFAULT 0,
  CONSTRAINT `fk_va_venta` FOREIGN KEY (`venta_id`) REFERENCES `ventas`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Historial de movimientos de stock (auditoría / control anti-robo)
CREATE TABLE IF NOT EXISTS `movimientos_stock` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `modelo_id` INT DEFAULT NULL,
  `accesorio_id` INT DEFAULT NULL,
  `tipo` ENUM('ingreso','venta','anulacion','ajuste') NOT NULL,
  `cantidad` INT NOT NULL,
  `detalle` VARCHAR(255) DEFAULT NULL,
  `usuario_id` INT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_mov_modelo` (`modelo_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
