<?php

namespace App\Core;

/**
 * DINEMANAGER v2 — LIMITATION DE DÉBIT (RATE LIMITER)
 * Protège les bornes et tablettes contre le spam, déni de service et requêtes abusives.
 */
class RateLimiter
{
    private static string $storageDir = '';

    private static function initStorage(): string
    {
        if (empty(self::$storageDir)) {
            self::$storageDir = dirname(__DIR__, 2) . '/storage/ratelimit';
            if (!is_dir(self::$storageDir)) {
                @mkdir(self::$storageDir, 0775, true);
            }
        }
        return self::$storageDir;
    }

    /**
     * Tente de consommer une requête pour une clé donnée.
     *
     * @param string $key        Identifiant unique (ex: IP, jeton d'appareil)
     * @param int    $maxAttempts Nombre maximal de requêtes autorisées
     * @param int    $windowSeconds Durée de la fenêtre en secondes (défaut 60 s)
     * @return bool True si autorisé, False si limite dépassée
     */
    public static function check(string $key, int $maxAttempts = 60, int $windowSeconds = 60): bool
    {
        $dir = self::initStorage();
        $safeKey = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $key);
        $file = $dir . '/rl_' . md5($safeKey) . '.json';

        $now = time();
        $data = ['start' => $now, 'count' => 0];

        if (file_exists($file)) {
            $content = @file_get_contents($file);
            if ($content) {
                $decoded = json_decode($content, true);
                if (is_array($decoded) && isset($decoded['start'], $decoded['count'])) {
                    // Si la fenêtre est toujours active
                    if (($now - $decoded['start']) < $windowSeconds) {
                        $data = $decoded;
                    }
                }
            }
        }

        $data['count']++;

        if ($data['count'] > $maxAttempts) {
            @file_put_contents($file, json_encode($data), LOCK_EX);
            return false;
        }

        @file_put_contents($file, json_encode($data), LOCK_EX);
        return true;
    }

    /**
     * Réinitialise le compteur pour une clé donnée (utile pour les tests)
     */
    public static function clear(string $key): void
    {
        $dir = self::initStorage();
        $safeKey = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $key);
        $file = $dir . '/rl_' . md5($safeKey) . '.json';
        if (file_exists($file)) {
            @unlink($file);
        }
    }
}
