<?php

namespace App\Models;

use App\Core\Database;
use Exception;
use PDO;

/**
 * DINEMANAGER v2 — MODÈLE REMISE EXCEPTIONNELLE (TABLE 'remise_exceptionnelle')
 * Traçabilité stricte avec gerant_id, motif et montant réel appliqué (Critère 15).
 * Exclusivement décidée, plafonnée et validée par le gérant.
 */
class RemiseExceptionnelle
{
    /**
     * Retourne le plafond paramétré par le gérant (> 0 et <= 100), ou null si non configuré / désactivé.
     */
    public static function getConfiguredCeilingPct(): ?float
    {
        $raw = SessionTable::getParametreRaw('remise_max_exceptionnelle_pct');
        if ($raw === null) {
            return null;
        }
        $pct = (float)$raw;
        if ($pct <= 0 || $pct > 100) {
            return null;
        }
        return $pct;
    }
    /**
     * Vérifie si un mot de passe correspond à un gérant actif.
     * Renvoie l'ID du gérant si valide, null sinon.
     */
    public static function verifierMotDePasseGerant(string $password): ?int
    {
        if (trim($password) === '') {
            return null;
        }

        $pdo = Database::getPdo();
        $stmt = $pdo->query("SELECT id, mot_de_passe FROM utilisateur WHERE role = 'gerant' AND actif = 1");
        $gerants = $stmt->fetchAll();

        foreach ($gerants as $g) {
            if (password_verify($password, $g['mot_de_passe'])) {
                return (int)$g['id'];
            }
        }

        return null;
    }

    /**
     * Applique formellement une remise exceptionnelle à une commande avec traçabilité gérant.
     *
     * @param int    $commandeId
     * @param int    $gerantId
     * @param string $modeReduction 'pourcent' ou 'montant'
     * @param float  $valeur
     * @param string $motif
     * @return array Résultat de l'application
     * @throws Exception Si commande introuvable ou gérant non autorisé
     */
    public static function appliquer(
        int $commandeId,
        int $gerantId,
        string $modeReduction,
        float $valeur,
        string $motif
    ): array {
        $cleanMotif = trim($motif);
        if ($cleanMotif === '') {
            throw new Exception("Un motif explicite est obligatoire pour toute remise exceptionnelle.", 400);
        }

        if ($valeur <= 0) {
            throw new Exception("La valeur de la remise doit être supérieure à zéro.", 400);
        }

        if (!in_array($modeReduction, ['pourcent', 'montant'], true)) {
            $modeReduction = 'montant';
        }

        $pdo = Database::getPdo();

        // 1. Vérifier que le validateur est un gérant
        $stmtG = $pdo->prepare("SELECT id, nom, prenom, role FROM utilisateur WHERE id = ? AND actif = 1 LIMIT 1");
        $stmtG->execute([$gerantId]);
        $gerant = $stmtG->fetch();

        if (!$gerant || $gerant['role'] !== 'gerant') {
            throw new Exception("Seul un utilisateur avec le rôle 'gerant' peut valider une remise exceptionnelle.", 403);
        }

        // 2. Verrouiller la commande
        $stmtCmd = $pdo->prepare("SELECT * FROM commande WHERE id = ? FOR UPDATE");
        $stmtCmd->execute([$commandeId]);
        $cmd = $stmtCmd->fetch();

        if (!$cmd) {
            throw new Exception("Commande #{$commandeId} introuvable.", 404);
        }

        if (in_array($cmd['statut_paiement'], ['paye', 'rembourse', 'annule'], true)) {
            throw new Exception("Impossible d'appliquer une remise à une commande déjà clôturée ou annulée.", 409);
        }

        $montantBrut = (float)($cmd['montant_brut'] ?: $cmd['sous_total']);
        $maxPct = self::getConfiguredCeilingPct();
        if ($maxPct === null) {
            throw new Exception("La remise exceptionnelle est désactivée : le gérant doit d'abord configurer son plafond dans Paramètres.", 403);
        }

        if ($modeReduction === 'pourcent') {
            if ($valeur > $maxPct) {
                throw new Exception("La remise exceptionnelle ne peut pas dépasser le plafond autorisé ({$maxPct}%).", 400);
            }
            $pct = min($maxPct, max(0.0, $valeur));
            $montantApplique = round(($montantBrut * $pct) / 100, 2);
        } else {
            $maxMontant = round(($montantBrut * $maxPct) / 100, 2);
            if ($montantBrut > 0 && $valeur > $maxMontant) {
                throw new Exception("La remise exceptionnelle ne peut pas dépasser {$maxPct}% du brut (" . number_format($maxMontant, 0, ',', ' ') . " FCFA).", 400);
            }
            $montantApplique = min($montantBrut, max(0.0, $valeur));
        }

        // 3. Enregistrer dans remise_exceptionnelle
        $stmtIns = $pdo->prepare("
            INSERT INTO remise_exceptionnelle (
                commande_id, gerant_id, mode_reduction, valeur, montant_applique, motif, cree_a
            ) VALUES (
                ?, ?, ?, ?, ?, ?, NOW()
            )
        ");
        $stmtIns->execute([
            $commandeId,
            $gerantId,
            $modeReduction,
            $valeur,
            $montantApplique,
            $cleanMotif,
        ]);
        $remiseId = (int)$pdo->lastInsertId();

        // 4. Mettre à jour la commande
        $remiseAuto = (float)($cmd['remise_auto_montant'] ?? 0);
        $remiseCode = (float)($cmd['remise_code_montant'] ?? 0);
        $remiseTotale = $remiseAuto + $remiseCode + $montantApplique;
        $nouveauTotal = max(0.0, $montantBrut - $remiseTotale);

        $stmtUpd = $pdo->prepare("
            UPDATE commande
            SET remise_exc_montant = ?,
                remise_montant     = ?,
                total              = ?
            WHERE id = ?
        ");
        $stmtUpd->execute([$montantApplique, $remiseTotale, $nouveauTotal, $commandeId]);

        // Mettre à jour le montant du paiement en attente (ex: espèces) s'il existe
        $pdo->prepare("
            UPDATE paiement
            SET montant = ?
            WHERE commande_id = ? AND statut = 'initie'
        ")->execute([$nouveauTotal, $commandeId]);

        // 5. Journaliser l'activité (traçabilité audit)
        $pdo->prepare("
            INSERT INTO journal_activite (utilisateur_id, action, entite, id_entite, details, adresse_ip)
            VALUES (?, 'remise_exceptionnelle_appliquee', 'commande', ?, ?, ?)
        ")->execute([
            $gerantId,
            $commandeId,
            "Remise exceptionnelle de " . number_format($montantApplique, 0, ',', ' ') . " FCFA appliquée sur commande {$cmd['numero_commande']} par {$gerant['prenom']} {$gerant['nom']}. Motif : {$cleanMotif}",
            $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
        ]);

        return [
            'id'               => $remiseId,
            'commande_id'      => $commandeId,
            'gerant_id'        => $gerantId,
            'gerant_nom'       => trim($gerant['prenom'] . ' ' . $gerant['nom']),
            'mode_reduction'   => $modeReduction,
            'valeur'           => $valeur,
            'montant_applique' => $montantApplique,
            'motif'            => $cleanMotif,
            'nouveau_total'    => $nouveauTotal,
            'remise_totale'    => $remiseTotale,
        ];
    }

    /**
     * Récupère la remise exceptionnelle associée à une commande (avec informations du gérant).
     */
    public static function getParCommande(int $commandeId): ?array
    {
        $pdo = Database::getPdo();
        $stmt = $pdo->prepare("
            SELECT r.*, u.nom AS gerant_nom, u.prenom AS gerant_prenom, u.email AS gerant_email
            FROM remise_exceptionnelle r
            JOIN utilisateur u ON r.gerant_id = u.id
            WHERE r.commande_id = ?
            ORDER BY r.cree_a DESC
            LIMIT 1
        ");
        $stmt->execute([$commandeId]);
        return $stmt->fetch() ?: null;
    }
}
