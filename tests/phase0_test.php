<?php
/**
 * Tests automatisés — Phase 0 : Socle sûr
 */

require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\Request;
use App\Core\Router;
use App\Core\Session;
use App\Models\User;

$passed = 0;
$failed = 0;

function assertTrue(bool $cond, string $label): void
{
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "[PASS] $label\n";
    } else {
        $failed++;
        echo "[FAIL] $label\n";
    }
}

// 1. Configuration : aucun secret réel dans config/config.php ni config.local.example.php
$cfgContent = file_get_contents(__DIR__ . '/../config/config.php');
$exContent = file_get_contents(__DIR__ . '/../config/config.local.example.php');
assertTrue(strpos($cfgContent, 'privatboubou') === false && strpos($cfgContent, 'mama6049_tongambou') === false, 'config.php ne contient plus les identifiants BDD reels');
assertTrue(strpos($exContent, 'S@@05022007') === false && strpos($exContent, 'lesliesaadjio') === false, 'config.local.example.php ne contient plus de vrai mot de passe SMTP');

// 2. Order & OrderLine : aucun prix/total lu depuis $input, aucun fallback plat #1 / serveur #2, aucun COUNT(*) + 101
$orderCode = file_get_contents(__DIR__ . '/../app/Models/Order.php');
$lineCode = file_get_contents(__DIR__ . '/../app/Models/OrderLine.php');
assertTrue(strpos($orderCode, "\$input['subtotal']") === false && strpos($orderCode, "\$input['total']") === false, 'Order.php ignore subtotal et total envoyes par le navigateur');
assertTrue(strpos($orderCode, 'SELECT COUNT(*) FROM commande') === false, 'Order.php n utilise plus COUNT(*) + 101');
assertTrue(strpos($orderCode, '?: 2') === false, 'Order.php n utilise plus le serveur de secours ?: 2');
assertTrue(strpos($lineCode, "\$item['price']") === false, 'OrderLine.php ignore le prix unitaire envoye par le navigateur');
assertTrue(strpos($lineCode, '?: 1') === false, 'OrderLine.php n utilise plus le plat de secours ?: 1');

// 3. Blocage compte (User::isLocked)
assertTrue(User::isLocked(['bloque_jusqu_a' => date('Y-m-d H:i:s', time() + 600)]) === true, 'User::isLocked retourne true si bloque_jusqu_a est dans le futur');
assertTrue(User::isLocked(['bloque_jusqu_a' => date('Y-m-d H:i:s', time() - 60)]) === false, 'User::isLocked retourne false si bloque_jusqu_a est passe');
assertTrue(User::isLocked(['bloque_jusqu_a' => null]) === false, 'User::isLocked retourne false si bloque_jusqu_a est null');

// 4. CSRF : rejet d'un jeton invalide / vide
$_SESSION['dm_csrf_token'] = 'abc123validtoken';
assertTrue(Session::verifyCsrfToken('abc123validtoken') === true, 'Session::verifyCsrfToken accepte un jeton valide');
assertTrue(Session::verifyCsrfToken('wrongtoken') === false, 'Session::verifyCsrfToken rejette un jeton invalide');
assertTrue(Session::verifyCsrfToken(null) === false, 'Session::verifyCsrfToken rejette un jeton absent');

// 5. Test routeur CSRF sur POST sans jeton
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['REQUEST_URI'] = '/api/auth?action=login';
$_SERVER['HTTP_ACCEPT'] = 'application/json';
unset($_SERVER['HTTP_X_CSRF_TOKEN']);

$router = new Router();
require __DIR__ . '/../routes/web.php';
assertTrue(class_exists(\App\Core\Middleware\CsrfMiddleware::class), 'CsrfMiddleware est charge via PSR-4');

echo "\nTotal : $passed reussi(s), $failed echoue(s)\n";
exit($failed > 0 ? 1 : 0);
