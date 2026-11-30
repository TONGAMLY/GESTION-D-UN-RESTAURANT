<?php

namespace App\Core\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

/**
 * DINEMANAGER — MIDDLEWARE PROTECTION CSRF (CORE MVC)
 */
class CsrfMiddleware
{
    /**
     * Vérifie la présence et la validité du jeton CSRF sur les requêtes d'écriture
     */
    public static function handle(Request $request): void
    {
        $method = $request->method();
        if (!in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return;
        }

        // Exempté pour les endpoints Kiosk et Webhooks de paiement (sécurisés par jetons / signature HMAC)
        $path = $request->path();
        if (str_starts_with($path, '/api/kiosk') || str_starts_with($path, '/kiosk/') || $path === '/api/payment/webhook') {
            return;
        }

        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        if (empty($token)) {
            $token = $request->post('_csrf');
        }
        if (empty($token)) {
            $input = $request->input();
            $token = is_array($input) ? ($input['_csrf'] ?? null) : null;
        }

        if (!Session::verifyCsrfToken($token ? (string)$token : null)) {
            Response::error('Jeton de sécurité (CSRF) invalide ou expiré. Rechargez la page.', 403);
        }
    }
}
