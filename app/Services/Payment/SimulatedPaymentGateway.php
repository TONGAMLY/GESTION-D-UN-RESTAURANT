<?php

namespace App\Services\Payment;

use Exception;

/**
 * DINEMANAGER v2 — PASSERELLE DE PAIEMENT SIMULÉE (PHASE 4)
 * Simule Mobile Money (MTN / Orange), Carte et Espèces avant intégration réelle.
 */
class SimulatedPaymentGateway implements PaymentGatewayInterface
{
    public const DEFAULT_WEBHOOK_SECRET = 'dinemanager_sim_webhook_secret_v2';

    private string $webhookSecret;

    public function __construct(?string $webhookSecret = null)
    {
        $this->webhookSecret = $webhookSecret ?: (getenv('PAYMENT_WEBHOOK_SECRET') ?: self::DEFAULT_WEBHOOK_SECRET);
    }

    /**
     * Initialise une transaction simulée.
     */
    public function initiatePayment(array $data): array
    {
        $methode = (string)($data['methode'] ?? 'momo_mtn');
        $montant = (float)($data['montant'] ?? 0);
        $telephone = trim((string)($data['telephone'] ?? ''));

        if ($montant <= 0) {
            throw new Exception('Le montant du paiement doit être supérieur à zéro.', 400);
        }

        if (in_array($methode, ['momo_mtn', 'momo_orange'], true) && empty($telephone)) {
            throw new Exception('Le numéro de téléphone Mobile Money est obligatoire.', 400);
        }

        $prefix = match ($methode) {
            'momo_mtn'    => 'SIM-MTN',
            'momo_orange' => 'SIM-OM',
            'carte'       => 'SIM-CARD',
            'especes'     => 'SIM-CASH',
            default       => 'SIM-PAY',
        };

        $reference = $prefix . '-' . strtoupper(bin2hex(random_bytes(5)));

        $instructions = match ($methode) {
            'momo_mtn'    => "Push USSD simulé envoyé au {$telephone}. Validez le retrait MTN Mobile Money de " . number_format($montant, 0, ',', ' ') . " FCFA.",
            'momo_orange' => "Push USSD simulé envoyé au {$telephone}. Validez le retrait Orange Money de " . number_format($montant, 0, ',', ' ') . " FCFA.",
            'carte'       => "Terminal carte simulé prêt pour un débit de " . number_format($montant, 0, ',', ' ') . " FCFA.",
            'especes'     => "Présentez-vous à la caisse avec la référence {$reference} pour régler " . number_format($montant, 0, ',', ' ') . " FCFA.",
            default       => "Paiement initialisé.",
        };

        return [
            'simulated'         => true,
            'reference_externe' => $reference,
            'statut'            => 'initie',
            'methode'           => $methode,
            'montant'           => $montant,
            'telephone'         => $telephone,
            'instructions'      => $instructions,
        ];
    }

    /**
     * Vérifie le statut simulé d'une référence.
     */
    public function verifyPayment(string $reference): array
    {
        return [
            'simulated'         => true,
            'reference_externe' => $reference,
            'statut'            => 'initie',
        ];
    }

    /**
     * Traite et valide un payload webhook simulé.
     */
    public function handleWebhook(array $payload, string $signature): array
    {
        $raw = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($raw === false || !$this->verifySignature($raw, $signature, $this->webhookSecret)) {
            throw new Exception('Signature webhook invalide.', 403);
        }

        $reference = trim((string)($payload['reference_externe'] ?? ''));
        $event     = trim((string)($payload['event'] ?? ''));

        if ($reference === '' || $event === '') {
            throw new Exception('Payload webhook incomplet.', 400);
        }

        return [
            'reference_externe' => $reference,
            'event'             => $event,
            'statut'            => $event === 'payment.success' ? 'confirme' : 'echoue',
            'motif'             => (string)($payload['motif'] ?? ''),
        ];
    }

    /**
     * Vérifie la signature HMAC-SHA256 en temps constant.
     */
    public function verifySignature(string $payloadRaw, string $signature, string $secret): bool
    {
        if (empty($signature) || empty($secret)) {
            return false;
        }
        $expected = hash_hmac('sha256', $payloadRaw, $secret);
        return hash_equals($expected, trim($signature));
    }

    /**
     * Génère une signature HMAC-SHA256 valide (utile pour le simulateur et les tests).
     */
    public function generateSignature(string $payloadRaw, ?string $secret = null): string
    {
        return hash_hmac('sha256', $payloadRaw, $secret ?: $this->webhookSecret);
    }

    public function getWebhookSecret(): string
    {
        return $this->webhookSecret;
    }
}
