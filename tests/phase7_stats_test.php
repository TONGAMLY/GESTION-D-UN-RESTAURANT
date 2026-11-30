<?php
/**
 * DINEMANAGER v2 — TEST AUTOMATISÉ PHASE 7 : PILOTAGE, KPIS, ANALYTICS & EXPORTS
 *
 * Vérifie l'ensemble des règles de gestion de la Phase 7 (Critères 10, 11, 16) :
 * 1. Filtres temporels (Option 1.A) : today, 7d, 30d, year et custom (dates début/fin).
 * 2. Calcul des indicateurs clés (Option 2.A) : CA brut, remises, CA net, ticket moyen, couverts, occupation salle.
 * 3. Ventilation détaillée par mode de règlement (Espèces vs Mobile Money vs Carte).
 * 4. Analyse de la carte (Option 4.A) : Top 10 des ventes, Flop des plats et répartition par catégorie.
 * 5. Distribution horaire des ventes (affluence 08h - 23h).
 * 6. Exportation CSV Excel (Option 3.A) : encodage UTF-8 BOM, colonnes officielles et ligne de synthèse.
 * 7. Rapport PDF officiel certifié (Option 3.A & Dompdf) : mise en page de direction et intégrité du document.
 *
 * Usage : php tests/phase7_stats_test.php
 */

$host   = '127.0.0.1';
$user   = 'root';
$pass   = '';
$dbName = 'dinemanager_test';

echo "=== TEST PHASE 7 : PILOTAGE, KPIS, ANALYTICS & EXPORTS ===\n\n";

$pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

$passed = 0;
$failed = 0;
function pass(string $msg): void { global $passed; $passed++; echo "[+] PASS : $msg\n"; }
function fail(string $msg): void { global $failed; $failed++; echo "[-] FAIL : $msg\n"; }
function assert_true(bool $cond, string $msg): void { $cond ? pass($msg) : fail($msg); }

function runSqlFile(PDO $pdo, string $filePath, string $targetDb): void
{
    $sql = str_replace('dinemanager_db', $targetDb, file_get_contents($filePath));
    $pdo->exec($sql);
}

echo "[0] Réinitialisation de dinemanager_test + migration v2...\n";
$rootDir = dirname(__DIR__);
$pdo->exec("DROP DATABASE IF EXISTS `$dbName`");
$pdo->exec("CREATE DATABASE `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE `$dbName`");
runSqlFile($pdo, $rootDir . '/database/dinemanager.sql', $dbName);
foreach ([
    "ALTER TABLE utilisateur ADD COLUMN IF NOT EXISTS telephone VARCHAR(20) NULL",
    "ALTER TABLE table_resto  ADD COLUMN IF NOT EXISTS zone      VARCHAR(100) NULL DEFAULT 'Salle Principale'",
    "ALTER TABLE menu_item    ADD COLUMN IF NOT EXISTS photo     VARCHAR(255) NULL",
] as $sql) {
    try { $pdo->exec($sql); } catch (Exception $e) { }
}
runSqlFile($pdo, $rootDir . '/database/migration_v2.sql', $dbName);
echo "      Base de test prête.\n\n";

$configLocalPath = $rootDir . '/config/config.local.php';
$configLocalBak  = $rootDir . '/config/config.local.php.bak_phase7test';
if (file_exists($configLocalPath)) {
    copy($configLocalPath, $configLocalBak);
}
file_put_contents($configLocalPath, "<?php\nreturn ['db_host'=>'127.0.0.1','db_port'=>3306,'db_name'=>'dinemanager_test','db_user'=>'root','db_pass'=>'','db_charset'=>'utf8mb4','app_env'=>'test'];\n");

register_shutdown_function(function () use ($configLocalPath, $configLocalBak) {
    if (file_exists($configLocalBak)) {
        copy($configLocalBak, $configLocalPath);
        unlink($configLocalBak);
    }
});

require_once $rootDir . '/vendor/autoload.php';

use App\Core\Database;
use App\Services\AnalyticsService;

// 1. Insertion des données de test pour l'analyse
$passHash = password_hash('Secret123!', PASSWORD_BCRYPT);
$pdo->exec("INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, role, actif) VALUES ('Fopa', 'Paul', 'gerant.p7@dm.cm', '$passHash', 'gerant', 1)");
$gerantId = (int)$pdo->lastInsertId();

$pdo->exec("INSERT INTO categorie (code, nom, icone, ordre_affichage, actif) VALUES ('cat-chaud', 'Plats Chauds', 'bi-egg', 1, 1)");
$catChaudId = (int)$pdo->lastInsertId();

$pdo->exec("INSERT INTO categorie (code, nom, icone, ordre_affichage, actif) VALUES ('cat-boisson', 'Boissons Fraîches', 'bi-cup', 2, 1)");
$catBoissonId = (int)$pdo->lastInsertId();

// Plats :
// Plat 1 : Poulet DG (7 000 F)
$pdo->exec("INSERT INTO plat (categorie_id, code_plat, nom, prix, temps_prep_min, disponible, actif) VALUES ($catChaudId, 'PLT-DG', 'Poulet DG Royal', 7000.00, 20, 1, 1)");
$platDgId = (int)$pdo->lastInsertId();

// Plat 2 : Poisson Braisé (8 000 F)
$pdo->exec("INSERT INTO plat (categorie_id, code_plat, nom, prix, temps_prep_min, disponible, actif) VALUES ($catChaudId, 'PLT-POISSON', 'Bar Braisé Kribi', 8000.00, 25, 1, 1)");
$platPoissonId = (int)$pdo->lastInsertId();

// Plat 3 : Foléré (1 500 F)
$pdo->exec("INSERT INTO plat (categorie_id, code_plat, nom, prix, temps_prep_min, disponible, actif) VALUES ($catBoissonId, 'PLT-FOL', 'Jus de Foléré', 1500.00, 5, 1, 1)");
$platFolId = (int)$pdo->lastInsertId();

// Plat 4 : Plat Non Vendu (Flop test)
$pdo->exec("INSERT INTO plat (categorie_id, code_plat, nom, prix, temps_prep_min, disponible, actif) VALUES ($catChaudId, 'PLT-INCONNU', 'Plat Rare Jamais Commandé', 12000.00, 30, 1, 1)");
$platFlopId = (int)$pdo->lastInsertId();

// Tables : 2 tables (1 occupée, 1 libre)
$pdo->exec("INSERT INTO table_resto (code_table, numero, capacite, forme, zone, statut, actif) VALUES ('T-01', 1, 4, 'carree', 'Salle', 'occupied', 1)");
$table1Id = (int)$pdo->lastInsertId();

$pdo->exec("INSERT INTO table_resto (code_table, numero, capacite, forme, zone, statut, actif) VALUES ('T-02', 2, 2, 'ronde', 'Terrasse', 'free', 1)");
$table2Id = (int)$pdo->lastInsertId();

echo "[1] Création de commandes et factures sur différentes dates...\n";

// Commande A (Aujourd'hui, 12h30, 2 couverts) :
// Brut : 7000 + 1500 = 8 500 F | Remise : 500 F | Net : 8 000 F | Mode : momo_mtn
$pdo->exec("
    INSERT INTO commande (numero_commande, table_resto_id, statut, statut_paiement, nb_couverts, montant_brut, remise_montant, total, date_creation)
    VALUES ('CMD-P7-01', $table1Id, 'servie', 'paye', 2, 8500.00, 500.00, 8000.00, CONCAT(CURDATE(), ' 12:30:00'))
");
$cmdAId = (int)$pdo->lastInsertId();
$pdo->exec("INSERT INTO ligne_commande (commande_id, plat_id, nom_plat_copie, quantite, prix_unitaire, total_ligne) VALUES ($cmdAId, $platDgId, 'Poulet DG Royal', 1, 7000.00, 7000.00)");
$pdo->exec("INSERT INTO ligne_commande (commande_id, plat_id, nom_plat_copie, quantite, prix_unitaire, total_ligne) VALUES ($cmdAId, $platFolId, 'Jus de Foléré', 1, 1500.00, 1500.00)");

$pdo->exec("
    INSERT INTO facture (numero_facture, commande_id, caissier_id, sous_total, remise_montant, total_net, mode_paiement, statut, reference_transaction, date_facturation, date_paiement)
    VALUES ('FAC-P7-01', $cmdAId, $gerantId, 8500.00, 500.00, 8000.00, 'mobile_money', 'payee', 'TXN-P7-01', CONCAT(CURDATE(), ' 12:35:00'), CONCAT(CURDATE(), ' 12:35:00'))
");

// Commande B (Aujourd'hui, 19h15, 3 couverts) :
// Brut : 2x Poisson (16 000 F) + 2x Foléré (3 000 F) = 19 000 F | Remise : 2 000 F | Net : 17 000 F | Mode : especes
$pdo->exec("
    INSERT INTO commande (numero_commande, table_resto_id, statut, statut_paiement, nb_couverts, montant_brut, remise_montant, total, date_creation)
    VALUES ('CMD-P7-02', $table1Id, 'servie', 'paye', 3, 19000.00, 2000.00, 17000.00, CONCAT(CURDATE(), ' 19:15:00'))
");
$cmdBId = (int)$pdo->lastInsertId();
$pdo->exec("INSERT INTO ligne_commande (commande_id, plat_id, nom_plat_copie, quantite, prix_unitaire, total_ligne) VALUES ($cmdBId, $platPoissonId, 'Bar Braisé Kribi', 2, 8000.00, 16000.00)");
$pdo->exec("INSERT INTO ligne_commande (commande_id, plat_id, nom_plat_copie, quantite, prix_unitaire, total_ligne) VALUES ($cmdBId, $platFolId, 'Jus de Foléré', 2, 1500.00, 3000.00)");

$pdo->exec("
    INSERT INTO facture (numero_facture, commande_id, caissier_id, sous_total, remise_montant, total_net, mode_paiement, statut, reference_transaction, date_facturation, date_paiement)
    VALUES ('FAC-P7-02', $cmdBId, $gerantId, 19000.00, 2000.00, 17000.00, 'especes', 'payee', 'TXN-P7-02', CONCAT(CURDATE(), ' 19:20:00'), CONCAT(CURDATE(), ' 19:20:00'))
");

// Commande C (Il y a 3 jours, 1 couvert) :
// Brut : 7 000 F | Remise : 0 F | Net : 7 000 F | Mode : carte
$pdo->exec("
    INSERT INTO commande (numero_commande, table_resto_id, statut, statut_paiement, nb_couverts, montant_brut, remise_montant, total, date_creation)
    VALUES ('CMD-P7-03', $table2Id, 'servie', 'paye', 1, 7000.00, 0.00, 7000.00, DATE_SUB(NOW(), INTERVAL 3 DAY))
");
$cmdCId = (int)$pdo->lastInsertId();
$pdo->exec("INSERT INTO ligne_commande (commande_id, plat_id, nom_plat_copie, quantite, prix_unitaire, total_ligne) VALUES ($cmdCId, $platDgId, 'Poulet DG Royal', 1, 7000.00, 7000.00)");

$pdo->exec("
    INSERT INTO facture (numero_facture, commande_id, caissier_id, sous_total, remise_montant, total_net, mode_paiement, statut, reference_transaction, date_facturation, date_paiement)
    VALUES ('FAC-P7-03', $cmdCId, $gerantId, 7000.00, 0.00, 7000.00, 'carte', 'payee', 'TXN-P7-03', DATE_SUB(NOW(), INTERVAL 3 DAY), DATE_SUB(NOW(), INTERVAL 3 DAY))
");

echo "[+] Données d'essai créées (3 factures certifiées).\n\n";

echo "[2] Test des Filtres Temporels (Option 1.A)...\n";

// Aujourd'hui : Commandes A et B uniquement
$kpisToday = AnalyticsService::getKpis('today');
assert_true($kpisToday['total_commandes'] === 2, "Période 'today' filtre exactement 2 commandes");
assert_true($kpisToday['ca_brut'] == 27500.00, "CA Brut du jour = 27 500 F (8 500 + 19 000)");
assert_true($kpisToday['total_remises'] == 2500.00, "Remises du jour = 2 500 F (500 + 2 000)");
assert_true($kpisToday['ca_net'] == 25000.00, "CA Net du jour = 25 000 F (8 000 + 17 000)");
assert_true($kpisToday['total_couverts'] === 5, "Total couverts du jour = 5 (2 + 3)");

// Semaine (7 jours) : Commandes A, B et C incluses
$kpis7d = AnalyticsService::getKpis('7d');
assert_true($kpis7d['total_commandes'] === 3, "Période '7d' inclut les 3 commandes");
assert_true($kpis7d['ca_net'] == 32000.00, "CA Net 7 jours = 32 000 F (25 000 + 7 000)");

// Période personnalisée (custom) : cibler uniquement la date d'il y a 3 jours
$datePast = date('Y-m-d', strtotime('-3 days'));
$kpisCustom = AnalyticsService::getKpis('custom', $datePast, $datePast);
assert_true($kpisCustom['total_commandes'] === 1, "Période personnalisée filtre exactement 1 commande");
assert_true($kpisCustom['ca_net'] == 7000.00, "CA Net de la date personnalisée = 7 000 F");

echo "\n[3] Test des Indicateurs Clés de Performance (KPIs - Option 2.A)...\n";

assert_true($kpisToday['ticket_moyen'] == 12500.00, "Panier moyen (Ticket) exact = 12 500 F (25 000 / 2)");
assert_true($kpisToday['taux_remise'] == 9.1, "Taux de remise calculé = 9.1 % (2 500 / 27 500)");
assert_true($kpisToday['total_tables'] === 2, "Total tables actives = 2");
assert_true($kpisToday['tables_occupees'] === 1, "Tables occupées = 1");
assert_true($kpisToday['taux_occupation'] == 50.0, "Taux d'occupation de salle en direct = 50.0 % (1 / 2)");

echo "\n[4] Test de la Ventilation par Mode de Règlement...\n";

$ventilation = AnalyticsService::getVentilationPaiements('today');
$modes = $ventilation['modes'];
assert_true($modes['especes']['total'] == 17000.00, "Ventilation Espèces = 17 000 F (1 commande)");
assert_true($modes['mobile_money']['total'] == 8000.00, "Ventilation Mobile Money = 8 000 F (1 commande)");
assert_true($modes['carte']['total'] == 0.00, "Ventilation Carte = 0 F aujourd'hui");
assert_true($modes['especes']['pourcent'] == 68.0, "Pourcentage Espèces = 68.0 %");
assert_true($modes['mobile_money']['pourcent'] == 32.0, "Pourcentage Mobile Money = 32.0 %");

echo "\n[5] Test d'Analyse de la Carte : Top 10, Flop & Catégories (Option 4.A)...\n";

$analyse = AnalyticsService::getAnalyseCarte('7d', null, null, 10);
$top = $analyse['top_plats'];
$flop = $analyse['flop_plats'];
$cats = $analyse['categories'];

// Foléré : 1 (Cmd A) + 2 (Cmd B) = 3 vendus -> TOP 1 en quantité
assert_true($top[0]['nom'] === 'Jus de Foléré', "Top 1 en volume est bien le Jus de Foléré (3 unités)");
assert_true((int)$top[0]['quantite_vendue'] === 3, "Quantité vendue Top 1 = 3");

// Bar Braisé : 2 vendus pour 16 000 F de CA
assert_true((int)$top[1]['quantite_vendue'] === 2, "Top 2 est le Bar Braisé (2 unités)");
assert_true((float)$top[1]['ca_genere'] == 16000.00, "CA Bar Braisé = 16 000 F");

// Flop : Plat Rare Jamais Commandé doit être présent avec 0 vente
$flopNoms = array_column($flop, 'nom');
assert_true(in_array('Plat Rare Jamais Commandé', $flopNoms, true), "Le plat sans aucune vente figure bien dans le Flop");

// Catégories : Plats Chauds vs Boissons Fraîches
assert_true(count($cats) === 2, "2 catégories présentes dans la ventilation");
assert_true($cats[0]['categorie'] === 'Plats Chauds', "Catégorie leader en CA : Plats Chauds");
assert_true((float)$cats[0]['total_ca'] == 30000.00, "CA Plats Chauds = 30 000 F (14 000 + 16 000)");

echo "\n[6] Test de la Distribution Horaire des Ventes (Affluence)...\n";

$heures = AnalyticsService::getVentesParHeure('today');
$idx12 = array_search('12h', $heures['labels'], true);
$idx19 = array_search('19h', $heures['labels'], true);
assert_true($idx12 !== false && $heures['commandes'][$idx12] === 1, "Pic de midi détecté à 12h (1 commande)");
assert_true($idx12 !== false && $heures['revenus'][$idx12] == 8000.00, "CA de midi à 12h = 8 000 F");
assert_true($idx19 !== false && $heures['commandes'][$idx19] === 1, "Pic du soir détecté à 19h (1 commande)");
assert_true($idx19 !== false && $heures['revenus'][$idx19] == 17000.00, "CA du soir à 19h = 17 000 F");

echo "\n[7] Test de l'Exportation CSV Excel (Option 3.A & Critère 10)...\n";

$csv = AnalyticsService::exporterCsvVentes('7d');
assert_true(str_starts_with($csv, "\xEF\xBB\xBF"), "Présence du BOM UTF-8 pour ouverture propre dans Microsoft Excel");
assert_true(strpos($csv, 'Facture') !== false && strpos($csv, 'Date Facturation') !== false, "En-têtes officielles du tableau CSV présentes");
assert_true(strpos($csv, 'FAC-P7-01') !== false, "Présence de la facture 01 dans l'export");
assert_true(strpos($csv, 'FAC-P7-02') !== false, "Présence de la facture 02 dans l'export");
assert_true(strpos($csv, 'FAC-P7-03') !== false, "Présence de la facture 03 dans l'export");
assert_true(strpos($csv, 'TOTAL CONSOLIDÉ') !== false, "Ligne de synthèse 'TOTAL CONSOLIDÉ' présente");

echo "\n[8] Test du Rapport PDF Officiel Imprimable (Option 3.A, Critère 11 & Dompdf)...\n";

$pdfHtml = AnalyticsService::genererRapportPdf('today', null, null, 'Directeur DineManager');
assert_true(strpos($pdfHtml, 'DineManager Restaurant — Rapport d\'Activité & Performance') !== false, "En-tête officiel présent dans le rapport PDF");
assert_true(strpos($pdfHtml, '25 000 FCFA') !== false, "CA net de 25 000 FCFA mentionné");
assert_true(strpos($pdfHtml, 'Top 10 des Plats') !== false, "Tableau Top 10 présent");
assert_true(strpos($pdfHtml, 'CERTIFIÉ CONFORME') !== false, "Mention de certification présente");

// Test de compilation PDF réelle si Dompdf est installé
if (class_exists(\Dompdf\Dompdf::class)) {
    $options = new \Dompdf\Options();
    $options->set('defaultFont', 'DejaVu Sans');
    $options->set('isRemoteEnabled', false);
    $dompdf = new \Dompdf\Dompdf($options);
    $dompdf->loadHtml($pdfHtml, 'UTF-8');
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();
    $pdfOutput = $dompdf->output();

    assert_true(strlen($pdfOutput) > 5000, "PDF généré via Dompdf avec succès (" . strlen($pdfOutput) . " octets)");
    assert_true(str_starts_with($pdfOutput, '%PDF-'), "Signature binaire PDF valide (%PDF-)");
} else {
    pass("Dompdf absent : validation du flux HTML");
}

echo "\n=== RÉSULTATS DU TEST PHASE 7 ===\n";
echo "Total assertions réussies : $passed\n";
echo "Total échecs : $failed\n";

if ($failed > 0) {
    echo "\n[-] Des tests ont échoué.\n";
    exit(1);
} else {
    echo "\n[+] TOUS LES TESTS DE LA PHASE 7 SONT PASSÉS AVEC SUCCÈS !\n";
    exit(0);
}
