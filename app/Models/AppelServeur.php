<?php

namespace App\Models;

use App\Core\Database;
use Exception;

/**
 * DINEMANAGER v2 — MODÈLE APPEL SERVEUR (TABLE 'appel_serveur')
 * Permet au client de solliciter l'aide d'un serveur depuis la borne ou la tablette (Critère 15).
 */
class AppelServeur
{
    /**
     * Enregistre un nouvel appel serveur pour une table donnée.
     * Évite les doublons d'appels non encore traités pour la même table (dans les 60 dernières secondes).
     */
    public static function creer(int $tableId, ?int $sessionId = null): array
    {
        if ($tableId <= 0) {
            throw new Exception("Identifiant de table invalide.", 400);
        }

        $pdo = Database::getPdo();

        // Vérifier s'il y a déjà un appel en attente pour cette table créé il y a moins de 2 minutes
        $stmtCheck = $pdo->prepare("
            SELECT id, cree_a, TIMESTAMPDIFF(SECOND, cree_a, NOW()) AS sec_ecoulees
            FROM appel_serveur
            WHERE table_resto_id = ? AND traite_a IS NULL
            ORDER BY id DESC
            LIMIT 1
        ");
        $stmtCheck->execute([$tableId]);
        $existant = $stmtCheck->fetch();

        if ($existant && (int)$existant['sec_ecoulees'] < 120) {
            return [
                'id'       => (int)$existant['id'],
                'nouveau'  => false,
                'message'  => "Un serveur a déjà été averti et arrive à votre table."
            ];
        }

        $stmt = $pdo->prepare("
            INSERT INTO appel_serveur (table_resto_id, session_id, cree_a)
            VALUES (?, ?, NOW())
        ");
        $stmt->execute([$tableId, $sessionId]);
        $id = (int)$pdo->lastInsertId();

        return [
            'id'      => $id,
            'nouveau' => true,
            'message' => "Votre demande a été transmise. Un serveur arrive immédiatement."
        ];
    }

    /**
     * Liste les appels serveur en attente de traitement (non traités)
     */
    public static function listerEnAttente(): array
    {
        $pdo = Database::getPdo();
        $sql = "
            SELECT a.id, a.table_resto_id, a.session_id, a.cree_a,
                   t.code_table, t.numero AS table_numero, t.zone,
                   TIMESTAMPDIFF(SECOND, a.cree_a, NOW()) AS secondes_attente,
                   u.nom_complet AS pris_en_charge_nom
            FROM appel_serveur a
            JOIN table_resto t ON t.id = a.table_resto_id
            LEFT JOIN utilisateur u ON u.id = a.pris_en_charge_par
            WHERE a.traite_a IS NULL
            ORDER BY a.cree_a ASC
        ";
        $stmt = $pdo->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Prise en charge d'un appel par un serveur
     */
    public static function prendreEnCharge(int $appelId, int $serveurId): bool
    {
        $pdo = Database::getPdo();
        $stmt = $pdo->prepare("
            UPDATE appel_serveur
            SET pris_en_charge_par = ?
            WHERE id = ? AND traite_a IS NULL
        ");
        $stmt->execute([$serveurId, $appelId]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Marque un appel comme traité / résolu
     */
    public static function traiter(int $appelId): bool
    {
        $pdo = Database::getPdo();
        $stmt = $pdo->prepare("UPDATE appel_serveur SET traite_a = NOW() WHERE id = ?");
        $stmt->execute([$appelId]);
        return $stmt->rowCount() > 0;
    }
}
