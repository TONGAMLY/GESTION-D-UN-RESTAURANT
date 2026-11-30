<?php
/**
 * DINEMANAGER v2 — TEST AUTOMATISÉ PHASE 3 : ACCUEIL, ÉCRAN DE TABLE ET ATTRIBUTION
 *
 * Vérifie :
 * 1. Appareil : création, empreinte SHA-256, recherche par jeton, révocation, réactivation, régénération
 * 2. Attribution atomique d'une table (Critère 1) : table 'free' -> 'assigning', version_salle incrémentée
 * 3. Concurrence / Exclusion mutuelle (Critère 1) : double attribution rejetée avec 409 Conflict
 * 4. Minuterie serveur expire_a (Critère 3) : décompte des secondes et synchronisation
 * 5. Prolongation unique de 5 min (Critère 14) : 1ère acceptée, 2ème rejetée avec 403
 * 6. Alerte 3 minutes (Critère 14) : détection alerte quand expire_a <= 180s
 * 7. Expiration automatique & libération table (Critère 14) : table repasse à 'free', tablette reverrouillée
 * 8. Panier & calcul du total par le serveur (Critère 5) : prix réels vérifiés en base
 * 9. Appel serveur (Critère 15) : insertion dans appel_serveur et anti-rebond
 * 10. Rate Limiter (limitation de débit) : blocage au dépassement de quota
 *
 * Usage : php tests/phase3_kiosk_test.php
 */

$host   = '127.0.0.1';
$user   = 'root';
$pass   = '';
$dbName = 'dinemanager_test';

echo "=== TEST PHASE 3 : ACCUEIL, ÉCRAN DE TABLE ET ATTRIBUTION ===\n\n";

// ---------------------------------------------------------------------------
// Connexion PDO directe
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
// Helpers assertion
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
// ÉTAPE 0 : Réinitialisation et migration de la base de test
// ---------------------------------------------------------------------------
echo "[0] Réinitialisation de dinemanager_test avec le schéma v2...\n";

$rootDir = dirname(__DIR__);

try {
    $pdo->exec("DROP DATABASE IF EXISTS `$dbName`");
    $pdo->exec("CREATE DATABASE `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$dbName`");

    // Charger schéma v1
    runSqlFile($pdo, $rootDir . '/database/dinemanager.sql', $dbName);

    // Extensions v1
    foreach ([
        "ALTER TABLE utilisateur ADD COLUMN IF NOT EXISTS telephone VARCHAR(20) NULL",
        "ALTER TABLE table_resto  ADD COLUMN IF NOT EXISTS zone      VARCHAR(100) NULL DEFAULT 'Salle Principale'",
        "ALTER TABLE menu_item    ADD COLUMN IF NOT EXISTS photo     VARCHAR(255) NULL",
    ] as $sql) {
        try { $pdo->exec($sql); } catch (Exception $e) { }
    }

    // Migration v2
    runSqlFile($pdo, $rootDir . '/database/migration_v2.sql', $dbName);

    echo "      Base de test prête.\n\n";
} catch (Exception $e) {
    echo "[-] ERREUR init : " . $e->getMessage() . "\n";
    exit(1);
}

// ---------------------------------------------------------------------------
// Configuration locale de test pour le singleton Database
// ---------------------------------------------------------------------------
$configLocalPath = $rootDir . '/config/config.local.php';
$configLocalBak  = $rootDir . '/config/config.local.php.bak_phase3test';

if (file_exists($configLocalPath)) {
    copy($configLocalPath, $configLocalBak);
}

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

register_shutdown_function(function () use ($configLocalPath, $configLocalBak) {
    if (file_exists($configLocalBak)) {
        copy($configLocalBak, $configLocalPath);
        unlink($configLocalBak);
    }
});

// Autoloader
spl_autoload_register(function (string $class) use ($rootDir) {
    $file = $rootDir . '/app/' . str_replace(['App\\', '\\'], ['', '/'], $class) . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

require_once $rootDir . '/app/Core/Database.php';

try {
    $dbInstance = App\Core\Database::getPdo();
    $dbInstance->exec("USE `$dbName`");
} catch (Exception $e) {
    echo "[-] ERREUR Database::getPdo() : " . $e->getMessage() . "\n";
    exit(1);
}

use App\Models\Appareil;
use App\Models\SessionTable;
use App\Models\RestaurantTable;
use App\Models\AppelServeur;
use App\Models\Cart;
use App\Core\RateLimiter;

// Insérer des données de base de test (table resto & plats)
$pdo->exec("INSERT INTO table_resto (code_table, numero, capacite, forme, statut, actif) VALUES ('T-TEST-1', 101, 4, 'carree', 'free', 1)");
$pdo->exec("INSERT INTO table_resto (code_table, numero, capacite, forme, statut, actif) VALUES ('T-TEST-2', 102, 2, 'ronde',  'occupied', 1)");
$t1Id = (int)$pdo->query("SELECT id FROM table_resto WHERE code_table = 'T-TEST-1'")->fetchColumn();
$t2Id = (int)$pdo->query("SELECT id FROM table_resto WHERE code_table = 'T-TEST-2'")->fetchColumn();

// Catégorie et plats de test
$pdo->exec("INSERT INTO categorie (code, nom, icone, ordre_affichage, actif) VALUES ('cat-test', 'Spécialités Test', 'bi-egg-fried', 1, 1) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)");
$catId = (int)$pdo->query("SELECT id FROM categorie WHERE code = 'cat-test'")->fetchColumn();

$pdo->exec("INSERT INTO plat (code_plat, nom, description, prix, categorie_id, temps_prep_min, disponible, actif) VALUES ('PLT-T1', 'Poulet Test', 'Délicieux poulet', 3500.00, $catId, 15, 1, 1)");
$pdo->exec("INSERT INTO plat (code_plat, nom, description, prix, categorie_id, temps_prep_min, disponible, actif) VALUES ('PLT-T2', 'Rupture Test', 'Plat indisponible', 2000.00, $catId, 10, 0, 1)");
$p1Id = (int)$pdo->query("SELECT id FROM plat WHERE code_plat = 'PLT-T1'")->fetchColumn();
$p2Id = (int)$pdo->query("SELECT id FROM plat WHERE code_plat = 'PLT-T2'")->fetchColumn();

// ---------------------------------------------------------------------------
// TEST 1 : Modèle Appareil (création, hachage SHA-256, recherche, révocation)
// ---------------------------------------------------------------------------
echo "[1] Test Modèle Appareil (création, hachage SHA-256, révocation)...\n";

try {
    $appAccueil = Appareil::creer('accueil', null, 'Borne Entrée Test');
    assert_true(!empty($appAccueil['jeton']), "Jeton brut retourné à la création");
    assert_true(strlen($appAccueil['jeton']) === 64, "Longueur du jeton brut = 64 hex");

    // Vérifier que la base contient l'empreinte SHA-256 et non le jeton en clair
    $stmtHash = $pdo->prepare("SELECT empreinte_jeton FROM appareil WHERE id = ?");
    $stmtHash->execute([$appAccueil['id']]);
    $storedHash = $stmtHash->fetchColumn();
    $expectedHash = hash('sha256', $appAccueil['jeton']);

    assert_true($storedHash === $expectedHash, "Stockage sous empreinte SHA-256 vérifié");
    assert_true($storedHash !== $appAccueil['jeton'], "Jeton non stocké en clair");

    // Recherche par jeton brut
    $trouve = Appareil::trouverParJeton($appAccueil['jeton']);
    assert_true($trouve !== null && (int)$trouve['id'] === (int)$appAccueil['id'], "Appareil retrouvé par jeton brut");

    // Révocation
    $rev = Appareil::revoquer((int)$appAccueil['id']);
    assert_true($rev === true, "Appareil révoqué avec succès");
    $apresRev = Appareil::trouverParJeton($appAccueil['jeton']);
    assert_true($apresRev === null, "Appareil révoqué n'est plus accessible");

    // Réactivation
    Appareil::reactiver((int)$appAccueil['id']);
    $apresReact = Appareil::trouverParJeton($appAccueil['jeton']);
    assert_true($apresReact !== null, "Appareil réactivé avec succès");

    // Régénération du jeton
    $regen = Appareil::regenererJetonAppareil((int)$appAccueil['id']);
    assert_true($regen['jeton'] !== $appAccueil['jeton'], "Nouveau jeton différent de l'ancien");
    assert_true(Appareil::trouverParJeton($appAccueil['jeton']) === null, "Ancien jeton invalidé");
    assert_true(Appareil::trouverParJeton($regen['jeton']) !== null, "Nouveau jeton opérationnel");

} catch (Exception $e) {
    fail("Modèle Appareil : " . $e->getMessage());
}

// ---------------------------------------------------------------------------
// TEST 2 : Attribution atomique d'une table libre (Critère 1)
// ---------------------------------------------------------------------------
echo "\n[2] Attribution atomique d'une table libre (Critère 1)...\n";

try {
    $vAvant = RestaurantTable::getRoomVersion();
    $resAtt = SessionTable::attribuerTable($t1Id, 'fr');

    assert_true(!empty($resAtt['jeton_session']), "Jeton de session généré");
    assert_true($resAtt['duree_minutes'] >= 10, "Durée initiale de session >= 10 min");
    assert_true($resAtt['table_numero'] === 101, "Numéro de table conforme");

    // Vérifier l'état de la table dans table_resto
    $statutTable = $pdo->query("SELECT statut FROM table_resto WHERE id = $t1Id")->fetchColumn();
    assert_true($statutTable === 'assigning', "Statut table passé à 'assigning' (jaune)");

    // Vérifier que la version du plan de salle s'est incrémentée
    $vApres = RestaurantTable::getRoomVersion();
    assert_true($vApres > $vAvant, "version_salle incrémentée lors de l'attribution ($vAvant -> $vApres)");

    // Vérifier la session en base
    $sessionRow = $pdo->query("SELECT etat, expire_a, prolongation_utilisee FROM session_table WHERE id = {$resAtt['session_id']}")->fetch();
    assert_true($sessionRow['etat'] === 'ouverte', "Session créée en état 'ouverte'");
    assert_true((int)$sessionRow['prolongation_utilisee'] === 0, "prolongation_utilisee initialisée à 0");

    $jetonSession = $resAtt['jeton_session'];
} catch (Exception $e) {
    fail("Attribution atomique : " . $e->getMessage());
    $jetonSession = '';
}

// ---------------------------------------------------------------------------
// TEST 3 : Concurrence / Exclusion mutuelle (Critère 1)
// ---------------------------------------------------------------------------
echo "\n[3] Concurrence / Exclusion mutuelle (Critère 1)...\n";

try {
    // Tenter d'attribuer la table T1 qui est maintenant 'assigning'
    $bloque = false;
    try {
        SessionTable::attribuerTable($t1Id, 'fr');
    } catch (Exception $e) {
        $bloque = true;
        assert_true($e->getCode() === 409, "Code HTTP 409 Conflict retourné");
        assert_true(strpos($e->getMessage(), 'vient d\'être choisie') !== false, "Message explicite de conflit client");
    }
    assert_true($bloque, "Attribution d'une table 'assigning' formellement rejetée");

    // Tenter d'attribuer la table T2 qui est 'occupied'
    $bloque2 = false;
    try {
        SessionTable::attribuerTable($t2Id, 'fr');
    } catch (Exception $e) {
        $bloque2 = true;
        assert_true($e->getCode() === 409, "Table occupée rejetée avec 409");
    }
    assert_true($bloque2, "Attribution d'une table 'occupied' formellement rejetée");

} catch (Exception $e) {
    fail("Exclusion mutuelle : " . $e->getMessage());
}

// ---------------------------------------------------------------------------
// TEST 4 : Minuterie & expire_a (Critère 3)
// ---------------------------------------------------------------------------
echo "\n[4] Décompte de la minuterie serveur (Critère 3)...\n";

try {
    $etatMin = SessionTable::verifierMinuterie($jetonSession);

    assert_true($etatMin['valide'] === true, "Session valide");
    assert_true($etatMin['secondes_restantes'] >= 500, "Secondes restantes cohérentes (>= 500s)");
    assert_true($etatMin['alerte_3min'] === false, "Pas d'alerte à 3 min au départ");
    assert_true($etatMin['prolongeable'] === true, "Session prolongeable");

} catch (Exception $e) {
    fail("Minuterie : " . $e->getMessage());
}

// ---------------------------------------------------------------------------
// TEST 5 : Prolongation unique (+5 minutes) (Critère 14)
// ---------------------------------------------------------------------------
echo "\n[5] Prolongation unique (+5 min) (Critère 14)...\n";

try {
    $avantSec = $etatMin['secondes_restantes'];
    $prolongRes = SessionTable::prolonger($jetonSession);

    assert_true($prolongRes['success'] === true, "1ère prolongation acceptée");
    assert_true((int)$prolongRes['bonus_minutes'] === 5, "Bonus de 5 minutes accordé");
    assert_true($prolongRes['secondes_restantes'] > $avantSec, "Temps restant augmenté");

    // Tenter une deuxième prolongation (doit être STRICTEMENT rejetée)
    $deuxiemeRejetee = false;
    try {
        SessionTable::prolonger($jetonSession);
    } catch (Exception $e) {
        $deuxiemeRejetee = true;
        assert_true($e->getCode() === 403, "Deuxième prolongation rejetée avec code 403");
        assert_true(strpos($e->getMessage(), 'déjà bénéficié') !== false, "Message explicite d'interdiction");
    }
    assert_true($deuxiemeRejetee, "Deuxième prolongation strictement bloquée");

} catch (Exception $e) {
    fail("Prolongation unique : " . $e->getMessage());
}

// ---------------------------------------------------------------------------
// TEST 6 : Alerte à 3 minutes (Critère 14)
// ---------------------------------------------------------------------------
echo "\n[6] Alerte à 3 minutes d'expiration (Critère 14)...\n";

try {
    // Ajuster temporairement expire_a à NOW() + 150 SECONDES (2m30s)
    $pdo->prepare("UPDATE session_table SET expire_a = DATE_ADD(NOW(), INTERVAL 150 SECOND) WHERE jeton_session = ?")
        ->execute([$jetonSession]);

    $etatAlerte = SessionTable::verifierMinuterie($jetonSession);
    assert_true($etatAlerte['alerte_3min'] === true, "Alerte 3 minutes déclenchée (secondes <= 180)");
    assert_true($etatAlerte['secondes_restantes'] <= 180, "Secondes restantes <= 180");

} catch (Exception $e) {
    fail("Alerte 3 min : " . $e->getMessage());
}

// ---------------------------------------------------------------------------
// TEST 7 : Expiration automatique et reverrouillage tablette (Critère 14)
// ---------------------------------------------------------------------------
echo "\n[7] Expiration automatique et reverrouillage tablette (Critère 14)...\n";

try {
    // Forcer la session dans le passé (échue depuis 30 secondes)
    $pdo->prepare("UPDATE session_table SET expire_a = DATE_SUB(NOW(), INTERVAL 30 SECOND) WHERE jeton_session = ?")
        ->execute([$jetonSession]);

    $vAvantExp = RestaurantTable::getRoomVersion();

    // L'appel à trouverParJeton ou verifierMinuterie doit détecter l'échéance et expirer
    $sessEchue = SessionTable::trouverParJeton($jetonSession);
    assert_true($sessEchue['etat'] === 'expiree', "Session formellement marquée 'expiree'");

    // Vérifier que la table a été libérée ('free')
    $tableLibre = $pdo->query("SELECT statut FROM table_resto WHERE id = $t1Id")->fetchColumn();
    assert_true($tableLibre === 'free', "Table T1 automatiquement remise à 'free' (vert)");

    // Vérifier que version_salle a été incrémentée
    $vApresExp = RestaurantTable::getRoomVersion();
    assert_true($vApresExp > $vAvantExp, "version_salle incrémentée lors de l'expiration ($vAvantExp -> $vApresExp)");

    // verifierMinuterie doit indiquer que la session n'est plus valide (tablette reverrouillée)
    $minExpiree = SessionTable::verifierMinuterie($jetonSession);
    assert_true($minExpiree['valide'] === false, "Tablette reverrouillée (session non valide)");

} catch (Exception $e) {
    fail("Expiration automatique : " . $e->getMessage());
}

// ---------------------------------------------------------------------------
// TEST 8 : Panier & calcul du total par le serveur (Critère 5)
// ---------------------------------------------------------------------------
echo "\n[8] Panier & calcul du total par le serveur (Critère 5)...\n";

try {
    // Calcul normal : 2x Poulet Test (3500 F)
    $items = [
        ['plat_id' => $p1Id, 'quantite' => 2, 'remarques' => 'Bien cuit']
    ];
    $panier = Cart::calculer($items, 'fr');

    assert_true($panier['nb_articles'] === 2, "2 articles comptabilisés");
    assert_true((float)$panier['total_brut'] === 7000.0, "Total brut calculé par le serveur = 7000 FCFA");
    assert_true((float)$panier['total_net'] === 7000.0, "Total net sans promos = 7000 FCFA");
    assert_true($panier['articles'][0]['prix_unitaire'] === 3500.0, "Prix unitaire vérifié en base");

    // Tentative d'ajouter un plat en rupture (PLT-T2)
    $rejetRupture = false;
    try {
        Cart::calculer([['plat_id' => $p2Id, 'quantite' => 1]], 'fr');
    } catch (Exception $e) {
        $rejetRupture = true;
        assert_true($e->getCode() === 409, "Rupture de stock rejetée avec code 409");
        assert_true(strpos($e->getMessage(), 'rupture de stock') !== false, "Message explicite de rupture");
    }
    assert_true($rejetRupture, "Plat indisponible rejeté par le serveur");

} catch (Exception $e) {
    fail("Calcul panier serveur : " . $e->getMessage());
}

// ---------------------------------------------------------------------------
// TEST 9 : Bouton « Appeler le serveur » (Critère 15)
// ---------------------------------------------------------------------------
echo "\n[9] Bouton « Appeler le serveur » (Critère 15)...\n";

try {
    $appel1 = AppelServeur::creer($t1Id, null);
    assert_true($appel1['nouveau'] === true, "Nouvel appel serveur créé");
    assert_true($appel1['id'] > 0, "ID appel généré");

    // Deuxième appel immédiat pour la même table -> anti-rebond (anti-spam)
    $appel2 = AppelServeur::creer($t1Id, null);
    assert_true($appel2['nouveau'] === false, "Anti-spam : doublon évité dans la fenêtre des 2 minutes");

    // Vérifier la liste des appels en attente
    $enAttente = AppelServeur::listerEnAttente();
    assert_true(count($enAttente) >= 1, "Appel présent dans la liste d'attente serveur");

    // Marquer comme traité
    $traite = AppelServeur::traiter($appel1['id']);
    assert_true($traite === true, "Appel serveur marqué comme traité");

} catch (Exception $e) {
    fail("Appel serveur : " . $e->getMessage());
}

// ---------------------------------------------------------------------------
// TEST 10 : Rate Limiter (limitation de débit)
// ---------------------------------------------------------------------------
echo "\n[10] Rate Limiter (limitation de débit)...\n";

try {
    $testKey = 'test_device_rate_limit_' . time();
    RateLimiter::clear($testKey);

    // Autoriser 3 requêtes max sur la clé de test
    assert_true(RateLimiter::check($testKey, 3, 60), "Requête 1/3 autorisée");
    assert_true(RateLimiter::check($testKey, 3, 60), "Requête 2/3 autorisée");
    assert_true(RateLimiter::check($testKey, 3, 60), "Requête 3/3 autorisée");
    assert_true(!RateLimiter::check($testKey, 3, 60), "Requête 4/3 bloquée (dépassement quota 429)");

    RateLimiter::clear($testKey);
    pass("Rate Limiter testé et nettoyé");

} catch (Exception $e) {
    fail("Rate Limiter : " . $e->getMessage());
}

// ---------------------------------------------------------------------------
// Nettoyage final
// ---------------------------------------------------------------------------
try {
    $pdo->exec("DELETE FROM appel_serveur WHERE table_resto_id IN ($t1Id, $t2Id)");
    $pdo->exec("DELETE FROM session_table WHERE table_resto_id IN ($t1Id, $t2Id)");
    $pdo->exec("DELETE FROM appareil WHERE nom LIKE '%Test%'");
    $pdo->exec("DELETE FROM plat WHERE code_plat IN ('PLT-T1','PLT-T2')");
    $pdo->exec("DELETE FROM categorie WHERE code = 'cat-test'");
    $pdo->exec("DELETE FROM table_resto WHERE code_table IN ('T-TEST-1','T-TEST-2')");
} catch (Exception $e) {
    // Non bloquant
}

// ---------------------------------------------------------------------------
// Résumé
// ---------------------------------------------------------------------------
$total = $passed + $failed;
echo "\n" . str_repeat('=', 55) . "\n";
echo "RÉSULTAT PHASE 3 : $passed/$total PASS";
if ($failed > 0) {
    echo " — $failed ÉCHEC(S)\n";
    exit(1);
} else {
    echo " ✓ TOUS LES TESTS PASSENT\n";
    exit(0);
}
