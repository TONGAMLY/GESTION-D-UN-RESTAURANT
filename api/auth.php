<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function auth_reply(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    auth_reply(['success' => false, 'message' => 'Méthode non autorisée.'], 405);
}

$data = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($data)) {
    auth_reply(['success' => false, 'message' => 'Requête invalide.'], 400);
}

try {
    $pdo = db();
    $action = (string) ($data['action'] ?? '');

    if ($action === 'login') {
        $email = trim((string) ($data['email'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        $query = $pdo->prepare('SELECT `id`, `code_utilisateur`, `nom_complet`, `email`, `telephone`, `mot_de_passe`, `role`, `avatar`, `actif` FROM `utilisateur` WHERE `email` = ? LIMIT 1');
        $query->execute([$email]);
        $user = $query->fetch();
        if (!$user || !(bool) $user['actif'] || !password_verify($password, (string) $user['mot_de_passe'])) {
            auth_reply(['success' => false, 'message' => 'Adresse e-mail ou mot de passe incorrect.'], 401);
        }

        session_regenerate_id(true);
        $_SESSION['dm_user'] = [
            'id' => (int) $user['id'],
            'code' => $user['code_utilisateur'],
            'name' => $user['nom_complet'],
            'email' => $user['email'],
            'phone' => $user['telephone'],
            'role' => $user['role'],
            'avatar' => $user['avatar'],
        ];
        unset($_SESSION['dm_reset_user_id'], $_SESSION['dm_reset_until']);
        $lastLogin = $pdo->prepare('UPDATE `utilisateur` SET `derniere_connexion` = NOW() WHERE `id` = ?');
        $lastLogin->execute([(int) $user['id']]);
        auth_reply(['success' => true, 'user' => $_SESSION['dm_user']]);
    }

    if ($action === 'logout') {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', $params['secure'], $params['httponly']);
        }
        session_destroy();
        auth_reply(['success' => true]);
    }

    if ($action === 'request_reset') {
        $identifier = trim((string) ($data['identifier'] ?? ''));
        $findUser = $pdo->prepare('SELECT `id`, `email`, `actif` FROM `utilisateur` WHERE `email` = ? OR `telephone` = ? LIMIT 1');
        $findUser->execute([$identifier, $identifier]);
        $user = $findUser->fetch();
        if (!$user || !(bool) $user['actif']) {
            auth_reply(['success' => true, 'message' => 'Si le compte existe, un code sera envoyé à son adresse e-mail.']);
        }

        $code = (string) random_int(100000, 999999);
        $from = getenv('DINEMANAGER_MAIL_FROM') ?: 'no-reply@localhost';
        $headers = "From: DineManager <{$from}>\r\nContent-Type: text/plain; charset=UTF-8";
        $sent = @mail($user['email'], 'Code de réinitialisation DineManager', "Votre code est {$code}. Il expire dans 10 minutes.", $headers);
        if (!$sent) {
            error_log('DineManager: mail() non configuré pour la récupération de mot de passe.');
            auth_reply(['success' => false, 'message' => 'L’envoi d’e-mail n’est pas configuré dans XAMPP. Contactez le gérant pour réinitialiser ce compte.'], 503);
        }

        $pdo->prepare('UPDATE `recuperation_mdp` SET `utilise` = 1 WHERE `utilisateur_id` = ? AND `utilise` = 0')->execute([(int) $user['id']]);
        $insert = $pdo->prepare('INSERT INTO `recuperation_mdp` (`utilisateur_id`, `code_hache`, `tentatives_restantes`, `expire_a`, `utilise`) VALUES (?, ?, 3, DATE_ADD(NOW(), INTERVAL 10 MINUTE), 0)');
        $insert->execute([(int) $user['id'], password_hash($code, PASSWORD_DEFAULT)]);
        auth_reply(['success' => true, 'message' => 'Un code temporaire a été envoyé à l’adresse e-mail du compte.']);
    }

    if ($action === 'verify_reset') {
        $identifier = trim((string) ($data['identifier'] ?? ''));
        $code = trim((string) ($data['code'] ?? ''));
        $findUser = $pdo->prepare('SELECT `id` FROM `utilisateur` WHERE (`email` = ? OR `telephone` = ?) AND `actif` = 1 LIMIT 1');
        $findUser->execute([$identifier, $identifier]);
        $userId = (int) $findUser->fetchColumn();
        $findReset = $pdo->prepare('SELECT `id`, `code_hache`, `tentatives_restantes` FROM `recuperation_mdp` WHERE `utilisateur_id` = ? AND `utilise` = 0 AND `expire_a` > NOW() ORDER BY `id` DESC LIMIT 1');
        $findReset->execute([$userId]);
        $reset = $findReset->fetch();
        if (!$reset || (int) $reset['tentatives_restantes'] < 1) {
            auth_reply(['success' => false, 'message' => 'Code invalide ou expiré. Redemandez un nouveau code.'], 400);
        }
        if (!password_verify($code, $reset['code_hache'])) {
            $pdo->prepare('UPDATE `recuperation_mdp` SET `tentatives_restantes` = GREATEST(`tentatives_restantes` - 1, 0) WHERE `id` = ?')->execute([(int) $reset['id']]);
            auth_reply(['success' => false, 'message' => 'Code incorrect.'], 400);
        }
        $_SESSION['dm_reset_user_id'] = $userId;
        $_SESSION['dm_reset_until'] = time() + 600;
        auth_reply(['success' => true]);
    }

    if ($action === 'reset_password') {
        $userId = (int) ($_SESSION['dm_reset_user_id'] ?? 0);
        $verifiedUntil = (int) ($_SESSION['dm_reset_until'] ?? 0);
        $password = (string) ($data['password'] ?? '');
        if ($userId < 1 || $verifiedUntil < time()) {
            unset($_SESSION['dm_reset_user_id'], $_SESSION['dm_reset_until']);
            auth_reply(['success' => false, 'message' => 'La vérification a expiré. Recommencez la récupération.'], 401);
        }
        if (strlen($password) < 8 || strlen($password) > 72) {
            auth_reply(['success' => false, 'message' => 'Le mot de passe doit contenir entre 8 et 72 octets.'], 400);
        }
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE `utilisateur` SET `mot_de_passe` = ? WHERE `id` = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $userId]);
        $pdo->prepare('UPDATE `recuperation_mdp` SET `utilise` = 1 WHERE `utilisateur_id` = ? AND `utilise` = 0')->execute([$userId]);
        $pdo->commit();
        unset($_SESSION['dm_reset_user_id'], $_SESSION['dm_reset_until']);
        auth_reply(['success' => true]);
    }

    auth_reply(['success' => false, 'message' => 'Action inconnue.'], 400);
} catch (Throwable $error) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
    error_log('DineManager auth API: ' . $error->getMessage());
    auth_reply(['success' => false, 'message' => 'Le service d’authentification est indisponible.'], 500);
}
