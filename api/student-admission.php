<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/helpers/response.php';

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

function readPayload(): array
{
    $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));

    if (str_contains($contentType, 'application/json')) {
        $raw = file_get_contents('php://input') ?: '';
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    return $_POST;
}

function tableExists(PDO $pdo, string $table): bool
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table_name');
    $stmt->execute(['table_name' => $table]);
    return (int) $stmt->fetchColumn() > 0;
}

function columnExists(PDO $pdo, string $table, string $column): bool
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table_name AND COLUMN_NAME = :column_name');
    $stmt->execute([
        'table_name' => $table,
        'column_name' => $column,
    ]);
    return (int) $stmt->fetchColumn() > 0;
}

function isColumnNullable(PDO $pdo, string $table, string $column): bool
{
    $stmt = $pdo->prepare('SELECT IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table_name AND COLUMN_NAME = :column_name LIMIT 1');
    $stmt->execute([
        'table_name' => $table,
        'column_name' => $column,
    ]);
    $nullable = $stmt->fetchColumn();
    return strtoupper((string) $nullable) === 'YES';
}

$payload = readPayload();

$required = [
    'admission_no',
    'first_name',
    'class_id',
    'section_id',
    'guardian_name',
    'guardian_phone',
];

foreach ($required as $field) {
    $value = $payload[$field] ?? null;
    if ($value === null || trim((string) $value) === '') {
        jsonResponse(422, false, 'Missing required field: ' . $field);
    }
}

try {
    $pdo = db();

    $classId = (int) $payload['class_id'];
    $sectionId = (int) $payload['section_id'];

    if ($classId <= 0 || $sectionId <= 0) {
        jsonResponse(422, false, 'Class and Section are required.');
    }

    $guardianName = trim((string) ($payload['guardian_name'] ?? ''));
    $guardianPhone = trim((string) ($payload['guardian_phone'] ?? ''));
    $guardianEmail = trim((string) ($payload['guardian_email'] ?? '')) ?: null;
    $guardianOccupation = trim((string) ($payload['guardian_occupation'] ?? '')) ?: null;

    $pdo->beginTransaction();

    $createdUserId = null;

    if (tableExists($pdo, 'users') && columnExists($pdo, 'students', 'user_id') && !isColumnNullable($pdo, 'students', 'user_id')) {
        if (!tableExists($pdo, 'roles')) {
            throw new RuntimeException('Students.user_id is required but roles table is missing.');
        }

        $roleStmt = $pdo->prepare('SELECT id FROM roles WHERE LOWER(name) = :name LIMIT 1');
        $roleStmt->execute(['name' => 'student']);
        $studentRoleId = (int) ($roleStmt->fetchColumn() ?: 0);

        if ($studentRoleId <= 0) {
            throw new RuntimeException('Student role not found in roles table.');
        }

        $admissionNo = trim((string) ($payload['admission_no'] ?? ''));
        $usernameBase = strtolower((string) preg_replace('/[^a-zA-Z0-9_]/', '_', $admissionNo));
        $usernameBase = trim($usernameBase, '_');
        if ($usernameBase === '') {
            $usernameBase = 'student';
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

        $email = $guardianEmail ?? ($username . '@school.local');
        $existsEmailStmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = :email');
        $existsEmailStmt->execute(['email' => $email]);
        if ((int) $existsEmailStmt->fetchColumn() > 0) {
            $email = $username . '@school.local';
        }

        $fullName = trim((string) ($payload['first_name'] ?? '') . ' ' . (string) ($payload['last_name'] ?? ''));
        $fullName = $fullName !== '' ? $fullName : 'Student';

        $insertUserStmt = $pdo->prepare(
            'INSERT INTO users (role_id, username, email, password_hash, full_name, is_active) VALUES (:role_id, :username, :email, :password_hash, :full_name, :is_active)'
        );
        $insertUserStmt->execute([
            'role_id' => $studentRoleId,
            'username' => $username,
            'email' => $email,
            'password_hash' => md5('password123'),
            'full_name' => $fullName,
            'is_active' => 1,
        ]);

        $createdUserId = (int) $pdo->lastInsertId();
    }

    $guardianId = null;
    $guardiansTableExists = tableExists($pdo, 'guardians');

    if ($guardiansTableExists) {
        $guardianInsertColumns = ['name', 'phone', 'email', 'occupation'];
        $guardianInsertParams = [
            'name' => $guardianName,
            'phone' => $guardianPhone,
            'email' => $guardianEmail,
            'occupation' => $guardianOccupation,
        ];

        $guardianSql = sprintf(
            'INSERT INTO guardians (%s) VALUES (%s)',
            implode(', ', $guardianInsertColumns),
            implode(', ', array_map(static fn(string $column): string => ':' . $column, $guardianInsertColumns))
        );

        $guardianStmt = $pdo->prepare($guardianSql);
        $guardianStmt->execute($guardianInsertParams);
        $guardianId = (int) $pdo->lastInsertId();
    }

    $studentColumns = [];
    $studentParams = [];

    $mappedValues = [
        'admission_number' => trim((string) ($payload['admission_no'] ?? '')),
        'roll_number' => trim((string) ($payload['roll_no'] ?? '')) ?: null,
        'first_name' => trim((string) ($payload['first_name'] ?? '')),
        'last_name' => trim((string) ($payload['last_name'] ?? '')) ?: null,
        'date_of_birth' => trim((string) ($payload['date_of_birth'] ?? '')) ?: null,
        'gender' => trim((string) ($payload['gender'] ?? '')) ?: null,
        'address' => trim((string) ($payload['address'] ?? '')) ?: null,
        'class_id' => $classId,
        'section_id' => $sectionId,
        'admission_date' => date('Y-m-d'),
        'parent_name' => $guardianName,
        'parent_phone' => $guardianPhone,
        'parent_email' => $guardianEmail,
        'guardian_name' => $guardianName,
        'guardian_phone' => $guardianPhone,
        'guardian_email' => $guardianEmail,
        'guardian_occupation' => $guardianOccupation,
        'phone' => trim((string) ($payload['phone'] ?? '')) ?: null,
        'blood_group' => trim((string) ($payload['blood_group'] ?? '')) ?: null,
        'guardian_id' => $guardianId,
        'user_id' => $createdUserId,
    ];

    foreach ($mappedValues as $column => $value) {
        if ($column === 'guardian_id' && $guardianId === null) {
            continue;
        }

        if ($column === 'user_id' && $createdUserId === null) {
            continue;
        }

        if (!columnExists($pdo, 'students', $column)) {
            continue;
        }

        $studentColumns[] = $column;
        $studentParams[$column] = $value;
    }

    if (!in_array('class_id', $studentColumns, true) || !in_array('section_id', $studentColumns, true) || !in_array('first_name', $studentColumns, true)) {
        throw new RuntimeException('Students table is missing required columns (class_id, section_id, first_name).');
    }

    if (empty($studentColumns)) {
        throw new RuntimeException('No matching columns found in students table for insertion.');
    }

    $studentSql = sprintf(
        'INSERT INTO students (%s) VALUES (%s)',
        implode(', ', $studentColumns),
        implode(', ', array_map(static fn(string $column): string => ':' . $column, $studentColumns))
    );

    $studentStmt = $pdo->prepare($studentSql);
    $studentStmt->execute($studentParams);

    $studentId = (int) $pdo->lastInsertId();

    $pdo->commit();

    jsonResponse(201, true, 'Student admitted successfully.', [
        'student_id' => $studentId,
        'guardian_id' => $guardianId,
        'user_id' => $createdUserId,
        'used_guardians_table' => $guardiansTableExists,
    ]);
} catch (PDOException $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    if ((string) $e->getCode() === '23000') {
        jsonResponse(409, false, 'Constraint error: ' . $e->getMessage());
    }

    jsonResponse(500, false, 'Database error: ' . $e->getMessage());
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    jsonResponse(500, false, 'Unexpected error: ' . $e->getMessage());
}
