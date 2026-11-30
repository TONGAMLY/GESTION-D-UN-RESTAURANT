<?php

namespace App\Models;

use App\Core\Database;
use Exception;

/**
 * DINEMANAGER v2 — MODÈLE APPAREIL (BORNES D'ACCUEIL ET TABLETTES DE TABLE)
 * Table: 'appareil'
 * Sécurité: les jetons sont stockés sous forme d'empreinte SHA-256.
 */
class Appareil
{
    /**
     * Génère un jeton aléatoire sécurisé de 32 octets (64 caractères hexadécimaux)
     * et calcule son empreinte SHA-256 pour le stockage en base.
     */
    public static function genererJeton(): array
    {
        $rawToken = bin2hex(random_bytes(32));
        $hash     = hash('sha256', $rawToken);
        return [
            'jeton'     => $rawToken,
            'empreinte' => $hash,
        ];
    }

    /**
     * Enregistre un nouvel appareil et retourne le jeton brut (affiché une seule fois).
     *
     * @param string   $type    'accueil' ou 'table'
     * @param int|null $tableId ID de table_resto obligatoire si type == 'table'
     * @param string|null $nom  Libellé convivial (ex: "Borne Entrée A", "Tablette Table 4")
     */
    public static function creer(string $type, ?int $tableId = null, ?string $nom = null): array
    {
        if (!in_array($type, ['accueil', 'table'], true)) {
            throw new Exception("Type d'appareil invalide : '$type'. Valeurs autorisées : 'accueil', 'table'.", 400);
        }

        if ($type === 'table' && (!$tableId || $tableId <= 0)) {
            throw new Exception("L'association à une table est obligatoire pour un appareil de type 'table'.", 400);
        }

        $tokenData = self::genererJeton();
        $pdo       = Database::getPdo();

        if (empty($nom)) {
            $nom = ($type === 'accueil') ? 'Borne Accueil' : ('Tablette Table #' . (int)$tableId);
        }

        $stmt = $pdo->prepare("
            INSERT INTO appareil (type, nom, table_resto_id, empreinte_jeton, actif, cree_a, derniere_activite)
            VALUES (?, ?, ?, ?, 1, NOW(), NOW())
        ");
        $stmt->execute([
            $type,
            $nom,
            $type === 'table' ? $tableId : null,
            $tokenData['empreinte']
        ]);

        $id = (int)$pdo->lastInsertId();

        return [
            'id'             => $id,
            'type'           => $type,
            'nom'            => $nom,
            'table_resto_id' => $type === 'table' ? $tableId : null,
            'jeton'          => $tokenData['jeton'], // Révélé uniquement à la création
            'actif'          => 1,
            'message'        => "Appareil '$nom' enregistré avec succès."
        ];
    }

    /**
     * Recherche un appareil actif à partir de son jeton brut (en calculant l'empreinte SHA-256).
     * Met à jour automatiquement la date de dernière activité.
     */
    public static function trouverParJeton(string $rawToken): ?array
    {
        $rawToken = trim($rawToken);
        if (empty($rawToken)) {
            return null;
        }

        $hash = hash('sha256', $rawToken);
        $pdo  = Database::getPdo();

        $stmt = $pdo->prepare("
            SELECT a.*, 
                   t.code_table, t.numero AS table_numero, t.capacite AS table_capacite, t.statut AS table_statut
            FROM appareil a
            LEFT JOIN table_resto t ON t.id = a.table_resto_id
            WHERE a.empreinte_jeton = ? AND a.actif = 1
            LIMIT 1
        ");
        $stmt->execute([$hash]);
        $appareil = $stmt->fetch();

        if (!$appareil) {
            return null;
        }

        // Mettre à jour la dernière activité de manière légère
        try {
            $upd = $pdo->prepare("UPDATE appareil SET derniere_activite = NOW() WHERE id = ?");
            $upd->execute([(int)$appareil['id']]);
        } catch (Exception $e) {
            // Non bloquant
        }

        return $appareil;
    }

    /**
     * Recherche un appareil par son identifiant numérique.
     */
    public static function trouverParId(int $id): ?array
    {
        $pdo  = Database::getPdo();
        $stmt = $pdo->prepare("
            SELECT a.*, 
                   t.code_table, t.numero AS table_numero, t.statut AS table_statut
            FROM appareil a
            LEFT JOIN table_resto t ON t.id = a.table_resto_id
            WHERE a.id = ?
            LIMIT 1
        ");
        $stmt->execute([$id]);
        $res = $stmt->fetch();
        return $res ?: null;
    }

    /**
     * Révoque (désactive) un appareil.
     */
    public static function revoquer(int $id): bool
    {
        $pdo  = Database::getPdo();
        $stmt = $pdo->prepare("UPDATE appareil SET actif = 0 WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Active ou réactive un appareil.
     */
    public static function reactiver(int $id): bool
    {
        $pdo  = Database::getPdo();
        $stmt = $pdo->prepare("UPDATE appareil SET actif = 1 WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Régénère le jeton d'un appareil existant (révocation de l'ancien jeton).
     */
    public static function regenererJetonAppareil(int $id): array
    {
        $pdo = Database::getPdo();
        $app = self::trouverParId($id);
        if (!$app) {
            throw new Exception("Appareil introuvable.", 404);
        }

        $tokenData = self::genererJeton();
        $stmt = $pdo->prepare("
            UPDATE appareil 
            SET empreinte_jeton = ?, actif = 1, derniere_activite = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$tokenData['empreinte'], $id]);

        return [
            'id'    => $id,
            'nom'   => $app['nom'],
            'jeton' => $tokenData['jeton']
        ];
    }

    /**
     * Liste tous les appareils avec l'état de la table associée pour le dashboard gérant.
     */
    public static function listerTous(): array
    {
        $pdo = Database::getPdo();
        $sql = "
            SELECT a.id, a.type, a.nom, a.table_resto_id, a.actif, a.cree_a, a.derniere_activite,
                   t.code_table, t.numero AS table_numero, t.statut AS table_statut,
                   TIMESTAMPDIFF(SECOND, a.derniere_activite, NOW()) AS secondes_inactivite
            FROM appareil a
            LEFT JOIN table_resto t ON t.id = a.table_resto_id
            ORDER BY a.type ASC, a.nom ASC
        ";
        $stmt = $pdo->query($sql);
        return $stmt->fetchAll();
    }
}
