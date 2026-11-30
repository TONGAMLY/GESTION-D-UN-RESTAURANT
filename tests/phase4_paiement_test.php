<?php
/**
 * DINEMANAGER v2 — TEST AUTOMATISÉ PHASE 4 : PAIEMENT, WEBHOOK, ESPÈCES & TRANSACTION 4C
 *
 * Vérifie les critères 4, 5, 6, 8, 9 + règle métier gérant > 5 min :
 * 1. Sous-état paiement_en_cours (Critère 6)
 * 2. Visibilité cuisine : commande NON payée invisible pour cuisinier (Critère 4)
 * 3. Signature webhook HMAC-SHA256 : rejet signature invalide (403)
 * 4. Transaction unique de confirmation 4C (Critère 9) : paiement, commande, session, table occupied, facture, fichier, notifications, journal
 * 5. Idempotence stricte du webhook / confirmation (Critère 8)
 * 6. Visibilité cuisine après paiement confirmé (Critère 4)
 * 7. Paiement espèces : alerte caisse + validation caissier/gérant
 * 8. Échec de paiement : annulation commande + retour session ouverte
 * 9. Dépassement paiement_en_cours > 5 min : notification gérant + décision manuelle (occuper / liberer)
 *
 * Usage : php tests/phase4_paiement_test.php
 */

$host   = '127.0.0.1';
$user   = 'root';
$pass   = '';
$dbName = 'dinemanager_test';

echo "=== TEST PHASE 4 : PAIEMENT, WEBHOOK, ESPÈCES & 4C ===\n\n";

try {
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Exception $e) {
    echo "[-] ERREUR: Connexion MariaDB impossible : " . $e->getMessage() . "\n";
    exit(1);
}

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
$configLocalBak  = $rootDir . '/config/config.local.php.bak_phase4test';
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

use App\Models\Order;
use App\Models\RestaurantTable;
use App\Models\SessionTable;
use App\Services\Payment\PaymentService;
use App\Services\Payment\SimulatedPaymentGateway;

// Données de test : 1 utilisateur gérant, 1 caissier, 1 cuisinier, 2 tables, 1 plat
$passHash = password_hash('Test1234!', PASSWORD_BCRYPT);
$pdo->exec("INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, role, actif) VALUES ('Test', 'Gerant', 'gerant_t@test.cm', '$passHash', 'gerant', 1)");
$gerantId = (int)$pdo->lastInsertId();
$pdo->exec("INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, role, actif) VALUES ('Test', 'Caissier', 'caissier_t@test.cm', '$passHash', 'caissier', 1)");
$caissierId = (int)$pdo->lastInsertId();
$pdo->exec("INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, role, actif) VALUES ('Test', 'Chef', 'chef_t@test.cm', '$passHash', 'cuisinier', 1)");
$cookId = (int)$pdo->lastInsertId();

$pdo->exec("INSERT INTO table_resto (code_table, numero, capacite, forme, statut, actif) VALUES ('T-P4-1', 201, 4, 'carree', 'free', 1)");
$t1Id = (int)$pdo->lastInsertId();
$pdo->exec("INSERT INTO table_resto (code_table, numero, capacite, forme, statut, actif) VALUES ('T-P4-2', 202, 4, 'carree', 'free', 1)");
$t2Id = (int)$pdo->lastInsertId();

$pdo->exec("INSERT INTO categorie (code, nom, icone, ordre_affichage, actif) VALUES ('cat-p4', 'Plats P4', 'bi-egg-fried', 1, 1)");
$catId = (int)$pdo->lastInsertId();
$pdo->exec("INSERT INTO plat (code_plat, nom, description, prix, categorie_id, temps_prep_min, disponible, actif) VALUES ('PLT-P4', 'Ndolé Royal', 'Ndolé crevettes', 5000.00, $catId, 20, 1, 1)");
$p1Id = (int)$pdo->lastInsertId();

// ---------------------------------------------------------------------------
// TEST 1 : Initiation paiement Mobile Money & sous-état paiement_en_cours (Critère 6)
// ---------------------------------------------------------------------------
echo "[1] Initiation paiement Mobile Money (Critère 6)...\n";
$att1 = SessionTable::attribuerTable($t1Id, 'fr');
$token1 = $att1['jeton_session'];

$initRes = PaymentService::initierPaiement(
    $token1,
    'momo_mtn',
    '677112233',
    'client@test.cm',
    [['plat_id' => $p1Id, 'quantite' => 2]],
    'table'
);

assert_true(!empty($initRes['reference_externe']), "Référence externe générée : {$initRes['reference_externe']}");
assert_true((float)$initRes['montant'] === 10000.0, "Montant serveur = 10000 FCFA");

$sessState = $pdo->query("SELECT etat, paiement_en_cours_jusqu_a FROM session_table WHERE id = {$att1['session_id']}")->fetch();
assert_true($sessState['etat'] === 'paiement_en_cours', "Session passée en 'paiement_en_cours'");
assert_true(!empty($sessState['paiement_en_cours_jusqu_a']), "Plafond paiement_en_cours_jusqu_a défini");

// ---------------------------------------------------------------------------
// TEST 2 : Visibilité cuisine AVANT paiement (Critère 4)
// ---------------------------------------------------------------------------
echo "\n[2] Visibilité cuisine AVANT paiement (Critère 4)...\n";
$ordersBefore = Order::getAll([], ['id' => $cookId, 'role' => 'cuisinier']);
$foundUnpaid = false;
foreach ($ordersBefore as $o) {
    if ((int)$o['dbId'] === (int)$initRes['commande_id']) {
        $foundUnpaid = true;
    }
}
assert_true(!$foundUnpaid, "La commande non payée est STRICTEMENT invisible en cuisine");

// ---------------------------------------------------------------------------
// TEST 3 : Validation signature Webhook HMAC-SHA256
// ---------------------------------------------------------------------------
echo "\n[3] Validation signature Webhook HMAC-SHA256...\n";
$gw = new SimulatedPaymentGateway();
$payloadArr = ['reference_externe' => $initRes['reference_externe'], 'event' => 'payment.success'];
$payloadRaw = json_encode($payloadArr, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$validSig   = $gw->generateSignature($payloadRaw);

assert_true($gw->verifySignature($payloadRaw, $validSig, $gw->getWebhookSecret()), "Signature HMAC valide acceptée");
assert_true(!$gw->verifySignature($payloadRaw, 'fausse_signature_123', $gw->getWebhookSecret()), "Signature falsifiée rejetée");

$badSigRejected = false;
try {
    $gw->handleWebhook($payloadArr, 'bad_sig');
} catch (Exception $e) {
    $badSigRejected = ($e->getCode() === 403);
}
assert_true($badSigRejected, "handleWebhook() rejette une signature invalide avec code 403");

// ---------------------------------------------------------------------------
// TEST 4 : Transaction unique 4C & Idempotence (Critères 8 & 9)
// ---------------------------------------------------------------------------
echo "\n[4] Transaction unique de confirmation 4C & Idempotence (Critères 8 & 9)...\n";
$vAvant4C = RestaurantTable::getRoomVersion();
$conf1 = PaymentService::confirmerPaiement($initRes['reference_externe'], null);

assert_true($conf1['success'] === true && $conf1['idempotent'] === false, "1ère confirmation exécutée");
assert_true(!empty($conf1['numero_facture']), "Facture générée : {$conf1['numero_facture']}");
assert_true(file_exists($rootDir . '/' . $conf1['facture_fichier']), "Fichier facture créé sur disque");

// Vérifier toutes les tables touchées par la transaction 4C
$payRow = $pdo->query("SELECT statut, confirme_a FROM paiement WHERE id = {$initRes['paiement_id']}")->fetch();
assert_true($payRow['statut'] === 'confirme' && !empty($payRow['confirme_a']), "paiement.statut = 'confirme'");

$cmdRow = $pdo->query("SELECT statut_paiement, statut FROM commande WHERE id = {$initRes['commande_id']}")->fetch();
assert_true($cmdRow['statut_paiement'] === 'paye', "commande.statut_paiement = 'paye'");

$sessRow = $pdo->query("SELECT etat FROM session_table WHERE id = {$att1['session_id']}")->fetch();
assert_true($sessRow['etat'] === 'active', "session_table.etat = 'active'");

$tblStatut = $pdo->query("SELECT statut FROM table_resto WHERE id = $t1Id")->fetchColumn();
assert_true($tblStatut === 'occupied', "table_resto.statut = 'occupied'");

$vApres4C = RestaurantTable::getRoomVersion();
assert_true($vApres4C > $vAvant4C, "version_salle incrémentée ($vAvant4C -> $vApres4C)");

$notifCook = (int)$pdo->query("SELECT COUNT(*) FROM notification WHERE commande_id = {$initRes['commande_id']} AND role_destinataire = 'cuisinier'")->fetchColumn();
assert_true($notifCook === 1, "Notification cuisine créée");

$auditCount = (int)$pdo->query("SELECT COUNT(*) FROM journal_activite WHERE entite = 'paiement' AND id_entite = {$initRes['paiement_id']}")->fetchColumn();
assert_true($auditCount === 1, "Entrée journal_activite créée");

// Idempotence : 2ème appel avec la même référence
$conf2 = PaymentService::confirmerPaiement($initRes['reference_externe'], null);
assert_true($conf2['success'] === true && $conf2['idempotent'] === true, "2ème confirmation strictement idempotente");
$facCount = (int)$pdo->query("SELECT COUNT(*) FROM facture WHERE commande_id = {$initRes['commande_id']}")->fetchColumn();
assert_true($facCount === 1, "Aucune facture en double créée après double webhook");

// ---------------------------------------------------------------------------
// TEST 5 : Visibilité cuisine APRÈS paiement (Critère 4)
// ---------------------------------------------------------------------------
echo "\n[5] Visibilité cuisine APRÈS paiement (Critère 4)...\n";
$ordersAfter = Order::getAll([], ['id' => $cookId, 'role' => 'cuisinier']);
$foundPaid = false;
foreach ($ordersAfter as $o) {
    if ((int)$o['dbId'] === (int)$initRes['commande_id']) {
        $foundPaid = true;
    }
}
assert_true($foundPaid, "La commande payée est désormais VISIBLE en cuisine");

// ---------------------------------------------------------------------------
// TEST 6 : Espèces (alerte caisse + validation caissier) & Échec paiement
// ---------------------------------------------------------------------------
echo "\n[6] Espèces & Échec de paiement...\n";
$att2 = SessionTable::attribuerTable($t2Id, 'fr');
$token2 = $att2['jeton_session'];

$cashInit = PaymentService::initierPaiement($token2, 'especes', null, null, [['plat_id' => $p1Id, 'quantite' => 1]], 'table');
$notifCaisse = (int)$pdo->query("SELECT COUNT(*) FROM notification WHERE commande_id = {$cashInit['commande_id']} AND role_destinataire = 'caissier'")->fetchColumn();
assert_true($notifCaisse === 1, "Alerte caisse créée pour paiement espèces");

$cashConf = PaymentService::confirmerPaiement($cashInit['reference_externe'], $caissierId);
$validePar = (int)$pdo->query("SELECT valide_par FROM paiement WHERE id = {$cashInit['paiement_id']}")->fetchColumn();
assert_true($cashConf['success'] === true && $validePar === $caissierId, "Espèces validées par caissier #$caissierId");

// Test échec sur nouvelle session
$pdo->exec("UPDATE table_resto SET statut = 'free' WHERE id = $t2Id");
$att3 = SessionTable::attribuerTable($t2Id, 'fr');
$failInit = PaymentService::initierPaiement($att3['jeton_session'], 'momo_orange', '699001122', null, [['plat_id' => $p1Id, 'quantite' => 1]], 'table');
$failRes = PaymentService::echouerPaiement($failInit['reference_externe'], 'Solde insuffisant');
assert_true($failRes['statut'] === 'echoue', "Paiement marqué échoué");
$sessAfterFail = $pdo->query("SELECT etat FROM session_table WHERE id = {$att3['session_id']}")->fetchColumn();
assert_true($sessAfterFail === 'ouverte', "Session remise à 'ouverte' pour permettre au client de réessayer");

// ---------------------------------------------------------------------------
// TEST 7 : Dépassement > 5 min paiement_en_cours -> notification gérant + décision manuelle
// ---------------------------------------------------------------------------
echo "\n[7] Dépassement > 5 min paiement_en_cours & décision manuelle gérant...\n";
$lateInit = PaymentService::initierPaiement($att3['jeton_session'], 'momo_mtn', '677998877', null, [['plat_id' => $p1Id, 'quantite' => 1]], 'table');
$pdo->prepare("UPDATE session_table SET paiement_en_cours_jusqu_a = DATE_SUB(NOW(), INTERVAL 2 MINUTE) WHERE id = ?")
    ->execute([$att3['session_id']]);

$depassements = PaymentService::verifierDepassementsPaiement();
assert_true(count($depassements) >= 1, "Dépassement > 5 min détecté");

$notifGerant = (int)$pdo->query("SELECT COUNT(*) FROM notification WHERE role_destinataire = 'gerant' AND titre LIKE 'Paiement en attente > 5 min%'")->fetchColumn();
assert_true($notifGerant >= 1, "Gérant notifié du paiement > 5 min");

$decRes = PaymentService::decisionGerantPaiement((int)$att3['session_id'], 'liberer', $gerantId);
assert_true($decRes['statut_table'] === 'free', "Décision manuelle gérant 'liberer' appliquée -> table 'free'");

// Nettoyage fichier facture de test
@unlink($rootDir . '/' . $conf1['facture_fichier']);
@unlink($rootDir . '/' . $cashConf['facture_fichier']);

$total = $passed + $failed;
echo "\n" . str_repeat('=', 55) . "\n";
echo "RÉSULTAT PHASE 4 : $passed/$total PASS";
if ($failed > 0) {
    echo " — $failed ÉCHEC(S)\n";
    exit(1);
} else {
    echo " ✓ TOUS LES TESTS PASSENT\n";
    exit(0);
}
