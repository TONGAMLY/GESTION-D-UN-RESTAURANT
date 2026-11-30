-- =============================================================================
-- DINEMANAGER v2 — MIGRATION DU MODÈLE DE DONNÉES
-- Compatible MariaDB 10.4+ / MySQL 8.0+
-- Prépare la base pour le libre-service guidé avec paiement préalable
-- sans casser les données existantes.
-- =============================================================================

SET FOREIGN_KEY_CHECKS = 0;

-- -----------------------------------------------------------------------------
-- 1. TABLE table_resto : 5 statuts v2 + coordonnées scène 3D/2D
-- -----------------------------------------------------------------------------
ALTER TABLE table_resto
  MODIFY COLUMN statut ENUM('free','occupied','ready','assigning','cleaning','out_of_service')
  NOT NULL DEFAULT 'free';

UPDATE table_resto SET statut = 'occupied' WHERE statut = 'ready';

ALTER TABLE table_resto
  MODIFY COLUMN statut ENUM('free','assigning','occupied','cleaning','out_of_service')
  NOT NULL DEFAULT 'free',
  ADD COLUMN pos_x      DECIMAL(8,2) NOT NULL DEFAULT 0.00 AFTER forme,
  ADD COLUMN pos_y      DECIMAL(8,2) NOT NULL DEFAULT 0.00 AFTER pos_x,
  ADD COLUMN pos_z      DECIMAL(8,2) NOT NULL DEFAULT 0.00 AFTER pos_y,
  ADD COLUMN rotation_y DECIMAL(8,2) NOT NULL DEFAULT 0.00 AFTER pos_z,
  ADD COLUMN largeur    DECIMAL(8,2) NOT NULL DEFAULT 1.00 AFTER rotation_y,
  ADD COLUMN profondeur DECIMAL(8,2) NOT NULL DEFAULT 1.00 AFTER largeur;

-- -----------------------------------------------------------------------------
-- 2. NOUVELLE TABLE session_table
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

-- -----------------------------------------------------------------------------
-- 3. NOUVELLE TABLE appareil (bornes d'accueil et tablettes de table)
-- -----------------------------------------------------------------------------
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

-- -----------------------------------------------------------------------------
-- 4. NOUVELLE TABLE promotion (promotions automatiques & codes promo)
-- -----------------------------------------------------------------------------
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
-- 5. TABLE commande : séparation statut_paiement / statut de préparation
-- -----------------------------------------------------------------------------
ALTER TABLE commande
  MODIFY COLUMN serveur_id INT UNSIGNED DEFAULT NULL,
  ADD COLUMN session_id          INT UNSIGNED DEFAULT NULL AFTER table_resto_id,
  ADD COLUMN source              ENUM('accueil','table','backoffice') NOT NULL DEFAULT 'backoffice' AFTER cuisinier_id,
  ADD COLUMN statut_paiement     ENUM('brouillon','paiement_en_cours','attente_especes','paye','rembourse_partiel','rembourse','annule')
                                 NOT NULL DEFAULT 'brouillon' AFTER statut,
  ADD COLUMN montant_brut        DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER motif_annulation,
  ADD COLUMN remise_auto_montant DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER remise_montant,
  ADD COLUMN remise_code_montant DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER remise_auto_montant,
  ADD COLUMN remise_exc_montant  DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER remise_code_montant,
  ADD COLUMN code_promo_id       INT UNSIGNED DEFAULT NULL AFTER remise_exc_montant,
  ADD CONSTRAINT fk_commande_session FOREIGN KEY (session_id)
    REFERENCES session_table (id) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT fk_commande_promo FOREIGN KEY (code_promo_id)
    REFERENCES promotion (id) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD INDEX idx_commande_statut_paiement (statut_paiement);

-- Reprise intégrale des données existantes de commande
UPDATE commande SET montant_brut = sous_total WHERE montant_brut = 0.00;
UPDATE commande SET statut_paiement = 'paye', statut = 'servie' WHERE statut = 'payee';
UPDATE commande SET statut_paiement = 'annule' WHERE statut = 'annulee';
UPDATE commande c
  INNER JOIN facture f ON f.commande_id = c.id AND f.statut = 'payee'
  SET c.statut_paiement = 'paye'
  WHERE c.statut_paiement = 'brouillon';

ALTER TABLE commande
  MODIFY COLUMN statut ENUM('en_attente','en_preparation','prete','servie','annulee')
  NOT NULL DEFAULT 'en_attente';

-- -----------------------------------------------------------------------------
-- 6. NOUVELLE TABLE paiement + reprise des factures v1 payées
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
-- 7. NOUVELLE TABLE remise_exceptionnelle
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

-- -----------------------------------------------------------------------------
-- 8. NOUVELLE TABLE appel_serveur
-- -----------------------------------------------------------------------------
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
-- 9. TABLE plat : poste de préparation + temps_preparation_minutes
-- -----------------------------------------------------------------------------
ALTER TABLE plat
  ADD COLUMN poste ENUM('cuisine','bar') NOT NULL DEFAULT 'cuisine' AFTER origine,
  ADD COLUMN temps_preparation_minutes INT UNSIGNED NOT NULL DEFAULT 15 AFTER temps_prep_min;

UPDATE plat SET temps_preparation_minutes = temps_prep_min;

-- -----------------------------------------------------------------------------
-- 10. TABLE ligne_commande : poste, statut_ligne, copie nom, promo
-- -----------------------------------------------------------------------------
ALTER TABLE ligne_commande
  ADD COLUMN poste                ENUM('cuisine','bar') NOT NULL DEFAULT 'cuisine' AFTER plat_id,
  ADD COLUMN statut_ligne         ENUM('a_preparer','prete','servie','annulee') NOT NULL DEFAULT 'a_preparer' AFTER poste,
  ADD COLUMN nom_plat_copie       VARCHAR(150) DEFAULT NULL AFTER statut_ligne,
  ADD COLUMN promotion_id         INT UNSIGNED DEFAULT NULL AFTER note_cuisson,
  ADD COLUMN remise_ligne_montant DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER promotion_id,
  ADD CONSTRAINT fk_ligne_promo FOREIGN KEY (promotion_id)
    REFERENCES promotion (id) ON DELETE SET NULL ON UPDATE CASCADE;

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
      END;

-- -----------------------------------------------------------------------------
-- 11. TABLE facture : caissier nullable + session_id + type_facture
-- -----------------------------------------------------------------------------
ALTER TABLE facture
  MODIFY COLUMN caissier_id INT UNSIGNED DEFAULT NULL,
  ADD COLUMN type_facture ENUM('commande','recapitulative','avoir') NOT NULL DEFAULT 'commande' AFTER numero_facture,
  ADD COLUMN session_id   INT UNSIGNED DEFAULT NULL AFTER commande_id,
  ADD CONSTRAINT fk_facture_session FOREIGN KEY (session_id)
    REFERENCES session_table (id) ON DELETE SET NULL ON UPDATE CASCADE;

-- -----------------------------------------------------------------------------
-- 12. TABLE parametre : paramètres v2 (section 8.1) + version_salle
-- -----------------------------------------------------------------------------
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
  ('remise_max_exceptionnelle_pct',  '30'),
  ('mode_secours',                   '0'),
  ('version_salle',                  '1');

SET FOREIGN_KEY_CHECKS = 1;
