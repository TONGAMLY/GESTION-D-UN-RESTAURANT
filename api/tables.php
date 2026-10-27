<?php
/**
 * DINEMANAGER — API TABLES & PLAN DE SALLE
 * Gestion des statuts : Libre ('free'), Occupée ('occupied'), Prête à servir ('ready')
 * Les valeurs SQL ENUM correspondent exactement à ces clés.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/response.php';

$pdo = Database::getPdo();
$method = $_SERVER['REQUEST_METHOD'];

// 1. LISTE DES TABLES ET ÉTAT DE SERVICE EN SALLE (GET)
if ($method === 'GET') {
    $stmt = $pdo->query('
        SELECT t.*, 
               c.id AS active_order_id,
               c.numero_commande AS active_order_num,
               c.statut AS order_statut,
               c.total AS order_total,
               c.serveur_id AS active_serveur_id,
               u.nom_complet AS serveur_nom,
               (SELECT COUNT(*) FROM ligne_commande lc WHERE lc.commande_id = c.id) AS items_count
        FROM table_resto t
        LEFT JOIN commande c ON c.table_resto_id = t.id AND c.statut NOT IN ("payee", "annulee")
        LEFT JOIN utilisateur u ON c.serveur_id = u.id
        ORDER BY t.numero ASC
    ');
    $rows = $stmt->fetchAll();

    $tables = array_map(function($r) {
        return [
            'id'           => $r['code_table'],
            'dbId'         => (int)$r['id'],
            'number'       => (int)$r['numero'],
            'capacity'     => (int)$r['capacite'],
            'shape'        => $r['forme'] ?? ('cap-' . $r['capacite']),
            'status'       => $r['statut'], // 'free', 'occupied', 'ready'
            'activeOrderId'=> $r['active_order_id'] ? (int)$r['active_order_id'] : null,
            'activeOrderNum'=> $r['active_order_num'] ?? null,
            'orderStatus'  => $r['order_statut'] ?? null,
            'orderTotal'   => $r['order_total'] ? (float)$r['order_total'] : 0,
            'serverId'     => $r['active_serveur_id'] ? (int)$r['active_serveur_id'] : null,
            'serverName'   => $r['serveur_nom'] ?? 'Serveur DineManager',
            'itemsCount'   => (int)($r['items_count'] ?? 0)
        ];
    }, $rows);

    json_success(['tables' => $tables]);
}

// 2. MISE À JOUR DE STATUT D'UNE TABLE (POST / PUT)
if ($method === 'POST') {
    $input = get_json_input();
    $tableCode = trim($input['table_code'] ?? $input['id'] ?? '');
    $newStatus = trim($input['status'] ?? '');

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
