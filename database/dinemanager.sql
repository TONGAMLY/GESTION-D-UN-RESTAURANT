-- =============================================================================
-- DINEMANAGER — BASE DE DONNÉES
-- Conforme au diagramme de classes ET aux APIs existantes
-- Moteur : InnoDB | Encodage : utf8mb4 | Sans données pré-insérées
-- =============================================================================

CREATE DATABASE IF NOT EXISTS dinemanager_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE dinemanager_db;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS recuperation_mdp;
DROP TABLE IF EXISTS notification;
DROP TABLE IF EXISTS journal_activite;
DROP TABLE IF EXISTS facture;
DROP TABLE IF EXISTS ligne_commande;
DROP TABLE IF EXISTS commande;
DROP TABLE IF EXISTS table_resto;
DROP TABLE IF EXISTS plat;
DROP TABLE IF EXISTS categorie;
DROP TABLE IF EXISTS parametre;
DROP TABLE IF EXISTS utilisateur;

SET FOREIGN_KEY_CHECKS = 1;

-- =============================================================================
-- 1. utilisateur
--    Single Table Inheritance : gerant, serveur, cuisinier, caissier
--    {disjoint} : un seul rôle par utilisateur
-- =============================================================================
CREATE TABLE utilisateur (
  id                INT UNSIGNED  AUTO_INCREMENT PRIMARY KEY,
  nom               VARCHAR(80)   NOT NULL,
  prenom            VARCHAR(80)   NOT NULL,
  nom_complet       VARCHAR(160)  GENERATED ALWAYS AS (CONCAT(prenom, ' ', nom)) STORED,
  email             VARCHAR(120)  NOT NULL UNIQUE,
  mot_de_passe      VARCHAR(255)  NOT NULL,
  role              ENUM('gerant', 'serveur', 'cuisinier', 'caissier') NOT NULL,
  avatar            VARCHAR(10)   DEFAULT '👤',
  actif             TINYINT(1)    NOT NULL DEFAULT 1,
  tentatives_echec  INT           NOT NULL DEFAULT 0,
  bloque_jusqu_a    DATETIME      DEFAULT NULL,
  date_creation     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  derniere_connexion DATETIME     DEFAULT NULL,
  INDEX idx_role  (role),
  INDEX idx_actif (actif)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- 2. categorie
-- =============================================================================
CREATE TABLE categorie (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code            VARCHAR(50)  NOT NULL UNIQUE,
  nom             VARCHAR(100) NOT NULL,
  icone           VARCHAR(50)  DEFAULT 'bi-grid',
  ordre_affichage INT          NOT NULL DEFAULT 0,
  actif           TINYINT(1)   NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- 3. plat
--    {prix > 0}
-- =============================================================================
CREATE TABLE plat (
  id            INT UNSIGNED  AUTO_INCREMENT PRIMARY KEY,
  categorie_id  INT UNSIGNED  NOT NULL,
  code_plat     VARCHAR(30)   NOT NULL UNIQUE,
  nom           VARCHAR(150)  NOT NULL,
  description   TEXT          DEFAULT NULL,
  prix          DECIMAL(10,2) NOT NULL CHECK (prix > 0),
  image         VARCHAR(255)  DEFAULT NULL,
  origine       VARCHAR(50)   DEFAULT 'Cameroun',
  temps_prep_min INT UNSIGNED NOT NULL DEFAULT 15,
  disponible    TINYINT(1)    NOT NULL DEFAULT 1,
  actif         TINYINT(1)    NOT NULL DEFAULT 1,
  date_creation DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_plat_categorie FOREIGN KEY (categorie_id)
    REFERENCES categorie (id) ON DELETE RESTRICT ON UPDATE CASCADE,
  INDEX idx_plat_disponible (disponible),
  INDEX idx_plat_nom        (nom)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- 4. table_resto
--    StatutTable : libre | occupee (+ prete : prête à servir, en transit)
--    {capacite > 0}
-- =============================================================================
CREATE TABLE table_resto (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code_table    VARCHAR(10)  NOT NULL UNIQUE,
  numero        INT UNSIGNED NOT NULL UNIQUE,
  capacite      INT UNSIGNED NOT NULL DEFAULT 4 CHECK (capacite > 0),
  forme         VARCHAR(20)  DEFAULT 'carree',
  statut        ENUM('free', 'occupied', 'ready') NOT NULL DEFAULT 'free',
  actif         TINYINT(1)   NOT NULL DEFAULT 1,
  date_creation DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_table_statut (statut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- 5. commande
--    StatutCommande : en_attente | en_preparation | prete | servie | payee | annulee
--    {nb_couverts > 0}
--    {statut = annulee => motif_annulation non vide}
--    /sous_total est dérivé (SUM de ligne_commande) — stocké pour performance
-- =============================================================================
CREATE TABLE commande (
  id               INT UNSIGNED  AUTO_INCREMENT PRIMARY KEY,
  numero_commande  VARCHAR(30)   NOT NULL UNIQUE,
  table_resto_id   INT UNSIGNED  NOT NULL,
  serveur_id       INT UNSIGNED  NOT NULL,
  cuisinier_id     INT UNSIGNED  DEFAULT NULL,
  statut           ENUM('en_attente','en_preparation','prete','servie','payee','annulee')
                   NOT NULL DEFAULT 'en_attente',
  nb_couverts      INT UNSIGNED  NOT NULL DEFAULT 1 CHECK (nb_couverts > 0),
  motif_annulation VARCHAR(255)  DEFAULT NULL,
  sous_total       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  remise_pourcent  DECIMAL(5,2)  NOT NULL DEFAULT 0.00,
  remise_montant   DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  total            DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  envoye_caisse    TINYINT(1)    NOT NULL DEFAULT 0,
  date_creation    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  date_debut_prep  DATETIME      DEFAULT NULL,
  date_prete       DATETIME      DEFAULT NULL,
  date_servie      DATETIME      DEFAULT NULL,
  date_paiement    DATETIME      DEFAULT NULL,
  CONSTRAINT fk_commande_table     FOREIGN KEY (table_resto_id)
    REFERENCES table_resto  (id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_commande_serveur   FOREIGN KEY (serveur_id)
    REFERENCES utilisateur  (id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_commande_cuisinier FOREIGN KEY (cuisinier_id)
    REFERENCES utilisateur  (id) ON DELETE SET NULL ON UPDATE CASCADE,
  INDEX idx_commande_statut   (statut),
  INDEX idx_commande_date     (date_creation),
  INDEX idx_commande_caisse   (envoye_caisse)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- 6. ligne_commande
--    {1 <= quantite <= 99}
--    prix_unitaire copié du plat à la saisie (figé, ne change plus jamais)
--    total_ligne = quantite * prix_unitaire (dénormalisé pour performance)
-- =============================================================================
CREATE TABLE ligne_commande (
  id            INT UNSIGNED  AUTO_INCREMENT PRIMARY KEY,
  commande_id   INT UNSIGNED  NOT NULL,
  plat_id       INT UNSIGNED  NOT NULL,
  quantite      INT UNSIGNED  NOT NULL DEFAULT 1 CHECK (quantite >= 1 AND quantite <= 99),
  prix_unitaire DECIMAL(10,2) NOT NULL,
  total_ligne   DECIMAL(10,2) NOT NULL,
  note_cuisson  VARCHAR(255)  DEFAULT NULL,
  CONSTRAINT fk_ligne_commande FOREIGN KEY (commande_id)
    REFERENCES commande (id) ON DELETE CASCADE  ON UPDATE CASCADE,
  CONSTRAINT fk_ligne_plat     FOREIGN KEY (plat_id)
    REFERENCES plat     (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- 7. facture
--    StatutFacture  : emise | payee
--    ModePaiement   : especes | mobile_money | carte  (nullable avant encaissement)
--    {0 <= remise_pourcent <= 100}
--    {total_net = sous_total - remise_montant + taxe_montant}
--    {statut = payee => mode_paiement non null}
--    commande_id UNIQUE : une commande → au plus une facture
--    Taux et montants figés à l'émission.
-- =============================================================================
CREATE TABLE facture (
  id                    INT UNSIGNED  AUTO_INCREMENT PRIMARY KEY,
  numero_facture        VARCHAR(40)   NOT NULL UNIQUE,
  commande_id           INT UNSIGNED  NOT NULL UNIQUE,
  caissier_id           INT UNSIGNED  NOT NULL,
  sous_total            DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  remise_pourcent       DECIMAL(5,2)  NOT NULL DEFAULT 0.00 CHECK (remise_pourcent >= 0 AND remise_pourcent <= 100),
  remise_montant        DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  accord_gerant_remise  TINYINT(1)    NOT NULL DEFAULT 0,
  taxe_pourcent         DECIMAL(5,2)  NOT NULL DEFAULT 0.00,
  taxe_montant          DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  total_net             DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  mode_paiement         ENUM('especes', 'mobile_money', 'carte') DEFAULT NULL,
  statut                ENUM('emise', 'payee') NOT NULL DEFAULT 'emise',
  montant_recu          DECIMAL(10,2) DEFAULT NULL,
  monnaie_rendue        DECIMAL(10,2) DEFAULT NULL,
  reference_transaction VARCHAR(100)  DEFAULT NULL,
  client_email          VARCHAR(120)  DEFAULT NULL,
  date_facturation      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  date_paiement         DATETIME      DEFAULT NULL,
  CONSTRAINT fk_facture_commande FOREIGN KEY (commande_id)
    REFERENCES commande    (id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_facture_caissier FOREIGN KEY (caissier_id)
    REFERENCES utilisateur (id) ON DELETE RESTRICT ON UPDATE CASCADE,
  INDEX idx_facture_date  (date_facturation),
  INDEX idx_facture_mode  (mode_paiement),
  INDEX idx_facture_statut (statut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- 8. journal_activite
--    Traçabilité de toutes les actions utilisateur
--    utilisateur_id nullable : actions système sans utilisateur connecté
-- =============================================================================
CREATE TABLE journal_activite (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id INT UNSIGNED  DEFAULT NULL,
  action         VARCHAR(100)  NOT NULL,
  entite         VARCHAR(100)  NOT NULL,
  id_entite      INT UNSIGNED  DEFAULT NULL,
  details        TEXT          DEFAULT NULL,
  adresse_ip     VARCHAR(45)   DEFAULT NULL,
  date_action    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_journal_user FOREIGN KEY (utilisateur_id)
    REFERENCES utilisateur (id) ON DELETE SET NULL ON UPDATE CASCADE,
  INDEX idx_journal_date   (date_action),
  INDEX idx_journal_entite (entite)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- 9. parametre
--    Classe <<Configuration>> : paires clé/valeur pour les réglages globaux
--    Exemples : taux_taxe, remise_max_caissier, nom_restaurant, devise...
-- =============================================================================
CREATE TABLE parametre (
  cle    VARCHAR(100) PRIMARY KEY,
  valeur TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- 10. notification
--     Alertes inter-rôles en temps réel (cloche cuisine, caisse, serveur...)
-- =============================================================================
CREATE TABLE notification (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role_destinataire ENUM('gerant', 'serveur', 'cuisinier', 'caissier', 'all') NOT NULL,
  titre             VARCHAR(150) NOT NULL,
  message           TEXT         NOT NULL,
  commande_id       INT UNSIGNED DEFAULT NULL,
  table_numero      INT UNSIGNED DEFAULT NULL,
  lien              VARCHAR(255) DEFAULT '#',
  type              VARCHAR(50)  NOT NULL DEFAULT 'info',
  est_lu            TINYINT(1)   NOT NULL DEFAULT 0,
  date_creation     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_notif_role (role_destinataire, est_lu)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- 11. recuperation_mdp
--     Codes temporaires à 6 chiffres pour réinitialisation sécurisée
-- =============================================================================
CREATE TABLE recuperation_mdp (
  id                   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id       INT UNSIGNED NOT NULL,
  code_hache           VARCHAR(255) NOT NULL,
  tentatives_restantes INT          NOT NULL DEFAULT 3,
  expire_a             DATETIME     NOT NULL,
  utilise              TINYINT(1)   NOT NULL DEFAULT 0,
  date_creation        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_recup_user FOREIGN KEY (utilisateur_id)
    REFERENCES utilisateur (id) ON DELETE CASCADE ON UPDATE CASCADE,
  INDEX idx_recup_validite (utilisateur_id, utilise, expire_a)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- PARAMÈTRES PAR DÉFAUT (seules données initialisées — pas de données métier)
-- =============================================================================
INSERT INTO parametre (cle, valeur) VALUES
  ('taux_taxe',             '0'),
  ('remise_max_caissier',   '10'),
  ('nom_restaurant',        'DineManager'),
  ('devise',                'FCFA'),
  ('session_name',          'DINEMANAGER_SESS');
