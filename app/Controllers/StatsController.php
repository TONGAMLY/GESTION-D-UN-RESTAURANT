<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Services\AnalyticsService;

/**
 * DINEMANAGER — CONTRÔLEUR STATISTIQUES, HISTORIQUE & TABLEAU DE BORD GÉRANT (PHASE 7)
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
     * Gestionnaire unifié de l'API Statistiques (/api/stats) — Phase 7
     */
    public function handleApi(Request $request): void
    {
        $period = (string)($request->query('period', 'today'));
        $from   = $request->query('from') ? (string)$request->query('from') : null;
        $to     = $request->query('to') ? (string)$request->query('to') : null;

        $kpis    = AnalyticsService::getKpis($period, $from, $to);
        $splits  = AnalyticsService::getVentilationPaiements($period, $from, $to);
        $analyse = AnalyticsService::getAnalyseCarte($period, $from, $to, 10);
        $heures  = AnalyticsService::getVentesParHeure($period, $from, $to);
        $audit   = AnalyticsService::getAuditEtIndicateursService($period, $from, $to);

        $paymentSplit = [
            'especes'      => $splits['modes']['especes']['total'],
            'mobile_money' => $splits['modes']['mobile_money']['total'],
            'carte'        => $splits['modes']['carte']['total'],
        ];

        $topDishes = array_map(function ($p) {
            return [
                'nom'       => $p['nom'],
                'categorie' => $p['categorie'],
                'total_qty' => (int)$p['quantite_vendue'],
                'total_ca'  => (float)$p['ca_genere'],
            ];
        }, $analyse['top_plats']);

        $timeline = [
            'labels'   => $heures['labels'],
            'revenues' => $heures['revenus'],
            'orders'   => $heures['commandes'],
        ];

        $this->success([
            'period'         => $period,
            'labelSuffix'    => $kpis['label'],
            'totalRevenue'   => $kpis['ca_net'],
            'ca_brut'        => $kpis['ca_brut'],
            'total_remises'  => $kpis['total_remises'],
            'taux_remise'    => $kpis['taux_remise'],
            'totalOrders'    => $kpis['total_commandes'],
            'total_couverts' => $kpis['total_couverts'],
            'avgTicket'      => $kpis['ticket_moyen'],
            'totalTables'    => $kpis['total_tables'],
            'occupiedTables' => $kpis['tables_occupees'],
            'occupancyRate'  => $kpis['taux_occupation'],
            'paymentSplit'   => $paymentSplit,
            'paymentDetails' => $splits['modes'],
            'topDishes'      => $topDishes,
            'flopDishes'     => $analyse['flop_plats'],
            'categories'          => $analyse['categories'],
            'timeline'            => $timeline,
            'indicateurs_service' => $audit['indicateurs_service'],
            'reconciliation'      => $audit['reconciliation'],
            'audit_remises'       => $audit['audit_remises'],
            'remboursements'      => $audit['remboursements'],
        ]);
    }
}
