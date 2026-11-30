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
            SELECT lc.*, p.nom AS plat_nom, p.code_plat, p.temps_prep_min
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
                'lineId'      => (int)$line['id'],
                'id'          => $line['code_plat'],
                'dishId'      => (int)$line['plat_id'],
                'name'        => $line['nom_plat_copie'] ?: $line['plat_nom'],
                'poste'       => $line['poste'] ?? 'cuisine',
                'statutLigne' => $line['statut_ligne'] ?? 'a_preparer',
                'prepTimeMin' => (int)($line['temps_prep_min'] ?? 15),
                'qty'         => (int)$line['quantite'],
                'price'       => (float)$line['prix_unitaire'],
                'note'        => $line['note_cuisson'] ?? ''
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
     * Valide les plats en base, lit leurs prix officiels et calcule le total côté serveur.
     * Ignore tout prix ou total transmis par le navigateur.
     */
    public static function resolveItems(array $items, bool $useDishId = true): array
    {
        $pdo = Database::getPdo();
        $resolved = [];
        $subtotal = 0.0;

        foreach ($items as $item) {
            $dishCode = trim((string)($item['id'] ?? $item['code'] ?? ''));
            $dishId = !empty($item['dishId']) ? (int)$item['dishId'] : 0;
            $dishName = trim((string)($item['name'] ?? ''));
            $qty = max(1, (int)($item['qty'] ?? 1));
            $note = trim((string)($item['note'] ?? ''));

            $plat = null;
            if ($useDishId && $dishId > 0) {
                $pStmt = $pdo->prepare('SELECT id, nom, prix, disponible, actif FROM plat WHERE id = ? LIMIT 1');
                $pStmt->execute([$dishId]);
                $plat = $pStmt->fetch();
            }
            if (!$plat && ($dishCode !== '' || $dishName !== '')) {
                $pStmt = $pdo->prepare('SELECT id, nom, prix, disponible, actif FROM plat WHERE code_plat = ? OR nom = ? LIMIT 1');
                $pStmt->execute([$dishCode, $dishName]);
                $plat = $pStmt->fetch();
            }

            if (!$plat) {
                throw new \Exception('Plat introuvable dans la carte.', 400);
            }
            if ((int)$plat['actif'] !== 1 || (int)$plat['disponible'] !== 1) {
                throw new \Exception("Le plat « {$plat['nom']} » est actuellement indisponible.", 400);
            }

            $unitPrice = (float)$plat['prix'];
            $lineTotal = $unitPrice * $qty;
            $subtotal += $lineTotal;

            $resolved[] = [
                'plat_id'       => (int)$plat['id'],
                'quantite'      => $qty,
                'prix_unitaire' => $unitPrice,
                'total_ligne'   => $lineTotal,
                'note_cuisson'  => $note,
            ];
        }

        return [
            'items'    => $resolved,
            'subtotal' => $subtotal,
            'total'    => $subtotal,
        ];
    }

    /**
     * Insère des lignes déjà résolues et tarifées côté serveur
     */
    public static function insertResolvedLines(int $orderId, array $resolvedItems): void
    {
        $pdo = Database::getPdo();
        $insLine = $pdo->prepare('
            INSERT INTO ligne_commande (commande_id, plat_id, quantite, prix_unitaire, total_ligne, note_cuisson)
            VALUES (?, ?, ?, ?, ?, ?)
        ');

        foreach ($resolvedItems as $line) {
            $insLine->execute([
                $orderId,
                $line['plat_id'],
                $line['quantite'],
                $line['prix_unitaire'],
                $line['total_ligne'],
                $line['note_cuisson'],
            ]);
        }
    }

    /**
     * Insère les lignes d'une commande (avec résolution et tarification côté serveur)
     */
    public static function insertForOrder(int $orderId, array $items, bool $useDishId = true): void
    {
        $resolved = self::resolveItems($items, $useDishId);
        self::insertResolvedLines($orderId, $resolved['items']);
    }
}
