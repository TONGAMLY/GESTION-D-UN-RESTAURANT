<?php

namespace App\Models;

use App\Core\Database;
use Exception;

/**
 * DINEMANAGER — MODÈLE FACTURE & ENCAISSEMENT (TABLE 'facture')
 */
class Invoice
{
    /**
     * Vérifie le mot de passe d'un gérant actif pour approuver une remise > 10%
     */
    public static function verifyManagerPassword(string $password): bool
    {
        $pdo = Database::getPdo();
        foreach ($pdo->query("SELECT mot_de_passe FROM utilisateur WHERE role = 'gerant' AND actif = 1")->fetchAll() as $g) {
            if ($password !== '' && password_verify($password, $g['mot_de_passe'])) {
                return true;
            }
        }
        return false;
    }

    /**
     * Liste les commandes en attente d'encaissement
     */
    public static function getPendingOrders(): array
    {
        $pdo = Database::getPdo();
        $stmt = $pdo->query('
            SELECT c.*, 
                   t.numero AS table_numero, 
                   t.code_table, 
                   u.nom_complet AS serveur_nom
            FROM commande c
            JOIN table_resto t ON c.table_resto_id = t.id
            LEFT JOIN utilisateur u ON c.serveur_id = u.id
            WHERE (c.envoye_caisse = 1 OR c.statut = "servie")
              AND c.statut != "payee" 
              AND c.statut != "annulee"
            ORDER BY c.id ASC
        ');
        $rows = $stmt->fetchAll();

        if (empty($rows)) {
            return [];
        }

        $orderIds = array_column($rows, 'id');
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
                'id'    => $line['code_plat'],
                'name'  => $line['plat_nom'],
                'qty'   => (int)$line['quantite'],
                'price' => (float)$line['prix_unitaire'],
                'note'  => $line['note_cuisson'] ?? ''
            ];
        }

        return array_map(function ($r) use ($linesByOrder) {
            return [
                'id'            => 'cmd-' . $r['id'],
                'dbId'          => (int)$r['id'],
                'orderNumber'   => $r['numero_commande'],
                'tableId'       => $r['code_table'],
                'tableNumber'   => (int)$r['table_numero'],
                'serverName'    => $r['serveur_nom'] ?? 'Serveur DineManager',
                'status'        => $r['statut'],
                'createdAt'     => $r['date_creation'],
                'sentToCashier' => true,
                'subtotal'      => (float)$r['sous_total'],
                'total'         => (float)$r['total'],
                'items'         => $linesByOrder[$r['id']] ?? []
            ];
        }, $rows);
    }

    /**
     * Traite l'encaissement d'une commande, génère la facture et libère la table
     */
    public static function processPayment(array $input, int $caissierId, bool $managerApproval): array
    {
        $pdo = Database::getPdo();
        $rawOrderId = $input['orderId'] ?? $input['id'] ?? '';
        $orderDbId = (int)str_replace('cmd-', '', (string)$rawOrderId);
        $paymentMethod = $input['paymentMethod'] ?? 'especes';
        $discountPct = min(100, max(0, (float)($input['discountPercent'] ?? 0)));
        $amountReceived = (float)($input['amountReceived'] ?? 0);
        $clientEmail = trim((string)($input['clientEmail'] ?? ''));

        if ($discountPct > 10 && !$managerApproval) {
            throw new Exception('Une remise supérieure à 10% requiert obligatoirement la validation du gérant.', 403);
        }

        $pdo->beginTransaction();
        $stmt = $pdo->prepare('
            SELECT c.*, t.numero AS table_numero, t.id AS table_id
            FROM commande c
            JOIN table_resto t ON c.table_resto_id = t.id
            WHERE c.id = ? LIMIT 1 FOR UPDATE
        ');
        $stmt->execute([$orderDbId]);
        $cmd = $stmt->fetch();

        if (!$cmd) {
            $pdo->rollBack();
            throw new Exception('Commande introuvable.', 404);
        }

        if ($cmd['statut'] === 'payee') {
            $pdo->rollBack();
            throw new Exception('Cette commande a déjà été réglée et clôturée.', 409);
        }
        if ($cmd['statut'] === 'annulee') {
            $pdo->rollBack();
            throw new Exception('Cette commande a été annulée : encaissement impossible.', 409);
        }
        if ($cmd['statut'] !== 'servie' && (int)$cmd['envoye_caisse'] !== 1) {
            $pdo->rollBack();
            throw new Exception("Cette commande n'a pas encore été servie ni transmise à la caisse.", 409);
        }

        $subtotal = (float)$cmd['sous_total'];
        $discountAmount = round(($subtotal * $discountPct) / 100);
        $totalNet = max(0, $subtotal - $discountAmount);

        $changeReturned = 0;
        if ($paymentMethod === 'especes') {
            if ($amountReceived < $totalNet) {
                $pdo->rollBack();
                throw new Exception(
                    'Montant reçu insuffisant (' . number_format($amountReceived, 0, ',', ' ') . ' FCFA). Montant attendu : ' . number_format($totalNet, 0, ',', ' ') . ' FCFA.',
                    400
                );
            }
            $changeReturned = max(0, $amountReceived - $totalNet);
        } else {
            $amountReceived = $totalNet;
        }

        try {
            $invoiceNum = 'FACT-' . date('Y') . '-' . str_pad((string)$orderDbId, 5, '0', STR_PAD_LEFT);
            $txnRef = 'TXN-' . random_int(100000, 999999);

            $taxePct = (float)($pdo->query("SELECT valeur FROM parametre WHERE cle = 'taux_taxe'")->fetchColumn() ?: 0);
            $taxeMontant = round(($subtotal - $discountAmount) * $taxePct / 100, 2);

            $insFact = $pdo->prepare('
                INSERT INTO facture (
                    numero_facture, commande_id, caissier_id, sous_total,
                    remise_pourcent, remise_montant, accord_gerant_remise,
                    taxe_pourcent, taxe_montant, total_net,
                    mode_paiement, statut, montant_recu, monnaie_rendue,
                    reference_transaction, client_email, date_facturation, date_paiement
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "payee", ?, ?, ?, ?, NOW(), NOW())
            ');
            $insFact->execute([
                $invoiceNum, $orderDbId, $caissierId, $subtotal,
                $discountPct, $discountAmount, $discountPct > 10 ? 1 : 0,
                $taxePct, $taxeMontant, $totalNet,
                $paymentMethod, $amountReceived, $changeReturned,
                $txnRef, $clientEmail ?: null
            ]);

            $updCmd = $pdo->prepare('
                UPDATE commande 
                SET statut = "payee", 
                    remise_pourcent = ?, 
                    remise_montant = ?, 
                    total = ?, 
                    date_paiement = NOW() 
                WHERE id = ?
            ');
            $updCmd->execute([$discountPct, $discountAmount, $totalNet, $orderDbId]);

            $updTable = $pdo->prepare("UPDATE table_resto SET statut = 'free' WHERE id = ?");
            $updTable->execute([$cmd['table_id']]);

            $notifG = $pdo->prepare('
                INSERT INTO notification (role_destinataire, titre, message, commande_id, table_numero, lien, type)
                VALUES ("gerant", "Paiement confirmé", ?, ?, ?, "historique", "payment")
            ');
            $notifG->execute([
                "La commande {$cmd['numero_commande']} (Table {$cmd['table_numero']}) a été encaissée : " . number_format($totalNet, 0, ',', ' ') . ' FCFA.',
                $orderDbId,
                $cmd['table_numero']
            ]);

            $notifS = $pdo->prepare('
                INSERT INTO notification (role_destinataire, titre, message, commande_id, table_numero, lien, type)
                VALUES ("serveur", "Table libérée", ?, ?, ?, "serveur", "free")
            ');
            $notifS->execute([
                "La Table {$cmd['table_numero']} est payée et désormais disponible pour de nouveaux clients.",
                $orderDbId,
                $cmd['table_numero']
            ]);

            $pdo->commit();

            return [
                'data' => [
                    'order_id'        => $rawOrderId,
                    'invoice_number'  => $invoiceNum,
                    'transaction_ref' => $txnRef,
                    'total_net'       => $totalNet,
                    'subtotal'        => $subtotal,
                    'discount_amount' => $discountAmount,
                    'amount_received' => $amountReceived,
                    'change_returned' => $changeReturned,
                    'payment_method'  => $paymentMethod,
                    'table_number'    => $cmd['table_numero']
                ],
                'message' => "Encaissement de la commande {$cmd['numero_commande']} validé avec succès. Table {$cmd['table_numero']} libérée."
            ];
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw new Exception("Erreur lors de l'enregistrement de l'encaissement : " . $e->getMessage(), 500);
        }
    }
}
