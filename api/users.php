<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function users_reply(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') users_reply(['success' => false, 'message' => 'Méthode non autorisée.'], 405);
$currentUser = dm_current_user();
if (!$currentUser || $currentUser['role'] !== 'gerant') users_reply(['success' => false, 'message' => 'Accès réservé au gérant.'], 403);
$data = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($data) || ($data['action'] ?? '') !== 'save') users_reply(['success' => false, 'message' => 'Requête invalide.'], 400);

$user = $data['user'] ?? [];
if (!is_array($user)) users_reply(['success' => false, 'message' => 'Utilisateur invalide.'], 400);
$code = trim((string) ($user['id'] ?? ''));
$name = trim((string) ($user['name'] ?? ''));
$email = trim((string) ($user['email'] ?? ''));
$phone = trim((string) ($user['phone'] ?? ''));
$role = (string) ($user['role'] ?? '');
$avatar = (string) ($user['avatar'] ?? '👤');
$active = !empty($user['active']) ? 1 : 0;
$password = (string) ($data['password'] ?? '');

if (!preg_match('/^[a-zA-Z0-9_-]{3,20}$/', $code) || $name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)
    || !in_array($role, ['gerant', 'serveur', 'cuisinier', 'caissier'], true)) {
    users_reply(['success' => false, 'message' => 'Vérifiez le nom, l’adresse e-mail et le rôle.'], 400);
}

try {
    $pdo = db();
    $find = $pdo->prepare('SELECT `id` FROM `utilisateur` WHERE `code_utilisateur` = ? LIMIT 1');
    $find->execute([$code]);
    $existingId = (int) $find->fetchColumn();
    if ($existingId === (int) $currentUser['id'] && ($role !== 'gerant' || $active !== 1)) {
        users_reply(['success' => false, 'message' => 'Vous ne pouvez pas désactiver ou rétrograder votre propre compte.'], 400);
    }
    if ($existingId > 0) {
        $save = $pdo->prepare('UPDATE `utilisateur` SET `nom_complet` = ?, `email` = ?, `telephone` = ?, `role` = ?, `avatar` = ?, `actif` = ? WHERE `id` = ?');
        $save->execute([substr($name, 0, 100), substr($email, 0, 120), substr($phone, 0, 30) ?: null, $role, substr($avatar, 0, 10), $active, $existingId]);
        if ($password !== '') {
            if (strlen($password) < 8 || strlen($password) > 72) users_reply(['success' => false, 'message' => 'Le mot de passe temporaire doit contenir entre 8 et 72 octets.'], 400);
            $pdo->prepare('UPDATE `utilisateur` SET `mot_de_passe` = ? WHERE `id` = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $existingId]);
        }
    } else {
        if (strlen($password) < 8 || strlen($password) > 72) users_reply(['success' => false, 'message' => 'Définissez un mot de passe temporaire entre 8 et 72 octets.'], 400);
        $insert = $pdo->prepare('INSERT INTO `utilisateur` (`code_utilisateur`, `nom_complet`, `email`, `telephone`, `mot_de_passe`, `role`, `avatar`, `actif`) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $insert->execute([$code, substr($name, 0, 100), substr($email, 0, 120), substr($phone, 0, 30) ?: null, password_hash($password, PASSWORD_DEFAULT), $role, substr($avatar, 0, 10), $active]);
    }
    users_reply(['success' => true]);
} catch (Throwable $error) {
    error_log('DineManager users API: ' . $error->getMessage());
    users_reply(['success' => false, 'message' => 'Enregistrement impossible. Vérifiez que l’adresse e-mail n’est pas déjà utilisée.'], 400);
}
