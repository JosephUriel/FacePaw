-- PetLocate · En colaboración con Tupoint: MySQL 5.7+/MariaDB compatible; utf8mb4.
CREATE DATABASE IF NOT EXISTS tupoint_mascotas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE tupoint_mascotas;
CREATE TABLE IF NOT EXISTS usuarios (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 nombre VARCHAR(120) NOT NULL,
 correo VARCHAR(190) NOT NULL UNIQUE,
 telefono VARCHAR(25) NULL,
 password_hash VARCHAR(255) NULL,
 google_subject VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NULL UNIQUE,
 api_token CHAR(64) NULL UNIQUE,
 rol ENUM('usuario','admin') NOT NULL DEFAULT 'usuario',
 activo TINYINT(1) NOT NULL DEFAULT 1,
 creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_usuarios_rol(rol)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS reportes (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 usuario_id BIGINT UNSIGNED NOT NULL,
 tipo ENUM('perdida','encontrada') NOT NULL,
 nombre VARCHAR(120) NULL,
 especie VARCHAR(40) NOT NULL,
 color VARCHAR(60) NOT NULL,
 patron ENUM('liso','manchas','rayado','bicolor','') NOT NULL DEFAULT '',
 pelo VARCHAR(40) NOT NULL DEFAULT '',
 orejas VARCHAR(40) NOT NULL DEFAULT '',
 descripcion TEXT NULL,
 fecha_evento DATE NOT NULL,
 latitud DECIMAL(10,7) NOT NULL,
 longitud DECIMAL(10,7) NOT NULL,
 direccion_referencia VARCHAR(220) NOT NULL,
 contacto_nombre VARCHAR(120) NOT NULL,
 contacto_telefono VARCHAR(25) NOT NULL,
 contacto_correo VARCHAR(190) NOT NULL,
 estado ENUM('activo','recuperada','cerrado','oculto') NOT NULL DEFAULT 'activo',
 atributos_json JSON NULL,
 creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 actualizado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_reportes_usuario FOREIGN KEY(usuario_id) REFERENCES usuarios(id),
 INDEX idx_reportes_tipo(tipo), INDEX idx_reportes_especie(especie), INDEX idx_reportes_estado(estado),
 INDEX idx_reportes_tipo_estado(tipo,estado), INDEX idx_reportes_color(color), INDEX idx_reportes_fecha(fecha_evento),
 INDEX idx_reportes_coordenadas(latitud,longitud), INDEX idx_reportes_usuario_fecha(usuario_id,creado_en)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS fotos (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 reporte_id BIGINT UNSIGNED NOT NULL,
 archivo VARCHAR(255) NOT NULL,
 embedding LONGTEXT NULL,
 creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_fotos_reporte FOREIGN KEY(reporte_id) REFERENCES reportes(id) ON DELETE CASCADE,
 INDEX idx_fotos_reporte(reporte_id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS fotos_identidad (
 foto_id BIGINT UNSIGNED NOT NULL,
 modelo VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 embedding LONGTEXT NOT NULL,
 PRIMARY KEY (foto_id, modelo),
 CONSTRAINT fk_fotos_identidad_foto FOREIGN KEY(foto_id) REFERENCES fotos(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS coincidencias (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 reporte_perdido_id BIGINT UNSIGNED NOT NULL,
 reporte_encontrado_id BIGINT UNSIGNED NOT NULL,
 similitud DECIMAL(7,6) NOT NULL,
 estado ENUM('pendiente','confirmada','descartada') NOT NULL DEFAULT 'pendiente',
 creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_coincidencia(reporte_perdido_id,reporte_encontrado_id),
 CONSTRAINT fk_coincidencia_perdido FOREIGN KEY(reporte_perdido_id) REFERENCES reportes(id) ON DELETE CASCADE,
 CONSTRAINT fk_coincidencia_encontrado FOREIGN KEY(reporte_encontrado_id) REFERENCES reportes(id) ON DELETE CASCADE,
 INDEX idx_coincidencia_similitud(similitud), INDEX idx_coincidencia_estado(estado)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS denuncias (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 reporte_id BIGINT UNSIGNED NOT NULL,
 usuario_id BIGINT UNSIGNED NOT NULL,
 motivo VARCHAR(1500) NOT NULL,
 fecha TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_denuncias_reporte FOREIGN KEY(reporte_id) REFERENCES reportes(id) ON DELETE CASCADE,
 CONSTRAINT fk_denuncias_usuario FOREIGN KEY(usuario_id) REFERENCES usuarios(id),
 INDEX idx_denuncias_reporte(reporte_id), INDEX idx_denuncias_fecha(fecha)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notificaciones (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 usuario_id BIGINT UNSIGNED NOT NULL,
 reporte_id BIGINT UNSIGNED NOT NULL,
 tipo ENUM('perdida','encontrada','coincidencia') NOT NULL,
 titulo VARCHAR(160) NOT NULL,
 mensaje VARCHAR(255) NOT NULL,
 leida TINYINT(1) NOT NULL DEFAULT 0,
 creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_notificaciones_usuario_leida(usuario_id, leida),
 FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
 FOREIGN KEY (reporte_id) REFERENCES reportes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS alertas_zona (
 usuario_id BIGINT UNSIGNED PRIMARY KEY,
 latitud DECIMAL(6,3) NOT NULL,
 longitud DECIMAL(6,3) NOT NULL,
 radio_km TINYINT UNSIGNED NOT NULL,
 INDEX idx_alertas_zona_latitud(latitud),
 FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS veterinarias (
 usuario_id BIGINT UNSIGNED PRIMARY KEY,
 nombre VARCHAR(120) NOT NULL,
 whatsapp VARCHAR(16) NOT NULL,
 activo TINYINT(1) NOT NULL DEFAULT 1,
 CONSTRAINT fk_veterinaria_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS veterinarias_mapa (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 veterinaria_id BIGINT UNSIGNED NOT NULL UNIQUE,
 logo VARCHAR(255) NULL,
 distrito VARCHAR(100) NOT NULL DEFAULT '',
 direccion VARCHAR(180) NOT NULL DEFAULT '',
 latitud DECIMAL(9,6) NULL,
 longitud DECIMAL(10,6) NULL,
 publicada TINYINT(1) NOT NULL DEFAULT 0,
 CONSTRAINT fk_mapa_veterinaria FOREIGN KEY (veterinaria_id) REFERENCES veterinarias(usuario_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS adopciones (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 veterinaria_id BIGINT UNSIGNED NOT NULL,
 nombre VARCHAR(100) NOT NULL,
 especie ENUM('Perro','Gato','Otro') NOT NULL,
 sexo ENUM('Macho','Hembra','Sin confirmar') NOT NULL,
 edad VARCHAR(50) NOT NULL DEFAULT '',
 descripcion VARCHAR(1200) NOT NULL,
 foto VARCHAR(255) NOT NULL,
 estado ENUM('disponible','adoptada','oculta') NOT NULL DEFAULT 'disponible',
 creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_adopcion_veterinaria FOREIGN KEY (veterinaria_id) REFERENCES veterinarias(usuario_id),
 INDEX idx_adopciones_publicas (estado, creado_en, id),
 INDEX idx_adopciones_veterinaria (veterinaria_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS campanas_veterinarias (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 titulo VARCHAR(160) NOT NULL,
 organizador VARCHAR(160) NOT NULL,
 servicios VARCHAR(600) NOT NULL,
 afiche VARCHAR(255) DEFAULT NULL,
 publicada TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS campanas_sedes (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 campana_id INT UNSIGNED NOT NULL,
 distrito VARCHAR(100) NOT NULL,
 sector VARCHAR(100) NOT NULL,
 lugar VARCHAR(180) NOT NULL,
 latitud DECIMAL(10,7) NOT NULL,
 longitud DECIMAL(10,7) NOT NULL,
 inicio DATETIME NOT NULL,
 fin DATETIME NOT NULL,
 FOREIGN KEY (campana_id) REFERENCES campanas_veterinarias(id) ON DELETE CASCADE,
 INDEX idx_campanas_sedes_fin (fin, inicio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
