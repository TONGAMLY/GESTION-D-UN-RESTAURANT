<?php

namespace App\Models;

use App\Core\Database;

/**
 * DINEMANAGER — MODÈLE LIGNE DE COMMANDE (TABLE 'ligne_commande')
 */
class OrderLine
{
    /**
     * Récupère en batch les lignes de commande groupées par commande_id
     */
    public static function getByOrderIds(array $orderIds): array
    {
        if (empty($orderIds)) {
            return [];
        }

        $pdo = Database::getPdo();
        $placeholders = implode(',', array_fill(0, count($orderIds), '?'));

        $lineStmt = $pdo->prepare("
            SELECT lc.*, p.nom AS plat_nom, p.code_plat
            FROM ligne_commande lc
            JOIN plat p ON lc.plat_id = p.id
            WHERE lc.commande_id IN ($placeholders)
            ORDER BY lc.id ASC
        ");
        $lineStmt->execute($orderIds);
        $allLines = $lineStmt->fetchAll();

        $linesByOrder = [];
        foreach ($allLines as $line) {
            $linesByOrder[$line['commande_id']][] = [
                'id'     => $line['code_plat'],
                'dishId' => (int)$line['plat_id'],
                'name'   => $line['plat_nom'],
                'qty'    => (int)$line['quantite'],
                'price'  => (float)$line['prix_unitaire'],
                'note'   => $line['note_cuisson'] ?? ''
            ];
        }

        return $linesByOrder;
    }

    /**
     * Supprime toutes les lignes d'une commande
     */
    public static function deleteByOrderId(int $orderId): void
    {
        $pdo = Database::getPdo();
        $delLines = $pdo->prepare('DELETE FROM ligne_commande WHERE commande_id = ?');
        $delLines->execute([$orderId]);
    }

    /**
     * Insère les lignes d'une commande
     */
    public static function insertForOrder(int $orderId, array $items, bool $useDishId = true): void
    {
        $pdo = Database::getPdo();
        $insLine = $pdo->prepare('
            INSERT INTO ligne_commande (commande_id, plat_id, quantite, prix_unitaire, total_ligne, note_cuisson)
            VALUES (?, ?, ?, ?, ?, ?)
        ');

        foreach ($items as $item) {
            $dishCode = $item['id'] ?? $item['code'] ?? '';
            $dishId = !empty($item['dishId']) ? (int)$item['dishId'] : 0;
            $dishName = $item['name'] ?? '';
            $qty = max(1, (int)($item['qty'] ?? 1));
            $price = (float)($item['price'] ?? 0);
            $note = $item['note'] ?? '';

            $platId = null;
            if ($useDishId && $dishId > 0) {
                $pStmt = $pdo->prepare('SELECT id FROM plat WHERE id = ? LIMIT 1');
                $pStmt->execute([$dishId]);
                $platId = $pStmt->fetchColumn();
            }
            if (!$platId) {
                $pStmt = $pdo->prepare('SELECT id FROM plat WHERE code_plat = ? OR nom = ? LIMIT 1');
                $pStmt->execute([$dishCode, $dishName]);
                $platId = $pStmt->fetchColumn() ?: 1;
            }

            $lineTotal = $price * $qty;
            $insLine->execute([$orderId, $platId, $qty, $price, $lineTotal, $note]);
        }
    }
}
