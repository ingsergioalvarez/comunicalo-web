-- Vendedores (asesores) verificados para el QR de los volantes, sus visitas y el bloqueo del panel.
-- Ejecútalo una vez en phpMyAdmin (pestaña SQL) sobre la misma base de la tabla leads.
CREATE TABLE IF NOT EXISTS asesores (
  id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  creado  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  codigo  CHAR(6)      NOT NULL,           -- va en el QR (?a=CODIGO); se puede regenerar si un volante se filtra
  nombre  VARCHAR(80)  NOT NULL,
  celular CHAR(10)     NOT NULL,           -- 10 dígitos, sin lada de país
  marcas  VARCHAR(10)  NOT NULL DEFAULT 'hogar', -- hogar | maxvision | ambas
  activo  TINYINT(1)   NOT NULL DEFAULT 1,
  notas   VARCHAR(255) NOT NULL DEFAULT '',
  UNIQUE KEY uq_codigo (codigo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Escaneos del QR: una fila por IP, asesor y día
CREATE TABLE IF NOT EXISTS asesor_visitas (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  creado    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  asesor_id INT UNSIGNED NOT NULL,
  dia       DATE        NOT NULL,
  ip        VARCHAR(45) NOT NULL DEFAULT '',
  UNIQUE KEY uq_visita (asesor_id, dia, ip),
  INDEX idx_asesor_dia (asesor_id, dia)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Intentos fallidos de entrar al panel y consultas de códigos (para frenar a quien prueba al azar)
CREATE TABLE IF NOT EXISTS intentos (
  id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  creado TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  tipo   VARCHAR(12) NOT NULL,             -- login | codigo
  ip     VARCHAR(45) NOT NULL DEFAULT '',
  INDEX idx_tipo_ip (tipo, ip, creado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Asesor que trajo cada lead (lo valida lead.php con el código)
ALTER TABLE leads ADD COLUMN asesor_id INT UNSIGNED NULL AFTER pagina, ADD INDEX idx_asesor (asesor_id);

-- 2026-11-03: número para llamadas (algunos asesores usan WhatsApp en una línea y llamadas en otra)
ALTER TABLE asesores ADD COLUMN telefono CHAR(10) NOT NULL DEFAULT '' AFTER celular;
UPDATE asesores SET telefono = celular WHERE telefono = '';
