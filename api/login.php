<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/helpers/response.php';
require_once __DIR__ . '/helpers/jwt_helper.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: POST, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    jsonResponse(405, false, 'Method not allowed. Use POST.');
}

$raw = file_get_contents('php://input') ?: '';
$payload = json_decode($raw, true);
if (!is_array($payload)) {
    jsonResponse(422, false, 'Invalid JSON payload.');
}

$identifier = trim((string) ($payload['email'] ?? $payload['username'] ?? $payload['login'] ?? ''));
$password = (string) ($payload['password'] ?? '');

if ($identifier === '' || $password === '') {
    jsonResponse(422, false, 'Email/username and password are required.');
}

/**
 * Returns true when a table has a specific column.
 */
function hasColumn(PDO $pdo, string $table, string $column): bool
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column'
    );
    $stmt->execute([
        'table' => $table,
        'column' => $column,
    ]);

    return (int) $stmt->fetchColumn() > 0;
}

/**
 * Maps role value to a dashboard redirect path.
 */
function roleRedirectUrl(string $role): string
{
    $normalized = strtolower(trim($role));

    if ($normalized === 'admin' || $normalized === 'super_admin') {
        return '/admin/dashboard.php';
    }

    if ($normalized === 'teacher') {
        return '/teacher/dashboard.php';
    }

    if ($normalized === 'student') {
        return '/student/dashboard.php';
    }

    return '/dashboard.php';
}

try {
    $pdo = db();

    $hasEmail = hasColumn($pdo, 'users', 'email');
    $hasUsername = hasColumn($pdo, 'users', 'username');
    $hasPasswordHash = hasColumn($pdo, 'users', 'password_hash');
    $hasPassword = hasColumn($pdo, 'users', 'password');
    $hasStatus = hasColumn($pdo, 'users', 'status');
    $hasRoleText = hasColumn($pdo, 'users', 'role');
    $hasRoleId = hasColumn($pdo, 'users', 'role_id') && hasColumn($pdo, 'roles', 'id') && hasColumn($pdo, 'roles', 'name');

    if (!$hasEmail && !$hasUsername) {
        jsonResponse(500, false, 'Users table must have at least email or username column.');
    }

    if (!$hasPasswordHash && !$hasPassword) {
        jsonResponse(500, false, 'Users table must have password_hash or password column.');
    }

    $selectPasswordCol = $hasPasswordHash ? 'u.password_hash AS auth_password' : 'u.password AS auth_password';

    $selectRoleCol = "'student' AS role_name";
    if ($hasRoleText) {
        $selectRoleCol = 'u.role AS role_name';
    } elseif ($hasRoleId) {
        $selectRoleCol = 'r.name AS role_name';
    }

    $joinRole = $hasRoleId ? ' LEFT JOIN roles r ON r.id = u.role_id ' : '';

    $identifierFilterParts = [];
    if ($hasEmail) {
        $identifierFilterParts[] = 'u.email = :identifier';
    }
    if ($hasUsername) {
        $identifierFilterParts[] = 'u.username = :identifier';
    }

    $statusFilter = $hasStatus ? " AND u.status IN ('active', 'Active', '1', 1)" : '';

    $sql = sprintf(
        'SELECT u.id, %s, %s FROM users u %s WHERE (%s)%s LIMIT 1',
        $selectPasswordCol,
        $selectRoleCol,
        $joinRole,
        implode(' OR ', $identifierFilterParts),
        $statusFilter
    );

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['identifier' => $identifier]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        jsonResponse(401, false, 'Invalid credentials.');
    }

    $stored = (string) ($user['auth_password'] ?? '');
    $passwordOk = false;

    if ($stored !== '') {
        $passwordOk = password_verify($password, $stored);

        if (!$passwordOk && !str_starts_with($stored, '$2y$')) {
            $passwordOk = hash_equals($stored, $password);
        }
    }

    if (!$passwordOk) {
        jsonResponse(401, false, 'Invalid credentials.');
    }

    $role = (string) ($user['role_name'] ?? 'student');
    $ttl = (int) env('JWT_TTL_SECONDS', '7200');

    $token = generateJwt([
        'sub' => (int) $user['id'],
        'role' => $role,
        'login' => $identifier,
    ], $ttl);

    jsonResponse(200, true, 'Login successful.', [
        'token' => $token,
        'token_type' => 'Bearer',
        'expires_in' => $ttl,
        'role' => $role,
        'redirect_url' => roleRedirectUrl($role),
    ]);
} catch (Throwable $e) {
    jsonResponse(500, false, 'Login failed.', ['error' => $e->getMessage()]);
}
