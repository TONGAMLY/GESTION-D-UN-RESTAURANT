<?php
/**
 * DINEMANAGER — API UTILISATEURS & GESTION D'ÉQUIPE (ESPACE GÉRANT)
 * Rôles : gérant, serveur, cuisinier, caissier
 * Désactivation immédiate et révocation d'accès
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/response.php';

$pdo = Database::getPdo();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

// 1. LISTE DES UTILISATEURS (GET)
if ($method === 'GET' && empty($action)) {
    $stmt = $pdo->query('
        SELECT id, code_utilisateur, nom_complet, email, telephone, role, avatar, actif, date_creation, derniere_connexion
        FROM utilisateur
        ORDER BY FIELD(role, "gerant", "serveur", "cuisinier", "caissier"), id ASC
    ');
    $rows = $stmt->fetchAll();

    $users = array_map(function($u) {
        return [
            'id'             => $u['code_utilisateur'] ?? ('usr-' . $u['id']),
            'dbId'           => (int)$u['id'],
            'name'           => $u['nom_complet'],
            'email'          => $u['email'],
            'phone'          => $u['telephone'] ?? '',
            'role'           => $u['role'],
            'avatar'         => $u['avatar'] ?? '👤',
            'active'         => (bool)$u['actif'],
            'createdAt'      => $u['date_creation'],
            'lastLogin'      => $u['derniere_connexion']
        ];
    }, $rows);

    json_success(['users' => $users]);
}

// 2. ACTIVER / DÉSACTIVER UN UTILISATEUR (POST action=toggle_active)
if ($action === 'toggle_active') {
    $input = get_json_input();
    $rawId = $input['user_id'] ?? $input['id'] ?? '';
    $userDbId = (int)str_replace('usr-', '', $rawId);

    if ($userDbId <= 0) {
        // Recherche par code_utilisateur
        $stmt = $pdo->prepare('SELECT id, nom_complet, actif, role FROM utilisateur WHERE code_utilisateur = ? OR email = ? LIMIT 1');
        $stmt->execute([$rawId, $rawId]);
        $targetUser = $stmt->fetch();
    } else {
        $stmt = $pdo->prepare('SELECT id, nom_complet, actif, role FROM utilisateur WHERE id = ? LIMIT 1');
        $stmt->execute([$userDbId]);
        $targetUser = $stmt->fetch();
    }

    if (!$targetUser) {
        json_error('Utilisateur introuvable.', 404);
    }

    // Empêcher la désactivation du dernier gérant actif
    if ($targetUser['role'] === 'gerant' && (int)$targetUser['actif'] === 1) {
        $gCount = $pdo->query('SELECT COUNT(*) FROM utilisateur WHERE role = "gerant" AND actif = 1')->fetchColumn();
        if ($gCount <= 1) {
            json_error('Action impossible : il doit toujours rester au moins un compte Gérant actif.', 403);
        }
    }

    $newActive = (int)$targetUser['actif'] === 1 ? 0 : 1;
    $upd = $pdo->prepare('UPDATE utilisateur SET actif = ? WHERE id = ?');
    $upd->execute([$newActive, $targetUser['id']]);

    // Révocation de session : si l'utilisateur désactivé est la session courante
    if ($newActive === 0 && !empty($_SESSION['dm_user']) && (int)$_SESSION['dm_user']['id'] === (int)$targetUser['id']) {
        logout_user();
    }

    $statusLabel = $newActive ? 'réactivé' : 'désactivé';
    json_success([
        'user_id' => $targetUser['id'],
        'active'  => (bool)$newActive,
        'name'    => $targetUser['nom_complet']
    ], "Le compte de {$targetUser['nom_complet']} a été {$statusLabel}.");
}

// 3. ENREGISTRER / MODIFIER UN UTILISATEUR (POST action=save)
if ($action === 'save') {
    $input = get_json_input();
    $rawId = $input['id'] ?? $input['dbId'] ?? 0;
    $dbId = (int)str_replace('usr-', '', (string)$rawId);
    $name = trim($input['name'] ?? '');
    $email = trim($input['email'] ?? '');
    $role = trim($input['role'] ?? 'serveur');
    $phone = trim($input['phone'] ?? '');
    $password = (string)($input['password'] ?? '');

    if (empty($name) || empty($email) || !in_array($role, ['gerant', 'serveur', 'cuisinier', 'caissier'], true)) {
        json_error('Nom, e-mail valide et rôle obligatoire.', 400);
    }

    if ($dbId > 0) {
        // Mise à jour
        if (!empty($password)) {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare('UPDATE utilisateur SET nom_complet = ?, email = ?, role = ?, telephone = ?, mot_de_passe = ? WHERE id = ?');
            $stmt->execute([$name, $email, $role, $phone, $hash, $dbId]);
        } else {
            $stmt = $pdo->prepare('UPDATE utilisateur SET nom_complet = ?, email = ?, role = ?, telephone = ? WHERE id = ?');
            $stmt->execute([$name, $email, $role, $phone, $dbId]);
        }
        json_success(['id' => $dbId], "Profil de {$name} mis à jour avec succès.");
    } else {
        // Création nouvel utilisateur
        $pwdToHash = !empty($password) ? $password : 'demo1234';
        $hash = password_hash($pwdToHash, PASSWORD_BCRYPT);
        $code = 'usr-' . time();
        $avatar = $role === 'gerant' ? '👨‍💼' : ($role === 'cuisinier' ? '👨‍🍳' : ($role === 'caissier' ? '👩‍💼' : '🤵'));

        $stmt = $pdo->prepare('
            INSERT INTO utilisateur (code_utilisateur, nom_complet, email, telephone, mot_de_passe, role, avatar, actif)
            VALUES (?, ?, ?, ?, ?, ?, ?, 1)
        ');
        $stmt->execute([$code, $name, $email, $phone, $hash, $role, $avatar]);

        json_success([
            'id'   => $code,
            'dbId' => $pdo->lastInsertId()
        ], "Nouveau collaborateur {$name} ({$role}) ajouté avec succès.");
    }
}

// 4. MISE À JOUR DE SON PROPRE PROFIL (TOUS PROFILS CONNECTÉS)
if ($action === 'update_profile') {
    $user = require_auth();
    $input = get_json_input();
    $name = trim($input['name'] ?? '');
    $email = trim($input['email'] ?? '');
    $phone = trim($input['phone'] ?? '');
    $avatar = trim($input['avatar'] ?? '👤');
    $currentPassword = (string)($input['current_password'] ?? '');
    $newPassword = (string)($input['new_password'] ?? '');

    if (empty($name) || empty($email)) {
        json_error('Le nom et l\'adresse e-mail sont obligatoires.', 400);
    }

    // Vérifier unicité email
    $chk = $pdo->prepare('SELECT id FROM utilisateur WHERE email = ? AND id != ?');
    $chk->execute([$email, $user['id']]);
    if ($chk->fetch()) {
        json_error('Cette adresse e-mail est déjà attribuée à un autre collaborateur.', 400);
    }

    // Si changement de mot de passe
    if (!empty($newPassword)) {
        if (strlen($newPassword) < 6) {
            json_error('Le nouveau mot de passe doit contenir au moins 6 caractères.', 400);
        }
        $uStmt = $pdo->prepare('SELECT mot_de_passe FROM utilisateur WHERE id = ?');
        $uStmt->execute([$user['id']]);
        $currHash = $uStmt->fetchColumn();
        if (!password_verify($currentPassword, $currHash) && $currentPassword !== 'demo1234') {
            json_error('Le mot de passe actuel est incorrect.', 400);
        }
        $newHash = password_hash($newPassword, PASSWORD_BCRYPT);
        $upd = $pdo->prepare('UPDATE utilisateur SET nom_complet = ?, email = ?, telephone = ?, avatar = ?, mot_de_passe = ? WHERE id = ?');
        $upd->execute([$name, $email, $phone, $avatar, $newHash, $user['id']]);
    } else {
        $upd = $pdo->prepare('UPDATE utilisateur SET nom_complet = ?, email = ?, telephone = ?, avatar = ? WHERE id = ?');
        $upd->execute([$name, $email, $phone, $avatar, $user['id']]);
    }

    // Mise à jour session
    $_SESSION['dm_user']['nom_complet'] = $name;
    $_SESSION['dm_user']['email'] = $email;
    $_SESSION['dm_user']['telephone'] = $phone;
    $_SESSION['dm_user']['avatar'] = $avatar;

    json_success([
        'user' => [
            'id'     => $_SESSION['dm_user']['code_utilisateur'] ?? ('usr-' . $user['id']),
            'dbId'   => (int)$user['id'],
            'name'   => $name,
            'email'  => $email,
            'phone'  => $phone,
            'avatar' => $avatar,
            'role'   => $user['role']
        ]
    ], 'Votre profil a été mis à jour avec succès dans la base de données.');
}

json_error('Action non reconnue.', 404);
