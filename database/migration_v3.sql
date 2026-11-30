-- DINEMANAGER — Migration v3 : photo de profil des utilisateurs
-- Idempotente : peut être relancée sans erreur. Compatible MySQL / MariaDB (O2switch).
-- Sur O2switch : sélectionnez d'abord votre base dans phpMyAdmin, puis onglet SQL.

SET @col_exists = 0;
SELECT COUNT(*) INTO @col_exists
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'utilisateur'
  AND COLUMN_NAME = 'photo';

SET @stmt = IF(@col_exists = 0,
  'ALTER TABLE utilisateur ADD COLUMN photo VARCHAR(255) DEFAULT NULL AFTER avatar;',
  'SELECT "Colonne photo déjà présente" AS message;'
);
PREPARE exec_stmt FROM @stmt;
EXECUTE exec_stmt;
DEALLOCATE PREPARE exec_stmt;
