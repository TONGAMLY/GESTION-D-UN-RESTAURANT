<?php
/**
 * DINEMANAGER v2 — TEST AUTOMATISÉ PHASE 9 :
 * RBAC, BARMAN vs CUISINIER ISOLATION, SUPPRESSION CAISSIER,
 * JETON APPAREIL KIOSK OBLIGATOIRE & ROUTE DISPATCH RÉELLE (HTTP SIMULÉ)
 */

$host = '127.0.0.1';
$user = 'root';
$pass = '';
$dbName = 'dinemanager_test';
$rootDir = dirname(__DIR__);

echo "=== TEST PHASE 9 : RBAC, BAR, KIOSK TOKEN & SÉCURITÉ ===\n\n";

function assert_true($cond, string $msg): void {
    if ($cond) {
        echo "[+] PASS : $msg\n";
    } else {
        echo "[-] FAIL : $msg\n";
        exit(1);
    }
}

$pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
]);

$pdo->exec("DROP DATABASE IF EXISTS `$dbName`");
$pdo->exec("CREATE DATABASE `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE `$dbName`");

$sql1 = str_replace('dinemanager_db', $dbName, file_get_contents($rootDir . '/database/dinemanager.sql'));
$pdo->exec($sql1);
$sql2 = str_replace('dinemanager_db', $dbName, file_get_contents($rootDir . '/database/migration_v2.sql'));
$pdo->exec($sql2);

$passHash = password_hash('DineTest@2026', PASSWORD_BCRYPT);
$pdo->exec("INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, role, actif) VALUES
  ('Manager', 'Alex', 'gerant@test.cm', '$passHash', 'gerant', 1),
  ('Serv', 'Jean', 'serveur@test.cm', '$passHash', 'serveur', 1),
  ('Cook', 'Ama', 'cuisine@test.cm', '$passHash', 'cuisinier', 1),
  ('Bar', 'Cedric', 'bar@test.cm', '$passHash', 'barman', 1),
  ('ExCaisse', 'Chantal', 'oldcaisse@test.cm', '$passHash', 'serveur', 0)
");
$gerantId    = (int)$pdo->query("SELECT id FROM utilisateur WHERE email='gerant@test.cm'")->fetchColumn();
$serveurId   = (int)$pdo->query("SELECT id FROM utilisateur WHERE email='serveur@test.cm'")->fetchColumn();
$cuisinierId = (int)$pdo->query("SELECT id FROM utilisateur WHERE email='cuisine@test.cm'")->fetchColumn();
$barmanId    = (int)$pdo->query("SELECT id FROM utilisateur WHERE email='bar@test.cm'")->fetchColumn();

$pdo->exec("INSERT INTO categorie (id, code, nom, icone, ordre_affichage, actif) VALUES
  (1, 'cat-food', 'Plats', 'bi-egg', 1, 1),
  (2, 'cat-drinks', 'Boissons', 'bi-cup', 2, 1)
");
$pdo->exec("INSERT INTO plat (id, categorie_id, code_plat, nom, prix, poste, temps_prep_min, disponible, actif) VALUES
  (1, 1, 'P-CUIS', 'Poulet DG', 5000.00, 'cuisine', 20, 1, 1),
  (2, 2, 'P-BAR', 'Cocktail Bissap', 2000.00, 'bar', 5, 1, 1)
");
$pdo->exec("INSERT INTO table_resto (id, code_table, numero, capacite, forme, statut, actif) VALUES
  (1, 'T1', 1, 4, 'carree', 'free', 1),
  (2, 'T2', 2, 4, 'carree', 'free', 1)
");

$configLocalPath = $rootDir . '/config/config.local.php';
$configLocalBak  = $rootDir . '/config/config.local.php.bak_phase9';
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
require_once $rootDir . '/vendor/autoload.php';

use App\Core\Database;
use App\Models\Appareil;
use App\Models\RemiseExceptionnelle;
use App\Models\RestaurantTable;
use App\Models\SessionTable;
use App\Models\User;
use App\Services\KitchenService;
use App\Services\Payment\PaymentService;

Database::getPdo()->exec("USE `$dbName`");

// 1. Vérifier User::ROLES (barman présent, caissier absent)
assert_true(in_array('barman', User::ROLES, true), "User::ROLES contient 'barman'");
assert_true(!in_array('caissier', User::ROLES, true), "User::ROLES ne contient plus 'caissier'");

// 2. Couleurs centralisées des 5 statuts de table
$meta = RestaurantTable::STATUS_METADATA;
assert_true($meta['free']['color'] === '#16A34A', "free = vert (#16A34A)");
assert_true($meta['assigning']['color'] === '#EA580C', "assigning = orange (#EA580C)");
assert_true($meta['occupied']['color'] === '#DC2626', "occupied = rouge (#DC2626)");
assert_true($meta['cleaning']['color'] === '#2563EB', "cleaning = bleu (#2563EB)");
assert_true($meta['out_of_service']['color'] === '#6B7280', "out_of_service = gris (#6B7280)");

// 3. Test serveur HTTP intégré + endpoints réels (Auth, Redirects, RBAC, Bar/Cuisine isolation, Kiosk token)
$port = 8099;
$docRoot = $rootDir . '/public';
$routerScript = tempnam(sys_get_temp_dir(), 'dm_router_') . '.php';
file_put_contents($routerScript, "<?php\n\$path = parse_url(\$_SERVER['REQUEST_URI'], PHP_URL_PATH);\nif (\$path !== '/' && file_exists(" . var_export($docRoot, true) . " . \$path) && !is_dir(" . var_export($docRoot, true) . " . \$path)) { return false; }\nrequire " . var_export($docRoot . '/index.php', true) . ";\n");
$cmd = sprintf('php -S 127.0.0.1:%d -t "%s" "%s"', $port, $docRoot, $routerScript);
$descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
$proc = proc_open($cmd, $descriptors, $pipes, $rootDir);
assert_true(is_resource($proc), "Serveur HTTP de test démarré sur 127.0.0.1:$port");
sleep(1);

register_shutdown_function(function () use (&$proc, $routerScript) {
    if (is_resource($proc)) {
        proc_terminate($proc);
        proc_close($proc);
    }
    @unlink($routerScript);
});

function httpCall(string $url, string $method = 'GET', ?array $jsonBody = null, ?string $cookieFile = null, array $headers = []): array {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    if ($cookieFile) {
        curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    }
    $hasAccept = false;
    foreach ($headers as $h) {
        if (stripos($h, 'Accept:') === 0) {
            $hasAccept = true;
            break;
        }
    }
    $reqHeaders = $hasAccept ? $headers : array_merge(['Accept: application/json'], $headers);
    if ($jsonBody !== null) {
        $payload = json_encode($jsonBody);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        $reqHeaders[] = 'Content-Type: application/json';
    }
    curl_setopt($ch, CURLOPT_HTTPHEADER, $reqHeaders);
    $raw = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $hdrSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $hdr = substr($raw, 0, $hdrSize);
    $body = substr($raw, $hdrSize);
    curl_close($ch);
    return ['status' => $status, 'headers' => $hdr, 'body' => $body, 'json' => json_decode($body, true)];
}

$base = "http://127.0.0.1:$port";

// Helper to grab CSRF token + login
function loginAs(string $base, string $email, string $password): array {
    $cookieFile = tempnam(sys_get_temp_dir(), 'dm_ck_');
    $loginPage = httpCall("$base/login", 'GET', null, $cookieFile, ['Accept: text/html']);
    preg_match('/DM_CSRF_TOKEN\s*=\s*"([a-f0-9]+)"/i', $loginPage['body'], $m);
    $csrf = $m[1] ?? '';
    $res = httpCall("$base/api/auth?action=login", 'POST', ['email' => $email, 'password' => $password], $cookieFile, ["X-CSRF-Token: $csrf"]);
    return ['cookie' => $cookieFile, 'csrf' => $csrf, 'res' => $res];
}

// 3a. Redirections par rôle
$lGerant = loginAs($base, 'gerant@test.cm', 'DineTest@2026');
if (($lGerant['res']['json']['redirect'] ?? '') !== 'gerant') {
    echo "DEBUG lGerant: " . json_encode($lGerant) . "\n";
}
assert_true(($lGerant['res']['json']['redirect'] ?? '') === 'gerant', "Login gérant -> redirect 'gerant'");

$lServeur = loginAs($base, 'serveur@test.cm', 'DineTest@2026');
assert_true(($lServeur['res']['json']['redirect'] ?? '') === 'service', "Login serveur -> redirect 'service' (jamais kiosk/accueil)");

$lCook = loginAs($base, 'cuisine@test.cm', 'DineTest@2026');
assert_true(($lCook['res']['json']['redirect'] ?? '') === 'cuisine', "Login cuisinier -> redirect 'cuisine'");

$lBar = loginAs($base, 'bar@test.cm', 'DineTest@2026');
assert_true(($lBar['res']['json']['redirect'] ?? '') === 'bar', "Login barman -> redirect 'bar'");

$lOld = loginAs($base, 'oldcaisse@test.cm', 'DineTest@2026');
assert_true($lOld['res']['status'] === 403, "Ancien compte désactivé bloqué (403)");

// 3b. Contrôle d'accès RBAC strict entre rôles
$rBarTryCuisine = httpCall("$base/cuisine", 'GET', null, $lBar['cookie'], ['Accept: text/html']);
assert_true($rBarTryCuisine['status'] === 302 && str_contains($rBarTryCuisine['headers'], '/bar'), "Barman sur /cuisine redirigé vers /bar");

$rBarTryCaisse = httpCall("$base/caisse", 'GET', null, $lBar['cookie'], ['Accept: text/html']);
assert_true($rBarTryCaisse['status'] === 302, "Barman interdit sur /caisse");

$rCookTryBar = httpCall("$base/bar", 'GET', null, $lCook['cookie'], ['Accept: text/html']);
assert_true($rCookTryBar['status'] === 302 && str_contains($rCookTryBar['headers'], '/cuisine'), "Cuisinier sur /bar redirigé vers /cuisine");

$rServeurTryCaisse = httpCall("$base/api/cashier/valider-especes", 'POST', ['reference_externe' => 'X'], $lServeur['cookie'], ["X-CSRF-Token: {$lServeur['csrf']}"]);
assert_true($rServeurTryCaisse['status'] === 403, "Serveur refusé sur validation espèces (403)");

$rLegacy = httpCall("$base/serveur", 'GET', null, $lGerant['cookie'], ['Accept: text/html']);
assert_true($rLegacy['status'] === 410, "Ancienne route /serveur retourne HTTP 410 Gone");

// 3c. Kiosk token obligatoire (refus 401 sans jeton, puis appairage et flux complet)
$noTok = httpCall("$base/api/kiosk/attribuer-table", 'POST', ['table_id' => 1]);
assert_true($noTok['status'] === 401, "Kiosk /api/kiosk/attribuer-table sans jeton appareil -> 401");

$noTokPay = httpCall("$base/api/kiosk/paiement/initier", 'POST', ['session_token' => 'fake', 'methode' => 'carte']);
assert_true($noTokPay['status'] === 401, "Kiosk /api/kiosk/paiement/initier sans jeton appareil -> 401");

// Création et appairage borne accueil + tablette Table 1
$appAccueil = Appareil::creer('accueil', null, 'Borne Accueil Test');
$appTable1  = Appareil::creer('table', 1, 'Tablette Table 1');

$kCookieAcc = tempnam(sys_get_temp_dir(), 'dm_ka_');
$pairAcc = httpCall("$base/api/kiosk/pair", 'POST', ['token' => $appAccueil['jeton']], $kCookieAcc);
assert_true($pairAcc['status'] === 200 && ($pairAcc['json']['success'] ?? false), "Appairage borne accueil réussi");

// Tablette table 1 bloquée sur table 2
$kCookieT1 = tempnam(sys_get_temp_dir(), 'dm_kt1_');
httpCall("$base/api/kiosk/pair", 'POST', ['token' => $appTable1['jeton']], $kCookieT1);
$crossTable = httpCall("$base/api/kiosk/attribuer-table", 'POST', ['table_id' => 2], $kCookieT1);
assert_true($crossTable['status'] === 403, "Tablette Table 1 bloquée sur Table 2 (403)");

// Attribution Table 1 + commande mixte (Plat cuisine #1 + Boisson bar #2) + paiement MTN MoMo simulé
$attr = httpCall("$base/api/kiosk/attribuer-table", 'POST', ['table_id' => 1, 'langue' => 'fr'], $kCookieAcc);
assert_true($attr['status'] === 200 && !empty($attr['json']['jeton_session']), "Attribution Table 1 avec jeton appareil OK");
$sessTok = $attr['json']['jeton_session'];

$payInit = httpCall("$base/api/kiosk/paiement/initier", 'POST', [
    'session_token' => $sessTok,
    'methode' => 'momo_mtn',
    'telephone' => '677001122',
    'items' => [
        ['plat_id' => 1, 'quantite' => 1],
        ['plat_id' => 2, 'quantite' => 1],
    ]
], $kCookieT1);
assert_true($payInit['status'] === 200 && !empty($payInit['json']['reference_externe']), "Initiation paiement MoMo via tablette OK");
$ref = $payInit['json']['reference_externe'];

$paySim = httpCall("$base/api/kiosk/paiement/simuler", 'POST', ['reference_externe' => $ref, 'event' => 'payment.success'], $kCookieT1);
assert_true($paySim['status'] === 200 && !empty($paySim['json']['numero_facture']), "Confirmation paiement simulé OK");

// 3d. Isolation stricte Cuisine vs Bar sur /api/kitchen/*
$cookOrders = httpCall("$base/api/kitchen/orders?poste=bar", 'GET', null, $lCook['cookie']);
assert_true(($cookOrders['json']['poste'] ?? '') === 'cuisine', "Cuisinier demandant ?poste=bar forcé côté serveur à 'cuisine'");
assert_true(count($cookOrders['json']['orders'][0]['lignes']) === 1 && $cookOrders['json']['orders'][0]['lignes'][0]['poste'] === 'cuisine', "Cuisinier ne reçoit QUE la ligne cuisine");
$cookLineId = (int)$cookOrders['json']['orders'][0]['lignes'][0]['line_id'];

$barOrders = httpCall("$base/api/kitchen/orders?poste=cuisine", 'GET', null, $lBar['cookie']);
assert_true(($barOrders['json']['poste'] ?? '') === 'bar', "Barman demandant ?poste=cuisine forcé côté serveur à 'bar'");
assert_true(count($barOrders['json']['orders'][0]['lignes']) === 1 && $barOrders['json']['orders'][0]['lignes'][0]['poste'] === 'bar', "Barman ne reçoit QUE la ligne bar");
$barLineId = (int)$barOrders['json']['orders'][0]['lignes'][0]['line_id'];

// Barman ne peut PAS valider ligne cuisine / Cuisinier ne peut PAS valider ligne bar
$barStealCook = httpCall("$base/api/kitchen/ligne-prete", 'POST', ['line_id' => $cookLineId], $lBar['cookie'], ["X-CSRF-Token: {$lBar['csrf']}"]);
assert_true($barStealCook['status'] === 403, "Barman interdit de marquer prête une ligne cuisine (403)");

$cookStealBar = httpCall("$base/api/kitchen/ligne-prete", 'POST', ['line_id' => $barLineId], $lCook['cookie'], ["X-CSRF-Token: {$lCook['csrf']}"]);
assert_true($cookStealBar['status'] === 403, "Cuisinier interdit de marquer prête une ligne bar (403)");

// Chaque poste valide sa propre ligne
$barOk = httpCall("$base/api/kitchen/ligne-prete", 'POST', ['line_id' => $barLineId], $lBar['cookie'], ["X-CSRF-Token: {$lBar['csrf']}"]);
assert_true($barOk['status'] === 200, "Barman valide sa ligne bar -> 200");

// Appareil révoqué rejeté immédiatement
Appareil::revoquer((int)$appTable1['id']);
$revokedCall = httpCall("$base/api/kiosk/menu", 'GET', null, $kCookieT1);
assert_true($revokedCall['status'] === 401, "Appareil révoqué rejeté avec 401 sur /api/kiosk/menu");

// 4. Test sécurité CSRF + Plafond remise personnalisable via API Gérant
$noCsrf = httpCall("$base/api/parametres", 'POST', ['remise_max_exceptionnelle_pct' => '35'], $lGerant['cookie']);
assert_true($noCsrf['status'] === 403, "CsrfMiddleware bloque POST authentifié sans X-CSRF-Token (403)");

$saveCustomCeiling = httpCall("$base/api/parametres", 'POST', ['remise_max_exceptionnelle_pct' => '18'], $lGerant['cookie'], ["X-CSRF-Token: {$lGerant['csrf']}"]);
assert_true($saveCustomCeiling['status'] === 200, "Gérant configure plafond remise personnalisé à 18%");
assert_true(RemiseExceptionnelle::getConfiguredCeilingPct() === 18.0, "Plafond lu = 18%");

// Nettoyage cookies
@unlink($lGerant['cookie']);
@unlink($lServeur['cookie']);
@unlink($lCook['cookie']);
@unlink($lBar['cookie']);
@unlink($lOld['cookie']);
@unlink($kCookieAcc);
@unlink($kCookieT1);

echo "\n=== RÉSULTAT FINAL PHASE 9 (RBAC/BAR/KIOSK/SÉCURITÉ) : TOUS LES TESTS PASSENT ===\n";
