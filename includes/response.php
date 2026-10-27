<?php
/**
 * DINEMANAGER — UTILITAIRES DE RÉPONSES API JSON
 */

function json_response($data, $status = 200) {
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
    }
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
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
