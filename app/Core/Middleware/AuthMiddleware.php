<?php

namespace App\Core\Middleware;

use App\Core\Session;
use App\Core\Request;
use App\Core\Response;

/**
 * DINEMANAGER — MIDDLEWARE AUTHENTIFICATION (CORE MVC)
 */
class AuthMiddleware
{
    public static function handle(Request $request): ?array
    {
        if (!Session::isLoggedIn()) {
            if ($request->wantsJson()) {
                Response::error('Session expirée ou non authentifiée. Veuillez vous connecter.', 401);
            }

            header('Location: ' . Request::basePath() . 'login');
            exit;
        }

        return Session::getUser();
    }
}
