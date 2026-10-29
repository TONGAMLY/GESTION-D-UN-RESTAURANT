<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Database;
use App\Core\Middleware\AuthMiddleware;
use App\Core\Middleware\RoleMiddleware;
use App\Models\User;
use App\Services\MailService;
use PDOException;
use Exception;

/**
 * DINEMANAGER — CONTRÔLEUR UTILISATEURS & GESTION D'ÉQUIPE
 */
class UserController extends Controller
{
    /**
     * Écran d'administration de l'équipe (Gérant)
     */
    public function manage(Request $request): void
    {
        $this->view('users/index', [], null);
    }

    /**
     * Écran de gestion du profil personnel (Tous collaborateurs connectés)
     */
    public function profile(Request $request): void
    {
        $this->view('profile/index', [], null);
    }

    /**
     * Gestionnaire unifié de l'API Utilisateurs
     */
    public function handleApi(Request $request): void
    {
        $method = $request->method();
        $action = $request->query('action', $request->post('action', ''));
        $input = $request->input();
        if (empty($action) && isset($input['action'])) {
            $action = $input['action'];
        }

        // Contrôle d'accès : 'update_profile' et 'me' pour tout utilisateur connecté ; le reste réservé au Gérant
        if ($action === 'update_profile' || $action === 'me') {
            $authUser = AuthMiddleware::handle($request);
        } else {
            $authUser = RoleMiddleware::handle($request, 'gerant');
        }

        $configPath = dirname(__DIR__, 2) . '/config/config.php';
        $config = require $configPath;
        $pdo = Database::getPdo();

        $hasPhone = User::hasPhoneColumn();
        $hasPhoto = User::hasPhotoColumn();
        $phoneSel = $hasPhone ? 'telephone' : "'' AS telephone";
        $photoSel = $hasPhoto ? 'photo' : 'NULL AS photo';
        $cols = "id, nom_complet, prenom, nom, email, $phoneSel, role, avatar, $photoSel, actif, date_creation, derniere_connexion";

        try {
            // 1. LISTE DU PERSONNEL (GET)
            if ($method === 'GET' && empty($action)) {
                $rows = $pdo->query("SELECT $cols FROM utilisateur ORDER BY FIELD(role,'gerant','serveur','cuisinier','caissier'), id ASC")->fetchAll();
                $this->success([
                    'users'       => array_map([User::class, 'formatPayload'], $rows),
                    'emailDomain' => (string)($config['staff_email_domain'] ?? ''),
                    'photoReady'  => $hasPhoto,
                ]);
                return;
            }

            // 1b. MON PROFIL (GET action=me)
            if ($action === 'me') {
                $st = $pdo->prepare("SELECT $cols FROM utilisateur WHERE id = ?");
                $st->execute([$authUser['id']]);
                $u = $st->fetch();
                if (!$u) {
                    $this->error('Compte introuvable.', 404);
                }

                $this->success([
                    'user'        => User::formatPayload($u),
                    'emailDomain' => (string)($config['staff_email_domain'] ?? ''),
                    'photoReady'  => $hasPhoto,
                ]);
                return;
            }

            // 2. ACTIVER / DÉSACTIVER UN COLLABORATEUR (POST action=toggle_active)
            if ($action === 'toggle_active') {
                $id = (int)str_replace('usr-', '', (string)($input['user_id'] ?? $input['id'] ?? ''));
                $st = $pdo->prepare('SELECT id, nom_complet, actif, role FROM utilisateur WHERE id = ?');
                $st->execute([$id]);
                $target = $st->fetch();

                if (!$target) {
                    $this->error('Utilisateur introuvable.', 404);
                }

                if ($target['role'] === 'gerant' && (int)$target['actif'] === 1 && User::countActiveManagers() <= 1) {
                    $this->error('Action impossible : il doit toujours rester au moins un compte Gérant actif.', 403);
                }

                if ((int)$target['id'] === (int)$authUser['id'] && (int)$target['actif'] === 1) {
                    $this->error('Vous ne pouvez pas désactiver votre propre compte.', 403);
                }

                $new = (int)$target['actif'] === 1 ? 0 : 1;
                $pdo->prepare('UPDATE utilisateur SET actif = ? WHERE id = ?')->execute([$new, $target['id']]);

                $this->success(
                    ['dbId' => (int)$target['id'], 'active' => (bool)$new],
                    "Le compte de {$target['nom_complet']} a été " . ($new ? 'réactivé' : 'désactivé') . '.'
                );
                return;
            }

            // 3. CRÉER OU MODIFIER UN COLLABORATEUR (POST action=save)
            if ($action === 'save') {
                $dbId  = (int)str_replace('usr-', '', (string)($input['id'] ?? $input['dbId'] ?? 0));
                $nom    = mb_substr(trim(preg_replace('/\s+/', ' ', (string)($input['lastName'] ?? ''))), 0, 80);
                $prenom = mb_substr(trim(preg_replace('/\s+/', ' ', (string)($input['firstName'] ?? ''))), 0, 80);
                $role  = trim((string)($input['role'] ?? ''));
                $phone = mb_substr(trim((string)($input['phone'] ?? '')), 0, 30);
                $phone = preg_match('/^\+?\d{0,3}\s*$/', $phone) ? '' : $phone;
                $active = array_key_exists('active', $input) ? (!empty($input['active']) ? 1 : 0) : 1;

                if ($nom === '' || $prenom === '' || !in_array($role, User::ROLES, true)) {
                    $this->error('Nom, prénom et rôle obligatoires.', 400);
                }
                $name = $prenom . ' ' . $nom;

                $photoPath = $hasPhoto ? User::savePhoto($input['photo'] ?? '') : null;

                // Modification
                if ($dbId > 0) {
                    $st = $pdo->prepare('SELECT role, actif FROM utilisateur WHERE id = ?');
                    $st->execute([$dbId]);
                    $old = $st->fetch();
                    if (!$old) {
                        $this->error('Utilisateur introuvable.', 404);
                    }

                    if ($old['role'] === 'gerant' && (int)$old['actif'] === 1 && ($role !== 'gerant' || !$active) && User::countActiveManagers() <= 1) {
                        $this->error('Il doit toujours rester au moins un compte Gérant actif.', 403);
                    }
                    if ($dbId === (int)$authUser['id'] && !$active) {
                        $this->error('Vous ne pouvez pas désactiver votre propre compte.', 403);
                    }

                    $set = ['prenom = ?', 'nom = ?', 'role = ?', 'actif = ?'];
                    $par = [$prenom, $nom, $role, $active];
                    if ($hasPhone) { $set[] = 'telephone = ?'; $par[] = $phone; }
                    if ($hasPhoto && $photoPath !== null) { $set[] = 'photo = ?'; $par[] = $photoPath; }
                    $par[] = $dbId;

                    $pdo->prepare('UPDATE utilisateur SET ' . implode(', ', $set) . ' WHERE id = ?')->execute($par);

                    $this->success(['id' => 'usr-' . $dbId, 'dbId' => $dbId], "Profil de {$name} mis à jour avec succès.");
                    return;
                }

                // Création : e-mail professionnel généré + mot de passe provisoire
                $email = User::generateEmail($nom, $prenom, $config);
                $temp  = User::tempPassword();
                $hash  = password_hash($temp, PASSWORD_BCRYPT);
                $cols2 = ['prenom', 'nom', 'email', 'mot_de_passe', 'role', 'avatar', 'actif'];
                $par   = [$prenom, $nom, $email, $hash, $role, User::defaultAvatar($role), $active];
                if ($hasPhone) { $cols2[] = 'telephone'; $par[] = $phone; }
                if ($hasPhoto && $photoPath !== null) { $cols2[] = 'photo'; $par[] = $photoPath; }

                $pdo->prepare('INSERT INTO utilisateur (' . implode(', ', $cols2) . ') VALUES (' . implode(', ', array_fill(0, count($cols2), '?')) . ')')->execute($par);
                $newId = (int)$pdo->lastInsertId();

                $loginUrl = rtrim((string)($config['app_url'] ?? ''), '/') . '/login';
                $sent = MailService::send(
                    $email,
                    $name,
                    'Vos accès DineManager',
                    MailService::buildCredentialsEmail($name, $email, $temp, User::roleLabel($role), $loginUrl)
                );

                $this->success([
                    'id'           => 'usr-' . $newId,
                    'dbId'         => $newId,
                    'email'        => $email,
                    'emailSent'    => $sent,
                    'tempPassword' => $temp,
                    'emailError'   => $sent ? '' : MailService::getLastError(),
                ], "Collaborateur {$name} ajouté : {$email}");
                return;
            }

            // 3a. SUPPRIMER UN COLLABORATEUR (POST action=delete)
            if ($action === 'delete') {
                $id = (int)str_replace('usr-', '', (string)($input['id'] ?? ''));
                $st = $pdo->prepare('SELECT id, nom_complet, role FROM utilisateur WHERE id = ?');
                $st->execute([$id]);
                $target = $st->fetch();

                if (!$target) {
                    $this->error('Utilisateur introuvable.', 404);
                }

                if ($target['role'] === 'gerant') {
                    $this->error('Un profil Gérant ne peut pas être supprimé.', 403);
                }
                if ((int)$target['id'] === (int)$authUser['id']) {
                    $this->error('Vous ne pouvez pas supprimer votre propre compte.', 403);
                }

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
                        $this->error("Suppression bloquée par l'historique des commandes/factures de ce collaborateur : exécutez database/migration_v4.sql (conservation de l'historique), ou désactivez son compte.", 409);
                    }
                    throw $e;
                }

                if ($photoFile && preg_match('#^assets/img/users/user_[a-f0-9]+\.(jpg|png|webp)$#', $photoFile)) {
                    @unlink(dirname(__DIR__, 2) . '/public/' . $photoFile);
                }

                $this->success([], "Le compte de {$target['nom_complet']} a été supprimé définitivement.");
                return;
            }

            // 3b. RENVOYER LES ACCÈS PAR E-MAIL (POST action=resend_access)
            if ($action === 'resend_access') {
                $id = (int)str_replace('usr-', '', (string)($input['id'] ?? ''));
                $st = $pdo->prepare('SELECT id, nom_complet, email, role, actif FROM utilisateur WHERE id = ?');
                $st->execute([$id]);
                $u = $st->fetch();

                if (!$u) {
                    $this->error('Utilisateur introuvable.', 404);
                }
                if ((int)$u['actif'] !== 1) {
                    $this->error('Ce compte est désactivé.', 403);
                }

                $temp = User::tempPassword();
                $pdo->prepare('UPDATE utilisateur SET mot_de_passe = ?, tentatives_echec = 0, bloque_jusqu_a = NULL WHERE id = ?')
                    ->execute([password_hash($temp, PASSWORD_BCRYPT), $u['id']]);

                $loginUrl = rtrim((string)($config['app_url'] ?? ''), '/') . '/login';
                $sent = MailService::send(
                    $u['email'],
                    $u['nom_complet'],
                    'Vos nouveaux accès DineManager',
                    MailService::buildCredentialsEmail($u['nom_complet'], $u['email'], $temp, User::roleLabel($u['role']), $loginUrl)
                );

                $payload = ['emailSent' => $sent];
                if (!$sent) {
                    $payload['tempPassword'] = $temp;
                    $payload['emailError'] = MailService::getLastError();
                }

                $this->success(
                    $payload,
                    $sent ? "Nouveau mot de passe envoyé à {$u['email']}." : "Mot de passe réinitialisé, mais l'e-mail n'a pas pu être envoyé."
                );
                return;
            }

            // 4. METTRE À JOUR SON PROPRE PROFIL (POST action=update_profile)
            if ($action === 'update_profile') {
                $name  = trim(preg_replace('/\s+/', ' ', (string)($input['name'] ?? '')));
                $phone = mb_substr(trim((string)($input['phone'] ?? '')), 0, 30);
                $currentPassword = (string)($input['current_password'] ?? '');
                $newPassword     = (string)($input['new_password'] ?? '');

                if ($name === '') {
                    $this->error('Le nom est obligatoire.', 400);
                }

                $st = $pdo->prepare('SELECT mot_de_passe FROM utilisateur WHERE id = ?');
                $st->execute([$authUser['id']]);
                $hashNow = $st->fetchColumn();
                if ($hashNow === false) {
                    $this->error('Compte introuvable.', 404);
                }

                if ($newPassword !== '') {
                    if (!password_verify($currentPassword, $hashNow)) {
                        $this->error('Mot de passe actuel incorrect.', 400);
                    }
                    if (strlen($newPassword) < 8 || !preg_match('/[A-Za-z]/', $newPassword) || !preg_match('/\d/', $newPassword)) {
                        $this->error('Le nouveau mot de passe doit contenir au moins 8 caractères, avec des lettres et des chiffres.', 400);
                    }
                }

                $parts  = preg_split('/\s+/', $name, 2);
                $prenom = mb_substr($parts[0], 0, 80);
                $nom    = mb_substr($parts[1] ?? $parts[0], 0, 80);

                $set = ['prenom = ?', 'nom = ?'];
                $par = [$prenom, $nom];
                if ($hasPhone) { $set[] = 'telephone = ?'; $par[] = $phone; }
                if ($hasPhoto) {
                    $photoPath = User::savePhoto($input['photo'] ?? '');
                    if ($photoPath !== null) { $set[] = 'photo = ?'; $par[] = $photoPath; }
                }
                if ($newPassword !== '') {
                    $set[] = 'mot_de_passe = ?';
                    $par[] = password_hash($newPassword, PASSWORD_BCRYPT);
                }
                $par[] = $authUser['id'];

                $pdo->prepare('UPDATE utilisateur SET ' . implode(', ', $set) . ' WHERE id = ?')->execute($par);

                $_SESSION['dm_user']['nom_complet'] = $_SESSION['dm_user']['name'] = $prenom . ' ' . $nom;
                $_SESSION['dm_user']['telephone'] = $_SESSION['dm_user']['phone'] = $phone;

                $this->success([], 'Votre profil a été mis à jour.');
                return;
            }

            $this->error('Action non reconnue.', 404);

        } catch (PDOException $e) {
            error_log('[UserController] ' . $e->getMessage());
            $detail = ($config['app_env'] ?? '') === 'development' ? ' (' . $e->getMessage() . ')' : '';
            $this->error('Erreur base de données.' . $detail, 500);
        }
    }
}
