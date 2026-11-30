<?php

namespace App\Core;

/**
 * DINEMANAGER — GESTION DE LA REQUÊTE HTTP (CORE MVC)
 */
class Request
{
    private array $queryParams;
    private array $postParams;
    private array $parsedJson;
    private ?string $cachedRawInput = null;

    public function __construct()
    {
        $this->queryParams = $_GET;

        // Complète queryParams avec le query string si nécessaire
        $rawQuery = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_QUERY);
        if (!empty($rawQuery)) {
            parse_str($rawQuery, $parsedQuery);
            $this->queryParams = array_merge($parsedQuery, $this->queryParams);
        }

        $this->postParams = $_POST;
        $this->parseJsonInput();
    }

    private function parseJsonInput(): void
    {
        $raw = file_get_contents('php://input');
        $this->cachedRawInput = $raw;

        if (!empty($raw)) {
            $decoded = json_decode($raw, true);
            $this->parsedJson = (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) ? $decoded : [];
        } else {
            $this->parsedJson = [];
        }
    }

    public function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    public function isMethod(string $method): bool
    {
        return $this->method() === strtoupper($method);
    }

    public function uri(): string
    {
        return $_SERVER['REQUEST_URI'] ?? '/';
    }

    /**
     * Retourne le chemin de base de l'application terminé par '/'
     * (ex: '/GESTION-D-UN-RESTAURANTv2/' sous Apache XAMPP, '/' en vhost racine).
     */
    public static function basePath(): string
    {
        if (PHP_SAPI === 'cli' || PHP_SAPI === 'cli-server') {
            return '/';
        }

        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        if ($scriptName === '' || $scriptName[0] !== '/') {
            return '/';
        }

        $scriptDir = rtrim(dirname($scriptName), '/');
        $baseDir = preg_replace('#/public$#', '', $scriptDir);
        if ($baseDir === '' || $baseDir === '.' || $baseDir === '/') {
            return '/';
        }

        return '/' . trim($baseDir, '/') . '/';
    }

    public function path(): string
    {
        $uri = parse_url($this->uri(), PHP_URL_PATH) ?? '/';

        if (PHP_SAPI !== 'cli-server') {
            // Détection du sous-dossier éventuel (XAMPP / sous-répertoire Apache)
            $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
            if ($scriptDir !== '/' && $scriptDir !== '.' && str_starts_with($uri, $scriptDir)) {
                $uri = substr($uri, strlen($scriptDir));
            }

            $baseDir = preg_replace('#/public$#', '', $scriptDir);
            if (!empty($baseDir) && $baseDir !== '/' && str_starts_with($uri, $baseDir)) {
                $uri = substr($uri, strlen($baseDir));
            }
        }

        if (str_starts_with($uri, '/public')) {
            $uri = substr($uri, 7);
        }

        return '/' . trim($uri, '/');
    }

    /**
     * Récupère les données d'entrée (JSON si présent, sinon $_POST)
     * Compatible avec get_json_input()
     */
    public function input(?string $key = null, $default = null)
    {
        $data = !empty($this->parsedJson) ? $this->parsedJson : $this->postParams;

        if ($key === null) {
            return $data;
        }

        return $data[$key] ?? $default;
    }

    public function query(?string $key = null, $default = null)
    {
        if ($key === null) {
            return $this->queryParams;
        }
        return $this->queryParams[$key] ?? $default;
    }

    public function post(?string $key = null, $default = null)
    {
        if ($key === null) {
            return $this->postParams;
        }
        return $this->postParams[$key] ?? $default;
    }

    public function all(): array
    {
        return array_merge($this->queryParams, $this->input());
    }

    public function wantsJson(): bool
    {
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        $xReq = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';

        return strpos($accept, 'application/json') !== false || strtolower($xReq) === 'xmlhttprequest';
    }

    public function header(string $name, $default = null): ?string
    {
        $serverKey = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        return $_SERVER[$serverKey] ?? $default;
    }

    public function raw(): ?string
    {
        return $this->cachedRawInput;
    }
}
