<?php
/**
 * DINEMANAGER v2 — TEST AUTOMATISÉ PHASE 6 : PROMOTIONS, REMISES & FACTURES
 *
 * Vérifie l'ensemble des règles de gestion de la Phase 6 (Critères 8, 15, 16) :
 * 1. Promotions automatiques (AUTO_PLAT) par plat et par catégorie.
 * 2. Règle de cumul 1.A : « Meilleure offre uniquement » (la plus avantageuse pour le client).
 * 3. Filtrage temporel (dates, jours de la semaine, plages horaires) et plafond d'utilisations.
 * 4. Codes promotionnels (CODE_PROMO) : Règle 2.A (Multi-usage global) et assiette d'éligibilité.
 * 5. Remises exceptionnelles : Règle 3.A (Caissier propose + Gérant valide) avec traçabilité gerant_id & motif (Critère 15).
 * 6. Calcul serveur du panier intégrant remises automatiques et code promo.
 * 7. Cycle de paiement complet avec incrémentation atomique des compteurs d'utilisation.
 * 8. Facturation enrichie conforme (HTML archivé + PDF Dompdf) avec détail des remises (Option 4.A & Critère 16).
 *
 * Usage : php tests/phase6_promotions_test.php
 */

$host   = '127.0.0.1';
$user   = 'root';
$pass   = '';
$dbName = 'dinemanager_test';

echo "=== TEST PHASE 6 : PROMOTIONS, REMISES & FACTURES ===\n\n";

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
$configLocalBak  = $rootDir . '/config/config.local.php.bak_phase6test';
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
use App\Models\Cart;
use App\Models\Promotion;
use App\Models\RemiseExceptionnelle;
use App\Models\RestaurantTable;
use App\Models\SessionTable;
use App\Services\Payment\PaymentService;

// Insertion du personnel
$passHash = password_hash('Secret123!', PASSWORD_BCRYPT);
$pdo->exec("INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, role, actif) VALUES ('Fopa', 'Paul', 'gerant.p6@dm.cm', '$passHash', 'gerant', 1)");
$gerantId = (int)$pdo->lastInsertId();

$pdo->exec("INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, role, actif) VALUES ('Ngo', 'Claire', 'bar.p6@dm.cm', '$passHash', 'barman', 1)");
$nonGerantId = (int)$pdo->lastInsertId();

// Insertion de catégories et de plats
$pdo->exec("INSERT INTO categorie (code, nom, icone, ordre_affichage, actif) VALUES ('cat-plats', 'Plats de résistance', 'bi-egg', 1, 1)");
$catPlatsId = (int)$pdo->lastInsertId();

$pdo->exec("INSERT INTO categorie (code, nom, icone, ordre_affichage, actif) VALUES ('cat-boissons', 'Boissons', 'bi-cup', 2, 1)");
$catBoissonsId = (int)$pdo->lastInsertId();

// Plat 1 : Poulet DG (7 000 F)
$pdo->exec("INSERT INTO plat (categorie_id, code_plat, nom, prix, temps_prep_min, disponible, actif) VALUES ($catPlatsId, 'PLT-POULET', 'Poulet DG Royal', 7000.00, 20, 1, 1)");
$platPouletId = (int)$pdo->lastInsertId();

// Plat 2 : Ndolé Crevettes (6 000 F)
$pdo->exec("INSERT INTO plat (categorie_id, code_plat, nom, prix, temps_prep_min, disponible, actif) VALUES ($catPlatsId, 'PLT-NDOLE', 'Ndolé aux crevettes', 6000.00, 15, 1, 1)");
$platNdoleId = (int)$pdo->lastInsertId();

// Plat 3 : Jus de Foléré (1 500 F)
$pdo->exec("INSERT INTO plat (categorie_id, code_plat, nom, prix, temps_prep_min, disponible, actif) VALUES ($catBoissonsId, 'PLT-FOLERE', 'Jus de Foléré Maison', 1500.00, 5, 1, 1)");
$platFolereId = (int)$pdo->lastInsertId();

// Table de test
$pdo->exec("INSERT INTO table_resto (code_table, numero, capacite, forme, zone, statut, actif) VALUES ('T-P6', 10, 4, 'carree', 'Terrasse', 'free', 1)");
$tableId = (int)$pdo->lastInsertId();

echo "[1] Test des Promotions Automatiques & Règle 1.A (Meilleure offre uniquement)...\n";

// Promo 1 : -10% sur toute la catégorie Plats de résistance
$promoCatId = Promotion::creer([
    'type'           => 'AUTO_PLAT',
    'nom'            => 'Happy Hour Plats -10%',
    'mode_reduction' => 'pourcent',
    'valeur'         => 10.00,
    'categorie_id'   => $catPlatsId,
    'actif'          => 1,
]);
assert_true($promoCatId > 0, "Promotion catégorie créée (#$promoCatId)");

// Pour Poulet DG (7 000 F) : -10% = 700 F de remise
$bestPoulet1 = Promotion::trouverMeilleurePromotionPlat($platPouletId, $catPlatsId, 7000.00);
assert_true($bestPoulet1 !== null && $bestPoulet1['remise_unitaire'] == 700.00, "Poulet DG reçoit la remise catégorie de 10% (700 F)");

// Promo 2 : Remise fixe spécifique de 1 500 F sur le Poulet DG
$promoPlatId = Promotion::creer([
    'type'           => 'AUTO_PLAT',
    'nom'            => 'Super Deal Poulet -1500F',
    'mode_reduction' => 'montant',
    'valeur'         => 1500.00,
    'plat_id'        => $platPouletId,
    'actif'          => 1,
]);
assert_true($promoPlatId > 0, "Promotion spécifique plat créée (#$promoPlatId)");

// RÈGLE 1.A : Entre 700 F (10%) et 1 500 F (fixe), la meilleure offre (1 500 F) DOIT l'emporter !
$bestPoulet2 = Promotion::trouverMeilleurePromotionPlat($platPouletId, $catPlatsId, 7000.00);
assert_true($bestPoulet2 !== null && $bestPoulet2['remise_unitaire'] == 1500.00, "Règle 1.A respectée : la meilleure offre (1 500 F) l'emporte sur les 700 F (10%)");
assert_true((int)$bestPoulet2['promotion']['id'] === $promoPlatId, "La promotion gagnante est bien Super Deal Poulet");

// Pour Ndolé (6 000 F) : non concerné par la promo spécifique plat, reçoit toujours -10% = 600 F
$bestNdole = Promotion::trouverMeilleurePromotionPlat($platNdoleId, $catPlatsId, 6000.00);
assert_true($bestNdole !== null && $bestNdole['remise_unitaire'] == 600.00, "Ndolé reçoit bien la remise catégorie de 600 F");

// Pour Foléré (Boisson) : aucune promotion ne s'applique
$bestFolere = Promotion::trouverMeilleurePromotionPlat($platFolereId, $catBoissonsId, 1500.00);
assert_true($bestFolere === null, "Foléré n'a aucune promotion automatique applicable");

echo "\n[2] Test des contraintes temporelles et plafonds d'utilisations...\n";

// Promo expirée par date
$promoExpireeId = Promotion::creer([
    'type'           => 'AUTO_PLAT',
    'nom'            => 'Promo Passée',
    'mode_reduction' => 'montant',
    'valeur'         => 500.00,
    'plat_id'        => $platFolereId,
    'date_debut'     => '2020-01-01 00:00:00',
    'date_fin'       => '2020-01-02 00:00:00',
    'actif'          => 1,
]);
$promoExp = Promotion::getParId($promoExpireeId);
assert_true(!Promotion::estValide($promoExp), "Promotion dont la date_fin est passée est invalide");

// Promo avec plafond d'utilisations atteint
$promoPlafondId = Promotion::creer([
    'type'                 => 'AUTO_PLAT',
    'nom'                  => 'Promo Flash 1 coup',
    'mode_reduction'       => 'montant',
    'valeur'               => 500.00,
    'plat_id'              => $platFolereId,
    'plafond_utilisations' => 2,
    'actif'                => 1,
]);
$pdo->prepare("UPDATE promotion SET utilisations_actuelles = 2 WHERE id = ?")->execute([$promoPlafondId]);
$promoPlaf = Promotion::getParId($promoPlafondId);
assert_true(!Promotion::estValide($promoPlaf), "Promotion ayant atteint son plafond d'utilisations est invalide");

echo "\n[3] Test des Codes Promotionnels (CODE_PROMO & Règle 2.A)...\n";

// Création d'un code promo global : -10% sur tout le panier
$codePromoId = Promotion::creer([
    'type'           => 'CODE_PROMO',
    'code'           => 'WELCOME10',
    'nom'            => 'Bienvenue chez DineManager -10%',
    'mode_reduction' => 'pourcent',
    'valeur'         => 10.00,
    'actif'          => 1,
]);
assert_true($codePromoId > 0, "Code promo WELCOME10 créé (#$codePromoId)");

$itemsTest = [
    ['plat_id' => $platPouletId, 'quantite' => 1], // Brut 7000, Promo auto 1500 -> Net 5500
    ['plat_id' => $platFolereId, 'quantite' => 2], // Brut 3000, Promo auto 0 -> Net 3000
];

// Test de calcul du panier complet avec promotions automatiques + code promo
$cartResult = Cart::calculer($itemsTest, 'fr', 'WELCOME10');

// Brut = 7000 + 3000 = 10 000 F
// Remise auto = 1500 F (Poulet DG)
// Base après auto = 8 500 F
// Code promo 10% sur 8 500 F = 850 F
// Total net attendu = 10 000 - 1 500 - 850 = 7 650 F
assert_true($cartResult['total_brut'] == 10000.00, "Sous-total brut panier correct (10 000 F)");
assert_true($cartResult['remise_auto_montant'] == 1500.00, "Remise automatique correcte (1 500 F)");
assert_true($cartResult['remise_code_montant'] == 850.00, "Remise code promo correcte (850 F)");
assert_true($cartResult['total_net'] == 7650.00, "Total net panier calculé par le serveur correct (7 650 F)");
assert_true($cartResult['code_promo']['code'] === 'WELCOME10', "Informations du code promo correctement retournées");

// Test Règle 2.A : Multi-usage global (un second calcul réutilise le code sans blocage)
$cartResult2 = Cart::calculer($itemsTest, 'fr', 'WELCOME10');
assert_true($cartResult2['total_net'] == 7650.00, "Règle 2.A : Code promo multi-usage utilisable plusieurs fois");

// Test code promo invalide
$codeInvalideOk = false;
try {
    Cart::calculer($itemsTest, 'fr', 'CODE_INEXISTANT_XYZ');
} catch (Exception $e) {
    $codeInvalideOk = true;
}
assert_true($codeInvalideOk, "Code promo inexistant rejeté par exception propre");

echo "\n[4] Test des Remises Exceptionnelles (Règle 3.A & Critère 15)...\n";

// Création d'une commande de test
$pdo->exec("
    INSERT INTO commande (
        numero_commande, table_resto_id, source, statut, statut_paiement,
        montant_brut, sous_total, total, date_creation
    ) VALUES (
        'CMD-TEST-REM', $tableId, 'table', 'en_attente', 'attente_especes',
        10000.00, 10000.00, 10000.00, NOW()
    )
");
$cmdTestId = (int)$pdo->lastInsertId();

// Vérification du mot de passe gérant
$verifG = RemiseExceptionnelle::verifierMotDePasseGerant('Secret123!');
assert_true($verifG === $gerantId, "Vérification du mot de passe gérant réussie");

$verifFaux = RemiseExceptionnelle::verifierMotDePasseGerant('MauvaisMdp');
assert_true($verifFaux === null, "Mauvais mot de passe gérant correctement refusé");

// Tentative d'application sans plafond configuré (doit échouer)
$rejetNonConfig = false;
try {
    RemiseExceptionnelle::appliquer($cmdTestId, $gerantId, 'montant', 1000.00, 'Sans plafond');
} catch (Exception $e) {
    $rejetNonConfig = true;
}
assert_true($rejetNonConfig, "Rejet strict : remise exceptionnelle désactivée tant que le plafond n'est pas configuré");

// Configuration explicite d'un plafond personnalisé (25%) par le gérant
$pdo->prepare("INSERT INTO parametre (cle, valeur) VALUES ('remise_max_exceptionnelle_pct', '25') ON DUPLICATE KEY UPDATE valeur = '25'")->execute();

// Tentative d'application par un non-gérant (doit échouer)
$rejetNonGerant = false;
try {
    RemiseExceptionnelle::appliquer($cmdTestId, $nonGerantId, 'montant', 1000.00, 'Test illégal');
} catch (Exception $e) {
    $rejetNonGerant = true;
}
assert_true($rejetNonGerant, "Rejet strict : un non-gérant ne peut pas valider une remise exceptionnelle");

// Tentative au-dessus du plafond personnalisé (30% > 25%) doit échouer
$rejetPlafond = false;
try {
    RemiseExceptionnelle::appliquer($cmdTestId, $gerantId, 'pourcent', 30.00, 'Dépassement');
} catch (Exception $e) {
    $rejetPlafond = true;
}
assert_true($rejetPlafond, "Rejet strict : une remise de 30% dépasse le plafond personnalisé à 25%");

// Application valide par le gérant : Remise exceptionnelle de 2 000 F (20% <= 25%)
$remResult = RemiseExceptionnelle::appliquer($cmdTestId, $gerantId, 'montant', 2000.00, 'Geste commercial suite attente');
assert_true($remResult['montant_applique'] == 2000.00, "Montant de remise exceptionnelle appliqué (2 000 F)");
assert_true($remResult['nouveau_total'] == 8000.00, "Nouveau total commande recalculé (8 000 F)");

// Vérification de la traçabilité en base (Critère 15)
$trace = RemiseExceptionnelle::getParCommande($cmdTestId);
assert_true($trace !== null, "Enregistrement dans la table remise_exceptionnelle créé");
assert_true((int)$trace['gerant_id'] === $gerantId, "Traçabilité Critère 15 : gerant_id strictement conservé");
assert_true($trace['motif'] === 'Geste commercial suite attente', "Traçabilité Critère 15 : motif explicite conservé");

// Vérification de la commande en base
$stmtCheckCmd = $pdo->prepare("SELECT remise_exc_montant, remise_montant, total FROM commande WHERE id = ?");
$stmtCheckCmd->execute([$cmdTestId]);
$cData = $stmtCheckCmd->fetch();
assert_true($cData['remise_exc_montant'] == 2000.00, "commande.remise_exc_montant = 2 000 F");
assert_true($cData['total'] == 8000.00, "commande.total = 8 000 F");

echo "\n[5] Test d'Intégration Cycle Complet : Panier -> Paiement -> Incrémentation Promo -> Facture...\n";

// Attribution d'une session de table
$sess = SessionTable::attribuerTable($tableId, 'fr');
$sessToken = $sess['jeton_session'];

// Initialisation du paiement avec le panier promotionnel et code WELCOME10
$initRes = PaymentService::initierPaiement(
    $sessToken,
    'momo_mtn',
    '670000000',
    'client.p6@test.cm',
    $itemsTest,
    'table',
    null,
    'WELCOME10'
);
assert_true(!empty($initRes['reference_externe']), "Paiement promotionnel initié ({$initRes['reference_externe']})");
assert_true($initRes['montant'] == 7650.00, "Montant de la transaction = 7 650 F");

$cmdIdCree = (int)$initRes['commande_id'];

// Vérifier que la commande et les lignes enregistrent les remises
$stmtCmdP = $pdo->prepare("SELECT code_promo_id, remise_auto_montant, remise_code_montant, total FROM commande WHERE id = ?");
$stmtCmdP->execute([$cmdIdCree]);
$cpRow = $stmtCmdP->fetch();
assert_true((int)$cpRow['code_promo_id'] === $codePromoId, "commande.code_promo_id correctement lié à la promotion WELCOME10");
assert_true($cpRow['remise_auto_montant'] == 1500.00, "commande.remise_auto_montant = 1 500 F");
assert_true($cpRow['remise_code_montant'] == 850.00, "commande.remise_code_montant = 850 F");

$stmtLignesP = $pdo->prepare("SELECT plat_id, promotion_id, remise_ligne_montant FROM ligne_commande WHERE commande_id = ? AND promotion_id IS NOT NULL");
$stmtLignesP->execute([$cmdIdCree]);
$lpRow = $stmtLignesP->fetch();
assert_true($lpRow !== false && (int)$lpRow['promotion_id'] === $promoPlatId, "Ligne de commande liée à la promotion plat");
assert_true($lpRow['remise_ligne_montant'] == 1500.00, "Ligne de commande stocke la remise_ligne_montant (1 500 F)");

// Vérifier les compteurs d'utilisations avant confirmation
$promoCodeAvant = Promotion::getParId($codePromoId)['utilisations_actuelles'];
$promoPlatAvant = Promotion::getParId($promoPlatId)['utilisations_actuelles'];

// Confirmation du paiement
$confRes = PaymentService::confirmerPaiement($initRes['reference_externe'], $gerantId);
assert_true($confRes['success'] === true, "Paiement confirmé avec succès");

// Vérifier que les compteurs d'utilisations ont été incrémentés
$promoCodeApres = Promotion::getParId($codePromoId)['utilisations_actuelles'];
$promoPlatApres = Promotion::getParId($promoPlatId)['utilisations_actuelles'];
assert_true($promoCodeApres == $promoCodeAvant + 1, "Compteur utilisation code promo incrémenté ($promoCodeAvant -> $promoCodeApres)");
assert_true($promoPlatApres == $promoPlatAvant + 1, "Compteur utilisation promo plat incrémenté ($promoPlatAvant -> $promoPlatApres)");

echo "\n[6] Test de la Facture Conforme (HTML + PDF & Critère 16)...\n";

$numFacture = $confRes['numero_facture'];
assert_true(!empty($numFacture), "Numéro de facture généré : $numFacture");

$factureHtmlPath = $rootDir . '/storage/factures/' . $numFacture . '.html';
assert_true(file_exists($factureHtmlPath), "Fichier facture HTML généré dans storage/factures/");

$htmlContent = file_get_contents($factureHtmlPath);
assert_true(strpos($htmlContent, 'DineManager Restaurant') !== false, "Facture contient l'en-tête DineManager Restaurant");
assert_true(strpos($htmlContent, 'Poulet DG Royal') !== false, "Facture contient le détail des plats");
assert_true(strpos($htmlContent, 'Remises automatiques') !== false, "Facture mentionne les remises automatiques");
assert_true(strpos($htmlContent, 'WELCOME10') !== false, "Facture mentionne le code promo utilisé (WELCOME10)");
assert_true(strpos($htmlContent, '7 650 FCFA') !== false, "Facture mentionne le total net exact (7 650 FCFA)");
assert_true(strpos($htmlContent, 'Mobile Money (MTN)') !== false, "Facture mentionne le mode de règlement");

// Vérification PDF Dompdf
$facturePdfPath = $rootDir . '/storage/factures/' . $numFacture . '.pdf';
if (class_exists(\Dompdf\Dompdf::class)) {
    assert_true(file_exists($facturePdfPath), "Option 4.A : Fichier PDF généré via Dompdf ($facturePdfPath)");
    assert_true(filesize($facturePdfPath) > 1000, "Le PDF généré n'est pas vide (" . filesize($facturePdfPath) . " octets)");
} else {
    pass("Dompdf absent : fallback HTML vérifié conforme");
}

echo "\n=== RÉSULTATS DU TEST PHASE 6 ===\n";
echo "Total assertions réussies : $passed\n";
echo "Total échecs : $failed\n";

if ($failed > 0) {
    echo "\n[-] Des tests ont échoué.\n";
    exit(1);
} else {
    echo "\n[+] TOUS LES TESTS DE LA PHASE 6 SONT PASSÉS AVEC SUCCÈS !\n";
    exit(0);
}
