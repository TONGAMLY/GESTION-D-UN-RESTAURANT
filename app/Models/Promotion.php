<?php

namespace App\Models;

use App\Core\Database;
use DateTime;
use Exception;
use PDO;

/**
 * DINEMANAGER v2 — MODÈLE PROMOTION (TABLE 'promotion')
 * Gère les promotions automatiques (AUTO_PLAT) et les codes promotionnels (CODE_PROMO).
 * Règle de cumul : Meilleure offre uniquement (Option 1.A).
 * Code promo : Multi-usage global jusqu'au plafond/expiration (Option 2.A).
 */
class Promotion
{
    /**
     * Vérifie si une promotion est temporellement et statutairement valide à un instant donné.
     */
    public static function estValide(array $promo, ?DateTime $dateRef = null): bool
    {
        if (!(bool)($promo['actif'] ?? 0)) {
            return false;
        }

        $now = $dateRef ?: new DateTime();

        // 1. Plafond d'utilisations
        $plafond = $promo['plafond_utilisations'] ?? null;
        if ($plafond !== null && (int)$plafond > 0) {
            $actuelles = (int)($promo['utilisations_actuelles'] ?? 0);
            if ($actuelles >= (int)$plafond) {
                return false;
            }
        }

        // 2. Dates de début et fin
        if (!empty($promo['date_debut'])) {
            $debut = new DateTime($promo['date_debut']);
            if ($now < $debut) {
                return false;
            }
        }
        if (!empty($promo['date_fin'])) {
            $fin = new DateTime($promo['date_fin']);
            if ($now > $fin) {
                return false;
            }
        }

        // 3. Jours de la semaine (1=Lundi ... 7=Dimanche)
        if (!empty($promo['jours_semaine'])) {
            $joursAutorises = array_map('trim', explode(',', strtolower((string)$promo['jours_semaine'])));
            $jourNum = (string)$now->format('N'); // 1 à 7
            $jourCourt = strtolower($now->format('D')); // mon, tue, wed...
            $jourNom = strtolower($now->format('l')); // monday, tuesday...

            $trouve = in_array($jourNum, $joursAutorises, true)
                || in_array($jourCourt, $joursAutorises, true)
                || in_array($jourNom, $joursAutorises, true);

            if (!$trouve) {
                return false;
            }
        }

        // 4. Plage horaire (heure_debut et heure_fin)
        if (!empty($promo['heure_debut']) && !empty($promo['heure_fin'])) {
            $heureCourante = $now->format('H:i:s');
            $hDebut = date('H:i:s', strtotime($promo['heure_debut']));
            $hFin   = date('H:i:s', strtotime($promo['heure_fin']));

            if ($hDebut <= $hFin) {
                // Plage dans la même journée (ex: 12:00:00 -> 14:00:00)
                if ($heureCourante < $hDebut || $heureCourante > $hFin) {
                    return false;
                }
            } else {
                // Plage à cheval sur minuit (ex: 22:00:00 -> 02:00:00)
                if ($heureCourante < $hDebut && $heureCourante > $hFin) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Calcule le montant de réduction sur une base donnée.
     */
    public static function calculerReduction(array $promo, float $baseCalcul): float
    {
        if ($baseCalcul <= 0) {
            return 0.0;
        }

        $valeur = (float)($promo['valeur'] ?? 0);
        $mode = $promo['mode_reduction'] ?? 'pourcent';

        if ($mode === 'pourcent') {
            $reduction = round(($baseCalcul * $valeur) / 100, 2);
        } else {
            $reduction = $valeur;
        }

        return min($baseCalcul, max(0.0, $reduction));
    }

    /**
     * Recherche la meilleure promotion automatique pour un plat donné.
     * Règle retenue (1.A) : Meilleure offre uniquement.
     *
     * @param int           $platId
     * @param int           $categorieId
     * @param float         $prixUnitaire
     * @param DateTime|null $dateRef
     * @return array|null [promotion => array, remise_unitaire => float]
     */
    public static function trouverMeilleurePromotionPlat(
        int $platId,
        int $categorieId,
        float $prixUnitaire,
        ?DateTime $dateRef = null
    ): ?array {
        $pdo = Database::getPdo();
        $stmt = $pdo->prepare("
            SELECT * FROM promotion
            WHERE type = 'AUTO_PLAT'
              AND actif = 1
              AND (
                  plat_id = ?
                  OR (categorie_id = ? AND plat_id IS NULL)
                  OR (plat_id IS NULL AND categorie_id IS NULL)
              )
            ORDER BY id ASC
        ");
        $stmt->execute([$platId, $categorieId]);
        $promotions = $stmt->fetchAll();

        if (empty($promotions)) {
            return null;
        }

        $meilleure = null;
        $maxReduction = 0.0;

        foreach ($promotions as $p) {
            if (!self::estValide($p, $dateRef)) {
                continue;
            }

            $remise = self::calculerReduction($p, $prixUnitaire);
            if ($remise > $maxReduction) {
                $maxReduction = $remise;
                $meilleure = $p;
            }
        }

        if ($meilleure === null || $maxReduction <= 0) {
            return null;
        }

        return [
            'promotion'       => $meilleure,
            'remise_unitaire' => $maxReduction,
            'mode_reduction'  => $meilleure['mode_reduction'],
            'valeur'          => (float)$meilleure['valeur'],
        ];
    }

    /**
     * Valide et évalue un code promotionnel (CODE_PROMO) sur un panier.
     *
     * @param string        $code
     * @param array         $articles   Articles du panier
     * @param float         $totalBrut
     * @param DateTime|null $dateRef
     * @return array Résultat de l'évaluation du code
     * @throws Exception Si code inexistant, inactif, expiré ou conditions non réunies
     */
    public static function evaluerCodePromo(
        string $code,
        array $articles,
        float $totalBrut,
        ?DateTime $dateRef = null
    ): array {
        $cleanCode = trim($code);
        if ($cleanCode === '') {
            throw new Exception("Le code promotionnel ne peut pas être vide.", 400);
        }

        $pdo = Database::getPdo();
        $stmt = $pdo->prepare("
            SELECT * FROM promotion
            WHERE type = 'CODE_PROMO'
              AND UPPER(code) = UPPER(?)
            LIMIT 1
        ");
        $stmt->execute([$cleanCode]);
        $promo = $stmt->fetch();

        if (!$promo) {
            throw new Exception("Le code promo « {$cleanCode} » n'existe pas.", 404);
        }

        if (!self::estValide($promo, $dateRef)) {
            $msg = (!(bool)$promo['actif'])
                ? "Le code promo « {$promo['nom']} » est désactivé."
                : "Le code promo « {$promo['nom']} » est expiré ou a atteint son plafond d'utilisation.";
            throw new Exception($msg, 400);
        }

        // Déterminer l'assiette éligible au code promo
        $baseEligible = 0.0;
        $platCible = $promo['plat_id'] ? (int)$promo['plat_id'] : null;
        $catCible  = $promo['categorie_id'] ? (int)$promo['categorie_id'] : null;

        if ($platCible !== null) {
            foreach ($articles as $art) {
                if ((int)($art['plat_id'] ?? 0) === $platCible) {
                    $baseEligible += (float)($art['total_ligne'] ?? 0.0);
                }
            }
            if ($baseEligible <= 0) {
                throw new Exception("Le code promo « {$cleanCode} » s'applique uniquement à un plat absent de votre commande.", 400);
            }
        } elseif ($catCible !== null) {
            foreach ($articles as $art) {
                if ((int)($art['categorie_id'] ?? 0) === $catCible) {
                    $baseEligible += (float)($art['total_ligne'] ?? 0.0);
                }
            }
            if ($baseEligible <= 0) {
                throw new Exception("Le code promo « {$cleanCode} » s'applique uniquement à une catégorie absente de votre commande.", 400);
            }
        } else {
            // Code promo global sur toute la commande
            $baseEligible = $totalBrut;
        }

        $montantRemise = self::calculerReduction($promo, $baseEligible);

        return [
            'id'             => (int)$promo['id'],
            'code'           => $promo['code'],
            'nom'            => $promo['nom'],
            'mode_reduction' => $promo['mode_reduction'],
            'valeur'         => (float)$promo['valeur'],
            'montant_remise' => $montantRemise,
            'base_eligible'  => $baseEligible,
            'cumulable'      => (bool)$promo['cumulable'],
        ];
    }

    /**
     * Incrémente de manière atomique le compteur d'utilisation d'une promotion.
     */
    public static function incrementerUtilisation(int $promoId): void
    {
        $pdo = Database::getPdo();
        $stmt = $pdo->prepare("
            UPDATE promotion
            SET utilisations_actuelles = utilisations_actuelles + 1
            WHERE id = ?
        ");
        $stmt->execute([$promoId]);
    }

    /**
     * Récupère une promotion par son ID.
     */
    public static function getParId(int $id): ?array
    {
        $pdo = Database::getPdo();
        $stmt = $pdo->prepare("SELECT * FROM promotion WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Liste toutes les promotions (pour l'administration gérant).
     */
    public static function getToutes(): array
    {
        $pdo = Database::getPdo();
        return $pdo->query("
            SELECT p.*, pl.nom AS plat_nom, c.nom AS categorie_nom
            FROM promotion p
            LEFT JOIN plat pl ON p.plat_id = pl.id
            LEFT JOIN categorie c ON p.categorie_id = c.id
            ORDER BY p.cree_a DESC
        ")->fetchAll();
    }

    /**
     * Crée une nouvelle promotion.
     */
    public static function creer(array $data): int
    {
        $pdo = Database::getPdo();
        $stmt = $pdo->prepare("
            INSERT INTO promotion (
                type, code, nom, mode_reduction, valeur,
                plat_id, categorie_id, jours_semaine, heure_debut, heure_fin,
                date_debut, date_fin, plafond_utilisations, cumulable, actif
            ) VALUES (
                ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?
            )
        ");
        $stmt->execute([
            $data['type'],
            !empty($data['code']) ? strtoupper(trim($data['code'])) : null,
            trim($data['nom']),
            $data['mode_reduction'] ?? 'pourcent',
            (float)$data['valeur'],
            !empty($data['plat_id']) ? (int)$data['plat_id'] : null,
            !empty($data['categorie_id']) ? (int)$data['categorie_id'] : null,
            !empty($data['jours_semaine']) ? trim($data['jours_semaine']) : null,
            !empty($data['heure_debut']) ? $data['heure_debut'] : null,
            !empty($data['heure_fin']) ? $data['heure_fin'] : null,
            !empty($data['date_debut']) ? $data['date_debut'] : null,
            !empty($data['date_fin']) ? $data['date_fin'] : null,
            isset($data['plafond_utilisations']) && $data['plafond_utilisations'] !== '' ? (int)$data['plafond_utilisations'] : null,
            !empty($data['cumulable']) ? 1 : 0,
            isset($data['actif']) ? (int)(bool)$data['actif'] : 1,
        ]);

        return (int)$pdo->lastInsertId();
    }

    /**
     * Modifie une promotion existante.
     */
    public static function modifier(int $id, array $data): bool
    {
        $pdo = Database::getPdo();
        $stmt = $pdo->prepare("
            UPDATE promotion
            SET type = ?,
                code = ?,
                nom = ?,
                mode_reduction = ?,
                valeur = ?,
                plat_id = ?,
                categorie_id = ?,
                jours_semaine = ?,
                heure_debut = ?,
                heure_fin = ?,
                date_debut = ?,
                date_fin = ?,
                plafond_utilisations = ?,
                cumulable = ?,
                actif = ?
            WHERE id = ?
        ");
        return $stmt->execute([
            $data['type'],
            !empty($data['code']) ? strtoupper(trim($data['code'])) : null,
            trim($data['nom']),
            $data['mode_reduction'] ?? 'pourcent',
            (float)$data['valeur'],
            !empty($data['plat_id']) ? (int)$data['plat_id'] : null,
            !empty($data['categorie_id']) ? (int)$data['categorie_id'] : null,
            !empty($data['jours_semaine']) ? trim($data['jours_semaine']) : null,
            !empty($data['heure_debut']) ? $data['heure_debut'] : null,
            !empty($data['heure_fin']) ? $data['heure_fin'] : null,
            !empty($data['date_debut']) ? $data['date_debut'] : null,
            !empty($data['date_fin']) ? $data['date_fin'] : null,
            isset($data['plafond_utilisations']) && $data['plafond_utilisations'] !== '' ? (int)$data['plafond_utilisations'] : null,
            !empty($data['cumulable']) ? 1 : 0,
            isset($data['actif']) ? (int)(bool)$data['actif'] : 1,
            $id,
        ]);
    }

    /**
     * Supprime ou désactive une promotion.
     */
    public static function supprimer(int $id): bool
    {
        $pdo = Database::getPdo();
        $stmt = $pdo->prepare("DELETE FROM promotion WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
