<?php

function jsonResponse(int $code, bool $success, string $message, $data = null): void
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');

    $payload = [
        'success' => $success,
        'message' => $message,
        'data' => $data,
    ];

    if (!$success) {
        $error = [
            'message' => $message,
            'http_code' => $code,
        ];

        if (is_array($data) && isset($data['error']) && is_array($data['error'])) {
            $error = array_merge($error, $data['error']);
        }

        $payload['error'] = $error;
    }

    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        $json = '{"success":false,"message":"Failed to encode JSON response.","data":null,"error":{"message":"Failed to encode JSON response.","http_code":500}}';
        http_response_code(500);
    }

    echo $json;
    exit;
}
