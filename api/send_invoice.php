<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function invoice_reply(array $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    invoice_reply(['success' => false, 'message' => 'Méthode non autorisée.'], 405);
}
$user = dm_current_user();
if (!$user || !in_array($user['role'] ?? '', ['caissier', 'gerant'], true)) {
    invoice_reply(['success' => false, 'message' => 'Accès réservé à la caisse et au gérant.'], 403);
}
$expectedToken = (string) ($_SESSION['dm_csrf_token'] ?? '');
$providedToken = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
if ($expectedToken === '' || !hash_equals($expectedToken, $providedToken)) {
    invoice_reply(['success' => false, 'message' => 'Session expirée. Recharge la page puis réessaie.'], 403);
}
if (!str_contains(strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? '')), 'application/json')) {
    invoice_reply(['success' => false, 'message' => 'Format de requête invalide.'], 415);
}

$configPath = __DIR__ . '/../includes/mail-config.local.php';
if (!is_file($configPath)) {
    invoice_reply(['success' => false, 'message' => 'La configuration SMTP manque. Copie includes/mail-config.example.php en includes/mail-config.local.php et renseigne ton service e-mail.'], 503);
}
$mailConfig = require $configPath;
if (!is_array($mailConfig) || empty($mailConfig['host']) || empty($mailConfig['username'])
    || empty($mailConfig['password']) || empty($mailConfig['from_email'])
    || !filter_var((string) $mailConfig['from_email'], FILTER_VALIDATE_EMAIL)) {
    invoice_reply(['success' => false, 'message' => 'La configuration SMTP est incomplète ou invalide.'], 503);
}

$composerAutoload = __DIR__ . '/../vendor/autoload.php';
$dompdfAutoload = __DIR__ . '/../includes/vendor/dompdf/autoload.inc.php';
$phpMailerPath = __DIR__ . '/../includes/vendor/PHPMailer-7.1.1/src/';
if (is_file($composerAutoload)) {
    require_once $composerAutoload;
} elseif (is_file($dompdfAutoload) && is_file($phpMailerPath . 'PHPMailer.php')) {
    require_once $dompdfAutoload;
    require_once $phpMailerPath . 'Exception.php';
    require_once $phpMailerPath . 'SMTP.php';
    require_once $phpMailerPath . 'PHPMailer.php';
} else {
    invoice_reply(['success' => false, 'message' => 'Les bibliothèques PDF ou e-mail manquent dans includes/vendor.'], 503);
}

$data = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($data)) invoice_reply(['success' => false, 'message' => 'Données de facture invalides.'], 400);
$recipient = filter_var(trim((string) ($data['recipient'] ?? '')), FILTER_VALIDATE_EMAIL);
if (!$recipient) invoice_reply(['success' => false, 'message' => 'Adresse e-mail du client invalide.'], 422);
$order = $data['order'] ?? null;
if (!is_array($order) || !is_array($order['items'] ?? null) || count($order['items']) > 100) {
    invoice_reply(['success' => false, 'message' => 'La commande ou ses articles sont invalides.'], 422);
}

$escape = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$invoiceNumber = trim((string) ($order['invoiceNumber'] ?? ''));
if ($invoiceNumber === '') $invoiceNumber = 'FACT-' . preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($order['orderNumber'] ?? ''));
$invoiceDate = date('d/m/Y H:i');
$tableNumber = $escape($order['tableNumber'] ?? '—');
$serverName = $escape($order['serverName'] ?? 'Non renseigné');
$customerName = $escape($order['customerName'] ?? 'Client de passage');
$itemsHtml = '';
$subtotal = 0.0;
foreach ($order['items'] as $index => $item) {
    if (!is_array($item)) continue;
    $name = $escape($item['name'] ?? 'Article');
    $qty = max(0, (float) ($item['qty'] ?? 0));
    $price = max(0, (float) ($item['price'] ?? 0));
    $lineTotal = $qty * $price;
    $subtotal += $lineTotal;
    $itemsHtml .= '<tr><td class="center">' . ($index + 1) . '</td><td>' . $name . '</td><td class="center">' . $escape($qty) . '</td><td class="right">' . number_format($price, 0, ',', ' ') . '</td><td class="right">' . number_format($lineTotal, 0, ',', ' ') . '</td></tr>';
}
if ($itemsHtml === '') invoice_reply(['success' => false, 'message' => 'Cette commande ne contient aucun article.'], 422);
$discountPercent = min(100, max(0, (float) ($order['discountPercent'] ?? 0)));
$discount = min($subtotal, max(0, (float) ($order['discountAmount'] ?? round($subtotal * $discountPercent / 100))));
$total = max(0, $subtotal - $discount);
$money = static fn(float $amount): string => number_format($amount, 0, ',', ' ') . ' FCFA';
$html = '<!doctype html><html lang="fr"><head><meta charset="utf-8"><style>
@page{margin:18mm}body{font-family:DejaVu Sans,Arial,sans-serif;color:#2B1210;font-size:11px}.head{width:100%;border-bottom:4px solid #E73F0B;padding-bottom:14px}.brand{font-size:20px;font-weight:bold}.orange{color:#E73F0B}.title{text-align:right;font-size:24px;font-weight:bold;color:#E73F0B}.meta{width:100%;margin:22px 0;border-collapse:collapse}.meta td{width:50%;padding:8px;background:#FAF7EE}.label{color:#765E58;font-size:9px;font-weight:bold}.items{width:100%;border-collapse:collapse}.items th{background:#2B1210;color:#fff;padding:9px 6px;text-align:left}.items td{padding:9px 6px;border-bottom:1px solid #E6DCBF}.center{text-align:center}.right{text-align:right}.totals{width:46%;margin:20px 0 0 auto;border-collapse:collapse}.totals td{padding:7px;border-bottom:1px solid #E6DCBF}.grand td{background:#E73F0B;color:#fff;font-weight:bold;font-size:13px}.foot{margin-top:45px;border-top:1px solid #E6DCBF;padding-top:10px;color:#765E58}</style></head><body>
<table class="head"><tr><td><div class="brand">DINEMANAGER</div><div class="label">RESTAURANT · GASTRONOMIE & SERVICE</div><p>Akwa / Bonanjo, Douala<br>Tél. : +237 699 00 11 22</p></td><td class="title">FACTURE<br><span style="font-size:12px;color:#2B1210">' . $escape($invoiceNumber) . '</span></td></tr></table>
<table class="meta"><tr><td><span class="label">FACTURÉ À</span><br><b>' . $customerName . '</b><br>' . $escape($recipient) . '</td><td><span class="label">DÉTAILS</span><br>Date : ' . $escape($invoiceDate) . '<br>Table : ' . $tableNumber . '<br>Serveur : ' . $serverName . '</td></tr></table>
<table class="items"><thead><tr><th>N°</th><th>Désignation</th><th>Qté</th><th>Prix unitaire (FCFA)</th><th>Total (FCFA)</th></tr></thead><tbody>' . $itemsHtml . '</tbody></table>
<table class="totals"><tr><td>Sous-total</td><td class="right">' . $escape($money($subtotal)) . '</td></tr><tr><td>Remise (' . $escape($discountPercent) . '%)</td><td class="right">-' . $escape($money($discount)) . '</td></tr><tr class="grand"><td>TOTAL À PAYER</td><td class="right">' . $escape($money($total)) . '</td></tr></table>
<p class="foot">Merci de votre visite. Nous serons heureux de vous accueillir à nouveau.<br>DineManager · Douala, Cameroun</p></body></html>';

$mail = null;
try {
    $options = new Dompdf\Options();
    $options->set('defaultFont', 'DejaVu Sans');
    $options->set('isRemoteEnabled', false);
    $pdf = new Dompdf\Dompdf($options);
    $pdf->loadHtml($html, 'UTF-8');
    $pdf->setPaper('A4', 'portrait');
    $pdf->render();

    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = (string) $mailConfig['host'];
    $mail->SMTPAuth = true;
    $mail->Username = (string) $mailConfig['username'];
    // Google affiche parfois le mot de passe d'application avec des espaces de groupement.
    $mail->Password = preg_replace('/\s+/', '', (string) $mailConfig['password']);
    $mail->Port = (int) ($mailConfig['port'] ?? 587);
    $encryption = strtolower((string) ($mailConfig['encryption'] ?? 'tls'));
    $mail->SMTPSecure = $encryption === 'ssl'
        ? PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
        : PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $mail->CharSet = PHPMailer\PHPMailer\PHPMailer::CHARSET_UTF8;
    $mail->setFrom((string) $mailConfig['from_email'], (string) ($mailConfig['from_name'] ?? 'DineManager'));
    $mail->addAddress($recipient, html_entity_decode($customerName, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    $mail->Subject = 'Votre facture ' . $invoiceNumber . ' - DineManager';
    $mail->isHTML(true);
    $mail->Body = '<p>Bonjour ' . $customerName . ',</p><p>Veuillez trouver votre facture <strong>' . $escape($invoiceNumber) . '</strong> en pièce jointe.</p><p>Merci de votre visite,<br>DineManager Restaurant</p>';
    $mail->AltBody = 'Veuillez trouver votre facture ' . $invoiceNumber . ' en pièce jointe. Merci de votre visite, DineManager Restaurant.';
    $mail->addStringAttachment($pdf->output(), preg_replace('/[^A-Za-z0-9_-]/', '_', $invoiceNumber) . '.pdf', 'base64', 'application/pdf');
    $mail->send();
    invoice_reply(['success' => true, 'message' => 'Gmail a accepté l’envoi de la facture à ' . $recipient . '. Vérifie aussi Spam et Tous les messages.']);
} catch (Throwable $error) {
    $diagnostic = $mail instanceof PHPMailer\PHPMailer\PHPMailer && $mail->ErrorInfo !== ''
        ? $mail->ErrorInfo
        : $error->getMessage();
    error_log('DineManager invoice email failed: ' . $diagnostic);
    $message = 'L’envoi a échoué. Vérifie la connexion Internet et les journaux PHP de XAMPP.';
    if (stripos($diagnostic, 'could not authenticate') !== false || stripos($diagnostic, 'authentication failed') !== false) {
        $message = 'Gmail a refusé l’authentification. Vérifie que le mot de passe d’application vient du même compte Gmail, qu’il est complet, puis essaie d’en générer un nouveau. Ne partage jamais ce code.';
    } elseif (stripos($diagnostic, 'could not connect') !== false || stripos($diagnostic, 'connection timed out') !== false) {
        $message = 'XAMPP n’arrive pas à joindre Gmail. Vérifie Internet, le serveur smtp.gmail.com, le port 587 et le chiffrement TLS.';
    }
    invoice_reply(['success' => false, 'message' => $message], 502);
}
