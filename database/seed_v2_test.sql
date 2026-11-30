-- =============================================================================
-- DINEMANAGER v2 — JEU DE DONNÉES D'ESSAI (TEST)
-- À exécuter uniquement sur une base de test après migration_v2.sql
-- =============================================================================

-- 1. Appareils de test (empreintes SHA-256 de jetons fictifs de test)
INSERT IGNORE INTO appareil (type, nom, table_resto_id, empreinte_jeton, actif, derniere_activite)
VALUES
  ('accueil', 'Borne Entrée Principale', NULL, SHA2('TEST_ACCUEIL_TOKEN_V2_001', 256), 1, NOW()),
  ('table',   'Tablette Table 1',         1,    SHA2('TEST_TABLE_1_TOKEN_V2_001', 256), 1, NOW()),
  ('table',   'Tablette Table 2',         2,    SHA2('TEST_TABLE_2_TOKEN_V2_001', 256), 1, NOW());

-- 2. Promotions de test (1 promotion automatique + 1 code promo)
INSERT IGNORE INTO promotion (type, code, nom, mode_reduction, valeur, plat_id, heure_debut, heure_fin, cumulable, actif)
VALUES
  ('AUTO_PLAT',  NULL,          'Happy Hour Plat #1 (-15%)', 'pourcent', 15.00, 1,    '12:00:00', '14:00:00', 0, 1),
  ('CODE_PROMO', 'BIENVENUE10', 'Code Bienvenue 10%',        'pourcent', 10.00, NULL, NULL,       NULL,       0, 1);

-- 3. Postes bar sur les boissons éventuelles (si catégorie boissons existe)
UPDATE plat p
  INNER JOIN categorie c ON p.categorie_id = c.id
  SET p.poste = 'bar'
  WHERE LOWER(c.nom) LIKE '%boisson%' OR LOWER(c.code) LIKE '%boisson%';
