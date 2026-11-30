<?php

namespace App\Models;

use App\Core\Database;
use Exception;

/**
 * DINEMANAGER v2 — GESTION DU PANIER & CALCUL SERVEUR (PHASE 3)
 * Le client compose son panier sur la tablette tactile.
 * Le calcul des prix et des totaux est TOUJOURS exécuté côté serveur.
 */
class Cart
{
    /**
     * Calcule le total du panier à partir de la base de données.
     *
     * @param array  $items  Liste d'éléments : [['plat_id' => int|string, 'quantite' => int, 'remarques' => ?string]]
     * @param string $langue 'fr' ou 'en'
     * @return array Détail du panier validé et total calculé
     * @throws Exception Si un plat n'est plus disponible ou invalide
     */
    public static function calculer(array $items, string $langue = 'fr'): array
    {
        $pdo = Database::getPdo();
        $articlesValides = [];
        $totalBrut = 0.0;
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
            $totalLigne = $prix * $quantite;

            $articlesValides[] = [
                'plat_id'       => (int)$plat['id'],
                'code_plat'     => $plat['code_plat'],
                'nom'           => $plat['nom'],
                'prix_unitaire' => $prix,
                'quantite'      => $quantite,
                'total_ligne'   => $totalLigne,
                'image'         => $plat['image'] ?? 'assets/img/dishes/dish_01.jpg',
                'remarques'     => $remarques
            ];

            $totalBrut += $totalLigne;
            $nbArticles += $quantite;
        }

        return [
            'articles'    => $articlesValides,
            'nb_articles' => $nbArticles,
            'total_brut'  => $totalBrut,
            'total_net'   => $totalBrut, // Phase 3 : sans promotions pour l'instant
            'devise'      => 'FCFA'
        ];
    }
}
