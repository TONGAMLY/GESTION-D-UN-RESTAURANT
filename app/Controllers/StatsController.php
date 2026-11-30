<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;

/**
 * DINEMANAGER — CONTRÔLEUR STATISTIQUES, HISTORIQUE & TABLEAU DE BORD GÉRANT
 */
class StatsController extends Controller
{
    /**
     * Tableau de bord principal du Gérant (/gerant)
     */
    public function dashboard(Request $request): void
    {
        $this->view('dashboard/gerant', [], null);
    }

    /**
     * Page des statistiques & analyses (/statistiques)
     */
    public function index(Request $request): void
    {
        $this->view('stats/index', [], null);
    }

    /**
     * Page d'historique des commandes & factures (/historique)
     */
    public function history(Request $request): void
    {
        $this->view('history/index', [], null);
    }

    /**
     * Gestionnaire de l'API Statistiques (/api/stats)
     */
    public function handleApi(Request $request): void
    {
        $pdo = Database::getPdo();
        $period = (string)($request->query('period', 'today'));

        // Période SQL
        $dateCondition = '1=1';
        $labelSuffix = "d'aujourd'hui";

        if ($period === 'today') {
            $dateCondition = "f.statut = 'payee' AND DATE(f.date_facturation) = CURDATE()";
            $labelSuffix = "d'aujourd'hui";
        } elseif ($period === '7d') {
            $dateCondition = "f.statut = 'payee' AND f.date_facturation >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
            $labelSuffix = 'des 7 derniers jours';
        } elseif ($period === '30d') {
            $dateCondition = "f.statut = 'payee' AND f.date_facturation >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
            $labelSuffix = 'des 30 derniers jours';
        } else {
            $dateCondition = "f.statut = 'payee'";
        }

        // 1. Chiffre d'affaires & Nombre de règlements
        $revStmt = $pdo->query("
            SELECT COUNT(*) AS total_orders, 
                   COALESCE(SUM(total_net), 0) AS total_revenue,
                   COALESCE(AVG(total_net), 0) AS avg_ticket
            FROM facture f
            WHERE $dateCondition
        ");
        $rev = $revStmt->fetch();

        $totalRevenue = (float)$rev['total_revenue'];
        $totalOrders = (int)$rev['total_orders'];
        $avgTicket = (float)$rev['avg_ticket'];

        // 2. Répartition par mode de paiement
        $splitStmt = $pdo->query("
            SELECT mode_paiement, COALESCE(SUM(total_net), 0) AS mode_total
            FROM facture f
            WHERE $dateCondition
            GROUP BY mode_paiement
        ");
        $splits = $splitStmt->fetchAll();

        $paymentSplit = [
            'especes'      => 0,
            'mobile_money' => 0,
            'carte'        => 0
        ];
        foreach ($splits as $s) {
            if (isset($paymentSplit[$s['mode_paiement']])) {
                $paymentSplit[$s['mode_paiement']] = (float)$s['mode_total'];
            }
        }

        // 3. Taux d'occupation des tables
        $tablesStmt = $pdo->query('SELECT COUNT(*) AS total, SUM(CASE WHEN statut != "free" THEN 1 ELSE 0 END) AS occupied FROM table_resto');
        $tData = $tablesStmt->fetch();
        $totalTables = (int)($tData['total'] ?? 0);
        $occupiedTables = (int)($tData['occupied'] ?? 0);
        $occupancyRate = $totalTables > 0 ? round(($occupiedTables / $totalTables) * 100) : 0;

        // 4. Plats les plus vendus
        $topStmt = $pdo->query("
            SELECT p.nom, c.nom AS categorie, SUM(lc.quantite) AS total_qty, SUM(lc.total_ligne) AS total_ca
            FROM ligne_commande lc
            JOIN plat p ON lc.plat_id = p.id
            JOIN categorie c ON p.categorie_id = c.id
            JOIN commande cmd ON lc.commande_id = cmd.id
            JOIN facture f ON f.commande_id = cmd.id
            WHERE $dateCondition
            GROUP BY p.id
            ORDER BY total_qty DESC
            LIMIT 5
        ");
        $topDishes = $topStmt->fetchAll();

        // Si aucune vente sur la période, afficher au moins la carte active
        if (empty($topDishes)) {
            $fallbackTop = $pdo->query("
                SELECT p.nom, c.nom AS categorie, 0 AS total_qty, 0 AS total_ca
                FROM plat p
                JOIN categorie c ON p.categorie_id = c.id
                WHERE p.actif = 1
                LIMIT 5
            ")->fetchAll();
            $topDishes = $fallbackTop;
        }

        // 5. Données d'évolution chronologique (Timeline dynamique pour les graphiques)
        $timeline = [
            'labels'   => [],
            'revenues' => [],
            'orders'   => []
        ];

        if ($period === 'today') {
            $hours = ['11h', '12h', '13h', '14h', '15h', '16h', '17h', '18h', '19h', '20h', '21h', '22h'];
            $hData = $pdo->query("
                SELECT HOUR(f.date_facturation) AS hr, 
                       COUNT(*) AS nb, 
                       COALESCE(SUM(total_net), 0) AS ca
                FROM facture f
                WHERE f.statut = 'payee' AND DATE(f.date_facturation) = CURDATE()
                GROUP BY hr
            ")->fetchAll();
            $hMap = [];
            foreach ($hData as $hd) {
                $hMap[(int)$hd['hr']] = $hd;
            }

            foreach ($hours as $hStr) {
                $hInt = (int)str_replace('h', '', $hStr);
                $timeline['labels'][] = $hStr;
                $timeline['revenues'][] = isset($hMap[$hInt]) ? (float)$hMap[$hInt]['ca'] : 0;
                $timeline['orders'][] = isset($hMap[$hInt]) ? (int)$hMap[$hInt]['nb'] : 0;
            }
        } elseif ($period === '7d') {
            $days = [];
            for ($i = 6; $i >= 0; $i--) {
                $d = date('Y-m-d', strtotime("-$i days"));
                $days[$d] = [
                    'label' => ['Dim', 'Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam'][date('w', strtotime($d))],
                    'ca'    => 0,
                    'nb'    => 0
                ];
            }
            $dData = $pdo->query("
                SELECT DATE(f.date_facturation) AS dt,
                       COUNT(*) AS nb,
                       COALESCE(SUM(total_net), 0) AS ca
                FROM facture f
                WHERE f.statut = 'payee' AND f.date_facturation >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                GROUP BY dt
            ")->fetchAll();
            foreach ($dData as $dd) {
                if (isset($days[$dd['dt']])) {
                    $days[$dd['dt']]['ca'] = (float)$dd['ca'];
                    $days[$dd['dt']]['nb'] = (int)$dd['nb'];
                }
            }
            foreach ($days as $item) {
                $timeline['labels'][] = $item['label'];
                $timeline['revenues'][] = $item['ca'];
                $timeline['orders'][] = $item['nb'];
            }
        } else { // 30d
            $wData = $pdo->query("
                SELECT FLOOR(DATEDIFF(CURDATE(), DATE(f.date_facturation)) / 7) AS w_idx,
                       COUNT(*) AS nb,
                       COALESCE(SUM(total_net), 0) AS ca
                FROM facture f
                WHERE f.statut = 'payee' AND f.date_facturation >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                GROUP BY w_idx
            ")->fetchAll();
            $wMap = [0 => ['ca' => 0, 'nb' => 0], 1 => ['ca' => 0, 'nb' => 0], 2 => ['ca' => 0, 'nb' => 0], 3 => ['ca' => 0, 'nb' => 0]];
            foreach ($wData as $wd) {
                $idx = min(3, max(0, (int)$wd['w_idx']));
                $wMap[$idx]['ca'] += (float)$wd['ca'];
                $wMap[$idx]['nb'] += (int)$wd['nb'];
            }
            // Afficher de Sem 4 (plus ancien) à Sem 1 (récent)
            for ($i = 3; $i >= 0; $i--) {
                $timeline['labels'][] = 'Sem ' . (4 - $i);
                $timeline['revenues'][] = $wMap[$i]['ca'];
                $timeline['orders'][] = $wMap[$i]['nb'];
            }
        }

        $this->success([
            'period'         => $period,
            'labelSuffix'    => $labelSuffix,
            'totalRevenue'   => $totalRevenue,
            'totalOrders'    => $totalOrders,
            'avgTicket'      => $avgTicket,
            'totalTables'    => $totalTables,
            'occupiedTables' => $occupiedTables,
            'occupancyRate'  => $occupancyRate,
            'paymentSplit'   => $paymentSplit,
            'topDishes'      => $topDishes,
            'timeline'       => $timeline
        ]);
    }
}
