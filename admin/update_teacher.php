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

    $id = (int) ($payload['id'] ?? 0);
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

    if ($id <= 0 || $name === '' || $email === '') {
        jsonResponse(422, false, 'Required fields: id, name, email.');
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

    $teacherStmt = $pdo->prepare('SELECT id, user_id FROM teachers WHERE id = :id AND status = 1 LIMIT 1');
    $teacherStmt->execute(['id' => $id]);
    $teacher = $teacherStmt->fetch();

    if (!$teacher) {
        $pdo->rollBack();
        jsonResponse(404, false, 'Teacher not found.');
    }

    $userId = (int) ($teacher['user_id'] ?? 0);

    $teacherValues = [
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
    ];

    $setClauses = [];
    $params = ['id' => $id];

    foreach ($teacherValues as $column => $value) {
        if (!columnExists($pdo, 'teachers', $column)) {
            continue;
        }

        $setClauses[] = $column . ' = :' . $column;
        $params[$column] = $value;
    }

    if (empty($setClauses)) {
        $pdo->rollBack();
        jsonResponse(500, false, 'No matching columns available in teachers table for update.', [
            'error' => [
                'type' => 'SchemaMismatch',
                'code' => 'teachers.update.columns.missing',
            ],
        ]);
    }

    $teacherUpdateSql = 'UPDATE teachers SET ' . implode(', ', $setClauses) . ' WHERE id = :id';
    $updateTeacherStmt = $pdo->prepare($teacherUpdateSql);
    $updateTeacherStmt->execute($params);

    if ($userId > 0) {
        $userStmt = $pdo->prepare('UPDATE users SET email = :email, full_name = :full_name WHERE id = :id');
        $userStmt->execute([
            'email' => $email,
            'full_name' => $name,
            'id' => $userId,
        ]);
    }

    $pdo->commit();

    jsonResponse(200, true, 'Teacher updated successfully.');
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

    jsonResponse(500, false, 'Database error while updating teacher.', [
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

    jsonResponse(500, false, 'Unexpected error while updating teacher.', [
        'error' => [
            'type' => get_class($e),
            'code' => (string) $e->getCode(),
            'detail' => $e->getMessage(),
        ],
    ]);
}
