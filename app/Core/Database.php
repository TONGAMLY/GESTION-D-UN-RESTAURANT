<?php

namespace App\Core;

use PDO;
use PDOException;
use Exception;

/**
 * DINEMANAGER — CONNEXION CENTRALISÉE PDO MYSQL (CORE MVC)
 * Requêtes préparées systématiques, gestion des erreurs et singleton PDO.
 */
class Database
{
    private static ?Database $instance = null;
    private PDO $pdo;

    private function __construct()
    {
        $configPath = dirname(__DIR__, 2) . '/config/config.php';
        $config = require $configPath;

        date_default_timezone_set('Africa/Douala');

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $config['db_host'] ?? 'localhost',
            $config['db_port'] ?? 3306,
            $config['db_name'] ?? 'mama6049_Dinemanager_db',
            $config['db_charset'] ?? 'utf8mb4'
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci, time_zone = '+01:00'"
        ];

        try {
            $this->pdo = new PDO($dsn, $config['db_user'] ?? 'root', $config['db_pass'] ?? '', $options);
        } catch (PDOException $e) {
            error_log('Database Connection Error: ' . $e->getMessage());

            if (php_sapi_name() !== 'cli' && (!empty($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)) {
                http_response_code(500);
                echo json_encode([
                    'success' => false,
                    'error'   => 'Impossible de se connecter à la base de données. Vérifiez que MySQL est démarré sous XAMPP.'
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            throw new Exception("Erreur de connexion à la base de données DineManager.");
        }
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection(): PDO
    {
        return $this->pdo;
    }

    public static function getPdo(): PDO
    {
        return self::getInstance()->getConnection();
    }
}
