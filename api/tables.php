<?php
/**
 * DINEMANAGER — API TABLES & PLAN DE SALLE
 * Gestion complète du plan de salle (CRUD) & statuts en temps réel :
 * Libre ('free'), Occupée ('occupied'), Prête à servir ('ready')
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/response.php';
require_once __DIR__ . '/../config/database.php';

$pdo = Database::getPdo();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

// Vérification de la présence de la colonne `zone`
$hasZoneCol = false;
try {
    $colCheck = $pdo->query("SHOW COLUMNS FROM table_resto LIKE 'zone'")->fetch();
    $hasZoneCol = !empty($colCheck);
} catch (Exception $e) {}

// 1. LISTE DES TABLES ET ÉTAT DE SERVICE EN SALLE (GET)
if ($method === 'GET' && empty($action)) {
    $zoneSelect = $hasZoneCol ? 't.zone,' : "'Salle Principale' AS zone,";
    $sql = "
        SELECT t.*, 
               $zoneSelect
               c.id AS active_order_id,
               c.numero_commande AS active_order_num,
               c.statut AS order_statut,
               c.total AS order_total,
               c.serveur_id AS active_serveur_id,
               u.nom_complet AS serveur_nom,
               (SELECT COUNT(*) FROM ligne_commande lc WHERE lc.commande_id = c.id) AS items_count
        FROM table_resto t
        LEFT JOIN commande c ON c.table_resto_id = t.id AND c.statut NOT IN ('payee', 'annulee')
        LEFT JOIN utilisateur u ON c.serveur_id = u.id
        WHERE t.actif = 1
        ORDER BY t.numero ASC
    ";
    $stmt = $pdo->query($sql);
    $rows = $stmt->fetchAll();

    $tables = array_map(function($r) {
        return [
            'id'             => $r['code_table'],
            'dbId'           => (int)$r['id'],
            'number'         => (int)$r['numero'],
            'capacity'       => (int)$r['capacite'],
            'shape'          => $r['forme'] ?? ('cap-' . $r['capacite']),
            'zone'           => $r['zone'] ?? 'Salle Principale',
            'status'         => $r['statut'], // 'free', 'occupied', 'ready'
            'activeOrderId'  => $r['active_order_id'] ? ('cmd-' . $r['active_order_id']) : null,
            'activeOrderDbId'=> $r['active_order_id'] ? (int)$r['active_order_id'] : null,
            'activeOrderNum' => $r['active_order_num'] ?? null,
            'orderStatus'    => $r['order_statut'] ?? null,
            'orderTotal'     => $r['order_total'] ? (float)$r['order_total'] : 0,
            'serverId'       => $r['active_serveur_id'] ? (int)$r['active_serveur_id'] : null,
            'serverName'     => $r['serveur_nom'] ?? 'Serveur DineManager',
            'itemsCount'     => (int)($r['items_count'] ?? 0)
        ];
    }, $rows);

    json_success(['tables' => $tables]);
}

// 2. CRÉATION OU MODIFICATION D'UNE TABLE (POST action=save)
if ($action === 'save') {
    $input = get_json_input();
    $tableIdCode = trim($input['id'] ?? '');
    $number = (int)($input['number'] ?? $input['numero'] ?? 0);
    $capacity = max(1, (int)($input['capacity'] ?? $input['capacite'] ?? 4));
    $shape = trim($input['shape'] ?? $input['forme'] ?? 'carree');
    $zone = trim($input['zone'] ?? 'Salle Principale');
    $status = trim($input['status'] ?? $input['statut'] ?? 'free');

    if (!in_array($status, ['free', 'occupied', 'ready'], true)) {
        $status = 'free';
    }

    if ($number <= 0) {
        json_error('Le numéro de table doit être un entier supérieur à 0.', 400);
    }

    // Vérifier si la table existe déjà (par code_table ou numéro)
    $stmt = $pdo->prepare('SELECT id, code_table, numero FROM table_resto WHERE code_table = ? OR numero = ? LIMIT 1');
    $stmt->execute([$tableIdCode, $number]);
    $existing = $stmt->fetch();

    if ($existing) {
        // Mise à jour
        if ($hasZoneCol) {
            $upd = $pdo->prepare('UPDATE table_resto SET numero = ?, capacite = ?, forme = ?, zone = ?, statut = ?, actif = 1 WHERE id = ?');
            $upd->execute([$number, $capacity, $shape, $zone, $status, $existing['id']]);
        } else {
            $upd = $pdo->prepare('UPDATE table_resto SET numero = ?, capacite = ?, forme = ?, statut = ?, actif = 1 WHERE id = ?');
            $upd->execute([$number, $capacity, $shape, $status, $existing['id']]);
        }
        json_success([
            'id'       => $existing['code_table'],
            'number'   => $number,
            'capacity' => $capacity,
            'status'   => $status
        ], "Table {$number} mise à jour avec succès.");
    } else {
        // Nouvelle table
        $newCode = !empty($tableIdCode) ? $tableIdCode : ('T' . $number);
        if ($hasZoneCol) {
            $ins = $pdo->prepare('INSERT INTO table_resto (code_table, numero, capacite, forme, zone, statut, actif) VALUES (?, ?, ?, ?, ?, ?, 1)');
            $ins->execute([$newCode, $number, $capacity, $shape, $zone, $status]);
        } else {
            $ins = $pdo->prepare('INSERT INTO table_resto (code_table, numero, capacite, forme, statut, actif) VALUES (?, ?, ?, ?, ?, 1)');
            $ins->execute([$newCode, $number, $capacity, $shape, $status]);
        }
        json_success([
            'id'       => $newCode,
            'number'   => $number,
            'capacity' => $capacity,
            'status'   => $status
        ], "Table {$number} ajoutée au plan de salle.");
    }
}

// 3. SUPPRESSION / DÉSACTIVATION D'UNE TABLE (POST action=delete)
if ($action === 'delete') {
    $input = get_json_input();
    $tableCode = trim($input['id'] ?? $input['table_code'] ?? '');
    $tableNum = (int)($input['number'] ?? 0);

    $stmt = $pdo->prepare('SELECT id, code_table, numero FROM table_resto WHERE code_table = ? OR numero = ? LIMIT 1');
    $stmt->execute([$tableCode, $tableNum ?: (int)$tableCode]);
    $table = $stmt->fetch();

    if (!$table) {
        json_error('Table introuvable.', 404);
    }

    // Vérifier si une commande active est en cours
    $chk = $pdo->prepare("SELECT COUNT(*) FROM commande WHERE table_resto_id = ? AND statut NOT IN ('payee', 'annulee')");
    $chk->execute([$table['id']]);
    if ($chk->fetchColumn() > 0) {
        json_error("Impossible de supprimer la Table {$table['numero']} : une commande est actuellement en cours.", 409);
    }

    // Soft delete ou suppression
    $del = $pdo->prepare('UPDATE table_resto SET actif = 0 WHERE id = ?');
    $del->execute([$table['id']]);

    json_success([], "Table {$table['numero']} retirée du plan de salle.");
}

// 4. MISE À JOUR DU STATUT D'UNE TABLE (POST status ou action=status)
if ($method === 'POST') {
    $input = get_json_input();
    $tableCode = trim($input['table_code'] ?? $input['id'] ?? '');
    $newStatus = trim($input['status'] ?? $input['statut'] ?? '');

    if (empty($tableCode) || !in_array($newStatus, ['free', 'occupied', 'ready'], true)) {
        json_error("Paramètres invalides (statut attendu: 'free', 'occupied', 'ready').", 400);
    }

    $stmt = $pdo->prepare('UPDATE table_resto SET statut = ? WHERE code_table = ? OR numero = ?');
    $stmt->execute([$newStatus, $tableCode, (int)$tableCode]);

    json_success([
        'table'  => $tableCode,
        'status' => $newStatus
    ], "Statut de la table {$tableCode} mis à jour : {$newStatus}.");
}

json_error('Méthode non autorisée.', 405);
