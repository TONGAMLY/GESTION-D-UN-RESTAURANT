<?php
/**
 * DINEMANAGER — Script de test SMTP (à supprimer après test)
 * Lance-le depuis PowerShell :
 *   php C:\xampp\htdocs\GESTION-D-UN-RESTAURANT\test_smtp.php votre@email.com
 */

// Destinataire passé en argument ou valeur par défaut
$dest = $argv[1] ?? null;
if (!$dest) {
    echo "Usage : php test_smtp.php votre@email.com\n";
    exit(1);
}

// Chargement de l'environnement DineManager
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/includes/mailer.php';

echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo " DineManager — Test SMTP\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";

// Afficher la config lue (sans mot de passe)
$config = require __DIR__ . '/config/config.php';
echo " Hôte SMTP   : " . ($config['smtp_host'] ?? '—') . "\n";
echo " Port        : " . ($config['smtp_port'] ?? '—') . "\n";
echo " Utilisateur : " . ($config['smtp_user'] ?? '—') . "\n";
echo " Expéditeur  : " . ($config['mail_from'] ?? '—') . "\n";
echo " Chiffrement : " . (($config['smtp_port'] ?? 587) === 465 ? 'SMTPS (SSL/TLS)' : 'STARTTLS') . "\n";
echo " Destinataire: {$dest}\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo " Envoi en cours...\n";

$subject  = '[TEST] DineManager SMTP — ' . date('H:i:s');
$bodyHtml = dm_build_reset_code_email('Utilisateur Test', '123456', 15);
$ok       = dm_send_email($dest, 'Utilisateur Test', $subject, $bodyHtml);

echo "\n";
if ($ok) {
    echo " ✅  E-mail envoyé avec succès à {$dest}\n";
    echo "     Vérifiez votre boîte (et le dossier Spam).\n";
} else {
    echo " ❌  Échec de l'envoi. Consultez le log :\n";
    echo "     C:\\xampp\\apache\\logs\\error.log\n";
    echo "     (cherchez la ligne [DineManager][Mailer])\n";
}
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";

