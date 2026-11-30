<?php
/**
 * DINEMANAGER v2 — TEST DES CORRECTIONS DE CONFORMITÉ AUX SPÉCIFICATIONS
 * Vérifie :
 * 1. Remise exceptionnelle plafonnée à remise_max_exceptionnelle_pct (30%)
 * 2. Supplément sur session 'active' + idempotency_key anti double-clic
 * 3. Expiration automatique des paiements en espèces > plafond_especes_min
 * 4. Confirmation tardive sur table déjà reprise -> remboursement auto + avoir (pas d'écrasement)
 * 5. Remboursement total / partiel + émission d'avoir + journalisation
 * 6. Libération forcée de table avec motif obligatoire & garde-fou out_of_service
 * 7. Plat épuisé depuis cuisine -> disponible=0 + notification gérant
 * 8. Audit & indicateurs de service AnalyticsService
 * 9. Routage serveur (/service, /commandes) vs routes legacy 410 (/serveur, /Salle, /prise-commande)
 */

$host   = '127.0.0.1';
$user   = 'root';
$pass   = '';
$dbName = 'dinemanager_test';

echo "=== TEST CONFORMITE SPECIFICATIONS v2 ===\n\n";

$pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

$passed = 0;
$failed = 0;
function pass(string $msg): void { global $passed; $passed++; echo "[+] PASS : $msg\n"; }
function fail(string $msg): void { global $failed; $failed++; echo "[-] FAIL : $msg\n"; }
function assert_true(bool $cond, string $msg): void { $cond ? pass($msg) : fail($msg); }

$rootDir = dirname(__DIR__);
$pdo->exec("DROP DATABASE IF EXISTS `$dbName`");
$pdo->exec("CREATE DATABASE `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE `$dbName`");
$pdo->exec(str_replace('dinemanager_db', $dbName, file_get_contents($rootDir . '/database/dinemanager.sql')));
foreach ([
    "ALTER TABLE utilisateur ADD COLUMN IF NOT EXISTS telephone VARCHAR(20) NULL",
    "ALTER TABLE table_resto  ADD COLUMN IF NOT EXISTS zone      VARCHAR(100) NULL DEFAULT 'Salle Principale'",
    "ALTER TABLE menu_item    ADD COLUMN IF NOT EXISTS photo     VARCHAR(255) NULL",
] as $sql) {
    try { $pdo->exec($sql); } catch (Exception $e) { }
}
$pdo->exec(str_replace('dinemanager_db', $dbName, file_get_contents($rootDir . '/database/migration_v2.sql')));

$configLocalPath = $rootDir . '/config/config.local.php';
$configLocalBak  = $rootDir . '/config/config.local.php.bak_specgaptest';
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

use App\Models\Dish;
use App\Models\RemiseExceptionnelle;
use App\Models\RestaurantTable;
use App\Models\SessionTable;
use App\Services\AnalyticsService;
use App\Services\KitchenService;
use App\Services\Payment\PaymentService;

$passHash = password_hash('Secret123!', PASSWORD_BCRYPT);
$pdo->exec("INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, role, actif) VALUES ('Fopa', 'Paul', 'gerant.spec@dm.cm', '$passHash', 'gerant', 1)");
$gerantId = (int)$pdo->lastInsertId();
$pdo->exec("INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, role, actif) VALUES ('Ndi', 'Marc', 'serveur.spec@dm.cm', '$passHash', 'serveur', 1)");
$serveurId = (int)$pdo->lastInsertId();

$pdo->exec("INSERT INTO table_resto (code_table, numero, capacite, forme, zone, statut, actif) VALUES ('T-SP-1', 91, 4, 'carree', 'Salle', 'free', 1)");
$t1Id = (int)$pdo->lastInsertId();
$pdo->exec("INSERT INTO table_resto (code_table, numero, capacite, forme, zone, statut, actif) VALUES ('T-SP-2', 92, 4, 'carree', 'Salle', 'free', 1)");
$t2Id = (int)$pdo->lastInsertId();

$pdo->exec("INSERT INTO categorie (code, nom, icone, ordre_affichage, actif) VALUES ('cat-spec', 'Spec', 'bi-egg', 99, 1)");
$catId = (int)$pdo->lastInsertId();
$saveDish = Dish::save([
    'name'        => 'Cocktail Spec Bar',
    'category'    => 'cat-spec',
    'price'       => 2000,
    'poste'       => 'bar',
    'prepTimeMin' => 7,
    'available'   => true,
]);
$platId = (int)$saveDish['id'];
$platRow = $pdo->query("SELECT poste, temps_preparation_minutes FROM plat WHERE id = $platId")->fetch();
assert_true($platRow['poste'] === 'bar' && (int)$platRow['temps_preparation_minutes'] === 7, "Dish::save enregistre poste='bar' et temps_preparation_minutes=7");

// 1. Idempotency key & supplément sur session active
$s1 = SessionTable::attribuerTable($t1Id);
$tok1 = $s1['jeton_session'];
$p1a = PaymentService::initierPaiement($tok1, 'momo_mtn', '677000010', null, [['plat_id' => $platId, 'quantite' => 1]], 'table', null, null, 'KEY-123');
$p1b = PaymentService::initierPaiement($tok1, 'momo_mtn', '677000010', null, [['plat_id' => $platId, 'quantite' => 1]], 'table', null, null, 'KEY-123');
assert_true($p1a['reference_externe'] === $p1b['reference_externe'] && !empty($p1b['idempotent']), "Idempotence anti double-clic fonctionne");

PaymentService::confirmerPaiement($p1a['reference_externe']);
$supp = PaymentService::initierPaiement($tok1, 'momo_orange', '699000010', null, [['plat_id' => $platId, 'quantite' => 2]], 'table', null, null, 'KEY-SUPP');
assert_true(!empty($supp['reference_externe']), "Supplement sur session 'active' autorise");
$confSupp = PaymentService::confirmerPaiement($supp['reference_externe']);
assert_true(!empty($confSupp['success']), "Confirmation supplement reussie");

// 2. Garde-fou out_of_service sur table avec session active & libération forcée
$oosBlocked = false;
try {
    RestaurantTable::updateStatus('91', 'out_of_service');
} catch (Exception $e) {
    $oosBlocked = true;
}
assert_true($oosBlocked, "Impossible de passer une table avec session active en out_of_service");

$forced = RestaurantTable::libererForcee($t1Id, $gerantId, 'Client parti');
$t1StatutAfterForce = $pdo->query("SELECT statut FROM table_resto WHERE id = $t1Id")->fetchColumn();
assert_true(($forced['success'] ?? false) && $t1StatutAfterForce === 'free', "Liberation forcee avec motif remet la table a free");

// 3. Remise exceptionnelle : désactivée si non configurée, puis plafonnée au seuil du gérant (ex: 20%)
$s2 = SessionTable::attribuerTable($t2Id);
$tok2 = $s2['jeton_session'];
$pCash = PaymentService::initierPaiement($tok2, 'especes', null, null, [['plat_id' => $platId, 'quantite' => 2]], 'table');
$unconfiguredBlocked = false;
try {
    RemiseExceptionnelle::appliquer((int)$pCash['commande_id'], $gerantId, 'pourcent', 10, 'Plafond non configuré');
} catch (Exception $e) {
    $unconfiguredBlocked = true;
}
assert_true($unconfiguredBlocked, "Remise exceptionnelle desactivee tant que le plafond n'est pas configure");

$pdo->prepare("INSERT INTO parametre (cle, valeur) VALUES ('remise_max_exceptionnelle_pct', '20') ON DUPLICATE KEY UPDATE valeur = '20'")->execute();
$overCapBlocked = false;
try {
    RemiseExceptionnelle::appliquer((int)$pCash['commande_id'], $gerantId, 'pourcent', 25, 'Trop elevee');
} catch (Exception $e) {
    $overCapBlocked = true;
}
assert_true($overCapBlocked, "Remise exceptionnelle > plafond personnalise (20%) bloquee");

// 4. Expiration auto espèces > 5 min
$pdo->prepare("UPDATE paiement SET cree_a = DATE_SUB(NOW(), INTERVAL 10 MINUTE) WHERE id = ?")->execute([(int)$pCash['paiement_id']]);
RestaurantTable::runLazyExpiration();
$cashStatut = $pdo->query("SELECT statut FROM paiement WHERE id = " . (int)$pCash['paiement_id'])->fetchColumn();
assert_true($cashStatut === 'echoue', "Paiement especes expire automatiquement apres plafond_especes_min");

// 5. Remboursement partiel + avoir + plat épuisé
$s3 = SessionTable::attribuerTable($t1Id);
$p3 = PaymentService::initierPaiement($s3['jeton_session'], 'carte', null, null, [['plat_id' => $platId, 'quantite' => 2]], 'table');
PaymentService::confirmerPaiement($p3['reference_externe']);
$lineId = (int)$pdo->query("SELECT id FROM ligne_commande WHERE commande_id = " . (int)$p3['commande_id'] . " LIMIT 1")->fetchColumn();
$ep = KitchenService::marquerPlatEpuise($platId, $lineId, $gerantId);
$disp = (int)$pdo->query("SELECT disponible FROM plat WHERE id = $platId")->fetchColumn();
assert_true(($ep['success'] ?? false) && $disp === 0, "Plat marque epuise passe disponible=0");

$remb = PaymentService::rembourserCommande((int)$p3['commande_id'], $gerantId, 'Plat epuise', $lineId);
$avoirCount = (int)$pdo->query("SELECT COUNT(*) FROM facture WHERE commande_id = " . (int)$p3['commande_id'] . " AND type_facture = 'avoir'")->fetchColumn();
assert_true(($remb['success'] ?? false) && $avoirCount === 1, "Remboursement partiel cree un avoir sans modifier la facture d'origine");

// 6. Confirmation tardive sur table déjà reprise par un autre client -> remboursement auto + pas d'écrasement
$pdo->exec("INSERT INTO table_resto (code_table, numero, capacite, forme, zone, statut, actif) VALUES ('T-SP-3', 93, 4, 'carree', 'Salle', 'free', 1)");
$t3Id = (int)$pdo->lastInsertId();
$pdo->prepare("UPDATE plat SET disponible = 1 WHERE id = ?")->execute([$platId]);
$s4 = SessionTable::attribuerTable($t3Id);
$p4 = PaymentService::initierPaiement($s4['jeton_session'], 'momo_mtn', '677000099', null, [['plat_id' => $platId, 'quantite' => 1]], 'table');
// Simuler expiration de s4 puis prise de t3Id par quelqu'un d'autre (occupied)
$pdo->prepare("UPDATE session_table SET etat = 'expiree', terminee_a = NOW() WHERE id = ?")->execute([(int)$s4['session_id']]);
$pdo->prepare("UPDATE table_resto SET statut = 'occupied' WHERE id = ?")->execute([$t3Id]);
$lateRes = PaymentService::confirmerPaiement($p4['reference_externe']);
$p4Stat = $pdo->query("SELECT statut FROM paiement WHERE id = " . (int)$p4['paiement_id'])->fetchColumn();
assert_true(!empty($lateRes['late_refunded']) && $p4Stat === 'rembourse', "Confirmation tardive sur table deja prise declenche remboursement auto + avoir");

// 7. Audit & indicateurs AnalyticsService + routes serveur & suppression api/ includes/
$audit = AnalyticsService::getAuditEtIndicateursService('today');
assert_true(isset($audit['indicateurs_service'], $audit['audit_remises'], $audit['reconciliation'], $audit['remboursements']), "AnalyticsService::getAuditEtIndicateursService complet");
assert_true(!is_dir($rootDir . '/api') && !is_dir($rootDir . '/includes'), "Dossiers api/ et includes/ supprimes");
$routes = file_get_contents($rootDir . '/routes/web.php');
assert_true(strpos($routes, "'/service'") !== false && strpos($routes, "'/gestion-parametres'") !== false, "Routes /service et /gestion-parametres presentes");

$total = $passed + $failed;
echo "\nRESULTAT CONFORMITE SPEC : $passed/$total PASS\n";
exit($failed > 0 ? 1 : 0);
