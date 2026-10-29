
USE dinemanager_db;

SET @col_exists = 0;
SELECT COUNT(*) INTO @col_exists 
FROM information_schema.COLUMNS 
WHERE TABLE_SCHEMA = DATABASE() 
  AND TABLE_NAME = 'utilisateur' 
  AND COLUMN_NAME = 'telephone';

SET @stmt = IF(@col_exists = 0, 
  'ALTER TABLE utilisateur ADD COLUMN telephone VARCHAR(30) DEFAULT NULL AFTER email;', 
  'SELECT "Colonne telephone déjà présente" AS message;'
);
PREPARE exec_stmt FROM @stmt;
EXECUTE exec_stmt;
DEALLOCATE PREPARE exec_stmt;


SET @col_exists = 0;
SELECT COUNT(*) INTO @col_exists 
FROM information_schema.COLUMNS 
WHERE TABLE_SCHEMA = DATABASE() 
  AND TABLE_NAME = 'table_resto' 
  AND COLUMN_NAME = 'zone';

SET @stmt = IF(@col_exists = 0, 
  'ALTER TABLE table_resto ADD COLUMN zone VARCHAR(80) DEFAULT "Salle Principale" AFTER forme;', 
  'SELECT "Colonne zone déjà présente" AS message;'
);
PREPARE exec_stmt FROM @stmt;
EXECUTE exec_stmt;
DEALLOCATE PREPARE exec_stmt;


CREATE INDEX IF NOT EXISTS idx_utilisateur_email ON utilisateur (email);
CREATE INDEX IF NOT EXISTS idx_table_resto_numero ON table_resto (numero);
CREATE INDEX IF NOT EXISTS idx_commande_table ON commande (table_resto_id);
