<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/db.php';

if (!function_exists('base64UrlEncode')) {
    function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}

if (!function_exists('base64UrlDecode')) {
    function base64UrlDecode(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder > 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }

        return (string) base64_decode(strtr($data, '-_', '+/'));
    }
}

if (!function_exists('jwtSecret')) {
    function jwtSecret(): string
    {
        return (string) env('JWT_SECRET', 'change_this_secret_in_env');
    }
}

if (!function_exists('generateJwt')) {
    function generateJwt(array $claims, int $ttlSeconds = 7200): string
    {
        $now = time();

        $header = [
            'alg' => 'HS256',
            'typ' => 'JWT',
        ];

        $payload = array_merge([
            'iss' => env('JWT_ISSUER', 'schoolmanager'),
            'aud' => env('JWT_AUDIENCE', 'schoolmanager-web'),
            'iat' => $now,
            'nbf' => $now,
            'exp' => $now + $ttlSeconds,
        ], $claims);

        $headerEncoded = base64UrlEncode(json_encode($header, JSON_UNESCAPED_UNICODE));
        $payloadEncoded = base64UrlEncode(json_encode($payload, JSON_UNESCAPED_UNICODE));

        $signature = hash_hmac('sha256', $headerEncoded . '.' . $payloadEncoded, jwtSecret(), true);
        $signatureEncoded = base64UrlEncode($signature);

        return $headerEncoded . '.' . $payloadEncoded . '.' . $signatureEncoded;
    }
}

if (!function_exists('verifyJwt')) {
    function verifyJwt(string $token): array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            throw new RuntimeException('Invalid token format.');
        }

        [$headerEncoded, $payloadEncoded, $signatureEncoded] = $parts;

        $expectedSignature = base64UrlEncode(
            hash_hmac('sha256', $headerEncoded . '.' . $payloadEncoded, jwtSecret(), true)
        );

        if (!hash_equals($expectedSignature, $signatureEncoded)) {
            throw new RuntimeException('Invalid token signature.');
        }

        $payloadJson = base64UrlDecode($payloadEncoded);
        $payload = json_decode($payloadJson, true);

        if (!is_array($payload)) {
            throw new RuntimeException('Invalid token payload.');
        }

        $now = time();

        if (isset($payload['nbf']) && (int) $payload['nbf'] > $now) {
            throw new RuntimeException('Token is not active yet.');
        }

        if (isset($payload['exp']) && (int) $payload['exp'] <= $now) {
            throw new RuntimeException('Token has expired.');
        }

        return $payload;
    }
}
