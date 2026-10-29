<?php

namespace App\Models;

use App\Core\Database;

/**
 * DINEMANAGER — MODÈLE NOTIFICATION (TABLE 'notification')
 */
class Notification
{
    /**
     * Récupère les 50 dernières notifications pour un rôle donné (ou 'all')
     */
    public static function getByRole(string $role = 'all'): array
    {
        $pdo = Database::getPdo();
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

        return array_map(function ($n) {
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
    }

    /**
     * Marque une notification comme lue
     */
    public static function markRead(string $rawId): void
    {
        $dbId = (int)str_replace('notif-', '', $rawId);
        if ($dbId > 0) {
            $pdo = Database::getPdo();
            $stmt = $pdo->prepare('UPDATE notification SET est_lu = 1 WHERE id = ?');
            $stmt->execute([$dbId]);
        }
    }

    /**
     * Marque toutes les notifications d'un rôle comme lues
     */
    public static function markAllRead(string $role = 'all'): void
    {
        $pdo = Database::getPdo();
        if ($role === 'all') {
            $pdo->query('UPDATE notification SET est_lu = 1');
        } else {
            $stmt = $pdo->prepare('UPDATE notification SET est_lu = 1 WHERE role_destinataire = ? OR role_destinataire = "all"');
            $stmt->execute([$role]);
        }
    }
}
