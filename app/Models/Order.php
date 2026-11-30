<?php

namespace App\Models;

use App\Core\Database;
use Exception;

/**
 * DINEMANAGER — MODÈLE COMMANDE (TABLE 'commande')
 */
class Order
{
    /**
     * Liste les commandes avec leurs lignes et filtres dynamiques
     */
    public static function getAll(array $filters, ?array $authUser): array
    {
        $pdo = Database::getPdo();
        $userRole = $authUser['role'] ?? null;
        $userId = $authUser['id'] ?? null;

        $statusFilter = $filters['status'] ?? null;
        $tableFilter = $filters['table'] ?? null;
        $serverIdFilter = $filters['serveur_id'] ?? null;
        $cuisinierIdFilter = $filters['cuisinier_id'] ?? null;

        // Confidentialité & portée des commandes (scope=mine ou scope=all)
        $scope = $filters['scope'] ?? $filters['cook_scope'] ?? '';
        if ($userRole === 'cuisinier' && $userId && $scope === 'mine') {
            $cuisinierIdFilter = (int)$userId;
        }
        if ($userRole === 'serveur' && $userId && $scope === 'mine') {
            $serverIdFilter = (int)$userId;
        }

        $sql = '
            SELECT c.*, 
                   t.numero AS table_numero, 
                   t.code_table,
                   u.nom_complet AS serveur_nom,
                   cook.nom_complet AS cuisinier_nom,
                   (SELECT p.methode FROM paiement p WHERE p.commande_id = c.id AND p.statut IN ("confirme","rembourse") ORDER BY p.id DESC LIMIT 1) AS pay_methode,
                   (SELECT p.reference_externe FROM paiement p WHERE p.commande_id = c.id AND p.statut IN ("confirme","rembourse") ORDER BY p.id DESC LIMIT 1) AS pay_ref,
                   (SELECT f.numero_facture FROM facture f WHERE f.commande_id = c.id AND f.type_facture = "commande" ORDER BY f.id DESC LIMIT 1) AS num_facture
            FROM commande c
            JOIN table_resto t ON c.table_resto_id = t.id
            LEFT JOIN utilisateur u ON c.serveur_id = u.id
            LEFT JOIN utilisateur cook ON c.cuisinier_id = cook.id
            WHERE 1=1
        ';
        $params = [];

        if ($statusFilter && $statusFilter !== 'all') {
            $sql .= ' AND c.statut = ? ';
            $params[] = $statusFilter;
        }
        if (!empty($filters['active'])) {
            $sql .= " AND c.statut IN ('en_attente', 'en_preparation', 'prete') ";
        }
        // Critère 4 : La cuisine ne voit QUE les commandes formellement payées
        if ($userRole === 'cuisinier' || !empty($filters['paid_only'])) {
            $sql .= " AND c.statut_paiement = 'paye' ";
        }
        if ($tableFilter) {
            $sql .= ' AND (t.numero = ? OR t.code_table = ?) ';
            $params[] = $tableFilter;
            $params[] = $tableFilter;
        }
        if ($serverIdFilter) {
            $sql .= ' AND c.serveur_id = ? ';
            $params[] = (int)$serverIdFilter;
        }
        if ($cuisinierIdFilter) {
            $sql .= ' AND c.cuisinier_id = ? ';
            $params[] = (int)$cuisinierIdFilter;
        }

        $sql .= ' ORDER BY c.id DESC ';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $orderRows = $stmt->fetchAll();

        if (empty($orderRows)) {
            return [];
        }

        $orderIds = array_column($orderRows, 'id');
        $linesByOrder = OrderLine::getByOrderIds($orderIds);

        return array_map(function ($o) use ($linesByOrder) {
            return [
                'id'              => 'cmd-' . $o['id'],
                'dbId'            => (int)$o['id'],
                'orderNumber'     => $o['numero_commande'],
                'tableId'         => $o['code_table'],
                'tableNumber'     => (int)$o['table_numero'],
                'serverId'        => (int)$o['serveur_id'],
                'serverName'      => $o['serveur_nom'] ?? 'Serveur DineManager',
                'cookId'          => $o['cuisinier_id'] ? (int)$o['cuisinier_id'] : null,
                'cookName'        => $o['cuisinier_nom'] ?? null,
                'status'          => $o['statut'],
                'paymentStatus'   => $o['statut_paiement'] ?? ($o['statut'] === 'payee' ? 'paye' : 'brouillon'),
                'paymentMethod'   => $o['pay_methode'] ?? null,
                'transactionRef'  => $o['pay_ref'] ?? null,
                'invoiceNumber'   => $o['num_facture'] ?? null,
                'createdAt'       => $o['date_creation'],
                'startedAt'       => $o['date_debut_prep'],
                'readyAt'         => $o['date_prete'],
                'servedAt'        => $o['date_servie'],
                'paidAt'          => $o['date_paiement'],
                'sentToCashier'   => (bool)$o['envoye_caisse'],
                'subtotal'        => (float)$o['sous_total'],
                'discountPercent' => (float)$o['remise_pourcent'],
                'discountAmount'  => (float)$o['remise_montant'],
                'total'           => (float)$o['total'],
                'isPaid'          => (($o['statut_paiement'] ?? null) === 'paye' || $o['statut'] === 'payee'),
                'items'           => $linesByOrder[$o['id']] ?? []
            ];
        }, $orderRows);
    }

    /**
     * Crée une nouvelle commande et notifie la cuisine
     */
    public static function create(array $input, ?array $authUser): array
    {
        $pdo = Database::getPdo();
        $tableNum = (int)($input['tableNumber'] ?? $input['table'] ?? 0);
        $tableIdCode = trim((string)($input['tableId'] ?? ('T' . $tableNum)));
        $items = $input['items'] ?? [];
        $serverName = trim((string)($input['serverName'] ?? ''));

        if ($tableNum <= 0 || empty($items)) {
            throw new Exception('Veuillez sélectionner une table et au moins un plat.', 400);
        }

        // Résolution des plats et calcul strict des prix côté serveur
        $resolved = OrderLine::resolveItems($items, true);
        $subtotal = $resolved['subtotal'];
        $total = $resolved['total'];

        $pdo->beginTransaction();
        try {
            $tStmt = $pdo->prepare('SELECT id, numero, statut FROM table_resto WHERE numero = ? OR code_table = ? LIMIT 1');
            $tStmt->execute([$tableNum, $tableIdCode]);
            $table = $tStmt->fetch();

            if (!$table) {
                $pdo->rollBack();
                throw new Exception("Table {$tableNum} introuvable.", 404);
            }

            // Identification stricte du serveur (aucune valeur de secours)
            $serverId = 0;
            if ($authUser && ($authUser['role'] ?? '') === 'serveur') {
                $serverId = (int)$authUser['id'];
            } elseif (!empty($input['serverId'])) {
                $sStmt = $pdo->prepare('SELECT id FROM utilisateur WHERE id = ? AND role = "serveur" AND actif = 1 LIMIT 1');
                $sStmt->execute([(int)$input['serverId']]);
                $serverId = (int)$sStmt->fetchColumn();
            } elseif ($serverName !== '') {
                $sStmt = $pdo->prepare('SELECT id FROM utilisateur WHERE nom_complet LIKE ? AND role = "serveur" AND actif = 1 LIMIT 1');
                $sStmt->execute(['%' . $serverName . '%']);
                $serverId = (int)$sStmt->fetchColumn();
            }

            if ($serverId <= 0) {
                $pdo->rollBack();
                throw new Exception('Serveur introuvable ou non autorisé.', 400);
            }

            $cookId = !empty($input['cookId']) ? (int)$input['cookId'] : null;
            $cookName = null;
            if ($cookId) {
                $cStmt = $pdo->prepare('SELECT nom_complet FROM utilisateur WHERE id = ? AND role = "cuisinier" LIMIT 1');
                $cStmt->execute([$cookId]);
                $cookName = $cStmt->fetchColumn() ?: null;
                if (!$cookName) {
                    $cookId = null;
                }
            }
            if (!$cookId) {
                $cStmt = $pdo->query('SELECT id, nom_complet FROM utilisateur WHERE role = "cuisinier" AND actif = 1 ORDER BY id ASC LIMIT 1');
                $defaultCook = $cStmt->fetch();
                if ($defaultCook) {
                    $cookId = (int)$defaultCook['id'];
                    $cookName = $defaultCook['nom_complet'];
                }
            }

            // Génération sans doublon basée sur l'ID auto-incrémenté
            $tempOrderNumber = 'TMP-' . bin2hex(random_bytes(8));
            $nbCouverts = max(1, (int)($input['nbCouverts'] ?? $input['nb_couverts'] ?? 1));
            $insCmd = $pdo->prepare('
                INSERT INTO commande (numero_commande, table_resto_id, serveur_id, cuisinier_id, statut, nb_couverts, sous_total, total, envoye_caisse)
                VALUES (?, ?, ?, ?, "en_attente", ?, ?, ?, 0)
            ');
            $insCmd->execute([$tempOrderNumber, $table['id'], $serverId, $cookId, $nbCouverts, $subtotal, $total]);
            $orderId = (int)$pdo->lastInsertId();

            $orderNumber = 'CMD-' . str_pad((string)(100 + $orderId), 4, '0', STR_PAD_LEFT);
            $updNum = $pdo->prepare('UPDATE commande SET numero_commande = ? WHERE id = ?');
            $updNum->execute([$orderNumber, $orderId]);

            OrderLine::insertResolvedLines($orderId, $resolved['items']);

            $updTable = $pdo->prepare('UPDATE table_resto SET statut = "occupied" WHERE id = ?');
            $updTable->execute([$table['id']]);

            $notif = $pdo->prepare('
                INSERT INTO notification (role_destinataire, titre, message, commande_id, table_numero, lien, type)
                VALUES ("cuisinier", "Nouvelle commande en cuisine", ?, ?, ?, "cuisine", "order")
            ');
            $notifMsg = "Table {$tableNum} ({$orderNumber}) : " . count($items) . " plat(s) à préparer" . ($cookName ? " (Assigné à {$cookName})" : "") . ".";
            $notif->execute([$notifMsg, $orderId, $tableNum]);

            $pdo->commit();

            return [
                'order_id'     => 'cmd-' . $orderId,
                'db_id'        => $orderId,
                'order_number' => $orderNumber,
                'table_number' => $tableNum,
                'cook_id'      => $cookId,
                'cook_name'    => $cookName
            ];
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($e->getCode() >= 400 && $e->getCode() < 600) {
                throw $e;
            }
            throw new Exception('Erreur lors de la création de la commande : ' . $e->getMessage(), 500);
        }
    }

    /**
     * Met à jour les plats d'une commande existante (ajout à table occupée)
     */
    public static function updateItems(array $input): array
    {
        $pdo = Database::getPdo();
        $rawOrderId = $input['orderId'] ?? $input['id'] ?? '';
        $orderDbId = (int)str_replace('cmd-', '', (string)$rawOrderId);
        $items = $input['items'] ?? [];

        if ($orderDbId <= 0 || empty($items)) {
            throw new Exception('Données de commande invalides.', 400);
        }

        // Résolution des plats et calcul strict des prix côté serveur
        $resolved = OrderLine::resolveItems($items, true);
        $subtotal = $resolved['subtotal'];
        $total = $resolved['total'];

        $pdo->beginTransaction();
        try {
            $cStmt = $pdo->prepare('SELECT * FROM commande WHERE id = ? LIMIT 1');
            $cStmt->execute([$orderDbId]);
            $cmd = $cStmt->fetch();

            if (!$cmd) {
                $pdo->rollBack();
                throw new Exception('Commande introuvable.', 404);
            }

            if (in_array($cmd['statut'], ['payee', 'annulee'], true)) {
                $pdo->rollBack();
                throw new Exception('Cette commande est clôturée : impossible d\'y ajouter des plats.', 409);
            }

            $updCmd = $pdo->prepare('UPDATE commande SET sous_total = ?, total = ? WHERE id = ?');
            $updCmd->execute([$subtotal, $total, $orderDbId]);

            if (in_array($cmd['statut'], ['prete', 'servie'], true)) {
                $pdo->prepare('UPDATE commande SET statut = "en_attente", date_debut_prep = NULL, date_prete = NULL, date_servie = NULL, envoye_caisse = 0 WHERE id = ?')
                    ->execute([$orderDbId]);
                $pdo->prepare('UPDATE table_resto SET statut = "occupied" WHERE id = ?')
                    ->execute([$cmd['table_resto_id']]);
            }

            OrderLine::deleteByOrderId($orderDbId);
            OrderLine::insertResolvedLines($orderDbId, $resolved['items']);

            $notif = $pdo->prepare('
                INSERT INTO notification (role_destinataire, titre, message, commande_id, table_numero, lien, type)
                VALUES ("cuisinier", "Complément de commande", ?, ?, ?, "cuisine", "order")
            ');
            $notifMsg = "Des plats ont été ajoutés sur {$cmd['numero_commande']}.";
            $notif->execute([$notifMsg, $orderDbId, $cmd['table_resto_id']]);

            $pdo->commit();
            return ['order_number' => $cmd['numero_commande']];
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($e->getCode() >= 400 && $e->getCode() < 600) {
                throw $e;
            }
            throw new Exception('Erreur lors de la mise à jour des plats : ' . $e->getMessage(), 500);
        }
    }

    /**
     * Met à jour le statut d'une commande et synchronise table + notifications
     */
    public static function updateStatus(string $rawOrderId, string $newStatus): void
    {
        $pdo = Database::getPdo();
        $orderDbId = (int)str_replace('cmd-', '', $rawOrderId);
        $validStatuses = ['en_attente', 'en_preparation', 'prete', 'servie', 'payee', 'annulee'];

        if ($orderDbId <= 0 || !in_array($newStatus, $validStatuses, true)) {
            throw new Exception('Statut ou commande invalide.', 400);
        }

        $cStmt = $pdo->prepare('
            SELECT c.*, t.numero AS table_numero, t.id AS table_id
            FROM commande c
            JOIN table_resto t ON c.table_resto_id = t.id
            WHERE c.id = ? LIMIT 1
        ');
        $cStmt->execute([$orderDbId]);
        $cmd = $cStmt->fetch();

        if (!$cmd) {
            throw new Exception('Commande introuvable.', 404);
        }

        $pdo->beginTransaction();
        try {
            if ($newStatus === 'en_preparation') {
                $stmt = $pdo->prepare('UPDATE commande SET statut = "en_preparation", date_debut_prep = NOW() WHERE id = ?');
                $stmt->execute([$orderDbId]);

                $notif = $pdo->prepare('
                    INSERT INTO notification (role_destinataire, titre, message, commande_id, table_numero, lien, type)
                    VALUES ("serveur", "Commande en cuisson", ?, ?, ?, "commandes", "prep")
                ');
                $notif->execute(["Préparation débutée en cuisine pour {$cmd['numero_commande']} (Table {$cmd['table_numero']}).", $orderDbId, $cmd['table_numero']]);
            } elseif ($newStatus === 'prete') {
                $stmt = $pdo->prepare('UPDATE commande SET statut = "prete", date_prete = NOW() WHERE id = ?');
                $stmt->execute([$orderDbId]);

                $tUpd = $pdo->prepare("UPDATE table_resto SET statut = 'ready' WHERE id = ?");
                $tUpd->execute([$cmd['table_id']]);

                $notif = $pdo->prepare('
                    INSERT INTO notification (role_destinataire, titre, message, commande_id, table_numero, lien, type)
                    VALUES ("serveur", "Commande prête à servir !", ?, ?, ?, "commandes", "ready")
                ');
                $notif->execute(["Bons chauds pour Table {$cmd['table_numero']} ({$cmd['numero_commande']}). À apporter en salle !", $orderDbId, $cmd['table_numero']]);
            } elseif ($newStatus === 'servie') {
                $stmt = $pdo->prepare('UPDATE commande SET statut = "servie", date_servie = NOW() WHERE id = ?');
                $stmt->execute([$orderDbId]);

                $tUpd = $pdo->prepare("UPDATE table_resto SET statut = 'occupied' WHERE id = ?");
                $tUpd->execute([$cmd['table_id']]);
            } elseif ($newStatus === 'annulee') {
                $stmt = $pdo->prepare('UPDATE commande SET statut = "annulee" WHERE id = ?');
                $stmt->execute([$orderDbId]);

                $tUpd = $pdo->prepare("UPDATE table_resto SET statut = 'free' WHERE id = ?");
                $tUpd->execute([$cmd['table_id']]);
            }

            $pdo->commit();
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw new Exception('Erreur lors de la mise à jour du statut : ' . $e->getMessage(), 500);
        }
    }

    /**
     * Transmet une commande servie à la file de caisse
     */
    public static function sendToCashier(string $rawOrderId): string
    {
        $pdo = Database::getPdo();
        $orderDbId = (int)str_replace('cmd-', '', $rawOrderId);

        $stmt = $pdo->prepare('
            SELECT c.*, t.numero AS table_numero 
            FROM commande c 
            JOIN table_resto t ON c.table_resto_id = t.id 
            WHERE c.id = ? LIMIT 1
        ');
        $stmt->execute([$orderDbId]);
        $cmd = $stmt->fetch();

        if (!$cmd) {
            throw new Exception('Commande introuvable.', 404);
        }

        $upd = $pdo->prepare('UPDATE commande SET envoye_caisse = 1 WHERE id = ?');
        $upd->execute([$orderDbId]);

        $notif = $pdo->prepare('
            INSERT INTO notification (role_destinataire, titre, message, commande_id, table_numero, lien, type)
            VALUES ("gerant", "Nouvelle commande à encaisser", ?, ?, ?, "caisse", "bill")
        ');
        $notifMsg = "Table {$cmd['table_numero']} ({$cmd['numero_commande']}) - Total : " . number_format((float)$cmd['total'], 0, ',', ' ') . " FCFA.";
        $notif->execute([$notifMsg, $orderDbId, $cmd['table_numero']]);

        return $cmd['numero_commande'];
    }

    /**
     * Assigne un cuisinier à une commande
     */
    public static function assignCook(string $rawOrderId, int $cookId): array
    {
        $pdo = Database::getPdo();
        $orderDbId = (int)str_replace('cmd-', '', $rawOrderId);

        if ($orderDbId <= 0) {
            throw new Exception('ID de commande manquant ou invalide.', 400);
        }

        $cStmt = $pdo->prepare('SELECT id, numero_commande FROM commande WHERE id = ? LIMIT 1');
        $cStmt->execute([$orderDbId]);
        $cmd = $cStmt->fetch();
        if (!$cmd) {
            throw new Exception('Commande introuvable.', 404);
        }

        $cookName = 'Non assigné';
        if ($cookId > 0) {
            $uStmt = $pdo->prepare('SELECT nom_complet FROM utilisateur WHERE id = ? AND role = "cuisinier" LIMIT 1');
            $uStmt->execute([$cookId]);
            $cookName = $uStmt->fetchColumn() ?: 'Cuisinier';
        }

        $upd = $pdo->prepare('UPDATE commande SET cuisinier_id = ? WHERE id = ?');
        $upd->execute([$cookId > 0 ? $cookId : null, $orderDbId]);

        return [
            'order_id'  => $rawOrderId,
            'cook_id'   => $cookId > 0 ? $cookId : null,
            'cook_name' => $cookName
        ];
    }
}
