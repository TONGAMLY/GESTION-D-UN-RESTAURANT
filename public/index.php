<?php
/**
 * DINEMANAGER — POINT D'ENTRÉE UNIQUE (FRONT CONTROLLER)
 * Architecture MVC professionnelle.
 */

// 1. Chargement de l'autoloader Composer (PSR-4 App\)
$autoload = dirname(__DIR__) . '/vendor/autoload.php';
if (!file_exists($autoload)) {
    http_response_code(500);
    exit("Erreur : L'autoloader Composer est introuvable. Exécutez « composer install » ou « composer dump-autoload ».");
}
require_once $autoload;

use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\Session;

// 2. Configuration environnement & gestion des erreurs
$config = require dirname(__DIR__) . '/config/config.php';
$isDev = ($config['app_env'] ?? 'production') === 'development';

if ($isDev) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(0);
}

// 3. Initialisation de la session et du fuseau horaire
Session::start();

// 4. Instanciation de la requête et du routeur
$request = new Request();
$router = new Router();

// 5. Chargement des routes déclarées
$routesFile = dirname(__DIR__) . '/routes/web.php';
if (file_exists($routesFile)) {
    require $routesFile;
}

// 6. Distribution de la requête
try {
    $router->dispatch($request);
} catch (\Throwable $e) {
    error_log('[DineManager Fatal Error] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());

    if ($request->wantsJson() || str_starts_with($request->path(), '/api/')) {
        Response::error(
            $isDev ? ('Erreur : ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')') : 'Une erreur interne est survenue sur le serveur.',
            500
        );
    }

    http_response_code(500);
    $msg = $isDev ? htmlspecialchars($e->getMessage()) : "Une erreur imprévue est survenue.";
    echo <<<HTML
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Erreur Système — DineManager</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #fff5f5; color: #721c24; text-align: center; padding: 60px 20px; }
        .box { max-width: 520px; margin: auto; background: #fff; padding: 36px; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f5c6cb; }
        h1 { color: #dc3545; font-size: 2rem; margin-bottom: 8px; }
        p { color: #555; margin-bottom: 24px; line-height: 1.5; }
        a { display: inline-block; background: #dc3545; color: #fff; text-decoration: none; padding: 10px 24px; border-radius: 99px; font-weight: bold; }
    </style>
</head>
<body>
    <div class="box">
        <h1>Erreur Système</h1>
        <p>{$msg}</p>
        <a href="login">Retour à l'écran de connexion</a>
    </div>
</body>
</html>
HTML;
    exit;
}
