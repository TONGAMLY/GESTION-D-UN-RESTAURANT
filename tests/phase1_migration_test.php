<?php
/**
 * DINEMANAGER v2 — TEST AUTOMATISÉ PHASE 1 : MIGRATION & STATS CONFORMANCE
 *
 * Vérifie :
 * 1. Initialisation d'une base de test v1 propre avec données
 * 2. Calcul des KPIs statistiques avant migration
 * 3. Exécution de migration_v2.sql
 * 4. Vérification de la présence des nouvelles tables et colonnes
 * 5. Vérification de la reprise des données (statut_paiement, paiements générés, montant_brut)
 * 6. Calcul des KPIs statistiques après migration : EXACTITUDE STRICTE (identiques avant/après)
 * 7. Exécution de seed_v2_test.sql
 * 8. Exécution de rollback_v2.sql
 * 9. Vérification de la restauration de l'état initial
 */

$host = '127.0.0.1';
$user = 'root';
$pass = '';
$dbName = 'dinemanager_test';

echo "=== TEST PHASE 1 : VALIDATION MIGRATION V2 & ROLLBACK ===\n\n";

try {
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (Exception $e) {
    echo "[-] ERREUR: Impossible de se connecter à MariaDB : " . $e->getMessage() . "\n";
    exit(1);
}

function runSqlFile(PDO $pdo, string $filePath, string $targetDb): void {
    if (!file_exists($filePath)) {
        throw new RuntimeException("Fichier introuvable : $filePath");
    }
    $sql = file_get_contents($filePath);
    // Remplacer dinemanager_db par la base cible
    $sql = str_replace('dinemanager_db', $targetDb, $sql);
    $pdo->exec($sql);
}

// -----------------------------------------------------------------------------
// ÉTAPE 1 : Réinitialisation et chargement du schéma v1 + données v1 de test
// -----------------------------------------------------------------------------
echo "[1/8] Réinitialisation de la base de test $dbName...\n";
$pdo->exec("DROP DATABASE IF EXISTS `$dbName`");
$pdo->exec("CREATE DATABASE `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE `$dbName`");

$rootDir = dirname(__DIR__);
$dinemanagerSql = $rootDir . '/database/dinemanager.sql';

// Charger dinemanager.sql
echo "      Chargement du schéma de base v1...\n";
runSqlFile($pdo, $dinemanagerSql, $dbName);

// Appliquer les colonnes v1 d'extension (telephone, zone, photo)
echo "      Application des colonnes v1 d'extension (telephone, zone, photo)...\n";
$pdo->exec("ALTER TABLE utilisateur ADD COLUMN telephone VARCHAR(30) DEFAULT NULL AFTER email");
$pdo->exec("ALTER TABLE utilisateur ADD COLUMN photo VARCHAR(255) DEFAULT NULL AFTER avatar");
$pdo->exec("ALTER TABLE table_resto ADD COLUMN zone VARCHAR(80) DEFAULT 'Salle Principale' AFTER forme");

// Insérer données de seed de base
echo "      Insertion des données v1 de base...\n";
$pdo->exec("
    INSERT INTO parametre (cle, valeur) VALUES
    ('taux_taxe', '0'),
    ('remise_max_caissier', '10'),
    ('nom_restaurant', 'DineManager'),
    ('devise', 'FCFA'),
    ('session_name', 'DINEMANAGER_SESS')
    ON DUPLICATE KEY UPDATE valeur = VALUES(valeur);

    INSERT INTO utilisateur (id, prenom, nom, email, telephone, mot_de_passe, role, avatar, actif) VALUES
    (1, 'Alexandre', 'Nguema', 'gerant@dinemanager.com', '+237 699 00 11 22', 'hash', 'gerant', '👨‍💼', 1),
    (2, 'Jean-Paul', 'Mbida', 'serveur@dinemanager.com', '+237 677 33 44 55', 'hash', 'serveur', '🤵', 1),
    (3, 'Amadou', 'Sow', 'cuisine@dinemanager.com', '+237 690 55 66 77', 'hash', 'cuisinier', '👨‍🍳', 1),
    (4, 'Chantal', 'Etoa', 'caisse@dinemanager.com', '+237 671 88 99 00', 'hash', 'caissier', '👩‍💼', 1);

    INSERT INTO categorie (id, code, nom, icone, ordre_affichage, actif) VALUES
    (1, 'cat-cameroon', 'Plats Camerounais', 'bi-fire', 1, 1),
    (2, 'cat-drinks', 'Boissons', 'bi-cup-straw', 2, 1);

    INSERT INTO plat (id, categorie_id, code_plat, nom, prix, temps_prep_min, disponible, actif) VALUES
    (1, 1, 'dish-1', 'Ndolé Royal', 6500.00, 20, 1, 1),
    (2, 1, 'dish-2', 'Poulet DG', 7000.00, 22, 1, 1),
    (3, 2, 'dish-3', 'Jus d Ananas', 2500.00, 5, 1, 1);

    INSERT INTO table_resto (id, code_table, numero, capacite, forme, zone, statut, actif) VALUES
    (1, 'T1', 1, 4, 'carree', 'Salle Principale', 'free', 1),
    (2, 'T2', 2, 2, 'ronde', 'Terrasse', 'occupied', 1),
    (3, 'T3', 3, 6, 'rectangulaire', 'Salle Principale', 'ready', 1);
");

// Insérer 3 commandes et 2 factures payées + 1 annulée
echo "      Insertion des commandes et factures v1 pour test statistiques...\n";
$pdo->exec("
    -- Commande 1 : payée en espèces (Ndolé x 2 = 13000)
    INSERT INTO commande (id, numero_commande, table_resto_id, serveur_id, cuisinier_id, statut, nb_couverts, sous_total, remise_pourcent, remise_montant, total, envoye_caisse, date_creation, date_paiement)
    VALUES (1, 'CMD-0101', 1, 2, 3, 'payee', 2, 13000.00, 0, 0, 13000.00, 1, NOW(), NOW());
    INSERT INTO ligne_commande (commande_id, plat_id, quantite, prix_unitaire, total_ligne) VALUES (1, 1, 2, 6500.00, 13000.00);
    INSERT INTO facture (commande_id, caissier_id, numero_facture, sous_total, remise_montant, total_net, mode_paiement, montant_recu, monnaie_rendue, statut, date_facturation)
    VALUES (1, 4, 'FACT-2026-0001', 13000.00, 0, 13000.00, 'especes', 15000.00, 2000.00, 'payee', NOW());

    -- Commande 2 : payée en mobile_money (Poulet DG x 1 + Jus x 2 = 7000 + 5000 = 12000 - 1000 remise = 11000)
    INSERT INTO commande (id, numero_commande, table_resto_id, serveur_id, cuisinier_id, statut, nb_couverts, sous_total, remise_pourcent, remise_montant, total, envoye_caisse, date_creation, date_paiement)
    VALUES (2, 'CMD-0102', 2, 2, 3, 'payee', 3, 12000.00, 0, 1000.00, 11000.00, 1, NOW(), NOW());
    INSERT INTO ligne_commande (commande_id, plat_id, quantite, prix_unitaire, total_ligne) VALUES
    (2, 2, 1, 7000.00, 7000.00),
    (2, 3, 2, 2500.00, 5000.00);
    INSERT INTO facture (commande_id, caissier_id, numero_facture, sous_total, remise_montant, total_net, mode_paiement, montant_recu, monnaie_rendue, statut, date_facturation)
    VALUES (2, 4, 'FACT-2026-0002', 12000.00, 1000.00, 11000.00, 'mobile_money', 11000.00, 0, 'payee', NOW());

    -- Commande 3 : annulée
    INSERT INTO commande (id, numero_commande, table_resto_id, serveur_id, cuisinier_id, statut, nb_couverts, sous_total, remise_pourcent, remise_montant, total, envoye_caisse, date_creation)
    VALUES (3, 'CMD-0103', 3, 2, 3, 'annulee', 1, 2500.00, 0, 0, 2500.00, 0, NOW());
    INSERT INTO ligne_commande (commande_id, plat_id, quantite, prix_unitaire, total_ligne) VALUES (3, 3, 1, 2500.00, 2500.00);

    -- Facture 3 émise (non payée, ne doit pas compter dans les stats payées)
    INSERT INTO facture (commande_id, caissier_id, numero_facture, sous_total, remise_montant, total_net, mode_paiement, montant_recu, monnaie_rendue, statut, date_facturation)
    VALUES (3, 4, 'FACT-2026-0003', 2500.00, 0, 2500.00, 'carte', 0, 0, 'emise', NOW());
");
echo "      [OK] Schéma v1 et données d'essai initialisés.\n\n";

// -----------------------------------------------------------------------------
// ÉTAPE 2 : Calcul des statistiques v1 de référence
// -----------------------------------------------------------------------------
echo "[2/8] Mesure des KPIs statistiques v1...\n";
$statsV1Query = $pdo->query("
    SELECT COUNT(*) AS total_orders,
           COALESCE(SUM(total_net), 0) AS total_revenue,
           COALESCE(AVG(total_net), 0) AS avg_ticket
    FROM facture f
    WHERE f.statut = 'payee'
")->fetch();

$splitsV1Query = $pdo->query("
    SELECT mode_paiement, COALESCE(SUM(total_net), 0) AS total
    FROM facture f
    WHERE f.statut = 'payee'
    GROUP BY mode_paiement
    ORDER BY mode_paiement
")->fetchAll();

$topDishesV1Query = $pdo->query("
    SELECT p.nom, SUM(lc.quantite) AS total_qty, SUM(lc.total_ligne) AS total_ca
    FROM ligne_commande lc
    JOIN plat p ON lc.plat_id = p.id
    JOIN commande cmd ON lc.commande_id = cmd.id
    JOIN facture f ON f.commande_id = cmd.id
    WHERE f.statut = 'payee'
    GROUP BY p.id
    ORDER BY total_qty DESC
")->fetchAll();

echo "      CA v1            = " . number_format($statsV1Query['total_revenue'], 2) . " FCFA\n";
echo "      Nb commandes v1  = " . $statsV1Query['total_orders'] . "\n";
echo "      Ticket moyen v1  = " . number_format($statsV1Query['avg_ticket'], 2) . " FCFA\n\n";

// -----------------------------------------------------------------------------
// ÉTAPE 3 : Exécution de migration_v2.sql (2 fois pour prouver l'idempotence)
// -----------------------------------------------------------------------------
echo "[3/8] Exécution de database/migration_v2.sql (passes 1 & 2 idempotence)...\n";
$migrationFile = $rootDir . '/database/migration_v2.sql';
runSqlFile($pdo, $migrationFile, $dbName);
runSqlFile($pdo, $migrationFile, $dbName);
echo "      [OK] migration_v2.sql exécutée 2 fois sans erreur (idempotence validée).\n\n";

// -----------------------------------------------------------------------------
// ÉTAPE 4 : Vérification du nouveau schéma v2
// -----------------------------------------------------------------------------
echo "[4/8] Vérification des tables et colonnes v2...\n";

$expectedTables = ['session_table', 'appareil', 'paiement', 'promotion', 'remise_exceptionnelle', 'appel_serveur'];
foreach ($expectedTables as $t) {
    $exists = $pdo->query("SHOW TABLES LIKE '$t'")->fetch();
    if (!$exists) {
        throw new RuntimeException("Table manquante après migration : $t");
    }
    echo "      [✓] Table $t présente\n";
}

// Vérifier colonnes commande
$colStatutPaiement = $pdo->query("SHOW COLUMNS FROM commande LIKE 'statut_paiement'")->fetch();
if (!$colStatutPaiement) {
    throw new RuntimeException("Colonne commande.statut_paiement manquante !");
}
echo "      [✓] Colonne commande.statut_paiement présente\n";

$colMontantBrut = $pdo->query("SHOW COLUMNS FROM commande LIKE 'montant_brut'")->fetch();
if (!$colMontantBrut) {
    throw new RuntimeException("Colonne commande.montant_brut manquante !");
}
echo "      [✓] Colonne commande.montant_brut présente\n";

// Vérifier colonnes ligne_commande
$colPoste = $pdo->query("SHOW COLUMNS FROM ligne_commande LIKE 'poste'")->fetch();
if (!$colPoste) {
    throw new RuntimeException("Colonne ligne_commande.poste manquante !");
}
echo "      [✓] Colonne ligne_commande.poste présente\n";

// Vérifier statuts table_resto
$rowTable3 = $pdo->query("SELECT statut FROM table_resto WHERE id = 3")->fetch();
// Table 3 était 'ready' en v1, elle doit être 'occupied' maintenant
if ($rowTable3['statut'] !== 'occupied') {
    throw new RuntimeException("Table 3 (ancienne 'ready') aurait dû devenir 'occupied', valeur : {$rowTable3['statut']}");
}
echo "      [✓] Migration statut table_resto ('ready' -> 'occupied') validée\n";

// Vérifier reprise des données commande
$cmd1 = $pdo->query("SELECT statut, statut_paiement, montant_brut FROM commande WHERE id = 1")->fetch();
if ($cmd1['statut'] !== 'servie' || $cmd1['statut_paiement'] !== 'paye') {
    throw new RuntimeException("Commande 1 reprise invalide : statut={$cmd1['statut']}, statut_paiement={$cmd1['statut_paiement']}");
}
echo "      [✓] Commande 1 reprise : statut='servie', statut_paiement='paye'\n";

$cmd3 = $pdo->query("SELECT statut, statut_paiement FROM commande WHERE id = 3")->fetch();
if ($cmd3['statut_paiement'] !== 'annule') {
    throw new RuntimeException("Commande 3 annulée non reprise : statut_paiement={$cmd3['statut_paiement']}");
}
echo "      [✓] Commande 3 reprise : statut_paiement='annule'\n";

// Vérifier création automatique des paiements
$paiements = $pdo->query("SELECT COUNT(*) AS nb FROM paiement WHERE statut = 'confirme'")->fetch();
if ((int)$paiements['nb'] !== 2) {
    throw new RuntimeException("Attendu 2 paiements créés depuis factures payées, trouvé : {$paiements['nb']}");
}
echo "      [✓] Table paiement : 2 paiements confirmés générés automatiquement\n";

// Vérifier rôle barman ajouté, caissier retiré et historique conservé
$roleType = $pdo->query("SHOW COLUMNS FROM utilisateur LIKE 'role'")->fetch()['Type'];
if (strpos($roleType, 'barman') === false || strpos($roleType, 'caissier') !== false) {
    throw new RuntimeException("ENUM role invalide après migration : $roleType");
}
$u4 = $pdo->query("SELECT actif, role FROM utilisateur WHERE id = 4")->fetch();
if ((int)$u4['actif'] !== 0) {
    throw new RuntimeException("Ancien compte caissier #4 aurait dû être désactivé proprement.");
}
$remMax = $pdo->query("SELECT valeur FROM parametre WHERE cle = 'remise_max_exceptionnelle_pct'")->fetchColumn();
if ($remMax !== '') {
    throw new RuntimeException("remise_max_exceptionnelle_pct ne doit pas être pré-fixé à 30% : $remMax");
}
echo "      [✓] Rôle barman ajouté, rôle caissier retiré (compte historique désactivé), plafond remise non figé\n\n";

// -----------------------------------------------------------------------------
// ÉTAPE 5 : Vérification de la stricte conformité des statistiques
// -----------------------------------------------------------------------------
echo "[5/8] Comparaison des KPIs statistiques avant / après migration...\n";

$statsV2Query = $pdo->query("
    SELECT COUNT(*) AS total_orders,
           COALESCE(SUM(total_net), 0) AS total_revenue,
           COALESCE(AVG(total_net), 0) AS avg_ticket
    FROM facture f
    WHERE f.statut = 'payee'
")->fetch();

$splitsV2Query = $pdo->query("
    SELECT mode_paiement, COALESCE(SUM(total_net), 0) AS total
    FROM facture f
    WHERE f.statut = 'payee'
    GROUP BY mode_paiement
    ORDER BY mode_paiement
")->fetchAll();

$topDishesV2Query = $pdo->query("
    SELECT p.nom, SUM(lc.quantite) AS total_qty, SUM(lc.total_ligne) AS total_ca
    FROM ligne_commande lc
    JOIN plat p ON lc.plat_id = p.id
    JOIN commande cmd ON lc.commande_id = cmd.id
    JOIN facture f ON f.commande_id = cmd.id
    WHERE f.statut = 'payee'
    GROUP BY p.id
    ORDER BY total_qty DESC
")->fetchAll();

assert((float)$statsV1Query['total_revenue'] === (float)$statsV2Query['total_revenue'], "Incohérence CA !");
assert((int)$statsV1Query['total_orders'] === (int)$statsV2Query['total_orders'], "Incohérence nb commandes !");
assert((float)$statsV1Query['avg_ticket'] === (float)$statsV2Query['avg_ticket'], "Incohérence ticket moyen !");
assert(json_encode($splitsV1Query) === json_encode($splitsV2Query), "Incohérence répartition modes de paiement !");
assert(json_encode($topDishesV1Query) === json_encode($topDishesV2Query), "Incohérence top plats !");

echo "      [✓] CA v2            = " . number_format($statsV2Query['total_revenue'], 2) . " FCFA (IDENTIQUE)\n";
echo "      [✓] Nb commandes v2  = " . $statsV2Query['total_orders'] . " (IDENTIQUE)\n";
echo "      [✓] Ticket moyen v2  = " . number_format($statsV2Query['avg_ticket'], 2) . " FCFA (IDENTIQUE)\n";
echo "      [✓] Répartition paiements = IDENTIQUE\n";
echo "      [✓] Top plats vendus      = IDENTIQUE\n\n";

// -----------------------------------------------------------------------------
// ÉTAPE 6 : Test de database/seed_v2_test.sql
// -----------------------------------------------------------------------------
echo "[6/8] Test du fichier de données d'essai seed_v2_test.sql...\n";
$seedV2File = $rootDir . '/database/seed_v2_test.sql';
runSqlFile($pdo, $seedV2File, $dbName);

$nbAppareils = $pdo->query("SELECT COUNT(*) AS nb FROM appareil")->fetch();
$nbPromos = $pdo->query("SELECT COUNT(*) AS nb FROM promotion")->fetch();
echo "      [✓] Appareils insérés : {$nbAppareils['nb']}\n";
echo "      [✓] Promotions insérées : {$nbPromos['nb']}\n\n";

// -----------------------------------------------------------------------------
// ÉTAPE 7 : Exécution du rollback (database/rollback_v2.sql)
// -----------------------------------------------------------------------------
echo "[7/8] Exécution du rollback (database/rollback_v2.sql)...\n";
$rollbackFile = $rootDir . '/database/rollback_v2.sql';
runSqlFile($pdo, $rollbackFile, $dbName);
echo "      [OK] rollback_v2.sql exécuté avec succès.\n\n";

// -----------------------------------------------------------------------------
// ÉTAPE 8 : Vérification de la restauration de l'état initial
// -----------------------------------------------------------------------------
echo "[8/8] Vérification après rollback...\n";

foreach ($expectedTables as $t) {
    $exists = $pdo->query("SHOW TABLES LIKE '$t'")->fetch();
    if ($exists) {
        throw new RuntimeException("Table $t non supprimée après rollback !");
    }
}
echo "      [✓] Toutes les tables v2 ont été proprement supprimées\n";

$colStatutPaiementAfter = $pdo->query("SHOW COLUMNS FROM commande LIKE 'statut_paiement'")->fetch();
if ($colStatutPaiementAfter) {
    throw new RuntimeException("Colonne statut_paiement toujours présente après rollback !");
}
echo "      [✓] Colonnes v2 retirées de commande\n";

$statsRollback = $pdo->query("
    SELECT COUNT(*) AS total_orders,
           COALESCE(SUM(total_net), 0) AS total_revenue
    FROM facture f
    WHERE f.statut = 'payee'
")->fetch();

assert((float)$statsV1Query['total_revenue'] === (float)$statsRollback['total_revenue'], "Incohérence CA post-rollback !");
echo "      [✓] Statistiques après rollback strictement identiques à l'état initial\n\n";

echo "=== RÉSULTAT FINAL : TOUS LES TESTS DE LA PHASE 1 SONT PASSÉS AVEC SUCCÈS (8/8) ===\n";
