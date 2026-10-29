<?php
/**
 * DINEMANAGER — API UTILISATEURS & GESTION D'ÉQUIPE
 * Rôles : gérant, serveur, cuisinier, caissier
 *
 *  GET                      liste du personnel                (gérant)
 *  GET  ?action=me          mon profil                        (connecté)
 *  POST ?action=save        créer / modifier un collaborateur (gérant)
 *  POST ?action=toggle_active  activer / désactiver           (gérant)
 *  POST ?action=resend_access  nouveau mot de passe par mail  (gérant)
 *  POST ?action=delete      supprimer un collaborateur (jamais un gérant) (gérant)
 *  POST ?action=update_profile modifier son propre profil     (connecté)
 */

// Toute erreur PHP fatale est renvoyée en JSON (au lieu d'une page HTML illisible par le JavaScript)
ob_start();
ini_set('display_errors', '0');
register_shutdown_function(function () {
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)) {
        while (ob_get_level() > 0) { ob_end_clean(); }
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode([
            'success' => false,
            'error'   => 'Erreur PHP : ' . $err['message'] . ' (' . basename($err['file']) . ':' . $err['line'] . ')',
        ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    }
});

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/response.php';
require_once __DIR__ . '/../includes/mailer.php';
require_once __DIR__ . '/../config/database.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

// Cette API répond toujours en JSON (y compris session expirée / accès refusé)
$_SERVER['HTTP_ACCEPT'] = 'application/json';

if ($action === 'update_profile' || $action === 'me') {
    $authUser = require_auth();
} else {
    $authUser = require_role('gerant');
}

try {
    $pdo = Database::getPdo();
} catch (Throwable $e) {
    json_error('Impossible de se connecter à la base de données.', 500);
}

$config = require __DIR__ . '/../config/config.php';
const DM_ROLES = ['gerant', 'serveur', 'cuisinier', 'caissier'];

/* ───────────────────────── Outils ───────────────────────── */

function dm_has_column(PDO $pdo, string $col): bool {
    try {
        return (bool)$pdo->query('SHOW COLUMNS FROM utilisateur LIKE ' . $pdo->quote($col))->fetch();
    } catch (Throwable $e) {
        return false;
    }
}

function dm_role_label(string $role): string {
    return ['gerant' => 'Gérant', 'serveur' => 'Serveur', 'cuisinier' => 'Cuisinier', 'caissier' => 'Caissier'][$role] ?? $role;
}

function dm_default_avatar(string $role): string {
    return ['gerant' => '👨‍💼', 'cuisinier' => '👨‍🍳', 'caissier' => '👩‍💼'][$role] ?? '🤵';
}

/** Mot de passe provisoire lisible (sans 0/O/1/l) */
function dm_temp_password(int $len = 10): string {
    $alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $out = '';
    for ($i = 0; $i < $len; $i++) {
        $out .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }
    return $out;
}

/** Transforme un nom en identifiant d'e-mail : minuscules, sans accents ni espaces/symboles */
function dm_slug(string $v): string {
    $v = mb_strtolower(trim($v));
    if (function_exists('transliterator_transliterate')) {
        $t = transliterator_transliterate('Any-Latin; Latin-ASCII', $v);
        if ($t !== false) $v = $t;
    } else {
        $v = strtr($v, ['à'=>'a','â'=>'a','ä'=>'a','á'=>'a','ã'=>'a','ç'=>'c','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','î'=>'i','ï'=>'i','í'=>'i','ô'=>'o','ö'=>'o','ó'=>'o','õ'=>'o','ù'=>'u','û'=>'u','ü'=>'u','ú'=>'u','ÿ'=>'y','ñ'=>'n','œ'=>'oe','æ'=>'ae']);
    }
    return preg_replace('/[^a-z0-9]/', '', $v);
}

/** Génère l'adresse professionnelle nomprenom@domaine (unique : ajoute 2, 3... en cas de doublon) */
function dm_generate_email(PDO $pdo, string $nom, string $prenom, array $config): string {
    $domain = mb_strtolower(trim((string)($config['staff_email_domain'] ?? '')));
    if ($domain === '') {
        json_error("Le domaine professionnel n'est pas configuré (staff_email_domain dans config.php).", 500);
    }
    $base = dm_slug($nom) . dm_slug($prenom);
    if ($base === '') {
        json_error('Le nom et le prénom doivent contenir des lettres.', 400);
    }
    $base = substr($base, 0, 60);
    $chk = $pdo->prepare('SELECT COUNT(*) FROM utilisateur WHERE email = ?');
    for ($i = 1; $i < 100; $i++) {
        $email = $base . ($i > 1 ? $i : '') . '@' . $domain;
        $chk->execute([$email]);
        if ((int)$chk->fetchColumn() === 0) return $email;
    }
    json_error("Impossible de générer une adresse e-mail unique.", 500);
}

/** Enregistre une photo envoyée en data-URL dans assets/img/users/ */
function dm_save_user_photo($photo): ?string {
    $photo = trim((string)$photo);
    if ($photo === '') return null;
    if (strpos($photo, 'data:image/') !== 0) {
        // chemin déjà enregistré : on le garde seulement s'il pointe vers notre dossier
        return preg_match('#^assets/img/users/[A-Za-z0-9_.-]+$#', $photo) ? $photo : null;
    }
    if (!preg_match('#^data:image/(jpeg|png|webp);base64,(.+)$#s', $photo, $m)) {
        json_error('Format de photo non supporté (JPG, PNG ou WEBP).', 400);
    }
    $bin = base64_decode($m[2], true);
    if ($bin === false || strlen($bin) > 2 * 1024 * 1024 || @getimagesizefromstring($bin) === false) {
        json_error('Photo invalide ou trop lourde (2 Mo maximum).', 400);
    }
    $dir = __DIR__ . '/../assets/img/users';
    if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
        json_error('Impossible de créer le dossier des photos.', 500);
    }
    $file = 'user_' . bin2hex(random_bytes(6)) . '.' . ($m[1] === 'jpeg' ? 'jpg' : $m[1]);
    if (@file_put_contents($dir . '/' . $file, $bin) === false) {
        json_error("Impossible d'enregistrer la photo (droits d'écriture sur assets/img/users).", 500);
    }
    return 'assets/img/users/' . $file;
}

function dm_login_url(array $config): string {
    $base = rtrim((string)($config['app_url'] ?? ''), '/');
    return $base !== '' ? $base . '/login.php' : '';
}

/** Avatar emoji valide, sinon avatar par défaut du rôle (corrige les emojis mal encodés en base) */
function dm_clean_avatar($avatar, string $role): string {
    $avatar = trim((string)$avatar);
    if ($avatar === '' || preg_match('/[\x{0020}-\x{024F}]/u', $avatar) || !preg_match('//u', $avatar)) {
        return dm_default_avatar($role);
    }
    return $avatar;
}

function dm_user_payload(array $u): array {
    return [
        'id'        => 'usr-' . $u['id'],
        'dbId'      => (int)$u['id'],
        'name'      => $u['nom_complet'],
        'firstName' => $u['prenom'] ?? '',
        'lastName'  => $u['nom'] ?? '',
        'email'     => $u['email'],
        'phone'     => $u['telephone'] ?? '',
        'role'      => $u['role'],
        'avatar'    => dm_clean_avatar($u['avatar'] ?? '', (string)$u['role']),
        'photo'     => $u['photo'] ?? null,
        'active'    => (bool)$u['actif'],
        'createdAt' => $u['date_creation'] ?? null,
        'lastLogin' => $u['derniere_connexion'] ?? null,
    ];
}

function dm_count_active_managers(PDO $pdo): int {
    return (int)$pdo->query("SELECT COUNT(*) FROM utilisateur WHERE role = 'gerant' AND actif = 1")->fetchColumn();
}

$hasPhone = dm_has_column($pdo, 'telephone');
$hasPhoto = dm_has_column($pdo, 'photo');
$phoneSel = $hasPhone ? 'telephone' : "'' AS telephone";
$photoSel = $hasPhoto ? 'photo' : 'NULL AS photo';
$cols = "id, nom_complet, prenom, nom, email, $phoneSel, role, avatar, $photoSel, actif, date_creation, derniere_connexion";

try {

/* ───────────────────────── 1. LISTE ───────────────────────── */
if ($method === 'GET' && empty($action)) {
    $rows = $pdo->query("SELECT $cols FROM utilisateur ORDER BY FIELD(role,'gerant','serveur','cuisinier','caissier'), id ASC")->fetchAll();
    json_success([
        'users'       => array_map('dm_user_payload', $rows),
        'emailDomain' => (string)($config['staff_email_domain'] ?? ''),
        'photoReady'  => $hasPhoto,
    ]);
}

/* ───────────────────────── 1b. MON PROFIL ───────────────────────── */
if ($action === 'me') {
    $st = $pdo->prepare("SELECT $cols FROM utilisateur WHERE id = ?");
    $st->execute([$authUser['id']]);
    $u = $st->fetch();
    if (!$u) json_error('Compte introuvable.', 404);
    json_success([
        'user'        => dm_user_payload($u),
        'emailDomain' => (string)($config['staff_email_domain'] ?? ''),
        'photoReady'  => $hasPhoto,
    ]);
}

/* ───────────────────────── 2. ACTIVER / DÉSACTIVER ───────────────────────── */
if ($action === 'toggle_active') {
    $input = get_json_input();
    $id = (int)str_replace('usr-', '', (string)($input['user_id'] ?? $input['id'] ?? ''));
    $st = $pdo->prepare('SELECT id, nom_complet, actif, role FROM utilisateur WHERE id = ?');
    $st->execute([$id]);
    $target = $st->fetch();
    if (!$target) json_error('Utilisateur introuvable.', 404);

    if ($target['role'] === 'gerant' && (int)$target['actif'] === 1 && dm_count_active_managers($pdo) <= 1) {
        json_error('Action impossible : il doit toujours rester au moins un compte Gérant actif.', 403);
    }
    if ((int)$target['id'] === (int)$authUser['id'] && (int)$target['actif'] === 1) {
        json_error('Vous ne pouvez pas désactiver votre propre compte.', 403);
    }

    $new = (int)$target['actif'] === 1 ? 0 : 1;
    $pdo->prepare('UPDATE utilisateur SET actif = ? WHERE id = ?')->execute([$new, $target['id']]);
    json_success(['dbId' => (int)$target['id'], 'active' => (bool)$new],
        "Le compte de {$target['nom_complet']} a été " . ($new ? 'réactivé' : 'désactivé') . '.');
}

/* ───────────────────────── 3. CRÉER / MODIFIER ───────────────────────── */
if ($action === 'save') {
    $input = get_json_input();
    $dbId  = (int)str_replace('usr-', '', (string)($input['id'] ?? $input['dbId'] ?? 0));
    $nom    = mb_substr(trim(preg_replace('/\s+/', ' ', (string)($input['lastName'] ?? ''))), 0, 80);
    $prenom = mb_substr(trim(preg_replace('/\s+/', ' ', (string)($input['firstName'] ?? ''))), 0, 80);
    $role  = trim((string)($input['role'] ?? ''));
    $phone = mb_substr(trim((string)($input['phone'] ?? '')), 0, 30);
    $phone = preg_match('/^\+?\d{0,3}\s*$/', $phone) ? '' : $phone;   // « +237 » seul = vide
    $active = array_key_exists('active', $input) ? (!empty($input['active']) ? 1 : 0) : 1;

    if ($nom === '' || $prenom === '' || !in_array($role, DM_ROLES, true)) {
        json_error('Nom, prénom et rôle obligatoires.', 400);
    }
    $name = $prenom . ' ' . $nom;

    $photoPath = $hasPhoto ? dm_save_user_photo($input['photo'] ?? '') : null;

    if ($dbId > 0) {
        $st = $pdo->prepare('SELECT role, actif FROM utilisateur WHERE id = ?');
        $st->execute([$dbId]);
        $old = $st->fetch();
        if (!$old) json_error('Utilisateur introuvable.', 404);

        // Protéger le dernier gérant actif (changement de rôle ou désactivation)
        if ($old['role'] === 'gerant' && (int)$old['actif'] === 1 && ($role !== 'gerant' || !$active)
            && dm_count_active_managers($pdo) <= 1) {
            json_error('Il doit toujours rester au moins un compte Gérant actif.', 403);
        }
        if ($dbId === (int)$authUser['id'] && !$active) {
            json_error('Vous ne pouvez pas désactiver votre propre compte.', 403);
        }

        // L'adresse e-mail (identifiant de connexion) n'est jamais modifiée ici
        $set = ['prenom = ?', 'nom = ?', 'role = ?', 'actif = ?'];
        $par = [$prenom, $nom, $role, $active];
        if ($hasPhone) { $set[] = 'telephone = ?'; $par[] = $phone; }
        if ($hasPhoto && $photoPath !== null) { $set[] = 'photo = ?'; $par[] = $photoPath; }
        $par[] = $dbId;
        $pdo->prepare('UPDATE utilisateur SET ' . implode(', ', $set) . ' WHERE id = ?')->execute($par);

        json_success(['id' => 'usr-' . $dbId, 'dbId' => $dbId], "Profil de {$name} mis à jour avec succès.");
    }

    // ── Création : e-mail professionnel généré + mot de passe provisoire ──
    $email = dm_generate_email($pdo, $nom, $prenom, $config);
    $temp  = dm_temp_password();
    $hash  = password_hash($temp, PASSWORD_BCRYPT);
    $cols2 = ['prenom', 'nom', 'email', 'mot_de_passe', 'role', 'avatar', 'actif'];
    $par   = [$prenom, $nom, $email, $hash, $role, dm_default_avatar($role), $active];
    if ($hasPhone) { $cols2[] = 'telephone'; $par[] = $phone; }
    if ($hasPhoto && $photoPath !== null) { $cols2[] = 'photo'; $par[] = $photoPath; }
    $pdo->prepare('INSERT INTO utilisateur (' . implode(', ', $cols2) . ') VALUES (' . implode(', ', array_fill(0, count($cols2), '?')) . ')')->execute($par);
    $newId = (int)$pdo->lastInsertId();

    // Tentative d'envoi (réussit seulement si la boîte e-mail existe côté hébergeur)
    $sent = dm_send_email(
        $email, $name, 'Vos accès DineManager',
        dm_build_credentials_email($name, $email, $temp, dm_role_label($role), dm_login_url($config))
    );

    // Le gérant reçoit toujours les accès à l'écran (affichés une seule fois)
    json_success([
        'id' => 'usr-' . $newId, 'dbId' => $newId, 'email' => $email,
        'emailSent' => $sent, 'tempPassword' => $temp,
        'emailError' => $sent ? '' : (string)($GLOBALS['dm_mail_last_error'] ?? ''),
    ], "Collaborateur {$name} ajouté : {$email}");
}

/* ───────────────────────── 3a. SUPPRIMER ───────────────────────── */
if ($action === 'delete') {
    $input = get_json_input();
    $id = (int)str_replace('usr-', '', (string)($input['id'] ?? ''));
    $st = $pdo->prepare('SELECT id, nom_complet, role FROM utilisateur WHERE id = ?');
    $st->execute([$id]);
    $target = $st->fetch();
    if (!$target) json_error('Utilisateur introuvable.', 404);

    // Règle métier : un profil gérant ne peut jamais être supprimé (y compris le sien)
    if ($target['role'] === 'gerant') {
        json_error('Un profil Gérant ne peut pas être supprimé.', 403);
    }
    if ((int)$target['id'] === (int)$authUser['id']) {
        json_error('Vous ne pouvez pas supprimer votre propre compte.', 403);
    }

    // Photo éventuelle à supprimer du disque
    $photoFile = null;
    if ($hasPhoto) {
        $ps = $pdo->prepare('SELECT photo FROM utilisateur WHERE id = ?');
        $ps->execute([$id]);
        $photoFile = $ps->fetchColumn();
    }

    try {
        $pdo->prepare('DELETE FROM utilisateur WHERE id = ?')->execute([$id]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            json_error("Suppression bloquée par l'historique des commandes/factures de ce collaborateur : exécutez database/migration_v4.sql (conservation de l'historique), ou désactivez son compte.", 409);
        }
        throw $e;
    }

    if ($photoFile && preg_match('#^assets/img/users/user_[a-f0-9]+\.(jpg|png|webp)$#', $photoFile)) {
        @unlink(__DIR__ . '/../' . $photoFile);
    }
    json_success([], "Le compte de {$target['nom_complet']} a été supprimé définitivement.");
}

/* ───────────────────────── 3b. RENVOYER LES ACCÈS ───────────────────────── */
if ($action === 'resend_access') {
    $input = get_json_input();
    $id = (int)str_replace('usr-', '', (string)($input['id'] ?? ''));
    $st = $pdo->prepare('SELECT id, nom_complet, email, role, actif FROM utilisateur WHERE id = ?');
    $st->execute([$id]);
    $u = $st->fetch();
    if (!$u) json_error('Utilisateur introuvable.', 404);
    if ((int)$u['actif'] !== 1) json_error('Ce compte est désactivé.', 403);

    $temp = dm_temp_password();
    $pdo->prepare('UPDATE utilisateur SET mot_de_passe = ?, tentatives_echec = 0, bloque_jusqu_a = NULL WHERE id = ?')
        ->execute([password_hash($temp, PASSWORD_BCRYPT), $u['id']]);

    $sent = dm_send_email(
        $u['email'], $u['nom_complet'], 'Vos nouveaux accès DineManager',
        dm_build_credentials_email($u['nom_complet'], $u['email'], $temp, dm_role_label($u['role']), dm_login_url($config))
    );
    $payload = ['emailSent' => $sent];
    if (!$sent) {
        $payload['tempPassword'] = $temp;
        $payload['emailError'] = (string)($GLOBALS['dm_mail_last_error'] ?? '');
    }
    json_success($payload, $sent
        ? "Nouveau mot de passe envoyé à {$u['email']}."
        : "Mot de passe réinitialisé, mais l'e-mail n'a pas pu être envoyé.");
}

/* ───────────────────────── 4. MON PROFIL ───────────────────────── */
if ($action === 'update_profile') {
    $input = get_json_input();
    $name  = trim(preg_replace('/\s+/', ' ', (string)($input['name'] ?? '')));
    $phone = mb_substr(trim((string)($input['phone'] ?? '')), 0, 30);
    $currentPassword = (string)($input['current_password'] ?? '');
    $newPassword     = (string)($input['new_password'] ?? '');

    if ($name === '') json_error('Le nom est obligatoire.', 400);

    $st = $pdo->prepare('SELECT mot_de_passe FROM utilisateur WHERE id = ?');
    $st->execute([$authUser['id']]);
    $hashNow = $st->fetchColumn();
    if ($hashNow === false) json_error('Compte introuvable.', 404);

    if ($newPassword !== '') {
        if (!password_verify($currentPassword, $hashNow)) {
            json_error('Mot de passe actuel incorrect.', 400);
        }
        if (strlen($newPassword) < 8 || !preg_match('/[A-Za-z]/', $newPassword) || !preg_match('/\d/', $newPassword)) {
            json_error('Le nouveau mot de passe doit contenir au moins 8 caractères, avec des lettres et des chiffres.', 400);
        }
    }

    $parts  = preg_split('/\s+/', $name, 2);
    $prenom = mb_substr($parts[0], 0, 80);
    $nom    = mb_substr($parts[1] ?? $parts[0], 0, 80);

    // L'e-mail professionnel (identifiant) n'est pas modifiable par l'utilisateur
    $set = ['prenom = ?', 'nom = ?'];
    $par = [$prenom, $nom];
    if ($hasPhone) { $set[] = 'telephone = ?'; $par[] = $phone; }
    if ($hasPhoto) {
        $photoPath = dm_save_user_photo($input['photo'] ?? '');
        if ($photoPath !== null) { $set[] = 'photo = ?'; $par[] = $photoPath; }
    }
    if ($newPassword !== '') { $set[] = 'mot_de_passe = ?'; $par[] = password_hash($newPassword, PASSWORD_BCRYPT); }
    $par[] = $authUser['id'];
    $pdo->prepare('UPDATE utilisateur SET ' . implode(', ', $set) . ' WHERE id = ?')->execute($par);

    $_SESSION['dm_user']['nom_complet'] = $_SESSION['dm_user']['name'] = $prenom . ' ' . $nom;
    $_SESSION['dm_user']['telephone'] = $_SESSION['dm_user']['phone'] = $phone;

    json_success([], 'Votre profil a été mis à jour.');
}

json_error('Action non reconnue.', 404);

} catch (PDOException $e) {
    error_log('[users.php] ' . $e->getMessage());
    $detail = ($config['app_env'] ?? '') === 'development' ? ' (' . $e->getMessage() . ')' : '';
    json_error('Erreur base de données.' . $detail, 500);
}
