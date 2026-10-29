<?php
/**
 * DINEMANAGER — API MENU & GESTION DES PLATS
 * Gestion de la carte, des catégories, recherche en direct AJAX et rupture de stock
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/response.php';
require_once __DIR__ . '/../config/database.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

// Les réponses de cette API sont toujours du JSON (même en cas de session expirée)
$_SERVER['HTTP_ACCEPT'] = 'application/json';

// Contrôle d'accès : lecture = tout utilisateur connecté ; écriture = gérant
// (la bascule de disponibilité est aussi autorisée à la cuisine)
if ($method === 'GET' && empty($action)) {
    require_auth();
} elseif ($action === 'toggle_availability') {
    require_role(['gerant', 'cuisinier']);
} else {
    require_role('gerant');
}

try {
    $pdo = Database::getPdo();
} catch (Throwable $e) {
    json_error('Impossible de se connecter à la base de données. Vérifiez que MySQL est démarré.', 500);
}

/**
 * Enregistre une image envoyée en base64 (data:image/...) dans assets/img/dishes/
 * et retourne son chemin relatif. Sinon retourne le chemin tel quel.
 */
/** Supprime du disque une photo téléversée (upload_*.ext) devenue inutile ; ne touche jamais aux photos du catalogue */
function delete_uploaded_dish_image($path) {
    if ($path && preg_match('#^assets/img/dishes/upload_[a-f0-9]+\.(jpg|png|webp)$#', (string)$path)) {
        @unlink(__DIR__ . '/../' . $path);
    }
}

function save_dish_image($image) {
    $image = trim((string)$image);
    if ($image === '') {
        return 'assets/img/dinemanager-logo.jpg';   // aucune photo : image par défaut
    }
    if (strpos($image, 'data:image/') !== 0) {
        // chemin existant : uniquement dans assets/img/ (jamais d'URL ou de chemin arbitraire)
        return preg_match('#^assets/img/[A-Za-z0-9_./-]+$#', $image) && strpos($image, '..') === false
            ? mb_substr($image, 0, 255)
            : 'assets/img/dinemanager-logo.jpg';
    }
    if (!preg_match('#^data:image/(jpeg|png|webp);base64,(.+)$#s', $image, $m)) {
        json_error('Format de photo non supporté (JPG, PNG ou WEBP).', 400);
    }
    $bin = base64_decode($m[2], true);
    if ($bin === false || strlen($bin) > 3 * 1024 * 1024) {
        json_error('Photo invalide ou trop lourde (3 Mo maximum).', 400);
    }
    if (@getimagesizefromstring($bin) === false) {
        json_error('Le fichier envoyé n\'est pas une image valide.', 400);
    }
    $ext = $m[1] === 'jpeg' ? 'jpg' : $m[1];
    $dir = __DIR__ . '/../assets/img/dishes';
    if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
        json_error('Dossier des photos introuvable.', 500);
    }
    $file = 'upload_' . bin2hex(random_bytes(6)) . '.' . $ext;
    if (@file_put_contents($dir . '/' . $file, $bin) === false) {
        json_error('Impossible d\'enregistrer la photo sur le serveur (droits d\'écriture).', 500);
    }
    return 'assets/img/dishes/' . $file;
}

try {

// 1. OBTENIR LE MENU ET LES CATÉGORIES (GET - AVEC RECHERCHE EN DIRECT AJAX)
if ($method === 'GET' && empty($action)) {
    // Catégories
    $catStmt = $pdo->query('SELECT * FROM categorie ORDER BY ordre_affichage ASC');
    $categories = array_map(function($c) {
        return $c + [
            'dbId' => (int)$c['id'],
        ];
    }, $catStmt->fetchAll());
    // Format attendu par les pages : id = code (cat-cameroon...), name, icon
    $categories = array_map(function($c) {
        $c['id']   = $c['code'];
        $c['name'] = $c['nom'];
        $c['icon'] = $c['icone'] ?: 'bi-grid';
        return $c;
    }, $categories);

    // Plats & Filtrage AJAX dynamique
    $availableOnly = isset($_GET['available_only']) && $_GET['available_only'] === '1';
    $searchQ = trim($_GET['q'] ?? $_GET['search'] ?? '');
    $catFilter = trim($_GET['category'] ?? '');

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

    $platStmt = $pdo->prepare($sql);
    $platStmt->execute($params);
    $rows = $platStmt->fetchAll();

    $dishes = array_map(function($r) {
        return [
            'id'          => $r['code_plat'],
            'dbId'        => (int)$r['id'],
            'name'        => $r['nom'],
            'category'    => $r['categorie_code'],
            'categoryName'=> $r['categorie_nom'],
            'price'       => (float)$r['prix'],
            'desc'        => $r['description'] ?? '',
            'image'       => $r['image'] ?? 'assets/img/dishes/dish_01.jpg',
            'origin'      => $r['origine'] ?? 'Cameroun',
            'available'   => (bool)$r['disponible'],
            'prepTimeMin' => (int)$r['temps_prep_min']
        ];
    }, $rows);

    json_success([
        'categories' => $categories,
        'dishes'     => $dishes
    ]);
}

// 2. BASCULER LA DISPONIBILITÉ / RUPTURE DE STOCK (POST)
if ($action === 'toggle_availability') {
    $input = get_json_input();
    $dishId = trim($input['dish_id'] ?? $input['id'] ?? '');

    if (empty($dishId)) {
        json_error('Identifiant du plat manquant.', 400);
    }

    $stmt = $pdo->prepare('SELECT * FROM plat WHERE code_plat = ? OR id = ? LIMIT 1');
    $stmt->execute([$dishId, (int)$dishId]);
    $dish = $stmt->fetch();

    if (!$dish) {
        json_error('Plat non trouvé dans la carte.', 404);
    }

    $newAvailable = (int)$dish['disponible'] === 1 ? 0 : 1;
    $upd = $pdo->prepare('UPDATE plat SET disponible = ? WHERE id = ?');
    $upd->execute([$newAvailable, $dish['id']]);

    // Notification automatique aux serveurs (Section 7.3 & 11)
    $title = $newAvailable ? 'Plat de retour en cuisine' : 'Rupture de stock signalée';
    $msg = $newAvailable 
        ? "Le plat « {$dish['nom']} » est à nouveau disponible à la commande."
        : "Le plat « {$dish['nom']} » a été déclaré en rupture par la cuisine.";

    $notifStmt = $pdo->prepare('
        INSERT INTO notification (role_destinataire, titre, message, lien, type)
        VALUES (?, ?, ?, ?, ?)
    ');
    $notifStmt->execute(['serveur', $title, $msg, 'prise-commande', $newAvailable ? 'info' : 'warning']);

    json_success([
        'dish_id'   => $dish['code_plat'],
        'available' => (bool)$newAvailable,
        'name'      => $dish['nom']
    ], $msg);
}

// 3. CRÉATION / MODIFICATION D'UN PLAT (POST)
if ($action === 'save') {
    $input = get_json_input();
    $id = (int)($input['dbId'] ?? 0);
    $name = mb_substr(trim($input['name'] ?? ''), 0, 150);
    $price = (float)($input['price'] ?? 0);
    $catCode = trim($input['category'] ?? '');
    $desc = trim($input['desc'] ?? '');
    $prepMin = max(1, (int)($input['prepTimeMin'] ?? 15));
    $origin = mb_substr(trim($input['origin'] ?? '') ?: 'Cameroun', 0, 50);
    $available = array_key_exists('available', $input) ? (!empty($input['available']) ? 1 : 0) : 1;

    if ($name === '' || $price <= 0) {
        json_error('Nom du plat et prix valide obligatoires.', 400);
    }

    // Plat existant retrouvé par son code si l'id numérique est absent
    if ($id <= 0 && !empty($input['id'])) {
        $f = $pdo->prepare('SELECT id FROM plat WHERE code_plat = ? LIMIT 1');
        $f->execute([trim((string)$input['id'])]);
        $id = (int)$f->fetchColumn();
    }

    // Recherche ID catégorie (erreur claire si le code est inconnu)
    $cStmt = $pdo->prepare('SELECT id FROM categorie WHERE code = ? LIMIT 1');
    $cStmt->execute([$catCode]);
    $catId = (int)$cStmt->fetchColumn();
    if ($catId <= 0) {
        json_error('Catégorie inconnue : « ' . $catCode . ' ».', 400);
    }

    $image = save_dish_image($input['image'] ?? '');

    if ($id > 0) {
        $oldImgStmt = $pdo->prepare('SELECT image FROM plat WHERE id = ?');
        $oldImgStmt->execute([$id]);
        $oldImage = $oldImgStmt->fetchColumn();

        $stmt = $pdo->prepare('
            UPDATE plat SET nom = ?, prix = ?, categorie_id = ?, description = ?, temps_prep_min = ?, origine = ?, image = ?, disponible = ?
            WHERE id = ?
        ');
        $stmt->execute([$name, $price, $catId, $desc, $prepMin, $origin, $image, $available, $id]);
        if ($oldImage && $oldImage !== $image) delete_uploaded_dish_image($oldImage);
        json_success(['id' => $id], 'Plat modifié avec succès.');
    } else {
        $code = 'dish-' . bin2hex(random_bytes(4));
        $stmt = $pdo->prepare('
            INSERT INTO plat (categorie_id, code_plat, nom, description, prix, temps_prep_min, origine, disponible, image)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([$catId, $code, $name, $desc, $price, $prepMin, $origin, $available, $image]);
        json_success(['code' => $code, 'id' => (int)$pdo->lastInsertId()], 'Nouveau plat ajouté au menu.');
    }
}

// 4. SUPPRESSION D'UN PLAT AVEC VÉRIFICATION (POST)
if ($action === 'delete') {
    $input = get_json_input();
    $dishId = trim($input['dish_id'] ?? $input['id'] ?? '');

    $stmt = $pdo->prepare('SELECT id, nom, image FROM plat WHERE code_plat = ? OR id = ? LIMIT 1');
    $stmt->execute([$dishId, (int)$dishId]);
    $dish = $stmt->fetch();

    if (!$dish) {
        json_error('Plat introuvable.', 404);
    }

    // Vérification de commandes en cours contenant ce plat
    $check = $pdo->prepare('
        SELECT COUNT(*) FROM ligne_commande lc
        JOIN commande c ON lc.commande_id = c.id
        WHERE lc.plat_id = ? AND c.statut NOT IN ("payee", "annulee")
    ');
    $check->execute([$dish['id']]);
    if ($check->fetchColumn() > 0) {
        json_error("Impossible de supprimer « {$dish['nom']} » : ce plat est présent dans des commandes en cours.", 409);
    }

    $del = $pdo->prepare('DELETE FROM plat WHERE id = ?');
    $del->execute([$dish['id']]);
    delete_uploaded_dish_image($dish['image'] ?? '');

    json_success([], "Plat « {$dish['nom']} » supprimé du menu.");
}

json_error('Action non reconnue.', 404);

} catch (PDOException $e) {
    error_log('[dishes.php] ' . $e->getMessage());
    $cfg = require __DIR__ . '/../config/config.php';
    $detail = ($cfg['app_env'] ?? '') === 'development' ? ' (' . $e->getMessage() . ')' : '';
    if ($e->getCode() === '23000') {
        json_error('Opération refusée par la base de données (doublon ou plat déjà utilisé dans des commandes)' . $detail, 409);
    }
    json_error('Erreur base de données lors de l\'opération sur les plats.' . $detail, 500);
}
