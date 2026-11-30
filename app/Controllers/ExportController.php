<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Session;
use App\Services\PdfService;
use Dompdf\Dompdf;

/**
 * DINEMANAGER — CONTRÔLEUR EXPORTS & RAPPORTS
 */
class ExportController extends Controller
{
    /**
     * Gestionnaire unifié de l'API Exports & Rapports (/api/export)
     */
    public function handleApi(Request $request): void
    {
        $user = Session::getUser();
        $pdo = Database::getPdo();

        $export = (string)$request->query('export', '');
        $action = (string)$request->query('action', $request->post('action', ''));
        $period = (string)$request->query('period', 'today');

        // Condition période (uniquement les factures/paiements confirmés)
        $dateCond = "f.statut = 'payee' AND DATE(f.date_facturation) = CURDATE()";
        $periodLabel = "Aujourd'hui (" . date('d/m/Y') . ')';

        if ($period === '7d') {
            $dateCond = "f.statut = 'payee' AND f.date_facturation >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
            $periodLabel = '7 derniers jours';
        } elseif ($period === '30d') {
            $dateCond = "f.statut = 'payee' AND f.date_facturation >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
            $periodLabel = '30 derniers jours';
        }

        // 1. ENVOI DU RAPPORT JOURNALIER PAR E-MAIL (POST)
        if ($action === 'send_daily_report_email') {
            $stmt = $pdo->query("SELECT COUNT(*) AS total_orders, COALESCE(SUM(total_net), 0) AS total_revenue FROM facture f WHERE f.statut = 'payee' AND DATE(f.date_facturation) = CURDATE()");
            $stats = $stmt->fetch();
            $ca = number_format((float)$stats['total_revenue'], 0, ',', ' ') . ' FCFA';
            $nbCmd = (int)$stats['total_orders'];

            $subject = 'DineManager — Rapport Journalier de Ventes (' . date('d/m/Y') . ')';
            $body = "
                <h2>DineManager — Rapport d'activité journalière</h2>
                <p><strong>Date :</strong> " . date('d/m/Y H:i') . "</p>
                <p><strong>Chiffre d'Affaires réalisé :</strong> {$ca}</p>
                <p><strong>Nombre d'additions encaissées :</strong> {$nbCmd}</p>
                <hr>
                <p>Ce rapport a été généré automatiquement par l'application DineManager.</p>
            ";

            $recipient = $user['email'] ?? 'dinemanager@mama6049.odns.fr';
            // Comportement d'origine conservé (voir Problèmes remarqués : send_system_email non défini)
            send_system_email($recipient, $subject, $body);

            $this->success([], 'Rapport journalier transmis par e-mail avec succès à ' . htmlspecialchars($recipient) . '.');
            return;
        }

        // 2. EXPORT RAPPORT EN WORD (.DOC)
        if ($export === 'sales_word') {
            $stmt = $pdo->query("
                SELECT f.numero_facture, f.total_net, f.mode_paiement, f.date_facturation, u.nom_complet AS caissier
                FROM facture f
                LEFT JOIN utilisateur u ON f.caissier_id = u.id
                WHERE $dateCond
                ORDER BY f.id DESC
            ");
            $rows = $stmt->fetchAll();

            header('Content-Type: application/vnd.ms-word; charset=utf-8');
            header('Content-Disposition: attachment; filename=DineManager_Rapport_Ventes_' . date('Ymd') . '.doc');
            header('Pragma: no-cache');
            header('Expires: 0');

            echo "<html xmlns:o='urn:schemas-microsoft-com:office:office' xmlns:w='urn:schemas-microsoft-com:office:word' xmlns='http://www.w3.org/TR/REC-html40'>";
            echo "<head><meta charset='utf-8'><title>Rapport des Ventes DineManager</title><style>body{font-family:Arial,sans-serif;}table{border-collapse:collapse;width:100%;}th,td{border:1px solid #ccc;padding:8px;text-align:left;}th{background:#f4f4f4;}</style></head><body>";
            echo "<h2>DineManager — Rapport des Ventes ({$periodLabel})</h2>";
            echo '<p>Généré le ' . date('d/m/Y à H:i') . ' par ' . htmlspecialchars($user['nom_complet'] ?? '') . '</p>';
            echo "<table><thead><tr><th>N° Facture</th><th>Date</th><th>Mode Paiement</th><th>Montant Net</th><th>Caissier</th></tr></thead><tbody>";
            $total = 0;
            foreach ($rows as $r) {
                $total += (float)$r['total_net'];
                echo "<tr><td>{$r['numero_facture']}</td><td>{$r['date_facturation']}</td><td>{$r['mode_paiement']}</td><td>" . number_format((float)$r['total_net'], 0, ',', ' ') . ' FCFA</td><td>' . htmlspecialchars($r['caissier'] ?? '') . '</td></tr>';
            }
            echo "</tbody><tfoot><tr><th colspan='3'>Total consolidé</th><th colspan='2'>" . number_format($total, 0, ',', ' ') . ' FCFA</th></tr></tfoot></table>';
            echo '</body></html>';
            exit;
        }

        // 3. EXPORT MENU EN WORD (.DOC)
        if ($export === 'menu_word') {
            $stmt = $pdo->query("
                SELECT p.nom, p.description, p.prix, c.nom AS categorie
                FROM plat p
                JOIN categorie c ON p.categorie_id = c.id
                WHERE p.actif = 1 AND p.disponible = 1
                ORDER BY c.ordre_affichage ASC, p.nom ASC
            ");
            $dishes = $stmt->fetchAll();

            header('Content-Type: application/vnd.ms-word; charset=utf-8');
            header('Content-Disposition: attachment; filename=DineManager_Menu_Officiel_' . date('Ymd') . '.doc');
            header('Pragma: no-cache');
            header('Expires: 0');

            echo "<html xmlns:o='urn:schemas-microsoft-com:office:office' xmlns:w='urn:schemas-microsoft-com:office:word' xmlns='http://www.w3.org/TR/REC-html40'>";
            echo "<head><meta charset='utf-8'><title>Menu Officiel DineManager</title><style>body{font-family:Georgia,serif;max-width:800px;margin:auto;}h1{text-align:center;color:#E73F0B;}h2{color:#2F2F2D;border-bottom:1px solid #ddd;padding-bottom:5px;}.item{margin-bottom:12px;}.item-name{font-weight:bold;}.item-price{float:right;color:#6F871E;font-weight:bold;}.item-desc{font-size:0.9em;color:#666;font-style:italic;}</style></head><body>";
            echo "<h1>DineManager — Carte & Menu</h1><p style='text-align:center;'>Gastronomie Camerounaise & Spécialités Internationales</p><hr>";

            $currentCat = '';
            foreach ($dishes as $d) {
                if ($d['categorie'] !== $currentCat) {
                    $currentCat = $d['categorie'];
                    echo '<h2>' . htmlspecialchars($currentCat) . '</h2>';
                }
                echo "<div class='item'>";
                echo "<span class='item-price'>" . number_format((float)$d['prix'], 0, ',', ' ') . ' FCFA</span>';
                echo "<div class='item-name'>" . htmlspecialchars($d['nom']) . '</div>';
                if (!empty($d['description'])) {
                    echo "<div class='item-desc'>" . htmlspecialchars($d['description']) . '</div>';
                }
                echo '</div>';
            }
            echo '</body></html>';
            exit;
        }

        // 4. EXPORT RAPPORT JOURNALIER — vrai fichier PDF généré côté serveur (Dompdf)
        if ($export === 'daily_pdf') {
            if (!class_exists(Dompdf::class)) {
                http_response_code(500);
                exit('Dompdf est introuvable : lancez « composer require dompdf/dompdf » ou envoyez le dossier vendor/.');
            }

            $stmt = $pdo->query("
                SELECT COUNT(*) AS total_orders,
                       COALESCE(SUM(total_net), 0) AS total_revenue,
                       COALESCE(AVG(total_net), 0) AS avg_ticket
                FROM facture f
                WHERE $dateCond
            ");
            $stats = $stmt->fetch();

            $itemsStmt = $pdo->query("
                SELECT p.nom, SUM(lc.quantite) AS qty, SUM(lc.total_ligne) AS total
                FROM ligne_commande lc
                JOIN plat p ON lc.plat_id = p.id
                JOIN commande c ON lc.commande_id = c.id
                JOIN facture f ON f.commande_id = c.id
                WHERE $dateCond
                GROUP BY p.id
                ORDER BY qty DESC
            ");
            $topItems = $itemsStmt->fetchAll();

            ob_start();
            ?>
            <!DOCTYPE html>
            <html lang="fr">
            <head>
              <meta charset="UTF-8">
              <style>
                @page { margin: 28px 36px; }
                body { font-family: 'DejaVu Sans', sans-serif; font-size: 12px; color: #222; }
                .title { font-size: 20px; font-weight: bold; color: #E73F0B; margin: 0 0 4px; }
                .sub { color: #666; font-size: 11px; margin: 0; }
                .rule { border-bottom: 2px solid #E73F0B; margin: 10px 0 20px; }
                table.kpi { width: 100%; border-collapse: separate; border-spacing: 8px 0; margin-bottom: 24px; }
                table.kpi td { width: 33%; border: 1px solid #ddd; background: #fafafa; padding: 10px; vertical-align: top; }
                .kpi-label { font-size: 10px; color: #666; }
                .kpi-val { font-size: 16px; font-weight: bold; color: #111; margin-top: 6px; }
                h3 { font-size: 14px; margin: 0 0 8px; }
                table.items { width: 100%; border-collapse: collapse; }
                table.items th, table.items td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                table.items th { background: #f4f4f4; }
                .center { text-align: center; }
                .right { text-align: right; }
                .empty { text-align: center; color: #888; }
                .foot { margin-top: 24px; font-size: 10px; color: #888; }
              </style>
            </head>
            <body>
              <h1 class="title">DineManager — Rapport d'Activité</h1>
              <p class="sub">Période : <?= htmlspecialchars($periodLabel) ?> | Généré le <?= date('d/m/Y H:i') ?> par <?= htmlspecialchars($user['nom_complet'] ?? '') ?></p>
              <div class="rule"></div>

              <table class="kpi">
                <tr>
                  <td>
                    <div class="kpi-label">Chiffre d'Affaires</div>
                    <div class="kpi-val"><?= number_format((float)$stats['total_revenue'], 0, ',', ' ') ?> FCFA</div>
                  </td>
                  <td>
                    <div class="kpi-label">Nombre de Commandes Réglées</div>
                    <div class="kpi-val"><?= (int)$stats['total_orders'] ?></div>
                  </td>
                  <td>
                    <div class="kpi-label">Panier Moyen (Ticket)</div>
                    <div class="kpi-val"><?= number_format((float)$stats['avg_ticket'], 0, ',', ' ') ?> FCFA</div>
                  </td>
                </tr>
              </table>

              <h3>Détail des ventes de plats sur la période</h3>
              <table class="items">
                <thead>
                  <tr>
                    <th>Plat</th>
                    <th class="center">Quantité vendue</th>
                    <th class="right">Total Chiffre d'Affaires</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($topItems)): ?>
                    <tr><td colspan="3" class="empty">Aucune vente enregistrée sur cette période.</td></tr>
                  <?php else: ?>
                    <?php foreach ($topItems as $item): ?>
                      <tr>
                        <td><?= htmlspecialchars($item['nom']) ?></td>
                        <td class="center"><?= (int)$item['qty'] ?></td>
                        <td class="right"><?= number_format((float)$item['total'], 0, ',', ' ') ?> FCFA</td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>

              <p class="foot">Document généré automatiquement par DineManager.</p>
            </body>
            </html>
            <?php
            $html = ob_get_clean();
            $filename = 'DineManager_Rapport_' . date('Ymd_His') . '.pdf';
            PdfService::streamHtml($html, $filename, true);
        }

        $this->error('Format ou action non reconnu.', 404);
    }
}
