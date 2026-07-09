<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../api/helpers/response.php';

header('Content-Type: application/json; charset=utf-8');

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
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
        jsonResponse(405, false, 'Method not allowed.');
    }

    $id = (int) ($_GET['id'] ?? 0);
    if ($id <= 0) {
        jsonResponse(422, false, 'Valid teacher id is required.');
    }

    $pdo = db();
    ensureTeacherStatusColumn($pdo);

    $addressSelect = columnExists($pdo, 'teachers', 'address') ? 't.address AS address' : 'NULL AS address';
    $qualificationSelect = columnExists($pdo, 'teachers', 'qualification') ? 't.qualification AS qualification' : 'NULL AS qualification';
    $specializationSelect = columnExists($pdo, 'teachers', 'specialization') ? 't.specialization AS specialization' : 'NULL AS specialization';
    $experienceSelect = columnExists($pdo, 'teachers', 'experience_years') ? 't.experience_years AS experience_years' : 'NULL AS experience_years';
    $joiningDateSelect = columnExists($pdo, 'teachers', 'joining_date') ? 't.joining_date AS joining_date' : 'NULL AS joining_date';

    $stmt = $pdo->prepare(
        "SELECT
            t.id,
            TRIM(CONCAT(COALESCE(t.first_name, ''), ' ', COALESCE(t.last_name, ''))) AS name,
            u.email,
            t.phone,
            {$addressSelect},
            {$qualificationSelect},
            {$specializationSelect},
            {$experienceSelect},
            {$joiningDateSelect}
         FROM teachers t
         LEFT JOIN users u ON u.id = t.user_id
         WHERE t.id = :id
           AND t.status = 1
         LIMIT 1"
    );

    $stmt->execute(['id' => $id]);
    $teacher = $stmt->fetch();

    if (!$teacher) {
        jsonResponse(404, false, 'Teacher not found.');
    }

    jsonResponse(200, true, 'Teacher details fetched successfully.', $teacher);
} catch (PDOException $e) {
    jsonResponse(500, false, 'Database error while fetching teacher details.', [
        'error' => [
            'type' => 'PDOException',
            'code' => (string) $e->getCode(),
            'detail' => $e->getMessage(),
        ],
    ]);
} catch (Throwable $e) {
    jsonResponse(500, false, 'Unexpected error while fetching teacher details.', [
        'error' => [
            'type' => get_class($e),
            'code' => (string) $e->getCode(),
            'detail' => $e->getMessage(),
        ],
    ]);
}
