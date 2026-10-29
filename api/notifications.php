<?php
/**
 * DINEMANAGER — API NOTIFICATIONS TEMPS RÉEL INTER-PROFILS
 * Système de cloche, compteurs d'alertes non lues et synchronisation
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/response.php';
require_once __DIR__ . '/../config/database.php';

$pdo = Database::getPdo();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

// 1. OBTENIR LES NOTIFICATIONS PAR RÔLE (GET)
if ($method === 'GET') {
    $role = $_GET['role'] ?? 'all';
    
    $sql = 'SELECT * FROM notification WHERE 1=1';
    $params = [];
    if ($role !== 'all') {
        $sql .= ' AND (role_destinataire = ? OR role_destinataire = "all")';
        $params[] = $role;
    }
    $sql .= ' ORDER BY id DESC LIMIT 50';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $notifications = array_map(function($n) {
        return [
            'id'          => 'notif-' . $n['id'],
            'dbId'        => (int)$n['id'],
            'targetRole'  => $n['role_destinataire'],
            'title'       => $n['titre'],
            'message'     => $n['message'],
            'orderId'     => $n['commande_id'] ? ('cmd-' . $n['commande_id']) : null,
            'tableNumber' => $n['table_numero'] ? (int)$n['table_numero'] : null,
            'link'        => $n['lien'] ?? '#',
            'createdAt'   => $n['date_creation'],
            'read'        => (bool)$n['est_lu'],
            'type'        => $n['type'] ?? 'info'
        ];
    }, $rows);

    json_success(['notifications' => $notifications]);
}

// 2. MARQUER UNE NOTIFICATION COMME LUE (POST)
if ($action === 'mark_read') {
    $input = get_json_input();
    $rawId = $input['id'] ?? $input['notif_id'] ?? '';
    $dbId = (int)str_replace('notif-', '', $rawId);

    if ($dbId > 0) {
        $stmt = $pdo->prepare('UPDATE notification SET est_lu = 1 WHERE id = ?');
        $stmt->execute([$dbId]);
    }
    json_success([], 'Notification marquée comme lue.');
}

// 3. TOUT MARQUER COMME LU (POST)
if ($action === 'mark_all_read') {
    $input = get_json_input();
    $role = $input['role'] ?? 'all';

    if ($role === 'all') {
        $pdo->query('UPDATE notification SET est_lu = 1');
    } else {
        $stmt = $pdo->prepare('UPDATE notification SET est_lu = 1 WHERE role_destinataire = ? OR role_destinataire = "all"');
        $stmt->execute([$role]);
    }
    json_success([], 'Toutes les notifications ont été marquées comme lues.');
}

json_error('Action non reconnue.', 404);
