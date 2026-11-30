<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Middleware\KioskMiddleware;
use App\Core\Request;
use App\Core\Session;
use App\Services\Payment\PaymentService;
use App\Services\Payment\SimulatedPaymentGateway;
use Exception;
use Throwable;

/**
 * DINEMANAGER v2 — CONTRÔLEUR PAIEMENT, WEBHOOK & CAISSE ESPÈCES (PHASE 4)
 */
class PaymentController extends Controller
{
    /**
     * POST /api/kiosk/paiement/initier
     */
    public function initier(Request $request): void
    {
        $appareil = KioskMiddleware::handle($request, true);

        $input        = $request->input();
        $sessionToken = KioskMiddleware::extractSessionToken($request) ?? trim((string)($input['session_token'] ?? ''));
        if ($appareil && $appareil['type'] === 'table' && !empty($appareil['table_resto_id']) && $sessionToken !== '') {
            $sess = \App\Models\SessionTable::trouverParJeton($sessionToken);
            if ($sess) {
                KioskMiddleware::enforceTableScope($appareil, (int)$sess['table_resto_id']);
            }
        }
        $methode      = trim((string)($input['methode'] ?? ''));
        $telephone    = trim((string)($input['telephone'] ?? ''));
        $email        = trim((string)($input['email'] ?? ''));
        $codePromo      = !empty($input['code_promo']) ? trim((string)$input['code_promo']) : null;
        $source         = in_array($input['source'] ?? '', ['accueil', 'table'], true) ? (string)$input['source'] : 'table';
        $idempotencyKey = !empty($input['idempotency_key']) ? trim((string)$input['idempotency_key']) : null;
        $items          = is_array($input['items'] ?? null) ? $input['items'] : ($input['lignes'] ?? []);

        if ($sessionToken === '') {
            $this->error("Jeton de session manquant.", 400);
            return;
        }

        try {
            $res = PaymentService::initierPaiement($sessionToken, $methode, $telephone ?: null, $email ?: null, $items, $source, null, $codePromo, $idempotencyKey);
            $this->success($res, $res['instructions']);
        } catch (Throwable $e) {
            $code = ($e->getCode() >= 400 && $e->getCode() <= 599) ? (int)$e->getCode() : 400;
            $this->error($e->getMessage(), $code);
        }
    }

    /**
     * GET /api/kiosk/paiement/statut?ref=...
     */
    public function statut(Request $request): void
    {
        KioskMiddleware::handle($request, true);
        $ref = trim((string)($request->query()['ref'] ?? ''));

        if ($ref === '') {
            $this->error("Référence de paiement requise.", 400);
            return;
        }

        $pdo = Database::getPdo();
        $stmt = $pdo->prepare("
            SELECT p.id, p.statut, p.methode, p.montant, p.reference_externe, p.confirme_a,
                   c.id AS commande_id, c.numero_commande, c.statut_paiement,
                   f.id AS facture_id, f.numero_facture
            FROM paiement p
            JOIN commande c ON c.id = p.commande_id
            LEFT JOIN facture f ON f.commande_id = c.id
            WHERE p.reference_externe = ?
            LIMIT 1
        ");
        $stmt->execute([$ref]);
        $row = $stmt->fetch();

        if (!$row) {
            $this->error("Transaction introuvable.", 404);
            return;
        }

        $this->success($row);
    }

    /**
     * POST /api/kiosk/paiement/simuler : Déclenche le webhook signé en mode SIMULÉ
     */
    public function simuler(Request $request): void
    {
        KioskMiddleware::handle($request, true);

        $input = $request->input();
        $ref   = trim((string)($input['reference_externe'] ?? ''));
        $event = trim((string)($input['event'] ?? 'payment.success'));

        if ($ref === '') {
            $this->error("Référence requise.", 400);
            return;
        }

        try {
            if ($event === 'payment.success') {
                $res = PaymentService::confirmerPaiement($ref, null);
                $this->success($res, "Paiement simulé confirmé avec succès.");
            } else {
                $res = PaymentService::echouerPaiement($ref, (string)($input['motif'] ?? 'Paiement refusé par l\'utilisateur (simulé)'));
                $this->success($res, "Paiement simulé marqué comme échoué.");
            }
        } catch (Throwable $e) {
            $code = ($e->getCode() >= 400 && $e->getCode() <= 499) ? (int)$e->getCode() : 400;
            $this->error($e->getMessage(), $code);
        }
    }

    /**
     * POST /api/payment/webhook : Endpoint webhook signé (HMAC-SHA256) et idempotent (Critère 8)
     */
    public function webhook(Request $request): void
    {
        $rawBody   = file_get_contents('php://input') ?: '';
        $payload   = json_decode($rawBody, true);
        if (!is_array($payload)) {
            $payload = $request->input();
            $rawBody = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
        }

        $signature = $_SERVER['HTTP_X_PAYMENT_SIGNATURE'] ?? ($payload['signature'] ?? '');
        $gateway   = new SimulatedPaymentGateway();

        if (!$gateway->verifySignature($rawBody, (string)$signature, $gateway->getWebhookSecret())) {
            $this->error("Signature webhook invalide.", 403);
            return;
        }

        $ref   = trim((string)($payload['reference_externe'] ?? ''));
        $event = trim((string)($payload['event'] ?? ''));

        if ($ref === '' || $event === '') {
            $this->error("Payload webhook incomplet.", 400);
            return;
        }

        try {
            if ($event === 'payment.success') {
                $res = PaymentService::confirmerPaiement($ref, null);
                $this->success($res, !empty($res['idempotent']) ? 'Déjà confirmé (idempotent).' : 'Confirmation enregistrée.');
            } else {
                $res = PaymentService::echouerPaiement($ref, (string)($payload['motif'] ?? 'Échec signalé par webhook'));
                $this->success($res, 'Échec enregistré.');
            }
        } catch (Throwable $e) {
            $code = ($e->getCode() >= 400 && $e->getCode() <= 499) ? (int)$e->getCode() : 400;
            $this->error($e->getMessage(), $code);
        }
    }

    /**
     * POST /api/cashier/valider-especes : Validation d'un paiement en espèces par le Gérant uniquement
     */
    public function validerEspeces(Request $request): void
    {
        $user = Session::getUser();
        if (!$user || ($user['role'] ?? '') !== 'gerant') {
            $this->error("Accès refusé : validation des espèces réservée au gérant.", 403);
            return;
        }

        $input = $request->input();
        $ref   = trim((string)($input['reference_externe'] ?? ''));

        if ($ref === '') {
            $this->error("Référence de transaction manquante.", 400);
            return;
        }

        try {
            $res = PaymentService::confirmerPaiement($ref, (int)$user['id']);
            $this->success($res, "Paiement en espèces validé. Commande transmise en cuisine.");
        } catch (Throwable $e) {
            $code = ($e->getCode() >= 400 && $e->getCode() <= 499) ? (int)$e->getCode() : 400;
            $this->error($e->getMessage(), $code);
        }
    }

    /**
     * GET /api/gerant/paiements-tardifs : Vérifie les paiements > 5 min et retourne la liste
     */
    public function paiementsTardifs(Request $request): void
    {
        $list = PaymentService::verifierDepassementsPaiement();
        $this->success(['depassements' => $list]);
    }

    /**
     * POST /api/gerant/paiement-decision : Décision manuelle du Gérant ('occuper' ou 'liberer')
     */
    public function decisionGerant(Request $request): void
    {
        $user = Session::getUser();
        if (!$user || ($user['role'] ?? '') !== 'gerant') {
            $this->error("Accès réservé au gérant.", 403);
            return;
        }

        $input     = $request->input();
        $sessionId = (int)($input['session_id'] ?? 0);
        $decision  = trim((string)($input['decision'] ?? ''));

        try {
            $res = PaymentService::decisionGerantPaiement($sessionId, $decision, (int)$user['id']);
            $this->success($res, "Décision appliquée avec succès.");
        } catch (Throwable $e) {
            $code = ($e->getCode() >= 400 && $e->getCode() <= 499) ? (int)$e->getCode() : 400;
            $this->error($e->getMessage(), $code);
        }
    }

    /**
     * GET /api/kiosk/facture?num=FAC-... : Aperçu / téléchargement direct de la facture (Option 4.B)
     */
    public function telechargerFacture(Request $request): void
    {
        $num = preg_replace('/[^A-Za-z0-9\-]/', '', (string)($request->query()['num'] ?? ''));
        if ($num === '') {
            $this->error("Numéro de facture invalide.", 400);
            return;
        }

        $dir = dirname(__DIR__, 2) . '/storage/factures';
        $pdf = $dir . '/' . $num . '.pdf';
        $html = $dir . '/' . $num . '.html';

        if (file_exists($pdf)) {
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . $num . '.pdf"');
            readfile($pdf);
            exit;
        }

        if (file_exists($html)) {
            header('Content-Type: text/html; charset=UTF-8');
            readfile($html);
            exit;
        }

        $this->error("Facture introuvable.", 404);
    }

    /**
     * GET /api/cashier/v2 : Vue consolidée Caisse v2 (espèces en attente, tardifs, payées récentes)
     */
    public function caisseV2(Request $request): void
    {
        $this->success(PaymentService::getCaisseV2Data());
    }

    /**
     * POST /api/caisse/remboursement : Remboursement total ou partiel + émission d'avoir (Gérant uniquement)
     */
    public function remboursement(Request $request): void
    {
        $user = Session::getUser();
        if (!$user || ($user['role'] ?? '') !== 'gerant') {
            $this->error("Accès réservé au gérant.", 403);
            return;
        }

        $input = $request->input();
        $commandeId = (int)($input['commande_id'] ?? 0);
        $motif = trim((string)($input['motif'] ?? ''));
        $lineId = !empty($input['line_id']) ? (int)$input['line_id'] : null;
        $montantCustom = isset($input['montant']) && $input['montant'] !== '' ? (float)$input['montant'] : null;

        try {
            $res = PaymentService::rembourserCommande($commandeId, (int)$user['id'], $motif, $lineId, $montantCustom);
            $this->success($res, "Remboursement enregistré. Avoir {$res['avoir_numero']} émis.");
        } catch (Throwable $e) {
            $code = ($e->getCode() >= 400 && $e->getCode() <= 599) ? (int)$e->getCode() : 400;
            $this->error($e->getMessage(), $code);
        }
    }

    /**
     * POST /api/factures/renvoyer : Renvoyer une facture par e-mail (Gérant uniquement)
     */
    public function renvoyerFacture(Request $request): void
    {
        $user = Session::getUser();
        if (!$user || ($user['role'] ?? '') !== 'gerant') {
            $this->error("Accès réservé au gérant.", 403);
            return;
        }
        $input = $request->input();
        $commandeId = (int)($input['commande_id'] ?? 0);
        $email = !empty($input['email']) ? trim((string)$input['email']) : null;

        try {
            $res = PaymentService::renvoyerFactureEmail($commandeId, $email);
            $this->success($res, "Facture {$res['numero_facture']} renvoyée à {$res['email']}.");
        } catch (Throwable $e) {
            $code = ($e->getCode() >= 400 && $e->getCode() <= 599) ? (int)$e->getCode() : 400;
            $this->error($e->getMessage(), $code);
        }
    }

    /**
     * POST /api/kiosk/ligne/rembourser : Remboursement partiel auto par le client si plat épuisé (Section 7.5.3 & 9)
     */
    public function rembourserLigneEpuisee(Request $request): void
    {
        $appareil = KioskMiddleware::handle($request, true);
        $input = $request->input();
        $token = KioskMiddleware::extractSessionToken($request) ?? trim((string)($input['session_token'] ?? ''));
        $lineId = (int)($input['line_id'] ?? 0);

        if ($token === '' || $lineId <= 0) {
            $this->error("Paramètres manquants.", 400);
            return;
        }

        $session = \App\Models\SessionTable::trouverParJeton($token);
        if (!$session) {
            $this->error("Session introuvable.", 404);
            return;
        }
        KioskMiddleware::enforceTableScope($appareil, (int)$session['table_resto_id']);

        $pdo = Database::getPdo();
        $stmt = $pdo->prepare("
            SELECT lc.commande_id, p.disponible
            FROM ligne_commande lc
            JOIN commande c ON c.id = lc.commande_id
            JOIN plat p ON p.id = lc.plat_id
            WHERE lc.id = ? AND c.session_id = ?
            LIMIT 1
        ");
        $stmt->execute([$lineId, (int)$session['id']]);
        $row = $stmt->fetch();

        if (!$row || (int)$row['disponible'] === 1) {
            $this->error("Cette ligne n'est pas éligible à un remboursement automatique pour rupture.", 409);
            return;
        }

        $gerantId = (int)$pdo->query("SELECT id FROM utilisateur WHERE role = 'gerant' AND actif = 1 ORDER BY id ASC LIMIT 1")->fetchColumn();
        try {
            $res = PaymentService::rembourserCommande((int)$row['commande_id'], $gerantId, "Plat épuisé en cuisine (remboursement client)", $lineId);
            $this->success($res, "Remboursement partiel effectué ({$res['avoir_numero']}).");
        } catch (Throwable $e) {
            $this->error($e->getMessage(), 400);
        }
    }
}
