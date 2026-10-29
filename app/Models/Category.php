<?php

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * DINEMANAGER — MODÈLE CATÉGORIE DE PLATS (TABLE 'categorie')
 */
class Category
{
    /**
     * Récupère toutes les catégories ordonnées par affichage
     */
    public static function getAll(): array
    {
        $pdo = Database::getPdo();
        $stmt = $pdo->query('SELECT * FROM categorie ORDER BY ordre_affichage ASC');
        $rows = $stmt->fetchAll();

        return array_map(function ($c) {
            return [
                'id'              => $c['code'],
                'code'            => $c['code'],
                'dbId'            => (int)$c['id'],
                'name'            => $c['nom'],
                'nom'             => $c['nom'],
                'description'     => $c['description'] ?? '',
                'icon'            => $c['icone'] ?: 'bi-grid',
                'icone'           => $c['icone'] ?: 'bi-grid',
                'ordre_affichage' => (int)$c['ordre_affichage']
            ];
        }, $rows);
    }

    /**
     * Recherche une catégorie par son code unique (ex: 'cat-cameroon')
     */
    public static function findByCode(string $code): ?array
    {
        $pdo = Database::getPdo();
        $stmt = $pdo->prepare('SELECT * FROM categorie WHERE code = ? LIMIT 1');
        $stmt->execute([$code]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Recherche l'ID numérique d'une catégorie par son code
     */
    public static function findIdByCode(string $code): ?int
    {
        $pdo = Database::getPdo();
        $stmt = $pdo->prepare('SELECT id FROM categorie WHERE code = ? LIMIT 1');
        $stmt->execute([$code]);
        $id = $stmt->fetchColumn();
        return $id ? (int)$id : null;
    }

    /**
     * Recherche une catégorie par ID numérique
     */
    public static function findById(int $id): ?array
    {
        $pdo = Database::getPdo();
        $stmt = $pdo->prepare('SELECT * FROM categorie WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
}
