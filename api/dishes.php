<?php
/**
 * DINEMANAGER — API MENU & GESTION DES PLATS
 * Gestion de la carte, des catégories, recherche en direct AJAX et rupture de stock
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/response.php';

$pdo = Database::getPdo();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

// 1. OBTENIR LE MENU ET LES CATÉGORIES (GET - AVEC RECHERCHE EN DIRECT AJAX)
if ($method === 'GET' && empty($action)) {
    // Catégories
    $catStmt = $pdo->query('SELECT * FROM categorie ORDER BY ordre_affichage ASC');
    $categories = $catStmt->fetchAll();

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
    $notifStmt->execute(['serveur', $title, $msg, 'prise-commande.php', $newAvailable ? 'info' : 'warning']);

    json_success([
        'dish_id'   => $dish['code_plat'],
        'available' => (bool)$newAvailable,
        'name'      => $dish['nom']
    ], $msg);
}

// 3. CRÉATION / MODIFICATION D'UN PLAT (POST)
if ($action === 'save') {
    $input = get_json_input();
    $id = (int)($input['dbId'] ?? $input['id'] ?? 0);
    $name = trim($input['name'] ?? '');
    $price = (float)($input['price'] ?? 0);
    $catCode = trim($input['category'] ?? '');
    $desc = trim($input['desc'] ?? '');
    $prepMin = (int)($input['prepTimeMin'] ?? 15);
    $origin = trim($input['origin'] ?? 'Cameroun');
    $image = trim($input['image'] ?? 'assets/img/dishes/dish_01.jpg');

    if (empty($name) || $price <= 0) {
        json_error('Nom du plat et prix valide obligatoires.', 400);
    }

    // Recherche ID catégorie
    $cStmt = $pdo->prepare('SELECT id FROM categorie WHERE code = ? LIMIT 1');
    $cStmt->execute([$catCode]);
    $catId = $cStmt->fetchColumn() ?: 1;

    if ($id > 0) {
        $stmt = $pdo->prepare('
            UPDATE plat SET nom = ?, prix = ?, categorie_id = ?, description = ?, temps_prep_min = ?, origine = ?, image = ?
            WHERE id = ?
        ');
        $stmt->execute([$name, $price, $catId, $desc, $prepMin, $origin, $image, $id]);
        json_success(['id' => $id], 'Plat modifié avec succès.');
    } else {
        $code = 'dish-' . time();
        $stmt = $pdo->prepare('
            INSERT INTO plat (categorie_id, code_plat, nom, description, prix, temps_prep_min, origine, disponible, image)
            VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?)
        ');
        $stmt->execute([$catId, $code, $name, $desc, $price, $prepMin, $origin, $image]);
        json_success(['code' => $code, 'id' => $pdo->lastInsertId()], 'Nouveau plat ajouté au menu.');
    }
}

// 4. SUPPRESSION D'UN PLAT AVEC VÉRIFICATION (POST)
if ($action === 'delete') {
    $input = get_json_input();
    $dishId = trim($input['dish_id'] ?? $input['id'] ?? '');

    $stmt = $pdo->prepare('SELECT id, nom FROM plat WHERE code_plat = ? OR id = ? LIMIT 1');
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

    json_success([], "Plat « {$dish['nom']} » supprimé du menu.");
}

json_error('Action non reconnue.', 404);
