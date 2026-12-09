-- Ejecutar en Supabase antes de activar FACEPAW_SESSION_DRIVER=pgsql en Vercel.
-- Crear una política RLS FOR ALL para el rol de la web y concederle SELECT, INSERT, UPDATE y DELETE.
BEGIN;
CREATE TABLE IF NOT EXISTS facepaw.sesiones_web (
  id varchar(128) PRIMARY KEY,
  contenido text NOT NULL,
  vence_en bigint NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_sesiones_web_vence_en ON facepaw.sesiones_web (vence_en);
ALTER TABLE facepaw.sesiones_web ENABLE ROW LEVEL SECURITY;
REVOKE ALL ON facepaw.sesiones_web FROM PUBLIC;
COMMIT;
