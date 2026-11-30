-- =============================================================================
-- DINEMANAGER v2 — MIGRATION IDEMPOTENTE DU MODÈLE DE DONNÉES
-- Compatible MariaDB 10.4+ / MySQL 8.0+
-- Peut être relancée plusieurs fois sans erreur ni perte de données.
-- =============================================================================

SET FOREIGN_KEY_CHECKS = 0;

-- -----------------------------------------------------------------------------
-- 1. TABLE utilisateur : telephone, photo, ajout rôle barman, retrait caissier
-- -----------------------------------------------------------------------------
SET @col = (SELECT COUNT(*) FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'utilisateur' AND COLUMN_NAME = 'telephone');
SET @s = IF(@col = 0, 'ALTER TABLE utilisateur ADD COLUMN telephone VARCHAR(30) DEFAULT NULL AFTER email', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @col = (SELECT COUNT(*) FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'utilisateur' AND COLUMN_NAME = 'photo');
SET @s = IF(@col = 0, 'ALTER TABLE utilisateur ADD COLUMN photo VARCHAR(255) DEFAULT NULL AFTER avatar', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- Élargir temporairement ENUM rôle pour migrer proprement un éventuel compte caissier sans perte d'audit
SET @role_type = (SELECT COLUMN_TYPE FROM information_schema.COLUMNS
                  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'utilisateur' AND COLUMN_NAME = 'role');
SET @s = IF(@role_type LIKE '%caissier%',
  'ALTER TABLE utilisateur MODIFY COLUMN role ENUM(''gerant'',''serveur'',''cuisinier'',''barman'',''caissier'') NOT NULL',
  'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- Désactiver proprement les anciens comptes caissier tout en conservant les FK (facture, paiement, journal)
UPDATE utilisateur
SET actif = 0,
    role  = 'serveur'
WHERE role = 'caissier';

SET @role_type = (SELECT COLUMN_TYPE FROM information_schema.COLUMNS
                  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'utilisateur' AND COLUMN_NAME = 'role');
SET @s = IF(@role_type <> "enum('gerant','serveur','cuisinier','barman')",
  'ALTER TABLE utilisateur MODIFY COLUMN role ENUM(''gerant'',''serveur'',''cuisinier'',''barman'') NOT NULL',
  'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- Notifications : remplacer 'caissier' par 'gerant' et ajouter 'barman'
SET @notif_type = (SELECT COLUMN_TYPE FROM information_schema.COLUMNS
                   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'notification' AND COLUMN_NAME = 'role_destinataire');
SET @s = IF(@notif_type LIKE '%caissier%',
  'ALTER TABLE notification MODIFY COLUMN role_destinataire ENUM(''gerant'',''serveur'',''cuisinier'',''barman'',''caissier'',''all'') NOT NULL',
  'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

UPDATE notification SET role_destinataire = 'gerant' WHERE role_destinataire = 'caissier';

SET @notif_type = (SELECT COLUMN_TYPE FROM information_schema.COLUMNS
                   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'notification' AND COLUMN_NAME = 'role_destinataire');
SET @s = IF(@notif_type <> "enum('gerant','serveur','cuisinier','barman','all')",
  'ALTER TABLE notification MODIFY COLUMN role_destinataire ENUM(''gerant'',''serveur'',''cuisinier'',''barman'',''all'') NOT NULL',
  'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- Contraintes FK ON DELETE SET NULL sur commande.serveur_id & facture.caissier_id
SET @rule = (SELECT DELETE_RULE FROM information_schema.REFERENTIAL_CONSTRAINTS
             WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'commande' AND CONSTRAINT_NAME = 'fk_commande_serveur');
SET @s = IF(@rule IS NOT NULL AND @rule <> 'SET NULL', 'ALTER TABLE commande DROP FOREIGN KEY fk_commande_serveur', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s = IF(@rule IS NOT NULL AND @rule <> 'SET NULL', 'ALTER TABLE commande MODIFY COLUMN serveur_id INT UNSIGNED DEFAULT NULL', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s = IF(@rule IS NOT NULL AND @rule <> 'SET NULL', 'ALTER TABLE commande ADD CONSTRAINT fk_commande_serveur FOREIGN KEY (serveur_id) REFERENCES utilisateur (id) ON DELETE SET NULL ON UPDATE CASCADE', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @rule = (SELECT DELETE_RULE FROM information_schema.REFERENTIAL_CONSTRAINTS
             WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'facture' AND CONSTRAINT_NAME = 'fk_facture_caissier');
SET @s = IF(@rule IS NOT NULL AND @rule <> 'SET NULL', 'ALTER TABLE facture DROP FOREIGN KEY fk_facture_caissier', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s = IF(@rule IS NOT NULL AND @rule <> 'SET NULL', 'ALTER TABLE facture MODIFY COLUMN caissier_id INT UNSIGNED DEFAULT NULL', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s = IF(@rule IS NOT NULL AND @rule <> 'SET NULL', 'ALTER TABLE facture ADD CONSTRAINT fk_facture_caissier FOREIGN KEY (caissier_id) REFERENCES utilisateur (id) ON DELETE SET NULL ON UPDATE CASCADE', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- -----------------------------------------------------------------------------
-- 2. TABLE table_resto : zone + 5 statuts v2 + coordonnées scène 3D/2D
-- -----------------------------------------------------------------------------
SET @col = (SELECT COUNT(*) FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'table_resto' AND COLUMN_NAME = 'zone');
SET @s = IF(@col = 0, 'ALTER TABLE table_resto ADD COLUMN zone VARCHAR(100) DEFAULT NULL AFTER forme', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @tbl_stat = (SELECT COLUMN_TYPE FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'table_resto' AND COLUMN_NAME = 'statut');
SET @s = IF(@tbl_stat LIKE '%ready%',
  'ALTER TABLE table_resto MODIFY COLUMN statut ENUM(''free'',''occupied'',''ready'',''assigning'',''cleaning'',''out_of_service'') NOT NULL DEFAULT ''free''',
  'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

UPDATE table_resto SET statut = 'occupied' WHERE statut = 'ready';

SET @tbl_stat = (SELECT COLUMN_TYPE FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'table_resto' AND COLUMN_NAME = 'statut');
SET @s = IF(@tbl_stat <> "enum('free','assigning','occupied','cleaning','out_of_service')",
  'ALTER TABLE table_resto MODIFY COLUMN statut ENUM(''free'',''assigning'',''occupied'',''cleaning'',''out_of_service'') NOT NULL DEFAULT ''free''',
  'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @col = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'table_resto' AND COLUMN_NAME = 'pos_x');
SET @s = IF(@col = 0, 'ALTER TABLE table_resto ADD COLUMN pos_x DECIMAL(8,2) NOT NULL DEFAULT 0.00 AFTER forme', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @col = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'table_resto' AND COLUMN_NAME = 'pos_y');
SET @s = IF(@col = 0, 'ALTER TABLE table_resto ADD COLUMN pos_y DECIMAL(8,2) NOT NULL DEFAULT 0.00 AFTER pos_x', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @col = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'table_resto' AND COLUMN_NAME = 'pos_z');
SET @s = IF(@col = 0, 'ALTER TABLE table_resto ADD COLUMN pos_z DECIMAL(8,2) NOT NULL DEFAULT 0.00 AFTER pos_y', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @col = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'table_resto' AND COLUMN_NAME = 'rotation_y');
SET @s = IF(@col = 0, 'ALTER TABLE table_resto ADD COLUMN rotation_y DECIMAL(8,2) NOT NULL DEFAULT 0.00 AFTER pos_z', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @col = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'table_resto' AND COLUMN_NAME = 'largeur');
SET @s = IF(@col = 0, 'ALTER TABLE table_resto ADD COLUMN largeur DECIMAL(8,2) NOT NULL DEFAULT 1.00 AFTER rotation_y', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @col = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'table_resto' AND COLUMN_NAME = 'profondeur');
SET @s = IF(@col = 0, 'ALTER TABLE table_resto ADD COLUMN profondeur DECIMAL(8,2) NOT NULL DEFAULT 1.00 AFTER largeur', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- -----------------------------------------------------------------------------
-- 3. NOUVELLES TABLES v2 (CREATE TABLE IF NOT EXISTS)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS session_table (
  id                        INT UNSIGNED  AUTO_INCREMENT PRIMARY KEY,
  table_resto_id            INT UNSIGNED  NOT NULL,
  jeton_session             VARCHAR(128)  NOT NULL UNIQUE,
  etat                      ENUM('ouverte','paiement_en_cours','active','terminee','expiree')
                            NOT NULL DEFAULT 'ouverte',
  cree_a                    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expire_a                  DATETIME      NOT NULL,
  prolongation_utilisee     TINYINT(1)    NOT NULL DEFAULT 0,
  paiement_en_cours_jusqu_a DATETIME      DEFAULT NULL,
  email_client              VARCHAR(150)  DEFAULT NULL,
  telephone_client          VARCHAR(30)   DEFAULT NULL,
  langue                    ENUM('fr','en') NOT NULL DEFAULT 'fr',
  note_satisfaction         TINYINT UNSIGNED DEFAULT NULL,
  derniere_activite         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  terminee_a                DATETIME      DEFAULT NULL,
  CONSTRAINT fk_session_table_resto FOREIGN KEY (table_resto_id)
    REFERENCES table_resto (id) ON DELETE RESTRICT ON UPDATE CASCADE,
  INDEX idx_session_etat_expire (etat, expire_a),
  INDEX idx_session_table_etat  (table_resto_id, etat)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS appareil (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  type              ENUM('accueil','table') NOT NULL,
  nom               VARCHAR(100) DEFAULT NULL,
  table_resto_id    INT UNSIGNED DEFAULT NULL,
  empreinte_jeton   CHAR(64)     NOT NULL UNIQUE,
  actif             TINYINT(1)   NOT NULL DEFAULT 1,
  derniere_activite DATETIME     DEFAULT NULL,
  cree_a            DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_appareil_table FOREIGN KEY (table_resto_id)
    REFERENCES table_resto (id) ON DELETE SET NULL ON UPDATE CASCADE,
  INDEX idx_appareil_actif (actif, derniere_activite)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS promotion (
  id                     INT UNSIGNED  AUTO_INCREMENT PRIMARY KEY,
  type                   ENUM('AUTO_PLAT','CODE_PROMO') NOT NULL,
  code                   VARCHAR(50)   DEFAULT NULL UNIQUE,
  nom                    VARCHAR(150)  NOT NULL,
  mode_reduction         ENUM('pourcent','montant') NOT NULL DEFAULT 'pourcent',
  valeur                 DECIMAL(10,2) NOT NULL,
  plat_id                INT UNSIGNED  DEFAULT NULL,
  categorie_id           INT UNSIGNED  DEFAULT NULL,
  jours_semaine          VARCHAR(30)   DEFAULT NULL,
  heure_debut            TIME          DEFAULT NULL,
  heure_fin              TIME          DEFAULT NULL,
  date_debut             DATETIME      DEFAULT NULL,
  date_fin               DATETIME      DEFAULT NULL,
  plafond_utilisations   INT UNSIGNED  DEFAULT NULL,
  utilisations_actuelles INT UNSIGNED  NOT NULL DEFAULT 0,
  cumulable              TINYINT(1)    NOT NULL DEFAULT 0,
  actif                  TINYINT(1)    NOT NULL DEFAULT 1,
  cree_a                 DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_promo_plat FOREIGN KEY (plat_id)
    REFERENCES plat (id) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_promo_categorie FOREIGN KEY (categorie_id)
    REFERENCES categorie (id) ON DELETE SET NULL ON UPDATE CASCADE,
  INDEX idx_promo_type_actif (type, actif)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 4. TABLE commande : séparation statut_paiement / statut de préparation
-- -----------------------------------------------------------------------------
ALTER TABLE commande MODIFY COLUMN serveur_id INT UNSIGNED DEFAULT NULL;

SET @col = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'commande' AND COLUMN_NAME = 'session_id');
SET @s = IF(@col = 0, 'ALTER TABLE commande ADD COLUMN session_id INT UNSIGNED DEFAULT NULL AFTER table_resto_id', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @col = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'commande' AND COLUMN_NAME = 'source');
SET @s = IF(@col = 0, 'ALTER TABLE commande ADD COLUMN source ENUM(''accueil'',''table'',''backoffice'') NOT NULL DEFAULT ''backoffice'' AFTER cuisinier_id', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @col = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'commande' AND COLUMN_NAME = 'statut_paiement');
SET @s = IF(@col = 0, 'ALTER TABLE commande ADD COLUMN statut_paiement ENUM(''brouillon'',''paiement_en_cours'',''attente_especes'',''paye'',''rembourse_partiel'',''rembourse'',''annule'') NOT NULL DEFAULT ''brouillon'' AFTER statut', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @col = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'commande' AND COLUMN_NAME = 'montant_brut');
SET @s = IF(@col = 0, 'ALTER TABLE commande ADD COLUMN montant_brut DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER motif_annulation', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @col = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'commande' AND COLUMN_NAME = 'remise_auto_montant');
SET @s = IF(@col = 0, 'ALTER TABLE commande ADD COLUMN remise_auto_montant DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER remise_montant', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @col = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'commande' AND COLUMN_NAME = 'remise_code_montant');
SET @s = IF(@col = 0, 'ALTER TABLE commande ADD COLUMN remise_code_montant DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER remise_auto_montant', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @col = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'commande' AND COLUMN_NAME = 'remise_exc_montant');
SET @s = IF(@col = 0, 'ALTER TABLE commande ADD COLUMN remise_exc_montant DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER remise_code_montant', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @col = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'commande' AND COLUMN_NAME = 'code_promo_id');
SET @s = IF(@col = 0, 'ALTER TABLE commande ADD COLUMN code_promo_id INT UNSIGNED DEFAULT NULL AFTER remise_exc_montant', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @fk = (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'commande' AND CONSTRAINT_NAME = 'fk_commande_session');
SET @s = IF(@fk = 0, 'ALTER TABLE commande ADD CONSTRAINT fk_commande_session FOREIGN KEY (session_id) REFERENCES session_table (id) ON DELETE SET NULL ON UPDATE CASCADE', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @fk = (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'commande' AND CONSTRAINT_NAME = 'fk_commande_promo');
SET @s = IF(@fk = 0, 'ALTER TABLE commande ADD CONSTRAINT fk_commande_promo FOREIGN KEY (code_promo_id) REFERENCES promotion (id) ON DELETE SET NULL ON UPDATE CASCADE', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @idx = (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'commande' AND INDEX_NAME = 'idx_commande_statut_paiement');
SET @s = IF(@idx = 0, 'ALTER TABLE commande ADD INDEX idx_commande_statut_paiement (statut_paiement)', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- Reprise idempotente des données v1 de commande
UPDATE commande SET montant_brut = sous_total WHERE montant_brut = 0.00 AND sous_total > 0.00;
UPDATE commande SET statut_paiement = 'paye', statut = 'servie' WHERE statut = 'payee';
UPDATE commande SET statut_paiement = 'annule' WHERE statut = 'annulee' AND statut_paiement = 'brouillon';
UPDATE commande c
  INNER JOIN facture f ON f.commande_id = c.id AND f.statut = 'payee'
  SET c.statut_paiement = 'paye'
  WHERE c.statut_paiement = 'brouillon';

SET @cmd_stat = (SELECT COLUMN_TYPE FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'commande' AND COLUMN_NAME = 'statut');
SET @s = IF(@cmd_stat LIKE '%payee%',
  'ALTER TABLE commande MODIFY COLUMN statut ENUM(''en_attente'',''en_preparation'',''prete'',''servie'',''annulee'') NOT NULL DEFAULT ''en_attente''',
  'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- -----------------------------------------------------------------------------
-- 5. TABLE paiement + reprise des factures v1 payées
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS paiement (
  id                INT UNSIGNED  AUTO_INCREMENT PRIMARY KEY,
  commande_id       INT UNSIGNED  NOT NULL,
  session_id        INT UNSIGNED  DEFAULT NULL,
  methode           ENUM('momo_mtn','momo_orange','carte','especes') NOT NULL,
  montant           DECIMAL(10,2) NOT NULL,
  statut            ENUM('initie','confirme','echoue','rembourse') NOT NULL DEFAULT 'initie',
  reference_externe VARCHAR(120)  NOT NULL UNIQUE,
  valide_par        INT UNSIGNED  DEFAULT NULL,
  cree_a            DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  confirme_a        DATETIME      DEFAULT NULL,
  CONSTRAINT fk_paiement_commande FOREIGN KEY (commande_id)
    REFERENCES commande (id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_paiement_session FOREIGN KEY (session_id)
    REFERENCES session_table (id) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_paiement_valide_par FOREIGN KEY (valide_par)
    REFERENCES utilisateur (id) ON DELETE SET NULL ON UPDATE CASCADE,
  INDEX idx_paiement_statut (statut, confirme_a)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO paiement (commande_id, session_id, methode, montant, statut, reference_externe, valide_par, cree_a, confirme_a)
SELECT
  f.commande_id,
  NULL,
  CASE f.mode_paiement
    WHEN 'carte' THEN 'carte'
    WHEN 'mobile_money' THEN 'momo_mtn'
    ELSE 'especes'
  END,
  f.total_net,
  'confirme',
  CONCAT('LEGACY-FACT-', f.id),
  f.caissier_id,
  f.date_facturation,
  COALESCE(f.date_paiement, f.date_facturation)
FROM facture f
WHERE f.statut = 'payee';

-- -----------------------------------------------------------------------------
-- 6. TABLES remise_exceptionnelle & appel_serveur
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS remise_exceptionnelle (
  id               INT UNSIGNED  AUTO_INCREMENT PRIMARY KEY,
  commande_id      INT UNSIGNED  NOT NULL,
  gerant_id        INT UNSIGNED  NOT NULL,
  mode_reduction   ENUM('pourcent','montant') NOT NULL DEFAULT 'montant',
  valeur           DECIMAL(10,2) NOT NULL,
  montant_applique DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  motif            VARCHAR(255)  NOT NULL,
  cree_a           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_remise_exc_commande FOREIGN KEY (commande_id)
    REFERENCES commande (id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_remise_exc_gerant FOREIGN KEY (gerant_id)
    REFERENCES utilisateur (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS appel_serveur (
  id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  table_resto_id     INT UNSIGNED NOT NULL,
  session_id         INT UNSIGNED DEFAULT NULL,
  cree_a             DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  pris_en_charge_par INT UNSIGNED DEFAULT NULL,
  traite_a           DATETIME     DEFAULT NULL,
  CONSTRAINT fk_appel_table FOREIGN KEY (table_resto_id)
    REFERENCES table_resto (id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_appel_session FOREIGN KEY (session_id)
    REFERENCES session_table (id) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_appel_serveur FOREIGN KEY (pris_en_charge_par)
    REFERENCES utilisateur (id) ON DELETE SET NULL ON UPDATE CASCADE,
  INDEX idx_appel_ouvert (traite_a)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 7. TABLE plat : poste de préparation (cuisine/bar) + temps_preparation_minutes
-- -----------------------------------------------------------------------------
SET @col = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'plat' AND COLUMN_NAME = 'poste');
SET @s = IF(@col = 0, 'ALTER TABLE plat ADD COLUMN poste ENUM(''cuisine'',''bar'') NOT NULL DEFAULT ''cuisine'' AFTER origine', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @col = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'plat' AND COLUMN_NAME = 'temps_preparation_minutes');
SET @s = IF(@col = 0, 'ALTER TABLE plat ADD COLUMN temps_preparation_minutes INT UNSIGNED NOT NULL DEFAULT 15 AFTER temps_prep_min', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

UPDATE plat SET temps_preparation_minutes = temps_prep_min WHERE temps_preparation_minutes = 15 AND temps_prep_min <> 15;
UPDATE plat p
  INNER JOIN categorie c ON p.categorie_id = c.id
  SET p.poste = 'bar'
  WHERE LOWER(c.code) LIKE '%drink%' OR LOWER(c.nom) LIKE '%boisson%' OR LOWER(COALESCE(p.origine, '')) = 'boisson';

-- -----------------------------------------------------------------------------
-- 8. TABLE ligne_commande : poste, statut_ligne, copie nom, promo
-- -----------------------------------------------------------------------------
SET @col = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ligne_commande' AND COLUMN_NAME = 'poste');
SET @s = IF(@col = 0, 'ALTER TABLE ligne_commande ADD COLUMN poste ENUM(''cuisine'',''bar'') NOT NULL DEFAULT ''cuisine'' AFTER plat_id', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @col = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ligne_commande' AND COLUMN_NAME = 'statut_ligne');
SET @s = IF(@col = 0, 'ALTER TABLE ligne_commande ADD COLUMN statut_ligne ENUM(''a_preparer'',''prete'',''servie'',''annulee'') NOT NULL DEFAULT ''a_preparer'' AFTER poste', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @col = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ligne_commande' AND COLUMN_NAME = 'nom_plat_copie');
SET @s = IF(@col = 0, 'ALTER TABLE ligne_commande ADD COLUMN nom_plat_copie VARCHAR(150) DEFAULT NULL AFTER statut_ligne', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @col = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ligne_commande' AND COLUMN_NAME = 'promotion_id');
SET @s = IF(@col = 0, 'ALTER TABLE ligne_commande ADD COLUMN promotion_id INT UNSIGNED DEFAULT NULL AFTER note_cuisson', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @col = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ligne_commande' AND COLUMN_NAME = 'remise_ligne_montant');
SET @s = IF(@col = 0, 'ALTER TABLE ligne_commande ADD COLUMN remise_ligne_montant DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER promotion_id', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @fk = (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'ligne_commande' AND CONSTRAINT_NAME = 'fk_ligne_promo');
SET @s = IF(@fk = 0, 'ALTER TABLE ligne_commande ADD CONSTRAINT fk_ligne_promo FOREIGN KEY (promotion_id) REFERENCES promotion (id) ON DELETE SET NULL ON UPDATE CASCADE', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

UPDATE ligne_commande lc
  INNER JOIN plat p ON lc.plat_id = p.id
  INNER JOIN commande c ON lc.commande_id = c.id
  SET lc.nom_plat_copie = p.nom,
      lc.poste = p.poste,
      lc.statut_ligne = CASE c.statut
        WHEN 'servie'  THEN 'servie'
        WHEN 'prete'   THEN 'prete'
        WHEN 'annulee' THEN 'annulee'
        ELSE 'a_preparer'
      END
  WHERE lc.nom_plat_copie IS NULL;

-- -----------------------------------------------------------------------------
-- 9. TABLE facture : caissier nullable + session_id + type_facture + multi-factures (avoir)
-- -----------------------------------------------------------------------------
ALTER TABLE facture MODIFY COLUMN caissier_id INT UNSIGNED DEFAULT NULL;
ALTER TABLE facture MODIFY COLUMN statut ENUM('emise','payee','annulee') NOT NULL DEFAULT 'emise';

SET @col = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'facture' AND COLUMN_NAME = 'type_facture');
SET @s = IF(@col = 0, 'ALTER TABLE facture ADD COLUMN type_facture ENUM(''commande'',''recapitulative'',''avoir'') NOT NULL DEFAULT ''commande'' AFTER numero_facture', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @col = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'facture' AND COLUMN_NAME = 'session_id');
SET @s = IF(@col = 0, 'ALTER TABLE facture ADD COLUMN session_id INT UNSIGNED DEFAULT NULL AFTER commande_id', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @idx = (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'facture' AND INDEX_NAME = 'idx_facture_commande');
SET @s = IF(@idx = 0, 'ALTER TABLE facture ADD INDEX idx_facture_commande (commande_id)', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @idx = (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'facture' AND INDEX_NAME = 'commande_id');
SET @s = IF(@idx > 0, 'ALTER TABLE facture DROP INDEX commande_id', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @fk = (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'facture' AND CONSTRAINT_NAME = 'fk_facture_session');
SET @s = IF(@fk = 0, 'ALTER TABLE facture ADD CONSTRAINT fk_facture_session FOREIGN KEY (session_id) REFERENCES session_table (id) ON DELETE SET NULL ON UPDATE CASCADE', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- -----------------------------------------------------------------------------
-- 10. TABLE parametre : paramètres configurables v2 (aucun plafond remise en dur)
-- -----------------------------------------------------------------------------
DELETE FROM parametre WHERE cle = 'remise_max_caissier';

INSERT IGNORE INTO parametre (cle, valeur) VALUES
  ('duree_attribution_min',          '10'),
  ('alerte_expiration_min',          '3'),
  ('prolongation_min',               '5'),
  ('plafond_paiement_numerique_min', '3'),
  ('plafond_especes_min',            '5'),
  ('inactivite_accueil_s',           '60'),
  ('relance_plat_pret_min',          '5'),
  ('inactivite_apres_service_min',   '90'),
  ('rappel_table_a_nettoyer_min',    '15'),
  ('remise_max_exceptionnelle_pct',  ''),
  ('mode_secours',                   '0'),
  ('version_salle',                  '1');

SET FOREIGN_KEY_CHECKS = 1;
