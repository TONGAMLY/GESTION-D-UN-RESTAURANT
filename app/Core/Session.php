<?php

namespace App\Core;

use PDO;
use Exception;

/**
 * DINEMANAGER — GESTION DES SESSIONS, AUTHENTIFICATION ET RBAC (CORE MVC)
 * Rôles : 'gerant', 'serveur', 'cuisinier', 'barman'
 */
class Session
{
    private static bool $started = false;

    public static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            $configPath = dirname(__DIR__, 2) . '/config/config.php';
            $config = require $configPath;

            ini_set('session.cookie_httponly', '1');
            ini_set('session.use_only_cookies', '1');

            session_name($config['session_name'] ?? 'DINEMANAGER_SESS');

            $isHttps = $config['session_secure'] ?? null;
            if ($isHttps === null) {
                $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
                    || ((int)($_SERVER['SERVER_PORT'] ?? 80) === 443);
            }

            session_set_cookie_params([
                'lifetime' => 14400, // Durée réduite (4h) pour les comptes du personnel (Section 13.3)
                'path'     => '/',
                'domain'   => '',
                'secure'   => (bool)$isHttps,
                'httponly' => true,
                'samesite' => $config['session_samesite'] ?? 'Lax',
            ]);

            date_default_timezone_set('Africa/Douala');
            session_start();
            self::$started = true;
        }
    }

    public static function getUser(): ?array
    {
        self::start();

        if (empty($_SESSION['dm_user']) || empty($_SESSION['dm_user']['id'])) {
            return null;
        }

        if (empty($_SESSION['dm_user']['nom_complet']) && !empty($_SESSION['dm_user']['name'])) {
            $_SESSION['dm_user']['nom_complet'] = $_SESSION['dm_user']['name'];
        }
        if (empty($_SESSION['dm_user']['name']) && !empty($_SESSION['dm_user']['nom_complet'])) {
            $_SESSION['dm_user']['name'] = $_SESSION['dm_user']['nom_complet'];
        }
        if (empty($_SESSION['dm_user']['avatar'])) {
            $_SESSION['dm_user']['avatar'] = '👤';
        }
        if (empty($_SESSION['dm_user']['phone']) && !empty($_SESSION['dm_user']['telephone'])) {
            $_SESSION['dm_user']['phone'] = $_SESSION['dm_user']['telephone'];
        }
        if (empty($_SESSION['dm_user']['telephone']) && !empty($_SESSION['dm_user']['phone'])) {
            $_SESSION['dm_user']['telephone'] = $_SESSION['dm_user']['phone'];
        }

        return $_SESSION['dm_user'];
    }

    public static function isLoggedIn(): bool
    {
        self::start();
        $user = self::getUser();
        if (!$user) {
            return false;
        }

        try {
            $pdo = Database::getPdo();
            $phoneCol = "'' AS telephone";
            try {
                $chkCol = $pdo->query("SHOW COLUMNS FROM utilisateur LIKE 'telephone'")->fetch();
                if ($chkCol) {
                    $phoneCol = 'telephone';
                }
            } catch (Exception $e) {}

            $stmt = $pdo->prepare("SELECT id, nom_complet, email, $phoneCol, role, avatar, actif FROM utilisateur WHERE id = ?");
            $stmt->execute([$user['id']]);
            $row = $stmt->fetch();

            if (!$row || (int)$row['actif'] !== 1) {
                self::logout();
                return false;
            }

            // Met à jour la session avec les données fraîches de la base MySQL
            $_SESSION['dm_user']['role'] = $row['role'];
            $_SESSION['dm_user']['nom_complet'] = $row['nom_complet'];
            $_SESSION['dm_user']['name'] = $row['nom_complet'];
            $_SESSION['dm_user']['email'] = $row['email'];

            $avatar = trim($row['avatar'] ?? '');
            if (empty($avatar) || strpos($avatar, '?') !== false) {
                $defaultAvatars = [
                    'gerant'    => '👨‍💼',
                    'serveur'   => '🤵',
                    'cuisinier' => '👨‍🍳',
                    'barman'    => '🍹'
                ];
                $avatar = $defaultAvatars[$row['role']] ?? '👤';
            }
            $_SESSION['dm_user']['avatar'] = $avatar;
            $_SESSION['dm_user']['telephone'] = $row['telephone'] ?? '';
            $_SESSION['dm_user']['phone'] = $row['telephone'] ?? '';

            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    public static function login(array $userRow): array
    {
        self::start();
        session_regenerate_id(true);

        $_SESSION['dm_user'] = [
            'id'          => (int)$userRow['id'],
            'code'        => $userRow['code_utilisateur'] ?? ('usr-' . $userRow['id']),
            'name'        => $userRow['nom_complet'],
            'nom_complet' => $userRow['nom_complet'],
            'email'       => $userRow['email'],
            'phone'       => $userRow['telephone'] ?? '',
            'telephone'   => $userRow['telephone'] ?? '',
            'role'        => $userRow['role'],
            'avatar'      => !empty($userRow['avatar']) ? $userRow['avatar'] : '👤',
            'active'      => (bool)$userRow['actif'],
            'logged_at'   => date('Y-m-d H:i:s')
        ];

        try {
            $pdo = Database::getPdo();
            $stmt = $pdo->prepare('UPDATE utilisateur SET derniere_connexion = NOW() WHERE id = ?');
            $stmt->execute([$userRow['id']]);
        } catch (Exception $e) {}

        return $_SESSION['dm_user'];
    }

    public static function logout(): void
    {
        self::start();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params['path'], $params['domain'],
                $params['secure'], $params['httponly']
            );
        }
        @session_destroy();
    }

    public static function generateCsrfToken(): string
    {
        self::start();
        if (empty($_SESSION['dm_csrf_token'])) {
            $_SESSION['dm_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['dm_csrf_token'];
    }

    public static function verifyCsrfToken(?string $token): bool
    {
        self::start();
        if (empty($_SESSION['dm_csrf_token']) || empty($token)) {
            return false;
        }
        return hash_equals($_SESSION['dm_csrf_token'], $token);
    }

    public static function get(string $key, $default = null)
    {
        self::start();
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, $value): void
    {
        self::start();
        $_SESSION[$key] = $value;
    }

    public static function remove(string $key): void
    {
        self::start();
        unset($_SESSION[$key]);
    }
}
