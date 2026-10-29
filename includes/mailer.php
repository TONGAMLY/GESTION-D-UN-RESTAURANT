<?php
/**
 * DINEMANAGER — SERVICE D'ENVOI D'E-MAILS (PHPMailer)
 * Fonction réutilisable pour l'envoi de codes de récupération, factures, etc.
 * SMTP Gmail, STARTTLS, UTF-8, HTML.
 *
 * Configuration requise dans config/config.local.php :
 *   smtp_host      => 'smtp.gmail.com'
 *   smtp_port      => 587
 *   smtp_user      => 'votre.adresse@gmail.com'
 *   smtp_pass      => 'mot-de-passe-application'
 *   mail_from      => 'votre.adresse@gmail.com'
 *   mail_from_name => 'DineManager'
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception as MailerException;

$dmAutoload = __DIR__ . '/../vendor/autoload.php';
if (is_file($dmAutoload)) {
    require_once $dmAutoload;
} else {
    error_log('[DineManager][Mailer] vendor/autoload.php introuvable : lancez « composer install » ou envoyez le dossier vendor/.');
}
require_once __DIR__ . '/../config/config.php';


/**
 * Envoie un e-mail HTML via SMTP (PHPMailer).
 *
 * @param string $toEmail    Adresse e-mail du destinataire
 * @param string $toName     Nom complet du destinataire
 * @param string $subject    Sujet du message
 * @param string $bodyHtml   Corps HTML de l'e-mail
 * @param string $bodyText   Corps texte brut (fallback)
 *
 * @return bool  true si l'envoi a réussi, false sinon (erreur dans error_log)
 */
function dm_send_email(string $toEmail, string $toName, string $subject, string $bodyHtml, string $bodyText = ''): bool
{
    if (!class_exists(PHPMailer::class)) {
        error_log('[DineManager][Mailer] PHPMailer absent (dossier vendor manquant).');
        $GLOBALS['dm_mail_last_error'] = "PHPMailer introuvable : le dossier vendor/ est absent du serveur.";
        return false;
    }

    $config = require __DIR__ . '/../config/config.php';

    $smtpHost     = $config['smtp_host']      ?? 'smtp.gmail.com';
    $smtpPort     = (int)($config['smtp_port'] ?? 587);
    $smtpUser     = $config['smtp_user']      ?? '';
    $smtpPass     = $config['smtp_pass']      ?? '';
    $mailFrom     = $config['mail_from']      ?? $smtpUser;
    $mailFromName = $config['mail_from_name'] ?? ($config['app_name'] ?? 'DineManager');

    if (empty($smtpUser) || empty($smtpPass)) {
        error_log('[DineManager][Mailer] ERREUR : smtp_user ou smtp_pass non configuré dans config.local.php.');
        $GLOBALS['dm_mail_last_error'] = "smtp_user ou smtp_pass non configuré dans config/config.local.php.";
        return false;
    }

    $mail = new PHPMailer(true);

    try {
        // Paramètres SMTP
        $mail->isSMTP();
        $mail->Host       = $smtpHost;
        $mail->SMTPAuth   = true;
        $mail->Username   = $smtpUser;
        $mail->Password   = $smtpPass;
                $mail->SMTPSecure = ($smtpPort === 465)
            ? PHPMailer::ENCRYPTION_SMTPS
            : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = $smtpPort;
        $mail->CharSet    = 'UTF-8';

        // Désactiver le débogage SMTP en production
        $mail->SMTPDebug = SMTP::DEBUG_OFF;

        // Expéditeur
        $mail->setFrom($mailFrom, $mailFromName);
        $mail->addReplyTo($mailFrom, $mailFromName);

        // Destinataire
        $mail->addAddress($toEmail, $toName);

        // Contenu
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $bodyHtml;
        $mail->AltBody = $bodyText ?: strip_tags($bodyHtml);

        $mail->send();
        $GLOBALS['dm_mail_last_error'] = '';
        return true;

    } catch (\Throwable $e) {
        $GLOBALS['dm_mail_last_error'] = trim(($mail->ErrorInfo ?: $e->getMessage()));
        error_log('[DineManager][Mailer] Échec envoi e-mail à ' . $toEmail . ' — ' . $mail->ErrorInfo . ' ' . $e->getMessage());
        return false;
    }
}

/**
 * Génère le corps HTML pour l'e-mail de code de récupération de mot de passe.
 *
 * @param string $userName  Prénom / nom complet de l'utilisateur
 * @param string $code      Code à 6 chiffres en clair (uniquement à la génération, jamais stocké en clair)
 * @param int    $validMins Durée de validité en minutes
 *
 * @return string Corps HTML complet
 */
function dm_build_reset_code_email(string $userName, string $code, int $validMins = 15): string
{
    $appName  = 'DineManager';
    $year     = date('Y');
    $htmlCode = htmlspecialchars($code, ENT_QUOTES, 'UTF-8');
    $htmlName = htmlspecialchars($userName, ENT_QUOTES, 'UTF-8');

    return <<<HTML
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Code de vérification — {$appName}</title>
</head>
<body style="margin:0;padding:0;background:#f5f5f5;font-family:'Segoe UI',Arial,sans-serif;">
  <table width="100%" cellpadding="0" cellspacing="0" style="background:#f5f5f5;padding:32px 0;">
    <tr>
      <td align="center">
        <table width="560" cellpadding="0" cellspacing="0"
               style="background:#ffffff;border-radius:12px;overflow:hidden;box-shadow:0 4px 16px rgba(0,0,0,0.08);">

          <!-- En-tête -->
          <tr>
            <td style="background:#c0392b;padding:28px 36px;text-align:center;">
              <h1 style="margin:0;color:#fff;font-size:1.5rem;font-weight:700;letter-spacing:0.04em;">
                🍽️ {$appName}
              </h1>
              <p style="margin:6px 0 0;color:rgba(255,255,255,0.85);font-size:0.88rem;">
                Récupération de mot de passe
              </p>
            </td>
          </tr>

          <!-- Corps -->
          <tr>
            <td style="padding:36px 36px 24px;">
              <p style="margin:0 0 16px;color:#333;font-size:1rem;">
                Bonjour <strong>{$htmlName}</strong>,
              </p>
              <p style="margin:0 0 24px;color:#555;font-size:0.95rem;line-height:1.6;">
                Vous avez demandé la réinitialisation de votre mot de passe sur <strong>{$appName}</strong>.
                Voici votre code de vérification à usage unique :
              </p>

              <!-- Code en évidence -->
              <div style="text-align:center;margin:0 0 28px;">
                <span style="display:inline-block;background:#fef2f2;border:2px dashed #c0392b;
                             border-radius:10px;padding:18px 36px;
                             font-size:2.4rem;font-weight:800;letter-spacing:0.5em;
                             color:#c0392b;font-family:'Courier New',monospace;">
                  {$htmlCode}
                </span>
              </div>

              <p style="margin:0 0 12px;color:#555;font-size:0.9rem;line-height:1.6;">
                ⏱️ Ce code est valable <strong>{$validMins} minutes</strong> et ne peut être utilisé
                qu'<strong>une seule fois</strong> (3 tentatives maximum).
              </p>
              <p style="margin:0 0 24px;color:#555;font-size:0.9rem;line-height:1.6;">
                Si vous n'êtes pas à l'origine de cette demande, ignorez cet e-mail.
                Votre mot de passe actuel reste inchangé.
              </p>

              <hr style="border:none;border-top:1px solid #eee;margin:0 0 20px;">
              <p style="margin:0;color:#999;font-size:0.78rem;">
                Pour des raisons de sécurité, ne communiquez jamais ce code à quiconque,
                y compris au support technique.
              </p>
            </td>
          </tr>

          <!-- Pied de page -->
          <tr>
            <td style="background:#f8f8f8;padding:16px 36px;text-align:center;
                       border-top:1px solid #eee;">
              <p style="margin:0;color:#aaa;font-size:0.76rem;">
                &copy; {$year} {$appName} — Logiciel de gestion de restaurant
              </p>
            </td>
          </tr>

        </table>
      </td>
    </tr>
  </table>
</body>
</html>
HTML;
}



/**
 * E-mail envoyé à un collaborateur dont le compte vient d'être créé (ou dont l'accès est réinitialisé).
 */
function dm_build_credentials_email(string $userName, string $email, string $tempPassword, string $roleLabel, string $loginUrl): string
{
    $n = htmlspecialchars($userName, ENT_QUOTES, 'UTF-8');
    $e = htmlspecialchars($email, ENT_QUOTES, 'UTF-8');
    $p = htmlspecialchars($tempPassword, ENT_QUOTES, 'UTF-8');
    $r = htmlspecialchars($roleLabel, ENT_QUOTES, 'UTF-8');
    $u = htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8');
    $link = $loginUrl !== '' ? "<p style=\"margin:16px 0\"><a href=\"{$u}\" style=\"background:#c0392b;color:#fff;padding:10px 18px;border-radius:8px;text-decoration:none;font-weight:700;\">Se connecter</a></p>" : '';
    return <<<HTML
<div style="font-family:'Segoe UI',Arial,sans-serif;max-width:520px;margin:auto;color:#333">
  <h2 style="color:#c0392b">🍽️ DineManager</h2>
  <p>Bonjour <strong>{$n}</strong>,</p>
  <p>Votre compte <strong>{$r}</strong> a été créé. Voici vos accès :</p>
  <p style="background:#f8f8f8;border-radius:8px;padding:12px 16px;line-height:1.8">
    Identifiant : <strong>{$e}</strong><br>
    Mot de passe provisoire : <strong style="font-family:monospace;font-size:1.1em">{$p}</strong>
  </p>
  {$link}
  <p>Pour votre sécurité, changez ce mot de passe dès votre première connexion (menu « Mon profil »).</p>
</div>
HTML;
}
