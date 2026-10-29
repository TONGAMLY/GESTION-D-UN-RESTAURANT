<?php
/**
 * DINEMANAGER — GESTION DES SESSIONS, AUTHENTIFICATION ET CONTRÔLE D'ACCÈS (RBAC)
 * Profils : 'gerant', 'serveur', 'cuisinier', 'caissier'
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/response.php';
require_once __DIR__ . '/../includes/mailer.php';

function init_session() {
    if (session_status() === PHP_SESSION_NONE) {
        $config = require __DIR__ . '/../config/config.php';
        
        ini_set('session.cookie_httponly', '1');
        ini_set('session.use_only_cookies', '1');
        
        // Configuration du nom de cookie
        session_name($config['session_name']);
        
        // Configuration de la durée et sécurité (compatible PHP 7.0+)
        session_set_cookie_params(86400, '/', '', false, true);
        
// Fuseau horaire de l'application (Cameroun, UTC+1, sans heure d'été) : évite les décalages d'heure sur l'hébergement
date_default_timezone_set('Africa/Douala');
        session_start();
    }
}

// Initialise la session au chargement
init_session();

/**
 * Récupère l'utilisateur actuellement connecté
 */
function get_auth_user() {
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

/**
 * Vérifie si l'utilisateur est connecté et encore actif en base
 */
function is_logged_in() {
    $user = get_auth_user();
    if (!$user) {
        return false;
    }

    // Vérification de sécurité dynamique et synchronisation des données de profil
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
            // Le compte a été désactivé par le gérant : destruction immédiate de session
            logout_user();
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
                'gerant' => '👨‍💼',
                'serveur' => '🤵',
                'cuisinier' => '👨‍🍳',
                'caissier' => '👩‍💼'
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

/**
 * Exige une authentification valide
 */
function require_auth() {
    if (!is_logged_in()) {
        if (!empty($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) {
            json_error('Session expirée ou non authentifiée. Veuillez vous connecter.', 401);
        }
        header('Location: login');
        exit;
    }
    return get_auth_user();
}

/**
 * Exige un rôle ou un ensemble de rôles précis
 */
function require_role($allowed_roles) {
    $user = require_auth();
    if (is_string($allowed_roles)) {
        $allowed_roles = [$allowed_roles];
    }

    if (!in_array($user['role'], $allowed_roles, true)) {
        if (!empty($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) {
            json_error("Accès interdit pour le rôle '{$user['role']}'. Droits insuffisants.", 403);
        }
        
        // Redirection vers l'espace autorisé du rôle
        switch ($user['role']) {
            case 'gerant':    header('Location: gerant'); break;
            case 'serveur':   header('Location: serveur'); break;
            case 'cuisinier': header('Location: cuisine'); break;
            case 'caissier':  header('Location: caisse'); break;
            default:          header('Location: login'); break;
        }
        exit;
    }

    return $user;
}

/**
 * Connecte un utilisateur dans la session PHP
 */
function login_user($user_row) {
    session_regenerate_id(true);

    $_SESSION['dm_user'] = [
        'id'          => (int)$user_row['id'],
        'code'        => $user_row['code_utilisateur'] ?? ('usr-' . $user_row['id']),
        'name'        => $user_row['nom_complet'],
        'nom_complet' => $user_row['nom_complet'],
        'email'       => $user_row['email'],
        'phone'       => $user_row['telephone'] ?? '',
        'telephone'   => $user_row['telephone'] ?? '',
        'role'        => $user_row['role'],
        'avatar'      => !empty($user_row['avatar']) ? $user_row['avatar'] : '👤',
        'active'      => (bool)$user_row['actif'],
        'logged_at'   => date('Y-m-d H:i:s')
    ];

    // Mise à jour de dernière connexion en base
    try {
        $pdo = Database::getPdo();
        $stmt = $pdo->prepare('UPDATE utilisateur SET derniere_connexion = NOW() WHERE id = ?');
        $stmt->execute([$user_row['id']]);
    } catch (Exception $e) {}

    return $_SESSION['dm_user'];
}

/**
 * Déconnecte l'utilisateur et détruit la session
 */
function logout_user() {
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

/**
 * Protection CSRF
 */
function generate_csrf_token() {
    if (empty($_SESSION['dm_csrf_token'])) {
        $_SESSION['dm_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['dm_csrf_token'];
}

function verify_csrf_token($token) {
    if (empty($_SESSION['dm_csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['dm_csrf_token'], $token);
}
