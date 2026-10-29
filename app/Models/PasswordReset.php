<?php

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * DINEMANAGER — MODÈLE RÉCUPÉRATION MOT DE PASSE (TABLE 'recuperation_mdp')
 */
class PasswordReset
{
    /**
     * Compte les demandes créées pour un utilisateur dans les N dernières minutes (anti-spam)
     */
    public static function countRecentRequests(int $userId, int $minutes = 1): int
    {
        $pdo = Database::getPdo();
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM recuperation_mdp
            WHERE utilisateur_id = ? AND utilise = 0
              AND date_creation >= DATE_SUB(NOW(), INTERVAL ? MINUTE)
        ");
        $stmt->execute([$userId, $minutes]);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Invalide les anciens codes non utilisés pour un utilisateur
     */
    public static function invalidateActiveCodes(int $userId): bool
    {
        $pdo = Database::getPdo();
        $stmt = $pdo->prepare("UPDATE recuperation_mdp SET utilise = 1 WHERE utilisateur_id = ? AND utilise = 0");
        return $stmt->execute([$userId]);
    }

    /**
     * Enregistre un nouveau code de récupération haché
     */
    public static function create(int $userId, string $codeHash, string $expiresAt, int $maxAttempts = 3): int
    {
        $pdo = Database::getPdo();
        $stmt = $pdo->prepare("
            INSERT INTO recuperation_mdp (utilisateur_id, code_hache, tentatives_restantes, expire_a, utilise)
            VALUES (?, ?, ?, ?, 0)
        ");
        $stmt->execute([$userId, $codeHash, $maxAttempts, $expiresAt]);
        return (int)$pdo->lastInsertId();
    }

    /**
     * Récupère le dernier code actif pour un utilisateur
     */
    public static function getLatestActive(int $userId): ?array
    {
        $pdo = Database::getPdo();
        $stmt = $pdo->prepare("
            SELECT * FROM recuperation_mdp 
            WHERE utilisateur_id = ? AND utilise = 0 
            ORDER BY id DESC LIMIT 1
        ");
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Décrémente le nombre de tentatives restantes
     */
    public static function updateRemainingAttempts(int $id, int $remaining): bool
    {
        $pdo = Database::getPdo();
        $stmt = $pdo->prepare("UPDATE recuperation_mdp SET tentatives_restantes = ? WHERE id = ?");
        return $stmt->execute([$remaining, $id]);
    }

    /**
     * Marque un code comme utilisé / invalidé
     */
    public static function markAsUsed(int $id): bool
    {
        $pdo = Database::getPdo();
        $stmt = $pdo->prepare("UPDATE recuperation_mdp SET utilise = 1 WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
