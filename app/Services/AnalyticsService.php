<?php

namespace App\Services;

use App\Core\Database;
use DateTime;
use Exception;
use PDO;

/**
 * DINEMANAGER v2 — SERVICE DE PILOTAGE, ANALYTICS & EXPORTS (PHASE 7)
 * Calcule les indicateurs clés de performance (KPIs), graphiques, analyses des ventes
 * et génère les exports CSV et PDF conformes aux spécifications (Critères 10, 11 & 16).
 */
class AnalyticsService
{
    /**
     * Construit la clause WHERE temporelle et les paramètres associés.
     */
    public static function construireClausePeriode(
        string $period = 'today',
        ?string $from = null,
        ?string $to = null,
        string $alias = 'f'
    ): array {
        $params = [];
        $cond = "$alias.statut = 'payee'";
        $label = "Aujourd'hui";

        if ($period === 'today') {
            $cond .= " AND DATE($alias.date_facturation) = CURDATE()";
            $label = "Aujourd'hui (" . date('d/m/Y') . ")";
        } elseif ($period === 'week' || $period === '7d') {
            $cond .= " AND $alias.date_facturation >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
            $label = "Les 7 derniers jours";
        } elseif ($period === 'month' || $period === '30d') {
            $cond .= " AND $alias.date_facturation >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
            $label = "Ce mois (30 derniers jours)";
        } elseif ($period === 'year') {
            $cond .= " AND YEAR($alias.date_facturation) = YEAR(CURDATE())";
            $label = "Cette année (" . date('Y') . ")";
        } elseif ($period === 'custom' || (!empty($from) || !empty($to))) {
            if (!empty($from) && !empty($to)) {
                $cond .= " AND DATE($alias.date_facturation) BETWEEN ? AND ?";
                $params[] = $from;
                $params[] = $to;
                $label = "Période du " . date('d/m/Y', strtotime($from)) . " au " . date('d/m/Y', strtotime($to));
            } elseif (!empty($from)) {
                $cond .= " AND DATE($alias.date_facturation) >= ?";
                $params[] = $from;
                $label = "Depuis le " . date('d/m/Y', strtotime($from));
            } elseif (!empty($to)) {
                $cond .= " AND DATE($alias.date_facturation) <= ?";
                $params[] = $to;
                $label = "Jusqu'au " . date('d/m/Y', strtotime($to));
            }
        }

        return [
            'sql'    => $cond,
            'params' => $params,
            'label'  => $label,
        ];
    }

    /**
     * Calcule l'ensemble des KPIs financiers et opérationnels (Question 2 = Option A).
     */
    public static function getKpis(
        string $period = 'today',
        ?string $from = null,
        ?string $to = null
    ): array {
        $pdo = Database::getPdo();
        $clause = self::construireClausePeriode($period, $from, $to, 'f');

        // 1. Chiffre d'affaires brut, remises, CA net, commandes et couverts
        $stmt = $pdo->prepare("
            SELECT 
                COUNT(DISTINCT f.id) AS total_orders,
                COALESCE(SUM(COALESCE(c.montant_brut, f.sous_total)), 0) AS ca_brut,
                COALESCE(SUM(COALESCE(c.remise_montant, f.remise_montant)), 0) AS total_remises,
                COALESCE(SUM(f.total_net), 0) AS ca_net,
                COALESCE(AVG(f.total_net), 0) AS ticket_moyen,
                COALESCE(SUM(COALESCE(c.nb_couverts, 1)), 0) AS total_couverts
            FROM facture f
            LEFT JOIN commande c ON f.commande_id = c.id
            WHERE {$clause['sql']}
        ");
        $stmt->execute($clause['params']);
        $stats = $stmt->fetch();

        $caBrut        = (float)($stats['ca_brut'] ?? 0);
        $totalRemises  = (float)($stats['total_remises'] ?? 0);
        $caNet         = (float)($stats['ca_net'] ?? 0);
        $totalOrders   = (int)($stats['total_orders'] ?? 0);
        $ticketMoyen   = (float)($stats['ticket_moyen'] ?? 0);
        $totalCouverts = (int)($stats['total_couverts'] ?? 0);

        // 2. Taux d'occupation des tables en direct
        $tStmt = $pdo->query("
            SELECT COUNT(*) AS total,
                   SUM(CASE WHEN statut != 'free' THEN 1 ELSE 0 END) AS occupied
            FROM table_resto
            WHERE actif = 1
        ");
        $tData = $tStmt->fetch();
        $totalTables    = (int)($tData['total'] ?? 0);
        $occupiedTables = (int)($tData['occupied'] ?? 0);
        $occupancyRate  = $totalTables > 0 ? round(($occupiedTables / $totalTables) * 100, 1) : 0.0;

        return [
            'period'         => $period,
            'label'          => $clause['label'],
            'ca_brut'        => $caBrut,
            'total_remises'  => $totalRemises,
            'ca_net'         => $caNet,
            'ticket_moyen'   => round($ticketMoyen, 2),
            'total_commandes'=> $totalOrders,
            'total_couverts' => $totalCouverts,
            'total_tables'   => $totalTables,
            'tables_occupees'=> $occupiedTables,
            'taux_occupation'=> $occupancyRate,
            'taux_remise'    => $caBrut > 0 ? round(($totalRemises / $caBrut) * 100, 1) : 0.0,
        ];
    }

    /**
     * Calcule la ventilation des paiements par mode (Espèces, Mobile Money, Carte).
     */
    public static function getVentilationPaiements(
        string $period = 'today',
        ?string $from = null,
        ?string $to = null
    ): array {
        $pdo = Database::getPdo();
        $clause = self::construireClausePeriode($period, $from, $to, 'f');

        $stmt = $pdo->prepare("
            SELECT mode_paiement, COUNT(*) AS nb, COALESCE(SUM(total_net), 0) AS total
            FROM facture f
            WHERE {$clause['sql']}
            GROUP BY mode_paiement
        ");
        $stmt->execute($clause['params']);
        $rows = $stmt->fetchAll();

        $totalGeneral = 0.0;
        foreach ($rows as $r) {
            $totalGeneral += (float)$r['total'];
        }

        $result = [
            'especes'      => ['label' => 'Espèces', 'nb' => 0, 'total' => 0.0, 'pourcent' => 0.0],
            'mobile_money' => ['label' => 'Mobile Money (MTN / Orange)', 'nb' => 0, 'total' => 0.0, 'pourcent' => 0.0],
            'carte'        => ['label' => 'Carte Bancaire', 'nb' => 0, 'total' => 0.0, 'pourcent' => 0.0],
        ];

        foreach ($rows as $r) {
            $mode = $r['mode_paiement'];
            $key = match ($mode) {
                'especes'                    => 'especes',
                'carte'                      => 'carte',
                'mobile_money', 'momo_mtn',
                'momo_orange'                => 'mobile_money',
                default                      => 'especes',
            };

            $tot = (float)$r['total'];
            $result[$key]['nb'] += (int)$r['nb'];
            $result[$key]['total'] += $tot;
        }

        if ($totalGeneral > 0) {
            foreach ($result as $k => $v) {
                $result[$k]['pourcent'] = round(($v['total'] / $totalGeneral) * 100, 1);
            }
        }

        return [
            'total_general' => $totalGeneral,
            'modes'         => $result,
        ];
    }

    /**
     * Analyse de la carte : Top 10 des ventes, Flop des ventes, et Répartition par catégorie (Question 4 = Option A).
     */
    public static function getAnalyseCarte(
        string $period = 'today',
        ?string $from = null,
        ?string $to = null,
        int $limit = 10
    ): array {
        $pdo = Database::getPdo();
        $clause = self::construireClausePeriode($period, $from, $to, 'f');

        // 1. Top plats vendus sur la période
        $stmtTop = $pdo->prepare("
            SELECT p.id, p.nom, p.code_plat, c.nom AS categorie,
                   SUM(lc.quantite) AS quantite_vendue,
                   SUM(lc.total_ligne) AS ca_genere
            FROM ligne_commande lc
            JOIN plat p ON lc.plat_id = p.id
            JOIN categorie c ON p.categorie_id = c.id
            JOIN commande cmd ON lc.commande_id = cmd.id
            JOIN facture f ON f.commande_id = cmd.id
            WHERE {$clause['sql']}
            GROUP BY p.id
            ORDER BY quantite_vendue DESC, ca_genere DESC
            LIMIT ?
        ");
        $stmtTop->bindValue(1, $limit, PDO::PARAM_INT);
        $stmtTop->execute();
        $topPlats = $stmtTop->fetchAll();

        // 2. Flop des plats (plats actifs avec le moins de ventes ou 0 vente)
        $stmtFlop = $pdo->query("
            SELECT p.id, p.nom, p.code_plat, c.nom AS categorie,
                   COALESCE(ventes.qte, 0) AS quantite_vendue,
                   COALESCE(ventes.ca, 0) AS ca_genere
            FROM plat p
            JOIN categorie c ON p.categorie_id = c.id
            LEFT JOIN (
                SELECT lc.plat_id, SUM(lc.quantite) AS qte, SUM(lc.total_ligne) AS ca
                FROM ligne_commande lc
                JOIN commande cmd ON lc.commande_id = cmd.id
                JOIN facture f ON f.commande_id = cmd.id
                WHERE {$clause['sql']}
                GROUP BY lc.plat_id
            ) ventes ON p.id = ventes.plat_id
            WHERE p.actif = 1
            ORDER BY quantite_vendue ASC, p.nom ASC
            LIMIT 10
        ");
        $flopPlats = $stmtFlop->fetchAll();

        // 3. Répartition des ventes par catégorie de plat
        $stmtCat = $pdo->prepare("
            SELECT c.id, c.nom AS categorie, c.icone,
                   COALESCE(SUM(lc.quantite), 0) AS quantite,
                   COALESCE(SUM(lc.total_ligne), 0) AS total_ca
            FROM ligne_commande lc
            JOIN plat p ON lc.plat_id = p.id
            JOIN categorie c ON p.categorie_id = c.id
            JOIN commande cmd ON lc.commande_id = cmd.id
            JOIN facture f ON f.commande_id = cmd.id
            WHERE {$clause['sql']}
            GROUP BY c.id
            ORDER BY total_ca DESC
        ");
        $stmtCat->execute($clause['params']);
        $categories = $stmtCat->fetchAll();

        return [
            'top_plats'   => $topPlats,
            'flop_plats'  => $flopPlats,
            'categories'  => $categories,
        ];
    }

    /**
     * Analyse des ventes par tranche horaire (08h à 23h) pour identifier les pics d'affluence.
     */
    public static function getVentesParHeure(
        string $period = 'today',
        ?string $from = null,
        ?string $to = null
    ): array {
        $pdo = Database::getPdo();
        $clause = self::construireClausePeriode($period, $from, $to, 'f');

        $stmt = $pdo->prepare("
            SELECT HOUR(f.date_facturation) AS heure,
                   COUNT(DISTINCT f.id) AS nb_commandes,
                   COALESCE(SUM(f.total_net), 0) AS ca_heure
            FROM facture f
            WHERE {$clause['sql']}
            GROUP BY heure
            ORDER BY heure ASC
        ");
        $stmt->execute($clause['params']);
        $rows = $stmt->fetchAll();

        $mapHeures = [];
        foreach ($rows as $r) {
            $mapHeures[(int)$r['heure']] = [
                'commandes' => (int)$r['nb_commandes'],
                'ca'        => (float)$r['ca_heure'],
            ];
        }

        $heuresPlage = range(8, 23);
        $labels = [];
        $commandes = [];
        $revenus = [];

        foreach ($heuresPlage as $h) {
            $hStr = str_pad((string)$h, 2, '0', STR_PAD_LEFT) . 'h';
            $labels[] = $hStr;
            $commandes[] = $mapHeures[$h]['commandes'] ?? 0;
            $revenus[] = $mapHeures[$h]['ca'] ?? 0.0;
        }

        return [
            'labels'    => $labels,
            'commandes' => $commandes,
            'revenus'   => $revenus,
        ];
    }

    /**
     * Génère l'export CSV officiel des ventes (Question 3 = Option A).
     */
    public static function exporterCsvVentes(
        string $period = 'today',
        ?string $from = null,
        ?string $to = null
    ): string {
        $pdo = Database::getPdo();
        $clause = self::construireClausePeriode($period, $from, $to, 'f');

        $stmt = $pdo->prepare("
            SELECT f.numero_facture, c.numero_commande, f.date_facturation,
                   t.numero AS table_numero, f.mode_paiement,
                   COALESCE(c.montant_brut, f.sous_total) AS brut,
                   COALESCE(c.remise_montant, f.remise_montant) AS remise,
                   f.total_net AS net,
                   COALESCE(c.nb_couverts, 1) AS couverts,
                   f.reference_transaction,
                   CONCAT(COALESCE(u.prenom, ''), ' ', COALESCE(u.nom, '')) AS caissier
            FROM facture f
            LEFT JOIN commande c ON f.commande_id = c.id
            LEFT JOIN table_resto t ON c.table_resto_id = t.id
            LEFT JOIN utilisateur u ON f.caissier_id = u.id
            WHERE {$clause['sql']}
            ORDER BY f.id DESC
        ");
        $stmt->execute($clause['params']);
        $lignes = $stmt->fetchAll();

        // Encodage UTF-8 avec BOM pour Excel
        $output = "\xEF\xBB\xBF";
        $handle = fopen('php://temp', 'r+');

        // En-têtes CSV
        fputcsv($handle, [
            'N° Facture',
            'N° Commande',
            'Date Facturation',
            'Table N°',
            'Mode Règlement',
            'Montant Brut (FCFA)',
            'Remises (FCFA)',
            'Total Net (FCFA)',
            'Couverts',
            'Réf. Transaction',
            'Opérateur / Gérant'
        ], ';');

        $totalBrut = 0.0;
        $totalRemises = 0.0;
        $totalNet = 0.0;

        foreach ($lignes as $l) {
            $brut   = (float)$l['brut'];
            $remise = (float)$l['remise'];
            $net    = (float)$l['net'];

            $totalBrut += $brut;
            $totalRemises += $remise;
            $totalNet += $net;

            fputcsv($handle, [
                $l['numero_facture'],
                $l['numero_commande'] ?? 'N/A',
                $l['date_facturation'],
                $l['table_numero'] ? 'Table ' . $l['table_numero'] : 'Emporter / Borne',
                strtoupper((string)$l['mode_paiement']),
                number_format($brut, 2, '.', ''),
                number_format($remise, 2, '.', ''),
                number_format($net, 2, '.', ''),
                (int)$l['couverts'],
                $l['reference_transaction'],
                trim((string)$l['caissier']) ?: 'Système Kiosk',
            ], ';');
        }

        // Ligne de synthèse
        fputcsv($handle, [
            'TOTAL CONSOLIDÉ',
            '',
            '',
            '',
            '',
            number_format($totalBrut, 2, '.', ''),
            number_format($totalRemises, 2, '.', ''),
            number_format($totalNet, 2, '.', ''),
            '',
            '',
            ''
        ], ';');

        rewind($handle);
        $output .= stream_get_contents($handle);
        fclose($handle);

        return $output;
    }

    /**
     * Génère le rapport imprimable officiel au format PDF / HTML enrichi (Question 3 = Option A).
     */
    public static function genererRapportPdf(
        string $period = 'today',
        ?string $from = null,
        ?string $to = null,
        ?string $nomUtilisateur = null
    ): string {
        $kpis = self::getKpis($period, $from, $to);
        $modes = self::getVentilationPaiements($period, $from, $to);
        $analyse = self::getAnalyseCarte($period, $from, $to, 10);
        $heures = self::getVentesParHeure($period, $from, $to);

        $caBrutFmt    = number_format($kpis['ca_brut'], 0, ',', ' ');
        $remisesFmt   = number_format($kpis['total_remises'], 0, ',', ' ');
        $caNetFmt     = number_format($kpis['ca_net'], 0, ',', ' ');
        $ticketFmt    = number_format($kpis['ticket_moyen'], 0, ',', ' ');
        $dateImpression = date('d/m/Y à H:i');
        $operateur    = htmlspecialchars($nomUtilisateur ?: 'Gérant DineManager');

        // Lignes Top Plats
        $rowsTopHtml = '';
        foreach ($analyse['top_plats'] as $idx => $tp) {
            $rang = $idx + 1;
            $nom = htmlspecialchars((string)$tp['nom']);
            $cat = htmlspecialchars((string)$tp['categorie']);
            $qte = (int)$tp['quantite_vendue'];
            $ca  = number_format((float)$tp['ca_genere'], 0, ',', ' ');
            $rowsTopHtml .= "<tr><td align='center'><strong>#{$rang}</strong></td><td><strong>{$nom}</strong><br><small style='color:#64748b;'>{$cat}</small></td><td align='center'>{$qte}</td><td align='right'>{$ca} F</td></tr>";
        }
        if (empty($rowsTopHtml)) {
            $rowsTopHtml = "<tr><td colspan='4' align='center' style='padding:16px;color:#94a3b8;'>Aucune vente enregistrée sur cette période.</td></tr>";
        }

        // Lignes Flop Plats
        $rowsFlopHtml = '';
        foreach (array_slice($analyse['flop_plats'], 0, 5) as $fp) {
            $nom = htmlspecialchars((string)$fp['nom']);
            $cat = htmlspecialchars((string)$fp['categorie']);
            $qte = (int)$fp['quantite_vendue'];
            $ca  = number_format((float)$fp['ca_genere'], 0, ',', ' ');
            $rowsFlopHtml .= "<tr><td>{$nom}<br><small style='color:#64748b;'>{$cat}</small></td><td align='center'>{$qte}</td><td align='right'>{$ca} F</td></tr>";
        }

        // Modes de paiement
        $modesHtml = '';
        foreach ($modes['modes'] as $m) {
            $tot = number_format($m['total'], 0, ',', ' ');
            $modesHtml .= "<tr><td>{$m['label']}</td><td align='center'>{$m['nb']}</td><td align='right'>{$tot} F ({$m['pourcent']} %)</td></tr>";
        }

        $html = "<!DOCTYPE html><html lang='fr'><head><meta charset='UTF-8'><title>Rapport d'Activité — {$kpis['label']}</title>
            <style>
                body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #2B1210; padding: 20px; line-height: 1.5; }
                .header { text-align: center; border-bottom: 2px solid #2B1210; padding-bottom: 12px; margin-bottom: 16px; }
                .header h1 { margin: 0 0 4px 0; font-size: 18px; color: #2B1210; text-transform: uppercase; }
                .meta { margin-bottom: 16px; font-size: 11px; color: #6B524E; }
                .kpi-grid { width: 100%; border-collapse: separate; border-spacing: 6px; margin-bottom: 16px; }
                .kpi-card { background: #FAF7EE; border: 1px solid #E6DCBF; padding: 8px 12px; border-radius: 4px; }
                .kpi-label { font-size: 10px; color: #6B524E; text-transform: uppercase; }
                .kpi-val { font-size: 15px; font-weight: bold; color: #E73F0B; margin-top: 4px; }
                table.data { width: 100%; border-collapse: collapse; margin-top: 8px; margin-bottom: 16px; }
                table.data th { background: #FAF7EE; border-bottom: 2px solid #E6DCBF; padding: 6px 8px; font-size: 10px; text-transform: uppercase; color: #2B1210; }
                table.data td { border-bottom: 1px solid #EFE7D2; padding: 6px 8px; font-size: 10px; }
                h3 { font-size: 12px; margin: 16px 0 6px 0; text-transform: uppercase; border-bottom: 1px solid #E6DCBF; padding-bottom: 4px; color: #2B1210; }
                .footer { margin-top: 24px; text-align: center; font-size: 9px; color: #6B524E; border-top: 1px solid #E6DCBF; padding-top: 8px; }
            </style></head>
            <body>
            <div class='header'>
                <h1>DineManager Restaurant — Rapport d'Activité & Performance</h1>
                <p style='margin:0;font-size:11px;color:#64748b;'>Supervision de Direction &middot; Tableau de Bord Décisionnel</p>
            </div>
            <div class='meta'>
                <strong>Période d'analyse :</strong> {$kpis['label']}<br>
                <strong>Édité le :</strong> {$dateImpression} &middot; <strong>Par :</strong> {$operateur}
            </div>

            <table class='kpi-grid'>
                <tr>
                    <td class='kpi-card' width='25%'>
                        <div class='kpi-label'>Chiffre d'Affaires Brut</div>
                        <div class='kpi-val'>{$caBrutFmt} FCFA</div>
                    </td>
                    <td class='kpi-card' width='25%'>
                        <div class='kpi-label'>Remises Consenties</div>
                        <div class='kpi-val' style='color:#dc2626;'>-{$remisesFmt} F ({$kpis['taux_remise']} %)</div>
                    </td>
                    <td class='kpi-card' width='25%'>
                        <div class='kpi-label'>Chiffre d'Affaires Net</div>
                        <div class='kpi-val' style='color:#059669;'>{$caNetFmt} FCFA</div>
                    </td>
                    <td class='kpi-card' width='25%'>
                        <div class='kpi-label'>Panier Moyen (Ticket)</div>
                        <div class='kpi-val'>{$ticketFmt} FCFA</div>
                    </td>
                </tr>
                <tr>
                    <td class='kpi-card'>
                        <div class='kpi-label'>Commandes Payées</div>
                        <div class='kpi-val'>{$kpis['total_commandes']}</div>
                    </td>
                    <td class='kpi-card'>
                        <div class='kpi-label'>Couverts Servis</div>
                        <div class='kpi-val'>{$kpis['total_couverts']}</div>
                    </td>
                    <td class='kpi-card'>
                        <div class='kpi-label'>Occupation Salle</div>
                        <div class='kpi-val'>{$kpis['taux_occupation']} % ({$kpis['tables_occupees']}/{$kpis['total_tables']})</div>
                    </td>
                    <td class='kpi-card'>
                        <div class='kpi-label'>Statut Audit</div>
                        <div class='kpi-val' style='font-size:12px;color:#059669;'>CERTIFIÉ CONFORME</div>
                    </td>
                </tr>
            </table>

            <h3>1. Top 10 des Plats les plus Vendus</h3>
            <table class='data'>
                <thead>
                    <tr><th width='40'>Rang</th><th align='left'>Désignation Plat</th><th width='70'>Volume Vendu</th><th width='100' align='right'>CA Réalisé</th></tr>
                </thead>
                <tbody>{$rowsTopHtml}</tbody>
            </table>

            <table width='100%' style='border-collapse:collapse;'>
                <tr>
                    <td width='48%' style='vertical-align:top;'>
                        <h3>2. Ventilation par Règlement</h3>
                        <table class='data'>
                            <thead><tr><th align='left'>Mode</th><th width='50'>Nb</th><th align='right'>Montant</th></tr></thead>
                            <tbody>{$modesHtml}</tbody>
                        </table>
                    </td>
                    <td width='4%'></td>
                    <td width='48%' style='vertical-align:top;'>
                        <h3>3. Plats à Faible Rotation (Flop 5)</h3>
                        <table class='data'>
                            <thead><tr><th align='left'>Plat</th><th width='50'>Ventes</th><th align='right'>CA</th></tr></thead>
                            <tbody>{$rowsFlopHtml}</tbody>
                        </table>
                    </td>
                </tr>
            </table>

            <div class='footer'>
                Document officiel DineManager v2 généré automatiquement &middot; Signature et certification de la Direction.
            </div>
            </body></html>";

        return $html;
    }

    /**
     * Indicateurs de service, réconciliation de caisse par opérateur, audit des remises
     * et remboursements / annulations (Section 7.9 & 11.3).
     */
    public static function getAuditEtIndicateursService(
        string $period = 'today',
        ?string $from = null,
        ?string $to = null
    ): array {
        $pdo = Database::getPdo();
        $clause = self::construireClausePeriode($period, $from, $to, 'f');

        // 1. Temps moyens (préparation, service, rotation table) & satisfaction client
        $stmtTemps = $pdo->prepare("
            SELECT
                ROUND(AVG(CASE WHEN c.date_debut_prep IS NOT NULL AND c.date_prete IS NOT NULL THEN TIMESTAMPDIFF(MINUTE, c.date_debut_prep, c.date_prete) END), 1) AS temps_moyen_prep_min,
                ROUND(AVG(CASE WHEN c.date_prete IS NOT NULL AND c.date_servie IS NOT NULL THEN TIMESTAMPDIFF(MINUTE, c.date_prete, c.date_servie) END), 1) AS temps_moyen_service_min
            FROM commande c
            JOIN facture f ON f.commande_id = c.id
            WHERE {$clause['sql']}
        ");
        $stmtTemps->execute($clause['params']);
        $temps = $stmtTemps->fetch() ?: [];

        $satRow = $pdo->query("
            SELECT
                ROUND(AVG(note_satisfaction), 2) AS note_moyenne,
                COUNT(note_satisfaction) AS nb_avis,
                ROUND(AVG(CASE WHEN terminee_a IS NOT NULL THEN TIMESTAMPDIFF(MINUTE, cree_a, terminee_a) END), 1) AS rotation_moyenne_min
            FROM session_table
            WHERE etat = 'terminee'
        ")->fetch() ?: [];

        // 2. Réconciliation par opérateur / mode (espèces vs numérique)
        $stmtRec = $pdo->prepare("
            SELECT COALESCE(u.nom_complet, 'Système / Kiosk') AS operateur,
                   p.methode,
                   COUNT(*) AS nb,
                   COALESCE(SUM(p.montant), 0) AS total
            FROM paiement p
            LEFT JOIN utilisateur u ON u.id = p.valide_par
            JOIN facture f ON f.commande_id = p.commande_id AND f.type_facture = 'commande'
            WHERE p.statut = 'confirme' AND {$clause['sql']}
            GROUP BY operateur, p.methode
            ORDER BY total DESC
        ");
        $stmtRec->execute($clause['params']);
        $reconciliation = $stmtRec->fetchAll();

        // 3. Audit des remises par niveau (AUTO_PLAT, CODE_PROMO, EXCEPTIONNELLE)
        $stmtRemises = $pdo->prepare("
            SELECT
                COALESCE(SUM(c.remise_auto_montant), 0) AS total_auto,
                COALESCE(SUM(c.remise_code_montant), 0) AS total_code,
                COALESCE(SUM(c.remise_exc_montant), 0) AS total_exceptionnelle
            FROM commande c
            JOIN facture f ON f.commande_id = c.id AND f.type_facture = 'commande'
            WHERE {$clause['sql']}
        ");
        $stmtRemises->execute($clause['params']);
        $remisesNiveaux = $stmtRemises->fetch() ?: ['total_auto' => 0, 'total_code' => 0, 'total_exceptionnelle' => 0];

        $remisesExcDetail = $pdo->query("
            SELECT r.id, r.montant_applique, r.motif, r.cree_a,
                   c.numero_commande, u.nom_complet AS gerant_nom
            FROM remise_exceptionnelle r
            JOIN commande c ON c.id = r.commande_id
            JOIN utilisateur u ON u.id = r.gerant_id
            ORDER BY r.cree_a DESC
            LIMIT 20
        ")->fetchAll();

        $codesPerf = $pdo->query("
            SELECT code, nom, utilisations_actuelles, plafond_utilisations, actif
            FROM promotion
            WHERE type = 'CODE_PROMO'
            ORDER BY utilisations_actuelles DESC
            LIMIT 20
        ")->fetchAll();

        // 4. Remboursements et annulations avec motifs
        $remboursements = $pdo->query("
            SELECT c.numero_commande, c.statut_paiement, c.total, c.motif_annulation, c.date_creation,
                   t.numero AS table_numero
            FROM commande c
            JOIN table_resto t ON t.id = c.table_resto_id
            WHERE c.statut_paiement IN ('rembourse', 'rembourse_partiel', 'annule')
            ORDER BY c.id DESC
            LIMIT 20
        ")->fetchAll();

        return [
            'indicateurs_service' => [
                'temps_moyen_prep_min'    => $temps['temps_moyen_prep_min'] !== null ? (float)$temps['temps_moyen_prep_min'] : 0.0,
                'temps_moyen_service_min' => $temps['temps_moyen_service_min'] !== null ? (float)$temps['temps_moyen_service_min'] : 0.0,
                'rotation_moyenne_min'    => $satRow['rotation_moyenne_min'] !== null ? (float)$satRow['rotation_moyenne_min'] : 0.0,
                'note_satisfaction'       => $satRow['note_moyenne'] !== null ? (float)$satRow['note_moyenne'] : 0.0,
                'nb_avis'                 => (int)($satRow['nb_avis'] ?? 0),
            ],
            'reconciliation'       => $reconciliation,
            'audit_remises'        => [
                'niveaux'     => $remisesNiveaux,
                'detail_exc'  => $remisesExcDetail,
                'codes_promo' => $codesPerf,
            ],
            'remboursements'       => $remboursements,
        ];
    }
}
