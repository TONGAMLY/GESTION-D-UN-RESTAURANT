-- =============================================================================
-- DINEMANAGER v2 — SCRIPT DE RETOUR ARRIÈRE (ROLLBACK) DE migration_v2.sql
-- Restaure le schéma et les données au format v1.
-- =============================================================================

SET FOREIGN_KEY_CHECKS = 0;

-- 1. Restauration des paramètres v1
DELETE FROM parametre WHERE cle IN (
  'duree_attribution_min',
  'alerte_expiration_min',
  'prolongation_min',
  'plafond_paiement_numerique_min',
  'plafond_especes_min',
  'inactivite_accueil_s',
  'relance_plat_pret_min',
  'inactivite_apres_service_min',
  'rappel_table_a_nettoyer_min',
  'remise_max_exceptionnelle_pct',
  'mode_secours',
  'version_salle'
);

INSERT IGNORE INTO parametre (cle, valeur) VALUES ('remise_max_caissier', '10');

-- 2. Restauration de facture
ALTER TABLE facture
  DROP FOREIGN KEY fk_facture_session,
  DROP COLUMN session_id,
  DROP COLUMN type_facture;

UPDATE facture SET caissier_id = 1 WHERE caissier_id IS NULL;
ALTER TABLE facture DROP FOREIGN KEY fk_facture_caissier;
ALTER TABLE facture MODIFY COLUMN caissier_id INT UNSIGNED NOT NULL;
ALTER TABLE facture ADD CONSTRAINT fk_facture_caissier FOREIGN KEY (caissier_id) REFERENCES utilisateur (id) ON DELETE RESTRICT ON UPDATE CASCADE;

-- 3. Restauration de ligne_commande
ALTER TABLE ligne_commande
  DROP FOREIGN KEY fk_ligne_promo,
  DROP COLUMN remise_ligne_montant,
  DROP COLUMN promotion_id,
  DROP COLUMN nom_plat_copie,
  DROP COLUMN statut_ligne,
  DROP COLUMN poste;

-- 4. Restauration de plat
ALTER TABLE plat
  DROP COLUMN temps_preparation_minutes,
  DROP COLUMN poste;

-- 5. Suppression des nouvelles tables dépendantes
DROP TABLE IF EXISTS appel_serveur;
DROP TABLE IF EXISTS remise_exceptionnelle;
DROP TABLE IF EXISTS paiement;

-- 6. Restauration de commande
ALTER TABLE commande
  MODIFY COLUMN statut ENUM('en_attente','en_preparation','prete','servie','payee','annulee')
  NOT NULL DEFAULT 'en_attente';

UPDATE commande SET statut = 'payee' WHERE statut_paiement = 'paye';
UPDATE commande SET statut = 'annulee' WHERE statut_paiement = 'annule';
UPDATE commande SET serveur_id = 1 WHERE serveur_id IS NULL;

ALTER TABLE commande
  DROP FOREIGN KEY fk_commande_session,
  DROP FOREIGN KEY fk_commande_promo,
  DROP FOREIGN KEY fk_commande_serveur,
  DROP INDEX idx_commande_statut_paiement,
  DROP COLUMN code_promo_id,
  DROP COLUMN remise_exc_montant,
  DROP COLUMN remise_code_montant,
  DROP COLUMN remise_auto_montant,
  DROP COLUMN montant_brut,
  DROP COLUMN statut_paiement,
  DROP COLUMN source,
  DROP COLUMN session_id,
  MODIFY COLUMN serveur_id INT UNSIGNED NOT NULL;
ALTER TABLE commande ADD CONSTRAINT fk_commande_serveur FOREIGN KEY (serveur_id) REFERENCES utilisateur (id) ON DELETE RESTRICT ON UPDATE CASCADE;

-- 7. Suppression des tables restantes
DROP TABLE IF EXISTS promotion;
DROP TABLE IF EXISTS appareil;
DROP TABLE IF EXISTS session_table;

-- 8. Restauration de table_resto
ALTER TABLE table_resto
  MODIFY COLUMN statut ENUM('free','occupied','ready') NOT NULL DEFAULT 'free',
  DROP COLUMN profondeur,
  DROP COLUMN largeur,
  DROP COLUMN rotation_y,
  DROP COLUMN pos_z,
  DROP COLUMN pos_y,
  DROP COLUMN pos_x;

SET FOREIGN_KEY_CHECKS = 1;
