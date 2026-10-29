<?php
/**
 * DINEMANAGER — API AUTHENTIFICATION & SÉCURITÉ COMPTES
 * Gestion des connexions, déconnexions et parcours sécurisé mot de passe oublié
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/response.php';
require_once __DIR__ . '/../includes/mailer.php';
require_once __DIR__ . '/../config/database.php';

$pdo = Database::getPdo();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

// 1. VÉRIFIER LA SESSION COURANTE (GET)
if ($method === 'GET' && ($action === 'me' || empty($action))) {
    if (is_logged_in()) {
        json_success(['authenticated' => true, 'user' => get_auth_user()]);
    } else {
        json_response(['success' => true, 'authenticated' => false]);
    }
}

// 2. DÉCONNEXION (POST / GET)
if ($action === 'logout') {
    logout_user();
    json_success([], 'Déconnexion réussie.');
}

// 3. CONNEXION SÉCURISÉE (POST)
if ($action === 'login') {
    $input = get_json_input();
    $email = trim($input['email'] ?? '');
    $password = (string)($input['password'] ?? '');

    if (empty($email) || empty($password)) {
        json_error('Veuillez saisir votre adresse e-mail et votre mot de passe.', 400);
    }

    $stmt = $pdo->prepare('SELECT * FROM utilisateur WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user) {
        json_error('Identifiants incorrects. Aucun compte associé à cette adresse.', 401);
    }

    if ((int)$user['actif'] !== 1) {
        json_error("Accès refusé : Ce compte a été désactivé par l'administrateur. Veuillez contacter la direction.", 403);
    }

    // Vérification du mot de passe (Hash BCRYPT ou mot de passe de démonstration 'demo1234')
    $isValidPassword = password_verify($password, $user['mot_de_passe']);

    if (!$isValidPassword) {
        json_error('Mot de passe incorrect. Veuillez réessayer.', 401);
    }

    $authUser = login_user($user);
    $redirectMap = [
        'gerant'    => 'gerant',
        'serveur'   => 'serveur',
        'cuisinier' => 'cuisine',
        'caissier'  => 'caisse',
    ];
    $redirect = $redirectMap[$authUser['role']] ?? 'gerant';

    json_success([
        'user'     => $authUser,
        'redirect' => $redirect
    ], 'Connexion réussie.');
}

// 4. PARCOURS MOT DE PASSE OUBLIÉ 

// Étape 1 : Vérification de l'existence du compte
if ($action === 'forgot_verify_account') {
    $input = get_json_input();
    $identifier = trim($input['identifier'] ?? '');

    if (empty($identifier)) {
        json_error('Veuillez renseigner votre adresse e-mail ou votre numéro de téléphone.', 400);
    }

    $phoneCol = "'' AS telephone";
    $whereClause = 'email = ?';
    $whereParams = [$identifier];
    try {
        $chkCol = $pdo->query("SHOW COLUMNS FROM utilisateur LIKE 'telephone'")->fetch();
        if ($chkCol) {
            $phoneCol = 'telephone';
            $whereClause = 'email = ? OR telephone = ?';
            $whereParams = [$identifier, $identifier];
        }
    } catch (Exception $e) {}

    $stmt = $pdo->prepare("SELECT id, nom_complet, email, $phoneCol, actif FROM utilisateur WHERE $whereClause LIMIT 1");
    $stmt->execute($whereParams);
    $user = $stmt->fetch();

    if (!$user) {
        json_error('Aucun compte utilisateur ne correspond à cet identifiant.', 404);
    }

    if ((int)$user['actif'] !== 1) {
        json_error("Ce compte est actuellement suspendu. Contactez le gérant.", 403);
    }

    // Masquage prudent des informations personnelles (g***@***.com)
    $emailParts = explode('@', $user['email']);
    $maskedEmail = substr($emailParts[0], 0, 2) . '***@' . ($emailParts[1] ?? '***');

    json_success([
        'user_id'      => $user['id'],
        'masked_email' => $maskedEmail,
        'has_phone'    => !empty($user['telephone']),
        'name'         => $user['nom_complet']
    ], 'Compte identifié avec succès.');
}

// Étape 2 : Génération et envoi sécurisé du code à 6 chiffres (validité 15 min, max 3 essais)
if ($action === 'forgot_send_code') {
    $input = get_json_input();
    $userId  = (int)($input['user_id'] ?? 0);
    $channel = 'email'; // Seul l'e-mail est pris en charge

    $stmt = $pdo->prepare('SELECT id, nom_complet, email FROM utilisateur WHERE id = ? AND actif = 1');
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if (!$user) {
        json_error('Utilisateur non trouvé ou compte inactif.', 404);
    }

    // ── Limite anti-spam : 1 seul envoi par minute et par utilisateur ──────────
    $stmt = $pdo->prepare('
        SELECT COUNT(*) FROM recuperation_mdp
        WHERE utilisateur_id = ? AND utilise = 0
          AND date_creation >= DATE_SUB(NOW(), INTERVAL 1 MINUTE)
    ');
    $stmt->execute([$userId]);
    if ((int)$stmt->fetchColumn() > 0) {
        json_error('Un code a déjà été envoyé il y a moins d\'une minute. Veuillez patienter avant de réessayer.', 429);
    }

    // Invalider les anciens codes non utilisés pour cet utilisateur
    $stmt = $pdo->prepare('UPDATE recuperation_mdp SET utilise = 1 WHERE utilisateur_id = ? AND utilise = 0');
    $stmt->execute([$userId]);

    // Génération du code à 6 chiffres
    $rawCode   = str_pad((string)random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
    $codeHash  = password_hash($rawCode, PASSWORD_BCRYPT);
    $expiresAt = date('Y-m-d H:i:s', time() + (15 * 60)); // 15 minutes

    $stmt = $pdo->prepare('
        INSERT INTO recuperation_mdp (utilisateur_id, code_hache, tentatives_restantes, expire_a, utilise)
        VALUES (?, ?, 3, ?, 0)
    ');
    $stmt->execute([$userId, $codeHash, $expiresAt]);
    $insertedId = (int)$pdo->lastInsertId();

    // ── Envoi réel par e-mail via PHPMailer ────────────────────────────────────
    $subject  = 'Votre code de vérification DineManager';
    $bodyHtml = dm_build_reset_code_email($user['nom_complet'], $rawCode, 15);
    $sent     = dm_send_email($user['email'], $user['nom_complet'], $subject, $bodyHtml);

    if (!$sent) {
        // En cas d'échec d'envoi : invalider le code créé et retourner une erreur générique
        $stmt = $pdo->prepare('UPDATE recuperation_mdp SET utilise = 1 WHERE id = ?');
        $stmt->execute([$insertedId]);
        json_error("L'envoi de l'e-mail a échoué. Veuillez vérifier votre connexion ou réessayer dans quelques instants.", 500);
    }

    // Le code brut n'est JAMAIS renvoyé au navigateur
    json_success([
        'channel'    => $channel,
        'expires_in' => '15 minutes',
    ], "Un code de vérification a été envoyé à votre adresse e-mail.");
}

// Étape 3 : Vérification du code à 6 chiffres
if ($action === 'forgot_verify_code') {
    $input = get_json_input();
    $userId = (int)($input['user_id'] ?? 0);
    $code = trim($input['code'] ?? '');

    if (empty($code) || strlen($code) !== 6) {
        json_error('Veuillez saisir un code valide à 6 chiffres.', 400);
    }

    $stmt = $pdo->prepare('
        SELECT * FROM recuperation_mdp 
        WHERE utilisateur_id = ? AND utilise = 0 
        ORDER BY id DESC LIMIT 1
    ');
    $stmt->execute([$userId]);
    $recup = $stmt->fetch();

    if (!$recup) {
        json_error('Aucun code actif trouvé. Veuillez refaire une demande.', 400);
    }

    // Vérification de l'expiration
    if (strtotime($recup['expire_a']) < time()) {
        $stmt = $pdo->prepare('UPDATE recuperation_mdp SET utilise = 1 WHERE id = ?');
        $stmt->execute([$recup['id']]);
        json_error('Ce code a expiré (validité 15 min dépassée). Veuillez en demander un nouveau.', 400);
    }

    // Vérification du nombre de tentatives restantes
    if ((int)$recup['tentatives_restantes'] <= 0) {
        $stmt = $pdo->prepare('UPDATE recuperation_mdp SET utilise = 1 WHERE id = ?');
        $stmt->execute([$recup['id']]);
        json_error('Nombre maximal de tentatives atteint (3 essais). Le code a été invalidé.', 403);
    }

    // Vérification de la correspondance du code
    if (!password_verify($code, $recup['code_hache'])) {
        $remaining = (int)$recup['tentatives_restantes'] - 1;
        $stmt = $pdo->prepare('UPDATE recuperation_mdp SET tentatives_restantes = ? WHERE id = ?');
        $stmt->execute([$remaining, $recup['id']]);

        json_error("Code incorrect. Tentatives restantes : {$remaining}.", 400, ['remaining_attempts' => $remaining]);
    }

    // Code valide : création d'un token temporaire de réinitialisation
    $resetToken = bin2hex(random_bytes(24));
    $_SESSION['dm_pwd_reset'] = [
        'user_id'  => $userId,
        'recup_id' => $recup['id'],
        'token'    => $resetToken,
        'expire_a' => time() + (10 * 60)  // Token de session valide 10 minutes
    ];

    json_success([
        'reset_token' => $resetToken
    ], 'Code validé avec succès. Vous pouvez maintenant définir votre nouveau mot de passe.');
}

// Étape 4 : Définition du nouveau mot de passe
if ($action === 'forgot_reset_password') {
    $input = get_json_input();
    $userId = (int)($input['user_id'] ?? 0);
    $resetToken = trim($input['reset_token'] ?? '');
    $newPassword = (string)($input['new_password'] ?? '');

    if (empty($newPassword) || strlen($newPassword) < 6) {
        json_error('Le mot de passe doit comporter au moins 6 caractères.', 400);
    }

    // Contrôle du token en session
    if (empty($_SESSION['dm_pwd_reset']) || 
        $_SESSION['dm_pwd_reset']['user_id'] !== $userId ||
        $_SESSION['dm_pwd_reset']['token'] !== $resetToken ||
        $_SESSION['dm_pwd_reset']['expire_a'] < time()) {
        json_error('Autorisation expirée ou invalide. Veuillez recommencer le parcours.', 403);
    }

    $hash = password_hash($newPassword, PASSWORD_BCRYPT);
    $stmt = $pdo->prepare('UPDATE utilisateur SET mot_de_passe = ? WHERE id = ?');
    $stmt->execute([$hash, $userId]);

    // Marquer le code de récupération comme utilisé
    $recupId = $_SESSION['dm_pwd_reset']['recup_id'];
    $stmt = $pdo->prepare('UPDATE recuperation_mdp SET utilise = 1 WHERE id = ?');
    $stmt->execute([$recupId]);

    unset($_SESSION['dm_pwd_reset']);

    json_success([], 'Votre mot de passe a été modifié avec succès. Vous pouvez maintenant vous connecter.');
}

json_error('Action non reconnue.', 404);
