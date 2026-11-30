<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\User;
use App\Models\PasswordReset;
use App\Services\MailService;

/**
 * DINEMANAGER — CONTRÔLEUR D'AUTHENTIFICATION & SÉCURITÉ
 */
class AuthController extends Controller
{
    /**
     * Affiche l'écran de connexion
     */
    public function showLogin(Request $request): void
    {
        // Si l'utilisateur est déjà connecté, redirection vers son espace
        if (Session::isLoggedIn()) {
            $user = Session::getUser();
            $redirectMap = [
                'gerant'    => 'gerant',
                'serveur'   => 'serveur',
                'cuisinier' => 'cuisine',
                'caissier'  => 'caisse',
            ];
            $target = $redirectMap[$user['role']] ?? 'gerant';
            $this->redirect($target);
            return;
        }

        $this->view('auth/login', [], null);
    }

    /**
     * Déconnexion sécurisée
     */
    public function logout(Request $request): void
    {
        Session::logout();

        if ($request->wantsJson()) {
            $this->success([], 'Déconnexion réussie.');
            return;
        }

        $this->redirect('login');
    }

    /**
     * Gestionnaire unifié des requêtes API d'authentification
     * Supporte toutes les actions existantes de api/auth.php
     */
    public function handleApi(Request $request): void
    {
        $action = $request->query('action', $request->post('action', ''));
        $input = $request->input();
        if (empty($action) && isset($input['action'])) {
            $action = $input['action'];
        }

        // 1. VÉRIFIER LA SESSION COURANTE (GET me)
        if ($request->isMethod('GET') && ($action === 'me' || empty($action))) {
            if (Session::isLoggedIn()) {
                $this->success(['authenticated' => true, 'user' => Session::getUser()]);
            } else {
                $this->json(['success' => true, 'authenticated' => false]);
            }
            return;
        }

        // 2. DÉCONNEXION (POST / GET action=logout)
        if ($action === 'logout') {
            Session::logout();
            $this->success([], 'Déconnexion réussie.');
            return;
        }

        // 3. CONNEXION SÉCURISÉE (POST action=login)
        if ($action === 'login') {
            $email = trim($input['email'] ?? '');
            $password = (string)($input['password'] ?? '');

            if (empty($email) || empty($password)) {
                $this->error('Veuillez saisir votre adresse e-mail et votre mot de passe.', 400);
            }

            $genericError = 'Identifiants incorrects. Veuillez vérifier votre adresse e-mail et votre mot de passe.';

            $user = User::findByEmail($email);
            if (!$user) {
                $this->error($genericError, 401);
            }

            if (User::isLocked($user)) {
                $this->error('Compte temporairement bloqué suite à plusieurs tentatives échouées. Réessayez dans 15 minutes.', 429);
            }

            $isValidPassword = password_verify($password, $user['mot_de_passe']);
            if (!$isValidPassword) {
                $lockedNow = User::recordFailedLogin((int)$user['id']);
                if ($lockedNow) {
                    $this->error('Compte temporairement bloqué suite à plusieurs tentatives échouées. Réessayez dans 15 minutes.', 429);
                }
                $this->error($genericError, 401);
            }

            if ((int)$user['actif'] !== 1) {
                $this->error("Accès refusé : Ce compte a été désactivé par l'administrateur. Veuillez contacter la direction.", 403);
            }

            User::resetLoginAttempts((int)$user['id']);
            $authUser = Session::login($user);
            User::updateLastLogin((int)$user['id']);

            $redirectMap = [
                'gerant'    => 'gerant',
                'serveur'   => 'serveur',
                'cuisinier' => 'cuisine',
                'caissier'  => 'caisse',
            ];
            $redirect = $redirectMap[$authUser['role']] ?? 'gerant';

            $this->success([
                'user'     => $authUser,
                'redirect' => $redirect
            ], 'Connexion réussie.');
            return;
        }

        // 4. PARCOURS MOT DE PASSE OUBLIÉ

        // Étape 1 : Vérification de l'existence du compte
        if ($action === 'forgot_verify_account') {
            $identifier = trim($input['identifier'] ?? '');

            if (empty($identifier)) {
                $this->error('Veuillez renseigner votre adresse e-mail ou votre numéro de téléphone.', 400);
            }

            $user = User::findByIdentifier($identifier);
            if (!$user) {
                $this->error('Aucun compte utilisateur ne correspond à cet identifiant.', 404);
            }

            if ((int)$user['actif'] !== 1) {
                $this->error("Ce compte est actuellement suspendu. Contactez le gérant.", 403);
            }

            // Masquage prudent des informations personnelles (g***@***.com)
            $emailParts = explode('@', $user['email']);
            $maskedEmail = substr($emailParts[0], 0, 2) . '***@' . ($emailParts[1] ?? '***');

            $this->success([
                'user_id'      => (int)$user['id'],
                'masked_email' => $maskedEmail,
                'has_phone'    => !empty($user['telephone']),
                'name'         => $user['nom_complet']
            ], 'Compte identifié avec succès.');
            return;
        }

        // Étape 2 : Génération et envoi du code à 6 chiffres
        if ($action === 'forgot_send_code') {
            $userId = (int)($input['user_id'] ?? 0);
            $channel = 'email';

            $user = User::findById($userId);
            if (!$user || (int)$user['actif'] !== 1) {
                $this->error('Utilisateur non trouvé ou compte inactif.', 404);
            }

            // Limite anti-spam : 1 seul envoi par minute
            if (PasswordReset::countRecentRequests($userId, 1) > 0) {
                $this->error('Un code a déjà été envoyé il y a moins d\'une minute. Veuillez patienter avant de réessayer.', 429);
            }

            // Invalider les anciens codes non utilisés
            PasswordReset::invalidateActiveCodes($userId);

            // Génération du code à 6 chiffres
            $rawCode   = str_pad((string)random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
            $codeHash  = password_hash($rawCode, PASSWORD_BCRYPT);
            $expiresAt = date('Y-m-d H:i:s', time() + (15 * 60)); // 15 minutes

            $insertedId = PasswordReset::create($userId, $codeHash, $expiresAt, 3);

            // Envoi par e-mail
            $subject  = 'Votre code de vérification DineManager';
            $bodyHtml = MailService::buildResetCodeEmail($user['nom_complet'], $rawCode, 15);
            $sent     = MailService::send($user['email'], $user['nom_complet'], $subject, $bodyHtml);

            if (!$sent) {
                PasswordReset::markAsUsed($insertedId);
                $this->error("L'envoi de l'e-mail a échoué. Veuillez vérifier votre connexion ou réessayer dans quelques instants.", 500);
            }

            $this->success([
                'channel'    => $channel,
                'expires_in' => '15 minutes',
            ], "Un code de vérification a été envoyé à votre adresse e-mail.");
            return;
        }

        // Étape 3 : Vérification du code à 6 chiffres
        if ($action === 'forgot_verify_code') {
            $userId = (int)($input['user_id'] ?? 0);
            $code = trim($input['code'] ?? '');

            if (empty($code) || strlen($code) !== 6) {
                $this->error('Veuillez saisir un code valide à 6 chiffres.', 400);
            }

            $recup = PasswordReset::getLatestActive($userId);
            if (!$recup) {
                $this->error('Aucun code actif trouvé. Veuillez refaire une demande.', 400);
            }

            // Vérification de l'expiration
            if (strtotime($recup['expire_a']) < time()) {
                PasswordReset::markAsUsed((int)$recup['id']);
                $this->error('Ce code a expiré (validité 15 min dépassée). Veuillez en demander un nouveau.', 400);
            }

            // Vérification des tentatives
            if ((int)$recup['tentatives_restantes'] <= 0) {
                PasswordReset::markAsUsed((int)$recup['id']);
                $this->error('Nombre maximal de tentatives atteint (3 essais). Le code a été invalidé.', 403);
            }

            // Vérification de la correspondance du code
            if (!password_verify($code, $recup['code_hache'])) {
                $remaining = (int)$recup['tentatives_restantes'] - 1;
                PasswordReset::updateRemainingAttempts((int)$recup['id'], $remaining);

                $this->error("Code incorrect. Tentatives restantes : {$remaining}.", 400, ['remaining_attempts' => $remaining]);
            }

            // Code valide : création d'un token temporaire de réinitialisation
            $resetToken = bin2hex(random_bytes(24));
            Session::set('dm_pwd_reset', [
                'user_id'  => $userId,
                'recup_id' => (int)$recup['id'],
                'token'    => $resetToken,
                'expire_a' => time() + (10 * 60)
            ]);

            $this->success([
                'reset_token' => $resetToken
            ], 'Code validé avec succès. Vous pouvez maintenant définir votre nouveau mot de passe.');
            return;
        }

        // Étape 4 : Définition du nouveau mot de passe
        if ($action === 'forgot_reset_password') {
            $userId = (int)($input['user_id'] ?? 0);
            $resetToken = trim($input['reset_token'] ?? '');
            $newPassword = (string)($input['new_password'] ?? '');

            if (empty($newPassword) || strlen($newPassword) < 6) {
                $this->error('Le mot de passe doit comporter au moins 6 caractères.', 400);
            }

            $pwdReset = Session::get('dm_pwd_reset');
            if (empty($pwdReset) || 
                (int)$pwdReset['user_id'] !== $userId ||
                $pwdReset['token'] !== $resetToken ||
                $pwdReset['expire_a'] < time()) {
                $this->error('Autorisation expirée ou invalide. Veuillez recommencer le parcours.', 403);
            }

            $hash = password_hash($newPassword, PASSWORD_BCRYPT);
            User::updatePassword($userId, $hash);

            PasswordReset::markAsUsed((int)$pwdReset['recup_id']);
            Session::remove('dm_pwd_reset');

            $this->success([], 'Votre mot de passe a été modifié avec succès. Vous pouvez maintenant vous connecter.');
            return;
        }

        $this->error('Action non reconnue.', 404);
    }
}
