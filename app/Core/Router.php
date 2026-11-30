<?php

namespace App\Core;

use App\Core\Middleware\AuthMiddleware;
use App\Core\Middleware\CsrfMiddleware;
use App\Core\Middleware\RoleMiddleware;
use Exception;

/**
 * DINEMANAGER — ROUTEUR CENTRALISÉ (CORE MVC)
 * Gestion des routes HTTP, contrôle des rôles et dispatching vers les contrôleurs.
 */
class Router
{
    private array $routes = [];

    /**
     * Enregistre une route GET
     */
    public function get(string $path, $handler, $roles = null): self
    {
        return $this->addRoute(['GET'], $path, $handler, $roles);
    }

    /**
     * Enregistre une route POST
     */
    public function post(string $path, $handler, $roles = null): self
    {
        return $this->addRoute(['POST'], $path, $handler, $roles);
    }

    /**
     * Enregistre une route pour plusieurs méthodes HTTP
     */
    public function match(array $methods, string $path, $handler, $roles = null): self
    {
        return $this->addRoute(array_map('strtoupper', $methods), $path, $handler, $roles);
    }

    /**
     * Enregistre une route pour toutes les méthodes HTTP
     */
    public function any(string $path, $handler, $roles = null): self
    {
        return $this->addRoute(['GET', 'POST', 'PUT', 'DELETE', 'PATCH', 'OPTIONS'], $path, $handler, $roles);
    }

    /**
     * Ajout interne de la route avec normalisation
     */
    private function addRoute(array $methods, string $path, $handler, $roles = null): self
    {
        $normalizedPath = '/' . trim($path, '/');
        // Supporte aussi les variantes avec .php (compatibilité totale)
        $phpPath = $normalizedPath !== '/' ? $normalizedPath . '.php' : '/index.php';

        $this->routes[] = [
            'methods'  => $methods,
            'path'     => $normalizedPath,
            'phpPath'  => $phpPath,
            'handler'  => $handler,
            'roles'    => $roles
        ];

        return $this;
    }

    /**
     * Traite la requête courante et exécute le bon contrôleur
     */
    public function dispatch(Request $request): void
    {
        $currentMethod = $request->method();
        $currentPath = $request->path();

        foreach ($this->routes as $route) {
            if (!in_array($currentMethod, $route['methods'], true)) {
                continue;
            }

            // Correspondance sur le chemin propre ou l'extension .php
            $pattern = $this->buildPattern($route['path']);
            if (preg_match($pattern, $currentPath, $matches) || preg_match($this->buildPattern($route['phpPath']), $currentPath, $matches)) {
                // Filtrer les captures nommées / paramètres d'URL
                $params = array_filter($matches, function ($key) {
                    return !is_int($key);
                }, ARRAY_FILTER_USE_KEY);

                // 1. Contrôle d'accès par rôle (Middleware)
                if ($route['roles'] !== null) {
                    if ($route['roles'] === 'auth') {
                        AuthMiddleware::handle($request);
                    } else {
                        RoleMiddleware::handle($request, $route['roles']);
                    }
                }

                // 2. Protection CSRF sur les requêtes en écriture du back-office & auth
                if (in_array($currentMethod, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
                    CsrfMiddleware::handle($request);
                }

                // 3. Exécution du gestionnaire
                $this->executeHandler($route['handler'], $request, $params);
                return;
            }
        }

        // Aucune route correspondante (404)
        $this->handleNotFound($request, $currentPath);
    }

    /**
     * Transforme /user/{id} en expression régulière regex
     */
    private function buildPattern(string $path): string
    {
        $pattern = preg_replace('#\{([a-zA-Z0-9_]+)\}#', '(?P<$1>[^/]+)', $path);
        return '#^' . $pattern . '$#i';
    }

    /**
     * Instancie le contrôleur et invoque l'action
     */
    private function executeHandler($handler, Request $request, array $params = []): void
    {
        if (is_callable($handler)) {
            call_user_func_array($handler, array_merge([$request], $params));
            return;
        }

        if (is_string($handler) && strpos($handler, '@') !== false) {
            [$controllerName, $action] = explode('@', $handler, 2);
            $fullClass = 'App\\Controllers\\' . $controllerName;

            if (!class_exists($fullClass)) {
                throw new Exception("Contrôleur introuvable : {$fullClass}");
            }

            $controller = new $fullClass();
            if (!method_exists($controller, $action)) {
                throw new Exception("Méthode {$action} introuvable dans {$fullClass}");
            }

            call_user_func_array([$controller, $action], array_merge([$request], $params));
            return;
        }

        throw new Exception("Format de gestionnaire de route invalide.");
    }

    /**
     * Traitement standard d'une route non trouvée
     */
    private function handleNotFound(Request $request, string $path): void
    {
        if ($request->wantsJson() || str_starts_with($path, '/api/')) {
            Response::error("Endpoint API introuvable : [{$request->method()}] {$path}", 404);
        }

        http_response_code(404);
        echo <<<HTML
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Page non trouvée — DineManager</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #fdf8f4; color: #2B1210; text-align: center; padding: 60px 20px; }
        .box { max-width: 480px; margin: auto; background: #fff; padding: 36px; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #ebdcd5; }
        h1 { color: #D45B34; font-size: 2.2rem; margin-bottom: 8px; }
        p { color: #666; margin-bottom: 24px; }
        a { display: inline-block; background: #D45B34; color: #fff; text-decoration: none; padding: 10px 24px; border-radius: 99px; font-weight: bold; }
    </style>
</head>
<body>
    <div class="box">
        <h1>404</h1>
        <h2>Page introuvable</h2>
        <p>L'adresse demandée (<code>{$path}</code>) n'existe pas ou a été déplacée.</p>
        <a href="login">Retour à l'accueil</a>
    </div>
</body>
</html>
HTML;
        exit;
    }
}
