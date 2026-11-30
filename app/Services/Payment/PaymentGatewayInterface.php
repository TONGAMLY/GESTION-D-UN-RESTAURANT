<?php

namespace App\Services\Payment;

/**
 * DINEMANAGER v2 — INTERFACE DES PASSERELLES DE PAIEMENT
 */
interface PaymentGatewayInterface
{
    /**
     * Initialise une demande de paiement (Push USSD, QR Code ou Espèces)
     */
    public function initiatePayment(array $data): array;

    /**
     * Vérifie le statut d'un paiement auprès de la passerelle
     */
    public function verifyPayment(string $reference): array;

    /**
     * Traite un webhook entrant et valide la signature cryptographique
     */
    public function handleWebhook(array $payload, string $signature): array;

    /**
     * Vérifie la validité d'une signature HMAC
     */
    public function verifySignature(string $payloadRaw, string $signature, string $secret): bool;
}
