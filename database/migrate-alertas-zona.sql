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
