<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../api/helpers/response.php';

header('Content-Type: application/json; charset=utf-8');

function readJsonInput(): array
{
    $raw = file_get_contents('php://input') ?: '';
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function columnExists(PDO $pdo, string $table, string $column): bool
{
    static $cache = [];

    $key = $table . '.' . $column;
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table_name AND COLUMN_NAME = :column_name');
    $stmt->execute([
        'table_name' => $table,
        'column_name' => $column,
    ]);

    $cache[$key] = (int) $stmt->fetchColumn() > 0;
    return $cache[$key];
}

function ensureTeacherStatusColumn(PDO $pdo): void
{
    if (columnExists($pdo, 'teachers', 'status')) {
        return;
    }

    $pdo->exec('ALTER TABLE teachers ADD COLUMN status TINYINT(1) NOT NULL DEFAULT 1');
}

try {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        jsonResponse(405, false, 'Method not allowed.');
    }

    $payload = readJsonInput();

    $name = trim((string) ($payload['name'] ?? ''));
    $email = trim((string) ($payload['email'] ?? ''));
    $phone = trim((string) ($payload['phone'] ?? '')) ?: null;
    $address = trim((string) ($payload['address'] ?? '')) ?: null;
    $designation = trim((string) ($payload['designation'] ?? '')) ?: null;
    $department = trim((string) ($payload['department'] ?? '')) ?: null;
    $specialization = trim((string) ($payload['specialization'] ?? '')) ?: null;
    $qualification = trim((string) ($payload['qualification'] ?? '')) ?: null;
    $experience_years = isset($payload['experience_years']) ? (int) $payload['experience_years'] : null;
    $joining_date = trim((string) ($payload['joining_date'] ?? '')) ?: null;

    if ($name === '' || $email === '') {
        jsonResponse(422, false, 'Required fields: name, email.');
    }

    $nameParts = preg_split('/\s+/', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $firstName = $nameParts[0] ?? '';
    $lastName = count($nameParts) > 1 ? implode(' ', array_slice($nameParts, 1)) : '';

    if ($firstName === '') {
        jsonResponse(422, false, 'Name is invalid.');
    }

    $pdo = db();
    ensureTeacherStatusColumn($pdo);
    $pdo->beginTransaction();

    $roleStmt = $pdo->prepare('SELECT id FROM roles WHERE LOWER(name) = :name LIMIT 1');
    $roleStmt->execute(['name' => 'teacher']);
    $teacherRoleId = (int) ($roleStmt->fetchColumn() ?: 0);

    if ($teacherRoleId <= 0) {
        $pdo->rollBack();
        jsonResponse(500, false, 'Teacher role is missing in roles table.');
    }

    $usernameBase = strtolower((string) preg_replace('/[^a-zA-Z0-9_]/', '_', $name));
    $usernameBase = trim($usernameBase, '_');
    if ($usernameBase === '') {
        $usernameBase = 'teacher';
    }

    $username = $usernameBase;
    $counter = 1;
    $existsUserStmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = :username');
    while (true) {
        $existsUserStmt->execute(['username' => $username]);
        if ((int) $existsUserStmt->fetchColumn() === 0) {
            break;
        }

        $counter++;
        $username = $usernameBase . '_' . $counter;
    }

    $userStmt = $pdo->prepare(
        'INSERT INTO users (role_id, username, email, password_hash, full_name, is_active)
         VALUES (:role_id, :username, :email, :password_hash, :full_name, :is_active)'
    );

    $userStmt->execute([
        'role_id' => $teacherRoleId,
        'username' => $username,
        'email' => $email,
        'password_hash' => md5('password123'),
        'full_name' => $name,
        'is_active' => 1,
    ]);

    $userId = (int) $pdo->lastInsertId();

    $teacherValues = [
        'user_id' => $userId,
        'first_name' => $firstName,
        'last_name' => $lastName,
        'phone' => $phone,
        'qualification' => $qualification,
        'designation' => $designation,
        'department' => $department,
        'specialization' => $specialization,
        'address' => $address,
        'experience_years' => $experience_years,
        'joining_date' => $joining_date,
        'status' => 1,
    ];

    $columns = [];
    $params = [];

    foreach ($teacherValues as $column => $value) {
        if (!columnExists($pdo, 'teachers', $column)) {
            continue;
        }

        $columns[] = $column;
        $params[$column] = $value;
    }

    $requiredTeacherColumns = ['user_id', 'first_name'];
    foreach ($requiredTeacherColumns as $requiredColumn) {
        if (!in_array($requiredColumn, $columns, true)) {
            $pdo->rollBack();
            jsonResponse(500, false, 'Teachers table is missing required column: ' . $requiredColumn);
        }
    }

    $insertSql = sprintf(
        'INSERT INTO teachers (%s) VALUES (%s)',
        implode(', ', $columns),
        implode(', ', array_map(static fn(string $column): string => ':' . $column, $columns))
    );

    $teacherStmt = $pdo->prepare($insertSql);
    $teacherStmt->execute($params);

    $teacherId = (int) $pdo->lastInsertId();

    $pdo->commit();

    jsonResponse(201, true, 'Staff added successfully.', [
        'teacher_id' => $teacherId,
        'user_id' => $userId,
    ]);
} catch (PDOException $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    $code = (string) $e->getCode();
    if ($code === '23000') {
        jsonResponse(409, false, 'Duplicate or related constraint error.', [
            'error' => [
                'type' => 'PDOException',
                'code' => $code,
                'detail' => $e->getMessage(),
            ],
        ]);
    }

    jsonResponse(500, false, 'Database error while adding staff.', [
        'error' => [
            'type' => 'PDOException',
            'code' => $code,
            'detail' => $e->getMessage(),
        ],
    ]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    jsonResponse(500, false, 'Unexpected error while adding staff.', [
        'error' => [
            'type' => get_class($e),
            'code' => (string) $e->getCode(),
            'detail' => $e->getMessage(),
        ],
    ]);
}
