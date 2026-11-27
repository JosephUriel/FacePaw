CREATE TABLE IF NOT EXISTS veterinarias (
 usuario_id BIGINT UNSIGNED PRIMARY KEY,
 nombre VARCHAR(120) NOT NULL,
 whatsapp VARCHAR(16) NOT NULL,
 activo TINYINT(1) NOT NULL DEFAULT 1,
 CONSTRAINT fk_veterinaria_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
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
