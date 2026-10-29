<?php
/**
 * DINEMANAGER — UTILITAIRES DE RÉPONSES API JSON
 */

function json_response($data, $status = 200) {
    // Supprime toute sortie parasite (avertissements, espaces...) pour garder un JSON valide
    while (ob_get_level() > 0) { ob_end_clean(); }
    if (!headers_sent()) {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
    }
    $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
    if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) { $flags |= JSON_INVALID_UTF8_SUBSTITUTE; }
    $json = json_encode($data, $flags);
    if ($json === false) {
        $json = json_encode(['success' => false, 'error' => 'Encodage JSON impossible : ' . json_last_error_msg()]);
    }
    echo $json;
    exit;
}

function json_error($message, $status = 400, $extra = []) {
    $payload = array_merge([
        'success' => false,
        'error'   => $message
    ], $extra);
    json_response($payload, $status);
}

function json_success($data = [], $message = null) {
    $payload = array_merge(['success' => true], $data);
    if ($message !== null) {
        $payload['message'] = $message;
    }
    json_response($payload, 200);
}

function get_json_input() {
    $raw = file_get_contents('php://input');
    if (!empty($raw)) {
        $decoded = json_loads_safe($raw);
        if (is_array($decoded)) {
            return $decoded;
        }
    }
    return $_POST;
}

function json_loads_safe($str) {
    $res = json_decode($str, true);
    return (json_last_error() === JSON_ERROR_NONE) ? $res : [];
}
