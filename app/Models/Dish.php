<?php

namespace App\Models;

use App\Core\Database;
use PDO;
use Exception;

/**
 * DINEMANAGER — MODÈLE PLAT & GESTION DU MENU (TABLE 'plat')
 */
class Dish
{
    /**
     * Supprime du disque une photo téléversée devenue inutile (upload_*.ext)
     */
    public static function deleteUploadedImage(?string $path): void
    {
        if ($path && preg_match('#^assets/img/dishes/upload_[a-f0-9]+\.(jpg|png|webp)$#', (string)$path)) {
            $fullPath = dirname(__DIR__, 2) . '/public/' . $path;
            if (file_exists($fullPath)) {
                @unlink($fullPath);
            }
        }
    }

    /**
     * Enregistre une image envoyée en base64 dans public/assets/img/dishes/
     */
    public static function saveImage($image): string
    {
        $image = trim((string)$image);
        if ($image === '') {
            return 'assets/img/dinemanager-logo.jpg';
        }

        if (strpos($image, 'data:image/') !== 0) {
            return preg_match('#^assets/img/[A-Za-z0-9_./-]+$#', $image) && strpos($image, '..') === false
                ? mb_substr($image, 0, 255)
                : 'assets/img/dinemanager-logo.jpg';
        }

        if (!preg_match('#^data:image/(jpeg|png|webp);base64,(.+)$#s', $image, $m)) {
            throw new Exception('Format de photo non supporté (JPG, PNG ou WEBP).');
        }

        $bin = base64_decode($m[2], true);
        if ($bin === false || strlen($bin) > 3 * 1024 * 1024) {
            throw new Exception('Photo invalide ou trop lourde (3 Mo maximum).');
        }

        if (@getimagesizefromstring($bin) === false) {
            throw new Exception("Le fichier envoyé n'est pas une image valide.");
        }

        $ext = $m[1] === 'jpeg' ? 'jpg' : $m[1];
        $dir = dirname(__DIR__, 2) . '/public/assets/img/dishes';
        if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
            throw new Exception('Dossier des photos introuvable.');
        }

        $file = 'upload_' . bin2hex(random_bytes(6)) . '.' . $ext;
        if (@file_put_contents($dir . '/' . $file, $bin) === false) {
            throw new Exception("Impossible d'enregistrer la photo sur le serveur (droits d'écriture).");
        }

        return 'assets/img/dishes/' . $file;
    }

    /**
     * Récupère tous les plats avec filtrage dynamique
     */
    public static function getAll(bool $availableOnly = false, string $catFilter = '', string $searchQ = ''): array
    {
        $pdo = Database::getPdo();
        $sql = '
            SELECT p.*, c.nom AS categorie_nom, c.code AS categorie_code
            FROM plat p
            JOIN categorie c ON p.categorie_id = c.id
            WHERE 1=1
        ';
        $params = [];

        if ($availableOnly) {
            $sql .= ' AND p.disponible = 1 ';
        }
        if (!empty($catFilter) && $catFilter !== 'cat-all') {
            $sql .= ' AND (c.code = ? OR c.id = ?) ';
            $params[] = $catFilter;
            $params[] = $catFilter;
        }
        if (!empty($searchQ)) {
            $sql .= ' AND (p.nom LIKE ? OR p.description LIKE ? OR p.origine LIKE ?) ';
            $params[] = '%' . $searchQ . '%';
            $params[] = '%' . $searchQ . '%';
            $params[] = '%' . $searchQ . '%';
        }

        $sql .= ' ORDER BY c.ordre_affichage ASC, p.nom ASC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        return array_map([self::class, 'formatPayload'], $rows);
    }

    public static function formatPayload(array $r): array
    {
        $prepMin = (int)($r['temps_preparation_minutes'] ?? $r['temps_prep_min'] ?? 15);
        if ($prepMin <= 0) {
            $prepMin = (int)($r['temps_prep_min'] ?? 15);
        }
        return [
            'id'           => $r['code_plat'],
            'dbId'         => (int)$r['id'],
            'name'         => $r['nom'],
            'category'     => $r['categorie_code'] ?? '',
            'categoryName' => $r['categorie_nom'] ?? '',
            'price'        => (float)$r['prix'],
            'desc'         => $r['description'] ?? '',
            'image'        => $r['image'] ?? 'assets/img/dishes/dish_01.jpg',
            'origin'       => $r['origine'] ?? 'Cameroun',
            'poste'        => ($r['poste'] ?? 'cuisine') === 'bar' ? 'bar' : 'cuisine',
            'available'    => (bool)$r['disponible'],
            'prepTimeMin'  => $prepMin
        ];
    }

    public static function findByCodeOrId($dishId): ?array
    {
        $pdo = Database::getPdo();
        $stmt = $pdo->prepare('SELECT * FROM plat WHERE code_plat = ? OR id = ? LIMIT 1');
        $stmt->execute([(string)$dishId, (int)$dishId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Bascule la disponibilité (rupture / retour en stock) et notifie les serveurs
     */
    public static function toggleAvailability($dishId): array
    {
        $pdo = Database::getPdo();
        $dish = self::findByCodeOrId($dishId);

        if (!$dish) {
            throw new Exception('Plat non trouvé dans la carte.', 404);
        }

        $newAvailable = (int)$dish['disponible'] === 1 ? 0 : 1;
        $upd = $pdo->prepare('UPDATE plat SET disponible = ? WHERE id = ?');
        $upd->execute([$newAvailable, $dish['id']]);

        // Notification automatique aux serveurs
        $title = $newAvailable ? 'Plat de retour en cuisine' : 'Rupture de stock signalée';
        $msg = $newAvailable 
            ? "Le plat « {$dish['nom']} » est à nouveau disponible à la commande."
            : "Le plat « {$dish['nom']} » a été déclaré en rupture par la cuisine.";

        $notifStmt = $pdo->prepare('
            INSERT INTO notification (role_destinataire, titre, message, lien, type)
            VALUES (?, ?, ?, ?, ?)
        ');
        $notifStmt->execute(['serveur', $title, $msg, 'prise-commande', $newAvailable ? 'info' : 'warning']);

        return [
            'dish_id'   => $dish['code_plat'],
            'available' => (bool)$newAvailable,
            'name'      => $dish['nom'],
            'message'   => $msg
        ];
    }

    /**
     * Création ou modification d'un plat
     */
    public static function save(array $input): array
    {
        $pdo = Database::getPdo();
        $id = (int)($input['dbId'] ?? 0);
        $name = mb_substr(trim($input['name'] ?? ''), 0, 150);
        $price = (float)($input['price'] ?? 0);
        $catCode = trim($input['category'] ?? '');
        $desc = trim($input['desc'] ?? '');
        $prepMin = max(1, (int)($input['prepTimeMin'] ?? $input['temps_preparation_minutes'] ?? 15));
        $poste = (($input['poste'] ?? 'cuisine') === 'bar') ? 'bar' : 'cuisine';
        $origin = mb_substr(trim($input['origin'] ?? '') ?: 'Cameroun', 0, 50);
        $available = array_key_exists('available', $input) ? (!empty($input['available']) ? 1 : 0) : 1;

        if ($name === '' || $price <= 0) {
            throw new Exception('Nom du plat et prix valide obligatoires.', 400);
        }

        if ($id <= 0 && !empty($input['id'])) {
            $f = $pdo->prepare('SELECT id FROM plat WHERE code_plat = ? LIMIT 1');
            $f->execute([trim((string)$input['id'])]);
            $id = (int)$f->fetchColumn();
        }

        $catId = Category::findIdByCode($catCode);
        if (!$catId) {
            throw new Exception('Catégorie inconnue : « ' . $catCode . ' ».', 400);
        }

        $image = self::saveImage($input['image'] ?? '');

        if ($id > 0) {
            $oldImgStmt = $pdo->prepare('SELECT image FROM plat WHERE id = ?');
            $oldImgStmt->execute([$id]);
            $oldImage = $oldImgStmt->fetchColumn();

            $stmt = $pdo->prepare('
                UPDATE plat SET nom = ?, prix = ?, categorie_id = ?, description = ?, temps_prep_min = ?, temps_preparation_minutes = ?, poste = ?, origine = ?, image = ?, disponible = ?
                WHERE id = ?
            ');
            $stmt->execute([$name, $price, $catId, $desc, $prepMin, $prepMin, $poste, $origin, $image, $available, $id]);

            if ($oldImage && $oldImage !== $image) {
                self::deleteUploadedImage($oldImage);
            }

            return ['id' => $id, 'message' => 'Plat modifié avec succès.'];
        }

        $code = 'dish-' . bin2hex(random_bytes(4));
        $stmt = $pdo->prepare('
            INSERT INTO plat (categorie_id, code_plat, nom, description, prix, temps_prep_min, temps_preparation_minutes, poste, origine, disponible, image)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([$catId, $code, $name, $desc, $price, $prepMin, $prepMin, $poste, $origin, $available, $image]);

        return ['code' => $code, 'id' => (int)$pdo->lastInsertId(), 'message' => 'Nouveau plat ajouté au menu.'];
    }

    /**
     * Suppression d'un plat après contrôle des commandes en cours
     */
    public static function delete($dishId): string
    {
        $pdo = Database::getPdo();
        $dish = self::findByCodeOrId($dishId);

        if (!$dish) {
            throw new Exception('Plat introuvable.', 404);
        }

        // Vérification de commandes en cours contenant ce plat
        $check = $pdo->prepare('
            SELECT COUNT(*) FROM ligne_commande lc
            JOIN commande c ON lc.commande_id = c.id
            WHERE lc.plat_id = ? AND c.statut NOT IN ("payee", "annulee")
        ');
        $check->execute([$dish['id']]);
        if ($check->fetchColumn() > 0) {
            throw new Exception("Impossible de supprimer « {$dish['nom']} » : ce plat est présent dans des commandes en cours.", 409);
        }

        $del = $pdo->prepare('DELETE FROM plat WHERE id = ?');
        $del->execute([$dish['id']]);
        self::deleteUploadedImage($dish['image'] ?? '');

        return $dish['nom'];
    }
}
