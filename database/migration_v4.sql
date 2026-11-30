-- DINEMANAGER — Migration v4 : permettre la suppression d'un collaborateur
-- tout en CONSERVANT l'historique des commandes et des factures
-- (le serveur / caissier supprimé est remplacé par NULL dans l'historique).
-- Idempotente. Compatible MySQL / MariaDB. Sélectionnez votre base dans phpMyAdmin avant d'exécuter.

-- ───── commande.serveur_id ─────
SET @rule = (SELECT DELETE_RULE FROM information_schema.REFERENTIAL_CONSTRAINTS
             WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'commande' AND CONSTRAINT_NAME = 'fk_commande_serveur');

SET @s = IF(@rule IS NOT NULL AND @rule <> 'SET NULL', 'ALTER TABLE commande DROP FOREIGN KEY fk_commande_serveur', 'SELECT "commande.serveur_id : rien à faire" AS message');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @s = IF(@rule IS NOT NULL AND @rule <> 'SET NULL', 'ALTER TABLE commande MODIFY serveur_id INT UNSIGNED NULL', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @s = IF(@rule IS NOT NULL AND @rule <> 'SET NULL', 'ALTER TABLE commande ADD CONSTRAINT fk_commande_serveur FOREIGN KEY (serveur_id) REFERENCES utilisateur (id) ON DELETE SET NULL ON UPDATE CASCADE', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- ───── facture.caissier_id ─────
SET @rule = (SELECT DELETE_RULE FROM information_schema.REFERENTIAL_CONSTRAINTS
             WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'facture' AND CONSTRAINT_NAME = 'fk_facture_caissier');

SET @s = IF(@rule IS NOT NULL AND @rule <> 'SET NULL', 'ALTER TABLE facture DROP FOREIGN KEY fk_facture_caissier', 'SELECT "facture.caissier_id : rien à faire" AS message');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @s = IF(@rule IS NOT NULL AND @rule <> 'SET NULL', 'ALTER TABLE facture MODIFY caissier_id INT UNSIGNED NULL', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @s = IF(@rule IS NOT NULL AND @rule <> 'SET NULL', 'ALTER TABLE facture ADD CONSTRAINT fk_facture_caissier FOREIGN KEY (caissier_id) REFERENCES utilisateur (id) ON DELETE SET NULL ON UPDATE CASCADE', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
