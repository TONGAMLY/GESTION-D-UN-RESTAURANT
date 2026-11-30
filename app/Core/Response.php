<?php

namespace App\Core;

/**
 * DINEMANAGER — UTILITAIRES DE RÉPONSES API JSON & HTTP (CORE MVC)
 */
class Response
{
    /**
     * Envoie une réponse JSON nettoyée de toute sortie parasite
     */
    public static function json($data, int $status = 200): void
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        if (!headers_sent()) {
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
            http_response_code($status);
            header('Content-Type: application/json; charset=utf-8');
            header('X-Content-Type-Options: nosniff');
        }

        $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
        if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
            $flags |= JSON_INVALID_UTF8_SUBSTITUTE;
        }

        $json = json_encode($data, $flags);
        if ($json === false) {
            $json = json_encode([
                'success' => false,
                'error'   => 'Encodage JSON impossible : ' . json_last_error_msg()
            ]);
        }

        echo $json;
        exit;
    }

    /**
     * Raccourci pour réponse de succès standard
     */
    public static function success(array $data = [], ?string $message = null): void
    {
        $payload = array_merge(['success' => true], $data);
        if ($message !== null) {
            $payload['message'] = $message;
        }
        self::json($payload, 200);
    }

    /**
     * Raccourci pour réponse d'erreur standard
     */
    public static function error(string $message, int $status = 400, array $extra = []): void
    {
        $payload = array_merge([
            'success' => false,
            'error'   => $message
        ], $extra);
        self::json($payload, $status);
    }
}
