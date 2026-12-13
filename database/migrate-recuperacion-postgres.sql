-- Supabase. Otorgar SELECT, INSERT, UPDATE y DELETE de ambas tablas al rol de la web.
BEGIN;
ALTER TABLE facepaw.usuarios ADD COLUMN IF NOT EXISTS version_acceso BIGINT NOT NULL DEFAULT 0;

CREATE TABLE IF NOT EXISTS facepaw.recuperaciones (
  usuario_id BIGINT PRIMARY KEY REFERENCES facepaw.usuarios(id) ON DELETE CASCADE,
  token_hash CHAR(64) NOT NULL UNIQUE,
  cuenta_hash CHAR(64) NOT NULL,
  solicitado_en BIGINT NOT NULL,
  vence_en BIGINT NOT NULL
);

CREATE TABLE IF NOT EXISTS facepaw.recuperacion_cuotas (
  origen CHAR(64) NOT NULL,
  intervalo BIGINT NOT NULL,
  intentos INTEGER NOT NULL DEFAULT 1,
  PRIMARY KEY (origen, intervalo)
);
CREATE INDEX IF NOT EXISTS idx_recuperacion_cuotas_intervalo ON facepaw.recuperacion_cuotas (intervalo);

REVOKE ALL ON facepaw.recuperaciones, facepaw.recuperacion_cuotas FROM PUBLIC;
COMMIT;
