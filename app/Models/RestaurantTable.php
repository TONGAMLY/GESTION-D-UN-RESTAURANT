<?php

namespace App\Models;

use App\Core\Database;
use Exception;

/**
 * DINEMANAGER — MODÈLE TABLE & PLAN DE SALLE (TABLE 'table_resto')
 */
class RestaurantTable
{
    /**
     * Vérifie la présence de la colonne facultative `zone`
     */
    public static function hasZoneColumn(): bool
    {
        $pdo = Database::getPdo();
        try {
            $colCheck = $pdo->query("SHOW COLUMNS FROM table_resto LIKE 'zone'")->fetch();
            return !empty($colCheck);
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Liste toutes les tables actives avec l'état de la commande en cours
     */
    public static function getAll(): array
    {
        $pdo = Database::getPdo();
        $hasZoneCol = self::hasZoneColumn();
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

        return array_map(function ($r) {
            return [
                'id'              => $r['code_table'],
                'dbId'            => (int)$r['id'],
                'number'          => (int)$r['numero'],
                'capacity'        => (int)$r['capacite'],
                'shape'           => $r['forme'] ?? ('cap-' . $r['capacite']),
                'zone'            => $r['zone'] ?? 'Salle Principale',
                'status'          => $r['statut'], // 'free', 'occupied', 'ready'
                'activeOrderId'   => $r['active_order_id'] ? ('cmd-' . $r['active_order_id']) : null,
                'activeOrderDbId' => $r['active_order_id'] ? (int)$r['active_order_id'] : null,
                'activeOrderNum'  => $r['active_order_num'] ?? null,
                'orderStatus'     => $r['order_statut'] ?? null,
                'orderTotal'      => $r['order_total'] ? (float)$r['order_total'] : 0,
                'serverId'        => $r['active_serveur_id'] ? (int)$r['active_serveur_id'] : null,
                'serverName'      => $r['serveur_nom'] ?? 'Serveur DineManager',
                'itemsCount'      => (int)($r['items_count'] ?? 0)
            ];
        }, $rows);
    }

    /**
     * Recherche une table par code_table ou numéro
     */
    public static function findByCodeOrNumber(string $code, int $number = 0): ?array
    {
        $pdo = Database::getPdo();
        $stmt = $pdo->prepare('SELECT id, code_table, numero FROM table_resto WHERE code_table = ? OR numero = ? LIMIT 1');
        $stmt->execute([$code, $number]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Crée ou met à jour une table
     */
    public static function save(array $input): array
    {
        $pdo = Database::getPdo();
        $hasZoneCol = self::hasZoneColumn();

        $tableIdCode = trim((string)($input['id'] ?? ''));
        $number = (int)($input['number'] ?? $input['numero'] ?? 0);
        $capacity = max(1, (int)($input['capacity'] ?? $input['capacite'] ?? 4));
        $shape = trim((string)($input['shape'] ?? $input['forme'] ?? 'carree'));
        $zone = trim((string)($input['zone'] ?? 'Salle Principale'));
        $status = trim((string)($input['status'] ?? $input['statut'] ?? 'free'));

        if (!in_array($status, ['free', 'occupied', 'ready'], true)) {
            $status = 'free';
        }

        if ($number <= 0) {
            throw new Exception('Le numéro de table doit être un entier supérieur à 0.', 400);
        }

        $existing = self::findByCodeOrNumber($tableIdCode, $number);

        if ($existing) {
            if ($hasZoneCol) {
                $upd = $pdo->prepare('UPDATE table_resto SET numero = ?, capacite = ?, forme = ?, zone = ?, statut = ?, actif = 1 WHERE id = ?');
                $upd->execute([$number, $capacity, $shape, $zone, $status, $existing['id']]);
            } else {
                $upd = $pdo->prepare('UPDATE table_resto SET numero = ?, capacite = ?, forme = ?, statut = ?, actif = 1 WHERE id = ?');
                $upd->execute([$number, $capacity, $shape, $status, $existing['id']]);
            }

            return [
                'id'       => $existing['code_table'],
                'number'   => $number,
                'capacity' => $capacity,
                'status'   => $status,
                'message'  => "Table {$number} mise à jour avec succès."
            ];
        }

        $newCode = !empty($tableIdCode) ? $tableIdCode : ('T' . $number);
        if ($hasZoneCol) {
            $ins = $pdo->prepare('INSERT INTO table_resto (code_table, numero, capacite, forme, zone, statut, actif) VALUES (?, ?, ?, ?, ?, ?, 1)');
            $ins->execute([$newCode, $number, $capacity, $shape, $zone, $status]);
        } else {
            $ins = $pdo->prepare('INSERT INTO table_resto (code_table, numero, capacite, forme, statut, actif) VALUES (?, ?, ?, ?, ?, 1)');
            $ins->execute([$newCode, $number, $capacity, $shape, $status]);
        }

        return [
            'id'       => $newCode,
            'number'   => $number,
            'capacity' => $capacity,
            'status'   => $status,
            'message'  => "Table {$number} ajoutée au plan de salle."
        ];
    }

    /**
     * Désactive (soft delete) une table si aucune commande active n'est en cours
     */
    public static function delete(string $tableCode, int $tableNum = 0): int
    {
        $pdo = Database::getPdo();
        $table = self::findByCodeOrNumber($tableCode, $tableNum ?: (int)$tableCode);

        if (!$table) {
            throw new Exception('Table introuvable.', 404);
        }

        $chk = $pdo->prepare("SELECT COUNT(*) FROM commande WHERE table_resto_id = ? AND statut NOT IN ('payee', 'annulee')");
        $chk->execute([$table['id']]);
        if ($chk->fetchColumn() > 0) {
            throw new Exception("Impossible de supprimer la Table {$table['numero']} : une commande est actuellement en cours.", 409);
        }

        $del = $pdo->prepare('UPDATE table_resto SET actif = 0 WHERE id = ?');
        $del->execute([$table['id']]);

        return (int)$table['numero'];
    }

    /**
     * Met à jour le statut d'une table ('free', 'occupied', 'ready')
     */
    public static function updateStatus(string $tableCode, string $newStatus): void
    {
        if (empty($tableCode) || !in_array($newStatus, ['free', 'occupied', 'ready'], true)) {
            throw new Exception("Paramètres invalides (statut attendu: 'free', 'occupied', 'ready').", 400);
        }

        $pdo = Database::getPdo();
        $stmt = $pdo->prepare('UPDATE table_resto SET statut = ? WHERE code_table = ? OR numero = ?');
        $stmt->execute([$newStatus, $tableCode, (int)$tableCode]);
    }
}
