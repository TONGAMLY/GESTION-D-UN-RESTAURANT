<?php

namespace App\Models;

use App\Core\Database;
use DateTime;
use Exception;

/**
 * DINEMANAGER v2 — GESTION DU PANIER & CALCUL SERVEUR (PHASE 3 & 6)
 * Le client compose son panier sur la tablette tactile.
 * Le calcul des prix, promotions et totaux est TOUJOURS exécuté côté serveur (Critère 5 & 15).
 * Règle de cumul : Meilleure offre uniquement (Option 1.A).
 */
class Cart
{
    /**
     * Calcule le total du panier à partir de la base de données avec application
     * des promotions automatiques (AUTO_PLAT) et du code promo éventuel (CODE_PROMO).
     *
     * @param array         $items     Liste d'éléments : [['plat_id' => int|string, 'quantite' => int, 'remarques' => ?string]]
     * @param string        $langue    'fr' ou 'en'
     * @param string|null   $codePromo Code promotionnel saisi par le client
     * @param DateTime|null $dateRef   Date/heure de référence pour les tests
     * @return array Détail du panier validé, remises et total calculé
     * @throws Exception Si un plat n'est plus disponible ou invalide
     */
    public static function calculer(
        array $items,
        string $langue = 'fr',
        ?string $codePromo = null,
        ?DateTime $dateRef = null
    ): array {
        $pdo = Database::getPdo();
        $articlesValides = [];
        $totalBrut = 0.0;
        $totalRemiseAuto = 0.0;
        $nbArticles = 0;

        foreach ($items as $item) {
            $platId = (int)($item['plat_id'] ?? $item['dbId'] ?? 0);
            $codePlat = trim((string)($item['code_plat'] ?? $item['id'] ?? ''));
            $quantite = max(1, (int)($item['quantite'] ?? 1));
            $remarques = trim((string)($item['remarques'] ?? ''));

            if ($platId <= 0 && empty($codePlat)) {
                continue;
            }

            // Récupérer le plat depuis la base de données
            if ($platId > 0) {
                $stmt = $pdo->prepare("SELECT * FROM plat WHERE id = ? LIMIT 1");
                $stmt->execute([$platId]);
            } else {
                $stmt = $pdo->prepare("SELECT * FROM plat WHERE code_plat = ? LIMIT 1");
                $stmt->execute([$codePlat]);
            }
            $plat = $stmt->fetch();

            if (!$plat) {
                $err = ($langue === 'en') ? "A selected dish does not exist." : "Un plat sélectionné n'existe pas dans la carte.";
                throw new Exception($err, 404);
            }

            // Vérifier la disponibilité
            if (!(bool)$plat['disponible']) {
                $err = ($langue === 'en')
                    ? "« {$plat['nom']} » is currently out of stock."
                    : "Le plat « {$plat['nom']} » est actuellement en rupture de stock.";
                throw new Exception($err, 409);
            }

            $prix = (float)$plat['prix'];
            $totalLigneBrut = $prix * $quantite;

            // Phase 6 : Évaluation de la meilleure promotion automatique pour ce plat (Option 1.A)
            $catId = (int)($plat['categorie_id'] ?? 0);
            $meilleurePromo = Promotion::trouverMeilleurePromotionPlat((int)$plat['id'], $catId, $prix, $dateRef);

            $remiseUnitaire = 0.0;
            $remiseLigne = 0.0;
            $promoId = null;
            $promoNom = null;

            if ($meilleurePromo !== null) {
                $remiseUnitaire = (float)$meilleurePromo['remise_unitaire'];
                $remiseLigne = round($remiseUnitaire * $quantite, 2);
                $promoId = (int)$meilleurePromo['promotion']['id'];
                $promoNom = (string)$meilleurePromo['promotion']['nom'];
            }

            $totalLigneNet = max(0.0, $totalLigneBrut - $remiseLigne);

            $articlesValides[] = [
                'plat_id'          => (int)$plat['id'],
                'categorie_id'     => $catId,
                'code_plat'        => $plat['code_plat'],
                'nom'              => $plat['nom'],
                'prix_unitaire'    => $prix,
                'quantite'         => $quantite,
                'total_ligne_brut' => $totalLigneBrut,
                'remise_unitaire'  => $remiseUnitaire,
                'remise_ligne'     => $remiseLigne,
                'promotion_id'     => $promoId,
                'promotion_nom'    => $promoNom,
                'total_ligne'      => $totalLigneNet,
                'image'            => $plat['image'] ?? 'assets/img/dishes/dish_01.jpg',
                'remarques'        => $remarques,
            ];

            $totalBrut += $totalLigneBrut;
            $totalRemiseAuto += $remiseLigne;
            $nbArticles += $quantite;
        }

        // Phase 6 : Évaluation du code promo saisi (Option 2.A : multi-usage global)
        $codePromoInfo = null;
        $remiseCodeMontant = 0.0;

        if (!empty($codePromo)) {
            $totalApresAuto = max(0.0, $totalBrut - $totalRemiseAuto);
            $codeRes = Promotion::evaluerCodePromo((string)$codePromo, $articlesValides, $totalApresAuto, $dateRef);
            $codePromoInfo = $codeRes;
            $remiseCodeMontant = (float)$codeRes['montant_remise'];
        }

        $remiseTotale = $totalRemiseAuto + $remiseCodeMontant;
        $totalNet = max(0.0, $totalBrut - $remiseTotale);

        return [
            'articles'            => $articlesValides,
            'nb_articles'         => $nbArticles,
            'total_brut'          => round($totalBrut, 2),
            'remise_auto_montant' => round($totalRemiseAuto, 2),
            'code_promo'          => $codePromoInfo,
            'remise_code_montant' => round($remiseCodeMontant, 2),
            'remise_totale'       => round($remiseTotale, 2),
            'total_net'           => round($totalNet, 2),
            'devise'              => 'FCFA',
        ];
    }
}
