<?php
/**
 * DINEMANAGER v2 — TEST AUTOMATISÉ PHASE 5 : CUISINE, BAR, SERVICE & NETTOYAGE
 *
 * Vérifie le cycle complet de bout en bout (Critères 8, 13, 14, 16) :
 * 1. Filtrage cuisine/bar par poste sur commandes payées uniquement
 * 2. Ligne prête -> notification serveur + transition commande en_preparation -> prete
 * 3. Tableau de bord serveur épuré (plats prêts, appels, tables à nettoyer)
 * 4. Relance plat prêt (> 5 min) et alerte inactivité après service (> 90 min)
 * 5. Service complet (ligne servie -> commande servie)
 * 6. Fin de repas client : sondage, récapitulatif session, table -> 'cleaning'
 * 7. Validation nettoyage par serveur : table 'cleaning' -> 'free' + version_salle++
 *
 * Usage : php tests/phase5_cycle_test.php
 */

$host   = '127.0.0.1';
$user   = 'root';
$pass   = '';
$dbName = 'dinemanager_test';

echo "=== TEST PHASE 5 : CUISINE, BAR, SERVICE & NETTOYAGE ===\n\n";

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
$configLocalBak  = $rootDir . '/config/config.local.php.bak_phase5test';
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

spl_autoload_register(function (string $class) use ($rootDir) {
    $file = $rootDir . '/app/' . str_replace(['App\\', '\\'], ['', '/'], $class) . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});
require_once $rootDir . '/app/Core/Database.php';
App\Core\Database::getPdo()->exec("USE `$dbName`");

use App\Models\AppelServeur;
use App\Models\RestaurantTable;
use App\Models\SessionTable;
use App\Services\KitchenService;
use App\Services\Payment\PaymentService;

// Données de base : serveur, cuisinier, table, plat cuisine + boisson bar
$passHash = password_hash('Test1234!', PASSWORD_BCRYPT);
$pdo->exec("INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, role, actif) VALUES ('Serveur', 'Test', 'serv5@test.cm', '$passHash', 'serveur', 1)");
$serveurId = (int)$pdo->lastInsertId();
$pdo->exec("INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, role, actif) VALUES ('Chef', 'Test', 'chef5@test.cm', '$passHash', 'cuisinier', 1)");
$cookId = (int)$pdo->lastInsertId();

$pdo->exec("INSERT INTO table_resto (code_table, numero, capacite, forme, statut, actif) VALUES ('T-P5-1', 301, 4, 'carree', 'free', 1)");
$t1Id = (int)$pdo->lastInsertId();

$pdo->exec("INSERT INTO categorie (code, nom, icone, ordre_affichage, actif) VALUES ('cat-p5', 'Menu P5', 'bi-cup', 1, 1)");
$catId = (int)$pdo->lastInsertId();

$pdo->exec("INSERT INTO plat (code_plat, nom, description, prix, poste, categorie_id, temps_prep_min, disponible, actif) VALUES ('PLT-CUIS', 'Poulet Braisé', 'Plat chaud', 4000.00, 'cuisine', $catId, 15, 1, 1)");
$platCuisId = (int)$pdo->lastInsertId();

$pdo->exec("INSERT INTO plat (code_plat, nom, description, prix, poste, categorie_id, temps_prep_min, disponible, actif) VALUES ('PLT-BAR', 'Jus de Bissap', 'Boisson fraîche', 1500.00, 'bar', $catId, 3, 1, 1)");
$platBarId = (int)$pdo->lastInsertId();

// ---------------------------------------------------------------------------
// 1. Cycle complet : Attribution -> Paiement -> Confirmation 4C
// ---------------------------------------------------------------------------
echo "[1] Attribution table + Paiement confirmé (Cuisine + Bar)...\n";
$att = SessionTable::attribuerTable($t1Id, 'fr');
$init = PaymentService::initierPaiement($att['jeton_session'], 'momo_mtn', '677001122', null, [
    ['plat_id' => $platCuisId, 'quantite' => 1],
    ['plat_id' => $platBarId,  'quantite' => 2],
]);

// Avant paiement : écran cuisine vide
assert_true(count(KitchenService::getCommandesParPoste('tous')) === 0, "Aucune commande non payée en cuisine");

$conf = PaymentService::confirmerPaiement($init['reference_externe'], null);
assert_true($conf['success'] === true, "Paiement confirmé via 4C");

// ---------------------------------------------------------------------------
// 2. Filtrage par poste (Cuisine vs Bar vs Tous)
// ---------------------------------------------------------------------------
echo "\n[2] Filtrage cuisine/bar par poste...\n";
$ordersTous    = KitchenService::getCommandesParPoste('tous');
$ordersCuisine = KitchenService::getCommandesParPoste('cuisine');
$ordersBar     = KitchenService::getCommandesParPoste('bar');

assert_true(count($ordersTous) === 1 && count($ordersTous[0]['lignes']) === 2, "Vue 'tous' affiche les 2 lignes");
assert_true(count($ordersCuisine) === 1 && count($ordersCuisine[0]['lignes']) === 1 && $ordersCuisine[0]['lignes'][0]['poste'] === 'cuisine', "Vue 'cuisine' filtre uniquement le plat cuisine");
assert_true(count($ordersBar) === 1 && count($ordersBar[0]['lignes']) === 1 && $ordersBar[0]['lignes'][0]['poste'] === 'bar', "Vue 'bar' filtre uniquement la boisson bar");

$lineBarId     = $ordersBar[0]['lignes'][0]['line_id'];
$lineCuisineId = $ordersCuisine[0]['lignes'][0]['line_id'];

// ---------------------------------------------------------------------------
// 3. Lignes prêtes + notification serveur
// ---------------------------------------------------------------------------
echo "\n[3] Lignes prêtes + notification serveur...\n";
$resBarReady = KitchenService::marquerLignePrete($lineBarId, $cookId);
assert_true($resBarReady['statut_ligne'] === 'prete', "Ligne bar marquée 'prete'");
assert_true($resBarReady['statut_commande'] === 'en_preparation', "Commande passée à 'en_preparation' (1 ligne restante)");

$resCuisReady = KitchenService::marquerLignePrete($lineCuisineId, $cookId);
assert_true($resCuisReady['statut_commande'] === 'prete', "Commande passée à 'prete' quand toutes les lignes sont prêtes");

// ---------------------------------------------------------------------------
// 4. Écran serveur épuré, relance 5 min & inactivité 90 min
// ---------------------------------------------------------------------------
echo "\n[4] Écran serveur épuré, relances & inactivité...\n";
AppelServeur::creer($t1Id, (int)$att['session_id']);
$dashServeur = KitchenService::getTableauDeBordServeur();

assert_true(count($dashServeur['plats_prets']) === 2, "2 plats prêts affichés au serveur");
assert_true(count($dashServeur['appels']) >= 1, "Appel serveur affiché sur l'écran serveur");

// Simuler plat prêt en attente depuis 8 minutes -> relance
$pdo->prepare("UPDATE commande SET date_prete = DATE_SUB(NOW(), INTERVAL 8 MINUTE) WHERE id = ?")->execute([$init['commande_id']]);
$alertes = KitchenService::verifierRelancesEtInactivite();
assert_true(count($alertes['relances']) >= 1, "Relance automatique déclenchée après > 5 min d'attente");

// Service des 2 lignes -> commande 'servie'
KitchenService::marquerLigneServie($lineBarId, $serveurId);
$resServ = KitchenService::marquerLigneServie($lineCuisineId, $serveurId);
assert_true($resServ['commande_servie'] === true, "Commande marquée 'servie' après service de toutes les lignes");

// Simuler inactivité > 90 min après service
$pdo->prepare("UPDATE session_table SET derniere_activite = DATE_SUB(NOW(), INTERVAL 95 MINUTE) WHERE id = ?")->execute([$att['session_id']]);
$alertesInact = KitchenService::verifierRelancesEtInactivite();
assert_true(count($alertesInact['inactives']) >= 1, "Alerte d'inactivité après service (> 90 min) détectée");

// ---------------------------------------------------------------------------
// 5. Fin de repas, sondage, récapitulatif, table 'cleaning' -> 'free'
// ---------------------------------------------------------------------------
echo "\n[5] Fin de repas, sondage, récapitulatif & nettoyage table...\n";
$fin = KitchenService::terminerRepas($att['jeton_session'], 5);
assert_true($fin['statut_table'] === 'cleaning', "Table passée à 'cleaning' (à débarrasser)");
assert_true((int)$fin['note_satisfaction'] === 5, "Note satisfaction (5/5) enregistrée");
assert_true((float)$fin['total_recap'] === 7000.0, "Facture récapitulative session = 7000 FCFA");

$dashAfterEnd = KitchenService::getTableauDeBordServeur();
assert_true(count($dashAfterEnd['tables_a_nettoyer']) >= 1, "Table à débarrasser visible sur l'écran serveur");

$vAvantClean = RestaurantTable::getRoomVersion();
$clean = KitchenService::validerNettoyageTable($t1Id, $serveurId);
assert_true($clean['statut_table'] === 'free', "Table nettoyée et remise à 'free' (verte)");
assert_true(RestaurantTable::getRoomVersion() > $vAvantClean, "version_salle incrémentée après nettoyage");

@unlink($rootDir . '/' . $conf['facture_fichier']);

$total = $passed + $failed;
echo "\n" . str_repeat('=', 55) . "\n";
echo "RÉSULTAT PHASE 5 : $passed/$total PASS";
if ($failed > 0) {
    echo " — $failed ÉCHEC(S)\n";
    exit(1);
} else {
    echo " ✓ TOUS LES TESTS PASSENT\n";
    exit(0);
}
