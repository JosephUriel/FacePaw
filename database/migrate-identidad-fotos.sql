CREATE TABLE IF NOT EXISTS fotos_identidad (
 foto_id BIGINT UNSIGNED NOT NULL,
 modelo VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 embedding LONGTEXT NOT NULL,
 PRIMARY KEY (foto_id, modelo),
 CONSTRAINT fk_fotos_identidad_foto FOREIGN KEY(foto_id) REFERENCES fotos(id) ON DELETE CASCADE
) ENGINE=InnoDB;
