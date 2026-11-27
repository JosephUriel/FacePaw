-- Selecciona primero la base de PetLocate.
SET @petlocate_google_sql = (
  SELECT IF(
    EXISTS(
      SELECT 1 FROM information_schema.COLUMNS
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios' AND COLUMN_NAME = 'google_subject'
    ),
    'SELECT 1',
    'ALTER TABLE usuarios MODIFY COLUMN password_hash VARCHAR(255) NULL, ADD COLUMN google_subject VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NULL UNIQUE'
  )
);
PREPARE petlocate_google_stmt FROM @petlocate_google_sql;
EXECUTE petlocate_google_stmt;
DEALLOCATE PREPARE petlocate_google_stmt;
