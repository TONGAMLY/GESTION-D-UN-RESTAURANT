<?php

namespace App\Core\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\RateLimiter;
use App\Models\Appareil;
use App\Models\SessionTable;

/**
 * DINEMANAGER v2 — MIDDLEWARE KIOSK (BORNES & TABLETTES)
 * - Contrôle de limitation de débit (Rate Limiting)
 * - Authentification par empreinte de jeton SHA-256
 * - Vérification de validité de l'appareil (actif = 1)
 */
class KioskMiddleware
{
    private static ?array $currentAppareil = null;

    /**
     * Récupère le jeton brut d'appareil depuis les en-têtes, cookies ou paramètres
     */
    public static function extractDeviceToken(Request $request): ?string
    {
        // 1. En-tête Authorization: Bearer <token>
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if (preg_match('/Bearer\s+([a-f0-9]{32,128})/i', $authHeader, $matches)) {
            return $matches[1];
        }

        // 2. En-tête personnalisé X-Appareil-Token
        if (!empty($_SERVER['HTTP_X_APPAREIL_TOKEN'])) {
            return trim($_SERVER['HTTP_X_APPAREIL_TOKEN']);
        }

        // 3. Cookie sécurisé kiosk_device_token
        if (!empty($_COOKIE['kiosk_device_token'])) {
            return trim($_COOKIE['kiosk_device_token']);
        }

        // 4. Paramètre GET ou POST (utile pour l'appairage initial)
        $input = $request->input();
        if (is_array($input) && !empty($input['appareil_token'])) {
            return trim((string)$input['appareil_token']);
        }

        $query = $request->query();
        if (!empty($query['token'])) {
            return trim((string)$query['token']);
        }

        return null;
    }

    /**
     * Récupère le jeton de session client en cours
     */
    public static function extractSessionToken(Request $request): ?string
    {
        if (!empty($_SERVER['HTTP_X_SESSION_TOKEN'])) {
            return trim($_SERVER['HTTP_X_SESSION_TOKEN']);
        }

        if (!empty($_COOKIE['kiosk_session_token'])) {
            return trim($_COOKIE['kiosk_session_token']);
        }

        $input = $request->input();
        if (is_array($input) && !empty($input['session_token'])) {
            return trim((string)$input['session_token']);
        }

        $query = $request->query();
        if (!empty($query['session_token'])) {
            return trim((string)$query['session_token']);
        }

        return null;
    }

    /**
     * Traite la requête Kiosk : rate limiting + authentification appareil
     *
     * @param Request $request
     * @param bool    $requireAuth Si true, rejette avec 401 si l'appareil n'est pas identifié
     * @return array|null Informations de l'appareil authentifié
     */
    public static function handle(Request $request, bool $requireAuth = true): ?array
    {
        // 1. Limitation de débit (Rate Limiting)
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $token = self::extractDeviceToken($request);
        $rateLimitKey = 'kiosk_' . ($token ? substr($token, 0, 16) : $ip);

        // Max 60 requêtes par minute
        if (!RateLimiter::check($rateLimitKey, 60, 60)) {
            Response::json([
                'success' => false,
                'error'   => 'Trop de requêtes. Veuillez patienter un instant avant de réessayer.',
                'code'    => 429
            ], 429);
            exit;
        }

        // 2. Identification de l'appareil
        if ($token) {
            $appareil = Appareil::trouverParJeton($token);
            if ($appareil) {
                self::$currentAppareil = $appareil;
                return $appareil;
            }
        }

        // 3. Si l'authentification est requise et que l'appareil n'est pas valide
        if ($requireAuth) {
            if ($request->wantsJson() || str_starts_with($request->path(), '/api/')) {
                Response::json([
                    'success' => false,
                    'error'   => "Appareil Kiosk non reconnu ou révoqué. Veuillez appairer cette tablette auprès du gérant.",
                    'code'    => 401
                ], 401);
                exit;
            }

            // Redirection vers l'écran d'appairage/configuration
            header('Location: ' . Request::basePath() . 'kiosk/config');
            exit;
        }

        return null;
    }

    /**
     * Retourne l'appareil actuellement authentifié dans le contexte courant
     */
    public static function getAppareil(): ?array
    {
        return self::$currentAppareil;
    }

    /**
     * Isolation stricte d'une tablette de table (Section 3.2) :
     * Une tablette de la Table X ne peut ni lire ni modifier une autre table Y.
     */
    public static function enforceTableScope(?array $appareil, ?int $targetTableId): void
    {
        if (!$appareil || ($appareil['type'] ?? '') !== 'table' || empty($appareil['table_resto_id'])) {
            return;
        }
        if ($targetTableId !== null && $targetTableId > 0 && (int)$appareil['table_resto_id'] !== $targetTableId) {
            Response::json([
                'success' => false,
                'error'   => "Accès interdit : cette tablette est verrouillée sur la Table n°" . ($appareil['table_numero'] ?? $appareil['table_resto_id']) . ".",
                'code'    => 403
            ], 403);
            exit;
        }
    }
}
