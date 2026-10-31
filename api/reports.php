<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
header('Cache-Control: no-store');
$user = dm_current_user();
if (!$user || ($user['role'] ?? '') !== 'gerant') {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Accès réservé au gérant.'], JSON_UNESCAPED_UNICODE);
    exit;
}
require_once __DIR__ . '/../includes/db.php';

function reportJson(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function sendRtf(string $filename, array $lines): never
{
    $escape = static function (string $text): string {
        $text = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text) ?: $text;
        return str_replace(['\\', '{', '}'], ['\\\\', '\\{', '\\}'], $text);
    };
    $body = '{\\rtf1\\ansi\\deff0{\\fonttbl{\\f0 Aptos;}}{\\colortbl;\\red231\\green63\\blue11;\\red43\\green18\\blue16;\\red87\\green115\\blue11;\\red107\\green82\\blue78;}\\f0\\fs22\\cf3 ';
    foreach ($lines as $index => $line) {
        $line = (string) $line;
        if ($index === 0) {
            $body .= '\\qc\\cf1\\b\\fs36 ' . $escape($line) . '\\b0\\par\\par\\ql\\cf4\\fs20 ';
        } elseif (str_starts_with($line, 'Commande | Date |')) {
            $body .= '\\cb2\\cf1\\b\\fs18 ' . $escape($line) . '\\b0\\par\\cb0\\cf3\\fs20 ';
        } elseif (str_contains($line, ' | ')) {
            $body .= '\\cf2\\fs18 ' . $escape($line) . '\\par ';
        } elseif ($line === '' || (function_exists('mb_strtoupper') ? $line === mb_strtoupper($line, 'UTF-8') : strtoupper($line) === $line)) {
            $body .= '\\par\\cf1\\b\\fs24 ' . $escape($line) . '\\b0\\par\\cf3\\fs21 ';
        } else {
            $body .= '\\cf2\\fs21 ' . $escape($line) . '\\par ';
        }
    }
    $body .= '}';
    header('Content-Type: application/rtf; charset=Windows-1252');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo $body;
    exit;
}

function reportData(PDO $pdo, string $period): array
{
    $days = ['today' => 1, '7d' => 7, '30d' => 30][$period] ?? 1;
    $start = $days === 1 ? (new DateTimeImmutable('today'))->format('Y-m-d H:i:s') : (new DateTimeImmutable("-{$days} days"))->format('Y-m-d H:i:s');
    $paid = $pdo->prepare(
        'SELECT c.id, c.numero_commande, c.table_resto_id, t.numero AS table_numero, u.nom_complet AS serveur, '
        . 'f.numero_facture, f.sous_total, f.remise_pourcent, f.remise_montant, f.total_net, f.mode_paiement, '
        . 'f.reference_transaction, f.date_facturation, GROUP_CONCAT(CONCAT(l.quantite, "x ", p.nom) ORDER BY p.nom SEPARATOR ", ") AS articles '
        . 'FROM facture f JOIN commande c ON c.id = f.commande_id JOIN table_resto t ON t.id = c.table_resto_id '
        . 'JOIN utilisateur u ON u.id = c.serveur_id LEFT JOIN ligne_commande l ON l.commande_id = c.id '
        . 'LEFT JOIN plat p ON p.id = l.plat_id WHERE f.date_facturation >= ? AND f.date_facturation <= NOW() '
        . 'GROUP BY c.id, c.numero_commande, c.table_resto_id, t.numero, u.nom_complet, f.numero_facture, f.sous_total, '
        . 'f.remise_pourcent, f.remise_montant, f.total_net, f.mode_paiement, f.reference_transaction, f.date_facturation '
        . 'ORDER BY f.date_facturation DESC'
    );
    $paid->execute([$start]);
    $rows = $paid->fetchAll();
    $totals = ['especes' => 0.0, 'mobile_money' => 0.0, 'carte' => 0.0];
    $dishQuery = $pdo->prepare(
        'SELECT p.nom, cat.nom AS categorie, l.prix_unitaire, SUM(l.quantite) AS quantite, SUM(l.total_ligne) AS ca '
        . 'FROM facture f JOIN commande c ON c.id = f.commande_id JOIN ligne_commande l ON l.commande_id = c.id '
        . 'JOIN plat p ON p.id = l.plat_id JOIN categorie cat ON cat.id = p.categorie_id '
        . 'WHERE f.date_facturation >= ? AND f.date_facturation <= NOW() GROUP BY p.id, p.nom, cat.nom, l.prix_unitaire ORDER BY ca DESC LIMIT 10'
    );
    $dishQuery->execute([$start]);
    $topDishes = array_map(static fn(array $dish): array => [
        'name' => $dish['nom'], 'category' => $dish['categorie'], 'price' => (float) $dish['prix_unitaire'],
        'qty' => (int) $dish['quantite'], 'revenue' => (float) $dish['ca'],
    ], $dishQuery->fetchAll());
    $salesQuery = $pdo->prepare(
        'SELECT DATE(f.date_facturation) AS jour, COUNT(*) AS commandes, SUM(f.total_net) AS ca FROM facture f '
        . 'WHERE f.date_facturation >= ? AND f.date_facturation <= NOW() GROUP BY DATE(f.date_facturation) ORDER BY jour'
    );
    $salesQuery->execute([$start]);
    $dailySales = array_map(static fn(array $day): array => [
        'label' => date('d/m', strtotime($day['jour'])), 'orders' => (int) $day['commandes'], 'revenue' => (float) $day['ca'],
    ], $salesQuery->fetchAll());
    foreach ($rows as $row) $totals[$row['mode_paiement']] = ($totals[$row['mode_paiement']] ?? 0) + (float) $row['total_net'];
    $revenue = array_sum(array_map(static fn(array $row): float => (float) $row['total_net'], $rows));
    $count = count($rows);
    $orders = array_map(static fn(array $row): array => [
        'number' => $row['numero_commande'], 'invoice' => $row['numero_facture'], 'date' => $row['date_facturation'],
        'paidAt' => date('d/m/Y H:i', strtotime($row['date_facturation'])), 'table' => (int) $row['table_numero'],
        'server' => $row['serveur'], 'itemsText' => $row['articles'] ?: '—', 'subtotal' => (float) $row['sous_total'],
        'discountPercent' => (float) $row['remise_pourcent'], 'discountAmount' => (float) $row['remise_montant'],
        'total' => (float) $row['total_net'], 'payment' => $row['mode_paiement'],
        'paymentLabel' => ['especes' => 'Espèces', 'mobile_money' => 'Mobile Money', 'carte' => 'Carte bancaire'][$row['mode_paiement']] ?? $row['mode_paiement'],
        'reference' => $row['reference_transaction'] ?: '—',
        'items' => [],
    ], $rows);
    foreach ($orders as &$order) {
        $itemsQuery = $pdo->prepare('SELECT p.nom, l.quantite AS qty, l.prix_unitaire AS price FROM ligne_commande l JOIN plat p ON p.id = l.plat_id JOIN commande c ON c.id = l.commande_id JOIN facture f ON f.commande_id = c.id WHERE c.numero_commande = ?');
        $itemsQuery->execute([$order['number']]);
        $order['items'] = array_map(static fn(array $item): array => ['name' => $item['nom'], 'qty' => (int) $item['qty'], 'price' => (float) $item['price']], $itemsQuery->fetchAll());
    }
    unset($order);
    $daily = $pdo->query("SELECT SUM(statut = 'occupied') AS occupied, COUNT(*) AS total FROM table_resto")->fetch();
    return [
        'totalRevenue' => $revenue, 'totalOrders' => $count, 'avgTicket' => $count ? $revenue / $count : 0,
        'totalDiscounts' => array_sum(array_map(static fn(array $row): float => (float) $row['remise_montant'], $rows)),
        'paymentSplit' => $totals, 'dailySales' => $dailySales, 'topDishes' => $topDishes, 'orders' => $orders,
        'occupiedTables' => (int) ($daily['occupied'] ?? 0), 'totalTables' => (int) ($daily['total'] ?? 0),
        'label' => ['today' => 'Aujourd’hui', '7d' => '7 derniers jours', '30d' => '30 derniers jours'][$period] ?? 'Aujourd’hui',
        'labelSuffix' => ['today' => 'du jour', '7d' => 'des 7 derniers jours', '30d' => 'des 30 derniers jours'][$period] ?? 'du jour',
    ];
}

try {
    $pdo = db();
    $format = (string) ($_GET['format'] ?? 'json');
    if ($format === 'word') {
        $data = reportData($pdo, (string) ($_GET['period'] ?? 'today'));
        $lines = ['DINEMANAGER — RAPPORT DES VENTES', 'Période : ' . $data['label'], 'Document généré le : ' . date('d/m/Y à H:i'), '', 'SYNTHÈSE FINANCIÈRE', 'Chiffre d’affaires : ' . number_format($data['totalRevenue'], 0, ',', ' ') . ' FCFA', 'Commandes encaissées : ' . $data['totalOrders'], 'Ticket moyen : ' . number_format($data['avgTicket'], 0, ',', ' ') . ' FCFA', 'Remises accordées : ' . number_format($data['totalDiscounts'], 0, ',', ' ') . ' FCFA', '', 'DÉTAIL DES ENCAISSEMENTS', 'Commande | Date | Table | Serveur | Articles | Paiement | Total'];
        foreach ($data['orders'] as $order) $lines[] = $order['number'] . ' | ' . $order['paidAt'] . ' | Table ' . $order['table'] . ' | ' . $order['server'] . ' | ' . $order['itemsText'] . ' | ' . $order['paymentLabel'] . ' | ' . number_format($order['total'], 0, ',', ' ') . ' FCFA';
        if (!$data['orders']) $lines[] = 'Aucune commande encaissée sur cette période.';
        sendRtf('Rapport_Ventes_DineManager.rtf', $lines);
    }
    if ($format === 'menu-word') {
        $query = $pdo->query('SELECT p.nom, p.description, p.prix, c.nom AS categorie FROM plat p JOIN categorie c ON c.id = p.categorie_id WHERE p.disponible = 1 ORDER BY c.ordre_affichage, c.nom, p.nom');
        $lines = ['DINEMANAGER — MENU DU JOUR', 'Carte disponible — ' . date('d/m/Y')];
        $category = null;
        foreach ($query->fetchAll() as $dish) {
            if ($category !== $dish['categorie']) { $category = $dish['categorie']; $lines[] = ''; $lines[] = mb_strtoupper((string) $category, 'UTF-8'); }
            $lines[] = $dish['nom'] . '  —  ' . number_format((float) $dish['prix'], 0, ',', ' ') . ' FCFA' . ($dish['description'] ? ' | ' . $dish['description'] : '');
        }
        if (count($lines) === 2) $lines[] = 'Aucun plat disponible.';
        sendRtf('Menu_Du_Jour_DineManager.rtf', $lines);
    }
    if ($format === 'menu-csv') {
        $query = $pdo->query('SELECT p.nom, p.description, p.prix, c.nom AS categorie FROM plat p JOIN categorie c ON c.id = p.categorie_id WHERE p.disponible = 1 ORDER BY c.ordre_affichage, c.nom, p.nom');
        $csvCell = static fn($value): string => '"' . str_replace('"', '""', (string) ($value ?? '')) . '"';
        $rows = [
            ['DINEMANAGER — MENU DU JOUR'],
            ['Date d’édition', date('d/m/Y H:i')],
            [],
            ['Catégorie', 'Plat', 'Description', 'Prix (FCFA)'],
        ];
        foreach ($query->fetchAll() as $dish) $rows[] = [$dish['categorie'], $dish['nom'], $dish['description'] ?? '', number_format((float) $dish['prix'], 0, ',', ' ')];
        if (count($rows) === 4) $rows[] = ['', 'Aucun plat disponible', '', ''];
        $csv = "\xEF\xBB\xBF" . implode("\r\n", array_map(static fn(array $row): string => implode(';', array_map($csvCell, $row)), $rows));
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="Menu_Du_Jour_DineManager.csv"');
        echo $csv;
        exit;
    }
    if ($format === 'menu') {
        $query = $pdo->query('SELECT p.nom, p.description, p.prix, c.nom AS categorie FROM plat p JOIN categorie c ON c.id = p.categorie_id WHERE p.disponible = 1 ORDER BY c.ordre_affichage, c.nom, p.nom');
        reportJson(['success' => true, 'dishes' => array_map(static fn(array $dish): array => ['name' => $dish['nom'], 'description' => $dish['description'], 'price' => (float) $dish['prix'], 'category' => $dish['categorie']], $query->fetchAll())]);
    }
    if ($format === 'pdf') {
        $period = (string) ($_GET['period'] ?? 'today');
        $data = reportData($pdo, $period);
        $autoload = __DIR__ . '/../includes/vendor/dompdf/autoload.inc.php';
        if (!is_file($autoload)) reportJson(['success' => false, 'message' => 'La bibliothèque PDF Dompdf est manquante.'], 503);
        require_once $autoload;
        $escape = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $money = static fn($value): string => number_format((float) $value, 0, ',', ' ') . ' FCFA';
        $items = '';
        foreach ($data['orders'] as $order) $items .= '<tr><td>'.$escape($order['number']).'</td><td>'.$escape($order['paidAt']).'</td><td>'.$escape($order['table']).'</td><td>'.$escape($order['server']).'</td><td>'.$escape($order['paymentLabel']).'</td><td class="right">'.$escape($money($order['total'])).'</td></tr>';
        if ($items === '') $items = '<tr><td colspan="6">Aucune commande encaissée pendant cette période.</td></tr>';
        $html = '<!doctype html><html lang="fr"><meta charset="utf-8"><style>@page{margin:18mm}body{font-family:DejaVu Sans;color:#2B1210;font-size:10px}h1{color:#E73F0B}.meta{padding:12px;background:#FAF7EE;margin:18px 0}.kpis{width:100%;background:#FFFDF7;border-collapse:collapse}.kpis td{padding:10px;border:1px solid #E6DCBF}table.orders{width:100%;border-collapse:collapse;margin-top:22px}th{background:#2B1210;color:white}td,th{padding:8px;border-bottom:1px solid #E6DCBF;text-align:left}.right{text-align:right}</style><h1>DineManager — Rapport fiscal</h1><div class="meta">Période : '.$escape($data['label']).' · Généré le '.date('d/m/Y H:i').'</div><table class="kpis"><tr><td>Chiffre d’affaires<br><b>'.$escape($money($data['totalRevenue'])).'</b></td><td>Commandes encaissées<br><b>'.$data['totalOrders'].'</b></td><td>Ticket moyen<br><b>'.$escape($money($data['avgTicket'])).'</b></td></tr></table><h2>Ventilation des paiements</h2><p>Espèces : '.$escape($money($data['paymentSplit']['especes'])).' · Mobile Money : '.$escape($money($data['paymentSplit']['mobile_money'])).' · Carte : '.$escape($money($data['paymentSplit']['carte'])).'</p><h2>Détail des encaissements</h2><table class="orders"><thead><tr><th>Commande</th><th>Date</th><th>Table</th><th>Serveur</th><th>Paiement</th><th>Total</th></tr></thead><tbody>'.$items.'</tbody></table></html>';
        $options = new Dompdf\Options(); $options->set('defaultFont', 'DejaVu Sans'); $options->set('isRemoteEnabled', false);
        $pdf = new Dompdf\Dompdf($options); $pdf->loadHtml($html, 'UTF-8'); $pdf->setPaper('A4', 'landscape'); $pdf->render();
        header('Content-Type: application/pdf'); header('Content-Disposition: attachment; filename="Rapport_Fiscal_DineManager_'.$period.'.pdf"');
        echo $pdf->output(); exit;
    }
    if ($format === 'email') {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') reportJson(['success' => false, 'message' => 'Méthode non autorisée.'], 405);
        $expected = (string) ($_SESSION['dm_csrf_token'] ?? '');
        $provided = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if ($expected === '' || !hash_equals($expected, $provided)) reportJson(['success' => false, 'message' => 'Session expirée. Recharge la page puis réessaie.'], 403);
        $configPath = __DIR__ . '/../includes/mail-config.local.php';
        if (!is_file($configPath)) reportJson(['success' => false, 'message' => 'Configuration SMTP absente. Configure includes/mail-config.local.php pour Gmail.'], 503);
        $config = require $configPath;
        if (!is_array($config) || empty($config['host']) || empty($config['username']) || empty($config['password']) || empty($config['from_email'])) reportJson(['success' => false, 'message' => 'Configuration SMTP incomplète.'], 503);
        $period = (string) ($_GET['period'] ?? 'today'); $data = reportData($pdo, $period);
        require_once __DIR__ . '/../includes/vendor/dompdf/autoload.inc.php';
        $mailPath = __DIR__ . '/../includes/vendor/PHPMailer-7.1.1/src/';
        require_once $mailPath . 'Exception.php'; require_once $mailPath . 'SMTP.php'; require_once $mailPath . 'PHPMailer.php';
        $html = '<h1>DineManager — Rapport journalier</h1><p>Période : '.htmlspecialchars($data['label'], ENT_QUOTES, 'UTF-8').'</p><p>Chiffre d’affaires : '.number_format($data['totalRevenue'], 0, ',', ' ').' FCFA</p><p>Commandes encaissées : '.$data['totalOrders'].'</p>';
        $options = new Dompdf\Options(); $options->set('defaultFont', 'DejaVu Sans'); $pdf = new Dompdf\Dompdf($options); $pdf->loadHtml($html, 'UTF-8'); $pdf->render();
        try {
            $mail = new PHPMailer\PHPMailer\PHPMailer(true); $mail->isSMTP(); $mail->Host = (string) $config['host']; $mail->SMTPAuth = true;
            $mail->Username = (string) $config['username']; $mail->Password = preg_replace('/\s+/', '', (string) $config['password']); $mail->Port = (int) ($config['port'] ?? 587);
            $mail->SMTPSecure = strtolower((string) ($config['encryption'] ?? 'tls')) === 'ssl' ? PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS : PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->CharSet = PHPMailer\PHPMailer\PHPMailer::CHARSET_UTF8; $mail->setFrom((string) $config['from_email'], (string) ($config['from_name'] ?? 'DineManager'));
            $recipient = filter_var((string) ($user['email'] ?? ''), FILTER_VALIDATE_EMAIL);
            if (!$recipient) reportJson(['success' => false, 'message' => 'Le compte du gérant ne contient pas d’adresse e-mail valide.'], 422);
            $mail->addAddress($recipient, (string) $user['name']); $mail->Subject = 'Rapport DineManager — ' . $data['label'];
            $mail->Body = '<p>Bonjour '.htmlspecialchars((string) $user['name'], ENT_QUOTES, 'UTF-8').',</p><p>Votre rapport est joint à ce message.</p>';
            $mail->AltBody = 'Votre rapport DineManager est joint à ce message.'; $mail->addStringAttachment($pdf->output(), 'Rapport_Fiscal_DineManager_'.$period.'.pdf', 'base64', 'application/pdf'); $mail->send();
            reportJson(['success' => true, 'message' => 'Rapport envoyé à ' . $recipient . '. Pense à vérifier les courriers indésirables.']);
        } catch (Throwable $error) {
            error_log('DineManager report email failed: ' . $error->getMessage());
            reportJson(['success' => false, 'message' => 'Échec de l’envoi. Vérifie la configuration Gmail SMTP et les journaux PHP de XAMPP.'], 502);
        }
    }
    $period = (string) ($_GET['period'] ?? 'today');
    reportJson(['success' => true, 'stats' => reportData($pdo, $period)]);
} catch (Throwable $error) {
    error_log('DineManager reports failed: ' . $error->getMessage());
    reportJson(['success' => false, 'message' => 'Impossible de lire les rapports depuis MySQL. Vérifie que XAMPP et la base dinemanager_db sont actifs.'], 500);
}
