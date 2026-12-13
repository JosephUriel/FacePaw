-- MySQL / MariaDB
ALTER TABLE usuarios ADD COLUMN version_acceso BIGINT NOT NULL DEFAULT 0;

CREATE TABLE IF NOT EXISTS recuperaciones (
  usuario_id BIGINT UNSIGNED PRIMARY KEY,
  token_hash CHAR(64) NOT NULL UNIQUE,
  cuenta_hash CHAR(64) NOT NULL,
  solicitado_en BIGINT NOT NULL,
  vence_en BIGINT NOT NULL,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS recuperacion_cuotas (
  origen CHAR(64) NOT NULL,
  intervalo BIGINT NOT NULL,
  intentos INTEGER NOT NULL DEFAULT 1,
  PRIMARY KEY (origen, intervalo),
  INDEX idx_recuperacion_cuotas_intervalo (intervalo)
) ENGINE=InnoDB;
