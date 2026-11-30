<?php

namespace App\Models;

use App\Core\Database;
use App\Services\MailService;
use PDO;
use PDOException;
use Exception;

/**
 * DINEMANAGER — MODÈLE UTILISATEUR & GESTION D'ÉQUIPE (TABLE 'utilisateur')
 */
class User
{
    public const ROLES = ['gerant', 'serveur', 'cuisinier', 'barman'];

    private static ?bool $hasPhoneCol = null;
    private static ?bool $hasPhotoCol = null;

    /**
     * Détecte dynamiquement si une colonne existe dans la table 'utilisateur'
     */
    public static function hasColumn(string $col): bool
    {
        try {
            $pdo = Database::getPdo();
            $chk = $pdo->query("SHOW COLUMNS FROM utilisateur LIKE " . $pdo->quote($col))->fetch();
            return !empty($chk);
        } catch (Exception $e) {
            return false;
        }
    }

    public static function hasPhoneColumn(): bool
    {
        if (self::$hasPhoneCol === null) {
            self::$hasPhoneCol = self::hasColumn('telephone');
        }
        return self::$hasPhoneCol;
    }

    public static function hasPhotoColumn(): bool
    {
        if (self::$hasPhotoCol === null) {
            self::$hasPhotoCol = self::hasColumn('photo');
        }
        return self::$hasPhotoCol;
    }

    public static function roleLabel(string $role): string
    {
        return [
            'gerant'    => 'Gérant',
            'serveur'   => 'Serveur',
            'cuisinier' => 'Cuisinier',
            'barman'    => 'Barman'
        ][$role] ?? $role;
    }

    public static function defaultAvatar(string $role): string
    {
        return [
            'gerant'    => '👨‍💼',
            'cuisinier' => '👨‍🍳',
            'barman'    => '🍹'
        ][$role] ?? '🤵';
    }

    public static function cleanAvatar($avatar, string $role): string
    {
        $avatar = trim((string)$avatar);
        if ($avatar === '' || preg_match('/[\x{0020}-\x{024F}]/u', $avatar) || !preg_match('//u', $avatar)) {
            return self::defaultAvatar($role);
        }
        return $avatar;
    }

    public static function tempPassword(int $len = 10): string
    {
        $alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $out = '';
        for ($i = 0; $i < $len; $i++) {
            $out .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        return $out;
    }

    public static function slug(string $v): string
    {
        $v = mb_strtolower(trim($v));
        if (function_exists('transliterator_transliterate')) {
            $t = transliterator_transliterate('Any-Latin; Latin-ASCII', $v);
            if ($t !== false) {
                $v = $t;
            }
        } else {
            $v = strtr($v, [
                'à'=>'a','â'=>'a','ä'=>'a','á'=>'a','ã'=>'a','ç'=>'c','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e',
                'î'=>'i','ï'=>'i','í'=>'i','ô'=>'o','ö'=>'o','ó'=>'o','õ'=>'o','ù'=>'u','û'=>'u','ü'=>'u',
                'ú'=>'u','ÿ'=>'y','ñ'=>'n','œ'=>'oe','æ'=>'ae'
            ]);
        }
        return preg_replace('/[^a-z0-9]/', '', $v);
    }

    public static function countActiveManagers(): int
    {
        $pdo = Database::getPdo();
        return (int)$pdo->query("SELECT COUNT(*) FROM utilisateur WHERE role = 'gerant' AND actif = 1")->fetchColumn();
    }

    /**
     * Recherche un utilisateur par e-mail
     */
    public static function findByEmail(string $email): ?array
    {
        $pdo = Database::getPdo();
        $phoneCol = self::hasPhoneColumn() ? 'telephone' : "'' AS telephone";
        $photoCol = self::hasPhotoColumn() ? 'photo' : 'NULL AS photo';

        $stmt = $pdo->prepare("SELECT id, CONCAT('usr-', id) AS code_utilisateur, nom_complet, prenom, nom, email, $phoneCol, $photoCol, mot_de_passe, role, avatar, actif, tentatives_echec, bloque_jusqu_a, derniere_connexion FROM utilisateur WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    /**
     * Recherche un utilisateur par ID
     */
    public static function findById(int $id): ?array
    {
        $pdo = Database::getPdo();
        $phoneCol = self::hasPhoneColumn() ? 'telephone' : "'' AS telephone";
        $photoCol = self::hasPhotoColumn() ? 'photo' : 'NULL AS photo';

        $stmt = $pdo->prepare("SELECT id, CONCAT('usr-', id) AS code_utilisateur, nom_complet, prenom, nom, email, $phoneCol, $photoCol, mot_de_passe, role, avatar, actif, tentatives_echec, bloque_jusqu_a, derniere_connexion FROM utilisateur WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    /**
     * Recherche un utilisateur par e-mail ou téléphone
     */
    public static function findByIdentifier(string $identifier): ?array
    {
        $pdo = Database::getPdo();
        $hasPhone = self::hasPhoneColumn();
        $phoneCol = $hasPhone ? 'telephone' : "'' AS telephone";
        $photoCol = self::hasPhotoColumn() ? 'photo' : 'NULL AS photo';

        if ($hasPhone) {
            $sql = "SELECT id, CONCAT('usr-', id) AS code_utilisateur, nom_complet, prenom, nom, email, $phoneCol, $photoCol, mot_de_passe, role, avatar, actif, tentatives_echec, bloque_jusqu_a FROM utilisateur WHERE (email = ? OR telephone = ?) LIMIT 1";
            $params = [$identifier, $identifier];
        } else {
            $sql = "SELECT id, CONCAT('usr-', id) AS code_utilisateur, nom_complet, prenom, nom, email, $phoneCol, $photoCol, mot_de_passe, role, avatar, actif, tentatives_echec, bloque_jusqu_a FROM utilisateur WHERE email = ? LIMIT 1";
            $params = [$identifier];
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    /**
     * Retourne la liste complète des utilisateurs ordonnée par rôle
     */
    public static function getAll(): array
    {
        $pdo = Database::getPdo();
        $phoneSel = self::hasPhoneColumn() ? 'telephone' : "'' AS telephone";
        $photoSel = self::hasPhotoColumn() ? 'photo' : 'NULL AS photo';
        $cols = "id, nom_complet, prenom, nom, email, $phoneSel, role, avatar, $photoSel, actif, date_creation, derniere_connexion";

        $rows = $pdo->query("SELECT $cols FROM utilisateur ORDER BY FIELD(role,'gerant','serveur','cuisinier','barman'), id ASC")->fetchAll();
        return array_map([self::class, 'formatPayload'], $rows);
    }

    /**
     * Formate un tableau utilisateur en objet JSON standardisé pour les vues et l'API
     */
    public static function formatPayload(array $u): array
    {
        return [
            'id'        => 'usr-' . $u['id'],
            'dbId'      => (int)$u['id'],
            'name'      => $u['nom_complet'],
            'firstName' => $u['prenom'] ?? '',
            'lastName'  => $u['nom'] ?? '',
            'email'     => $u['email'],
            'phone'     => $u['telephone'] ?? '',
            'role'      => $u['role'],
            'avatar'    => self::cleanAvatar($u['avatar'] ?? '', (string)$u['role']),
            'photo'     => $u['photo'] ?? null,
            'active'    => (bool)$u['actif'],
            'createdAt' => $u['date_creation'] ?? null,
            'lastLogin' => $u['derniere_connexion'] ?? null,
        ];
    }

    /**
     * Génère une adresse e-mail professionnelle unique nomprenom@domaine
     */
    public static function generateEmail(string $nom, string $prenom, array $config): string
    {
        $pdo = Database::getPdo();
        $domain = mb_strtolower(trim((string)($config['staff_email_domain'] ?? '')));
        if ($domain === '') {
            throw new Exception("Le domaine professionnel n'est pas configuré (staff_email_domain dans config.php).");
        }

        $base = self::slug($nom) . self::slug($prenom);
        if ($base === '') {
            throw new Exception("Le nom et le prénom doivent contenir des lettres.");
        }
        $base = substr($base, 0, 60);

        $chk = $pdo->prepare('SELECT COUNT(*) FROM utilisateur WHERE email = ?');
        for ($i = 1; $i < 100; $i++) {
            $email = $base . ($i > 1 ? $i : '') . '@' . $domain;
            $chk->execute([$email]);
            if ((int)$chk->fetchColumn() === 0) {
                return $email;
            }
        }

        throw new Exception("Impossible de générer une adresse e-mail unique.");
    }

    /**
     * Enregistre une photo envoyée en data-URL base64 dans public/assets/img/users/
     */
    public static function savePhoto($photo): ?string
    {
        $photo = trim((string)$photo);
        if ($photo === '') {
            return null;
        }

        if (strpos($photo, 'data:image/') !== 0) {
            return preg_match('#^assets/img/users/[A-Za-z0-9_.-]+$#', $photo) ? $photo : null;
        }

        if (!preg_match('#^data:image/(jpeg|png|webp);base64,(.+)$#s', $photo, $m)) {
            throw new Exception('Format de photo non supporté (JPG, PNG ou WEBP).');
        }

        $bin = base64_decode($m[2], true);
        if ($bin === false || strlen($bin) > 2 * 1024 * 1024 || @getimagesizefromstring($bin) === false) {
            throw new Exception('Photo invalide ou trop lourde (2 Mo maximum).');
        }

        $dir = dirname(__DIR__, 2) . '/public/assets/img/users';
        if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
            throw new Exception('Impossible de créer le dossier des photos.');
        }

        $file = 'user_' . bin2hex(random_bytes(6)) . '.' . ($m[1] === 'jpeg' ? 'jpg' : $m[1]);
        if (@file_put_contents($dir . '/' . $file, $bin) === false) {
            throw new Exception("Impossible d'enregistrer la photo (droits d'écriture sur assets/img/users).");
        }

        return 'assets/img/users/' . $file;
    }

    public static function updatePassword(int $userId, string $hashedPassword): bool
    {
        $pdo = Database::getPdo();
        $stmt = $pdo->prepare("UPDATE utilisateur SET mot_de_passe = ? WHERE id = ?");
        return $stmt->execute([$hashedPassword, $userId]);
    }

    public static function updateLastLogin(int $userId): bool
    {
        try {
            $pdo = Database::getPdo();
            $stmt = $pdo->prepare("UPDATE utilisateur SET derniere_connexion = NOW() WHERE id = ?");
            return $stmt->execute([$userId]);
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Vérifie si un compte est actuellement bloqué suite à des échecs répétés
     */
    public static function isLocked(array $user): bool
    {
        if (empty($user['bloque_jusqu_a'])) {
            return false;
        }
        return strtotime((string)$user['bloque_jusqu_a']) > time();
    }

    /**
     * Incrémente le compteur d'échecs et bloque le compte 15 min après 5 tentatives
     */
    public static function recordFailedLogin(int $userId): bool
    {
        $pdo = Database::getPdo();
        $stmt = $pdo->prepare('SELECT tentatives_echec FROM utilisateur WHERE id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $attempts = (int)$stmt->fetchColumn() + 1;

        if ($attempts >= 5) {
            $upd = $pdo->prepare('UPDATE utilisateur SET tentatives_echec = 0, bloque_jusqu_a = DATE_ADD(NOW(), INTERVAL 15 MINUTE) WHERE id = ?');
            $upd->execute([$userId]);
            return true;
        }

        $upd = $pdo->prepare('UPDATE utilisateur SET tentatives_echec = ? WHERE id = ?');
        $upd->execute([$attempts, $userId]);
        return false;
    }

    /**
     * Réinitialise le compteur d'échecs après une connexion réussie
     */
    public static function resetLoginAttempts(int $userId): void
    {
        $pdo = Database::getPdo();
        $stmt = $pdo->prepare('UPDATE utilisateur SET tentatives_echec = 0, bloque_jusqu_a = NULL WHERE id = ?');
        $stmt->execute([$userId]);
    }
}
