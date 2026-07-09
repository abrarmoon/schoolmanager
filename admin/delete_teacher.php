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

function teacherColumnExists(PDO $pdo, string $column): bool
{
    static $cache = [];

    if (array_key_exists($column, $cache)) {
        return $cache[$column];
    }

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table_name AND COLUMN_NAME = :column_name');
    $stmt->execute([
        'table_name' => 'teachers',
        'column_name' => $column,
    ]);

    $cache[$column] = (int) $stmt->fetchColumn() > 0;
    return $cache[$column];
}

function ensureTeacherStatusColumn(PDO $pdo): void
{
    if (teacherColumnExists($pdo, 'status')) {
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

    if ($id <= 0) {
        jsonResponse(422, false, 'Valid teacher id is required.');
    }

    $pdo = db();
    ensureTeacherStatusColumn($pdo);
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('SELECT user_id FROM teachers WHERE id = :id AND status = 1 LIMIT 1');
    $stmt->execute(['id' => $id]);
    $teacher = $stmt->fetch();

    if (!$teacher) {
        $pdo->rollBack();
        jsonResponse(404, false, 'Teacher not found.');
    }

    $userId = (int) ($teacher['user_id'] ?? 0);

    $softDeleteStmt = $pdo->prepare('UPDATE teachers SET status = 0 WHERE id = :id');
    $softDeleteStmt->execute(['id' => $id]);

    if ($userId > 0) {
        $deactivateUserStmt = $pdo->prepare('UPDATE users SET is_active = 0 WHERE id = :id');
        $deactivateUserStmt->execute(['id' => $userId]);
    }

    $pdo->commit();

    jsonResponse(200, true, 'Teacher deleted successfully.');
} catch (PDOException $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    jsonResponse(500, false, 'Database error while deleting teacher.', [
        'error' => [
            'type' => 'PDOException',
            'code' => (string) $e->getCode(),
            'detail' => $e->getMessage(),
        ],
    ]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    jsonResponse(500, false, 'Unexpected error while deleting teacher.', [
        'error' => [
            'type' => get_class($e),
            'code' => (string) $e->getCode(),
            'detail' => $e->getMessage(),
        ],
    ]);
}
