<?php

namespace App\Core;

use Exception;

/**
 * DINEMANAGER — CONTRÔLEUR DE BASE (CORE MVC)
 */
abstract class Controller
{
    /**
     * Rendu d'une vue avec extraction de variables et layout optionnel
     *
     * @param string $view Chemin relatif dans app/Views/ (ex: 'auth/login', 'dashboard/gerant')
     * @param array $data Données transmises au template
     * @param string|null $layout Nom du layout dans app/Views/layouts/ (ex: 'main', 'auth') ou null
     */
    protected function view(string $view, array $data = [], ?string $layout = 'main'): void
    {
        $baseDir = dirname(__DIR__);
        $viewFile = $baseDir . '/Views/' . ltrim($view, '/') . '.php';

        if (!file_exists($viewFile)) {
            throw new Exception("Vue introuvable : {$viewFile}");
        }

        // Variables globales automatiquement injectées dans chaque vue
        $config = require dirname($baseDir) . '/config/config.php';
        $defaultData = [
            'appName'   => $config['app_name'] ?? 'DineManager',
            'currency'  => $config['currency'] ?? 'FCFA',
            'authUser'  => Session::getUser(),
            'csrfToken' => Session::generateCsrfToken()
        ];

        $viewData = array_merge($defaultData, $data);
        extract($viewData);

        // Capture du contenu de la vue
        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        // Application du layout
        if ($layout !== null) {
            $layoutFile = $baseDir . '/Views/layouts/' . $layout . '.php';
            if (!file_exists($layoutFile)) {
                throw new Exception("Layout introuvable : {$layoutFile}");
            }
            require $layoutFile;
        } else {
            echo $content;
        }
    }

    /**
     * Retourne une réponse JSON standard
     */
    protected function json($data, int $status = 200): void
    {
        Response::json($data, $status);
    }

    /**
     * Raccourci pour succès JSON
     */
    protected function success(array $data = [], ?string $message = null): void
    {
        Response::success($data, $message);
    }

    /**
     * Raccourci pour erreur JSON
     */
    protected function error(string $message, int $status = 400, array $extra = []): void
    {
        Response::error($message, $status, $extra);
    }

    /**
     * Redirection HTTP
     */
    protected function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }
}
