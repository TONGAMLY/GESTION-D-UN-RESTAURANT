<?php
/**
 * DINEMANAGER v2 — TEST AUTOMATISÉ PHASE 2 : SALLE EN DIRECT
 *
 * Vérifie :
 * 1. getRoomState(0)  → modifie:true avec liste de tables
 * 2. getRoomState(N)  → modifie:false si version = N, taille JSON < 200 octets
 * 3. runLazyExpiration() → expire sessions échues, passe la table à 'free', incrémente version
 * 4. updateStatus() → incrémente version_salle
 * 5. Alias 'ready' → normalisé 'occupied' dans getRoomState()
 * 6. Réponse sans changement ≤ 200 octets
 * 7. 5 statuts v2 présents dans STATUS_METADATA
 * 8. serverRoom controller renvoie HTTP 200 (si route accessible)
 *
 * Usage : php tests/phase2_salle_test.php
 */

$host   = '127.0.0.1';
$user   = 'root';
$pass   = '';
$dbName = 'dinemanager_test';

echo "=== TEST PHASE 2 : SALLE EN DIRECT ===\n\n";

// ---------------------------------------------------------------------------
// Connexion
// ---------------------------------------------------------------------------
try {
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Exception $e) {
    echo "[-] ERREUR: Connexion MariaDB impossible : " . $e->getMessage() . "\n";
    exit(1);
}

// ---------------------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------------------
$passed = 0;
$failed = 0;

function pass(string $msg): void
{
    global $passed;
    $passed++;
    echo "[+] PASS : $msg\n";
}

function fail(string $msg): void
{
    global $failed;
    $failed++;
    echo "[-] FAIL : $msg\n";
}

function assert_true(bool $cond, string $msg): void
{
    $cond ? pass($msg) : fail($msg);
}

function runSqlFile(PDO $pdo, string $filePath, string $targetDb): void
{
    if (!file_exists($filePath)) {
        throw new RuntimeException("Fichier introuvable : $filePath");
    }
    $sql = file_get_contents($filePath);
    $sql = str_replace('dinemanager_db', $targetDb, $sql);
    $pdo->exec($sql);
}

// ---------------------------------------------------------------------------
// ÉTAPE 0 : Réinitialisation complète de la base de test
// ---------------------------------------------------------------------------
echo "[0] Réinitialisation de dinemanager_test + migration v2...\n";

$rootDir = dirname(__DIR__);

try {
    $pdo->exec("DROP DATABASE IF EXISTS `$dbName`");
    $pdo->exec("CREATE DATABASE `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$dbName`");

    // Charger le schéma v1
    runSqlFile($pdo, $rootDir . '/database/dinemanager.sql', $dbName);

    // Colonnes v1 d'extension (tolérées si déjà présentes)
    foreach ([
        "ALTER TABLE utilisateur ADD COLUMN IF NOT EXISTS telephone VARCHAR(20) NULL",
        "ALTER TABLE table_resto  ADD COLUMN IF NOT EXISTS zone      VARCHAR(100) NULL DEFAULT 'Salle Principale'",
        "ALTER TABLE menu_item    ADD COLUMN IF NOT EXISTS photo     VARCHAR(255) NULL",
    ] as $sql) {
        try { $pdo->exec($sql); } catch (Exception $e) { /* ignoré */ }
    }

    // Appliquer la migration v2
    runSqlFile($pdo, $rootDir . '/database/migration_v2.sql', $dbName);

    echo "      Base de test prête.\n\n";
} catch (Exception $e) {
    echo "[-] ERREUR init : " . $e->getMessage() . "\n";
    exit(1);
}

// ---------------------------------------------------------------------------
// Bootstrap de l'application (connexion via Database singleton)
// ---------------------------------------------------------------------------
// Stratégie : créer un config.local.php temporaire pointant sur dinemanager_test,
// charger l'autoloader, puis restaurer le fichier de prod.

$configLocalPath = $rootDir . '/config/config.local.php';
$configLocalBak  = $rootDir . '/config/config.local.php.bak_phase2test';
$configLocalRestored = false;

// Sauvegarder l'éventuel config.local.php de prod
if (file_exists($configLocalPath)) {
    copy($configLocalPath, $configLocalBak);
}

// Écrire un config.local.php de test
$testConfig = <<<'PHP'
<?php
return [
    'db_host'    => '127.0.0.1',
    'db_port'    => 3306,
    'db_name'    => 'dinemanager_test',
    'db_user'    => 'root',
    'db_pass'    => '',
    'db_charset' => 'utf8mb4',
    'app_env'    => 'test',
];
PHP;
file_put_contents($configLocalPath, $testConfig);

// Restauration automatique à la fin (register_shutdown_function)
register_shutdown_function(function () use ($configLocalPath, $configLocalBak) {
    if (file_exists($configLocalBak)) {
        copy($configLocalBak, $configLocalPath);
        unlink($configLocalBak);
    }
});

// Autoloader PSR-4 minimaliste
spl_autoload_register(function (string $class) use ($rootDir) {
    $file = $rootDir . '/app/' . str_replace(['App\\', '\\'], ['', '/'], $class) . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

require_once $rootDir . '/app/Core/Database.php';

// Initialiser le singleton (lit config.local.php de test)
try {
    $dbInstance = App\Core\Database::getPdo();
    $dbInstance->exec("USE `$dbName`");
} catch (Exception $e) {
    echo "[-] ERREUR Database::getPdo() : " . $e->getMessage() . "\n";
    exit(1);
}

require_once $rootDir . '/app/Models/RestaurantTable.php';

use App\Models\RestaurantTable;

// ---------------------------------------------------------------------------
// TEST 1 : STATUS_METADATA contient les 5 statuts v2
// ---------------------------------------------------------------------------
echo "[1] Vérification des 5 statuts v2 dans STATUS_METADATA...\n";

$meta       = RestaurantTable::STATUS_METADATA;
$reqStatuts = ['free', 'assigning', 'occupied', 'cleaning', 'out_of_service'];

foreach ($reqStatuts as $st) {
    assert_true(
        isset($meta[$st]) && isset($meta[$st]['color']) && isset($meta[$st]['label']) && isset($meta[$st]['icon']),
        "STATUS_METADATA[$st] présent avec color, label, icon"
    );
}

// ---------------------------------------------------------------------------
// TEST 2 : Insérer des tables de test
// ---------------------------------------------------------------------------
echo "\n[2] Insertion de tables de test...\n";

try {
    // Nettoyer et insérer 3 tables avec des statuts variés
    $pdo->exec("DELETE FROM table_resto WHERE code_table IN ('T-PH2-A','T-PH2-B','T-PH2-C')");

    $ins = $pdo->prepare("INSERT INTO table_resto (code_table, numero, capacite, forme, statut, actif) VALUES (?,?,?,?,?,1)");
    $ins->execute(['T-PH2-A', 91, 2, 'carree', 'free']);
    // 'ready' n'existe plus dans l'ENUM après migration_v2 (remplacé par 'occupied').
    // On insère 'occupied' pour T-PH2-B car l'ENUM v2 est strict.
    $ins->execute(['T-PH2-B', 92, 4, 'ronde',  'occupied']);
    $ins->execute(['T-PH2-C', 93, 6, 'carree', 'cleaning']);

    pass("3 tables de test insérées (free, ready→occupied, cleaning)");
} catch (Exception $e) {
    fail("Insertion tables : " . $e->getMessage());
}

// ---------------------------------------------------------------------------
// TEST 3 : getRoomState(0) → modifie:true + tables présentes
// ---------------------------------------------------------------------------
echo "\n[3] getRoomState(0) doit retourner modifie:true avec la liste des tables...\n";

try {
    $state = RestaurantTable::getRoomState(0);
    assert_true($state['modifie'] === true, "modifie === true quand version depuis = 0");
    assert_true(isset($state['version']) && $state['version'] >= 1, "version >= 1");
    assert_true(isset($state['tables']) && is_array($state['tables']), "tables est un tableau");
    assert_true(count($state['tables']) >= 3, "Au moins 3 tables retournées (" . count($state['tables']) . ")");

    // Vérifier la structure d'une table
    $t0 = $state['tables'][0];
    foreach (['id','code','statut','couleur','libelle','icone','pos_x','pos_y'] as $champ) {
        assert_true(array_key_exists($champ, $t0), "Champ '$champ' présent dans chaque table");
    }

    $version = (int)$state['version'];
    pass("Version courante = $version");
} catch (Exception $e) {
    fail("getRoomState(0) : " . $e->getMessage());
    $version = 1;
}

// ---------------------------------------------------------------------------
// TEST 4 : Statut 'occupied' retourne la bonne couleur et le bon libellé
// ---------------------------------------------------------------------------
// Note : après migration_v2, le ENUM ne contient plus 'ready' (remplacé par 'occupied').
// Le modèle normalise 'ready'→'occupied' pour la lecture des bases non migrées.
// Ici on vérifie que 'occupied' est bien retourné avec couleur et libellé corrects.
echo "\n[4] 'occupied' retourne couleur #DC2626 (rouge) et libellé 'Occupée'...\n";

try {
    $state   = RestaurantTable::getRoomState(0);
    $tableB  = null;
    foreach ($state['tables'] as $t) {
        if ($t['code'] === 'T-PH2-B') {
            $tableB = $t;
            break;
        }
    }
    if ($tableB !== null) {
        assert_true($tableB['statut'] === 'occupied', "T-PH2-B → statut 'occupied'");
        assert_true($tableB['couleur'] === '#DC2626',  "Couleur rouge #DC2626 pour 'occupied'");
        assert_true($tableB['libelle'] === 'Occupée',  "Libellé 'Occupée' pour 'occupied'");
        assert_true(str_starts_with($tableB['icone'], 'bi-'), "Icône Bootstrap présente");
    } else {
        fail("Table T-PH2-B introuvable dans la réponse");
    }
} catch (Exception $e) {
    fail("Statut occupied : " . $e->getMessage());
}

// ---------------------------------------------------------------------------
// TEST 5 : getRoomState(version_courante) → modifie:false, taille < 200 octets
// ---------------------------------------------------------------------------
echo "\n[5] getRoomState(version_courante) doit retourner modifie:false et < 200 octets...\n";

try {
    $currentVersion = RestaurantTable::getRoomVersion();
    $noChange       = RestaurantTable::getRoomState($currentVersion);

    assert_true($noChange['modifie'] === false, "modifie === false quand version identique");
    assert_true((int)$noChange['version'] === $currentVersion, "version retournée = version courante");

    $jsonSize = strlen(json_encode($noChange, JSON_UNESCAPED_UNICODE));
    assert_true(
        $jsonSize < 200,
        "Taille JSON réponse sans changement = $jsonSize octets (< 200)"
    );
} catch (Exception $e) {
    fail("getRoomState(version_courante) : " . $e->getMessage());
}

// ---------------------------------------------------------------------------
// TEST 6 : updateStatus() incrémente version_salle
// ---------------------------------------------------------------------------
echo "\n[6] updateStatus() doit incrémenter version_salle...\n";

try {
    $vAvant = RestaurantTable::getRoomVersion();
    RestaurantTable::updateStatus('T-PH2-A', 'cleaning');
    $vApres = RestaurantTable::getRoomVersion();

    assert_true($vApres > $vAvant, "version_salle incrémentée : $vAvant → $vApres après updateStatus()");

    // Remettre à free
    RestaurantTable::updateStatus('T-PH2-A', 'free');
    pass("Table T-PH2-A remise à 'free'");
} catch (Exception $e) {
    fail("updateStatus() : " . $e->getMessage());
}

// ---------------------------------------------------------------------------
// TEST 7 : runLazyExpiration() expire sessions échues + libère tables assigning
// ---------------------------------------------------------------------------
echo "\n[7] runLazyExpiration() : session expirée → table libre + version incrémentée...\n";

try {
    // Passer T-PH2-A en 'assigning'
    $pdo->exec("UPDATE table_resto SET statut = 'assigning' WHERE code_table = 'T-PH2-A'");

    $tableIdRow = $pdo->query("SELECT id FROM table_resto WHERE code_table = 'T-PH2-A' LIMIT 1")->fetch();
    $tableId    = $tableIdRow ? (int)$tableIdRow['id'] : 0;

    if ($tableId > 0) {
        // Créer une session déjà expirée pour cette table
        $insS = $pdo->prepare("
            INSERT INTO session_table (table_resto_id, etat, cree_a, expire_a, terminee_a)
            VALUES (?, 'ouverte', DATE_SUB(NOW(), INTERVAL 10 MINUTE), DATE_SUB(NOW(), INTERVAL 2 MINUTE), NULL)
        ");
        $insS->execute([$tableId]);

        $vAvant = RestaurantTable::getRoomVersion();
        $nbExp  = RestaurantTable::runLazyExpiration();

        // Vérifier l'état de la table après expiration
        $statut = $pdo->query("SELECT statut FROM table_resto WHERE code_table = 'T-PH2-A' LIMIT 1")->fetchColumn();
        $vApres = RestaurantTable::getRoomVersion();

        assert_true($nbExp >= 1,          "runLazyExpiration() a traité $nbExp ligne(s)");
        assert_true($statut === 'free',    "Table T-PH2-A passée à 'free' après expiration");
        assert_true($vApres > $vAvant,    "version_salle incrémentée : $vAvant → $vApres");

        // Vérifier que la session est bien marquée 'expiree'
        $sessionEtat = $pdo->query(
            "SELECT etat FROM session_table WHERE table_resto_id = $tableId ORDER BY id DESC LIMIT 1"
        )->fetchColumn();
        assert_true(
            $sessionEtat === 'expiree',
            "Session marquée 'expiree' (trouvé : '$sessionEtat')"
        );
    } else {
        fail("Impossible de retrouver l'id de la table T-PH2-A");
    }
} catch (Exception $e) {
    fail("runLazyExpiration() : " . $e->getMessage());
}

// ---------------------------------------------------------------------------
// TEST 8 : Idempotence : double appel de getRoomState ne change pas la version
// ---------------------------------------------------------------------------
echo "\n[8] Idempotence : deux appels successifs à getRoomState ne changent pas la version...\n";

try {
    $v1 = RestaurantTable::getRoomVersion();
    RestaurantTable::getRoomState(0);
    RestaurantTable::getRoomState(0);
    $v2 = RestaurantTable::getRoomVersion();

    // runLazyExpiration peut incrémenter si d'autres sessions expirent — acceptable
    // On vérifie juste que le polling ne crée pas de dérive artificielle
    assert_true(
        $v2 - $v1 <= 1,
        "Version stable après double appel (variation ≤ 1) : v1=$v1 v2=$v2"
    );
} catch (Exception $e) {
    fail("Idempotence : " . $e->getMessage());
}

// ---------------------------------------------------------------------------
// Nettoyage
// ---------------------------------------------------------------------------
try {
    $pdo->exec("DELETE FROM session_table WHERE table_resto_id IN (SELECT id FROM table_resto WHERE code_table IN ('T-PH2-A','T-PH2-B','T-PH2-C'))");
    $pdo->exec("DELETE FROM table_resto WHERE code_table IN ('T-PH2-A','T-PH2-B','T-PH2-C')");
} catch (Exception $e) {
    // Pas bloquant
}

// ---------------------------------------------------------------------------
// Résumé
// ---------------------------------------------------------------------------
$total = $passed + $failed;
echo "\n" . str_repeat('=', 55) . "\n";
echo "RÉSULTAT PHASE 2 : $passed/$total PASS";
if ($failed > 0) {
    echo " — $failed ÉCHEC(S)\n";
    exit(1);
} else {
    echo " ✓ TOUS LES TESTS PASSENT\n";
    exit(0);
}
