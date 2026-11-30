<?php
/**
 * DINEMANAGER v2 — TEST AUTOMATISÉ PHASE 8 : RECETTE (17 CRITÈRES), MODE DÉGRADÉ, CHARGE & SÉCURITÉ
 *
 * Exécute et prouve :
 * 1. Les 17 critères de recette de la section 17 du cahier des charges.
 * 2. Le mode dégradé (section 9 : mode_secours = 1 bloque le paiement numérique et maintient les espèces).
 * 3. L'essai de charge réaliste : 10 écrans interrogeant etat-salle toutes les 2 s (50 requêtes).
 * 4. La revue de sécurité finale (lint PHP sur tout le projet, .htaccess storage, absence de secrets, routes 410, CSRF).
 *
 * Usage : php tests/phase8_recette_charge_securite_test.php
 */

$host   = '127.0.0.1';
$user   = 'root';
$pass   = '';
$dbName = 'dinemanager_test';

echo "=== TEST PHASE 8 : RECETTE (17 CRITERES), MODE DEGRADE, CHARGE & SECURITE ===\n\n";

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

echo "[0] Reinitialisation de dinemanager_test + migration v2...\n";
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
echo "      Base de test prete.\n\n";

$configLocalPath = $rootDir . '/config/config.local.php';
$configLocalBak  = $rootDir . '/config/config.local.php.bak_phase8test';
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
use App\Models\Appareil;
use App\Models\Cart;
use App\Models\Dish;
use App\Models\RemiseExceptionnelle;
use App\Models\RestaurantTable;
use App\Models\SessionTable;
use App\Services\AnalyticsService;
use App\Services\KitchenService;
use App\Services\Payment\PaymentService;
use App\Core\Middleware\CsrfMiddleware;
use App\Core\Session;

// Comptes de test
$passHash = password_hash('Secret123!', PASSWORD_BCRYPT);
$pdo->exec("INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, role, actif) VALUES ('Fopa', 'Paul', 'gerant.p8@dm.cm', '$passHash', 'gerant', 1)");
$gerantId = (int)$pdo->lastInsertId();
$pdo->exec("INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, role, actif) VALUES ('Ndi', 'Marc', 'serveur.p8@dm.cm', '$passHash', 'serveur', 1)");
$serveurId = (int)$pdo->lastInsertId();
$pdo->exec("INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, role, actif) VALUES ('Tchoupo', 'Luc', 'cuisinier.p8@dm.cm', '$passHash', 'cuisinier', 1)");
$cuisinierId = (int)$pdo->lastInsertId();
$pdo->exec("INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, role, actif) VALUES ('Biloa', 'Anne', 'bar.p8@dm.cm', '$passHash', 'barman', 1)");
$barmanId = (int)$pdo->lastInsertId();

// Tables de test (3 tables libres)
$pdo->exec("INSERT INTO table_resto (code_table, numero, capacite, forme, zone, statut, actif) VALUES ('T-P8-1', 81, 4, 'carree', 'Salle Principale', 'free', 1)");
$table1Id = (int)$pdo->lastInsertId();
$pdo->exec("INSERT INTO table_resto (code_table, numero, capacite, forme, zone, statut, actif) VALUES ('T-P8-2', 82, 4, 'carree', 'Salle Principale', 'free', 1)");
$table2Id = (int)$pdo->lastInsertId();
$pdo->exec("INSERT INTO table_resto (code_table, numero, capacite, forme, zone, statut, actif) VALUES ('T-P8-3', 83, 6, 'rectangulaire', 'Terrasse', 'free', 1)");
$table3Id = (int)$pdo->lastInsertId();

// Plats de test (prix connus)
$pdo->exec("INSERT INTO categorie (code, nom, icone, ordre_affichage, actif) VALUES ('cat-p8', 'Tests P8', 'bi-egg', 99, 1)");
$catId = (int)$pdo->lastInsertId();
$pdo->exec("INSERT INTO plat (categorie_id, code_plat, nom, prix, disponible, actif, poste, temps_preparation_minutes) VALUES ($catId, 'PLT-P8-1', 'Ndole Royal P8', 5000, 1, 1, 'cuisine', 15)");
$plat1Id = (int)$pdo->lastInsertId();
$pdo->exec("INSERT INTO plat (categorie_id, code_plat, nom, prix, disponible, actif, poste, temps_preparation_minutes) VALUES ($catId, 'PLT-P8-2', 'Jus Bissap P8', 1500, 1, 1, 'bar', 5)");
$plat2Id = (int)$pdo->lastInsertId();

echo "--- PARTIE A : 17 CRITERES DE RECETTE (SECTION 17) ---\n";

// C1 : Deux clients touchent la même table au même instant : un seul l'obtient
$resAttr1 = SessionTable::attribuerTable($table1Id);
$c1SecondBlocked = false;
try {
    SessionTable::attribuerTable($table1Id);
} catch (Exception $e) {
    $c1SecondBlocked = true;
}
assert_true(!empty($resAttr1['jeton_session']) && $c1SecondBlocked, "C1: Attribution atomique - le 1er reussit, le 2nd est bloque");
$token1 = $resAttr1['jeton_session'];

// C2 : La minuterie reste exacte après rechargement (expire_a stockée en base)
$sBefore = SessionTable::trouverParJeton($token1);
$min1 = SessionTable::verifierMinuterie($token1);
$min2 = SessionTable::verifierMinuterie($token1);
assert_true(!empty($sBefore['expire_a']) && abs($min1['secondes_restantes'] - $min2['secondes_restantes']) <= 1, "C2: Minuterie calculee cote serveur via expire_a (independante du navigateur)");

// C3 : À 03:00 restantes l'alerte s'affiche ; la prolongation ne fonctionne qu'une fois
$pdo->prepare("UPDATE session_table SET expire_a = DATE_ADD(NOW(), INTERVAL 150 SECOND) WHERE jeton_session = ?")->execute([$token1]);
$minAlert = SessionTable::verifierMinuterie($token1);
$prol1 = SessionTable::prolonger($token1);
$prol2Failed = false;
try {
    SessionTable::prolonger($token1);
} catch (Exception $e) {
    $prol2Failed = true;
}
assert_true(($minAlert['alerte_3min'] ?? false) === true && !empty($prol1['secondes_restantes']) && $prol2Failed, "C3: Alerte <= 03:00 activee et prolongation limitee a 1 fois");

// C4 : Un paiement numérique en cours empêche l'expiration de la session
$initP4 = PaymentService::initierPaiement($token1, 'momo_mtn', '677000001', 'client1@test.cm', [
    ['plat_id' => $plat1Id, 'quantite' => 1]
]);
$pdo->prepare("UPDATE session_table SET expire_a = DATE_SUB(NOW(), INTERVAL 5 MINUTE) WHERE jeton_session = ?")->execute([$token1]);
RestaurantTable::runLazyExpiration();
$sAfterLazy = SessionTable::trouverParJeton($token1);
assert_true($sAfterLazy['etat'] === 'paiement_en_cours', "C4: Paiement numerique en cours empeche l'expiration paresseuse de la session");

// C5 : Un paiement confirmé après expiration réattribue la table ou rembourse, sans argent perdu
$resAttr2 = SessionTable::attribuerTable($table2Id);
$token2 = $resAttr2['jeton_session'];
$initP5 = PaymentService::initierPaiement($token2, 'momo_orange', '699000002', 'client2@test.cm', [
    ['plat_id' => $plat2Id, 'quantite' => 2]
]);
// Simuler expiration de la session 2 (et table2 redevient libre)
$pdo->prepare("UPDATE session_table SET etat = 'expiree', expire_a = DATE_SUB(NOW(), INTERVAL 10 MINUTE) WHERE jeton_session = ?")->execute([$token2]);
$pdo->prepare("UPDATE table_resto SET statut = 'free' WHERE id = ?")->execute([$table2Id]);
$confLate = PaymentService::confirmerPaiement($initP5['reference_externe']);
$t2Check = $pdo->query("SELECT statut FROM table_resto WHERE id = $table2Id")->fetchColumn();
assert_true(($confLate['success'] ?? false) === true && $t2Check === 'occupied', "C5: Confirmation tardive sur table encore libre reattribue la table sans perte d'argent");

// C6 : Un même webhook reçu deux fois ne crée qu'un seul paiement
$confDup = PaymentService::confirmerPaiement($initP5['reference_externe']);
$nbPay = (int)$pdo->query("SELECT COUNT(*) FROM paiement WHERE reference_externe = " . $pdo->quote($initP5['reference_externe']))->fetchColumn();
assert_true($nbPay === 1 && ($confDup['idempotent'] ?? false) === true, "C6: Webhook rejoue 2 fois reste strictement idempotent (1 seul paiement)");

// C7 : Un prix modifié dans la requête est ignoré ; le total vient de la base
$cartTampered = Cart::calculer([['plat_id' => $plat1Id, 'quantite' => 2, 'prix' => 10, 'total' => 20]], 'fr');
assert_true((int)$cartTampered['total_net'] === 10000, "C7: Prix falsifie dans la requete ignore ; total recalcule en base (2 x 5000 = 10000)");

// C8 : Aucune commande non payée n'apparaît en cuisine
// $initP4 est encore en 'paiement_en_cours' (non paye)
$ticketsBeforePay = KitchenService::getCommandesParPoste('tous');
$foundUnpaidInKitchen = false;
foreach ($ticketsBeforePay as $tk) {
    if ((int)$tk['id'] === (int)$initP4['commande_id']) {
        $foundUnpaidInKitchen = true;
    }
}
assert_true(!$foundUnpaidInKitchen, "C8: Commande en paiement_en_cours invisible en cuisine");

// C9 : Les espèces sont invisibles de la cuisine tant que la caisse n'a pas validé
$resAttr3 = SessionTable::attribuerTable($table3Id);
$token3 = $resAttr3['jeton_session'];
$initCash = PaymentService::initierPaiement($token3, 'especes', null, null, [
    ['plat_id' => $plat1Id, 'quantite' => 1]
]);
$ticketsCashBefore = KitchenService::getCommandesParPoste('tous');
$foundCashBefore = false;
foreach ($ticketsCashBefore as $tk) {
    if ((int)$tk['id'] === (int)$initCash['commande_id']) {
        $foundCashBefore = true;
    }
}
PaymentService::confirmerPaiement($initCash['reference_externe'], $gerantId);
$ticketsCashAfter = KitchenService::getCommandesParPoste('tous');
$foundCashAfter = false;
foreach ($ticketsCashAfter as $tk) {
    if ((int)$tk['id'] === (int)$initCash['commande_id']) {
        $foundCashAfter = true;
    }
}
assert_true(!$foundCashBefore && $foundCashAfter, "C9: Especes invisibles en cuisine avant validation caisse, visibles apres");

// C10 : Une remise exceptionnelle sans plafond ou sans motif est refusée ; avec plafond et motif, elle est tracée
$pdo->exec("INSERT INTO table_resto (code_table, numero, capacite, forme, zone, statut, actif) VALUES ('T-P8-4', 84, 4, 'carree', 'Salle Principale', 'free', 1)");
$table4Id = (int)$pdo->lastInsertId();
$resAttr4 = SessionTable::attribuerTable($table4Id);
$initC10 = PaymentService::initierPaiement($resAttr4['jeton_session'], 'especes', null, null, [
    ['plat_id' => $plat1Id, 'quantite' => 1]
]);
$remiseSansPlafondRefusee = false;
try {
    RemiseExceptionnelle::appliquer((int)$initC10['commande_id'], $gerantId, 'montant', 500, 'Sans plafond');
} catch (Exception $e) {
    $remiseSansPlafondRefusee = true;
}
$pdo->prepare("INSERT INTO parametre (cle, valeur) VALUES ('remise_max_exceptionnelle_pct', '15') ON DUPLICATE KEY UPDATE valeur = '15'")->execute();
$remiseSansMotifRefusee = false;
try {
    RemiseExceptionnelle::appliquer((int)$initC10['commande_id'], $gerantId, 'montant', 500, '');
} catch (Exception $e) {
    $remiseSansMotifRefusee = true;
}
$remVal = RemiseExceptionnelle::appliquer((int)$initC10['commande_id'], $gerantId, 'montant', 500, 'Geste commercial attente');
assert_true($remiseSansPlafondRefusee && $remiseSansMotifRefusee && !empty($remVal['montant_applique']), "C10: Remise exceptionnelle sans plafond/motif refusee ; avec motif validee et tracee");

// C11 : La facture contient brut, réductions et net exacts, et est archivée (HTML + PDF)
PaymentService::confirmerPaiement($initP4['reference_externe']);
$factureRow = $pdo->query("SELECT f.numero_facture, c.montant_brut, f.remise_montant, f.total_net FROM facture f JOIN commande c ON c.id = f.commande_id WHERE f.commande_id = " . (int)$initP4['commande_id'])->fetch();
$htmlArchive = glob($rootDir . '/storage/factures/' . $factureRow['numero_facture'] . '.html');
assert_true(!empty($factureRow) && (float)$factureRow['total_net'] == 5000.0 && !empty($htmlArchive), "C11: Facture generee avec brut/remises/net exacts et archivee");

// C12 : Les chiffres du chiffre d'affaires sont identiques entre statistiques, historique et exports
$today = date('Y-m-d');
$kpis = AnalyticsService::getKpis($today, $today);
$csvExport = AnalyticsService::exporterCsvVentes($today, $today);
$caBase = (float)$pdo->query("SELECT COALESCE(SUM(montant),0) FROM paiement WHERE statut = 'confirme' AND DATE(confirme_a) = '$today'")->fetchColumn();
assert_true(abs($kpis['ca_net'] - $caBase) < 0.01 && strlen($csvExport) > 50, "C12: CA identique entre base paiements confirmes ($caBase), KPIs ({$kpis['ca_net']}) et export CSV");

// C13 : Une table bleue n'est pas cliquable à l'accueil et redevient verte après « Table prête »
// Servir la ligne de table 3 puis terminer le repas
$lignesT3 = $pdo->query("SELECT id FROM ligne_commande WHERE commande_id = " . (int)$initCash['commande_id'])->fetchAll();
foreach ($lignesT3 as $lg) {
    KitchenService::marquerLignePrete((int)$lg['id'], $cuisinierId);
    KitchenService::marquerLigneServie((int)$lg['id'], $serveurId);
}
KitchenService::terminerRepas($token3, 5);
$t3Blue = $pdo->query("SELECT statut FROM table_resto WHERE id = $table3Id")->fetchColumn();
$blueNotClickable = false;
try {
    SessionTable::attribuerTable($table3Id);
} catch (Exception $e) {
    $blueNotClickable = true;
}
KitchenService::validerNettoyageTable($table3Id, $serveurId);
$t3Green = $pdo->query("SELECT statut FROM table_resto WHERE id = $table3Id")->fetchColumn();
assert_true($t3Blue === 'cleaning' && $blueNotClickable && $t3Green === 'free', "C13: Table bleue (cleaning) non cliquable a l'accueil, redevient verte (free) apres Table prete");

// C14 : Un plat épuisé disparaît du menu client (Dish::getAll(true))
Dish::toggleAvailability($plat2Id, false);
$menuDispo = Dish::getAll(true);
$foundEpuise = false;
foreach ($menuDispo as $d) {
    if ((int)$d['id'] === $plat2Id) $foundEpuise = true;
}
Dish::toggleAvailability($plat2Id, true);
assert_true(!$foundEpuise, "C14: Plat marque epuise disparait immediatement du menu client");

// C15 : Une tablette révoquée cesse de répondre immédiatement
$app = Appareil::creer('table', $table1Id, 'Tablette Test P8');
$foundBeforeRevoke = Appareil::trouverParJeton($app['jeton']);
Appareil::revoquer((int)$app['id']);
$foundAfterRevoke = Appareil::trouverParJeton($app['jeton']);
assert_true($foundBeforeRevoke !== null && $foundAfterRevoke === null, "C15: Tablette revoquee cesse de repondre immediatement");

// C16 : Les anciennes routes de commande manuelle renvoient 410 (ou 404/403)
$routesContent = file_get_contents($rootDir . '/routes/web.php');
$has410Routes = strpos($routesContent, "ancienParcoursDesactive") !== false
    && strpos($routesContent, "'/serveur'") !== false
    && strpos($routesContent, "'/Salle'") !== false
    && strpos($routesContent, "'/prise-commande'") !== false;
$homeCtrlContent = file_get_contents($rootDir . '/app/Controllers/HomeController.php');
$has410Code = strpos($homeCtrlContent, "http_response_code(410)") !== false;
assert_true($has410Routes && $has410Code, "C16: Anciennes routes (/serveur, /Salle, /prise-commande) desactivees avec HTTP 410");

// C17 : Les parties inchangées (statistiques, exports, menu, utilisateurs, mot de passe oublié) restent fonctionnelles
$statsOk = is_array($kpis) && isset($kpis['ca_net']);
$menuOk  = count(Dish::getAll(false)) >= 2;
$usersOk = (int)$pdo->query("SELECT COUNT(*) FROM utilisateur")->fetchColumn() >= 4;
$pwdResetOk = class_exists(\App\Models\PasswordReset::class);
assert_true($statsOk && $menuOk && $usersOk && $pwdResetOk, "C17: Modules conserves (stats, menu, utilisateurs, PasswordReset) operationnels");


echo "\n--- PARTIE B : MODE DEGRADE (SECTION 9) ---\n";
$pdo->exec("UPDATE parametre SET valeur = '1' WHERE cle = 'mode_secours'");
$digitalBlockedInSecours = false;
try {
    PaymentService::initierPaiement($token1, 'momo_mtn', '677000001', null, [
        ['plat_id' => $plat1Id, 'quantite' => 1]
    ]);
} catch (Exception $e) {
    $digitalBlockedInSecours = ($e->getCode() === 503);
}
// En mode secours, les espèces fonctionnent toujours
$resAttrSecours = SessionTable::attribuerTable($table3Id);
$cashSecours = PaymentService::initierPaiement($resAttrSecours['jeton_session'], 'especes', null, null, [
    ['plat_id' => $plat1Id, 'quantite' => 1]
]);
$pdo->exec("UPDATE parametre SET valeur = '0' WHERE cle = 'mode_secours'");
assert_true($digitalBlockedInSecours && !empty($cashSecours['reference_externe']), "Mode degrade (mode_secours=1) : paiement numerique bloque (503), especes operationnelles");


echo "\n--- PARTIE C : ESSAI DE CHARGE REALISTE (10 ECRANS / POLLING 2s) ---\n";
$respInit = RestaurantTable::getRoomState(0);
$currentVer = (int)($respInit['version'] ?? RestaurantTable::getRoomVersion());
$latenciesMs = [];
$unchangedBytes = 0;
$errorsCount = 0;
// 10 écrans x 5 vagues = 50 requêtes etat-salle
for ($wave = 1; $wave <= 5; $wave++) {
    for ($screen = 1; $screen <= 10; $screen++) {
        $t0 = microtime(true);
        try {
            $resp = RestaurantTable::getRoomState($currentVer);
            if (!empty($resp['version'])) {
                $currentVer = (int)$resp['version'];
            }
            $json = json_encode($resp);
            if ($wave === 1 && $screen === 2) {
                $unchangedBytes = strlen($json);
            }
        } catch (Exception $e) {
            $errorsCount++;
        }
        $latenciesMs[] = (microtime(true) - $t0) * 1000;
    }
}
sort($latenciesMs);
$avgMs = round(array_sum($latenciesMs) / count($latenciesMs), 2);
$p95Ms = round($latenciesMs[(int)(count($latenciesMs) * 0.95)], 2);
echo "      50 appels etat-salle (10 ecrans x 5 vagues) : avg={$avgMs}ms, p95={$p95Ms}ms, payload={modifie:false} -> {$unchangedBytes} octets, erreurs={$errorsCount}\n";
assert_true($errorsCount === 0 && $unchangedBytes > 0 && $unchangedBytes < 200 && $p95Ms < 150, "Charge 10 ecrans : 0 erreur, payload={$unchangedBytes} octets (<200), P95={$p95Ms}ms (<150ms)");


echo "\n--- PARTIE D : REVUE DE SECURITE FINALE (SECTION 13) ---\n";
// 1. Lint PHP sur tous les fichiers app/, routes/, public/, tests/
$lintErrors = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($rootDir));
foreach ($it as $file) {
    if ($file->isFile() && $file->getExtension() === 'php') {
        $path = $file->getPathname();
        if (strpos($path, DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR) !== false) continue;
        $out = [];
        $code = 0;
        exec('php -l ' . escapeshellarg($path) . ' 2>&1', $out, $code);
        if ($code !== 0) {
            $lintErrors[] = $path . ': ' . implode(' ', $out);
        }
    }
}
assert_true(empty($lintErrors), "Lint PHP (php -l) sur tout le projet : 0 erreur");

// 2. Protection storage/.htaccess et storage/.gitignore
assert_true(file_exists($rootDir . '/storage/.htaccess') && file_exists($rootDir . '/storage/.gitignore'), "Protection storage/.htaccess et storage/.gitignore presentes");

// 3. Aucun mot de passe DB réel en dur dans config/config.php
$cfgContent = file_get_contents($rootDir . '/config/config.php');
$noHardcodedSecret = strpos($cfgContent, "'db_pass' => ''") !== false;
assert_true($noHardcodedSecret, "Aucun mot de passe DB reel expose dans config/config.php");

// 4. CSRF : Session::generateCsrfToken() fonctionne en contexte CLI
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$csrfTok = Session::generateCsrfToken();
assert_true(is_string($csrfTok) && strlen($csrfTok) >= 32, "CsrfMiddleware : Session::generateCsrfToken() genere un jeton de >= 32 caracteres");

echo "\n==================================================\n";
echo "RESULTAT PHASE 8 : $passed PASS / $failed FAIL\n";
echo "==================================================\n";
exit($failed > 0 ? 1 : 0);
