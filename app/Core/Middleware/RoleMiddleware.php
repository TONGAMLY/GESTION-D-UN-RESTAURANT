<?php

namespace App\Core\Middleware;

use App\Core\Request;
use App\Core\Response;

/**
 * DINEMANAGER — MIDDLEWARE CONTRÔLE D'ACCÈS PAR RÔLE RBAC (CORE MVC)
 */
class RoleMiddleware
{
    /**
     * @param Request $request
     * @param string|array $allowedRoles
     * @return array Utilisateur authentifié
     */
    public static function handle(Request $request, $allowedRoles): array
    {
        $user = AuthMiddleware::handle($request);

        if (is_string($allowedRoles)) {
            $allowedRoles = [$allowedRoles];
        }

        if (!in_array($user['role'] ?? '', $allowedRoles, true)) {
            if ($request->wantsJson()) {
                Response::error("Accès interdit pour le rôle '{$user['role']}'. Droits insuffisants.", 403);
            }

            // Redirection vers l'espace autorisé du rôle
            $base = Request::basePath();
            switch ($user['role'] ?? '') {
                case 'gerant':    header('Location: ' . $base . 'gerant'); break;
                case 'serveur':   header('Location: ' . $base . 'service'); break;
                case 'cuisinier': header('Location: ' . $base . 'cuisine'); break;
                case 'barman':    header('Location: ' . $base . 'bar'); break;
                default:          header('Location: ' . $base . 'login'); break;
            }
            exit;
        }

        return $user;
    }
}
