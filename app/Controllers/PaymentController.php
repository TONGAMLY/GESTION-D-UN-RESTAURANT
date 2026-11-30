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
        KioskMiddleware::handle($request, false);

        $input        = $request->input();
        $sessionToken = KioskMiddleware::extractSessionToken($request) ?? trim((string)($input['session_token'] ?? ''));
        $methode      = trim((string)($input['methode'] ?? ''));
        $telephone    = trim((string)($input['telephone'] ?? ''));
        $email        = trim((string)($input['email'] ?? ''));
        $codePromo    = !empty($input['code_promo']) ? trim((string)$input['code_promo']) : null;
        $items        = is_array($input['items'] ?? null) ? $input['items'] : ($input['lignes'] ?? []);

        if ($sessionToken === '') {
            $this->error("Jeton de session manquant.", 400);
            return;
        }

        try {
            $res = PaymentService::initierPaiement($sessionToken, $methode, $telephone ?: null, $email ?: null, $items, 'table', null, $codePromo);
            $this->success($res, $res['instructions']);
        } catch (Throwable $e) {
            $code = ($e->getCode() >= 400 && $e->getCode() <= 499) ? (int)$e->getCode() : 400;
            $this->error($e->getMessage(), $code);
        }
    }

    /**
     * GET /api/kiosk/paiement/statut?ref=...
     */
    public function statut(Request $request): void
    {
        KioskMiddleware::handle($request, false);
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
        KioskMiddleware::handle($request, false);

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
     * POST /api/cashier/valider-especes : Validation d'un paiement en espèces par Caissier ou Gérant
     */
    public function validerEspeces(Request $request): void
    {
        $user = Session::getUser();
        if (!$user || !in_array($user['role'] ?? '', ['caissier', 'gerant'], true)) {
            $this->error("Accès refusé : rôle caissier ou gérant requis.", 403);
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
}
